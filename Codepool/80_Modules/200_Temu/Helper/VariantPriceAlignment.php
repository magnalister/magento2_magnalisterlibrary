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

MLFilesystem::gi()->loadClass('Temu_Helper_PriceAlignment');

/**
 * Builds the colour groups of one Temu product and aligns their prices
 * (Temu apparel rule: every variant of a colour has the same base price).
 *
 * A group holds the prepared variants of a master that are on Temu, plus the
 * variants being uploaded. It is only built when the setting
 * "price.alignvariants" is on and every category of the master (its verified
 * prepared categories and the categories of the upload rows) is apparel. This is
 * the only place that builds the groups: the upload, the price sync, the
 * Inventory grid and the Checkin list all read their prices from here.
 *
 * Get it with MLHelper::gi('VariantPriceAlignment'): MLHelper::gi() keeps one
 * instance per PHP process, so the caches below last for the request / cron
 * run. The sync cron runs every marketplace in one process, so each cache is
 * kept per marketplace (see cacheKey()). Every shop and API access goes
 * through a protected method, so a test can replace it. Nothing here deletes
 * or inserts products, and the shared PrepareData helper of the prepare form
 * and AddItems is left alone.
 */
class ML_Temu_Helper_VariantPriceAlignment {

    /** GetInventoryBySKUs takes at most this many SKUs per request. */
    const INVENTORY_CHUNK_SIZE = 200;

    /** Lifetime of the cached GetCategoryPath reply, in seconds. */
    const CATEGORY_CACHE_LIFETIME = 86400;

    /** Temu's price review state in which PendingBasePrice is the price that counts. */
    const PRICE_DISPLAY_PENDING = 'price_pending';

    /** Marketplace states of a SKU that has a price on Temu ("on Temu"). */
    protected static $aOnTemuStatuses = array('active', 'inactive', 'delisted');

    /** @var array cacheKey(catId) => bool */
    protected $aApparelByCategory = array();

    /** @var array cacheKey(catId) => true, the categories whose GetCategoryPath request failed */
    protected $aCategoryLookupFailed = array();

    /** @var array cacheKey(comma separated categories) => true, the category lists whose skip was logged */
    protected $aSkipLoggedForCategory = array();

    /**
     * State of the last build of a master's colour groups on a marketplace (see
     * isUnresolved(), getUnresolvedReasons(), hasMixedCategories(), getNotices(),
     * getCategoryOfMaster()).
     *
     * @var array cacheKey(masterId) => array('reasons' => string[] why it is unresolved,
     *            'mixed' => bool, 'notices' => string[], 'category' => string)
     */
    protected $aStateByMaster = array();

    /** @var array cacheKey(masterId) => (SKU => GetInventoryBySKUs row, or false when the API does not know the SKU) */
    protected $aInventoryByMaster = array();

    /** @var array cacheKey(masterId) => array('prices' => result of getAlignedPricesOfVariant(), 'state' => build state) */
    protected $aAlignedByMaster = array();

    /** @var array cacheKey(masterId) => array('prices' => result of getPreviewPricesOfVariant(), 'state' => build state) */
    protected $aPreviewByMaster = array();

    /** @var ML_Temu_Helper_Model_Table_Temu_PrepareData|null see getPrepareDataHelper() */
    protected $oPrepareDataHelper = null;

    /**
     * @return string ML_Temu_Helper_PriceAlignment::MODE_*, MODE_DISABLED for a missing or unknown value
     */
    public function getMode() {
        return ML_Temu_Helper_PriceAlignment::normaliseMode($this->getConfigValue('price.alignvariants'));
    }

    /**
     * A category is apparel when the ExpandCatType of the category itself (the
     * last element of GetCategoryPath's Ancestors) is numeric and 0. Any error
     * or missing value means not apparel; a failed request is also remembered
     * for the process. A master with such a category is unresolved (see
     * isUnresolved()) unless another of its categories is known not to be
     * apparel (see buildGroups()).
     *
     * @param string $sCatId Temu category id
     * @return bool
     */
    public function isApparel($sCatId) {
        $sCatId = (string)$sCatId;
        if ($sCatId === '') {
            return false;
        }
        $sCacheKey = $this->cacheKey($sCatId);
        if (!array_key_exists($sCacheKey, $this->aApparelByCategory)) {
            $blApparel = false;
            try {
                $aResponse = $this->fetchCategoryPath($sCatId);
                if (is_array($aResponse)
                    && isset($aResponse['DATA']['Ancestors'])
                    && is_array($aResponse['DATA']['Ancestors'])
                    && !empty($aResponse['DATA']['Ancestors'])
                ) {
                    $aAncestors = array_values($aResponse['DATA']['Ancestors']);
                    $aCategory = $aAncestors[count($aAncestors) - 1];
                    if (is_array($aCategory) && isset($aCategory['ExpandCatType']) && is_numeric($aCategory['ExpandCatType'])) {
                        $blApparel = (int)$aCategory['ExpandCatType'] === 0;
                    }
                }
            } catch (Exception $oEx) {
                $this->aCategoryLookupFailed[$sCacheKey] = true;
                $this->log('price alignment: GetCategoryPath failed for category '.$sCatId.': '.$oEx->getMessage());
            }
            $this->aApparelByCategory[$sCacheKey] = $blApparel;
        }
        return $this->aApparelByCategory[$sCacheKey];
    }

