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

class ML_Walmart_Model_Service_ImportOrders extends ML_Modul_Model_Service_ImportOrders_Abstract {

    /**
     * New Walmart orders only. An order that is already in the
     * shop is acknowledged again and never changed (Otto): the base importer
     * throws OrderExist itself, since getUpdateMode() is always false; this
     * check is the safety net. An order without products is never created -
     * it stays unacknowledged and comes again.
     *
     * @param ML_Shop_Model_Order_Abstract $oOrder
     * @param array $aOrder normalized order
     * @return string
     * @throws Exception
     */
    public function canDoOrder(ML_Shop_Model_Order_Abstract $oOrder, &$aOrder) {
        if ($oOrder->get('orders_id') !== null) {
            throw MLException::factory('Model_Service_ImportOrders_OrderExist')->setShopOrder($oOrder);
        }
        /* @var $oRules ML_Walmart_Helper_Model_Service_OrderImportRules */
        $oRules = MLHelper::gi('Model_Service_OrderImportRules');
        if (!$oRules->hasProducts($aOrder)) {
            throw new Exception('Walmart order '.$aOrder['MPSpecific']['MOrderID'].' has no products and is not created');
        }
        return 'Create order';
    }

    /**
     * Never update mode: the base keeps blUpdateMode once an export form
     * without products passed, and every later order of the run would then be
     * handled as an update. A Walmart order is imported once and never updated
     * (Otto, Temu): an existing order still gets the base OrderExist, one
     * without products is refused by canDoOrder().
     *
     * @param array $aOrder
     * @return bool
     */
    protected function getUpdateMode($aOrder) {
        return false;
    }

}
