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

MLFilesystem::gi()->loadClass('Listings_Controller_Widget_Listings_ListingAbstract');

abstract class ML_Listings_Controller_Widget_Listings_InventoryAbstract extends ML_Listings_Controller_Widget_Listings_ListingAbstract {
    
    protected $sSynchMessages = '';
    protected $blHasDeleteTable = true;
    protected $marketplace = '';
    protected $aPostGet = array();
    protected $aSetting = array();
    protected $iMpId = 0;
    protected $aSort = array(
        'type' => null,
        'order' => null
    );
    protected $iOffset = 0;
    protected $aData = array();
    protected $iNumberofitems = 0;
    protected $search = '';
    protected $sCurrency = '';
    protected $sDeleteKey = 'SKU';
    protected $saveDeletedLocally = true;
    protected $additionalParameters = array();
    const SHOPDATA_CACHE_PREFIX = 'ML_INVENTORY_SHOPDATA_';
    /** shown instead of a value of the shop until the ajax response is there, styled in widget_listings_misc_shopdataajax */
    const SHOPDATA_LOADING = '<span class="ml-inventory-shopdata-loading"></span>';
    /** hidden text instead of a bar with a width: the column gets the share of a title of usual length and the placeholder wraps like one */
    const SHOPDATA_LOADING_TITLE = '<span class="ml-inventory-shopdata-loading-title" aria-hidden="true">xxxxxxxxx xxxxxxx xxxxxxxxxx xxxxxx xxxxxxxx xxxxxxx</span>';
    protected $blLoadShopDataByAjax = false;
    /**
     * where getShopProductData() takes the shop data from:
     * 'shop' (cache, then shop), 'cache' (cache only, see getCachedShopDataItem()), 'placeholder' (see getShopDataLoadingCell())
     */
    protected $sShopDataMode = 'shop';
    /** seconds the page may spend on rows whose shop data is in the cache, the other rows are loaded by ajax */
    protected $fShopDataCacheBudget = 0.5;
    protected $fShopDataCacheTime = 0.0;
    protected $blShopDataLoadingCells = false;
    protected $sShopDataKeyType = null;
    /** true: look the SKU up without leading and trailing spaces (Otto, OBI and Temu did so before the ajax loading) */
    protected $blTrimShopDataSku = false;
    /** false: show title, stock and price only when the variant itself is in the shop (as before the ajax loading) */
    protected $blShopDataOfMaster = true;
    protected $sShopDataToken = '';
    protected $iShopDataCacheLifetime = 600;
    protected $iShopDataRowsCacheLifetime = 3600;
    /** rows of the first requests, then the script takes as many rows as the shop looks up in about one second */
    protected $iShopDataRowsPerRequest = 3;
    protected $iShopDataMaxRowsPerRequest = 20;
    protected $iShopDataParallelRequests = 2;

    public function __construct() {
        parent::__construct();
        $this->setCurrentState();
        $this->aSetting['itemLimit'] = $this->initItemLimit(MLSetting::gi()->iInventoryViewProductLimit !== null ? MLSetting::gi()->iInventoryViewProductLimit : 50);
        $this->aPostGet = $this->getRequest();
        $this->marketplace = MLModule::gi()->getMarketPlaceName();
        $this->iMpId = MLModule::gi()->getMarketPlaceId();
        $aConfig = MLModule::gi()->getConfig();
        $this->aSetting['maxTitleChars'] = 40;

        $this->aSetting['language'] = $aConfig['lang'];
        $this->sCurrency = $aConfig['currency'];


        if (array_key_exists('tfSearch', $this->aPostGet) && !empty($this->aPostGet['tfSearch'])) {
            $this->search = $this->aPostGet['tfSearch'];
        }
        /** @todo        if (isset($this->aPostGet['refreshStock'])) {
         * $classFile = DIR_MAGNALISTER_MODULES . strtolower($this->marketplace) . '/crons/' . ucfirst($this->marketplace) . 'SyncInventory.php';
         * if (file_exists($classFile)) {
         * require_once($classFile);
         * $className = ucfirst($this->marketplace) . 'SyncInventory';
         * if (class_exists($className)) {
         * @set_time_limit(60 * 10);
         * $ic = new $className($this->iMpId, $this->marketplace);
         * $ic->process();
         * }
         * }
         * } */
    }

