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

class ML_Amazon_Model_Service_SyncOrderStatus extends ML_Modul_Model_Service_SyncOrderStatus_Abstract {

    /**
     * @param $oOrder ML_Shop_Model_Order_Abstract
     * @return bool
     */
    protected function skipAOModifyOrderProcessing($oOrder) {
        $aData = $oOrder->get('data');

        //Check for AFN (amazon fulfillment service) and dont confirm them
        if ($aData['FulfillmentChannel'] === 'AFN') {
            $this->saveOrderData($oOrder);
            return true;
        }

        return false;
    }

    /**
     * @param $aOrderData
     * @param $aResponseData
     * @return mixed
     */
    protected function extendSaveOrderData($aOrderData, $aResponseData) {
        $aOrderData = parent::extendSaveOrderData($aOrderData, $aResponseData);

        if (isset($aResponseData['BatchID'])) {
            $aOrderData['BatchID'] = $aResponseData['BatchID'];
        }

        return $aOrderData;
    }

    protected function getCarrier($oOrder) {
        $sConfigCarrier = MLModule::gi()->getConfig('orderstatus.carrier.select');

        switch ($sConfigCarrier) {
            case 'matchShopShippingOptions':
                $aCarrierShippingMethodMatching = MLModule::gi()->getConfig('orderstatus.carrier.matching');
                $sMatchedKey = $this->findMatchingConfigKey($aCarrierShippingMethodMatching, $oOrder);
                if ($sMatchedKey === null) {
                    return null;
                }
                if ($aCarrierShippingMethodMatching[$sMatchedKey]['marketplaceCarrier'] === 'Other') {
                    return $oOrder->getShopOrderCarrierOrShippingMethod();
                }

                return $aCarrierShippingMethodMatching[$sMatchedKey]['marketplaceCarrier'];
            case 'orderFreetextField':
                $mData = $oOrder->getAdditionalOrderField('carrierCode');
                if ($mData !== null) {
                    return $mData;
                } else {
                    $this->reportWrongConfiguration('#carrier-code# is not filled in order detail of shop or it is empty!', array(), 'syncorderstatus_errorlog_carrier_not_configured');
                    return null;
                }
            case 'freetext':
                $sTextField = MLModule::gi()->getConfig('orderstatus.carrier.freetext');
                if (!empty($sTextField)) {
                    return $sTextField;
                } else {
                    $this->reportWrongConfiguration('For #carrier-code# "freetext" configuration right text field is empty!', array(), 'syncorderstatus_errorlog_carrier_not_configured');
                    return null;
                }
            default:
            {
                //order attribute freetext field(only in Shopware 5)
                if (strpos($sConfigCarrier, 'a_') === 0) {
                    return $oOrder->getAttributeValue($sConfigCarrier);
                }

                //Amazon predefined carrier
                if (!empty($sConfigCarrier)) {
                    return $sConfigCarrier;
                }
                $this->reportWrongConfiguration('#carrier-code# is not configured!', array(), 'syncorderstatus_errorlog_carrier_not_configured');
                return null;
            }
        }

    }


    protected function getShippingMethod($oOrder) {
        $sConfigShippingMethod = MLModule::gi()->getConfig('orderstatus.shipmethod.select');
        switch ($sConfigShippingMethod) {
            case 'matchShopShippingOptions':
                $aCarrierShippingMethodMatching = MLModule::gi()->getConfig('orderstatus.shipmethod.matching');
                $sMatchedKey = $this->findMatchingConfigKey(
                    $aCarrierShippingMethodMatching,
                    $oOrder,
                    'shopCarrier',
                    '#ship-method# is not matched correctly!',
                    'syncorderstatus_errorlog_shipmethod_not_matched'
                );
                if ($sMatchedKey === null) {
                    return null;
                }

                return $aCarrierShippingMethodMatching[$sMatchedKey]['marketplaceValue'];
            case 'orderFreetextField':
                $mData = $oOrder->getAdditionalOrderField('shipMethod');
                if ($mData !== null) {
                    return $mData;
                } else {
                    $this->reportWrongConfiguration('#ship-method# is not filled in order detail of shop or it is empty!', array(), 'syncorderstatus_errorlog_shipmethod_not_configured');
                    return null;
                }
            case 'freetext':
                $sTextField = MLModule::gi()->getConfig('orderstatus.shipmethod.freetext');
                if (!empty($sTextField)) {
                    return $sTextField;
                } else {
                    $this->reportWrongConfiguration('For #ship-method# "freetext" configuration right text field is empty!', array(), 'syncorderstatus_errorlog_shipmethod_not_configured');
                    return null;
                }
            default:
            {
                //order attribute freetext field(only in Shopware 5)
                if (strpos($sConfigShippingMethod, 'a_') === 0) {
                    return $oOrder->getAttributeValue($sConfigShippingMethod);
                }
                $this->reportWrongConfiguration('#ship-method# is not configured!', array(), 'syncorderstatus_errorlog_shipmethod_not_configured');
                return null;
            }
        }

    }

