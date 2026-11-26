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

class ML_Temu_Model_List_Temu_Order_Form {

    protected $aList = null;
    protected $sSelectionName;

    public function getList() {
        if ($this->aList === null) {
            $this->aList = array();
            $aOrderIds = array();
            $aSelectedOrder = MLDatabase::factory('globalselection')
                ->set('selectionname', $this->getSelectionName())->getList()->getQueryObject()->getResult();

            foreach ($aSelectedOrder as $aOrderRow) {
                $aOrderIds[] = $aOrderRow['elementId'];
            }

            // Fetch order details with product info from magnalister API
            $aOrdersData = array();
            if (!empty($aOrderIds)) {
                try {
                    $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                        'ACTION' => 'GetOrdersForDateRange',
                        'BEGIN' => date('Y-m-d H:i:s', time() - 60 * 60 * 24 * 30),
                        'OrderIDs' => $aOrderIds,
                    ), 0);
                    if (isset($aResponse['DATA']) && $aResponse['STATUS'] == 'SUCCESS' && is_array($aResponse['DATA'])) {
                        foreach ($aResponse['DATA'] as $aOrder) {
                            $sMOrderID = isset($aOrder['MPSpecific']['MOrderID']) ? $aOrder['MPSpecific']['MOrderID'] : (isset($aOrder['MOrderID']) ? $aOrder['MOrderID'] : '');
                            if (!empty($sMOrderID)) {
                                $aOrdersData[$sMOrderID] = $aOrder;
                            }
                        }
                    }
                } catch (MagnaException $oExc) {
                    MLMessage::gi()->addDebug($oExc);
                }
            }

            $fConfigWeight = MLModule::gi()->getConfig('orderstatus.temu.buyshipping.weightamount');
            $fConfigLength = MLModule::gi()->getConfig('orderstatus.temu.buyshipping.length');
            $fConfigWidth = MLModule::gi()->getConfig('orderstatus.temu.buyshipping.width');
            $fConfigHeight = MLModule::gi()->getConfig('orderstatus.temu.buyshipping.height');