    /**
     * Returns the Marketplace Title
     *
     * @return mixed|string
     */
    public function getShopTitle() {
        try {
            $aModules = MLSetting::gi()->get('aModules');
            if (isset($aModules[$this->marketplace]['title'])) {
                $title = $aModules[$this->marketplace]['title'];
            } elseif (!isset($aModules[$this->marketplace]['settings']['subsystem'])) {
                throw new Exception;
            } else {
                $title = $aModules[$this->marketplace]['settings']['subsystem'];
            }
            return $title;
        } catch (Exception $exc) {
            return $this->marketplace;
        }
    }

    public function getUrlParams() {
        return $this->aPostGet;
    }

    public function prepareData() {
        $result = $this->getInventory();
        if (($result !== false) && !empty($result['DATA'])) {
            $this->aData = $result['DATA'];
            foreach ($this->aData as &$item) {
                $sTitle = isset($item['Title']) ? $item['Title'] : (isset($item['ItemTitle']) ? $item['ItemTitle'] : '');
                $item['Title'] = $sTitle;
                $item['TitleShort'] = $this->getShortTitle($sTitle);
                $item['DateAdded'] = ((isset($item['DateAdded'])) ? strtotime($item['DateAdded']) : '');
                if ($this->blLoadShopDataByAjax) {
                    // shop data comes by ajax, see addShopProductData()
                    continue;
                }
                $oProduct = MLProduct::factory()->getByMarketplaceSKU($item['SKU']);
                $item['ShopQuantity'] = $oProduct->exists() ? $oProduct->getStock() : '&mdash;';
                $sShopPrice = '&mdash;';
                try {
                    if ($oProduct->exists()) {
                        $sShopPrice = $oProduct->getShopPrice();
                    }
                } catch (Exception $e) {
                    $sShopPrice = '&mdash;';
                    MLMessage::gi()->addDebug($e);
                }
                $item['ShopPrice'] = $sShopPrice;
                $item['editUrl'] = $oProduct->exists() ? $oProduct->getEditLink() : '';
                $item['ShopTitle'] = $oProduct->exists() ? $oProduct->getName() : '';
            }
            unset($result);
        }
    }

    protected function getInventory() {
        try {
            $request = $this->manipulateInventoryRequest(array(
                'ACTION' => 'GetInventory',
                'LIMIT' => $this->aSetting['itemLimit'],
                'OFFSET' => $this->iOffset,
                'ORDERBY' => $this->aSort['order'],
                'SORTORDER' => $this->aSort['type']
            ));
            $request = array_merge($request, $this->additionalParameters);
            if (!empty($this->search)) {
                $request['SEARCH'] = $this->search;
            }
            $result = MagnaConnector::gi()->submitRequest($request);
            $this->iNumberofitems = (int)$result['NUMBEROFLISTINGS'];
            return $result;
        } catch (MagnaException $e) {
            return false;
        }
    }
    
    protected function manipulateInventoryRequest($request){
        return $request;
    }
    
    protected function addShopData($aData){
        return $aData;
    }

    /**
     * Shop product lookups are slow (up to 4 per row), so marketplaces that set this to true
     * render the table with API data only and fill the shop columns afterwards by ajax (callAjaxGetShopData).
     * The fields that need shop data are marked in getFields() with 'ShopData' => true.
     *
     * @return bool
     */
    public function isShopDataLoadedByAjax() {
        return $this->blLoadShopDataByAjax;
    }

    /**
     * Rows of the current page, saved for the ajax requests. Without this the ajax request
     * would have to ask the API again (GetInventory) to render the cells.
     *
     * @return string token for callAjaxGetShopData
     */
    public function getShopDataToken() {
        if ($this->sShopDataToken === '' && !empty($this->aData)) {
            $this->sShopDataToken = md5(uniqid('', true).mt_rand());
            MLCache::gi()->set($this->getShopDataRowsCacheKey($this->sShopDataToken), array_values($this->aData), $this->iShopDataRowsCacheLifetime);
        }
        return $this->sShopDataToken;
    }

    public function getShopDataRequestSettings() {
        return array(
            'rowsPerRequest'   => $this->iShopDataRowsPerRequest,
            'maxRows'          => $this->iShopDataMaxRowsPerRequest,
            'parallelRequests' => $this->iShopDataParallelRequests,
        );
    }

    protected function getShopDataRowsCacheKey($sToken) {
        return self::SHOPDATA_CACHE_PREFIX.'ROWS__'.$sToken.'.json';
    }

