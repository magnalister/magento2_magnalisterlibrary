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
     */
    protected function getPrice(ML_Shop_Model_Product_Abstract $oProduct, $aResponse) {
        $aPrice = array();
        if (array_key_exists('Price', $aResponse)) {
            // Net price — Temu's base price is tax-exclusive (fee + VAT are added by Temu).
            $aPrice['Price'] = $oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), false);
        }
        return $aPrice;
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
