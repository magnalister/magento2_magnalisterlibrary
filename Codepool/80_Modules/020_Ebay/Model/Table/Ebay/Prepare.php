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

class ML_Ebay_Model_Table_Ebay_Prepare extends ML_Database_Model_Table_Prepare_Abstract {

    protected $sTableName = 'magnalister_ebay_prepare';

    protected $aFields = array (
        'products_id'  => array (
            'isKey' => true,
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'PreparedTS'   => array (
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'StartTime'    => array (
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'mpID'         => array (
            'isKey' => true,
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'Title'        => array (
            'Type' => 'varchar(80)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'Subtitle'     => array (
            'Type' => 'varchar(55)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'Description'  => array (
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>'', 'Collation' => 'utf8mb4_unicode_ci'
        ),
        'DescriptionMobile'  => array (
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>'', 'Collation' => 'utf8mb4_unicode_ci'
        ),
        'PictureURL'   => array (
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'VariationDimensionForPictures'   => array (
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'VariationPictures'   => array (
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'GalleryType'  => array (
            'Type' => 'enum(\'Gallery\',\'None\',\'Plus\')', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'Gallery', 'Extra' => '', 'Comment'=>''
        ),
        'ConditionID'  => array (
            'Type' => 'int(4)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'ConditionDescription'  => array (
            'Type' => 'varchar(1000)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'ConditionDescriptors'  => array (
            'Type' => 'varchar(1000)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'StartPrice'   => array (
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'BuyItNowPrice'                 => array (
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'StrikePrice'   => array (
            'Type' => "enum('false','true')", 'Null' => self::IS_NULLABLE_NO, 'Default' => 'false', 'Extra' => '', 'Comment'=>''
        ),
        'currencyID'   => array (
            'Type' => 'varchar(3)', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'EUR', 'Extra' => '', 'Comment'=>''
         ),
        'Site'         => array (
            'Type' => 'varchar(32)', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'Germany', 'Extra' => '', 'Comment'=>''
        ),
        'PrimaryCategory'               => array (
            'Type' => 'int(10)', 'Null' => self::IS_NULLABLE_NO, 'Default' => 0, 'Extra' => '', 'Comment'=>''
        ),
        'PrimaryCategoryName'           => array(
            'Type' => 'varchar(256)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment' => ''
        ),
        'SecondaryCategory'             => array (
            'Type' => 'int(10)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'SecondaryCategoryName'         => array(
            'Type' => 'varchar(256)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => ''
        ),
        'StoreCategory'                 => array (
            'Type' => 'bigint(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'StoreCategory2'                => array (
            'Type' => 'bigint(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'PrimaryCategoryAttributes'     => array (
            'Type' => 'text', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'SecondaryCategoryAttributes'   => array (
            'Type' => 'text', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'ShopVariation' => array(
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'only apply (legacy - contains JSON)'
        ),
        'ShopVariationId'          => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'TextId reference to magnalister_ebay_prepare_longtext'
        ),
        'VariationThemeBlacklist' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => ''
        ),
        'ListingType'  => array (
            'Type' => 'enum(\'Chinese\',\'FixedPriceItem\',\'StoresFixedPrice\')', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'FixedPriceItem', 'Extra' => '', 'Comment'=>''
        ),
        'ListingDuration'               => array (
            'Type' => 'varchar(10)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'DispatchTimeMax'               => array (//cant make it to int for compatibility with older versions
            'Type' => 'varchar(10)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'PrivateListing'                => array (
            'Type' => 'enum(\'0\',\'1\')', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'AutoPay'                       => array (
            'Type' => 'enum(\'0\',\'1\')', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'BestOfferEnabled'              => array (
            'Type' => 'enum(\'0\',\'1\')', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'paymentsellerprofile'                => array (
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'PaymentMethods'                => array (
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'shippingsellerprofile'                => array (
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'ShippingLocal'                 => array (
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'ShippingLocalProfile'          => array (
            'Type' => 'int(12)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'ShippingLocalDiscount'         => array (
            'Type' => 'tinyint(1)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'ShippingInternational'         => array (
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'ShippingInternationalProfile'  => array (
            'Type' => 'int(12)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
        'ShippingInternationalDiscount' => array (
            'Type' => 'tinyint(1)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'Transferred'  => array (
            'Type' => 'tinyint(1)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment'=>''
        ),
        'Verified'     => array (
            'Type' => "enum('OK','ERROR','OPEN')", 'Null' => self::IS_NULLABLE_NO, 'Default' => 'OPEN', 'Extra' => '', 'Comment'=>''
        ),
        'ErrorCode'     => array (
            'Type' => 'varchar(10)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'productRequired'     => array (
            'Type' => "enum('false','true')", 'Null' => self::IS_NULLABLE_YES, 'Default' => 'false', 'Extra' => '', 'Comment'=>''
        ),
        'ePID'     => array (
            'Type' => 'varchar(43)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'deletedBy'    => array (
            'Type' => 'enum(\'\',\'empty\',\'Sync\',\'Button\',\'expired\',\'notML\')', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'topPrimaryCategory'            => array (
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'topSecondaryCategory'          => array (
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'topStoreCategory'              => array (
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'topStoreCategory2'             => array (
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment'=>''
        ),
        'mwst'   => array (
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment'=>''
        ),
    );

    protected $aTableKeys = array(
        'UniqueEntry' => array('Non_unique' => '0', 'Column_name' => 'mpID, products_id'),
        'UC_shopvariation_id' => array('Non_unique' => '1', 'Column_name' => 'ShopVariationId'),
        // the Attributes Matching tab and the preparation preview look prepared products up by category
        'IDX_mpid_primarycategory' => array('Non_unique' => '1', 'Column_name' => 'mpID, PrimaryCategory'),
        'IDX_mpid_secondarycategory' => array('Non_unique' => '1', 'Column_name' => 'mpID, SecondaryCategory'),
    );

    /**
     * Fields that should be stored in PrepareLongText table
     * Overrides parent's empty array to enable LongText support
     * @var array
     */
    protected $aLongTextFields = array(
        'shopvariation' => 'shopvariationid'
    );

    /**
     * StartPrice was before possible as "frozen-price". Now StartPrice is null, if not chinese
     * set StartPrice to null, if not chinese
     * @deprecated since 3488
     */
    protected function runOnceSession(){
        //it is very old change, and fozen price couldn't be stored anywhere
//         if(MLDatabase::getDbInstance()->tableExists($this->sTableName)){
//            MLDatabase::getDbInstance()->update($this->getTableName(), array('StartPrice'=>null), array('ListingType'=>'FixedPriceItem'));
//            MLDatabase::getDbInstance()->update($this->getTableName(), array('StartPrice'=>null), array('ListingType'=>'StoresFixedPrice'));
//         }
        parent::runOnceSession();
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

    /**
     * Override load() to fetch long text fields from PrepareLongText table
     * Uses common logic from parent class
     * @return $this
     */
    public function load() {
        $return = parent::load();
        $this->loadLongTextFields();
        return $return;
    }

    /**
     * Override save() to save long text data to PrepareLongText table
     *
     * eBay-specific: Handles category names before calling common LongText save logic.
     * Uses preserve/restore pattern because get() calls trigger load() which overwrites aData.
     *
     * @return $this
     */
    public function save() {
        // Preserve longtext values before get() calls that trigger load()
        $aPreserved = $this->preserveLongTextValues();

        // eBay-specific: Handle category names
        // Note: get() calls here may trigger load() which overwrites aData
        foreach (array('primarycategory', 'secondarycategory') as $sCatType) {
            if ($this->get($sCatType) !== null) {
                $this->set($sCatType.'name', MLDatabase::factory('ebay_categories')->set('categoryid', $this->get($sCatType))->getCategoryPath(false));
            }
        }

        // Restore longtext values after potential load() overwrites
        $this->restoreLongTextValues($aPreserved);

        // Use common LongText save logic from parent
        return $this->saveLongTextFields();
    }
    public function set($sName, $mValue) {
        $sName = strtolower($sName);
        /*if (in_array($sName, array('primarycategory', 'secondarycategory'))) {
            if ($mValue !== null) {// this code is now during saving - its more performant @see self::save()
                $this->set($sName.'name', MLDatabase::factory('ebay_categories')->set('categoryid', $mValue)->getCategoryPath(false));
            }
        } else*/
        if ($sName == 'starttime' && $mValue !== null) {
            $iTime = strtotime(str_replace('/', '-', $mValue));
            $mValue = empty($iTime) ? null : date('Y-m-d H:i:s', $iTime);
        } elseif (in_array($sName, array('price', 'startprice', 'buyitnowprice')) && $mValue !== null) {
            // empty value stays empty (null), otherwise it would be saved as price 0
            $mValue = trim((string)$mValue) === '' ? null : (float)str_replace(',', '.', $mValue);
        } elseif (
            in_array($sName, array('shippinglocaldiscount', 'shippinginternationaldiscount')) &&
            is_bool($mValue)
        ) {
            $mValue = ($mValue === false ? 0 : 1);
        }
        return parent::set($sName, $mValue);
    }

    public function getVariantCount($mProduct) {
        $iMasterProductId = (int)(
            $mProduct instanceof ML_Database_Model_Table_Abstract
            ? $mProduct->get('id')
            : $mProduct
        );
        $sSql = "
            SELECT COUNT(*)
            FROM magnalister_products p
            INNER JOIN magnalister_ebay_prepare s ON p.id = s.products_id
            WHERE     p.parentid = '".$iMasterProductId."'
                  AND s.mpid = '".MLRequest::gi()->get('mp')."'
                  AND s.verified = 'OK'
        ";
        return MLDatabase::getDbInstance()->fetchOne($sSql);
    }

    /**
     * field name for prepared-type if exists
     * @return string|null
     */
    public function getPreparedTypeFieldName () {
        return 'listingtype';
    }

    public function isVariationMatchingSupported() {
        return true;
    }
}
