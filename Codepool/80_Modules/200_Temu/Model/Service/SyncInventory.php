<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

class ML_Temu_Model_Service_SyncInventory extends ML_Modul_Model_Service_SyncInventory_Abstract {



    protected $iPriceNumberOfDecimalPlace = 2;

    /** @var bool apply the net-price rollout gate at most once per sync run */
    private $blNetPriceRolloutEnsured = false;

    /** @var bool gate the price sync for the whole run (rollout just disabled it, or not yet confirmed applied) */
    private $blNetPriceRolloutGateRun = false;

    /**
     * SKUs whose aligned colour price was sent in this run: group key (the
     * trimmed shop SKU, see getAlignedPrices()) => price string.
     * A later row of such a SKU sends no price, because UpdateItems is applied
     * asynchronously and the row can still show the old price in this run.
     * If an UpdateItems request fails, its SKUs also send no price for the rest
     * of the run; the next run pushes them again (the set lives only as long as
     * this service instance).
     *
     * @var array
     */
    private $aPushedPrices = array();

    /** @var array 'masterId|colourKey' => true, the colours whose listed sizes were checked in this run */
    private $aVisitedColours = array();

    /**
     * Listed sizes of a colour to add to the current page's UpdateItems:
     * group SKU => array('SKU' => the SKU as Temu stores it, 'Price' => price string).
     *
     * @var array
     */
    private $aSiblingPrices = array();

    /** @var array masterId => true, the masters whose colour groups were logged in this run */
    private $aLoggedMasters = array();

    /** @var array masterId => true, the masters whose notices were logged in this run */
    private $aNoticedMasters = array();

    /**
     * Enforce the OTRS 613249 net-price rollout gate at sync time too.
     *
     * The update migration (ML_Temu_Update_DisablePriceSyncForNetRollout) only runs on a plugin
     * update through the backend. A shop that never performs one still runs the sync cron — so
     * apply the same gate here on the first sync after the update: it disables the automatic price
     * sync and raises the review notice, so net prices are never pushed to Temu before the merchant
     * reviews. Idempotent per marketplace, and it never re-disables a sync the merchant has
     * re-enabled (see ML_Temu_Helper_NetPriceRollout).
     *
     * @return bool
     */
    protected function priceSyncIsEnabled() {
        if (!$this->blNetPriceRolloutEnsured) {
            $this->blNetPriceRolloutEnsured = true;
            // loadClass() THROWS (ML_Filesystem_Exception) when the class map cannot resolve the file;
            // it never returns false. Catch it, because this method is reached from syncIsEnabled()
            // BEFORE the try block in ML_Modul_Model_Service_SyncInventory_Abstract::execute(), so an
            // uncaught throw here would abort the entire inventory sync, stock included.
            try {
                MLFilesystem::gi()->loadClass('Temu_Helper_NetPriceRollout');
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
            }
            if (!class_exists('ML_Temu_Helper_NetPriceRollout', false)) {
                // The rollout helper could not be resolved this run (e.g. a stale MLFILESYSTEM class-map
                // right after a deploy that did not rebuild it). Do NOT reference the class — that would
                // fatal the whole inventory sync (stock included). Fail closed: gate the price this run so
                // no net price goes out before the rollout is confirmed; stock keeps syncing, and the next
                // run (once the class map is rebuilt) applies the rollout normally.
                $this->blNetPriceRolloutGateRun = true;
            } else {
                $iMpId = (int)MLModule::gi()->getMarketPlaceId();
                $blJustDisabled = ML_Temu_Helper_NetPriceRollout::apply($iMpId);
                // Gate the price sync for the WHOLE run when the rollout just disabled it OR — fail
                // CLOSED — when the rollout is not yet CONFIRMED applied in the DB. Two reasons:
                //   1) apply()'s DB write (inventorysync.price='no') is invisible to the per-request config
                //      cache within this run, so a just-disabled run must be gated directly; and
                //   2) apply() catches DB errors and returns false — if its writes did not persist, the
                //      cached config can still read 'auto', and deferring to parent would push net prices on
                //      the very run meant to hold them back. isApplied() re-reads the authoritative DB state,
                //      so an unconfirmed rollout gates the run instead of leaking.
                // priceSyncIsEnabled() is called once by syncIsEnabled() and once per item by
                // getItemRequestData(), so this decision is computed once and reused for every call. Once the
                // rollout is confirmed applied, the merchant's own (possibly re-enabled) setting is honoured.
                $this->blNetPriceRolloutGateRun = $blJustDisabled
                    || !ML_Temu_Helper_NetPriceRollout::isApplied($iMpId);
            }
        }
        if ($this->blNetPriceRolloutGateRun) {
            return false;
        }
        return parent::priceSyncIsEnabled();
    }