    /**
     * @param array $aRequest
     * @param string $sShopOrderStatus
     * @param null|ML_Shop_Model_Order_Abstract $oOrder
     */
    protected function extendShippedRequest(&$aRequest, $sShopOrderStatus, $oOrder = null) {
        $oModule = MLModule::gi();
        $aShippedState = $oModule->getConfig('orderstatus.shippedaddress');
        $aRequest['ShipMethod'] = $this->getShippingMethod($oOrder);

        $sSelectedIndex = array_search($sShopOrderStatus, $aShippedState, true);
        $aName = $oModule->getConfig('orderstatus.shippedaddress.name');
        $aLine1 = $oModule->getConfig('orderstatus.shippedaddress.line1');
        $aLine2 = $oModule->getConfig('orderstatus.shippedaddress.line2');
        $aLine3 = $oModule->getConfig('orderstatus.shippedaddress.line3');
        $aCity = $oModule->getConfig('orderstatus.shippedaddress.city');
        $aCountry = $oModule->getConfig('orderstatus.shippedaddress.county');
        $aRegion = $oModule->getConfig('orderstatus.shippedaddress.stateorregion');
        $aZip = $oModule->getConfig('orderstatus.shippedaddress.postalcode');
        $aCountryCode = $oModule->getConfig('orderstatus.shippedaddress.countrycode');

        $aRequest['ShipFromAddressName'] = $aName[$sSelectedIndex];
        $aRequest['ShipFromAddressLine1'] = $aLine1[$sSelectedIndex];
        $aRequest['ShipFromAddressLine2'] = $aLine2[$sSelectedIndex];
        $aRequest['ShipFromAddressLine3'] = $aLine3[$sSelectedIndex];
        $aRequest['ShipFromAddressCity'] = $aCity[$sSelectedIndex];
        $aRequest['ShipFromAddressCounty'] = $aCountry[$sSelectedIndex];
        $aRequest['ShipFromAddressStateOrRegion'] = $aRegion[$sSelectedIndex];
        $aRequest['ShipFromAddressPostalCode'] = $aZip[$sSelectedIndex];
        $aRequest['ShipFromAddressCountryCode'] = $aCountryCode[$sSelectedIndex];
    }

    /**
     * In Amazon the order status for shipped has multiple options
     * so we compare the set values with the current order status value
     *
     * @param $sShopStatus
     * @return bool
     */
    public function isShipped($sShopStatus) {
        $oModule = MLModule::gi();
        $aShippedState = $oModule->getConfig('orderstatus.shippedaddress');

        return in_array($sShopStatus, array_values(is_array($aShippedState) ? $aShippedState : array()), true);
    }

    /**
     * Send Shipping time including timezone to API...
     *
     * @param ML_Shop_Model_Order_Abstract $oOrder
     * @return string
     * @throws Exception
     */
    protected function getShippingDate($oOrder) {
        $sDateTime = parent::getShippingDate($oOrder);
        $sTimeZone = MLShop::gi()->getTimeZone();
        if (!empty($sTimeZone)) {
            $oDateTime = new DateTime($sDateTime, new DateTimeZone($sTimeZone));
        } else {
            $oDateTime = new DateTime($sDateTime);
        }

        $oDateTime->setTimezone(new DateTimeZone("UTC"));
        return $oDateTime->format("Y-m-d\TH:i:s\Z");
    }

}