    /**
     * Aligned prices of the colour groups of a master.
     *
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @param array $aUploadRows variants being uploaded, list of
     *        array('SKU' => string, 'price' => mixed, 'SpecDetails' => array, 'CatId' => string).
     *        They count as on Temu and replace the master's variant of the same SKU.
     *        An upload row whose SKU is already on Temu is looked up like a member:
     *        while the price sync is off it is fixed at its Temu price.
     * @return array SKU => array('own' => mixed, 'aligned' => mixed, 'colourKey' => string|null,
     *         'overridden' => bool, 'changesOwnPrice' => bool, 'onTemu' => bool, 'temuPrice' => float|null,
     *         'temuSku' => string|null);
     *         array() when the setting is off, the product is not apparel, its variants are
     *         prepared in clothing and other categories (hasMixedCategories()), a category lookup
     *         failed and no other category of the master rules the alignment out, or the inventory
     *         lookup failed (both isUnresolved()). A prepared variant that is on Temu but
     *         cannot be read also makes the build unresolved; its colour is unknown, so the groups
     *         are built without it. Keys are the trimmed shop SKUs (look a Temu SKU up with
     *         findSku()); a numeric SKU is an integer key (PHP array keys).
     *         'temuSku': the SKU as Temu stores it (null when the SKU is not on Temu).
     *         'own': the shop price, null for a variant whose price cannot be read. Such a
     *         variant on Temu counts for its colour with its Temu price while the price sync is
     *         off; with the sync on it takes the price of its colour (see getNotices()).
     *         'changesOwnPrice': bool, 'aligned' differs from 'own' (rounded to 2 decimals; false
     *         when either is not numeric). Shop-price views and the upload (AddItems payload,
     *         Checkin preview) use it; Temu-price views (Inventory badge) and the price sync
     *         use 'overridden'.
     *         'overridden': alignment changed the price the SKU has without it - its own
     *         price, or its Temu price while the price sync is off or its own price is unknown
     *         ('own' stays the shop price).
     */
    public function getAlignedPrices(ML_Shop_Model_Product_Abstract $oMaster, array $aUploadRows = array()) {
        if ($this->getMode() === ML_Temu_Helper_PriceAlignment::MODE_DISABLED) {
            $this->aStateByMaster[$this->cacheKey((int)$oMaster->get('id'))] = $this->newState();
            return array();
        }
        return $this->buildGroups($oMaster, $aUploadRows, false);
    }

    /**
     * Aligned prices of the master of a variant, as getAlignedPrices() without
     * upload rows (price sync, Inventory grid). Cached per master. Unlike the
     * upload, an unresolved build gives array(): the sync must not push prices
     * of a colour that may hold a variant it could not read.
     *
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @return array see getAlignedPrices(), for all variants of the master
     */
    public function getAlignedPricesOfVariant(ML_Shop_Model_Product_Abstract $oVariant) {
        if ($this->getMode() === ML_Temu_Helper_PriceAlignment::MODE_DISABLED) {
            return array();
        }
        $iMasterId = (int)$oVariant->get('parentid');
        if ($iMasterId <= 0) {
            return array();
        }
        $sCacheKey = $this->cacheKey($iMasterId);
        if (!array_key_exists($sCacheKey, $this->aAlignedByMaster)) {
            $oMaster = $this->loadMasterOfVariant($oVariant);
            $this->aStateByMaster[$sCacheKey] = $this->newState();
            $aPrices = $oMaster === null ? array() : $this->buildGroups($oMaster, array(), false);
            if ($this->isUnresolved($iMasterId)) {
                $aPrices = array();
            }
            $this->aAlignedByMaster[$sCacheKey] = array('prices' => $aPrices, 'state' => $this->aStateByMaster[$sCacheKey]);
        }
        // isUnresolved() & co. describe the result returned, also from the cache
        $this->aStateByMaster[$sCacheKey] = $this->aAlignedByMaster[$sCacheKey]['state'];
        return $this->aAlignedByMaster[$sCacheKey]['prices'];
    }

    /**
     * Prices an upload of the whole master would send (Checkin list): every
     * verified prepared variant counts as uploaded. Cached per master.
     *
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @return array see getAlignedPrices(), for all variants of the master
     */
    public function getPreviewPricesOfVariant(ML_Shop_Model_Product_Abstract $oVariant) {
        if ($this->getMode() === ML_Temu_Helper_PriceAlignment::MODE_DISABLED) {
            return array();
        }
        $iMasterId = (int)$oVariant->get('parentid');
        if ($iMasterId <= 0) {
            return array();
        }
        $sCacheKey = $this->cacheKey($iMasterId);
        if (!array_key_exists($sCacheKey, $this->aPreviewByMaster)) {
            $oMaster = $this->loadMasterOfVariant($oVariant);
            $this->aStateByMaster[$sCacheKey] = $this->newState();
            $aPrices = $oMaster === null ? array() : $this->buildGroups($oMaster, array(), true);
            $this->aPreviewByMaster[$sCacheKey] = array('prices' => $aPrices, 'state' => $this->aStateByMaster[$sCacheKey]);
        }
        $this->aStateByMaster[$sCacheKey] = $this->aPreviewByMaster[$sCacheKey]['state'];
        return $this->aPreviewByMaster[$sCacheKey]['prices'];
    }

