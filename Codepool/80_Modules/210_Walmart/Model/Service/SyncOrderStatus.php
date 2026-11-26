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

/**
 * Walmart order status sync on the base: with
 * orderstatus.sync "auto", an order that reaches orderstatus.shipped is sent
 * as ConfirmShipment (MOrderID, ShippingDate, Carrier, TrackingCode), one that
 * reaches orderstatus.cancelled as CancelShipment - always the whole order;
 * the API ships or cancels the open lines. Walmart needs a reason for every
 * cancellation: the rows carry orderstatus.cancelreason (OrderSyncRules).
 * CONFIRMATIONS mark the order as synced; ERRORS go to the error log and the
 * order is sent again on the next run (base).
 */
class ML_Walmart_Model_Service_SyncOrderStatus extends ML_Modul_Model_Service_SyncOrderStatus_Abstract {

    /**
     * @param array $aRequest ACTION, SUBSYSTEM, MARKETPLACEID, DATA
     * @return array
     */
    protected function manipulateRequest($aRequest) {
        /* @var $oRules ML_Walmart_Helper_Model_Service_OrderSyncRules */
        $oRules = MLHelper::gi('Model_Service_OrderSyncRules');
        return $oRules->withCancellationReason($aRequest, $this->cancelApiAction, MLModule::gi()->getConfig('orderstatus.cancelreason'));
    }
}