    /**
     * The cache files of the shop data and of the rows are only deleted when they are read after
     * they expired. Most of them are never read again, so remove the expired ones once an hour.
     */
    protected function removeExpiredShopDataCache() {
        $sMarkerKey = 'ML_INVENTORY_CLEANUP_SHOPDATA.json';
        try {
            if (MLCache::gi()->exists($sMarkerKey)) {
                return;
            }
            MLCache::gi()->set($sMarkerKey, time(), 3600);
            foreach (MLCache::gi()->getList() as $sKey) {
                if (strpos($sKey, self::SHOPDATA_CACHE_PREFIX) === 0) {
                    // the cache driver deletes an expired entry when it is checked
                    MLCache::gi()->exists($sKey);
                }
            }
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
        }
    }

    /**
     * Fields of getFields() whose cells are filled by ajax.
     *
     * @return array
     */
    public function getShopDataFields() {
        $aShopDataFields = array();
        foreach ($this->getFields() as $sKey => $aField) {
            if (!empty($aField['ShopData'])) {
                $aShopDataFields[$sKey] = $aField;
            }
        }
        return $aShopDataFields;
    }

    /**
     * Shop data of one product: variant first, master as fallback.
     * The row is "found" (not red) also when only the master exists. The data of the master
     * (title, stock, price) is only shown when $blShopDataOfMaster is true; some marketplaces
     * always showed the data of the variant only.
     *
     * @param string $sSku
     * @return array
     */
    protected function getShopProductData($sSku) {
        if ($this->sShopDataMode === 'placeholder') {
            return array_merge($this->getEmptyShopProductData(), array(
                'found'        => true,
                'foundVariant' => true,
                'ShopQuantity' => self::SHOPDATA_LOADING,
                'ShopPrice'    => self::SHOPDATA_LOADING,
                'ShopTitle'    => self::SHOPDATA_LOADING_TITLE,
            ));
        }
        $aShopData = $this->loadShopProductData($sSku, $this->sShopDataMode === 'cache');
        if ($aShopData === null) {
            // getCachedShopDataItem() leaves the row to the ajax requests
            return array_merge($this->getEmptyShopProductData(), array('notCached' => true));
        }
        if (!$this->blShopDataOfMaster && $aShopData['found'] && empty($aShopData['foundVariant'])) {
            $aShopData = array_merge($this->getEmptyShopProductData(), array('found' => true));
        }
        // not cached: the link can contain a token of the logged in admin (e.g. PrestaShop, Magento 2)
        $aShopData['editUrl'] = '';
        if (!empty($aShopData['MLProductId'])) {
            try {
                $oProduct = MLProduct::factory()->set('id', (int)$aShopData['MLProductId']);
                if ($oProduct->exists()) {
                    $aShopData['editUrl'] = $oProduct->getEditLink();
                }
            } catch (Exception $oExc) {
                MLMessage::gi()->addDebug($oExc);
            }
        }
        return $aShopData;
    }

    /**
     * Settings of the marketplace that change the shop data, they are part of the cache key.
     * IMPORTANT: if a new marketplace setting changes the stock, price or name of a shop product,
     * add it here, otherwise marketplaces with different values share the cached data.
     *  - lang: product name (Magento: store)
     *  - currency: shop price (e.g. Shopware 6)
     *  - shopifylocation: Shopify stock of this location
     *  - orderimport.shop: PrestaShop shop (multishop), Shopware 6 sales channel
     *
     * @return array
     */
    protected function getShopDataCacheContext() {
        $aContext = array(
            'keytype' => $this->sShopDataKeyType,
            'lang'    => $this->aSetting['language'],
        );
        foreach (array('currency', 'shopifylocation', 'orderimport.shop') as $sConfigKey) {
            $mValue = MLModule::gi()->getConfig($sConfigKey);
            $aContext[$sConfigKey] = is_scalar($mValue) || $mValue === null ? (string)$mValue : json_encode($mValue);
        }
        return $aContext;
    }

    /**
     * @return array shop data of a product that is not in the shop
     */
    protected function getEmptyShopProductData() {
        return array(
            'found'        => false,
            'foundVariant' => false,
            'MLProductId'  => 0,
            'ProductsID'   => 0,
            'ShopQuantity' => '&mdash;',
            'ShopPrice'    => '&mdash;',
            'ShopTitle'    => '&mdash;',
            'editUrl'      => '',
        );
    }

