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

class ML_Temu_Model_List_Temu_Order {

    protected $aList = array();
    protected $iCountTotal = 0;
    protected $iFrom = 0;
    protected $iCount = 5;
    protected $sOrder = '';
    protected $sSearch = '';
    protected $sStatus = 'all';
    protected $sSelectionName;

    public function getFilters() {
        $aFilter = array(
            'search' => array(
                'name' => 'search',
                'type' => 'search',
                'placeholder' => 'Productlist_Filter_sSearch',
                'value' => $this->sSearch,
            ),
//            'status' => array(
//                'name' => 'status',
//                'type' => 'select',
//                'value' => $this->sStatus,
//                'values' => array(
//                    array(
//                        'value' => 'all', 'label' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Filter_Status_Default')
//                    ),
//                    array(
//                        'value' => '2', 'label' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Filter_Status_Confirmed')
//                    ),
//                    array(
//                        'value' => '3', 'label' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Filter_Status_Processing')
//                    ),
//                    array(
//                        'value' => '4', 'label' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Filter_Status_Shipped')
//                    )
//                )
//            ),
        );
        return $aFilter;
    }

    private function prepareRequest() {
        $aRequest = array(
            'ACTION' => 'GetOrdersAcknowledgeStateForDateRange',
            'BEGIN' => date('Y-m-d H:i:s', time() - 60 * 60 * 24 * 30),
        );
        if ($this->sSearch != '') {
            $aRequest['SEARCH'] = $this->sSearch;
        }
        $aRequest['OrderStatus'] = 2;
        $aRequest['HasShippingLabelStatus'] = false;

        if ($this->sOrder != '') {
            $aSorting = explode('_', $this->sOrder);
            $aRequest['ORDERBY'] = $aSorting[0];
            if ($aSorting[1] == 'desc') {
                $aRequest['SORTORDER'] = 'DESC';
            } else {
                $aRequest['SORTORDER'] = 'ASC';
            }
        } else {
            $aRequest['ORDERBY'] = 'ImportDate';
            $aRequest['SORTORDER'] = 'DESC';
        }
        $aRequest['OFFSET'] = array(
            'START' => $this->iFrom,
            'COUNT' => $this->iCount
        );
        return $aRequest;
    }

    public function getList() {
        if (!isset($this->aList[$this->iFrom . '_' . $this->iCount])) {
            $this->iCountTotal = 0;
            try {
                $aResponse = MagnaConnector::gi()->submitRequestCached($this->prepareRequest(), 0);
            } catch (MagnaException $oExc) {
                MLMessage::gi()->addDebug($oExc);
            }
            if (!isset($aResponse['DATA']) || $aResponse['STATUS'] != 'SUCCESS' || !is_array($aResponse['DATA'])) {
                $this->aList[$this->iFrom . '_' . $this->iCount] = array();
            } else {
                $aAllData = $aResponse['DATA'];
                $this->iCountTotal = isset($aResponse['TotalCount']) ? $aResponse['TotalCount'] : count($aAllData);
                // Client-side pagination if API does not paginate
                if (!isset($aResponse['TotalCount']) && $this->iCount > 0) {
                    $aAllData = array_slice($aAllData, $this->iFrom, $this->iCount);
                }
                foreach ($aAllData as &$aOrder) {
                    $aOrder['isselected'] = $this->isSelected($aOrder['MOrderID']);
                }
                $this->aList[$this->iFrom . '_' . $this->iCount] = $aAllData;
            }
        }
        return $this->aList[$this->iFrom . '_' . $this->iCount];
    }

    public function getOrdersIds($blPage = false) {
        $mlOrdersIds = array();
        if (!$blPage) {
            $this->iCount = null;
        }
        foreach ($this->getList() as $aOrder) {
            // Skip orders that already have a package (shipping already bought)
            if (!empty($aOrder['PackageSn'])) {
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
            'aOrder' => array(
                'name' => 'ImportDate',
                'direction' => 'desc'
            )
        );
        return $aOut;
    }

    public function setLimit($iFrom, $iCount) {
        $this->iFrom = (int)$iFrom;
        $this->iCount = ((int)$iCount > 0) ? ((int)$iCount) : 5;
        return $this;
    }

    public function setFilters($aFilter) {
        $iPage = isset($aFilter['meta']['page']) ? ((int)$aFilter['meta']['page']) : 0;
        $iPage = $iPage < 0 ? 0 : $iPage;
        $iFrom = $iPage * $this->iCount;
        $this->iFrom = $iFrom;

        $this->sOrder = isset($aFilter['meta']['order']) ? $aFilter['meta']['order'] : '';
        $this->sSearch = isset($aFilter['search']) ? $aFilter['search'] : '';
        $this->sStatus = isset($aFilter['status']) ? $aFilter['status'] : 'all';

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

    public function getHead() {
        $aHead = array();
        $aHead['ImportDate'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_PurchaseDate'),
            'order' => 'ImportDate',
        );
        $aHead['MOrderID'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_MOrderID'),
            'order' => 'MOrderID',
            'type' => 'orderId',
        );
        $aHead['ShopOrderId'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_ShopOrderId'),
        );
        $aHead['OrderPaymentType'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_PaymentType'),
        );
        $aHead['PackageSn'] = array(
            'title' => MLI18n::gi()->get('ML_Temu_Shippinglabel_Orderlist_PackageSn'),
            'type' => 'packageSn',
        );
        return $aHead;
    }

    public function isSelectable() {
        return true;
    }

    public function setSelectionName($sSelectionName) {
        $this->sSelectionName = $sSelectionName;
    }

    public function getSelectionName() {
        return $this->sSelectionName;
    }
}
