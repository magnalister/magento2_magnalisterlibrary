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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

abstract class ML_Modul_Model_Service_SyncOrderStatus_Abstract extends ML_Modul_Model_Service_Abstract {
    protected $blVerbose = false;
    protected $sOrderIdentifier = 'MOrderID';
    protected $sOrderIdConfirmations = 'MOrderId';
    protected $iOrderPerRequest = 100;

    protected $cancelApiAction = 'CancelShipment';

    public function __construct() {
        MLDatabase::getDbInstance()->logQueryTimes(false);
        MagnaConnector::gi()->setTimeOutInSeconds(600);
        @set_time_limit(60 * 10); // 10 minutes per module
        parent::__construct();
    }

    public function getOrderPerRequest() {
        return $this->iOrderPerRequest;
    }

    public function __destruct() {
        MagnaConnector::gi()->resetTimeOut();
        MLDatabase::getDbInstance()->logQueryTimes(true);
    }

    /*
     * You can modify the order and(or)[A(nd)O(r)] skip it in processing
     * @param:
     *  $oOrder: the order object
     * @return: if true should skip this order in process
     */
    protected function skipAOModifyOrderProcessing($oOrder) {
        return false;
    }

    public function execute() {
        $oModule = MLModule::gi();

        if ($oModule->getConfig('orderstatus.sync') == 'auto') {
            $oOrder = MLOrder::factory()->setKeys(array_keys(array('special' => $this->sOrderIdentifier)));
            $iOffset = 0;//(int)MLModule::gi()->getConfig('orderstatussyncoffset');
            $iTotal = $oOrder->getOutOfSyncOrdersArray(0, true);
            if ($iOffset > $iTotal) {
                $iOffset = 0;
                MLModule::gi()->setConfig('orderstatussyncoffset', $iOffset);
            }
            $this->showStatistics($iTotal, $iOffset);
            $aChanged = $oOrder->getOutOfSyncOrdersArray($iOffset);
            $oList = $oOrder->getList();
            $oList->getQueryObject()->where("current_orders_id IN ('" . implode("', '", $aChanged) . "')");
            $oList->getQueryObject()->orderBy('order_status_sync_last_check_date ASC');

            $aOrderGroups = array_chunk($oList->getList(), 10);
            foreach ($aOrderGroups as $aOrders) {
                $aCanceledRequest = array();
                $aCanceledModels = array();
                $aShippedRequest = array();
                $aShippedModels = array();
                foreach ($aOrders as $oOrder) {
                    try {
                        $sShopStatus = $oOrder->getShopOrderStatus();
                        if ($sShopStatus != $oOrder->get('status')) {
                            $aData = $oOrder->get('data');
                            $sOrderId = $aData[$this->sOrderIdentifier];
                            // skip (and / or) modify order
                            if ($this->skipAOModifyOrderProcessing($oOrder)) {
                                MLHelper::gi('stream')->stream(
                                    MLHelper::gi('Model_Service_SyncOrderStatusMessage')
                                        ->orderSkipped($sOrderId)
                                );
                                continue;
                            }
                            if ($this->isCancelled($sShopStatus)) {
                                $aCanceledRequest[$sOrderId] = array($this->sOrderIdentifier => $sOrderId);
                                $aCanceledModels[$sOrderId] = $oOrder;
                            } elseif ($this->isShipped($sShopStatus)) {
                                $sCarrier = $this->getCarrier($oOrder);
                                $aShippedRequest[$sOrderId] = array(
                                    $this->sOrderIdentifier => $sOrderId,
                                    'ShippingDate' => $this->getShippingDate($oOrder),
                                    'Carrier' => $sCarrier,
                                    'TrackingCode' => $oOrder->getShippingTrackingCode()
                                );
                                $this->extendShippedRequest($aShippedRequest[$sOrderId], $sShopStatus, $oOrder);
                                $aShippedModels[$sOrderId] = $oOrder;
                            } else {
                                $this->otherActions($oOrder);
                                // In this case update order status in magnalister tables
                                $oOrder->set('status', $sShopStatus); // use the same order status as request beginning because during process it could change
                                $oOrder->set('order_status_sync_last_check_date', 'NOW()'); // update date when last check happened
                                $oOrder->save();
                                continue;
                            }
                        }
                    } catch (Exception $oExc) {
                        $sLogKey = 'SyncOrderStatus_'.MLModule::gi()->getMarketPlaceId().'_Exception';
                        $aOrderData = $oOrder->get('data');
                        $mOrderId = isset($aOrderData[$this->sOrderIdentifier])
                            ? $aOrderData[$this->sOrderIdentifier]
                            : null;
                        MLHelper::gi('stream')->stream(
                            MLHelper::gi('Model_Service_SyncOrderStatusMessage')
                                ->orderException($mOrderId, $oExc->getMessage(), $sLogKey)
                        );
                        MLLog::gi()->add($sLogKey, array(
                            'Exception' => array(
                                'Message' => $oExc->getMessage(),
                                'Code' => $oExc->getCode(),
                                'Backtrace' => $oExc->getTrace(),
                            )
                        ));
                        if ($oExc->getMessage() === 'This order is not found in shop') {
                            $oOrder->set('order_exists_in_shop', 0);
                        }
                    }

                    $oOrder->set('order_status_sync_last_check_date', 'NOW()'); // update date when last check happened
                    $oOrder->save();
                }
                //echo print_m($aShippedRequest, '$aShippedRequest')."\n";
                //echo print_m($aCanceledRequest, '$aCanceledRequest')."\n";
                $this->submitRequestAndProcessResult('ConfirmShipment', $aShippedRequest, $aShippedModels);
                $this->submitRequestAndProcessResult($this->cancelApiAction, $aCanceledRequest, $aCanceledModels);
            }
        }
    }