    /**
     * Cached without the marketplace id, so all marketplaces with the same shop settings share it,
     * see getShopDataCacheContext(). The edit link is not cached.
     *
     * @param string $sSku
     * @param bool $blCacheOnly true: no lookup in the shop
     * @return array|null null: $blCacheOnly and not in the cache
     */
    protected function loadShopProductData($sSku, $blCacheOnly = false) {
        if ($this->sShopDataKeyType === null) {
            $this->sShopDataKeyType = (string)MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.keytype')->get('value');
        }
        $sCacheKey = self::SHOPDATA_CACHE_PREFIX.'_'.md5(json_encode($this->getShopDataCacheContext()).'|'.$sSku).'.json';
        try {
            if (MLCache::gi()->exists($sCacheKey)) {
                return MLCache::gi()->get($sCacheKey);
            }
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
        }
        if ($blCacheOnly) {
            return null;
        }
        $aShopData = $this->getEmptyShopProductData();
        try {
            $oProduct = MLProduct::factory();
            $blFoundVariant = $oProduct->getByMarketplaceSKU($sSku)->exists();
            if ($blFoundVariant || $oProduct->getByMarketplaceSKU($sSku, true)->exists()) {
                $aShopData['found'] = true;
                $aShopData['foundVariant'] = $blFoundVariant;
                $aShopData['MLProductId'] = (int)$oProduct->get('id');
                $aShopData['ProductsID'] = $oProduct->get('productsid');
                $aShopData['ShopQuantity'] = $oProduct->getStock();
                $aShopData['ShopTitle'] = $oProduct->getName();
                $aShopData['ShopPrice'] = $oProduct->getShopPrice();
            }
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
        }
        MLCache::gi()->set($sCacheKey, $aShopData, $this->iShopDataCacheLifetime);
        return $aShopData;
    }

    /**
     * Shortened title for the table, the full title is shown as tooltip.
     *
     * @param string $sTitle
     * @return string
     */
    protected function getShortTitle($sTitle) {
        if ($this->isShopDataPlaceholder($sTitle)) {
            return $sTitle;
        }
        return (strlen($sTitle) > $this->aSetting['maxTitleChars'] + 2) ?
            (fixHTMLUTF8Entities(substr($sTitle, 0, $this->aSetting['maxTitleChars'])).'&hellip;') :
            fixHTMLUTF8Entities($sTitle);
    }

    /**
     * Product of a row after addShopProductData(), loaded by its magnalister id (fast, no SKU search).
     * For marketplaces that need more than the cached shop data (e.g. shipping cost from the preparation).
     *
     * @param array $item
     * @return ML_Shop_Model_Product_Abstract|null
     */
    protected function getShopProductOfItem($item) {
        if (empty($item['found']) || empty($item['MLProductId'])) {
            return null;
        }
        try {
            $oProduct = MLProduct::factory()->set('id', (int)$item['MLProductId']);
            if ($oProduct->exists()) {
                return $oProduct;
            }
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
        }
        return null;
    }

    /**
     * Adds the shop data to one row of the inventory. Marketplaces can extend it.
     *
     * @param array $item
     * @return array
     */
    protected function addShopProductData($item) {
        $sSku = $this->blTrimShopDataSku ? trim($item['SKU']) : $item['SKU'];
        return array_merge($item, $this->getShopProductData($sSku));
    }

    /**
     * @param mixed $mValue
     * @return bool true: placeholder of a value of the shop that is still loaded by ajax
     */
    protected function isShopDataPlaceholder($mValue) {
        return $mValue === self::SHOPDATA_LOADING || $mValue === self::SHOPDATA_LOADING_TITLE;
    }

    /**
     * Shop price of a row for the table: the placeholder while the shop data is loaded by ajax,
     * &mdash; for a product that is not in the shop.
     *
     * @param array $item
     * @param string|null $sCurrency
     * @param string $sField
     * @return string
     */
    protected function formatShopPrice($item, $sCurrency, $sField = 'ShopPrice') {
        $mPrice = isset($item[$sField]) ? $item[$sField] : null;
        if ($this->isShopDataPlaceholder($mPrice)) {
            return $mPrice;
        }
        return ($sCurrency !== null && is_numeric($mPrice) && 0 != $mPrice) ? MLPrice::factory()->format($mPrice, $sCurrency) : '&mdash;';
    }