    /**
     * The Temu categories the colour groups of a master were last built for on
     * the current marketplace (for the sync log).
     *
     * @param int|string $iMasterId
     * @return string the category ids, comma separated; '' while the groups of the master
     *         were not built or no variant is prepared
     */
    public function getCategoryOfMaster($iMasterId) {
        return $this->getState($iMasterId, 'category');
    }

    /**
     * Whether the last build of the master's colour groups on the current
     * marketplace could not be completed: a category or the inventory could not
     * be read from Temu, or a prepared variant that is on Temu could not be read
     * (its colour is unknown). The price sync must then not send prices for the
     * master in this run, they could undo an aligned price on Temu (see
     * getUnresolvedReasons()). False for "no group by design" (setting off,
     * not apparel, no colour, mixed categories).
     *
     * @param int|string $iMasterId
     * @return bool
     */
    public function isUnresolved($iMasterId) {
        $aReasons = $this->getState($iMasterId, 'reasons');
        return !empty($aReasons);
    }

    /**
     * Why the last build of the master's colour groups is unresolved (for the
     * sync log); empty when it is not.
     *
     * @param int|string $iMasterId
     * @return string[]
     */
    public function getUnresolvedReasons($iMasterId) {
        return $this->getState($iMasterId, 'reasons');
    }

    /**
     * Whether the variants of the master were prepared in clothing and other
     * categories in its last build: its prices are not aligned then.
     *
     * @param int|string $iMasterId
     * @return bool
     */
    public function hasMixedCategories($iMasterId) {
        return $this->getState($iMasterId, 'mixed');
    }

    /**
     * What the merchant should know about the last build of the master's colour
     * groups (for the sync log): mixed categories, a variant on Temu whose
     * price cannot be read. The reasons of an unresolved build are kept apart,
     * see getUnresolvedReasons().
     *
     * @param int|string $iMasterId
     * @return string[]
     */
    public function getNotices($iMasterId) {
        return $this->getState($iMasterId, 'notices');
    }

    /**
     * The key of a SKU in a result of getAlignedPrices(): the trimmed SKU, else
     * the key that differs from it only in letter case (the API matches SKUs
     * case-insensitively, so a Temu row can spell the SKU differently from the
     * shop).
     *
     * @param array $aPrices see getAlignedPrices()
     * @param mixed $mSku
     * @return string|null null when the SKU is not in the result
     */
    public static function findSku(array $aPrices, $mSku) {
        $sSku = trim((string)$mSku);
        if ($sSku === '') {
            return null;
        }
        if (array_key_exists($sSku, $aPrices)) {
            return $sSku;
        }
        $sMatchKey = self::matchKey($sSku);
        foreach (array_keys($aPrices) as $mKey) {
            if (self::matchKey($mKey) === $sMatchKey) {
                return (string)$mKey;
            }
        }
        return null;
    }