            foreach ($aOrderIds as $sMOrderID) {
                $fTotalWeight = 0;
                $fMaxLength = 0;
                $fMaxWidth = 0;
                $fMaxHeight = 0;
                $blHasProductWeight = false;
                $blHasProductDimensions = false;

                if (isset($aOrdersData[$sMOrderID]) && !empty($aOrdersData[$sMOrderID]['Products'])) {
                    foreach ($aOrdersData[$sMOrderID]['Products'] as $aProduct) {
                        $iQuantity = isset($aProduct['Quantity']) ? (int)$aProduct['Quantity'] : 1;
                        $sSku = isset($aProduct['SKU']) ? $aProduct['SKU'] : '';

                        if (!empty($sSku)) {
                            $oProduct = MLProduct::factory()->getByMarketplaceSKU($sSku);
                            if ($oProduct->exists()) {
                                // Weight from shop product
                                $aWeight = $oProduct->getWeight();
                                if (!empty($aWeight['Value']) && !empty($aWeight['Unit'])) {
                                    $oConvertor = MLHelper::gi('unitconvertor');
                                    $fWeight = $oConvertor->convertWeight($aWeight['Value'], $aWeight['Unit'], 'kg');
                                    if ($fWeight !== null) {
                                        $fTotalWeight += $fWeight * $iQuantity;
                                        $blHasProductWeight = true;
                                    }
                                }

                                // Dimensions from shop product (not all shops support this)
                                $aDims = $this->getProductDimensions($oProduct);
                                if (!empty($aDims['Length'])) {
                                    $fMaxLength = max($fMaxLength, $aDims['Length']);
                                    $blHasProductDimensions = true;
                                }
                                if (!empty($aDims['Width'])) {
                                    $fMaxWidth = max($fMaxWidth, $aDims['Width']);
                                    $blHasProductDimensions = true;
                                }
                                if (!empty($aDims['Height'])) {
                                    $fMaxHeight = max($fMaxHeight, $aDims['Height']);
                                    $blHasProductDimensions = true;
                                }
                            }
                        }
                    }
                }

                // Fallback: config → hard-coded
                if (!$blHasProductWeight) {
                    $fTotalWeight = !empty($fConfigWeight) ? (float)$fConfigWeight : 0.5;
                }
                if (!$blHasProductDimensions) {
                    $fMaxLength = !empty($fConfigLength) ? (float)$fConfigLength : 30;
                    $fMaxWidth = !empty($fConfigWidth) ? (float)$fConfigWidth : 20;
                    $fMaxHeight = !empty($fConfigHeight) ? (float)$fConfigHeight : 15;
                }

                $this->aList[] = array(
                    'MOrderID' => $sMOrderID,
                    'TotalWeight' => round($fTotalWeight, 2),
                    'Length' => $fMaxLength,
                    'Width' => $fMaxWidth,
                    'Height' => $fMaxHeight,
                );
            }
        }
        return $this->aList;
    }

    /**
     * Try to get product dimensions from shop product.
     * Not all shop systems support dimensions — uses method_exists checks.
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return array with Length, Width, Height (in cm, or raw values)
     */
    protected function getProductDimensions($oProduct) {
        $aDims = array('Length' => 0, 'Width' => 0, 'Height' => 0);

        // WooCommerce style: getLength(), getWidth(), getHeight()
        if (method_exists($oProduct, 'getLength')) {
            $aLength = $oProduct->getLength();
            if (!empty($aLength['Value'])) {
                $aDims['Length'] = (float)$aLength['Value'];
            }
        }
        if (method_exists($oProduct, 'getWidth') && !($oProduct instanceof ML_Core_Controller_Abstract)) {
            $aWidth = $oProduct->getWidth();
            if (is_array($aWidth) && !empty($aWidth['Value'])) {
                $aDims['Width'] = (float)$aWidth['Value'];
            }
        }
        if (method_exists($oProduct, 'getHeight')) {
            $aHeight = $oProduct->getHeight();
            if (!empty($aHeight['Value'])) {
                $aDims['Height'] = (float)$aHeight['Value'];
            }
        }

        // Shopware 5 style: getDimension('length'/'width'/'height')
        if (method_exists($oProduct, 'getDimension')) {
            if ($aDims['Length'] == 0) {
                $aLength = $oProduct->getDimension('length');
                if (!empty($aLength['Value'])) {
                    $aDims['Length'] = (float)$aLength['Value'];
                }
            }
            if ($aDims['Width'] == 0) {
                $aWidth = $oProduct->getDimension('width');
                if (!empty($aWidth['Value'])) {
                    $aDims['Width'] = (float)$aWidth['Value'];
                }
            }
            if ($aDims['Height'] == 0) {
                $aHeight = $oProduct->getDimension('height');
                if (!empty($aHeight['Value'])) {
                    $aDims['Height'] = (float)$aHeight['Value'];
                }
            }
        }

        return $aDims;
    }

    public function getOrdersIds() {
        $mlOrdersIds = array();
        foreach ($this->getList() as $aOrder) {
            $mlOrdersIds[] = $aOrder['MOrderID'];
        }
        return $mlOrdersIds;
    }

    /**
     * Get MOrderID from order data
     * @param array $aOrder
     * @return string
     */
    public static function getMOrderID($aOrder) {
        if (isset($aOrder['MOrderID'])) {
            return $aOrder['MOrderID'];
        }
        return '';
    }

    public function getHead() {
        return array();
    }

    public function getFilters() {
        return array();
    }

    public function isSelectable() {
        return false;
    }

    public function setSelectionName($sSelectionName) {
        $this->sSelectionName = $sSelectionName;
    }

    public function getSelectionName() {
        return $this->sSelectionName;
    }
}
