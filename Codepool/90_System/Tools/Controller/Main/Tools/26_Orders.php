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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

class ML_Tools_Controller_Main_Tools_Orders extends ML_Core_Controller_Abstract {
    const LOG_ENTRY_LIMIT = 20;

    protected $aParameters = array('controller');
    protected $aData = null;
    protected $aLogSearchResults = null;

    public function getRequestedShopOrderId() {
        return $this->getRequest('shoporderid');
    }

    public function getLogSearchResults() {
        return $this->aLogSearchResults;
    }

    protected function getRequestedOrderSpecial() {
        return $this->getRequest('orderspecial');
    }

    protected function isExpert() {
        return $this->getRequest('mode') === 'expert';
    }

    protected function getOrderData() {
        $oOrder = MLOrder::factory()->getByMagnaOrderId($this->getRequestedOrderSpecial());
        if (!$oOrder->exists()) {
            $oOrder = MLOrder::factory()->set('current_orders_id', $this->getRequestedOrderSpecial());
        }
        if ($this->getRequestedOrderSpecial() != '' && $oOrder->exists()) {
            if ($this->getRequest('action') === 'unacknowledge') {
                $this->unacknowledge($oOrder);
            } else if ($this->getRequest('action') === 'recreateProducts') {
                $this->recreateOrderProducts($oOrder);
            } else if ($this->getRequest('action') === 'resetOrderStatus') {
                $this->resetOrderStatus($oOrder);
            } else {
                $this->searchOrder($oOrder);
            }
            $this->searchOrderLogs($this->getRequestedOrderSpecial(), $oOrder);

        } else if ($this->getRequestedShopOrderId() !== '') {
            if ($this->getRequest('action') === 'unacknowledge') {
                try {
                    $className = get_class($oOrder);
                    $this->aData = array('unAcknowledgeImportedOrder' => $className::unAcknowledgeImportedOrder(null, null, null, $this->getRequestedShopOrderId(), false));
                } catch (Exception $oEx) {
                    $this->aData = array('Exception' => $oEx->getMessage());
                }
            }
        }
        if ($this->getRequestedOrderSpecial() != '' && !$oOrder->exists()) {
            $this->searchOrderLogs($this->getRequestedOrderSpecial());
        }
        return $this->aData;
    }

    protected function recreateOrderProducts(ML_Shop_Model_Order_Abstract $oOrder) {
        ML::gi()->init(array('mp' => $oOrder->get('mpid')));
        $oOrderHelper = MLHelper::gi('model_shoporder');
        /* @var $oOrderHelper ML_Shopware_Helper_Model_ShopOrder */
        $sMpId = MLModule::gi()->getMarketPlaceId();
        MLSetting::gi()->set('sCurrentOrderImportLogFileName', 'OrderImport_' . $sMpId, true);
        MLSetting::gi()->sCurrentOrderImportMarketplaceOrderId = $oOrder->get('special');
        $oOrderHelper
            ->setOrder($oOrder)
            ->recreateProducts();
        ML::gi()->init(array());
    }

    protected function unacknowledge(ML_Shop_Model_Order_Abstract $oOrder) {
        try {
            $this->aData = array('unAcknowledgeImportedOrder' => $oOrder->unAcknowledgeImportedOrder($oOrder->get('platform'), $oOrder->get('mpid'), $oOrder->get('special'), $oOrder->get('orders_id'), $this->getRequest('apirequest') == 'yes'));
        } catch (Exception $oEx) {
            $this->aData = array('Exception' => $oEx->getMessage());
        }
    }

    protected function resetOrderStatus(ML_Shop_Model_Order_Abstract $oOrder) {
        ML::gi()->init(array('mp' => $oOrder->get('mpid')));
        $oOrderHelper = MLHelper::gi('model_shoporder');
        /* @var $oOrderHelper ML_Shopware_Helper_Model_ShopOrder */
        $sMpId = MLModule::gi()->getMarketPlaceId();
        $oOrder->set('status', MLModule::gi()->getConfig('orderstatus.open'))->save();
        ML::gi()->init(array());
    }