    /**
     * no need to upload
     * @return ML_Modul_Model_Service_SyncInventory_Abstract|void
     */
    protected function uploadItems() {

    }

    protected function extendUpdateItemDataForItem(&$aUpdate) {
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param array $aResponse api-response of current product
     * @return array for request eg. array('price' => (float))
     *
     *
     * The price can be null at Temu then isset returns false, therefore Temu checks whether the array key exists
     *
     * For an apparel product with "price.alignvariants" on, a variant of a colour
     * sends the colour's aligned price, and the first row of a colour also pushes
     * the other listed sizes of that colour (see collectSiblingPushes()).
     * Without a colour group the price is the variant's own net price, as before.
     * No price is sent while the shop's price basis is unknown (isPriceBasisKnown())
     * or while the colour groups of the master could not be built in this run: an
     * own price could undo an aligned price on Temu. Stock is synced either way.
     *
     * Shop modules change the own price through isPriceBasisKnown() and
     * getOwnNetPrice() only, so the alignment applies on every shop system.
     */
    protected function getPrice(ML_Shop_Model_Product_Abstract $oProduct, $aResponse) {
        $aPrice = array();
        if (!array_key_exists('Price', $aResponse)) {
            return $aPrice;
        }
        if (!$this->isPriceBasisKnown()) {
            return $aPrice;
        }
        $aGroup = $this->getAlignedGroup($oProduct);
        if ($aGroup === null) {
            return $aPrice;
        }
        $sSku = empty($aGroup) || !isset($aResponse['SKU'])
            ? null
            : ML_Temu_Helper_VariantPriceAlignment::findSku($aGroup, $aResponse['SKU']);
        if ($sSku === null) {
            $aPrice['Price'] = $this->getOwnNetPrice($oProduct);
            return $aPrice;
        }
        if (isset($aResponse['Status']) && strpos((string)$aResponse['Status'], 'PENDING_') === 0) {
            // A queued upload: its row carries the queued (already aligned) price.
            // Sending the own price would undo it or never match it.
            return $aPrice;
        }
        if (array_key_exists($sSku, $this->aPushedPrices)) {
            // Sent earlier in this run; the row can still show the old price.
            return $aPrice;
        }
        $this->collectSiblingPushes((string)$oProduct->get('parentid'), $aGroup, $sSku);
        $mAligned = $aGroup[$sSku]['aligned'];
        $sAligned = $this->formatPrice($mAligned);
        if ($this->compareProductPrice($sAligned, $aResponse, 'Price', false)) {
            $this->aPushedPrices[$sSku] = $sAligned;
        }
        $aPrice['Price'] = $mAligned;
        return $aPrice;
    }

    /**
     * Whether the own price of a product can be computed in this run. Shop
     * modules whose tax basis can be unknown (e.g. a failed shop API request)
     * return false then, so no possibly wrong price is sent.
     *
     * @return bool
     */
    protected function isPriceBasisKnown() {
        return true;
    }

    /**
     * The variant's own price as Temu expects it: net, because Temu's base price
     * is tax-exclusive (fee + VAT are added by Temu). Shop modules override it
     * when the shop stores prices on another basis.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return mixed
     */
    protected function getOwnNetPrice(ML_Shop_Model_Product_Abstract $oProduct) {
        return $oProduct->getSuggestedMarketplacePrice($this->getPriceObject(), false);
    }

    /**
     * @return ML_Shop_Model_Price_Interface
     */
    protected function getPriceObject() {
        return MLModule::gi()->getPriceObject();
    }

    /**
     * Whether the setting "price.alignvariants" asks for an alignment. Read here
     * and not from the alignment helper, so a merchant who does not use the
     * setting never depends on that helper.
     *
     * @return bool
     */
    protected function isAlignmentConfigured() {
        // the values of ML_Temu_Helper_PriceAlignment::MODE_HIGHEST and MODE_LOWEST
        return in_array(MLModule::gi()->getConfig('price.alignvariants'), array('highest', 'lowest'), true);
    }

    /**
     * The first row of a colour in a run: every other size of that colour that
     * is on Temu with a price other than the colour price is sent with the
     * current page (extendUpdateRequest()), including inactive sizes that the
     * sync never visits.
     *
     * @param string $sMasterId
     * @param array $aGroup see ML_Temu_Helper_VariantPriceAlignment::getAlignedPrices()
     * @param string $sSku key of the current row in $aGroup (see ML_Temu_Helper_VariantPriceAlignment::findSku())
     */
    protected function collectSiblingPushes($sMasterId, array $aGroup, $sSku) {
        $sSku = (string)$sSku;
        if (!isset($aGroup[$sSku]) || !isset($aGroup[$sSku]['colourKey'])) {
            return;
        }
        $sColourKey = (string)$aGroup[$sSku]['colourKey'];
        $sVisitedKey = $sMasterId.'|'.$sColourKey;
        if (isset($this->aVisitedColours[$sVisitedKey])) {
            return;
        }
        $this->aVisitedColours[$sVisitedKey] = true;
        foreach ($aGroup as $mSiblingSku => $aSibling) {
            $sSiblingSku = (string)$mSiblingSku;
            if ($sSiblingSku === $sSku
                || !isset($aSibling['colourKey'])
                || (string)$aSibling['colourKey'] !== $sColourKey
                || empty($aSibling['onTemu'])
                || !isset($aSibling['temuPrice'])
                || array_key_exists($sSiblingSku, $this->aPushedPrices)
                // never send an empty or zero price for a size
                || !is_numeric($aSibling['aligned'])
                || (float)$aSibling['aligned'] <= 0
            ) {
                continue;
            }
            $sAligned = $this->formatPrice($aSibling['aligned']);
            if ($this->formatPrice($aSibling['temuPrice']) === $sAligned) {
                continue;
            }
            $this->aSiblingPrices[$sSiblingSku] = array(
                // the API keeps a pending price under the SKU it was sent with
                'SKU'   => isset($aSibling['temuSku']) && (string)$aSibling['temuSku'] !== '' ? (string)$aSibling['temuSku'] : $sSiblingSku,
                'Price' => $sAligned,
            );
            $this->aPushedPrices[$sSiblingSku] = $sAligned;
        }
    }

    /**
     * Adds the sizes collected by collectSiblingPushes() to this page's
     * UpdateItems: merged into the item of the same SKU, else appended.
     *
     * @param array $aUpdateRequest
     * @param array $aResponseData
     * @return array
     */
    protected function extendUpdateRequest(array $aUpdateRequest, array $aResponseData) {
        foreach ($this->aSiblingPrices as $aSibling) {
            $sSku = $aSibling['SKU'];
            $sPrice = $aSibling['Price'];
            $blInRequest = false;
            foreach ($aUpdateRequest as $mKey => $aItem) {
                // the page row can spell the SKU differently (see findSku())
                if (isset($aItem['SKU'])
                    && ML_Temu_Helper_VariantPriceAlignment::matchKey($aItem['SKU']) === ML_Temu_Helper_VariantPriceAlignment::matchKey($sSku)
                ) {
                    if (!array_key_exists('Price', $aItem)) {
                        $aUpdateRequest[$mKey]['Price'] = $sPrice;
                    }
                    $blInRequest = true;
                    break;
                }
            }
            if (!$blInRequest) {
                $aUpdateRequest[] = array('SKU' => $sSku, 'Price' => $sPrice);
            }
            $this->log("\t".'Price [Price] aligned with colour: SKU '.$sSku.' :: '.$sPrice, self::LOG_LEVEL_MEDIUM);
        }
        $this->aSiblingPrices = array();
        return $aUpdateRequest;
    }

    /**
     * The colour groups of the variant's master.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return array|null see ML_Temu_Helper_VariantPriceAlignment::getAlignedPrices(); array()
     *         when the setting is off or the master has no group by design; null when the
     *         groups could not be built in this run (a failed lookup, a variant on Temu that
     *         cannot be read, or any other failure, e.g. a helper the class map cannot
     *         resolve): the row then sends no price, and the stock sync goes on
     */
    private function getAlignedGroup(ML_Shop_Model_Product_Abstract $oProduct) {
        if (!$this->isAlignmentConfigured()) {
            return array();
        }
        $sMasterId = (string)$oProduct->get('parentid');
        $sProduct = $this->getProductLabel($sMasterId, $oProduct);
        try {
            $oAlignment = $this->getPriceAlignment();
            $aGroup = $oAlignment->getAlignedPricesOfVariant($oProduct);
            if ($oAlignment->isUnresolved((int)$sMasterId)) {
                $aReasons = $oAlignment->getUnresolvedReasons((int)$sMasterId);
                $this->logUnresolved($sMasterId, $sProduct, empty($aReasons) ? 'unknown reason' : implode('; ', $aReasons));
                return null;
            }
            $aNotices = $oAlignment->getNotices((int)$sMasterId);
            if (!empty($aNotices) && !isset($this->aNoticedMasters[$sMasterId])) {
                $this->aNoticedMasters[$sMasterId] = true;
                foreach ($aNotices as $sNotice) {
                    $this->log("\t".'Price alignment of '.$sProduct.': '.$sNotice, self::LOG_LEVEL_LOW);
                }
            }
            if (!is_array($aGroup) || empty($aGroup)) {
                return array();
            }
            if (!isset($this->aLoggedMasters[$sMasterId])) {
                $this->aLoggedMasters[$sMasterId] = true;
                $this->logGroup(
                    $sMasterId,
                    (string)$oAlignment->getMode(),
                    (string)$oAlignment->getCategoryOfMaster((int)$sMasterId),
                    $aGroup
                );
            }
            return $aGroup;
        } catch (Throwable $oEx) { // PHP 7+: shop code can fail with Error/TypeError too
            $this->logUnresolved($sMasterId, $sProduct, $oEx->getMessage());
            return null;
        }
    }

    /**
     * How the lines the merchant reads name a product: the master id and the
     * SKU of the variant whose row is being synced.
     *
     * @param string $sMasterId
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return string
     */
    private function getProductLabel($sMasterId, ML_Shop_Model_Product_Abstract $oProduct) {
        try {
            $sSku = trim((string)$oProduct->getMarketPlaceSku());
        } catch (Throwable $oEx) {
            $sSku = '';
        }
        return 'product '.$sMasterId.($sSku === '' ? '' : ' (variant SKU '.$sSku.')');
    }

    /**
     * One line per master and run whose colour groups could not be built.
     *
     * @param string $sMasterId
     * @param string $sProduct see getProductLabel()
     * @param string $sReason
     */
    private function logUnresolved($sMasterId, $sProduct, $sReason) {
        if (isset($this->aLoggedMasters[$sMasterId])) {
            return;
        }
        $this->aLoggedMasters[$sMasterId] = true;
        $this->log(
            "\t".'Price alignment of '.$sProduct.' could not be checked ('.$sReason.'): no price is sent for its variants in this run',
            self::LOG_LEVEL_LOW
        );
    }

    /**
     * One line per master and run: mode, category, number of colour groups on
     * Temu and the overridden SKUs with own -> aligned price.
     *
     * @param string $sMasterId
     * @param string $sMode
     * @param string $sCatId Temu categories of the master, comma separated
     * @param array $aGroup
     */
    private function logGroup($sMasterId, $sMode, $sCatId, array $aGroup) {
        $aColours = array();
        $aOverridden = array();
        foreach ($aGroup as $mSku => $aEntry) {
            if (!empty($aEntry['onTemu']) && isset($aEntry['colourKey'])) {
                $aColours[(string)$aEntry['colourKey']] = true;
            }
            if (!empty($aEntry['overridden'])) {
                // a variant whose price cannot be read has no own price
                $sOwn = is_numeric($aEntry['own']) ? $this->formatPrice($aEntry['own']) : 'n/a';
                $aOverridden[] = (string)$mSku.' '.$sOwn.' -> '.$this->formatPrice($aEntry['aligned']);
            }
        }
        $this->log(
            "\t".'Price alignment of product '.$sMasterId.' ('.$sMode.', category '.$sCatId.'): '.count($aColours).' colour group(s), '
            .(empty($aOverridden) ? 'no price overridden' : implode(', ', $aOverridden)),
            self::LOG_LEVEL_MEDIUM
        );
    }

    /**
     * A price as the abstract sync compares and sends it.
     *
     * @param mixed $mPrice
     * @return string
     */
    private function formatPrice($mPrice) {
        return number_format((float)$mPrice, $this->iPriceNumberOfDecimalPlace, '.', '');
    }

    /** @return ML_Temu_Helper_VariantPriceAlignment */
    protected function getPriceAlignment() {
        return MLHelper::gi('VariantPriceAlignment');
    }

    /**
     * @param mixed $fPriceValue
     * @param $aItem
     * @param int|string $sPriceType
     * @param bool $blPriceChanged
     */
    public function compareProductPrice($fPriceValue, $aItem, $sPriceType, $blPriceChanged) {
        if (array_key_exists($sPriceType, $aItem) && ($aItem[$sPriceType] != $fPriceValue)) {
            $blPriceChanged = true;
        }
        return $blPriceChanged;
    }
}
