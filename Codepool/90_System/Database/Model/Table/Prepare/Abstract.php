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
 * (c) 2010 - 2022 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
abstract class ML_Database_Model_Table_Prepare_Abstract extends ML_Database_Model_Table_Abstract {

    /**
     * Fields that should be stored in PrepareLongText table
     * Format: 'legacy_field_name' => 'id_field_name'
     * Example: 'shopvariation' => 'shopvariationid'
     *
     * Override in child class to enable LongText support
     * @var array
     */
    protected $aLongTextFields = array();

    /**
     * Cache TextId values loaded from database
     * Used to preserve TextId when form doesn't send data during batch submit
     * @var array
     */
    protected $aLoadedTextIds = array();

    /**
     * Flag to prevent load() from reloading long text fields during save()
     * @var bool
     */
    protected $skipLoadingLongText = false;

    /**
     * field name for join magnalister_product.id
     * @return string
     */
    public function getProductIdFieldName() {
        return 'products_id';
    }

    /**
     * field name for marketplaceid
     * @return string
     */
    public function getMarketplaceIdFieldName() {
        return 'mpid';
    }
    
    /**
     * field name for prepared-status
     * @return string
     */
    public function getPreparedStatusFieldName() {
        return 'verified';
    }
    
    /**
     * possible values array(key=>translated) of $this->getPreparedFieldName()
     * @return array
     */
    public function getPreparedFieldFilterValues () {
        return MLI18n::gi()->get(ucfirst(MLModule::gi()->getMarketPlaceName()) . '_Productlist_Filter_aPreparedStatus');
    }
    /**
     * array of translated values for productlists
     * @return array
     */
    public function getPreparedProductListValues () {
        return MLI18n::gi()->getGlobal(ucfirst(MLModule::gi()->getMarketPlaceName()) . '_Productlist_Cell_aPreparedStatus');
    }
    
    /**
     * field value for successfully prepared item of $this->getPreparedFieldName()
     * @return string
     */
    public function getIsPreparedValue () {
        return 'OK';
    }
    
    /**
     * field name for prepared-type if exists
     * @return string|null
     */
    public function getPreparedTypeFieldName () {
        return null;
    }
    
    /**
     * field name for prepared-timestamp
     * @return string
     */
    public function getPreparedTimestampFieldName () {
        return 'preparedts';
    }

    public function init($blForce = false) {
        parent::init($blForce);
        if ($blForce && $this->hasPreparedTimestampField()) {
            // Existing rows contain local wall-clock times with no recoverable timezone.
            $this->aFields['PreparedTSIsUTC'] = array(
                'Type' => 'tinyint(1) unsigned', 'Null' => self::IS_NULLABLE_NO,
                'Default' => 0, 'Extra' => '', 'Comment' => 'PreparedTS is stored in UTC'
            );
        }
        return $this;
    }

    /**
     * Only real prepare tables carry the prepared timestamp. Other subclasses (PrepareLongText,
     * MarketplaceSyncFilter, ShopifyAttribute) must neither get the UTC column nor the fallback.
     * @return bool
     */
    protected function hasPreparedTimestampField() {
        return array_key_exists(strtolower($this->getPreparedTimestampFieldName()), array_change_key_case($this->aFields, CASE_LOWER));
    }

    /** Ensure sessions surviving an update also get the UTC column before any reads or writes. */
    protected function runOncePerRequest() {
        if ($this->hasPreparedTimestampField()
            && !MLDatabase::getDbInstance()->columnExistsInTable('PreparedTSIsUTC', $this->sTableName)
        ) {
            parent::runOnceSession();
        }
        return parent::runOncePerRequest();
    }

    /**
     * Single default for the prepared timestamp (the isInsertCurrentTime flag is not used for it).
     */
    protected function insert() {
        if ($this->hasPreparedTimestampField() && empty($this->aData[$this->getPreparedTimestampFieldName()])) {
            MLHelper::gi('PreparedTimestamp')->applyTo($this);
        }
        return parent::insert();
    }

    public function isVariationMatchingSupported() {
        return false;
    }

    public function getPrimaryCategoryFieldName() {
        return 'PrimaryCategory';
    }

    public function getShopVariationFieldName() {
        return 'ShopVariation';
    }

    /**
     * Get the factory name for prepare longtext model
     * Auto-generates based on marketplace name (e.g., 'amazon_preparelongtext', 'ebay_preparelongtext')
     * Can be overridden in child class if needed
     * @return string
     */
    protected function getPrepareLongTextFactoryName() {
        return strtolower(MLModule::gi()->getMarketPlaceName(false)) . '_preparelongtext';
    }