    /**
     * Shows the return tracking number that this marketplace's configuration actually resolves to.
     *
     * Support's first question on a return-tracking ticket is "is the value missing, or is the wrong
     * source configured?". The raw rows above answer only the first half: they read Pickware
     * directly and stay silent about what the merchant selected. This row answers the second half by
     * resolving the configured source the same way the shipping confirmation does.
     *
     * The routing mirrors ML_Otto_Model_Service_SyncOrderStatus::getReturnTrackingKey(), which is
     * private and therefore cannot be reused from here. If that routing ever gains a case, this
     * needs the same case - otherwise the tool reports a value the confirmation would not send.
     *
     * Marketplaces without an "orderstatus.returntrackingkey" setting return null from getConfig()
     * and are skipped, so this stays a no-op everywhere else.
     *
     * @param array $aShop
     * @param ML_Shop_Model_Order_Abstract $oOrder
     */
    protected function addConfiguredReturnTrackingKey(&$aShop, ML_Shop_Model_Order_Abstract $oOrder) {
        try {
            $sSource = MLModule::gi()->getConfig('orderstatus.returntrackingkey');
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
            return;
        }
        if (empty($sSource) || !is_string($sSource)) {
            return;
        }

        $mValue = null;
        if ($sSource === 'orderFreeTextField') {
            $mValue = $oOrder->getAdditionalOrderField('returnTrackingNumber');
        } else if (strpos($sSource, 'a_') === 0 && method_exists($oOrder, 'getAttributeValue')) {
            $mValue = $oOrder->getAttributeValue($sSource);
        }

        $aShop['Retouren-Sendungsnummer [konfigurierte Quelle: '.$sSource.']'] = $mValue;
    }

