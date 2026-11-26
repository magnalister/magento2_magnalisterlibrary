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

class ML_Temu_Model_List_Temu_Overview {

    protected $aList = null;
    protected $iCountTotal = 0;
    protected $iFrom = 0;
    protected $iCount = 10;
    protected $sOrder = '';
    protected $sSearch = '';
    protected $sSelectionName;

    public function getFilters() {
        return array();
    }

    private function prepareRequest() {
        $aRequest = array(
            'ACTION' => 'GetShipmentList',
        );
        if ($this->sSearch != '') {
            $aRequest['SEARCH'] = $this->sSearch;
        }
        if ($this->sOrder != '') {
            $aSorting = explode('_', $this->sOrder);
            $aRequest['ORDERBY'] = $aSorting[0];
            if (isset($aSorting[1]) && $aSorting[1] == 'desc') {
                $aRequest['SORTORDER'] = 'DESC';
            } else {
                $aRequest['SORTORDER'] = 'ASC';
            }
        }
        return $aRequest;
    }

    public function getList() {
        if ($this->aList === null) {
            $this->iCountTotal = 0;
            $this->aList = array();
            try {
                $aResponse = MagnaConnector::gi()->submitRequest($this->prepareRequest());
            } catch (MagnaException $oExc) {
                return $this->aList;
            }
            if (!isset($aResponse['DATA']) || $aResponse['STATUS'] != 'SUCCESS' || !is_array($aResponse['DATA'])) {
                return $this->aList;
            }
            $this->aList = $aResponse['DATA'];
            foreach ($this->aList as &$aOrder) {
                $sShipmentId = isset($aOrder['ShipmentId']) ? $aOrder['ShipmentId']
                    : (isset($aOrder['packageSn']) ? $aOrder['packageSn'] : '');
                $aOrder['MOrderID'] = isset($aOrder['MOrderID']) ? $aOrder['MOrderID'] : $sShipmentId;
                $aOrder['isselected'] = $this->isSelected($aOrder['MOrderID']);

                if (isset($aOrder['CreatedDate']) && $aOrder['CreatedDate'] !== '0000-00-00 00:00:00') {
                    $aOrder['CreatedDate'] = date(MLI18n::gi()->get('sDateTimeFormat'), strtotime($aOrder['CreatedDate']));
                }

                if (!isset($aOrder['CarrierInfo'])) {
                    $aOrder['CarrierInfo'] = isset($aOrder['CarrierName']) ? $aOrder['CarrierName'] : '---';
                    if (isset($aOrder['TrackingId']) && $aOrder['TrackingId'] != '') {
                        $aOrder['CarrierInfo'] .= '<br>' . $aOrder['TrackingId'];
                    }
                }

                if (!isset($aOrder['ShippingLabelStatus'])) {
                    $aOrder['ShippingLabelStatus'] = '---';
                }

                // Build ShopOrderId with link to shop order detail
                $sShopOrderId = isset($aOrder['ShopOrderId']) ? $aOrder['ShopOrderId'] : '';
                $sMOrderID = $aOrder['MOrderID'];
                if ($sShopOrderId !== '' || $sMOrderID !== '') {
                    try {
                        $oOrder = MLOrder::factory()->getByMagnaOrderId($sMOrderID);
                        $sEditUrl = $oOrder->getEditLink();
                        $sLabel = $sShopOrderId !== '' ? $sShopOrderId : $sMOrderID;
                        $aOrder['ShopOrderLink'] = '<a href="' . $sEditUrl . '" target="_blank">' . htmlspecialchars($sLabel, ENT_QUOTES, 'UTF-8') . '</a>';
                    } catch (Exception $oEx) {
                        $aOrder['ShopOrderLink'] = $sShopOrderId !== '' ? htmlspecialchars($sShopOrderId, ENT_QUOTES, 'UTF-8') : '---';
                    }
                } else {
                    $aOrder['ShopOrderLink'] = '---';
                }

                // Build Comment column — show error message for ERROR status
                $sStatus = isset($aOrder['ShippingLabelStatus']) ? $aOrder['ShippingLabelStatus'] : '';
                if ($sStatus === 'ERROR') {
                    $sErrorMsg = isset($aOrder['ErrorMessage']) ? $aOrder['ErrorMessage']
                        : (isset($aOrder['Comment']) ? $aOrder['Comment'] : '');
                    $aOrder['CommentDisplay'] = '<span class="statusRed">'
                        . ($sErrorMsg !== '' ? htmlspecialchars($sErrorMsg, ENT_QUOTES, 'UTF-8') . '<br>' : '')
                        . MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview_ErrorNote')
                        . '</span>';
                    $aOrder['hasError'] = true;
                } else {
                    $aOrder['CommentDisplay'] = isset($aOrder['Comment']) ? htmlspecialchars($aOrder['Comment'], ENT_QUOTES, 'UTF-8') : '---';
                    $aOrder['hasError'] = false;
                }
            }
            $this->iCountTotal = count($this->aList);
        }
        if ($this->iCount !== null) {
            return array_slice($this->aList, $this->iFrom, $this->iCount);
        }
        return $this->aList;
    }

    public function getOrdersIds($blPage = false) {
        $mlOrdersIds = array();
        if (!$blPage) {
            $this->iCount = null;
        }
        foreach ($this->getList() as $aOrder) {
            // Skip ERROR rows — no actions possible on failed shipments
            if (!empty($aOrder['hasError'])) {
                continue;
            }
            $mlOrdersIds[] = $aOrder['MOrderID'];
        }
        return $mlOrdersIds;
    }

    public function getStatistic() {
        $this->getList();
        $aOut = array(
            'iCountPerPage' => $this->iCount,
            'iCurrentPage' => ($this->iCount > 0) ? $this->iFrom / $this->iCount : 0,
            'iCountTotal' => $this->iCountTotal,
            'aOrder' => array(),
        );
        return $aOut;
    }

    public function setLimit($iFrom, $iCount) {
        $this->iFrom = (int)$iFrom;
        $this->iCount = ((int)$iCount > 0) ? ((int)$iCount) : 10;
        return $this;
    }

    public function setFilters($aFilter) {
        $iPage = isset($aFilter['meta']['page']) ? ((int)$aFilter['meta']['page']) : 0;
        $iPage = $iPage < 0 ? 0 : $iPage;
        $iFrom = $iPage * $this->iCount;
        $this->iFrom = $iFrom;

        $this->sOrder = isset($aFilter['meta']['order']) ? $aFilter['meta']['order'] : '';
        $this->sSearch = isset($aFilter['search']) ? $aFilter['search'] : '';

        return $this;
    }

    public function isSelected($sMlOrderId) {
        $i = MLDatabase::factory('globalselection')
            ->set('elementId', $sMlOrderId)
            ->set('selectionname', $this->getSelectionName())->getList()
            ->getQueryObject()
            ->getCount();
        return $i > 0;
    }

    public function setSelectionName($sSelectionName) {
        $this->sSelectionName = $sSelectionName;
    }

    public function getSelectionName() {
        return $this->sSelectionName;
    }

    public function isSelectable() {
        return true;
    }

    public function getHead() {
        $aHead = array();
        $aHead['CreatedDate'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview_CreatedDate'),
        );
        $aHead['MOrderID'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_MOrderID'),
        );
        $aHead['ShopOrderLink'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_ShopOrderId'),
        );
        $aHead['ShippingLabelStatus'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_ShippingStatus'),
        );
        $aHead['CarrierInfo'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview_SenderAndTrackingId'),
        );
        $aHead['CommentDisplay'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview_Comment'),
        );
        return $aHead;
    }
}
