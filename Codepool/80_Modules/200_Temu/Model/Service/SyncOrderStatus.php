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

class ML_Temu_Model_Service_SyncOrderStatus extends ML_Modul_Model_Service_SyncOrderStatus_Abstract {

    protected $sOrderIdentifier = 'MOrderID';

    protected $cancelApiAction = 'CancelOrder';

    /**
     * Set by execute() when the order-independent fulfillment config is incomplete.
     * The run is NOT aborted — cancellations/returns need none of that config and must keep
     * flowing; only shipped orders are deferred (skipped, kept out-of-sync) in
     * skipAOModifyOrderProcessing() until the merchant completes the configuration.
     */
    protected $blFulfillmentConfigIncomplete = false;

    /**
     * Config pre-check — a ConfirmShipment without the fulfillment config the API
     * needs (carrier/warehouse for self-fulfilled, warehouse/logistics type for buy-shipping)
     * fails on the API side without any merchant-visible feedback. The configuration is
     * validated ONCE, before any out-of-sync order is even looked up: an incomplete config
     * aborts the whole run with a merchant-visible Error Log entry, and the orders stay
     * out-of-sync so they are picked up automatically once the merchant completes the
     * configuration.
     */
    public function execute() {
        // Only enforce the fulfillment config when shipping confirmations can actually be
        // produced: with "Confirm Shipping With" on "Do not use" the merchant only syncs
        // cancellations/returns, which need none of this config — the run must not be blocked.
        $sShippedStatus = MLModule::gi()->getConfig('orderstatus.shipped');
        if (MLModule::gi()->getConfig('orderstatus.sync') == 'auto' && !empty($sShippedStatus)) {
            $aProblems = $this->getFulfillmentConfigProblems();
            if (!empty($aProblems)) {
                foreach ($aProblems as $sMessage) {
                    // 'Date' scopes the md5 dedupe key to the calendar day — one Error Log
                    // record per day per problem, repeat runs of the same day only bump
                    // dateadded (no flooding while the config stays incomplete).
                    MLErrorLog::gi()->addError(0, '', $sMessage, array(
                        'Marketplace' => 'Temu',
                        'Date' => date('Y-m-d'),
                    ));
                    $this->out($sMessage."\n");
                }
                MLLog::gi()->add('SyncOrderStatus_'.MLModule::gi()->getMarketPlaceId().'_WrongConfiguration', array(
                    'Problem' => 'Shipped-order confirmation deferred, incomplete fulfillment configuration',
                    'Missing' => $aProblems,
                ));
                // Do NOT abort the whole run: cancellations/returns need none of the fulfillment
                // config. Flag it so only shipped orders are deferred per-order below; everything
                // else keeps flowing through parent::execute().
                $this->blFulfillmentConfigIncomplete = true;
            }
        }

        parent::execute();
    }

    /**
     * Strict interpretation of the Buy-Shipping checkbox — a stored string 'false'/'0'/''
     * means OFF. Shared by the pre-check, the per-order guard and manipulateRequest so all
     * three always agree on the fulfillment mode.
     */
    protected function isBuyShippingEnabled() {
        $aConfig = MLModule::gi()->getConfig();
        $mValue = isset($aConfig['orderstatus.temu.usebuyshipping']) ? $aConfig['orderstatus.temu.usebuyshipping'] : null;
        return ML_Temu_Model_Modul::isBuyShippingEnabled($mValue);
    }

    /**
     * Returns the list of i18n messages for every order-independent fulfillment config
     * requirement that is not met. Empty array = sync may run.
     *
     * Always: carrier selection + warehouse. Under Buy Shipping (auto) the API still routes
     * self-fulfilled orders, so a carrier is mandatory in every mode.
     * Buy-Shipping (auto) additionally: logistics type.
     */
    protected function getFulfillmentConfigProblems() {
        $aConfig = MLModule::gi()->getConfig();
        $aProblems = array();

        $blBuyShipping = $this->isBuyShippingEnabled();

        if (empty($aConfig['orderstatus.sendcarrier.select'])) {
            $aProblems[] = MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SYNC_BLOCKED_CARRIER_MISSING');
        }

        if (empty($aConfig['orderstatus.temu.warehouseid'])) {
            $aProblems[] = MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SYNC_BLOCKED_WAREHOUSE_MISSING');
        }

        if ($blBuyShipping && empty($aConfig['orderstatus.temu.buyshipping.logisticstype'])) {
            $aProblems[] = MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SYNC_BLOCKED_LOGISTICSTYPE_MISSING');
        }

        return $aProblems;
    }

