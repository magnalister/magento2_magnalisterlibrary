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

class ML_Walmart_Model_Table_Walmart_Prepare extends ML_Database_Model_Table_Prepare_Abstract {

    protected $sTableName = 'magnalister_walmart_prepare';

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

        // Product identification (MP_ITEM 5.0 Orderable/Visible). Title, ProductIdType,
        // ProductId, Brand, MsrpPrice, ShippingWeight, FulfillmentLagTime,
        // CountryOfOrigin and KeyFeatures are no longer read or written: these
        // fields are matched in CategoryIndependentShopVariation. The columns stay
        // so existing shops lose no data.
        'Title' => array(
            'Type' => 'varchar(255)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'productName (Walmart requires 10-199 chars)'
        ),
        'Description' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'shortDescription'
        ),
        'SKU' => array(
            'Type' => 'varchar(128)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Walmart sku (max 50 chars)'
        ),
        // Product identifier
        'ProductIdType' => array(
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'NULL or empty = Config › Prepare; AUTO, UPC, EAN, ISBN, GTIN, EXEMPT'
        ),
        'ProductId' => array(
            'Type' => 'varchar(32)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'typed code of a product without variants; NULL = the Config › Prepare sources'
        ),
        'Brand' => array(
            'Type' => 'varchar(128)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'brand (required in nearly all product types)'
        ),

        // Category mapping (Walmart Product Type taxonomy)
        // The item's one productType - Walmart has no primary/secondary category.
        'PrimaryCategory' => array(
            'Type' => 'varchar(255)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Walmart Product Type key'
        ),

        // MSRP (decimal USD, no cents conversion); the selling price is never
        // prepared - PriceAndStock computes it from Config › Price
        'MsrpPrice' => array(
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'msrp'
        ),

        // Shipping (Orderable required)
        'ShippingWeight' => array(
            'Type' => 'decimal(15,4)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'ShippingWeight in lbs (required per SKU)'
        ),
        // Default NULL (not 0): the React matching save creates rows before the
        // first form save, and a stored 0 would win over the Config › Prepare value.
        'FulfillmentLagTime' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'fulfillmentLagTime 0-99 days (>=2 needs Lag Time Exemption)'
        ),

        // Compliance (Orderable/Visible required)
        'CountryOfOrigin' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'country_of_origin_substantial_transformation (country NAME enum)'
        ),

        // Content
        'KeyFeatures' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'keyFeatures JSON array (required every product type)'
        ),

        // Images (JSON array of image URLs — URL-based, no CDN pre-upload)
        'Images' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'productSecondaryImageURL JSON'
        ),
        'MainImage' => array(
            'Type' => 'varchar(512)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'mainImageUrl (public URL, required)'
        ),

        // Variation/attribute matching (JSON via PrepareLongText)
        'ShopVariation' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Shop to Walmart attribute matching JSON (legacy - use ShopVariationId)'
        ),
        'ShopVariationId' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'TextId reference to magnalister_walmart_prepare_longtext'
        ),
        // Product-type-independent matching (product name, brand, key features,
        // MSRP, barcode + type, country of origin, shipping weight, lag time):
        // its own column, so saving one matching block never overwrites the other
        'CategoryIndependentShopVariation' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Product-type-independent attribute matching JSON (legacy - use CategoryIndependentShopVariationId)'
        ),
        'CategoryIndependentShopVariationId' => array(
            'Type' => 'varchar(64)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'TextId reference to magnalister_walmart_prepare_longtext'
        ),

        // Verification status
        'Verified' => array(
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Verification status: OK, ERROR, OPEN'
        ),
        'PrepareError' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'JSON list of "field: message" lines of the last verify'
        ),

        // Timestamps
        'PreparedTS' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Preparation timestamp'
        ),

        // Prepare type. No variation theme columns: the variant keys come from the
        // matched variation_dim_* rows when the item is built (ItemShape).
        'preparetype' => array(
            'Type' => 'varchar(16)', 'Null' => self::IS_NULLABLE_YES, 'Default' => 'apply', 'Extra' => '', 'Comment' => 'Prepare type'
        ),
    );

    protected $aTableKeys = array(
        'UniqueEntry' => array('Non_unique' => '0', 'Column_name' => 'mpID, products_id'),
        'UC_shopvariation_id' => array('Non_unique' => '1', 'Column_name' => 'ShopVariationId'),
        'UC_cishopvariation_id' => array('Non_unique' => '1', 'Column_name' => 'CategoryIndependentShopVariationId'),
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

    /**
     * Most-used leaf productTypes among already prepared products, as
     * "path &gt; to &gt; leaf" labels keyed by category id. Feeds the Product
     * Type dropdown of the prepare form (ConfigData::primaryCategoryField()).
     *
     * @param string $sClass categories table ident
     * @param string $sField prepare-table column holding the category id
     * @return array
     */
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

    /**
     * The Product Type dropdown's list, straight from PrimaryCategory: a
     * Walmart item has exactly one productType (Visible holds one productType
     * key), so there is no TopPrimaryCategory copy as on Temu or Otto.
     *
     * @return array category id => "path &gt; to &gt; productType"
     */
    public function getTopPrimaryCategories() {
        return $this->getTopCategories('walmart_categoriesmarketplace', 'primarycategory');
    }

    /**
     * The variants of a master the Upload tab can send: prepared and verified
     * (Otto/Temu pattern).
     *
     * @param ML_Database_Model_Table_Abstract|int $mProduct master product or its id
     * @return int
     */
    public function getVariantCount($mProduct) {
        $iMasterProductId = (int)($mProduct instanceof ML_Database_Model_Table_Abstract ? $mProduct->get('id') : $mProduct);
        $sSql = "
            SELECT COUNT(*)
              FROM ".MLDatabase::factory('product')->getTableName()." product
        INNER JOIN ".$this->sTableName." prepare ON prepare.products_id = product.id
             WHERE product.parentid = ".$iMasterProductId."
               AND prepare.mpid = ".(int)MLModule::gi()->getMarketPlaceId()."
               AND prepare.verified = 'OK'
        ";
        return (int)MLDatabase::getDbInstance()->fetchOne($sSql);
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

}