    /**
     * @param mixed $mSku
     * @return string the SKU as the API compares it: trimmed, lower case
     */
    public static function matchKey($mSku) {
        $sSku = trim((string)$mSku);
        return function_exists('mb_strtolower') ? mb_strtolower($sSku, 'UTF-8') : strtolower($sSku);
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @param array $aUploadRows see getAlignedPrices()
     * @param bool $blVerifiedAreUploaded true: every verified member counts as an upload row (preview)
     * @return array see getAlignedPrices()
     */
    protected function buildGroups(ML_Shop_Model_Product_Abstract $oMaster, array $aUploadRows, $blVerifiedAreUploaded) {
        $iMasterId = (int)$oMaster->get('id');
        $sMasterKey = $this->cacheKey($iMasterId);
        $this->aStateByMaster[$sMasterKey] = $this->newState();

        // The categories of the whole master: the prepared categories of its
        // variants and the categories of the upload rows, so the upload, the
        // price sync and the views always take the same decision. They are
        // checked before the variants are loaded, so a product that is not
        // apparel costs one query and one cached category lookup per category.
        $aCategories = $this->loadCategoriesOfMaster($oMaster);
        foreach ($aUploadRows as $aRow) {
            if (isset($aRow['CatId']) && (string)$aRow['CatId'] !== '') {
                $aCategories[] = (string)$aRow['CatId'];
            }
        }
        $aCategories = array_values(array_unique(array_map('strval', $aCategories)));
        $sCategories = implode(', ', $aCategories);
        $this->aStateByMaster[$sMasterKey]['category'] = $sCategories;
        $aApparel = array();
        $aOther = array();
        $aUnknown = array(); // the lookup failed: the category is unknown, not "not apparel"
        foreach ($aCategories as $sCatId) {
            if ($this->isApparel($sCatId)) {
                $aApparel[] = $sCatId;
            } elseif (isset($this->aCategoryLookupFailed[$this->cacheKey($sCatId)])) {
                $aUnknown[] = $sCatId;
            } else {
                $aOther[] = $sCatId;
            }
        }
        if (!empty($aUnknown) && empty($aOther)) {
            // Whatever their type is, a category that is not apparel already rules
            // the alignment out; without one the decision is open.
            $this->markUnresolved($iMasterId, 'the type of Temu category '.implode(', ', $aUnknown).' could not be read');
            return array();
        }
        if (empty($aApparel)) {
            $sSkipKey = $this->cacheKey($sCategories);
            if (!isset($this->aSkipLoggedForCategory[$sSkipKey])) {
                $this->aSkipLoggedForCategory[$sSkipKey] = true;
                $this->log('price alignment skipped: category type unknown/not apparel (category '.$sCategories.')');
            }
            return array();
        }
        if (!empty($aOther)) {
            // Temu files the product under one category: which one applies is unknown here.
            $this->aStateByMaster[$sMasterKey]['mixed'] = true;
            $this->addNotice($iMasterId, 'skipped: its variants are prepared in clothing categories ('.implode(', ', $aApparel)
                .') and other categories ('.implode(', ', $aOther).'); prepare the whole product in one category');
            return array();
        }

        // A prepared variant that cannot be read at all has no colour: if it is on
        // Temu, the build is unresolved and the groups are built without it. A
        // variant whose price alone cannot be read keeps its colour: if it is on
        // Temu, its Temu price counts for its colour while the price sync is off;
        // with the price sync on it follows its colour.
        $aMembers = array();
        $aUnreadable = array();  // SKU => error message
        $aUnpriced = array();    // SKU => member
        foreach ($this->loadMembers($oMaster) as $aMember) {
            $sSku = isset($aMember['SKU']) ? trim((string)$aMember['SKU']) : '';
            if (!empty($aMember['failed'])) {
                // without a SKU the variant cannot be on Temu
                if ($sSku !== '') {
                    $aUnreadable[$sSku] = isset($aMember['message']) ? (string)$aMember['message'] : '';
                }
            } elseif (!empty($aMember['priceFailed'])) {
                if ($sSku !== '' && ML_Temu_Helper_PriceAlignment::colourKey($aMember['SpecDetails']) !== null) {
                    $aUnpriced[$sSku] = $aMember;
                }
            } else {
                $aMembers[] = $aMember;
            }
        }
        if ($blVerifiedAreUploaded) {
            foreach ($aMembers as $aMember) {
                if (isset($aMember['verified']) && $aMember['verified'] === true) {
                    $aUploadRows[] = $aMember;
                }
            }
        }

        // SKU => array('price', 'SpecDetails', 'upload'); an upload row replaces the member of its SKU.
        $aGroup = array();
        $this->addToGroup($aGroup, $aMembers, false);
        $this->addToGroup($aGroup, $aUploadRows, true);
        // A variant that is uploaded right now was read by the upload itself.
        foreach (array_keys($aGroup) as $mSku) {
            unset($aUnreadable[(string)$mSku], $aUnpriced[(string)$mSku]);
        }
        if (empty($aGroup) && empty($aUnreadable) && empty($aUnpriced)) {
            return array();
        }

        // Members and upload rows are both looked up: an upload of a SKU that is
        // already on Temu is a re-upload and keeps the price it has there.
        $aSkus = array();
        foreach (array_merge(array_keys($aGroup), array_keys($aUnreadable), array_keys($aUnpriced)) as $mSku) {
            $aSkus[] = (string)$mSku;
        }
        try {
            $aInventory = $this->getInventoryRows($iMasterId, $aSkus);
        } catch (Exception $oEx) {
            $this->markUnresolved($iMasterId, 'the Temu inventory could not be read: '.$oEx->getMessage());
            return array();
        }
        foreach ($aUnreadable as $mSku => $sMessage) {
            $sSku = (string)$mSku;
            if (isset($aInventory[$sSku]) && $this->isOnTemu($aInventory[$sSku])) {
                $this->markUnresolved($iMasterId, 'variant '.$sSku.' is on Temu but could not be read'
                    .($sMessage === '' ? '' : ' ('.$sMessage.')'));
            }
        }
        // While the price sync is off, the plugin may not change a price that is
        // on Temu: such a price is fixed and decides the target of its colour.
        $blListedPricesFixed = $this->getConfigValue('inventorysync.price') !== 'auto';
        $aUnpricedNotice = array(); // SKU => notice without its end, see below
        foreach ($aUnpriced as $mSku => $aMember) {
            $sSku = (string)$mSku;
            $fTemuPrice = isset($aInventory[$sSku]) && $this->isOnTemu($aInventory[$sSku])
                ? $this->getEffectiveTemuPrice($aInventory[$sSku])
                : null;
            if ($fTemuPrice === null || $fTemuPrice <= 0) {
                continue; // not on Temu: no price there that the colour has to keep
            }
            $aGroup[$sSku] = array('price' => null, 'SpecDetails' => $aMember['SpecDetails'], 'upload' => false, 'unpriced' => true);
            $sNotice = 'the price of variant '.$sSku.' could not be read'
                .(isset($aMember['message']) && $aMember['message'] !== '' ? ' ('.$aMember['message'].')' : '');
            if ($blListedPricesFixed) {
                $this->addNotice($iMasterId, $sNotice.': its Temu price '.$this->formatPrice($fTemuPrice).' counts for its colour');
            } else {
                // with the price sync on, what it gets is known after the alignment
                $aUnpricedNotice[$sSku] = $sNotice; // its colour is known: it is an align input
            }
        }
        if (empty($aGroup)) {
            return array();
        }

        $aPrices = array();
        $aAlignInput = array();
        foreach ($aGroup as $mSku => $aEntry) {
            $sSku = (string)$mSku;
            $aRow = isset($aInventory[$sSku]) ? $aInventory[$sSku] : null;
            $blListed = $aRow !== null && $this->isOnTemu($aRow);
            // An upload row that is not on Temu yet still counts as a member of its colour.
            $blOnTemu = $aEntry['upload'] || $blListed;
            $fTemuPrice = $aRow === null ? null : $this->getEffectiveTemuPrice($aRow);
            if ($aEntry['upload'] && !$blListed) {
                $fTemuPrice = null;
            }
            $sColourKey = ML_Temu_Helper_PriceAlignment::colourKey($aEntry['SpecDetails']);
            $aPrices[$sSku] = array(
                'own'        => $aEntry['price'],
                'aligned'    => $aEntry['price'],
                'colourKey'  => $sColourKey,
                'overridden' => false,
                'onTemu'     => $blOnTemu,
                'temuPrice'  => $fTemuPrice,
                'temuSku'    => $blListed && isset($aRow['SKU']) ? trim((string)$aRow['SKU']) : null,
            );
            if ($blOnTemu && $sColourKey !== null) {
                $blFixed = $blListed && $blListedPricesFixed && $fTemuPrice !== null && $fTemuPrice > 0;
                $aAlignInput[$sSku] = array(
                    'key'   => $sColourKey,
                    // A variant whose price cannot be read only counts while its Temu
                    // price is fixed. With the price sync on, its Temu price is what the
                    // sync sent: as an input it would hold the colour price in place.
                    'price' => $blFixed ? $fTemuPrice : $aEntry['price'],
                    'fixed' => $blFixed,
                );
            }
        }

        $sMode = $this->getMode();
        $aAlignedPrices = ML_Temu_Helper_PriceAlignment::align($aAlignInput, $sMode);
        // the target of a colour is the aligned price of any of its valid input prices
        $aTargetOfColour = array();
        foreach ($aAlignedPrices as $mSku => $aAligned) {
            $mInput = $aAlignInput[$mSku]['price'];
            if (is_numeric($mInput) && (float)$mInput > 0) {
                $aTargetOfColour[$aAlignInput[$mSku]['key']] = (float)$aAligned['price'];
            }
        }
        $aLog = array();
        foreach ($aAlignedPrices as $mSku => $aAligned) {
            if (!empty($aGroup[$mSku]['unpriced']) && !is_numeric($aAlignInput[$mSku]['price'])) {
                // follows its colour; alone in it, it keeps its Temu price
                $fTemuPrice = (float)$aPrices[$mSku]['temuPrice'];
                $sKey = $aAlignInput[$mSku]['key'];
                $fTarget = isset($aTargetOfColour[$sKey]) ? $aTargetOfColour[$sKey] : $fTemuPrice;
                $aAligned = array('price' => $fTarget, 'wasOverridden' => abs($fTarget - $fTemuPrice) > 0.00001);
                if (isset($aUnpricedNotice[(string)$mSku])) {
                    $this->addNotice($iMasterId, $aUnpricedNotice[(string)$mSku].(isset($aTargetOfColour[$sKey])
                        ? ': it takes the price of its colour ('.$this->formatPrice($fTarget).')'
                        : ': no other size of its colour has a price, its Temu price '.$this->formatPrice($fTemuPrice).' stays'));
                }
            }
            $aPrices[$mSku]['aligned'] = $aAligned['price'];
            // Against the price the SKU has without alignment: its own price, or
            // its Temu price when that is fixed or its own price is unknown.
            $aPrices[$mSku]['overridden'] = $aAligned['wasOverridden'];
            $aLog[] = $mSku.' ['.$aPrices[$mSku]['colourKey'].'] '.var_export($aPrices[$mSku]['own'], true)
                .' -> '.var_export($aAligned['price'], true);
        }

        // Whether the price sent for the SKU differs from its shop price. This is
        // not 'overridden': for a fixed SKU that is measured against its Temu price.
        foreach ($aPrices as $sSku => $aPrice) {
            $aPrices[$sSku]['changesOwnPrice'] = is_numeric($aPrice['own']) && is_numeric($aPrice['aligned'])
                && round((float)$aPrice['aligned'], 2) !== round((float)$aPrice['own'], 2);
        }
        $this->log('price alignment ('.$sMode.', category '.$sCategories.', product '.$oMaster->get('id').'): '
            .(empty($aLog) ? 'no colour group on Temu' : implode(', ', $aLog)));

        return $aPrices;
    }

    /**
     * @param array $aGroup SKU => array('price', 'SpecDetails', 'upload'), by reference
     * @param array $aRows members or upload rows
     * @param bool $blUpload
     */
    protected function addToGroup(array &$aGroup, array $aRows, $blUpload) {
        foreach ($aRows as $aRow) {
            // Temu stores the SKU trimmed (the API trims it on upload).
            $sSku = isset($aRow['SKU']) ? trim((string)$aRow['SKU']) : '';
            if ($sSku === '') {
                continue;
            }
            $aGroup[$sSku] = array(
                'price'       => isset($aRow['price']) ? $aRow['price'] : null,
                'SpecDetails' => isset($aRow['SpecDetails']) && is_array($aRow['SpecDetails']) ? $aRow['SpecDetails'] : array(),
                'upload'      => $blUpload,
            );
        }
    }

    /**
     * GetInventoryBySKUs rows of the SKUs; each SKU of a master is looked up at
     * most once per process.
     *
     * @param int $iMasterId
     * @param string[] $aSkus
     * @return array SKU => row, only SKUs the API knows
     * @throws Exception when the lookup failed
     *
     * The API replies with the SKU as Temu stores it; a reply row is matched to
     * the requested SKU the way the API matches it (trimmed, any letter case).
     */
    protected function getInventoryRows($iMasterId, array $aSkus) {
        $sCacheKey = $this->cacheKey($iMasterId);
        if (!isset($this->aInventoryByMaster[$sCacheKey])) {
            $this->aInventoryByMaster[$sCacheKey] = array();
        }
        $aKnown = $this->aInventoryByMaster[$sCacheKey];
        $aMissing = array();
        foreach ($aSkus as $sSku) {
            if (!array_key_exists($sSku, $aKnown)) {
                $aMissing[] = $sSku;
            }
        }
        if (!empty($aMissing)) {
            $aRows = $this->fetchInventoryRows($aMissing);
            $aRequestedByMatchKey = array();
            foreach ($aMissing as $sSku) {
                $aKnown[$sSku] = false;
                $aRequestedByMatchKey[self::matchKey($sSku)][] = $sSku;
            }
            // A row goes to the requested SKU it spells exactly, else to the first
            // requested SKU without a row that differs from it only in letter case.
            $aUnmatched = array();
            foreach ($aRows as $aRow) {
                if (!is_array($aRow) || !isset($aRow['SKU'])) {
                    continue;
                }
                $sReplySku = trim((string)$aRow['SKU']);
                if (in_array($sReplySku, $aMissing, true)) {
                    $aKnown[$sReplySku] = $aRow;
                } else {
                    $aUnmatched[] = $aRow;
                }
            }
            foreach ($aUnmatched as $aRow) {
                $sMatchKey = self::matchKey($aRow['SKU']);
                if (!isset($aRequestedByMatchKey[$sMatchKey])) {
                    continue;
                }
                foreach ($aRequestedByMatchKey[$sMatchKey] as $sSku) {
                    if ($aKnown[$sSku] === false) {
                        $aKnown[$sSku] = $aRow;
                        break;
                    }
                }
            }
            $this->aInventoryByMaster[$sCacheKey] = $aKnown;
        }
        $aOut = array();
        foreach ($aSkus as $sSku) {
            if ($aKnown[$sSku] !== false) {
                $aOut[$sSku] = $aKnown[$sSku];
            }
        }
        return $aOut;
    }

    /**
     * @param array $aRow GetInventoryBySKUs row
     * @return bool
     */
    protected function isOnTemu(array $aRow) {
        return isset($aRow['MarketplaceStatus'])
            && in_array(strtolower((string)$aRow['MarketplaceStatus']), self::$aOnTemuStatuses, true);
    }

    /**
     * The price that counts on Temu: the pending price while a price review is
     * pending, else the live price.
     *
     * @param array $aRow GetInventoryBySKUs row
     * @return float|null
     */
    protected function getEffectiveTemuPrice(array $aRow) {
        if (isset($aRow['PriceDisplayStatus']) && $aRow['PriceDisplayStatus'] === self::PRICE_DISPLAY_PENDING
            && isset($aRow['PendingBasePrice']) && $aRow['PendingBasePrice'] !== ''
        ) {
            $mPrice = $aRow['PendingBasePrice'];
        } else {
            $mPrice = isset($aRow['Price']) ? $aRow['Price'] : null;
        }
        return is_numeric($mPrice) ? (float)$mPrice : null;
    }

    /**
     * Key of a per-process cache entry: the marketplace and the id, so a second
     * Temu marketplace in the same process never reads the first one's data.
     *
     * @param int|string $mId master id or category id
     * @return string
     */
    protected function cacheKey($mId) {
        return $this->getMarketplaceId().'|'.$mId;
    }

    /**
     * @return string the current marketplace id
     */
    protected function getMarketplaceId() {
        return (string)MLModule::gi()->getMarketPlaceId();
    }

    /**
     * @param string $sKey
     * @return mixed
     */
    protected function getConfigValue($sKey) {
        return MLModule::gi()->getConfig($sKey);
    }

    /**
     * @param string $sCatId
     * @return array GetCategoryPath reply
     * @throws Exception
     */
    protected function fetchCategoryPath($sCatId) {
        return MagnaConnector::gi()->submitRequestCached(
            array('ACTION' => 'GetCategoryPath', 'CatId' => $sCatId),
            self::CATEGORY_CACHE_LIFETIME
        );
    }

    /**
     * The prepared categories of the master: the distinct PrimaryCategory of
     * its verified prepared variants on this marketplace, or of all its
     * prepared variants when none is verified. A prepare that failed or is still
     * being edited (e.g. the attribute matching saves its category before the
     * form is sent) does not change the categories of a product on Temu.
     *
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @return string[] empty when no variant is prepared
     */
    protected function loadCategoriesOfMaster(ML_Shop_Model_Product_Abstract $oMaster) {
        $iMasterId = (int)$oMaster->get('id');
        if ($iMasterId <= 0) {
            return array();
        }
        $aVerified = array();
        $aAll = array();
        foreach ($this->fetchPreparedCategoryRows($iMasterId) as $aRow) {
            if (!is_array($aRow) || !isset($aRow['CatId']) || !is_scalar($aRow['CatId']) || (string)$aRow['CatId'] === '') {
                continue;
            }
            $aAll[] = (string)$aRow['CatId'];
            if (isset($aRow['Verified']) && $aRow['Verified'] === 'OK') {
                $aVerified[] = (string)$aRow['CatId'];
            }
        }
        return array_values(array_unique(empty($aVerified) ? $aAll : $aVerified));
    }

    /**
     * @param int $iMasterId
     * @return array list of array('CatId' => string, 'Verified' => string), distinct, without empty categories
     */
    protected function fetchPreparedCategoryRows($iMasterId) {
        $aRows = MLDatabase::getDbInstance()->fetchArray("
            SELECT DISTINCT s.PrimaryCategory AS CatId, s.Verified AS Verified
              FROM magnalister_products p
        INNER JOIN magnalister_temu_prepare s ON s.products_id = p.id
             WHERE p.parentid = ".(int)$iMasterId."
               AND s.mpID = ".(int)MLModule::gi()->getMarketPlaceId()."
               AND s.PrimaryCategory IS NOT NULL
               AND s.PrimaryCategory <> ''
        ");
        return is_array($aRows) ? $aRows : array();
    }

    /**
     * The master's variants that have a Temu prepare row. Read only: the
     * variants are not loaded through $oMaster->getVariants(), which deletes
     * and saves variants.
     *
     * The price is the BasePrice of the shop's PrepareData, the net price the
     * upload sends: a shop subclass of PrepareData knows the shop's tax basis
     * (e.g. Shopify or Magento 2 with prices excluding tax), so members and
     * upload rows are always compared on the same basis.
     *
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @return array list of array('SKU', 'price', 'SpecDetails', 'verified'); a variant whose
     *         price cannot be read gets 'priceFailed' => true and 'message' (its colour is known);
     *         a variant that cannot be read at all is array('SKU' => its SKU from the products
     *         table, 'failed' => true, 'message' => string)
     */
    protected function loadMembers(ML_Shop_Model_Product_Abstract $oMaster) {
        $aRows = $this->loadPreparedVariantRows((int)$oMaster->get('id'));
        if (empty($aRows)) {
            return array();
        }

        $aMembers = array();
        $oPrepareHelper = $this->getPrepareDataHelper();
        foreach ($aRows as $aRow) {
            $aMember = null;
            $sMessage = null;
            try {
                // On Shopware 6 the first price read saves (UPDATEs) the variant row, like
                // every price read of a variant; nothing here deletes or inserts variants.
                $oVariant = $this->loadProduct((int)$aRow['VariantId']);
                // setProduct() resets the fields of the previous variant.
                $oPrepareHelper
                    ->setPrepareList(null)
                    ->setProduct($oVariant)
                    ->setMasterProduct($oMaster);
                $aPrepared = $oPrepareHelper->getPrepareData(array(
                    'SpecDetails' => array('optional' => array('active' => true)),
                ), 'value');
                $aMember = array(
                    'SKU'         => (string)$oVariant->getMarketPlaceSku(),
                    'price'       => null,
                    'SpecDetails' => isset($aPrepared['SpecDetails']) && is_array($aPrepared['SpecDetails']) ? $aPrepared['SpecDetails'] : array(),
                    'verified'    => $aRow['Verified'] === 'OK',
                );
                // The price on its own: a variant with an invalid price keeps its colour.
                $aPrepared = $oPrepareHelper->getPrepareData(array(
                    'BasePrice' => array('optional' => array('active' => true)),
                ), 'value');
                $aMember['price'] = isset($aPrepared['BasePrice']) ? $aPrepared['BasePrice'] : null;
            } catch (Exception $oEx) {
                $sMessage = $oEx->getMessage();
            } catch (Throwable $oEx) { // PHP 7+ (shop code fails with Error/TypeError)
                $sMessage = $oEx->getMessage();
            }
            if ($sMessage === null) {
                $aMembers[] = $aMember;
            } elseif ($aMember !== null) {
                $this->log('price alignment: the price of variant '.$aRow['VariantId'].' could not be read: '.$sMessage);
                $aMember['priceFailed'] = true;
                $aMember['message'] = $sMessage;
                $aMembers[] = $aMember;
            } else {
                $this->log('price alignment: variant '.$aRow['VariantId'].' could not be read: '.$sMessage);
                $aMembers[] = array('SKU' => isset($aRow['SKU']) ? (string)$aRow['SKU'] : '', 'failed' => true, 'message' => $sMessage);
            }
        }
        $oPrepareHelper->resetFields();
        return $aMembers;
    }

    /**
     * @param int $iMasterId
     * @return array list of array('VariantId', 'SKU', 'Verified'); 'SKU' is the raw
     *         MarketplaceIdentSku / MarketplaceIdentId column (general.keytype), as
     *         getMarketPlaceSku() chooses it, without a shop's own clean-up
     */
    protected function loadPreparedVariantRows($iMasterId) {
        if ($iMasterId <= 0) {
            return array();
        }
        $aRows = MLDatabase::getDbInstance()->fetchArray("
            SELECT p.id AS VariantId, p.MarketplaceIdentSku AS IdentSku, p.MarketplaceIdentId AS IdentId, s.Verified AS Verified
              FROM magnalister_products p
        INNER JOIN magnalister_temu_prepare s ON s.products_id = p.id
             WHERE p.parentid = ".$iMasterId."
               AND s.mpID = ".(int)MLModule::gi()->getMarketPlaceId()."
          ORDER BY p.id
        ");
        if (!is_array($aRows)) {
            return array();
        }
        // The column ML_Shop_Model_Product_Abstract::getMarketPlaceSku() chooses.
        $blById = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.keytype')->get('value') == 'pID';
        foreach ($aRows as $iKey => $aRow) {
            $aRows[$iKey]['SKU'] = (string)($blById ? $aRow['IdentId'] : $aRow['IdentSku']);
        }
        return $aRows;
    }

    /**
     * The aligned net price as the upload list's price cell shows it (see
     * ML_Temu_Helper_PriceAlignment::cellPriceFor()). The shop decides the basis
     * of the cell: ML_Temu_Helper_Model_Table_Temu_PrepareData::isBasePriceFromGrossBranch().
     *
     * @param float $fAlignedNet
     * @param float|int|string|null $fTaxPercent tax rate of the variant in percent
     * @return float
     */
    public function getCellPrice($fAlignedNet, $fTaxPercent) {
        return ML_Temu_Helper_PriceAlignment::cellPriceFor(
            $fAlignedNet,
            (bool)$this->getPrepareDataHelper()->isBasePriceFromGrossBranch(),
            $fTaxPercent
        );
    }

    /**
     * @param float $fPrice
     * @return string the price with two decimals, as the sync log shows prices
     */
    private function formatPrice($fPrice) {
        return number_format((float)$fPrice, 2, '.', '');
    }

    /**
     * A PrepareData helper of this service only. The shared one
     * (MLHelper::gi()) belongs to the prepare form and AddItems, which set
     * their own product on it; MLHelper::factory() creates a new instance and
     * still resolves the shop-specific subclass.
     *
     * @return ML_Temu_Helper_Model_Table_Temu_PrepareData
     */
    protected function getPrepareDataHelper() {
        if ($this->oPrepareDataHelper === null) {
            $this->oPrepareDataHelper = MLHelper::factory('Model_Table_Temu_PrepareData');
        }
        return $this->oPrepareDataHelper;
    }

    /**
     * A product by its magnalister_products id, without touching other rows.
     *
     * @param int $iId
     * @return ML_Shop_Model_Product_Abstract
     */
    protected function loadProduct($iId) {
        return MLProduct::factory()->set('id', (int)$iId);
    }

    /**
     * GetInventoryBySKUs for the SKUs, at most INVENTORY_CHUNK_SIZE per request.
     *
     * @param string[] $aSkus
     * @return array the DATA rows of all requests
     * @throws Exception when a request failed
     */
    protected function fetchInventoryRows(array $aSkus) {
        $aRows = array();
        foreach (array_chunk(array_values($aSkus), self::INVENTORY_CHUNK_SIZE) as $aChunk) {
            $aData = array();
            foreach ($aChunk as $sSku) {
                $aData[] = array('SKU' => (string)$sSku);
            }
            $aResponse = $this->submitInventoryRequest(array('ACTION' => 'GetInventoryBySKUs', 'DATA' => $aData));
            if (!is_array($aResponse) || !isset($aResponse['DATA']) || !is_array($aResponse['DATA'])) {
                throw new Exception('GetInventoryBySKUs replied without DATA');
            }
            foreach ($aResponse['DATA'] as $aRow) {
                $aRows[] = $aRow;
            }
        }
        return $aRows;
    }

    /**
     * @param array $aRequest
     * @return array API reply
     * @throws Exception
     */
    protected function submitInventoryRequest(array $aRequest) {
        return MagnaConnector::gi()->submitRequest($aRequest);
    }

    /**
     * The master of a variant, read only.
     *
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @return ML_Shop_Model_Product_Abstract|null
     */
    protected function loadMasterOfVariant(ML_Shop_Model_Product_Abstract $oVariant) {
        $iMasterId = (int)$oVariant->get('parentid');
        if ($iMasterId <= 0) {
            return null;
        }
        return $this->loadProduct($iMasterId);
    }

    /**
     * @return array a build state, see $aStateByMaster
     */
    protected function newState() {
        return array('reasons' => array(), 'mixed' => false, 'notices' => array(), 'category' => '');
    }

    /**
     * @param int|string $iMasterId
     * @param string $sKey key of a build state
     * @return mixed the value of the last build of the master on the current marketplace
     */
    protected function getState($iMasterId, $sKey) {
        $sMasterKey = $this->cacheKey((int)$iMasterId);
        $aState = isset($this->aStateByMaster[$sMasterKey]) ? $this->aStateByMaster[$sMasterKey] : $this->newState();
        return $aState[$sKey];
    }

    /**
     * @param int $iMasterId
     * @param string $sReason
     */
    protected function markUnresolved($iMasterId, $sReason) {
        $this->aStateByMaster[$this->cacheKey((int)$iMasterId)]['reasons'][] = $sReason;
        $this->log('price alignment of product '.(int)$iMasterId.' unresolved: '.$sReason);
    }

    /**
     * @param int $iMasterId
     * @param string $sNotice
     */
    protected function addNotice($iMasterId, $sNotice) {
        $this->aStateByMaster[$this->cacheKey((int)$iMasterId)]['notices'][] = $sNotice;
        $this->log('price alignment of product '.(int)$iMasterId.': '.$sNotice);
    }

    /**
     * @param string $sMessage
     */
    protected function log($sMessage) {
        MLMessage::gi()->addDebug($sMessage);
    }
}
