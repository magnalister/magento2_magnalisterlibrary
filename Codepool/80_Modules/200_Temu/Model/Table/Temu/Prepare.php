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

MLFilesystem::gi()->loadClass('Database_Model_Table_Prepare_Abstract');

class ML_Temu_Model_Table_Temu_Prepare extends ML_Database_Model_Table_Prepare_Abstract {

    protected $sTableName = 'magnalister_temu_prepare';

    protected $aFields = array(
        // Primary keys
        'products_id' => array(
            'isKey' => true,
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_NO, 'Default' => null, 'Extra' => '', 'Comment' => 'Shop product ID'
        ),
        'mpID' => array(
            'isKey' => true,
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment' => 'Marketplace ID'
        ),

        // Product identification
        'Title' => array(
            'Type' => 'varchar(500)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Product title (max 500 chars for Temu)'
        ),
        'Description' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Product description (max 2000 chars per Temu API)'
        ),
        'SKU' => array(
            'Type' => 'varchar(128)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'External SKU'
        ),
        'EAN' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Product EAN/barcode'
        ),

        // Category mapping
        'PrimaryCategory' => array(
            'Type' => 'varchar(50)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Temu category ID'
        ),
        'TopPrimaryCategory' => array(
            'Type' => 'varchar(50)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Top level category ID'
        ),

        // Pricing (stored as decimal, converted to cents during upload)
        'Price' => array(
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Selling price'
        ),
        'MsrpPrice' => array(
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'MSRP/suggested retail price'
        ),

        // Images (JSON array of image URLs)
        'Images' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Gallery images JSON'
        ),
        'MainImage' => array(
            'Type' => 'varchar(512)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Main product image URL'
        ),

        // Shipping/delivery
        'ProcessingTime' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '3', 'Extra' => '', 'Comment' => 'Processing time in days'
        ),
        'ShippingType' => array(
            'Type' => 'varchar(32)', 'Null' => self::IS_NULLABLE_YES, 'Default' => 'PARCEL', 'Extra' => '', 'Comment' => 'Shipping type'
        ),

        // Variation/attribute matching (JSON)
        'ShopVariation' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Shop to Temu attribute matching JSON (legacy - use ShopVariationId)'
        ),
        'ShopVariationId' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'TextId reference to magnalister_temu_prepare_longtext'
        ),
        'CategoryIndependentShopVariation' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Category-independent attributes JSON (legacy - use CategoryIndependentShopVariationId)'
        ),
        'CategoryIndependentShopVariationId' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'TextId reference to magnalister_temu_prepare_longtext'
        ),

        // Verification status
        'Verified' => array(
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Verification status: OK, ERROR'
        ),
        'PrepareError' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Preparation error message'
        ),

        // Timestamps
        'PreparedTS' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Preparation timestamp'
        ),

        // Prepare type and variation theme
        'preparetype' => array(
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => 'apply', 'Extra' => '', 'Comment' => 'Prepare type'
        ),
        'variation_theme' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Variation theme JSON'
        ),
        'VariationThemeBlacklist' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Blacklisted variation themes'
        ),

        // Category display
        'PrimaryCategoryId' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Category Id'
        ),

        'PrimaryCategoryName' => array(
            'Type' => 'varchar(255)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Category display name'
        ),

        // Bullet points
        'BulletPoints' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'JSON array of up to 6 bullet points'
        ),

        // Shipping
        'CostTemplateId' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Shipping cost template ID'
        ),