    /**
     * Load long text fields from PrepareLongText table
     * Called from load() in child classes that support LongText
     *
     * @return void
     */
    protected function loadLongTextFields() {
        if (empty($this->aLongTextFields)) {
            return;
        }

        foreach ($this->aLongTextFields as $sFieldName => $sIdFieldName) {
            $sNameLower = strtolower($sFieldName);

            // Check if *Id field has TextId
            $sTextId = isset($this->aData[$sIdFieldName]) ? $this->aData[$sIdFieldName] : null;

            // Cache loaded TextId for later use in save()
            if ($sTextId !== null && $sTextId !== '') {
                $this->aLoadedTextIds[$sIdFieldName] = $sTextId;
            }

            if ($sTextId !== null && $sTextId !== '') {
                // Skip loading longtext if we're in save() process
                if ($this->skipLoadingLongText) {
                    continue;
                }

                try {
                    $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                    $sJsonValue = $oLongText->getValue($sTextId, $sNameLower);

                    if ($sJsonValue !== null && $sJsonValue !== '') {
                        // Store JSON string - parent::get() will auto-decode
                        $this->aData[$sFieldName] = $sJsonValue;
                    }
                } catch (Exception $oEx) {
                    MLMessage::gi()->addDebug('PrepareLongText load failed: ' . $oEx->getMessage());
                }
            }
        }
    }

    /**
     * Save long text fields to PrepareLongText table
     * Called from save() in child classes that support LongText
     *
     * This method handles:
     * 1. Fetching existing TextIds if cache is empty
     * 2. Processing each longtext field (hash, save, update ID)
     * 3. Setting flag and calling parent::save()
     *
     * @return $this
     */
    protected function saveLongTextFields() {
        if (empty($this->aLongTextFields)) {
            return parent::save();
        }

        // If cache is empty and primary keys are set,
        // fetch existing TextId values from database BEFORE processing longtext fields
        if (empty($this->aLoadedTextIds)) {
            $bHasPrimaryKeys = true;
            foreach ($this->aKeys as $sKey) {
                if (!isset($this->aData[$sKey]) || $this->aData[$sKey] === null) {
                    $bHasPrimaryKeys = false;
                    break;
                }
            }

            if ($bHasPrimaryKeys) {
                foreach ($this->aLongTextFields as $sFieldName => $sIdFieldName) {
                    $aWhere = array();
                    foreach ($this->aKeys as $sKey) {
                        $aWhere[] = $sKey . " = '" . MLDatabase::getDbInstance()->escape($this->aData[$sKey]) . "'";
                    }
                    $sWhere = implode(' AND ', $aWhere);

                    $sSql = "SELECT " . $sIdFieldName . " FROM " . $this->sTableName . " WHERE " . $sWhere . " LIMIT 1";

                    try {
                        $sExistingTextId = MLDatabase::getDbInstance()->fetchOne($sSql);
                        if ($sExistingTextId !== null && $sExistingTextId !== '') {
                            $this->aLoadedTextIds[$sIdFieldName] = $sExistingTextId;
                        }
                    } catch (Exception $oEx) {
                        MLMessage::gi()->addDebug('Failed to fetch existing TextId: ' . $oEx->getMessage());
                    }
                }
            }
        }

        // Process each longtext field
        foreach ($this->aLongTextFields as $sFieldName => $sIdFieldName) {
            $sNameLower = strtolower($sFieldName);
            $mValue = isset($this->aData[$sFieldName]) ? $this->aData[$sFieldName] : null;

            // Handle null or empty values
            if ($mValue === null || $mValue === '' || (is_array($mValue) && empty($mValue))) {
                $sExistingTextId = isset($this->aLoadedTextIds[$sIdFieldName]) ? $this->aLoadedTextIds[$sIdFieldName] : null;

                if ($sExistingTextId !== null && $sExistingTextId !== '') {
                    // Preserve existing TextId
                    $this->aData[$sIdFieldName] = $sExistingTextId;
                    $this->aData[$sFieldName] = null;
                } else {
                    // Clear both fields
                    $this->aData[$sIdFieldName] = null;
                    $this->aData[$sFieldName] = null;
                }
                continue;
            }

            // Generate TextId (SHA256 hash)
            $sJsonValue = is_array($mValue) ? json_encode($mValue) : $mValue;
            $sTextId = hash('sha256', $sJsonValue);

            try {
                // Save to PrepareLongText table
                $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                $oLongText->set('textid', $sTextId)->set('referencefieldname', $sNameLower);

                if (!$oLongText->exists()) {
                    $oLongText->set('value', $sJsonValue)->save();
                }
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug('PrepareLongText save failed: ' . $oEx->getMessage());
            }

            // Update *Id field and clear legacy field
            $this->aData[$sIdFieldName] = $sTextId;
            $this->aData[$sFieldName] = null;
        }

        // Set flag to prevent parent::save() → load() from reloading longtext
        $this->skipLoadingLongText = true;

        $result = parent::save();

        $this->skipLoadingLongText = false;

        return $result;
    }

    /**
     * Preserve longtext field values before any get() calls that might trigger load()
     * Returns array of preserved values that should be restored after get() calls
     *
     * @return array
     */
    protected function preserveLongTextValues() {
        $aPreserved = array();
        foreach ($this->aLongTextFields as $sFieldName => $sIdFieldName) {
            if (isset($this->aData[$sFieldName])) {
                $aPreserved[$sFieldName] = $this->aData[$sFieldName];
            }
        }
        return $aPreserved;
    }

    /**
     * Restore longtext field values after get() calls that might have triggered load()
     *
     * @param array $aPreserved Array from preserveLongTextValues()
     * @return void
     */
    protected function restoreLongTextValues($aPreserved) {
        foreach ($aPreserved as $sFieldName => $mValue) {
            $this->aData[$sFieldName] = $mValue;
        }
    }
}