    /**
     * @param array $aField field of getFields()
     * @param array $item row with shop data, see addShopProductData()
     * @return string <td>…</td>
     */
    protected function renderShopDataCell($aField, $item) {
        if ($aField['Field'] != null) {
            return '<td>'.(array_key_exists($aField['Field'], $item) ? $item[$aField['Field']] : '').'</td>';
        }
        return call_user_func(array($this, $aField['Getter']), $item);
    }

    /**
     * Cell of a shop data field as it is shown until the ajax response is there: the data of the
     * marketplace (SKU, price, stock, links) is already in it, only the values of the shop are placeholders.
     * So the table keeps its layout when the shop data comes in.
     *
     * @param string $sFieldKey
     * @param array $aField field of getFields()
     * @param array $item row without shop data
     * @return string <td data-ml-field="…">…</td>
     */
    public function getShopDataLoadingCell($sFieldKey, $aField, $item) {
        $this->blShopDataLoadingCells = true;
        $sAttribute = ' data-ml-field="'.htmlspecialchars($sFieldKey).'"';
        $this->sShopDataMode = 'placeholder';
        try {
            $sCell = $this->renderShopDataCell($aField, $this->addShopProductData($item));
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
            $sCell = '';
        }
        $this->sShopDataMode = 'shop';
        // the placeholder is html, so remove it where a getter wrote it into an attribute (title)
        $sCell = str_replace(array(
            fixHTMLUTF8Entities(self::SHOPDATA_LOADING_TITLE, ENT_COMPAT),
            fixHTMLUTF8Entities(self::SHOPDATA_LOADING, ENT_COMPAT),
        ), '', $sCell);
        $iPos = stripos($sCell, '<td');
        if ($iPos === false || trim(substr($sCell, 0, $iPos)) !== '') {
            return '<td'.$sAttribute.'>'.self::SHOPDATA_LOADING.'</td>';
        }
        return substr($sCell, 0, $iPos + 3).$sAttribute.substr($sCell, $iPos + 3);
    }

    /**
     * Row with its shop data when the shop data is in the cache (see loadShopProductData()), so the page
     * shows the row at once and it needs no ajax request. A slow shop must not slow down the page again,
     * so after $fShopDataCacheBudget seconds the remaining rows are left to the ajax requests.
     *
     * @param array $item row without shop data
     * @return array|null null: load the shop data of the row by ajax
     */
    public function getCachedShopDataItem($item) {
        if ($this->fShopDataCacheTime >= $this->fShopDataCacheBudget) {
            return null;
        }
        $fStart = microtime(true);
        $this->sShopDataMode = 'cache';
        try {
            $aItem = $this->addShopProductData($item);
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
            $aItem = null;
        }
        $this->sShopDataMode = 'shop';
        $this->fShopDataCacheTime += microtime(true) - $fStart;
        return ($aItem === null || !empty($aItem['notCached'])) ? null : $aItem;
    }

    /**
     * @param string $sFieldKey
     * @param array $aField field of getFields()
     * @param array $item row without shop data
     * @param array|null $aShopDataItem row of getCachedShopDataItem()
     * @return string <td>…</td>
     */
    public function getShopDataCell($sFieldKey, $aField, $item, $aShopDataItem) {
        if ($aShopDataItem !== null) {
            return $this->renderShopDataCell($aField, $aShopDataItem);
        }
        return $this->getShopDataLoadingCell($sFieldKey, $aField, $item);
    }

    /**
     * @return bool true: the table has cells that wait for the ajax requests
     */
    public function hasShopDataLoadingCells() {
        return $this->blShopDataLoadingCells;
    }