//        'ShipmentLimitDay' => array(
//            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Shipment limit days: 0, 1, or 2'
//        ),

        // Upload tracking
        'Transferred' => array(
            'Type' => 'tinyint(4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Transfer status'
        ),
        'deletedBy' => array(
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '', 'Extra' => '', 'Comment' => 'Deletion source'
        ),
        'StartTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Upload start time'
        ),
    );

    protected $aTableKeys = array(
        'UniqueEntry' => array('Non_unique' => '0', 'Column_name' => 'mpID, products_id'),
        'UC_shopvariation_id' => array('Non_unique' => '1', 'Column_name' => 'ShopVariationId'),
        'UC_catindep_shopvariation_id' => array('Non_unique' => '1', 'Column_name' => 'CategoryIndependentShopVariationId'),
    );

    /**
     * Fields that should be stored in PrepareLongText table
     * @var array
     */
    protected $aLongTextFields = array(
        'shopvariation' => 'shopvariationid',
        'categoryindependentshopvariation' => 'categoryindependentshopvariationid',
    );

    /**
     * Override load() to fetch long text fields from PrepareLongText table
     * @return $this
     */
    public function load() {
        $return = parent::load();
        $this->loadLongTextFields();
        return $return;
    }

    /**
     * Override save() to save long text data to PrepareLongText table
     * @return $this
     */
    public function save() {
        return $this->saveLongTextFields();
    }

    protected function setDefaultValues() {
        try {
            $sId = MLRequest::gi()->get('mp');
            if (is_numeric($sId)) {
                $this->set('mpid', $sId);
            }
        } catch (Exception $oEx) {

        }
        return $this;
    }

    public function set($sName, $mValue) {
        $sName = strtolower($sName);
        if ($sName == 'starttime' && $mValue !== null) {
            $iTime = strtotime(str_replace('/', '-', $mValue));
            $mValue = empty($iTime) ? null : date('Y-m-d H:i:s', $iTime);
        } elseif (in_array($sName, array('price', 'buyitnowprice')) && $mValue !== null) {
            $mValue = (float)str_replace(',', '.', $mValue);
        }
        if (
            $mValue !== null
            && in_array($sName, array('primarycategory'))
        ) {
            $this->set('top'.$sName, $mValue);
        }
        return parent::set($sName, $mValue);
    }

    public function getVariantCount($mProduct) {
        $iMasterProductId = (int)(
        $mProduct instanceof ML_Database_Model_Table_Abstract ? $mProduct->get('id') : $mProduct
        );
        $sSql = "
            SELECT COUNT(*)
            FROM magnalister_products p
            INNER JOIN magnalister_temu_prepare s ON p.id = s.products_id
            WHERE     p.parentid = '".$iMasterProductId."'
                  AND s.mpid = '".MLRequest::gi()->get('mp')."'
                  AND s.verified = 'OK'
        ";
        return MLDatabase::getDbInstance()->fetchOne($sSql);
    }

    protected function getTopCategories($sClass, $sField) {
        $aCats = array();
        $oCat = MLDatabase::factory($sClass);
        /* @var $oCat ML_Modul_Model_Table_Categories_Abstract */
        $query = "
            SELECT ".$sField."
            FROM ".$this->sTableName." prepare
            INNER JOIN ".MLDatabase::factory('product')->getTableName()." product on product.id = prepare.products_id
            INNER JOIN ".$oCat->getTableName()." cat on cat.categoryid = ".$sField."
            WHERE prepare.mpid = ".MLModule::gi()->getMarketPlaceId()."
            GROUP BY ".$sField."
            ORDER BY count(".$sField.")/count(product.parentid)+count(distinct product.parentid)-1 desc
            LIMIT 10
        ";

        foreach (MLDatabase::getDbInstance()->fetchArray($query, true) as $iCatId) {
            $oCat->init(true)->set('CategoryID', $iCatId);
            // getCategoryPath() already includes the leaf category itself as its first element,
            // so seed with an empty string (not the leaf name) to avoid duplicating the leaf.
            $sCat = '';
            foreach ($oCat->getCategoryPath() as $oParentCat) {
                $sCat = $oParentCat->get('CategoryName').' &gt; '.$sCat;
            }
            $sCat = substr($sCat, 0, -6); // strip trailing ' &gt; '

            $aCats[$iCatId] = $sCat;
        }

        return $aCats;
    }

    public function getTopPrimaryCategories() {
        return $this->getTopCategories('temu_categoriesmarketplace', 'topprimarycategory');
    }

    public function getCategoryIndependentShopVariationFieldName() {
        return 'CategoryIndependentShopVariation';
    }

    /**
     * Get the shop variation field name for attribute matching
     *
     * @return string
     */
    public function getShopVariationFieldName() {
        return 'ShopVariation';
    }

    /**
     * Get the primary category field name
     *
     * @return string
     */
    public function getPrimaryCategoryFieldName() {
        return 'PrimaryCategory';
    }

    /**
     * Check if a product is prepared
     *
     * @param int $iProductId
     * @return bool
     */
    public function isPrepared($iProductId) {
        $this->init()->set('products_id', $iProductId);
        return $this->exists() && $this->get('Verified') === 'OK';
    }

    /**
     * Get all prepared products for a category
     *
     * @param string $sCategoryId
     * @return array
     */
    public function getProductsByCategory($sCategoryId) {
        $sQuery = "
            SELECT products_id
            FROM {$this->sTableName}
            WHERE mpID = '".MLRequest::gi()->get('mp')."'
              AND PrimaryCategory = '".MLDatabase::getDbInstance()->escape($sCategoryId)."'
              AND Verified = 'OK'
        ";
        return MLDatabase::getDbInstance()->fetchArray($sQuery, true);
    }
}