    protected function searchOrder(ML_Shop_Model_Order_Abstract $oOrder) {
        ML::gi()->init(array('mp' => $oOrder->get('mpid')));
        try {
            $aShop = array(
                '$oOrder->getShopOrderStatus()'                              => $oOrder->getShopOrderStatus(),
                '$oOrder->getShopOrderLastChangedDate()'                     => $oOrder->getShopOrderLastChangedDate(),
                '$oOrder->getShippingDateTime()'                             => $oOrder->getShippingDateTime(),
                '$oOrder->getShippingCarrier()'                              => $oOrder->getShippingCarrier(),
                '$oOrder->getShopOrderCarrierOrShippingMethod()'             => $oOrder->getShopOrderCarrierOrShippingMethod(),
                '$oOrder->getShopOrderCarrierOrShippingMethodId()'           => $oOrder->getShopOrderCarrierOrShippingMethodId(),
                '$oOrder->getShippingTrackingCode()'                         => $oOrder->getShippingTrackingCode(),
                '$oOrder->getShopOrderTotalAmount()'                         => $oOrder->getShopOrderTotalAmount(),
                '$oOrder->getShopOrderTotalTax()'                            => $oOrder->getShopOrderTotalTax(),
                '$oOrder->getShopAlternativeOrderId()'                       => $oOrder->getShopAlternativeOrderId(),
                '$oOrder->getAdditionalOrderField(\'returnTrackingNumber\')' => $oOrder->getAdditionalOrderField('returnTrackingNumber')
            );
            // Pickware DHL keeps its shipping/return tracking numbers in its own tables (Shopware 6).
            // Show the raw values explicitly so they are visible in this tool regardless of marketplace.
            if (method_exists($oOrder, 'getPickwareShippingTrackingCode')) {
                $aShop['$oOrder->getPickwareShippingTrackingCode(\'outgoing\') [Pickware DHL Versand]'] = $oOrder->getPickwareShippingTrackingCode('outgoing');
                $aShop['$oOrder->getPickwareShippingTrackingCode(\'incoming\') [Pickware DHL Retoure]'] = $oOrder->getPickwareShippingTrackingCode('incoming');
            }
            $this->addConfiguredReturnTrackingKey($aShop, $oOrder);
            if (method_exists($oOrder, 'getShopPaymentStatus')) {
                $aShop['$oOrder->getShopPaymentStatus()'] = $oOrder->getShopPaymentStatus();
            }
            if (MLShop::gi()->getShopSystemName() == 'shopify') {
                foreach (MLFormHelper::getShopInstance()->getOrderMetaFields() as $metafieldId => $attribute) {
                    $aShop[$attribute] = $oOrder->getAttributeValue($metafieldId);
                }
            }
            if (MLSetting::gi()->blDebug) {
                $aShop += array(
                    '$oOrder->getShopOrderInvoiceNumber("SHIPMENT")' => htmlentities($oOrder->getShopOrderInvoiceNumber('SHIPMENT')),
                    '$oOrder->getShopOrderInvoiceNumber("REFUND")'   => htmlentities($oOrder->getShopOrderInvoiceNumber('REFUND'))
                );

                try {
                    $aShop += array(
                        get_class(MLService::getUploadInvoices()) . '::getInvoiceNumber("SHIPMENT")' => MLService::getUploadInvoicesInstance()->getInvoiceNumber($oOrder, 'SHIPMENT'),
                        get_class(MLService::getUploadInvoices()) . '::getInvoiceNumber("REFUND")'   => MLService::getUploadInvoicesInstance()->getInvoiceNumber($oOrder, 'REFUND')
                    );
                } catch (\Exception $ex) {
                    MLMessage::gi()->addDebug($ex);
                }

                if (MLModule::gi()->getConfig('amazonvcsinvoice.invoicenumberoption') === 'matching') {
                    $aShop += array(
                        '$oOrder->getAttributeValue(' . MLModule::gi()->getConfig('amazonvcsinvoice.invoicenumber.matching') . ')' => $oOrder->getAttributeValue(MLModule::gi()->getConfig('amazonvcsinvoice.invoicenumber.matching'))
                    );
                }
                if (MLModule::gi()->getConfig('amazonvcsinvoice.reversalinvoicenumberoption') === 'matching') {

                    $aShop += array(
                        '$oOrder->getAttributeValue(' . MLModule::gi()->getConfig('amazonvcsinvoice.reversalinvoicenumber.matching') . ')' => $oOrder->getAttributeValue(MLModule::gi()->getConfig('amazonvcsinvoice.invoicenumber.matching'))
                    );
                }
            }
            if (MLSetting::gi()->blDev) {
                $aShop += array(
                    '$oOrder->getShopOrderInvoice("SHIPMENT")' => $oOrder->getShopOrderInvoice('SHIPMENT'),
                    '$oOrder->getShopOrderInvoice("REFUND")'   => $oOrder->getShopOrderInvoice('REFUND'),
                );
            }
        } catch (\Exception $ex) {
            $aShop = array();
        }
        if ($this->aData === null) {

            $this->aData = array(
                '$oOrder->data()' => $oOrder->data(),
                'Shop'            => $aShop,
            );
            if (method_exists(MLFormHelper::getShopInstance(), 'getOrderFreeTextFieldsAttributes') && method_exists($oOrder, 'getAttributeValue')) {
                $this->aData['Attributes'] = array();
                foreach (MLFormHelper::getShopInstance()->getOrderFreeTextFieldsAttributes() as $sKey => $sLabel) {
                    $this->aData['Attributes'][$sLabel] = $oOrder->getAttributeValue($sKey);
                }
            }
            // Everything above lists metafields that HAVE a definition. Unstructured ones
            // are invisible there and in the Shopify admin alike, which makes "the shop
            // does not send this" indistinguishable from "we cannot see it". Read the
            // order itself so support sees what is really on it.
            if (method_exists($oOrder, 'getAllOrderMetafields')) {
                try {
                    $aAll = $oOrder->getAllOrderMetafields();
                    $this->aData['AllMetafields'] = array();
                    foreach ($aAll['metafields'] as $aMetafield) {
                        $sLabel = $aMetafield['namespace'].'.'.$aMetafield['key'];
                        if ($aMetafield['definition'] === null) {
                            $sLabel .= '  [no definition]';
                        }
                        $sLabel .= ' ('.$aMetafield['type'].')';
                        $this->aData['AllMetafields'][$sLabel] = $aMetafield['value'];
                    }
                    if (empty($this->aData['AllMetafields'])) {
                        $this->aData['AllMetafields'] = array('' => 'This order has no metafields at all.');
                    } elseif ($aAll['truncated']) {
                        $this->aData['AllMetafields']['...'] = 'Shopify reports more than the first 100 metafields; the rest is not shown.';
                    }
                } catch (\Exception $ex) {
                    $this->aData['AllMetafields'] = array('Error' => $ex->getMessage());
                    MLMessage::gi()->addDebug($ex);
                }
            }
        }
        ML::gi()->init(array());
    }