    /**
     * Ajax: renders the shop data cells of some rows of the current page.
     * Request: ml[token], ml[rows][] (row numbers of the page).
     * Response: rows => {row number: {found, cells: {field key: '<td>…</td>'}}}, time => ms the shop needed for the rows.
     * The script sizes the next request by time: without the start of the plugin and without the waiting for
     * another request, both take the same time for 1 row and for 20 rows.
     */
    public function callAjaxGetShopData() {
        $sToken = (string)$this->getRequest('token');
        $aRowNumbers = $this->getRequest('rows');
        if (!preg_match('/^[a-f0-9]{32}$/', $sToken) || !is_array($aRowNumbers)) {
            throw new Exception('invalid request');
        }
        $this->removeExpiredShopDataCache();
        try {
            $aRows = MLCache::gi()->get($this->getShopDataRowsCacheKey($sToken));
        } catch (Exception $oExc) {
            // rows expired (page open for a long time), the page has to be reloaded
            MLMessage::gi()->addDebug($oExc);
            MLSetting::gi()->add('aAjax', array('success' => false, 'rows' => array()));
            return;
        }
        $aShopDataFields = $this->getShopDataFields();
        $aResult = array();
        $fStart = microtime(true);
        foreach (array_slice($aRowNumbers, 0, $this->iShopDataMaxRowsPerRequest) as $mRowNumber) {
            $iRowNumber = (int)$mRowNumber;
            if (!isset($aRows[$iRowNumber])) {
                continue;
            }
            $item = $this->addShopProductData($aRows[$iRowNumber]);
            $aCells = array();
            foreach ($aShopDataFields as $sKey => $aField) {
                $aCells[$sKey] = $this->renderShopDataCell($aField, $item);
            }
            $aResult[$iRowNumber] = array(
                'found' => !empty($item['found']),
                'cells' => $aCells,
            );
        }
        MLSetting::gi()->add('aAjax', array('success' => true, 'rows' => $aResult, 'time' => (int)round((microtime(true) - $fStart) * 1000)));
    }


    public function initAction() {
        if (isset($this->aPostGet['SKUs']) && is_array($this->aPostGet['SKUs'])
            && isset($this->aPostGet['action']) && $this->aPostGet['action'] == 'delete'
        ) {
            $_SESSION['POST_TS'] = $this->aPostGet['timestamp'];

            $aInsertData = array();
            $aDeleteItemsData = array();
            foreach ($this->aPostGet['SKUs'] as $sSku) {
                $oProduct = MLProduct::factory()->getByMarketplaceSKU($sSku);

                $iProductId = $sProductSku = '';
                if ($oProduct->exists()) {
                    $iProductId = $oProduct->get('MarketplaceIdentId');
                    $sProductSku = $oProduct->get('MarketplaceIdentSku');
                } else {
                    $sProductSku = $sSku;
                }

                if (isset($this->aPostGet['details'])) {
                    $aDetails = unserialize(str_replace('\\"', '"', $this->aPostGet['details'][$sSku]));
                }
                $aInsertData[] = array(
                    'mpID'        => $this->iMpId,
                    'productsId'  => $iProductId,
                    'productsSku' => $sProductSku,
                    'price'       => isset($aDetails['Price']) ? $aDetails['Price'] : '',
                    'timestamp'   => date('Y-m-d H:i:s')
                );

                $aDeleteItemsData[] = array(
                    $this->sDeleteKey => empty($aDetails[$this->sDeleteKey])? $sSku : $aDetails[$this->sDeleteKey],
                );
            }

            try {
                $result = $this->deleteItemFromMarketplace($aDeleteItemsData);
            } catch (MagnaException $e) {
                MLMessage::gi()->addDebug($e);
                $result = array(
                    'STATUS' => 'ERROR'
                );
            }

            if ($this->saveDeletedLocally && $result['STATUS'] === 'SUCCESS') {
                if($this->blHasDeleteTable){
                    $oDb = MLDatabase::getDbInstance();
                    if ($oDb->batchinsert(
                            'magnalister_listings_deleted', $aInsertData
                        ) != true
                    ) {
                        MLMessage::gi()->addWarn($oDb->getLastError());
                    }
                }
                $this->postDelete();
            }
        }

        $this->getSortOpt();

        if (isset($this->aPostGet['page']) && ctype_digit($this->aPostGet['page'])) {
            $this->iOffset = ($this->aPostGet['page'] - 1) * $this->aSetting['itemLimit'];
        } else {
            $this->iOffset = 0;
        }
    }

    protected function postDelete() { /* Nix :-) */
    }

    protected function isSearchable() {
        return true;
    }

    abstract public static function getTabTitle();