    /** Sentinel: the Buy-Shipping label status could not be fetched from the API this run. */
    const LABEL_STATUS_FETCH_FAILED = '__fetch_failed__';

    /**
     * Per-order guard — only send a ConfirmShipment for orders that are actually
     * ready, so an unready order is never marked synchronized while Temu still shows it as
     * un-shipped (silent data loss). Ready means:
     *   - a tracking code exists (self-fulfilled needs a resolvable carrier on top), OR
     *   - Buy Shipping: the order's shipping label has been bought AND is ready (CACHED),
     *     verified against Temu via GetShipmentList — a CREATING / PENDING / ERROR / missing
     *     label is NOT ready.
     * Orders that are not ready are skipped (kept out-of-sync for retry) with a merchant-visible
     * Error Log entry.
     */
    protected function skipAOModifyOrderProcessing($oOrder) {
        if (!$this->isShipped($oOrder->getShopOrderStatus())) {
            return parent::skipAOModifyOrderProcessing($oOrder);
        }

        $aData = $oOrder->get('data');
        $sOrderId = isset($aData[$this->sOrderIdentifier]) ? $aData[$this->sOrderIdentifier] : '';

        // Order-independent fulfillment config is incomplete (flagged in execute()): a shipped
        // order cannot be confirmed, so defer it (kept out-of-sync for retry). No per-order
        // Error Log here — execute() already wrote the merchant-visible daily config message.
        if ($this->blFulfillmentConfigIncomplete) {
            $this->deferShippedOrder($oOrder, $sOrderId, array());
            return true;
        }

        // trim() so a whitespace-only tracking ("   ") counts as missing — Temu rejects it and
        // empty() alone would let it through.
        $sTracking = trim((string)$oOrder->getShippingTrackingCode());
        $blBuyShipping = $this->isBuyShippingEnabled();

        // 1) A tracking code is present → the order can be confirmed. For self-fulfillment the
        //    carrier must additionally resolve for THIS order.
        if ($sTracking !== '') {
            if (!$blBuyShipping) {
                $sCarrier = $this->getCarrier($oOrder);
                if ($sCarrier === null || $sCarrier === '') {
                    $this->deferShippedOrder($oOrder, $sOrderId, array(
                        sprintf(MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SKIP_CARRIER_MISSING'), $sOrderId),
                    ));
                    return true;
                }
            }
            return parent::skipAOModifyOrderProcessing($oOrder);
        }

        // 2) No tracking yet.
        if ($blBuyShipping) {
            // Buy Shipping: the shipment rides on a purchased label. Ask Temu (via the API)
            // whether THIS order's label is actually ready (CACHED) before confirming.
            $sLabelStatus = $this->fetchBuyShippingLabelStatus($sOrderId);
            if ($sLabelStatus === self::LABEL_STATUS_FETCH_FAILED) {
                // Cannot verify this run — keep out-of-sync and retry later, no error entry.
                $this->deferShippedOrder($oOrder, $sOrderId, array());
                return true;
            }
            if ($sLabelStatus === 'CACHED') {
                return parent::skipAOModifyOrderProcessing($oOrder);
            }
            if ($sLabelStatus === null || $sLabelStatus === '') {
                // No shipping label has been bought for this order yet. The merchant still has a
                // choice: buy a Buy-Shipping label, OR enter a tracking number and let it ship
                // self-fulfilled. Spell out both so the message is not misleading.
                $sMessage = sprintf(MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SKIP_NOT_READY_NO_LABEL'), $sOrderId);
            } else {
                // A label was bought but is still being created / failed (CREATING/PENDING/ERROR).
                $sMessage = sprintf(MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SKIP_LABEL_NOT_READY'), $sOrderId, $sLabelStatus);
            }
            $this->deferShippedOrder($oOrder, $sOrderId, array($sMessage));
            return true;
        }

        // Self-fulfillment without a tracking code.
        $this->deferShippedOrder($oOrder, $sOrderId, array(
            sprintf(MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_SKIP_TRACKING_MISSING'), $sOrderId),
        ));
        return true;
    }

    /**
     * Defer a shipped order: log the given (already-formatted) merchant messages, then send the
     * order to the back of the ASC-sorted sync queue so repeated skips cannot starve other
     * out-of-sync orders. An empty $aMessages defers silently (the caller already logged, or a
     * transient fetch failure that should not spam the merchant).
     *
     * @param ML_Shop_Model_Order_Abstract $oOrder
     * @param string $sOrderId
     * @param string[] $aMessages Pre-formatted, merchant-visible messages
     */
    protected function deferShippedOrder($oOrder, $sOrderId, $aMessages) {
        foreach ($aMessages as $sMessage) {
            // 'Date' scopes the md5 dedupe key to the calendar day — one Error Log record per
            // day per order/problem, repeat runs of the same day only bump dateadded.
            MLErrorLog::gi()->addError(0, '', $sMessage, array(
                'MOrderID' => $sOrderId,
                'Date' => date('Y-m-d'),
            ));
            $this->out($sOrderId.':: '.$sMessage."\n");
        }
        if (!empty($aMessages)) {
            MLLog::gi()->add('SyncOrderStatus_'.MLModule::gi()->getMarketPlaceId().'_WrongConfiguration', array(
                'Problem' => 'ConfirmShipment skipped, order not ready for shipping confirmation',
                'MOrderID' => $sOrderId,
                'Missing' => $aMessages,
            ));
        }
        $oOrder->set('order_status_sync_last_check_date', 'NOW()');
        $oOrder->save();
    }

    /**
     * Fetch the current Buy-Shipping label status for one order from Temu (via GetShipmentList,
     * the same source as the Buy Shipping Services > Overview tab). GetShipmentList only returns
     * orders that have a label, so a missing row means no label was bought yet (null).
     *
     * @param string $sOrderId Temu MOrderID (ParentOrderSn)
     * @return string|null|string 'CACHED'/'CREATING'/'PENDING'/'ERROR' (label status),
     *         null when the order has no label, or self::LABEL_STATUS_FETCH_FAILED on API error.
     */
    protected function fetchBuyShippingLabelStatus($sOrderId) {
        if ($sOrderId === '') {
            return null;
        }
        try {
            // Short TTL: the same run may look up several orders; the label state changes slowly.
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetShipmentList',
                'SEARCH' => $sOrderId,
                'LIMIT'  => 50,
            ), 60);
        } catch (Exception $oExc) {
            return self::LABEL_STATUS_FETCH_FAILED;
        }
        if (!isset($aResponse['STATUS']) || $aResponse['STATUS'] !== 'SUCCESS' || !isset($aResponse['DATA']) || !is_array($aResponse['DATA'])) {
            return self::LABEL_STATUS_FETCH_FAILED;
        }
        // SEARCH is a LIKE match, so pick the row whose MOrderID equals this order exactly.
        foreach ($aResponse['DATA'] as $aShipment) {
            if (isset($aShipment['MOrderID']) && (string)$aShipment['MOrderID'] === (string)$sOrderId) {
                return isset($aShipment['ShippingLabelStatus']) ? $aShipment['ShippingLabelStatus'] : null;
            }
        }
        return null;
    }

    protected function manipulateRequest($aRequest) {
        $aConfig = MLModule::gi()->getConfig();
        if ($aRequest['ACTION'] == 'CancelOrder') {
            foreach ($aRequest['DATA'] as &$aOrder) {
                $aOrder['CancellationReason'] = '1'; // Out of Stock (hardcoded, see FEAT-017 for future config support)
            }
        }
        // Add fulfillment config to shipment confirmation requests
        if ($aRequest['ACTION'] == 'ConfirmShipment') {
            $warehouseId = isset($aConfig['orderstatus.temu.warehouseid']) ? $aConfig['orderstatus.temu.warehouseid'] : '';
            $carrierId = isset($aConfig['orderstatus.sendcarrier.select']) ? $aConfig['orderstatus.sendcarrier.select'] : '';
            // 'sendcarrier.select' can hold a resolution MODE (shop-matching / free-text /
            // attribute) instead of a fixed Temu carrier id — a mode must never be sent as
            // CarrierId; the API then resolves the id from the per-order 'Carrier' name.
            if (in_array($carrierId, array('sendCarrierMatching', 'orderFreeTextField'), true)
                || strpos($carrierId, 'a_') === 0) {
                $carrierId = '';
            }
            // Bool checkbox: true = use Buy Shipping per Temu's per-order assignment (auto),
            // false (default) = force self-fulfilled for all orders. Strict check shared with
            // the config guards — a stored string 'false' must not enable Buy Shipping.
            $blUseBuyShipping = $this->isBuyShippingEnabled();
            $fulfillmentMode = $blUseBuyShipping ? 'auto' : 'self';

            foreach ($aRequest['DATA'] as &$aOrder) {
                // Fulfillment routing: API uses this to decide self-fulfilled vs buy-shipping
                $aOrder['FulfillmentMode'] = $fulfillmentMode;

                if (!empty($warehouseId)) {
                    $aOrder['WarehouseId'] = $warehouseId;
                }

                if (!empty($carrierId)) {
                    $aOrder['CarrierId'] = $carrierId;
                }

                // Buy-Shipping package defaults (API uses these for shipment.create)
                if ($fulfillmentMode === 'buy-shipping' || $fulfillmentMode === 'auto') {
                    $aOrder['BuyShipping'] = array(
                        'Weight' => isset($aConfig['orderstatus.temu.buyshipping.weightamount']) ? $aConfig['orderstatus.temu.buyshipping.weightamount'] : '1',
                        'WeightUnit' => isset($aConfig['orderstatus.temu.buyshipping.weightunit']) ? $aConfig['orderstatus.temu.buyshipping.weightunit'] : 'KILOGRAM',
                        'Length' => isset($aConfig['orderstatus.temu.buyshipping.length']) ? $aConfig['orderstatus.temu.buyshipping.length'] : '30',
                        'Width' => isset($aConfig['orderstatus.temu.buyshipping.width']) ? $aConfig['orderstatus.temu.buyshipping.width'] : '20',
                        'Height' => isset($aConfig['orderstatus.temu.buyshipping.height']) ? $aConfig['orderstatus.temu.buyshipping.height'] : '15',
                        'DimensionUnit' => isset($aConfig['orderstatus.temu.buyshipping.dimensionunit']) ? $aConfig['orderstatus.temu.buyshipping.dimensionunit'] : 'CENTIMETER',
                        'ShipLater' => !empty($aConfig['orderstatus.temu.buyshipping.shiplater']),
                        'ShipLogisticsType' => isset($aConfig['orderstatus.temu.buyshipping.logisticstype']) ? $aConfig['orderstatus.temu.buyshipping.logisticstype'] : '',
                    );
                }
            }
        }


        return $aRequest;
    }

    /**
     * Post-call readiness gate for Buy Shipping.
     *
     * For a Buy-Shipping order the ConfirmShipment response carries a ShippingLabelStatus.
     * The shipment is only truly confirmed once Temu reports the label as CACHED (created and
     * downloadable — it then carries a tracking number; matches the API's own success gate,
     * ShippingLabelHelper::STATUS_CACHED). Anything else is not a real confirmation:
     *   - PENDING / CREATING: the label is still in progress → persist the status and leave the
     *     order out-of-sync so the next run re-confirms once it is CACHED (retryable).
     *   - ERROR: a terminal failure — re-confirming the same request would only re-error. Log a
     *     merchant-visible Error Log and mark the order synced so it leaves the retry queue; the
     *     merchant must review the issue and buy the label again in Buy Shipping Services.
     *
     * Either way the order is never silently marked synced while unconfirmed (the reported data
     * loss). Self-fulfilled confirms carry no ShippingLabelStatus and fall through to the parent.
     */
    protected function saveOrderData($oOrder, $aResponseData = array()) {
        $sLabelStatus = isset($aResponseData['ShippingLabelStatus']) ? $aResponseData['ShippingLabelStatus'] : null;

        if ($sLabelStatus !== null && $sLabelStatus !== 'CACHED') {
            if ($sLabelStatus === 'ERROR') {
                // Terminal: surface to the merchant, then let the parent persist the label state
                // and mark synced so we stop retrying a request that will keep failing.
                $aData = $oOrder->get('data');
                $sOrderId = isset($aData[$this->sOrderIdentifier]) ? $aData[$this->sOrderIdentifier] : '';
                $sErr = isset($aResponseData['ShippingLabelErrorMsg']) ? $aResponseData['ShippingLabelErrorMsg'] : '';
                // 'Date' scopes the md5 dedupe to the calendar day — one record per day per order.
                MLErrorLog::gi()->addError(0, '', sprintf(MLI18n::gi()->get('ML_TEMU_ORDERSTATUS_BUYSHIPPING_LABEL_ERROR'), $sOrderId, $sErr), array(
                    'MOrderID' => $sOrderId,
                    'Date' => date('Y-m-d'),
                ));
                $this->out($sOrderId.':: Buy-Shipping label error — order not retried.'."\n");
                parent::saveOrderData($oOrder, $aResponseData);
                return;
            }

            // PENDING / CREATING → persist status, keep out-of-sync (retryable), don't starve the batch.
            $aOrderData = $oOrder->get('data');
            $aOrderData = $this->extendSaveOrderData($aOrderData, $aResponseData);
            $oOrder->set('data', $aOrderData);
            $oOrder->set('order_status_sync_last_check_date', 'NOW()');
            $oOrder->save();
            return;
        }

        parent::saveOrderData($oOrder, $aResponseData);
    }

    /**
     * FEAT-019-P05: Update shipping label display from API response after shipment confirmation.
     */
    protected function extendSaveOrderData($aOrderData, $aResponseData) {
        $aOrderData = parent::extendSaveOrderData($aOrderData, $aResponseData);

        $sStatus = isset($aResponseData['ShippingLabelStatus']) ? $aResponseData['ShippingLabelStatus'] : null;
        if ($sStatus !== null) {
            $sLink = isset($aResponseData['ShippingLabelDownloadLink']) ? $aResponseData['ShippingLabelDownloadLink'] : '';
            $sError = isset($aResponseData['ShippingLabelErrorMsg']) ? $aResponseData['ShippingLabelErrorMsg'] : '';
            $aOrderData['ShippingLabel'] = ML_Temu_Helper_Model_Service_OrderData_Normalize::formatShippingLabelValue($sStatus, $sLink, $sError);
        }

        return $aOrderData;
    }

    protected function otherActions($oOrder) {
        $sShopStatus = $oOrder->getShopOrderStatus();
        if ($this->isReturned($sShopStatus)) {
            $aData = $oOrder->get('data');
            $sOrderId = $aData[$this->sOrderIdentifier];
            $aReturnModels[$sOrderId] = $oOrder;
            $sCarrier = $this->getCarrier($oOrder);
            $aReturnOrderRequest[$sOrderId] = array(
                $this->sOrderIdentifier => $sOrderId,
                'ShippingDate' => $this->getShippingDate($oOrder),
                'Carrier' => $sCarrier,
                'TrackingCode' =>$oOrder->getShippingTrackingCode(),
                'ShopOrderId' =>$oOrder->getShopOrderId(),

            );

            $this->submitRequestAndProcessResult('ReturnOrder', $aReturnOrderRequest, $aReturnModels);
        }
    }

    protected function isReturned($sShopStatus) {
        $oModule = MLModule::gi();
        $sReturnState = $oModule->getConfig('orderstatus.return');

        return $sShopStatus == $sReturnState;
    }

    protected function getCarrier($oOrder) {
        $sCarrier = $this->getCarrierValue('orderstatus.sendcarrier', $oOrder);

        return $sCarrier;
    }

    /**
     * Returns carrier value based on configuration settings and shipping type in shop system
     *
     * @param $carrierType
     * @param ML_Shop_Model_Order_Abstract $oOrder
     * @param string $marketplaceCarrierType
     * @return string
     */
    private function getCarrierValue($carrierType, $oOrder = null) {
        $oModule = MLModule::gi();
        $selectValue = $oModule->getConfig($carrierType. '.select');
        $carrierValue = null;
        switch ($selectValue) {
            case 'sendCarrierMatching':
                $carrierMatches = $oModule->getConfig($carrierType . '.matching');
                $sMatchedKey = $this->findMatchingConfigKey($carrierMatches, $oOrder);
                if ($sMatchedKey !== null) {
                    $carrierValue = $carrierMatches[$sMatchedKey]['marketplaceCarrier'];
                }
                break;
            case 'orderFreeTextField':
                $carrierValue = $oOrder->getAdditionalOrderField('returnCarrier');
                break;
            default:
            {
                //order attribute freetext field(only in Shopware 5)
                if (strpos($selectValue, 'a_') === 0) {
                    $carrierValue = $oOrder->getAttributeValue($selectValue);
                    break;
                }

                //checks if carrier is set as marketplace value
                $carrierValue = $this->getMarketplaceCarrier($selectValue);
                break;
            }
        }

        if ($carrierValue === null) {
            $this->reportWrongConfiguration($carrierType . ' is not configured!', array(), 'syncorderstatus_errorlog_carrier_not_configured');
        }

        return $carrierValue;
    }

    /**
     * Returns marketplace carrier value based on predefined carrier list provided by Temu
     *
     * @param $marketplaceCarrierType
     * @param $value
     * @return string
     */
    private function getMarketplaceCarrier($value, $filter = 'Carriers') {
        $carrierValue = null;
        $apiMarketplaceCarriers = MLModule::gi()->getTemuOptionsConfiguration($filter);

        foreach ($apiMarketplaceCarriers[$filter] as $key => $marketplaceCarrier) {
            // Cast to string: PHP auto-converts numeric string array keys to int,
            // but config values are always stored as strings
            if ((string)$value === (string)$key) {
                $carrierValue = $marketplaceCarrier;
                break;
            }
        }
        return $carrierValue;
    }
}
