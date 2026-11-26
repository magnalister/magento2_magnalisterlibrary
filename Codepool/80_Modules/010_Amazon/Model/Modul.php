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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

class ML_Amazon_Model_Modul extends ML_Modul_Model_Modul_Abstract {

    /**
     * Prefix of the 'leadtimetoship' configuration value when the handling time is taken from a
     * shop product field instead of a fixed number of days. The prefix keeps both kinds of value
     * in one configuration key without a fixed value ever colliding with a shop field key.
     */
    const LEADTIMETOSHIP_PRODUCTFIELD_PREFIX = 'productfield:';

    /**
     * Longest handling time amazon accepts.
     */
    const LEADTIMETOSHIP_MAX_DAYS = 30;

    /**
     * Result of the shop capability getHandlingTimeSourceValues(), null as long as the shop has not
     * been asked yet. Static because one request builds a form more than once - saving the
     * configuration builds it twice, and a product preparation asks per item - and for Shopify the
     * answer costs a query.
     *
     * @var array|null
     */
    protected static $aHandlingTimeSourceValues = null;

    protected $amazonSite = null;
    protected $currency = null;


    public function isConfigured() {
        $bReturn = parent::isConfigured();
        if ($bReturn) {
            if (!$this->ifCurrencyAvailable()) {
                return false;
            }
            $this->checkShippingTemplate();
        }

        return $bReturn;
    }
    
    /**
     *
     * @var ML_Shop_Model_Price_Interface $oPrice 
     */
    protected $oPrice = null;

    public function getMarketPlaceName($blIntern = true){
        return $blIntern ? 'amazon' : MLI18n::gi()->get('sModuleNameAmazon');
    }

    public function getStockConfig($sType = null) {
        return array(
            'type' => $this->getConfig('quantity.type'),
            'value' => $this->getConfig('quantity.value'),
            'max' => $this->getConfig('maxquantity'),
        );
    }

    public function getPublicDirLink(){
        $aResponse=MagnaConnector::gi()->submitRequestCached(array(
            'ACTION'=>'GetPublicDir',
        ), 8 * 60 * 60);
        if(isset($aResponse['DATA']) && $aResponse['STATUS']=='SUCCESS'){
            return $aResponse['DATA'];
        }else{
            throw new Exception('GetPublicDir');
        }
    }