    protected function searchOrderLogs($sOrderSpecial, $oOrder = null) {
        if ($this->getRequest('searchlogs') === 'off' || empty($sOrderSpecial)) {
            return;
        }
        $aResults = array();

        // Determine which log files to search
        $aLogFiles = array();
        if ($oOrder !== null && $oOrder->exists()) {
            $sMpId = $oOrder->get('mpid');
            $sActiveLog = MLFilesystem::getLogPath('OrderImport_' . $sMpId . '.log');
            if (file_exists($sActiveLog)) {
                $aLogFiles[] = $sActiveLog;
            }
            foreach (MLFilesystem::gi()->glob(MLFilesystem::getLogPath('SyncOrderStatus_' . $sMpId . '_*.log')) as $sFile) {
                $aLogFiles[] = $sFile;
            }
        } else {
            foreach (MLFilesystem::gi()->glob(MLFilesystem::getLogPath('OrderImport_*.log')) as $sFile) {
                $aLogFiles[] = $sFile;
            }
            foreach (MLFilesystem::gi()->glob(MLFilesystem::getLogPath('SyncOrderStatus_*.log')) as $sFile) {
                $aLogFiles[] = $sFile;
            }
        }

        $bShowAll = $this->getRequest('showalllogs') === 'on';

        // Search active log files
        foreach ($aLogFiles as $sFile) {
            $aMatches = $this->searchLogFile($sFile, $sOrderSpecial);
            if (!empty($aMatches)) {
                $iTotal = count($aMatches);
                $bTruncated = !$bShowAll && $iTotal > self::LOG_ENTRY_LIMIT;
                if ($bTruncated) {
                    $aMatches = array_slice($aMatches, -self::LOG_ENTRY_LIMIT, null, true);
                }
                $aResults[basename($sFile)] = array(
                    'total' => $iTotal,
                    'entries' => $aMatches,
                    'truncated' => $bTruncated,
                );
            }
        }

        $this->aLogSearchResults = $aResults;
    }

    protected function searchLogFile($sFilePath, $sSearchTerm) {
        $aMatches = array();
        if (!file_exists($sFilePath)) {
            return $aMatches;
        }
        $rFile = fopen($sFilePath, 'r');
        if ($rFile === false) {
            return $aMatches;
        }
        while (($sLine = fgets($rFile)) !== false) {
            if (strpos($sLine, $sSearchTerm) !== false) {
                $aMatches[] = $this->parseLogLine($sLine);
            }
        }
        fclose($rFile);
        return $aMatches;
    }

    protected function parseLogLine($sLine) {
        $sLine = trim($sLine);
        $iJsonStart = strpos($sLine, '{');
        if ($iJsonStart === false) {
            return array(
                'date' => '',
                'build' => '',
                'data' => $sLine,
            );
        }
        $sInfo = substr($sLine, 0, $iJsonStart - 1);
        $sJson = substr($sLine, $iJsonStart);
        $sDate = trim(substr($sInfo, 0, strpos($sLine, '(') - 1));
        return array(
            'date' => $sDate,
            // Absolute time for the browser; the log stores the server's wall clock (often UTC).
            'isodate' => MLHelper::gi('LogTimestamp')->toIso($sDate),
            'build' => trim(preg_replace('/.*\\(Build\\:(.*)\\).*/Uis', '$1', $sInfo)),
            'data' => $sJson,
        );
    }
}
