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

class ML_Temu_Model_Service_Shipping {

    protected $aOrders = array();

    public function setOrders($aOrders) {
        $this->aOrders = $aOrders;
        return $this;
    }

    public function getOrders() {
        return $this->aOrders;
    }

    public function getShippingService() {
        $aData = array();
        $aList = array();
        $aOrders = $this->getOrders();

        foreach ($aOrders as $oOrder) {
            $iOrderId = $oOrder->get('elementId');
            $aData[$iOrderId] = $oOrder->get('data');
            unset($aData[$iOrderId]['globalinfo']);
            if (isset($aData[$iOrderId]['ShippingServiceId'])) {
                unset($aData[$iOrderId]['ShippingServiceId']);
            }
            $aData[$iOrderId]['PackageDimensions']['Unit'] = 'cm';
        }

        foreach ($aData as $sOrderId => $aOrder) {
            $aList[$sOrderId] = array(
                'MOrderID' => $sOrderId,
            );
            try {
                $aResponse = MagnaConnector::gi()->submitRequest(array(
                    'ACTION' => 'GetShippingServices',
                    'DATA' => $aOrder,
                ));
                if (!isset($aResponse['DATA']) || $aResponse['STATUS'] != 'SUCCESS' || !is_array($aResponse['DATA'])) {
                    $aList[$sOrderId]['shippingservice'] = array();
                } else {
                    $aList[$sOrderId]['shippingservice'] = isset($aResponse['DATA']['ShippingServices'])
                        ? $aResponse['DATA']['ShippingServices']
                        : $aResponse['DATA'];
                }
            } catch (Exception $ex) {
                $aList[$sOrderId]['shippingservice'] = array();
            } catch (MagnaException $ex) {
                $aList[$sOrderId]['shippingservice'] = array();
            }
        }
        return $aList;
    }

    public function confirmShipping() {
        $aOrders = $this->getOrders();
        $oOrder = current($aOrders);
        $aOriginalData = $oOrder->get('data');
        $aData = array();
        $aData['MOrderID'] = $oOrder->get('elementId');
        $aData['CarrierId'] = isset($aOriginalData['CarrierId']) ? $aOriginalData['CarrierId'] : '';
        $aData['ChannelId'] = isset($aOriginalData['ChannelId']) ? $aOriginalData['ChannelId'] : '';
        $aData['ServiceType'] = isset($aOriginalData['ServiceType']) ? $aOriginalData['ServiceType'] : '';
        if (isset($aOriginalData['Weight'])) {
            $aData['Weight'] = $aOriginalData['Weight'];
        }
        if (isset($aOriginalData['PackageDimensions'])) {
            $aData['PackageDimensions'] = $aOriginalData['PackageDimensions'];
            $aData['PackageDimensions']['Unit'] = 'cm';
        }
        if (isset($aOriginalData['ShippingDate'])) {
            $aData['ShippingDate'] = $aOriginalData['ShippingDate'];
        }
        if (isset($aOriginalData['ItemList'])) {
            $aData['ItemList'] = $aOriginalData['ItemList'];
        }

        try {
            $aResponse = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'CreateShipment',
                'DATA' => $aData,
            ));
            if (!isset($aResponse['DATA']) || $aResponse['STATUS'] != 'SUCCESS' || !is_array($aResponse['DATA'])) {
                return false;
            } else {
                $aOriginalData['originaldata']['ShipmentId'] = isset($aResponse['DATA']['ShipmentId'])
                    ? $aResponse['DATA']['ShipmentId']
                    : (isset($aResponse['DATA']['packageSnList']) ? $aResponse['DATA']['packageSnList'] : '');
                $oOrder->set('data', $aOriginalData)->save();
                return true;
            }
        } catch (Exception $ex) {
            return false;
        } catch (MagnaException $ex) {
            return false;
        }
    }

    /**
     * Download shipping label PDF
     * @return string download link or error log URL
     */
    public function downloadShippingLabel() {
        $sDownloadLink = null;
        $aOrders = $this->getOrders();
        $aData = array(
            'Orders' => array(),
        );
        foreach ($aOrders as $oOrder) {
            $sElementId = $oOrder->get('elementId');
            $aOrderData = $oOrder->get('data');
            $sShipmentId = isset($aOrderData['originaldata']['ShipmentId'])
                ? $aOrderData['originaldata']['ShipmentId']
                : $sElementId;
            $aData['Orders'][] = array(
                'MOrderID' => $sElementId,
                'ShipmentId' => $sShipmentId,
            );
        }
        try {
            $aResponse = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'downloadShippingLabel',
                'DATA' => $aData,
            ));
            if (isset($aResponse['DATA']) && $aResponse['STATUS'] == 'SUCCESS' && is_array($aResponse['DATA'])) {
                // Response DATA can be either {'DownloadLink': '...'} or [{'DownloadLink': '...'}, ...]
                if (isset($aResponse['DATA']['DownloadLink'])) {
                    $sDownloadLink = $aResponse['DATA']['DownloadLink'];
                } elseif (isset($aResponse['DATA'][0]['DownloadLink'])) {
                    $sDownloadLink = $aResponse['DATA'][0]['DownloadLink'];
                }
            }
        } catch (Exception $ex) {
        } catch (MagnaException $ex) {
        }
        if ($sDownloadLink === null) {
            $sMpId = MLModule::gi()->getMarketPlaceId();
            $sMpName = MLModule::gi()->getMarketPlaceName();
            $sDownloadLink = MLHttp::gi()->getUrl(array('controller' => "{$sMpName}:{$sMpId}_errorlog"));
        }
        return $sDownloadLink;
    }

    /**
     * @return boolean
     */
    public function haveError() {
        return false;
    }
}
