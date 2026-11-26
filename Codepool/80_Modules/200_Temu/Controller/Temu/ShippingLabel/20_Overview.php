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

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

class ML_Temu_Controller_Temu_ShippingLabel_Overview extends ML_Core_Controller_Abstract {

    protected $aParameters = array('controller');
    protected $sDownloadLink = null;

    /**
     * @var ML_Temu_Model_List_Temu_Overview
     */
    protected $oList = null;

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview');
    }

    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
    }

    protected function setFilter() {
        $aRequestFilter = MLRequest::gi()->data('filter');
        $sIdent = MLModule::gi()->getMarketPlaceId() . '_' . $this->getIdent();
        $aFilters = array();
        if ($aRequestFilter !== null) {
            $aFilters[$sIdent] = $aRequestFilter;
        }
        $aSessionFilter = MLSession::gi()->get('TEMUOVERVIEWLIST__filter.json');
        if (is_array($aSessionFilter)) {
            foreach ($aSessionFilter as $sController => $aFilter) {
                unset($aFilter['meta']);
                if (substr($sIdent, 0, strlen($sController)) == $sController && !isset($aFilters[$sController])) {
                    $aFilters[$sController] = $aFilter;
                }
                if (
                    (
                        $aRequestFilter === null ||
                        count($aRequestFilter) == 1 && isset($aRequestFilter['meta'])
                    ) && $sController == $sIdent
                ) {
                    if (isset($aRequestFilter['meta'])) {
                        $aFilter['meta'] = $aRequestFilter['meta'];
                    }
                    $aRequestFilter = $aFilter;
                }
            }
        }
        MLSession::gi()->set('TEMUOVERVIEWLIST__filter.json', $aFilters);
        $this->getOrderlist()->setFilters($aRequestFilter);
        return $this;
    }

    protected function getOrderlist() {
        if ($this->oList === null) {
            $this->oList = ML::gi()->instance('model_list_temu_overview');
            $this->oList->setSelectionName($this->getSelectionName());
        }
        return $this->oList;
    }

    public function __construct() {
        parent::__construct();
        $this->getOrderlist();
        $this->setFilter();

        $aFilter = MLRequest::gi()->data('filter');
        if (isset($aFilter['meta']['selection'])) {
            $aSelection = explode('_', $aFilter['meta']['selection']);
            if (count($aSelection) == 2) {
                if ($aSelection[1] == 'page') {
                    $aIds = $this->getOrderlist()->getOrdersIds(true);
                    if (MLHttp::gi()->isAjax()) {
                        MLSetting::gi()->add('aAjax', array('Redirect' => $this->getCurrentUrl()));
                    }
                } elseif ($aSelection[1] == 'filter') {
                    if (MLHttp::gi()->isAjax()) {
                        $aStatistic = $this->getOrderlist()->getStatistic();
                        $iFrom = 0;
                        $iCount = 5;
                        if (MLRequest::gi()->data('selectionlimit') !== null) {
                            list($iFrom, $iCount) = explode('_', MLRequest::gi()->data('selectionlimit'));
                        }
                        if ($aStatistic['iCountTotal'] > $iCount && $aStatistic['iCountTotal'] > $iFrom) {
                            MLSetting::gi()->add('aAjax', array('Next' => $this->getCurrentUrl(array(
                                'filter' => $aFilter,
                                'selectionlimit' => ($iFrom + $iCount) . "_" . $iCount,
                            ))));
                        } else {
                            MLSetting::gi()->add('aAjax', array('Redirect' => $this->getCurrentUrl()));
                        }
                        $aIds = $this->getOrderlist()->setLimit($iFrom, $iCount)->getOrdersIds(true);
                    } else {
                        $aIds = $this->getOrderlist()->getOrdersIds();
                    }
                } else {
                    $aIds = null;
                    if (MLHttp::gi()->isAjax()) {
                        MLSetting::gi()->add('aAjax', array('Redirect' => $this->getCurrentUrl()));
                    }
                }
                if ($aSelection[0] == 'sub') {
                    $this->deleteOrdersFromSelection($aIds);
                } elseif ($aIds !== null) {
                    $this->addOrderToSelection($aIds);
                }
            }
        }
    }

    public function getOrderListWidget() {
        $oList = $this->getOrderlist();
        $aDependencies = array();
        foreach ($oList->getFilters() as $oFilter) {
            if (is_object($oFilter)) {
                $aDependencies[get_class($oFilter)] = $oFilter->getFilterValue();
            }
        }
        $aStatistic = $oList->getStatistic();
        $this->includeView('widget_list_order', array('oList' => $oList, 'aStatistic' => $aStatistic));
    }

    public function getRowAction($aOrder) {
        $sId = isset($aOrder['ShipmentId']) ? $aOrder['ShipmentId'] : (isset($aOrder['MOrderID']) ? $aOrder['MOrderID'] : '');
        return $this->getCurrentUrl(array('ajax' => true, 'mlorderid' => $sId));
    }

    protected function getSelectedCount() {
        return MLDatabase::factory('globalselection')->set('selectionname', $this->getSelectionName())->getList()
            ->getQueryObject()
            ->getCount();
    }

    protected function callAjaxDeleteFromSelection() {
        $iOrderId = MLRequest::gi()->get('mlorderid');
        $this->deleteOrdersFromSelection(array($iOrderId));
        $this->includeView('widget_list_order_action_selection_selectionoption', array(
            'sName' => MLI18n::gi()->get(
                'Orderlist_Cell_aToMagnalisterSelection_selectedOrdersCountInfo',
                array('count' => $this->getSelectedCount())
            )
        ));
        return $this;
    }

    protected function callAjaxAddToSelection() {
        $iOrderId = MLRequest::gi()->get('mlorderid');
        $aData = $this->getRequest('selection');
        $this->addOrderToSelection(
            array($iOrderId),
            isset($aData['data']) && is_array($aData['data']) ? $aData['data'] : array()
        );
        $this->includeView('widget_list_order_action_selection_selectionoption', array(
            'sName' => MLI18n::gi()->get(
                'Orderlist_Cell_aToMagnalisterSelection_selectedOrdersCountInfo',
                array('count' => $this->getSelectedCount())
            )
        ));
        return $this;
    }

    protected function addOrderToSelection($aOrders, $aData = array()) {
        $oSelection = MLDatabase::factory('globalselection');
        foreach ($aOrders as $sOrder) {
            $oSelection->init()
                ->set('selectionname', $this->getSelectionName())
                ->set('elementId', $sOrder)
                ->set('data', $aData)
                ->save();
        }
        return $this;
    }

    protected function deleteOrdersFromSelection($aOrders = array()) {
        $oQuery = MLDatabase::factory('globalselection')->getList()
            ->getQueryObject();
        if (!empty($aOrders)) {
            $oQuery->where("selectionname= '" . $this->getSelectionName() . "' ")
                ->where("elementId in ('" . implode("', '", $aOrders) . "')");
        }
        MLMessage::gi()->addDebug(sprintf(MLI18n::gi()->get('Productlist_Message_sDeleteProducts'), $oQuery->doDelete()));
        MLMessage::gi()->addDebug($aOrders);
        return $this;
    }

    public function isSelectable() {
        return true;
    }

    public function showPagination() {
        return true;
    }

    public function render() {
        $sMethod = $this->getRequest('method');
        if ($sMethod != null) {
            $sMethodName = $sMethod . 'Shipping';
            if (method_exists($this, $sMethodName)) {
                if ($this->getSelectedCount() > 0) {
                    $this->{$sMethodName}();
                } else {
                    MLMessage::gi()->addWarn(MLI18n::gi()->get('ML_Temu_Shippinglabel_Upload_Form_Tooltip'));
                }
            }
        }
        $this->getOrderListWidget();
    }

    /**
     * @return array list of selected elementIds
     */
    protected function getSelectedOrderIds() {
        $aOrderIds = array();
        foreach (MLDatabase::factory('globalselection')
            ->set('selectionname', $this->getSelectionName())
            ->getList()->getList() as $oOrder) {
            $aOrderIds[] = $oOrder->get('elementId');
        }
        return $aOrderIds;
    }

    protected function cancelShipping() {
        $aOrderIds = $this->getSelectedOrderIds();
        try {
            MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'CancelShipment',
                'DATA' => array(
                    'ShipmentIds' => $aOrderIds,
                ),
            ));
            MLMessage::gi()->addSuccess(MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview_CancelShippingLabel'));
        } catch (MagnaException $oExc) {
        }
    }

    protected function deleteShipping() {
        $aOrderIds = $this->getSelectedOrderIds();
        try {
            MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'DeleteShipmentFromList',
                'DATA' => array(
                    'ShipmentIds' => $aOrderIds,
                ),
            ));
            MLMessage::gi()->addSuccess(MLI18n::gi()->get('ML_Temu_Shippinglabel_Overview_DeleteShippingLabel'));
        } catch (MagnaException $oExc) {
        }
    }

    protected function downloadShipping() {
        $oService = ML::gi()->instance('model_service_shipping');
        $oSelection = MLDatabase::factory('globalselection')->set('selectionname', $this->getSelectionName())->getList();
        $this->sDownloadLink = $oService
            ->setOrders($oSelection->getList())
            ->downloadShippingLabel();
    }

    public function getDownloadLink() {
        return $this->sDownloadLink;
    }

    protected function getSelectionName() {
        return 'temu_shippinglabel_overview';
    }
}
