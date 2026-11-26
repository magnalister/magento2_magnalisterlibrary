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
 * (c) 2010 - 2024 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Listings_Controller_Widget_Listings_InventoryAbstract');

class ML_Hood_Controller_Hood_Listings_Inventory extends ML_Listings_Controller_Widget_Listings_InventoryAbstract {

    protected $pendingItems = array();
    protected $aParameters = array('controller');
    protected $priceBrutto;
    protected $blHasDeleteTable = false;
    protected $sDeleteKey = 'AuctionId';
    protected $blLoadShopDataByAjax = true;

    public function __construct() {
        parent::__construct();
        $this->aSetting['maxTitleChars'] = 85;
        $this->priceBrutto = !(defined('PRICE_IS_BRUTTO') && (PRICE_IS_BRUTTO == 'false'));
    }

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_INVENTORY');
    }

    protected function getFields() {
        $oI18n = MLI18n::gi();
        return array(
            'SKU' => array(
                'Label' => $oI18n->ML_LABEL_SKU,
                'Sorter' => 'sku',
                'Getter' => 'getSKU',
                'Field' => null,
                'ShopData' => true,
            ),
            'Title' => array(
                'Label' => $oI18n->ML_LABEL_SHOP_TITLE,
                'Sorter' => null,
                'Getter' => 'getItemShopTitle',
                'Field' => null,
                'ShopData' => true,
            ),
            'MarketplaceTitle' => array(
                'Label' => $oI18n->ML_LABEL_HOOD_TITLE,
                'Sorter' => 'itemtitle',
                'Getter' => 'getItemHoodTitle',
                'Field' => null,
            ),
            'HoodId' => array(
                'Label' => $oI18n->ML_LABEL_HOOD_ITEM_ID,
                'Sorter' => null,
                'Getter' => 'getHoodLink',
                'Field' => null,
                'ShopData' => true,
            ),
            'ListingType' => array(
                'Label' => $oI18n->ML_HOOD_LISTINGTYPE,
                'Sorter' => null,
                'Getter' => 'getListingType',
                'Field' => null,
            ),
            'Price' => array(
                'Label' => ($this->priceBrutto ? $this->__('ML_LABEL_SHOP_PRICE_BRUTTO') : $this->__('ML_LABEL_SHOP_PRICE_NETTO')).' / Hood ',
                'Sorter' => 'price',
                'Getter' => 'getItemPrice',
                'Field' => null,
                'ShopData' => true,
            ),
            'Quantity' => array(
                'Label' => $this->__('ML_STOCK_SHOP_STOCK_HOOD'),
                'Sorter' => null,
                'Getter' => 'getQuantities',
                'Field' => null,
                'ShopData' => true,
            ),
            'LastSync' => array(
                'Label' => $this->__('ML_LAST_SYNC'),
                'Sorter' => 'lastsync',
                'Getter' => 'getLastSync',
                'Field' => null,
            ),
            'DateAdded' => array(
                'Label' => $oI18n->ML_LABEL_HOOD_LISTINGTIME,
                'Sorter' => 'dateadded',
                'Getter' => 'getItemDateAdded',
                'Field' => null,
            ),

        );
    }

    protected function getAuctionId($item) {
        $html = '<td>'.$item['AuctionId'].'</td>';
        if (!empty($item['editUrl'])) {
            $html = '<td><div class="product-link" ><a class="ml-js-noBlockUi" href="'.$item['editUrl'].'" target="_blank" title="'.MLI18n::gi()->ML_LABEL_EDIT.'">'.$item['AuctionId'].'</a></div></td>';
        }

        return $html;
    }

    protected function getListingType($item) {
        $aStatusI18n = MLI18n::gi()->get('Hood_listings_status');
        if ($item['ListingType'] == 'classic') {
            $result = MLI18n::gi()->ML_HOOD_LISTINGTYPE_CHINESE;
        } elseif ($item['ListingType'] == 'buyItNow') {
            $result = MLI18n::gi()->ML_HOOD_LISTINGTYPE_FIXEDPRICEITEM;
        } else {
            $result = MLI18n::gi()->ML_HOOD_LISTINGTYPE_STORESFIXEDPRICE;
        }
        return '<td>'.$result.'</td>';
    }

    protected function getHoodLink($item) {
        $addStyle = (empty($item['ShopTitle']) || $item['ShopTitle'] === '&mdash;') ? 'style="color:#e31e1c;"' : '';
        $sTitle = html_entity_decode(trim($item['Title']), ENT_QUOTES, 'UTF-8');
        $sTitle = str_replace(array('ä', 'ö', 'ü', 'Ä', 'Ö', 'Ü', 'ß'), array('ae', 'oe', 'ue', 'Ae', 'Oe', 'Ue', 'ss'), $sTitle);
        $sTitle = function_exists('mb_strtolower') ? mb_strtolower($sTitle, 'UTF-8') : strtolower($sTitle);
        // hood.de answers HTTP 400 for characters like | or % in the path, so keep only [a-z0-9-]; the item is found by the ID
        // the trailing dash must stay: '/i/-<id>.htm' redirects to the item, '/i/<id>.htm' is 410 Gone
        $sTitleNormalized = trim(preg_replace('/[^a-z0-9]+/', '-', $sTitle), '-').'-';
        return '<td><a '. $addStyle .' class="ml-js-noBlockUi" href="https://www.hood.de/i/'.$sTitleNormalized.$item['AuctionId'].'.htm" target="_blank">'.$item['AuctionId'].'</a></td>';
    }

    protected function getItemDateAdded($item) {
        return '<td>'.date("d.m.Y", $item['StartTime']).' &nbsp;&nbsp;<span class="small">'.date("H:i", $item['StartTime']).'</span><br />'.('&mdash;' == $item['EndTime'] ? '&mdash;' : date("d.m.Y", $item['EndTime']).' &nbsp;&nbsp;<span class="small">'.date("H:i", $item['EndTime']).'</span>').'</td>';
    }

    public function prepareData() {
        $result = $this->getInventory();
        if (($result !== false) && !empty($result['DATA'])) {
            $this->aData = $result['DATA'];
            foreach ($this->aData as &$item) {
                $item['AuctionId'] = html_entity_decode(fixHTMLUTF8Entities($item['AuctionId']));
                if (isset($item['VariationAttributesText'])) {
                    $item['VariationAttributesText'] = fixHTMLUTF8Entities($item['VariationAttributesText']);
                } else {
                    $item['VariationAttributesText'] = "";
                }

                $item['StartTime'] = strtotime($item['StartTime']);
                $item['EndTime'] = ('1' == $item['ListingDuration'] ? '&mdash;' : strtotime($item['EndTime']));
                $item['LastSync'] = strtotime($item['LastSync']);
            }

            unset($result);
        }
    }

    /**
     * Shop data (cached for all marketplaces) plus the Hood parts.
     *
     * @param array $item
     * @return array
     */
    protected function addShopProductData($item) {
        $item = parent::addShopProductData($item);
        $item['ShopVarText'] = !empty($item['found']) ? $item['ShopTitle'] : '&nbsp;';
        if (!empty($item['found'])) {
            $item['Currency'] = MLModule::gi()->getConfig('currency');
        }
        return $item;
    }

    protected function getItemPrice($item) {
        $sCurrency = MLModule::gi()->getConfig('currency');
        $renderedShopPrice = $this->formatShopPrice($item, $sCurrency);
        return '<td>'.$renderedShopPrice.' / '.(isset($item['Price']) && 0 != $item['Price'] ? MLPrice::factory()->format($item['Price'], $sCurrency) : '&mdash;').'</td>';
    }

    protected function getItemShopTitle($item) {
        return '<td>'.$item['ShopTitle'].'<br /><span class="small">'.$item['ShopVarText'].'</span></td>';
    }

    protected function getItemHoodTitle($item) {

        return '<td>'.$item['Title'].'<br /><span class="small">'.$item['Title'].'</span></td>';
    }

    protected function getSKU($item) {
        $html = '<td>'.$item['SKU'].'</td>';
        if (!empty($item['editUrl'])) {
            $html = '<td><div class="product-link" ><a class="ml-js-noBlockUi" href="'.$item['editUrl'].'" target="_blank" title="'.MLI18n::gi()->ML_LABEL_EDIT.'">'.$item['SKU'].'</a></div></td>';
        }

        return $html;
    }

    protected function getSynchMessage() {
        if (!empty($this->pendingItems)) {
            foreach ($this->pendingItems as $sKye => $aPendingItems) {
                if (!empty($aPendingItems['itemsCount'])) {
                    $this->sSynchMessages .= '<p class="successBoxBlue"> '.$this->__('ML_HOOD_N_PENDING_UPDATES_TITLE_'.strtoupper($sKye))." "
                        .' '.sprintf(ML_HOOD_N_PENDING_UPDATES_ESTIMATED_TIME_M, $aPendingItems['itemsCount'], $aPendingItems['estimatedWaitingTime'])
                        .'</p>';
                }
            }
        }

        if (!empty($this->pendingItems) && !empty($this->pendingItems['itemsCount'])) {
            $this->sSynchMessages .= '<p class="successBoxBlue">'
                .sprintf($this->__('ML_HOOD_N_PENDING_UPDATES_ESTIMATED_TIME_M'), $this->pendingItems['itemsCount'], $this->pendingItems['estimatedWaitingTime'])
                .'</p>';
        }
        return parent::getSynchMessage();
    }

    public function render() {
        $this->includeView('widget_listings_inventory');
        return $this;
    }

    protected function getPendingFunction($sRequest = 'Items') {
        try {
            $result = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'GetPending'.$sRequest,
            ));
        } catch (MagnaException $e) {
            $result = array('DATA' => false);
        }
        $waitingItems = 0;
        $maxEstimatedTime = 0;
        if (is_array($result['DATA']) && !empty($result['DATA'])) {
            foreach ($result['DATA'] as $item) {
                $maxEstimatedTime = max($maxEstimatedTime, $item['EstimatedWaitingTime']);
                $waitingItems += 1;
            }
        }
        $this->pendingItems[$sRequest] = array(
            'itemsCount' => $waitingItems,
            'estimatedWaitingTime' => $maxEstimatedTime
        );
    }

    protected function deleteItemFromMarketplace($aDeleteItemsData) {
        $result = MagnaConnector::gi()->submitRequest(array(
            'ACTION' => 'DeleteItems',
            'DATA' => $aDeleteItemsData,
        ));
        return $result;
    }

}