    public function getMainCategories() {
        static $aCategoriesCache = null;
        if ($aCategoriesCache !== null) {
            return $aCategoriesCache;
        }
        $aCategories = array();
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetAllProductTypes',
            ), 8 * 60 * 60);
            if (isset($aResponse['DATA'])) {
                $aCategories = $aResponse['DATA'];
            }
            $aCategoriesCache = $aCategories;
        } catch (MagnaException $e) {
            //echo print_m($e->getErrorArray(), 'Error: '.$e->getMessage(), true);
        }
        return $aCategories;
    }

    public function getProductTypesAndAttributes($sCategory) {
        try {
            $aRequest = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetProductTypesAndAttributes',
                'CATEGORY' => $sCategory
            ), 24 * 60 * 60);
        } catch (MagnaException $e) {
        }

        if (isset($aRequest['DATA'])) {
            $aOut = $aRequest['DATA'];
        } else {
            $aOut = array(
                'ProductTypes' => array('null' => MLI18n::gi()->ML_AMAZON_ERROR_APPLY_CANNOT_FETCH_SUBCATS),
                'Attributes' => false
            );
        }

        return $aOut;
    }

    /**
     * @param $productType
     * @param bool|string $mNewResponse (string "ALL")
     * @return array
     */
    public function getBrowseNodes($productType, $mNewResponse = 'ALL') {
        static $aBrowseNodesCache = array();
        if (isset($aBrowseNodesCache[$productType][$mNewResponse])) {
            return $aBrowseNodesCache[$productType][$mNewResponse];
        }
        $aRequest = array();

        try {
            $aRequest = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetBrowseNodes',
                'CATEGORY' => $productType,
                'NewResponse' => $mNewResponse,
                'Version' => 2
            ), 24 * 60 * 60);
            $aBrowseNodesCache[$productType][$mNewResponse] = isset($aRequest['DATA']) ? $aRequest['DATA'] : array();
        } catch (MagnaException $e) {
        }

        return isset($aRequest['DATA']) ? $aRequest['DATA'] : array();
    }
    
    /**
     * @return array('configKeyName'=>array('api'=>'apiKeyName', 'value'=>'currentSantizedValue'))
     */
    protected function getConfigApiKeysTranslation() {
        $sDate = $this->getConfig('preimport.start');
        //magento tip to find empty date
        $sDate = (preg_replace('#[ 0:-]#', '', $sDate) ==='') ? date('Y-m-d') : $sDate;
        $sDate = date('Y-m-d', strtotime($sDate));
        $sSync = $this->getConfig('stocksync.tomarketplace');

        return array(
            'import'                                       => array('api' => 'Orders.Import', 'value' => ($this->getConfig('import'))),
            'preimport.start'                              => array('api' => 'Orders.Import.TS', 'value' => $sDate),
            'stocksync.tomarketplace'                      => array('api' => 'Callback.SyncInventory', 'value' => isset($sSync) ? $sSync : 'no'),
            'amazonvcs.option'                             => array('api' => 'AmazonVCS.Option', 'value' => $this->getConfig('amazonvcs.option')),
            'amazonvcs.invoice'                            => array('api' => 'AmazonVCS.InvoiceOption', 'value' => $this->getConfig('amazonvcs.invoice')),
            'amazonvcsinvoice.mailcopy'                    => array('api' => 'AmazonVCS.MailCopy', 'value' => $this->getConfig('amazonvcsinvoice.mailcopy')),
            'amazonvcsinvoice.language'                    => array('api' => 'AmazonVCS.Language', 'value' => $this->getConfig('amazonvcsinvoice.language')),
            'amazonvcsinvoice.invoicenumberoption'         => array('api' => 'AmazonVCS.InvoiceNumberOption', 'value' => $this->getConfig('amazonvcsinvoice.invoicenumberoption')),
            'amazonvcsinvoice.invoiceprefix'               => array('api' => 'AmazonVCS.InvoicePrefix', 'value' => $this->getConfig('amazonvcsinvoice.invoiceprefix')),
            'amazonvcsinvoice.reversalinvoiceprefix'       => array('api' => 'AmazonVCS.ReversalInvoicePrefix', 'value' => $this->getConfig('amazonvcsinvoice.reversalinvoiceprefix')),
            'amazonvcsinvoice.reversalinvoicenumberoption' => array('api' => 'AmazonVCS.ReversalInvoiceNumberOption', 'value' => $this->getConfig('amazonvcsinvoice.reversalinvoicenumberoption')),
            'amazonvcsinvoice.companyadressleft'           => array('api' => 'AmazonVCS.CompanyAddressLeft', 'value' => $this->getConfig('amazonvcsinvoice.companyadressleft')),
            'amazonvcsinvoice.companyadressright'          => array('api' => 'AmazonVCS.CompanyAddressRight', 'value' => $this->getConfig('amazonvcsinvoice.companyadressright')),
            'amazonvcsinvoice.headline'                    => array('api' => 'AmazonVCS.Headline', 'value' => $this->getConfig('amazonvcsinvoice.headline')),
            'amazonvcsinvoice.invoicehintheadline'         => array('api' => 'AmazonVCS.InvoiceHintHeadline', 'value' => $this->getConfig('amazonvcsinvoice.invoicehintheadline')),
            'amazonvcsinvoice.invoicehinttext'             => array('api' => 'AmazonVCS.InvoiceHintText', 'value' => $this->getConfig('amazonvcsinvoice.invoicehinttext')),
            'amazonvcsinvoice.footercell1'                 => array('api' => 'AmazonVCS.FooterCell1', 'value' => $this->getConfig('amazonvcsinvoice.footercell1')),
            'amazonvcsinvoice.footercell2'         => array('api' => 'AmazonVCS.FooterCell2', 'value' => $this->getConfig('amazonvcsinvoice.footercell2')),
            'amazonvcsinvoice.footercell3'         => array('api' => 'AmazonVCS.FooterCell3', 'value' => $this->getConfig('amazonvcsinvoice.footercell3')),
            'amazonvcsinvoice.footercell4'         => array('api' => 'AmazonVCS.FooterCell4', 'value' => $this->getConfig('amazonvcsinvoice.footercell4')),
            'orderimport.fbablockimport'         => array('api' => 'Orders.Import.AmazonFbaBlockImport', 'value' => $this->getConfig('orderimport.fbablockimport')),
            'mwst.fbawaitforvidr'                => array('api' => 'Amazon.GetVatInfoFromVidr', 'value' => $this->getConfig('mwst.fbawaitforvidr')),
        );
    }

    public function getCurrencies(){
        $aCurrencies = array();
        foreach ($this->getMarketPlaces() as $aMarketplace) {
            $aCurrencies[$aMarketplace['Key']] = fixHTMLUTF8Entities($aMarketplace['Currency']);
        }
        return $aCurrencies;
    }

    public function getMarketPlaces() {
        static $aMarketplaces = null;
        try {
            if ($aMarketplaces === null) {
                $aRequest = MagnaConnector::gi()->submitRequestCached(array(
                    'ACTION' => 'GetMarketplaces'
                ), 24 * 60 * 60);
                $aMarketplaces = isset($aRequest['DATA']) ? $aRequest['DATA'] : array();
            }
        } catch (MagnaException $e) {
            $aMarketplaces = array();
        }

        return $aMarketplaces;
    }

    public function getCarrierCodes() {
        try {
            $aRequest = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION'        => 'GetCarrierCodes',
                'SUBSYSTEM'     => 'Amazon',
                'MARKETPLACEID' => $this->getMarketPlaceId(),
            ), 24 * 60 * 60);
        } catch (MagnaException $e) {
            
        }
        return isset($aRequest['DATA']) ? $aRequest['DATA'] : array();
    }
    
    public function amazonLookUp($sSearch) {
        $searchResults = array();
        try {
            $result = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'ItemLookup',
                'ASIN' => $sSearch
            ));
            if (!empty($result['DATA'])) {
                $searchResults = array_merge($searchResults, $result['DATA']);
            }
        } catch (MagnaException $e) {
            $e->setCriticalStatus(false);
        }
        return $searchResults ;
    }

    public function amazonSearch($sSearch) {
        $searchResults = array();
        try {
            $result = MagnaConnector::gi()->submitRequest(array(
                        'ACTION' => 'ItemSearch',
                        'NAME' => $sSearch
            ));
            if (!empty($result['DATA'])) {
                $searchResults = array_merge($searchResults, $result['DATA']);
            }
        } catch (MagnaException $e) {
            $e->setCriticalStatus(false);
        }
        return $searchResults ;
    }

    public function performItemSearch($asin, $ean, $productsName) {
        if (!is_string($ean)) {
            $ean = '';
        }
        $sCacheId = __FUNCTION__ . '_' . md5(json_encode(array($asin, $ean, $productsName)));
        try {
            $searchResults = MLCache::gi()->get($sCacheId);
        } catch (ML_Filesystem_Exception $oEx) {
            $searchResults = array();
            
            if (!empty($asin)) {
                $searchResults = $this->amazonSearch($asin);
            }

            $ean = str_replace(array(' ', '-'), '', $ean);
            if (!empty($ean)) {
                $searchResults = array_merge($searchResults, $this->amazonSearch($ean));
            }

            if (!empty($productsName)) {
                $searchResults = array_merge($searchResults, $this->amazonSearch($productsName));
            }
            if (!empty($searchResults)) {
                $searchResults = array_map('unserialize', array_unique(array_map('serialize', $searchResults)));

                //for testing without Amazon api
            //$searchResults = $this->getTestSearchResults();
                foreach ($searchResults as &$data) {
                    if (!empty($data['Author'])) {
                        $data['Title'] .= ' (' . $data['Author'] . ')';
                    }
                    if (!empty($data['LowestPrice']['Price']) && !empty($data['LowestPrice']['CurrencyCode']) && 
                    in_array($data['LowestPrice']['CurrencyCode'], array_keys(MLCurrency::gi()->getList()))) {
                        $data['LowestPriceFormated'] = MLPrice::factory()->format($data['LowestPrice']['Price'], $data['LowestPrice']['CurrencyCode']); //$price->format();
                        $data['LowestPrice'] = $data['LowestPrice']['Price'];
                    } {
                        $data['LowestPriceFormated'] = '&mdash;';
                        $data['LowestPrice'] = '-';
                    }
                }
            }
            MLCache::gi()->set($sCacheId, $searchResults, 60 * 60 * 2);
        }
        return $searchResults;
    }
    
    /**
     * Returns test search results for Amazon products
     * 
     * @return array Array of test Amazon product data
     */
    protected function getTestSearchResults() {
        return array(
            array(
                'ASIN' => 'B00TEST123',
                'Title' => 'The Complete Guide to Amazon Selling',
                'Author' => 'John Smith',
                'LowestPrice' => array(
                    'Price' => '19.99',
                    'CurrencyCode' => 'EUR'
                ),
                'EAN' => '9781234567890',
                'ISBN' => '1234567890123'
            ),
            array(
                'ASIN' => 'B00TEST456',
                'Title' => 'Mastering E-Commerce',
                'Author' => 'Jane Doe',
                'LowestPrice' => array(
                    'Price' => 0,
                    'CurrencyCode' => ''
                ),
                'EAN' => '9789876543210',
                'ISBN' => '9876543210123'
            ),
            array(
                'ASIN' => 'B00TEST789',
                'Title' => 'Product Listing Optimization',
                // No Author field to test that condition
                'LowestPrice' => array(
                    'Price' => 10,
                    // Missing Price to test that condition
                    'CurrencyCode' => 'ABC'
                ),
                'EAN' => '9780246813579',
                'ISBN' => '0246813579123'
            )
        );
    }
    
    public function MfsGetConfigurationValues($sType = null) {
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'MFS_GetConfigurationValues',
            ), 6 * 60 * 60);
            if (array_key_exists('DATA', $aResponse)) {
                if ($sType === null) {
                    return $aResponse['DATA'];
                } elseif (array_key_exists($sType, $aResponse['DATA'])) {
                    return $aResponse['DATA'][$sType];
                } else {
                    return $sType;
                }
            } else {
                return array();
            }
        } catch (Exception $oEx) {
            return array();
        }
    }

    public function isMultiPrepareType() {
        return true;
    }

    /**
     * Hint: for Prestashop and Shopify we do not check for any other status during status sync then these below
     *
     * @return string[]
     */
    public function getStatusConfigurationKeyToBeConfirmedOrCanceled() {
        return array(
            'orderstatus.shippedaddress',
            'orderstatus.cancelled',
        );
    }

    //    public function isAttributeMatchingNotMatchOptionImplemented() {
    //        return true;
    //    }


    public function GetAmazonTimezones() {
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetAmazonTimezones',
            ), 6 * 60 * 60);
            return $aResponse['DATA'];
        } catch (Exception $oEx) {
            return array();
        }
    }

    public function getMerchantDetails($blCachePurge = false) {
        $merchantDetails = MagnaConnector::gi()->submitRequestCached(array(
            'ACTION' => 'GetMerchantDetails',
        ), 60 * 60 * 24 * 30,
            $blCachePurge);
        if (isset($merchantDetails['DATA'])) {
            return $merchantDetails['DATA'];
        }
    }
    public function verifyItemByMarketplaceToGetMandatoryAttributes($category, $variationTheme = null) {
        if (empty($category) || $category === 'none') {

            MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array());
            return array();
        }

        try {
            static $aCache = array();
            if (isset($aCache[$category])) {
                return $aCache[$category];
            }
            //here we cannot use MagnaConnector::gi()->submitRequestCached
            //because we need to get errors by catch block,
            // and the request with exception won't be cached in MagnaConnector
            $cacheKey = __FUNCTION__ . '_' . md5($category.(!empty($variationTheme)?'_'.$variationTheme:''));
            if(MLCache::gi()->exists($cacheKey)){
                $data =  MLCache::gi()->get($cacheKey);
            }else {
                $data = array();
                $requestParams = array(
                    'ACTION'             => 'VerifyAddItems',
                    'MODE' => 'ATTRIBUTE_MATCHING',
                    'DATA' => array(
                        array(
                            'MainCategory'    => $category,
                            'variation_theme' => array(
                                $variationTheme => array()
                            ),
                        )
                    )
                );
                try {
                    MagnaConnector::gi()->submitRequest($requestParams);
                } catch (MagnaException $oEx) {
                    $data = $oEx->getResponse();
                    MLCache::gi()->set($cacheKey, $data, 60 * 60 * 24);
                }
            }
            $aCache[$category] = isset($data['ERRORS']) && is_array($data['ERRORS']) ? $data['ERRORS'] : array();
            return $aCache[$category];
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }
        return array();
    }
    /**
     * @return string
     * @throws Exception
     */
    protected function getCurrencyOfAmazonSite() {
        static $isCurrencySaved = false;
        $aFields = MLRequest::gi()->data('field');

        if ($this->amazonSite === null) {
            $this->amazonSite = MLDatabase::factory('config')->set('mpid', $this->getMarketPlaceId())->set('mkey', 'site')->get('value');
        }

        if (!MLHttp::gi()->isAjax() && $aFields !== null && isset($aFields['site'])) { // saving new site in configuration
            $this->amazonSite = $aFields['site'];
            $this->currency = null;
        }
        //get the currency from magnalister API
        $aCurrencies = $this->getCurrencies();
        $sCurrency = null;
        if (!empty($this->amazonSite) && array_key_exists($this->amazonSite, $aCurrencies)) {
            $sCurrency = $aCurrencies[$this->amazonSite];
        }
        if (!$isCurrencySaved && !empty($sCurrency)) {
            MLDatabase::factory('config')->set('mpId', $this->getMarketPlaceId())->set('mkey', 'currency')->set('value', $sCurrency)->save();
            if (MLDatabase::factory('config')->set('mpId', $this->getMarketPlaceId())->set('mkey', 'currency')->get('value', $sCurrency) === $sCurrency) {
                $isCurrencySaved = true;
            }
        }
        return $sCurrency;
    }

    public function getConfig($sName = null) {
        $mValue = parent::getConfig($sName);
        if ($mValue === null && $sName === 'currency') {
            $mValue = $this->getCurrencyOfAmazonSite();
        } else if ($sName === null && is_array($mValue)) {
            $mValue['currency'] = $this->getCurrencyOfAmazonSite();
        }
        return $mValue;
    }

    /**
     * Values of a handling time select: a fixed number of days, or a field the value is taken from
     * per item in the shop.
     *
     * The marketplace configuration and the product preparation offer the same list, so a merchant
     * can pick a shop field for a single item while the configuration holds a fixed value - and
     * the other way round. Only one of them can apply per item, so both kinds sit in one select.
     * The fields of the shop come first: at the end of a list of thirty numbers the most meaningful
     * choice would be the easiest one to miss.
     *
     * Which field of a shop system holds a handling time is nothing this module can know -
     * Shopware 6 has one dedicated delivery time, Shopify has whichever metafield the merchant
     * keeps the value in - so the shop declares them, see
     * ML_Shop_Model_ConfigForm_Shop_Abstract::getHandlingTimeSourceValues(). A shop system that
     * declares none keeps the fixed values only.
     *
     * They are plain options and not an optgroup, so the list reads as one: an optgroup indents its
     * entries, and the selected one loses that indent again because the check mark of the popup is
     * drawn in the same column - which made the entry look misaligned. The shop names the field,
     * this module only says where the value comes from. A shop system offering several of them, as
     * Shopify does, therefore gets one readable entry per field instead of a group.
     *
     * @return array value => label
     */
    public function getLeadtimeToShipValues() {
        $aValues = array();
        foreach ($this->getHandlingTimeSourceValues() as $sField => $sLabel) {
            $aValues[self::LEADTIMETOSHIP_PRODUCTFIELD_PREFIX.$sField]
                = sprintf(MLI18n::gi()->get('amazon_config_leadtimetoship_shopfield'), $sLabel);
        }

        $aValues['-'] = MLI18n::gi()->get('ML_AMAZON_SHIPPING_TIME_DEFAULT_VALUE');
        $aValues['0'] = MLI18n::gi()->get('ML_AMAZON_SHIPPING_TIME_SAMEDAY_VALUE');
        for ($i = 1; $i <= self::LEADTIMETOSHIP_MAX_DAYS; $i++) {
            $aValues[$i.''] = $i;
        }

        return $aValues;
    }

    /**
     * Shop product fields a handling time can be taken from.
     *
     * The shop is asked instead of it being assumed, and it answers with the fields it can resolve
     * through getAttributeValue().
     *
     * @return array field key => label, empty when the shop system offers none
     */
    public function getHandlingTimeSourceValues() {
        if (self::$aHandlingTimeSourceValues === null) {
            self::$aHandlingTimeSourceValues = MLFormHelper::getShopInstance()->getHandlingTimeSourceValues();
        }

        return self::$aHandlingTimeSourceValues;
    }

    /**
     * Shop product field the handling time is taken from, set in
     * Amazon -> Configuration -> Prepare Items -> Shipping -> Handling time.
     *
     * @return string '' when a fixed handling time is configured instead of a shop field
     */
    public function getLeadtimeToShipProductField() {
        return $this->parseLeadtimeToShipProductField($this->getConfig('leadtimetoship'));
    }

    /**
     * Shop product field a handling time value points at.
     *
     * The same value can come from the marketplace configuration or from the product preparation of
     * a single item, so both are read with this.
     *
     * @param mixed $mValue
     * @return string '' when the value is a fixed handling time instead of a shop field
     */
    public function parseLeadtimeToShipProductField($mValue) {
        $sValue = (string)$mValue;
        $iPrefixLength = strlen(self::LEADTIMETOSHIP_PRODUCTFIELD_PREFIX);
        if (strncmp($sValue, self::LEADTIMETOSHIP_PRODUCTFIELD_PREFIX, $iPrefixLength) !== 0) {
            return '';
        }

        return substr($sValue, $iPrefixLength);
    }

    /**
     * Resolves one handling time setting - of the product preparation of an item or of the
     * marketplace configuration - into what is submitted for that item.
     *
     * A shop field is never combined with a fixed value: if the field of the item holds no number,
     * the handling time stays unknown and is left to amazon rather than being replaced by a value
     * the merchant did not maintain for this item.
     *
     * @param mixed                               $mValue   stored setting, see
     *                                                      getLeadtimeToShipValues()
     * @param int                                 $pID
     * @param ML_Shop_Model_Product_Abstract|null $oProduct optional, saves reloading the product
     * @return string|null numeric string; '' when no handling time is to be submitted at all; null
     *                     when the setting holds none and the caller has to fall back
     */
    public function resolveLeadtimeToShip($mValue, $pID = 0, $oProduct = null) {
        // 'config' is the marker the single product preparation wrote before the checkbox covered
        // this state. It is no longer offered anywhere, but it is still stored, so it counts as
        // 'no handling time of its own' here, the same way NULL does.
        if ($mValue === null || $mValue === '' || $mValue === 'config') {
            return null;
        }

        // '-' means: use the default handling time of the amazon seller central account
        if ($mValue === '-') {
            return '';
        }

        $sField = $this->parseLeadtimeToShipProductField($mValue);
        if ($sField !== '') {
            return $this->getLeadtimeToShipFromProductField($pID, $oProduct, $sField);
        }

        // anything else is a fixed number of days; a value that is none is treated as unknown
        // instead of falling back, so a setting that stopped being resolvable never silently
        // overwrites what the merchant maintains in seller central
        return is_numeric($mValue) ? (string)$mValue : '';
    }

    /**
     * Handling time of the marketplace configuration for one product: either the value of the
     * configured shop product field or the configured fixed number of days.
     *
     * Used by the upload path as well as by the inventory sync, so both submit the same handling
     * time for an item that has none stored in its product preparation.
     *
     * @param int                                 $pID
     * @param ML_Shop_Model_Product_Abstract|null $oProduct optional, saves reloading the product
     * @return string numeric string, or '' when no handling time is known
     */
    public function getLeadtimeToShipFromConfig($pID = 0, $oProduct = null) {
        $mResolved = $this->resolveLeadtimeToShip($this->getConfig('leadtimetoship'), $pID, $oProduct);

        return $mResolved === null ? '' : $mResolved;
    }

    /**
     * Handling time the select of a product preparation shows while the items carry none of their
     * own - the state of its checkbox 'always use the value from the configuration'.
     *
     * That is the configured setting itself, a shop field included: the select offers the same
     * values the configuration does, so it can name the source instead of a number resolved from
     * it. Naming the source is what the checkbox says, it stays right for a selection of several
     * items whose fields hold different values, and unchecking the box keeps the item on that
     * source instead of freezing todays number into it.
     *
     * It also keeps the form cheap: the bulk preparation hands in everything the merchant selected
     * - the list is not paged while the form is built, see
     * ML_Form_Controller_Widget_Form_PrepareAbstract::construct() - so resolving a number would
     * load every one of those products for a value that is only read.
     *
     * @return string one of the values of getLeadtimeToShipValues()
     */
    public function getLeadtimeToShipPrepareDefault() {
        $sValue = (string)$this->getConfig('leadtimetoship');

        return $sValue === '' ? '-' : $sValue;
    }

    /**
     * Reads the handling time of a product from a shop product field.
     *
     * @param int                                 $pID
     * @param ML_Shop_Model_Product_Abstract|null $oProduct optional, saves reloading the product
     * @param string|null                         $sField   field key, the configured one by default
     * @return string numeric string, or '' when not configured or not resolvable
     */
    public function getLeadtimeToShipFromProductField($pID, $oProduct = null, $sField = null) {
        if ($sField === null) {
            $sField = $this->getLeadtimeToShipProductField();
        }
        if ($sField === '') {
            return '';
        }

        try {
            if (!($oProduct instanceof ML_Shop_Model_Product_Abstract)) {
                if (empty($pID)) {
                    return '';
                }
                $oProduct = MLProduct::factory()->set('id', (int)$pID);
            }
            if (!$oProduct->exists()) {
                return '';
            }

            return $this->normalizeLeadtimeToShip($oProduct->getAttributeValue($sField));
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);

            return '';
        }
    }

    /**
     * Brings a handling time coming from the shop into what amazon accepts: whole days, 0 to 30.
     *
     * The unit is not evaluated here. The shop resolves its delivery time to days already, see
     * ML_Shopware6_Model_Product::resolveDeliveryTimeInDays(), and one unit table is enough - two
     * of them drift apart. What is handled is the shape of the value: from a range the highest
     * number wins and a partial day is rounded up, so the handling time never falls below what the
     * shop promises. A handling time that is too short damages the shipping performance metric of
     * the merchant, one that is too long only costs conversion.
     *
     * @param mixed $mValue number of days, as resolved by the shop
     * @return string numeric string 0..30, or '' when the value contains no number
     */
    public function normalizeLeadtimeToShip($mValue) {
        if (is_array($mValue)) {
            $mValue = implode(' ', $mValue);
        }
        $sValue = trim((string)$mValue);
        if ($sValue === '') {
            return '';
        }

        $aMatches = array();
        if (!preg_match_all('/\d+(?:[.,]\d+)?/', $sValue, $aMatches) || empty($aMatches[0])) {
            return '';
        }

        $fDays = 0;
        foreach ($aMatches[0] as $sNumber) {
            $fNumber = (float)str_replace(',', '.', $sNumber);
            if ($fNumber > $fDays) {
                $fDays = $fNumber;
            }
        }

        // partial days are rounded up, amazon only accepts whole days
        $iDays = (int)ceil($fDays);
        if ($iDays > self::LEADTIMETOSHIP_MAX_DAYS) {
            $iDays = self::LEADTIMETOSHIP_MAX_DAYS;
        }

        return (string)$iDays;
    }

    protected function ifCurrencyAvailable() {
        if ($this->currency === null) {
            $this->currency = MLDatabase::factory('config')->set('mpid', $this->getMarketPlaceId())->set('mkey', 'currency')->get('value');
        }

        if (empty($this->currency)) {
            $this->currency = $this->getCurrencyOfAmazonSite();
            if (!empty($this->currency)) {
                $this->setConfig('currency', $this->currency);
            }
        }
        if (!empty($this->currency) && !in_array($this->currency, array_keys(MLCurrency::gi()->getList()))) {
            MLMessage::gi()->addWarn(sprintf(MLI18n::gi()->ML_AMAZON_ERROR_CURRENCY_NOT_IN_SHOP, $this->currency));
            return false;
        } else {
            //Set the currency in to the config data and get it from MLModule::gi()->getConfig('currency');
            if ($this->getConfig('currency') !== $this->currency) {
                $this->setConfig('currency', $this->currency);
            }
        }
        return true;
    }

    protected function checkShippingTemplate() {
        $aTemplateName = MLModule::gi()->getConfig('shipping.template.name');
        if ($this->isShippingTemplateEmpty($aTemplateName)) {
            $aFields = MLRequest::gi()->data('field');
            if (!MLHttp::gi()->isAjax() && $aFields !== null && isset($aFields['shipping.template.name'])) { // saving new shipping template in configuration
                $aTemplateName = $aFields['shipping.template.name'];
            }
        }
        if ($this->isShippingTemplateEmpty($aTemplateName)) {
            $sMarketplace = MLModule::gi()->getModuleBaseUrl();
            MLMessage::gi()->addWarn('<a href="'.MLHTTP::gi()->getUrl(array('controller' => $sMarketplace . '_config_prepare')).'">'.MLI18n::gi()->ML_AMAZON_ERROR_TEMPLATENAME_EMPTY.'</a>');
        }
    }

    protected function isShippingTemplateEmpty($mTemplateName) {
        // New format: single string (enum key)
        if (is_string($mTemplateName) && $mTemplateName !== '') {
            return false; // Not empty = filled
        }

        // Old format: array of template names
        $blEmptyTemplate = true;
        if (is_array($mTemplateName)) {
            foreach ($mTemplateName as $iKey => $sValue) {
                if ($sValue !== '') {
                    $blEmptyTemplate = false;
                    break;
                }
            }
        }
        return $blEmptyTemplate;
    }

    /**
     * Retrieves merchant shipping groups from Amazon via GetCategoryDetails API.
     * Returns an array mapping enum keys to enum names (display labels).
     *
     * Supports two API response formats:
     * 1. 'values' object: { "key1": "Display Name 1", "key2": "Display Name 2" }
     * 2. 'enum'/'enumNames' arrays: { "enum": ["key1", "key2"], "enumNames": ["Name 1", "Name 2"] }
     *
     * @return array [enumKey => enumName, ...] e.g. ['legacy-template-id' => 'Standardversand']
     */
    public function getMerchantShippingGroups() {
        static $aShippingGroupsCache = null;
        if ($aShippingGroupsCache !== null) {
            return $aShippingGroupsCache;
        }

        $aRequest = array(
            'ACTION' => 'GetCategoryDetails',
            'DATA' => array(
                'PRODUCTTYPE' => 'PRODUCT'
            )
        );
        $iLifeTime = 8 * 60 * 60;

        $aShippingGroups = $this->parseShippingGroupsFromResponse($aRequest, $iLifeTime);

        // If empty, purge cached response and retry once with fresh API call
        if (empty($aShippingGroups)) {
            $aShippingGroups = $this->parseShippingGroupsFromResponse($aRequest, $iLifeTime, true);
        }

        if (!empty($aShippingGroups)) {
            $aShippingGroupsCache = $aShippingGroups;
        }
        return $aShippingGroups;
    }

    /**
     * @param array $aRequest
     * @param int $iLifeTime
     * @param bool $blPurge
     * @return array
     */
    protected function parseShippingGroupsFromResponse($aRequest, $iLifeTime, $blPurge = false) {
        $aShippingGroups = array();
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached($aRequest, $iLifeTime, $blPurge);

            if (isset($aResponse['DATA']['attributes']['merchant_shipping_group__value'])) {
                $aShippingGroupAttr = $aResponse['DATA']['attributes']['merchant_shipping_group__value'];

                // Format 1: 'values' object (key => displayName pairs)
                if (isset($aShippingGroupAttr['values']) && is_array($aShippingGroupAttr['values'])) {
                    $aShippingGroups = $aShippingGroupAttr['values'];
                }
                // Format 2: 'enum'/'enumNames' arrays (legacy format)
                elseif (isset($aShippingGroupAttr['enum']) && isset($aShippingGroupAttr['enumNames'])) {
                    $aEnumKeys = $aShippingGroupAttr['enum'];
                    $aEnumNames = $aShippingGroupAttr['enumNames'];

                    // Combine enum keys with enumNames
                    foreach ($aEnumKeys as $iIndex => $sKey) {
                        if (isset($aEnumNames[$iIndex])) {
                            $aShippingGroups[$sKey] = $aEnumNames[$iIndex];
                        }
                    }
                }
            }
        } catch (MagnaException $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }
        return $aShippingGroups;
    }

    /**
     * Resolves a shipping group value (which may be an enum key, display name, or old numeric index)
     * to the current enum key used by the Amazon API.
     *
     * Fallback chain:
     * 1. Check if value is already a valid enum key
     * 2. Check if value is a display name, find matching enum key
     * 3. Check if value is an old numeric index, look up display name from old config, then find enum key
     *
     * @param string $sValue The shipping group value to resolve
     * @param array|null $aShippingGroups Optional pre-loaded shipping groups [enumKey => displayName]
     * @return string|null The resolved enum key, or the original value if unmappable, or null if empty
     */
    public function resolveShippingGroupKey($sValue, $aShippingGroups = null) {
        if ($sValue === null || $sValue === '' || !is_string($sValue)) {
            return null;
        }

        if ($aShippingGroups === null) {
            $aShippingGroups = $this->getMerchantShippingGroups();
        }

        // 1. Already a valid enum key
        if (isset($aShippingGroups[$sValue])) {
            return $sValue;
        }

        // 2. Value is a display name - find matching key
        $sFoundKey = array_search($sValue, $aShippingGroups, true);
        if ($sFoundKey !== false) {
            return $sFoundKey;
        }

        // 3. Old numeric index - look up display name from old config, then find key
        $aOldTemplateNames = $this->getConfig('shipping.template.name');
        $sDisplayName = null;
        if (is_array($aOldTemplateNames) && isset($aOldTemplateNames[$sValue])) {
            $sDisplayName = $aOldTemplateNames[$sValue];
        } elseif (is_array($aOldTemplateNames) && isset($aOldTemplateNames[(int)$sValue])) {
            $sDisplayName = $aOldTemplateNames[(int)$sValue];
        }

        if ($sDisplayName !== null) {
            $sFoundKey = array_search($sDisplayName, $aShippingGroups, true);
            if ($sFoundKey !== false) {
                return $sFoundKey;
            }
            // Display name exists in old config but not in current shipping groups
            return $sDisplayName;
        }

        // Value cannot be mapped - return as-is
        return $sValue;
    }

    public function getPriceObject($sType = null) {
        if ($sType === 'b2b') {
            $sKind = $this->getConfig('b2b.price.addkind');
            if (isset($sKind)) {
                $fFactor = (float)$this->getConfig('b2b.price.factor');
                $iSignal = $this->getConfig('b2b.price.signal');
                $iSignal = $iSignal === '' ? null : (int)$iSignal;
                $blSpecial = $this->getConfig('b2b.price.usespecialoffer');
                $sGroup = $this->getConfig('b2b.price.group');
                $oPrice = MLPrice::factory()->setPriceConfig($sKind, $fFactor, $iSignal, $sGroup, $blSpecial);
                return $oPrice;
            }
        }
        return parent::getPriceObject($sType);
    }


    public function getListOfConfigurationKeysNeedShopValidationOnlyActive() {
        if (self::$aListOfConfigurationKeysNeedShopValidationOnlyActive === null) {
            $aReturn = array(
                'price.group' => 'config' . $this->getPriceConfigurationUrlPostfix(),
                'orderimport.paymentmethod' => 'config_orderimport',
                'orderimport.shippingmethod'=> 'config_orderimport',
                'customergroup' => 'config_orderimport',
                'lang' => 'config_prepare',
            );
            $aFields = MLRequest::gi()->data('field');
            if (!MLHttp::gi()->isAjax() && $aFields !== null && isset($aFields['b2bactive'])) {
                $blB2bPriceActive = $aFields['b2bactive'] === 'true';
            } else {
                $blB2bPriceActive = $this->getConfigAndDefaultConfig('b2bactive') === 'true';
            }
            if ($blB2bPriceActive) {
                $aReturn['b2b.price.group'] = 'config_price';
            }
            //MLMessage::gi()->addDebug(__LINE__ . ':' . microtime(true), array($blB2bPriceActive, $aReturn));
            self::$aListOfConfigurationKeysNeedShopValidationOnlyActive = $aReturn;
        }

        return self::$aListOfConfigurationKeysNeedShopValidationOnlyActive;
    }
    public function checkSKUSpaces($sSku) {
        return $sSku !== '' && $sSku !== trim($sSku);

    }
}