    protected function getFields() {
        return array(
            'SKU' => array(
                'Label' => MLI18n::gi()->ML_LABEL_SKU,
                'Sorter' => 'sku',
                'Getter' => 'getSku',
                'Field' => null,
                'ShopData' => true,
            ),
            'ItemID' => array(
                'Label' => MLI18n::gi()->ML_MAGNACOMPAT_LABEL_MP_ITEMID,
                'Sorter' => 'itemid',
                'Getter' => null,
                'Field' => 'ItemID',
            ),
            'Title' => array(
                'Label' => MLModule::gi()->getMarketPlaceName(false) . '&nbsp;' . MLI18n::gi()->ML_LABEL_TITLE,
                'Sorter' => null,
                'Getter' => 'getTitle',
                'Field' => null,
            ),
            'ShopTitle' => array(
                'Label' => MLI18n::gi()->ML_LABEL_SHOP_TITLE,
                'Sorter' => null,
                'Getter' => 'getShopProductName',
                'Field' => null,
                'ShopData' => true,
            ),
            'Price' => array(
                'Label' => MLI18n::gi()->ML_LABEL_SHOP_PRICE.' / '.MLModule::gi()->getMarketPlaceName(false).' '.MLI18n::gi()->ML_GENERIC_PRICE,
                'Sorter' => 'price',
                'Getter' => 'getItemPrice',
                'Field' => null,
                'ShopData' => true,
            ),
            'Quantity' => array(
                'Label' => 'Shop-' . MLI18n::gi()->ML_LABEL_QUANTITY . ' / ' . MLModule::gi()->getMarketPlaceName(false),
                'Sorter' => 'quantity',
                'Getter' => 'getQuantities',
                'Field' => null,
                'ShopData' => true,
            ),
            'DateAdded' => array(
                'Label' => MLI18n::gi()->ML_GENERIC_CHECKINDATE,
                'Sorter' => 'dateadded',
                'Getter' => 'getItemDateAdded',
                'Field' => null
            ),
        );
    }

    protected function getSortOpt() {
        if (isset($this->aPostGet['sorting'])) {
            $sorting = $this->aPostGet['sorting'];
        } else {
            $sorting = 'blabla'; // fallback for default
        }
        $sortFlags = $this->manipulateSortParameter(array(
            'sku' => 'SKU',
            'meinpaketid' => 'MeinpaketID',
            'price' => 'Price',
            'quantity' => 'Quantity',
            'dateadded' => 'DateAdded',
            'starttime' => 'StartTime',
            'lastsync' => 'LastSync'
        ));
        $order = 'ASC';
        if (strpos($sorting, '-asc') !== false) {
            $sorting = str_replace('-asc', '', $sorting);
        } else if (strpos($sorting, '-desc') !== false) {
            $order = 'DESC';
            $sorting = str_replace('-desc', '', $sorting);
        }

        if (array_key_exists($sorting, $sortFlags)) {
            $this->aSort['order'] = $sortFlags[$sorting];
            $this->aSort['type'] = $order;
        } else {
            $this->aSort['order'] = 'DateAdded';
            $this->aSort['type'] = 'DESC';
        }
    }
    
    protected function manipulateSortParameter($aSort){
        return $aSort;
    }
    
    public function getEmptyDataLabel() {
        return (empty($this->search) ? ML_GENERIC_NO_INVENTORY : ML_LABEL_NO_SEARCH_RESULTS);
    }

    protected function getCurrentPage() {
        if (isset($this->aPostGet['page']) && (1 <= (int)$this->aPostGet['page']) && ((int)$this->aPostGet['page'] <= $this->getTotalPage())) {
            return (int)$this->aPostGet['page'];
        }

        return 1;
    }

    protected function getTotalPage() {
        return ceil($this->iNumberofitems / $this->aSetting['itemLimit']);
    }

    public function getData() {
        return $this->aData;
    }


    public function getNumberOfItems() {
        return $this->iNumberofitems;
    }

    public function getOffset() {
        return $this->iOffset;
    }

    protected function getTitle($item) {
        return '<td title="'.fixHTMLUTF8Entities((isset($item['Title'])?$item['Title']:''), ENT_COMPAT).'">'.$item['TitleShort'].'</td>';
    }
    
    protected function getShopProductName($item){
        // no tooltip for the dash of a product that is not in the shop, it would show "&mdash;" as text
        $sTooltip = $item['ShopTitle'] === '&mdash;' ? '' : $item['ShopTitle'];
        return '<td title="'.fixHTMLUTF8Entities($sTooltip, ENT_COMPAT).'">'.$item['ShopTitle'].'</td>';
    }


