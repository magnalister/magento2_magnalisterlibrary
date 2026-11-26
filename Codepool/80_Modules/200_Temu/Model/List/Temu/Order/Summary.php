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

class ML_Temu_Model_List_Temu_Order_Summary {

    protected $aList = null;
    protected $sSelectionName;

    public function getList() {
        if ($this->aList === null) {
            $this->aList = array();
            $oSelection = MLDatabase::factory('globalselection')->set('selectionname', $this->getSelectionName());
            foreach ($oSelection->getList()->getList() as $oOrder) {
                $aData = $oOrder->get('data');
                $sMOrderID = $oOrder->get('elementId');

                $sCarrierName = '---';
                $sServiceName = '---';
                $sTotalPrice = '---';
                $sEstimatedText = '---';
                $sCarrierId = isset($aData['CarrierId']) ? $aData['CarrierId'] : '---';
                $sChannelId = isset($aData['ChannelId']) ? $aData['ChannelId'] : '---';
                if (isset($aData['globalinfo']['shippingservice'])) {
                    $aService = $aData['globalinfo']['shippingservice'];
                    $sCarrierName = isset($aService['CarrierName']) ? $aService['CarrierName'] : $sCarrierName;
                    $sServiceName = isset($aService['ServiceType']) ? $aService['ServiceType']
                        : (isset($aService['ShippingServiceName']) ? $aService['ShippingServiceName'] : $sServiceName);
                    if (isset($aService['Rate']['Amount'])) {
                        $sTotalPrice = $aService['Rate']['Amount'];
                    } elseif (isset($aService['estimatedCost'])) {
                        $sTotalPrice = $aService['estimatedCost'];
                    }
                    if (isset($aService['EstimatedText'])) {
                        $sEstimatedText = $aService['EstimatedText'];
                    }
                }

                $sWeight = isset($aData['Weight']['Value'])
                    ? $aData['Weight']['Value'] . ' ' . (isset($aData['Weight']['Unit']) ? $aData['Weight']['Unit'] : 'kg')
                    : '---';

                $sShippingDate = isset($aData['ShippingDate']) ? $aData['ShippingDate'] : '---';

                $this->aList[] = array(
                    'MOrderID' => $sMOrderID,
                    'ShippingDate' => $sShippingDate,
                    'Weight' => $sWeight,
                    'CarrierName' => $sCarrierName,
                    'ShippingServiceName' => $sServiceName,
                    'TotalPrice' => $sTotalPrice,
                    'EstimatedText' => $sEstimatedText,
                    'CarrierId' => $sCarrierId,
                    'ChannelId' => $sChannelId,
                );
            }
        }
        return $this->aList;
    }

    public function getFilters() {
        return array();
    }

    public function setSelectionName($sSelectionName) {
        $this->sSelectionName = $sSelectionName;
    }

    public function getSelectionName() {
        return $this->sSelectionName;
    }

    public function getHead() {
        $aHead = array();
        $aHead['MOrderID'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_MOrderID'),
        );
        $aHead['ShippingDate'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_ShippingDate'),
        );
        $aHead['Weight'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Weight'),
        );
        $aHead['CarrierName'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_CarrierName'),
        );
        $aHead['ShippingServiceName'] = array(
            'title' => MLI18n::gi()->get('ML_LABEL_MARKETPLACE_SHIPPING_METHOD'),
        );
        $aHead['TotalPrice'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_TotalPrice'),
        );
        $aHead['EstimatedText'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Shippinmethod_Estimate'),
        );
        return $aHead;
    }

    public function isSelectable() {
        return false;
    }
}
