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

class ML_Temu_Controller_Temu_ShippingLabel_Upload_ShippingMethod extends ML_Core_Controller_Abstract {

    protected $aParameters = array('controller');

    /**
     * @var ML_Temu_Model_List_Temu_Order_ShippingMethod
     */
    protected $oList = null;

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_Temu_Shippinglabel_Upload_Shippingmethod');
    }

    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
    }

    public static function getTabDefault() {
        return false;
    }

    protected function getOrderlist() {
        if ($this->oList === null) {
            $this->oList = ML::gi()->instance('model_list_temu_order_shippingmethod');
            $this->oList->setSelectionName($this->getSelectionName());
        }
        return $this->oList;
    }

    public function __construct() {
        parent::__construct();
        $this->saveData();
        $this->getOrderlist();
    }

    /**
     * includes View/widget/orderlist.php
     */
    public function getOrderListWidget() {
        $oList = $this->getOrderlist();
        $this->includeView('widget_list_order', array('oList' => $oList, 'aStatistic' => array()));
    }

    /**
     * Save form data from the Package Information step into globalselection
     */
    protected function saveData() {
        if ($this->getRequest('weight') !== null) {
            $aOrders = array();
            foreach (array('Length', 'Width', 'Height') as $sDimension) {
                $aRequestData = $this->getRequest(strtolower($sDimension));
                if (is_array($aRequestData)) {
                    foreach ($aRequestData as $sOrderId => $sValue) {
                        $aOrders[$sOrderId]['PackageDimensions'][$sDimension] = (float)$sValue;
                    }
                }
            }
            foreach ($this->getRequest('weight') as $sOrderId => $sValue) {
                $aOrders[$sOrderId]['Weight']['Value'] = (float)$sValue;
                $aOrders[$sOrderId]['Weight']['Unit'] = 'kg';
                $aOrders[$sOrderId]['MOrderID'] = $sOrderId;
            }
            $aRequestDate = $this->getRequest('date');
            if (is_array($aRequestDate)) {
                foreach ($aRequestDate as $sOrderId => $sValue) {
                    $aOrders[$sOrderId]['ShippingDate'] = $sValue;
                }
            }
            $aRequestItems = $this->getRequest('ItemList');
            if (is_array($aRequestItems)) {
                foreach ($aRequestItems as $sOrderId => $aItems) {
                    foreach ($aItems as $sItemId => $iQuantity) {
                        $aOrders[$sOrderId]['ItemList'][] = array(
                            'OrderItemId' => $sItemId,
                            'Quantity' => (float)$iQuantity,
                        );
                    }
                }
            }

            $oSelection = MLDatabase::factory('globalselection');
            foreach ($aOrders as $sOrderId => $aData) {
                $oSelection->init()->set('elementId', $sOrderId)
                    ->set('selectionname', $this->getSelectionName());
                $aOrderData = $oSelection->get('data');
                if (isset($aOrderData['globalinfo'])) {
                    $aData['globalinfo'] = $aOrderData['globalinfo'];
                }
                $oSelection->set('elementId', $sOrderId)
                    ->set('data', $aData)
                    ->save();
            }
        }
        return $this;
    }

    public function getRowAction($aOrder = array()) {
        return '';
    }

    public function isSelectable() {
        return true;
    }

    public function showPagination() {
        return false;
    }

    protected function getSelectionName() {
        return 'temu_shippinglabel_orderlist';
    }

    public function render() {
        $this->getOrderListWidget();
    }
}