    /**
     * return the carrier
     *  special in eBay it check for a valid value in carrier list
     *
     * @param ML_Shop_Model_Order_Abstract $oOrder
     * @return string $sCarrier
     */
    protected function getCarrier($oOrder)  {
        $sConfigCarrier = $this->getOrderstatusCarrier();
        switch ($sConfigCarrier) {
            case 'matchShopShippingOptions':
                $aCarrierShippingMethodMatching = MLModule::gi()->getConfig('orderstatus.carrier.matching');
                $sMatchedKey = $this->findMatchingConfigKey($aCarrierShippingMethodMatching, $oOrder);
                if ($sMatchedKey === null) {
                    return null;
                }
                if ($aCarrierShippingMethodMatching[$sMatchedKey]['marketplaceCarrier'] === 'UseShopValue') {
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
            case '-1':
                return $oOrder->getShopOrderCarrierOrShippingMethod();
            default:
            {
                //order attribute freetext field(only in Shopware 5 + 6)
                if (strpos($sConfigCarrier, 'a_') === 0) {
                    return $oOrder->getAttributeValue($sConfigCarrier);
                }

                //predefined carrier
                if (!empty($sConfigCarrier)) {
                    return $sConfigCarrier;
                }
                $this->reportWrongConfiguration('#carrier-code# is not configured!', array(), 'syncorderstatus_errorlog_carrier_not_configured');
                return null;
            }
        }

    }

    /**
     * Records a configuration problem in the log AND states it in the run output.
     *
     * Every one of these problems used to reach the log file only, so a run whose carrier could
     * not be resolved printed nothing and looked successful. Marketplace modules that copy
     * getCarrier() instead of extending it (Amazon, Otto, Obi, Temu) call this too, which is why
     * it lives here rather than being repeated at each site.
     *
     * The error log entry is what the merchant sees, so it gets a translated text instead of
     * $sProblem; only the generic text carries $sProblem along as technical detail.
     *
     * @param string $sProblem     technical description for the log file and the sync output
     * @param array  $aContext     extra fields for the log file; MOrderID and ShopCarrierName
     *                             also go into the error log
     * @param string $sErrorLogKey i18n key of the merchant-facing error log text
     * @return void
     */
    protected function reportWrongConfiguration($sProblem, $aContext = array(), $sErrorLogKey = 'syncorderstatus_errorlog_configuration_problem') {
        MLLog::gi()->add(
            'SyncOrderStatus_'.MLModule::gi()->getMarketPlaceId().'_WrongConfiguration',
            array_merge(array('Problem' => $sProblem), $aContext)
        );
        MLHelper::gi('stream')->stream(
            MLHelper::gi('Model_Service_SyncOrderStatusMessage')->wrongConfiguration($sProblem)
        );

        $aErrorLogData = array_filter(
            array_intersect_key($aContext, array_flip(array('MOrderID', 'ShopCarrierName'))),
            function ($mValue) {
                return $mValue !== null && $mValue !== '';
            }
        );
        if ($sErrorLogKey === 'syncorderstatus_errorlog_configuration_problem') {
            $aErrorLogData['Details'] = $sProblem;
        }
        // addError() deduplicates by message + data, so repeated runs only refresh the date.
        MLErrorLog::gi()->addError(0, '', MLI18n::gi()->get($sErrorLogKey), $aErrorLogData);
    }

    protected function extendSaveOrderData($aOrderData, $aResponseData) {
        if (isset($aResponseData['Note']) && !empty($aResponseData['Note'])) {
            $aOrderData['Note'] = $aResponseData['Note'];
        } elseif (isset($aOrderData['Note'])) {
            unset($aOrderData['Note']);
        }

        return $aOrderData;
    }

    protected function saveOrderData($oOrder, $aResponseData = array()) {
        $oOrder->set('status', $oOrder->getShopOrderStatus());
        $aOrderData = $oOrder->get('data');
        $aOrderData = $this->extendSaveOrderData($aOrderData, $aResponseData);
        $oOrder->set('data', $aOrderData);
        $oOrder->save();
    }


    /**
     * implemented to extend it
     *  special in eBay if order cant updated any more
     */
    protected function postProcessError($aError, &$aModels) {

    }

    /**
     * @param $sAction
     * @param $aRequest
     * @param $aModels
     * @param $singleOrderRequest null|string - Marketplace Order id of processing order, Warning only use when the API request needs to be done per (one) order
     * @return void
     */
    protected function submitRequestAndProcessResult($sAction, $aRequest, $aModels, $singleOrderRequestOrderId = false) {
        if (!empty($aRequest)) {
            try {
                $aApiRequest = array(
                    'ACTION' => $sAction,
                    'SUBSYSTEM' => $this->oModul->getMarketplaceName(),
                    'MARKETPLACEID' => $this->oModul->getMarketplaceId(),
                    'DATA' => $aRequest,
                );

                MLHelper::gi('stream')->deeper($sAction);
                if ($singleOrderRequestOrderId !== false) {
                    MLHelper::gi('stream')->stream($singleOrderRequestOrderId);
                } else {
                    foreach ($aRequest as $sOrderId => $aRequestData) {
                        MLHelper::gi('stream')->stream($sOrderId);
                    }
                }
                MLHelper::gi('stream')->higher('');

                $aApiRequest = $this->manipulateRequest($aApiRequest);
                $aResponse = MagnaConnector::gi()->submitRequest($aApiRequest);
                $iCurrentOffset = (int)MLModule::gi()->getConfig('orderstatussyncoffset') + $this->getOrderPerRequest();
                if (isset($aResponse['STATUS']) && ($aResponse['STATUS']) == 'SUCCESS') {
                    if (isset($aResponse['CONFIRMATIONS'])) {
                        foreach ($aResponse['CONFIRMATIONS'] as $aResponseData) {
                            // CONFIRMATIONS shape varies per marketplace; key MOrderId may be missing.
                            // Guard defensively to avoid "Undefined array key" warnings (PHP 7.4+/8).
                            if (!is_array($aResponseData)
                                || !array_key_exists($this->sOrderIdConfirmations, $aResponseData)) {
                                continue;
                            }
                            $sConfirmationOrderId = $aResponseData[$this->sOrderIdConfirmations];
                            if (!array_key_exists($sConfirmationOrderId, $aModels)) {
                                continue;
                            }
                            $this->saveOrderData($aModels[$sConfirmationOrderId], $aResponseData);
                            unset($aModels[$sConfirmationOrderId]);
                        }
                        $iCurrentOffset -= count($aResponse['CONFIRMATIONS']);
                    }
                    if (isset($aResponse['ERRORS'])) {
                        foreach ($aResponse['ERRORS'] as $aError) {
                            $sMessage = null;
                            $aData = null;
                            if (isset($aError['ERRORMESSAGE'])) {
                                $sMessage = $aError['ERRORMESSAGE'];
                                if (isset($aError['DETAILS'])) { // Rakuten
                                    $aData = $aError['DETAILS'];
                                } elseif (isset($aError['VALUE'])) { // eBay
                                    $aData = array('MOrderID' => $aError['VALUE']);
                                } else { // other
                                    $aData = array();
                                }
                            }
                            if ($sMessage !== null) {
                                MLErrorLog::gi()->addError(0, '', $sMessage, $aData);
                            }
                            $this->postProcessError($aError, $aModels);
                        }
                    }
                }
                MLModule::gi()->setConfig('orderstatussyncoffset', $iCurrentOffset);
                MLLog::gi()->add('SyncOrderStatus_'.MLModule::gi()->getMarketPlaceId().'_'.$sAction, array(
                    'Request'  => $aRequest,
                    'Response' => $aResponse,
                ));
            } catch (MagnaException $oEx) {
                $sLogKey = 'SyncOrderStatus_'.MLModule::gi()->getMarketPlaceId().'_Exception';
                MLHelper::gi('stream')->stream(
                    MLHelper::gi('Model_Service_SyncOrderStatusMessage')
                        ->apiFailed($sAction, $oEx->getMessage(), $sLogKey)
                );
                MLLog::gi()->add($sLogKey, array(
                    'RequestData' => $aRequest,
                    'Exception' => array(
                        'Message' => $oEx->getMessage(),
                        'Code' => $oEx->getCode(),
                        'Backtrace' => $oEx->getTrace(),
                    )
                ));
            }
        }
    }

    protected function manipulateRequest($aRequest) {
        return $aRequest;
    }

    protected function isCancelled($sShopStatus) {
        $oModule = MLModule::gi();
        $sCancelState = $oModule->getConfig('orderstatus.cancelled');
        if ($sCancelState === null) {
            $sCancelState = $oModule->getConfig('orderstatus.canceled');
        }
        return $sShopStatus == $sCancelState;
    }

    /**
     * @param $sShopStatus
     * @return bool
     */
    public function isShipped($sShopStatus) {
        $oModule = MLModule::gi();
        $sShippedState = $oModule->getConfig('orderstatus.shipped');

        return $sShopStatus == $sShippedState;
    }

    /**
     * Allows to extend the data for ConfirmShipment
     * @param array $aRequest
     * @param string $sShopOrderStatus
     * @param null|ML_Shop_Model_Order_Abstract $oOrder
     */
    protected function extendShippedRequest(&$aRequest, $sShopOrderStatus, $oOrder = null) {

    }

    protected function otherActions($oOrder) {

    }

    /**
     * Deliberately the place where "nothing to do" is reported: five marketplace modules
     * (Otto, Metro, GoogleShopping, PriceMinister, Hitmeister) copy execute() instead of
     * extending it, but all of them call this inherited method, so the line reaches every
     * marketplace rather than only the ones using the abstract implementation.
     *
     * @param array $iTotal
     * @param int $iOffset
     */
    protected function showStatistics($iTotal, $iOffset) {
        MLHelper::gi('stream')->deeper('Statistic');
        MLHelper::gi('stream')->outWithNewLine('Total number of orders to be synchronized: '.$iTotal);
        MLHelper::gi('stream')->outWithNewLine('Current offset: '.$iOffset);
        MLHelper::gi('stream')->outWithNewLine('Current limit: '.$this->getOrderPerRequest());
        MLHelper::gi('stream')->higher('');
        if ($iTotal == 0) {
            MLHelper::gi('stream')->stream(
                MLHelper::gi('Model_Service_SyncOrderStatusMessage')->nothingToDo()
            );
        }
    }

    /**
     * @param ML_Shop_Model_Order_Abstract $oOrder
     * @return string
     */
    protected function getShippingDate($oOrder) {
        return $oOrder->getShippingDateTime();
    }

    /**
     * Resolves which matching row applies to $oOrder and logs when none does.
     *
     * The human readable shipping method name is fetched only when at least one row compares it.
     * ML_ShopwareCloud_Model_Order::getShopOrderCarrierOrShippingMethod() performs two extra API
     * calls per order, so an all-exact configuration must not trigger it.
     *
     * @param array                        $aRows    getConfig('orderstatus.*.matching')
     * @param ML_Shop_Model_Order_Abstract  $oOrder
     * @param string                       $sShopKey row key holding the exact-mode id
     * @param string                       $sProblem message written to the log when nothing matched
     * @param string                       $sErrorLogKey i18n key of the error log text when nothing matched
     * @return int|string|null
     */
    protected function findMatchingConfigKey($aRows, $oOrder, $sShopKey = 'shopCarrier', $sProblem = '#carrier-code# is not matched correctly!', $sErrorLogKey = 'syncorderstatus_errorlog_carrier_not_matched') {
        $oMatcher = MLHelper::gi('Model_Service_CarrierMatching');

        $sShopId = $oOrder->getShopOrderCarrierOrShippingMethodId();

        // Routed through the deprecated shim first, so a customer-specific override of
        // findTheConfigKey() under Codepool/10_Customer/ still takes effect. Only when it finds
        // nothing do we fall through to the helper directly for the partial and fallback passes.
        $mKey = $this->findTheConfigKey($aRows, $sShopId, $sShopKey);
        if ($mKey !== null) {
            return $mKey;
        }

        $sShopName = $oMatcher->needsShopMethodName($aRows)
            ? $oOrder->getShopOrderCarrierOrShippingMethod()
            : null;

        // A misconfiguration (more than one fallback row), so warn about it once per marketplace
        // per request rather than recomputing it inside the "nothing matched" branch below: when
        // at least one fallback row exists, findMatchingRowKey() always returns that row's key
        // (never null), so a check nested inside "if ($mKey === null)" could never fire.
        $aFallbackKeys = $oMatcher->getAnyRowKeys($aRows);
        if (count($aFallbackKeys) > 1) {
            static $aWarnedMarketplaceIds = array();
            $sMarketplaceId = MLModule::gi()->getMarketPlaceId();
            if (!isset($aWarnedMarketplaceIds[$sMarketplaceId])) {
                $aWarnedMarketplaceIds[$sMarketplaceId] = true;
                $this->reportWrongConfiguration(
                    'More than one fallback row is configured, only the first one is used.',
                    array('FallbackRows' => $aFallbackKeys),
                    'syncorderstatus_errorlog_multiple_fallback'
                );
            }
        }

        $mKey = $oMatcher->findMatchingRowKey($aRows, $sShopId, $sShopName, $sShopKey);
        if ($mKey === null) {
            $this->reportWrongConfiguration($sProblem, array(
                'MOrderID'        => $oOrder->get('special'),
                'ShopCarrierId'   => $sShopId,
                'ShopCarrierName' => $sShopName,
                'ConfiguredRows'  => $oMatcher->describeRows($aRows, $sShopKey),
            ), $sErrorLogKey);
        }

        return $mKey;
    }

    /**
     * @deprecated Kept only so a customer-specific override under Codepool/10_Customer/ keeps
     *             running: findMatchingConfigKey() calls this first on every lookup, before it
     *             runs the partial (startswith/contains) and fallback (any) passes itself. An
     *             override placed here can therefore still change the exact-match outcome; it is
     *             not consulted for the partial or fallback passes, which always go through
     *             ML_Modul_Helper_Model_Service_CarrierMatching directly.
     *
     *             Deliberately calls findExactMatch(), not findMatchingRowKey(): the latter, when
     *             given a null name, skips the partial passes but still runs the fallback pass,
     *             which would let a fallback row win before findMatchingConfigKey() ever tries
     *             startswith/contains -- breaking the documented precedence
     *             (exact > startswith > contains > any).
     *
     * @param array  $aConfigMatching
     * @param string $sSearchedKey
     * @param string $sKey
     * @return int|string|null
     */
    protected function findTheConfigKey($aConfigMatching, $sSearchedKey, $sKey) {
        return MLHelper::gi('Model_Service_CarrierMatching')
            ->findExactMatch($aConfigMatching, $sSearchedKey, $sKey);
    }

    /**
     * @return array|mixed|string|null
     */
    public function getOrderstatusCarrier() {
        $sConfigCarrier = MLModule::gi()->getConfig('orderstatus.carrier.default');
        return $sConfigCarrier;
    }
}