    protected function getItemPrice($item) {
        $item['Currency'] = isset($item['Currency']) && $item['Currency'] != '' ? $item['Currency'] : $this->sCurrency;
        if (isset($item['ShopPrice']) && $this->isShopDataPlaceholder($item['ShopPrice'])) {
            $renderedShopPrice = $item['ShopPrice'];
        } else {
            $renderedShopPrice = (!empty($item['ShopPrice']) && $item['ShopPrice'] !== '&mdash;') ? MLPrice::factory()->format($item['ShopPrice'], $item['Currency'], false) : '&mdash;';
        }
        return '<td>' . $renderedShopPrice . ' / ' . ( !empty($item['Price']) ? MLPrice::factory()->format($item['Price'], $item['Currency'], false) : '&mdash;') . '</td>';
    }

    protected function getItemDateAdded($item) {
        return '<td>'.date("d.m.Y", $item['DateAdded']).' &nbsp;&nbsp;<span class="small">'.date("H:i", $item['DateAdded']).'</span>'.'</td>';
    }
    
    protected function getIcon($item){
        return '';
    }
    
    protected function getSynchMessage(){
        return $this->sSynchMessages;
    }
    
    protected function getQuantities($item) {
        return '<td>'.$item['ShopQuantity'].' / '.$item['Quantity'].'</td>';
    }

    /**
     * Last synchronisation as its own column: date, time and how many days ago.
     * $item['LastSync'] is a timestamp; false (empty) or negative (0000-00-00) means never synchronised.
     *
     * @param array $item
     * @return string
     */
    protected function getLastSync($item) {
        $iLastSync = isset($item['LastSync']) ? (int)$item['LastSync'] : 0;
        if ($iLastSync <= 0) {
            return '<td>&mdash;<br /><span class="small">'.MLI18n::gi()->ML_LAST_SYNC_NEVER.'</span></td>';
        }
        // calendar days, not 24h blocks; round() absorbs 23h/25h days at DST changes
        $iDaysAgo = (int)round((strtotime('today') - strtotime('today', $iLastSync)) / 86400);
        if ($iDaysAgo <= 0) {
            $sDaysAgo = MLI18n::gi()->ML_LAST_SYNC_TODAY;
        } elseif ($iDaysAgo === 1) {
            $sDaysAgo = MLI18n::gi()->ML_LAST_SYNC_ONE_DAY_AGO;
        } else {
            $sDaysAgo = sprintf(MLI18n::gi()->ML_LAST_SYNC_DAYS_AGO, $iDaysAgo);
        }
        return '<td>'.date("d.m.Y", $iLastSync).' &nbsp;&nbsp;<span class="small">'.date("H:i", $iLastSync).'</span>'
            .'<br /><span class="small">'.$sDaysAgo.'</span></td>';
    }
    
    protected function getSKU($item) {
        $addStyle = (empty($item['TitleShort']) || $item['TitleShort'] === '&mdash;') ? 'color:#e31e1c;' : '';
        $sSku = $item['SKU'];
        $sDisplaySku = $this->highlightSkuSpaces($sSku);
        $html = '<td>' . $sDisplaySku . '</td>';
        if (!empty($item['editUrl'])) {
            $html = '<td><div class="product-link" ><a style="'. $addStyle .'" class="ml-js-noBlockUi" href="' . $item['editUrl'] . '" target="_blank" title="' . MLI18n::gi()->ML_LABEL_EDIT . '">' . $sDisplaySku . '</a></div></td>';
        }

        return $html;
    }

    /**
     * Highlights leading/trailing spaces in SKU by rendering them visually with a yellow background.
     *
     * @param string $sSku
     * @return string HTML-safe SKU string, highlighted if it contains leading/trailing spaces
     */
    protected function highlightSkuSpaces($sSku) {
        if ($sSku !== trim($sSku)) {
            return '<span style="white-space: pre; background-color: #fff3cd;" title="' . MLI18n::gi()->{'Productlist_ProductMessage_sSkuHasSpaces'} . '">' . htmlspecialchars($sSku) . '</span>';
        }
        return htmlspecialchars($sSku);
    }

    public function getDeleteParameter($item) {
        $parameters = array(
            'SKU'      => $item['SKU'],
            'Price'    => $item['Price'],
            'Currency' => isset($item['Currency']) ? $item['Currency'] : '',
        );
        if(!empty($item[$this->sDeleteKey])){
            $parameters[$this->sDeleteKey] = $item[$this->sDeleteKey];
        }
        return $parameters;
    }

    protected function deleteItemFromMarketplace($aDeleteItemsData){
        $result = MagnaConnector::gi()->submitRequest(array(
            'ACTION' => 'DeleteItems',
            'DATA'   => $aDeleteItemsData
        ));
        return $result;
    }
}
