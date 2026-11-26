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
 * (c) 2010 - 2024 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Shop_Model_Order_Abstract');

class ML_Magento2_Model_Order extends ML_Shop_Model_Order_Abstract {

    /**
     * Shop wide, does not change per order -- see isKnownShopShippingModuleValue()
     * @var array|null
     */
    private static $aShopShippingModuleValues = null;

    /**
     *
     * @return Magento\Sales\Model\Order
     * @throws Exception
     */
    public function getShopOrderObject(){
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $oOrder = $objectManager->create('Magento\Sales\Model\Order')->load($this->get('current_orders_id'));
        if (is_object($oOrder)) {
            return $oOrder;
        }
        throw new Exception('This order cannot be found in shop: '.$this->get('current_orders_id'), 1622809739);

    }

    public function existsInShop() {
        try {
            $this->getShopOrderObject();
        } catch (\Exception $ex) {
            if ($ex->getCode() === 1622809739) {
                return false;
            } else {
                throw $ex;
            }
        }
        return true;
    }

    /**
     * return uuid of current order state
     * @return string|null
     */
    public function getShopOrderStatus(): ?string {
        try {
            return $this->getShopOrderObject()->getStatus();
        } catch (Exception $oExc) {
            return null;
        }
    }

    /**
     *
     * @return string|null
     */
    public function getShopOrderStatusName() {
        try {
            return $this->getShopOrderObject()->getStatusLabel();
        } catch (Exception $oExc) {
            return null;
        }
    }

    public function getEditLink() {
        return MLMagento2Alias::ObjectManagerProvider('Magento\Backend\Helper\Data')
            ->getUrl('sales/order/view', ['order_id' => $this->get('current_orders_id')]);
    }

    public function getShippingCarrier() {
        $sDefaultCarrier = $this->getDefaultCarrier();
        if ($sDefaultCarrier == '-1') {
            return $this->getShopOrderCarrierOrShippingMethod();
        } elseif ($sDefaultCarrier == '') {
            return null;
        } else {
            return $sDefaultCarrier;
        }
    }

    public function getShopOrderCarrierOrShippingMethod() {
        try {
            $oOrder = $this->getShopOrderObject();
            //make sure we do not need code
            $sCarrier = $oOrder->getShippingDescription();
            return empty($sCarrier) ? null : $sCarrier;
        } catch (Exception $oEx) {
            return null;
        }

    }

    /**
     * Returns the carrier id of this order in the same id-space as
     * ML_Magento2_Model_ConfigForm_Shop::getShopShippingModuleValues() (keyed by Magento carrier code,
     * see Magento\Shipping\Model\Config\Source\Allmethods::toOptionArray()).
     *
     * Resolution order (OTRS #613788):
     *   1. carrier_code of the last tracking number of the newest shipment that has one (shipment
     *      specific!) -- the only place where the actual carrier of THIS shipment is known, e.g. ShipperHQ
     *      writes 'shqtracker1' with title 'DPD'. The checkout shipping method may be a generic rate
     *      ('tablerate_tablerate') that says nothing about who actually carried the parcel.
     *   2. carrier part of the order's checkout shipping method (e.g. 'tablerate' out of
     *      'tablerate_tablerate') -- fallback for orders flagged as shipped without any track,
     *      and for tracks whose carrier the merchant never mapped (see
     *      isKnownShopShippingModuleValue()).
     */
    public function getShopOrderCarrierOrShippingMethodId() {
        try {
            // 1) shipment specific carrier code
            $sTrackCarrierCode = null;
            $oTrack = $this->getLastShipmentTrack();
            if ($oTrack !== null) {
                $sCarrierCode = $oTrack->getData('carrier_code');
                // 'custom' is Magento's placeholder for a free text track, it identifies no carrier
                if (!empty($sCarrierCode) && $sCarrierCode !== 'custom') {
                    $sTrackCarrierCode = $sCarrierCode;
                }
            }
            if ($sTrackCarrierCode !== null && $this->isKnownShopShippingModuleValue($sTrackCarrierCode)) {
                return $sTrackCarrierCode;
            }

            // 2) fallback: carrier of the checkout shipping method
            $oOrder = $this->getShopOrderObject();
            $sShippingMethod = $oOrder->getShippingMethod();
            if (empty($sShippingMethod)) {
                return $sTrackCarrierCode;
            }
            $aParts = explode('_', $sShippingMethod, 2);
            if ($sTrackCarrierCode !== null && !$this->isKnownShopShippingModuleValue($aParts[0])) {
                // neither of both can be matched -- then the shipment specific one is the more truthful
                return $sTrackCarrierCode;
            }
            return $aParts[0];
        } catch (Exception $oEx) {
            return null;
        }
    }

    /**
     * The carrier/shipmethod matching (SyncOrderStatus/Abstract.php::getCarrier()) can only find a
     * mapping for values that exist in getShopShippingModuleValues() -- that is the very list the
     * merchant picked the mapping from -- and it has no fallback of its own: an unmatched value is
     * logged as '#carrier-code# is not matched correctly!' and no carrier is submitted at all.
     *
     * A track may well carry a carrier the merchant never mapped, because Magento fills the track
     * carrier dropdown from isTrackingAvailable() while the config list comes from
     * getAllowedMethods(). Such a value must not shadow the checkout shipping method (OTRS #612619,
     * the METRO use case of a1272df8b), so it is checked before it is preferred.
     *
     * @param string $sValue
     * @return bool
     */
    private function isKnownShopShippingModuleValue($sValue) {
        if (self::$aShopShippingModuleValues === null) {
            try {
                self::$aShopShippingModuleValues = MLFormHelper::getShopInstance()->getShopShippingModuleValues();
            } catch (Exception $oEx) {
                self::$aShopShippingModuleValues = array();
            }
        }
        if (empty(self::$aShopShippingModuleValues)) {// cannot tell, do not discard anything
            return true;
        }
        return array_key_exists($sValue, self::$aShopShippingModuleValues);
    }

    /**
     * Returns the last tracking number of the NEWEST shipment that has one, or null. Partial
     * shipments are common, and the newest one may well be the untracked one -- taking only the
     * last shipment into account would then discard the tracking information of an older one.
     * Note: Magento collections return an EMPTY MODEL (not null) from getLastItem(),
     * therefore getId() has to be checked as well.
     *
     * @return Magento\Sales\Model\Order\Shipment\Track|null
     */
    private function getLastShipmentTrack() {
        try {
            $aShipments = $this->getShopOrderObject()->getShipmentsCollection()->getItems();
            foreach (array_reverse($aShipments) as $oShip) {
                if ($oShip === null || !$oShip->getId()) {
                    continue;
                }
                $oTrack = $oShip->getTracksCollection()->getLastItem();
                if ($oTrack !== null && $oTrack->getId()) {
                    return $oTrack;
                }
            }
        } catch (Exception $oEx) {
            return null;
        }
        return null;
    }

    public function getShippingDateTime() {
        $sShipDate = $this->getShopOrderObject()->getShipmentsCollection()->getLastItem()->getUpdatedAt();
        if (empty($sShipDate)) {//no shipping found, walk status history
            foreach ($this->getShopOrderObject()->getStatusHistoryCollection()->getItemsByColumnValue('status', $this->getShopOrderStatus()) as $oHistory) {
                $sShipDate = empty($sShipDate) ? $oHistory->getCreatedAt() : $sShipDate;
                if ($oHistory->getEntityName() == 'shipment') {//is shipment, force!
                    $sShipDate = $oHistory->getCreatedAt();
                    break;
                }
            }
        }

        return empty($sShipDate) ? date('Y-m-d H:i:s') : $sShipDate;
    }

    public function getShopOrderId() {
        try {
            return $this->getShopOrderObject()->getIncrementId();
        } catch (Exception $oEx) {//if order deosn't exist in magento 2
            return $this->get('orders_id');
        }
    }
    public function getShopAlternativeOrderId() {
        try {
            return $this->getShopOrderObject()->getId();
        } catch (Exception $oEx) {//if order deosn't exist in magento 2
            return $this->get('current_orders_id');
        }
    }
    public function setSpecificAcknowledgeField(&$aOrderParameters, $aOrder) {

    }

    public function getShippingDate() {
        return substr($this->getShippingDateTime(), 0, 10);
    }

    public function getShippingTrackingCode() {
        // same track the carrier is resolved from, so both belong to the same shipment
        $oTrack = $this->getLastShipmentTrack();
        return $oTrack !== null && $oTrack->getNumber() !== null ? $oTrack->getNumber() : '';
    }

    public function getShopOrderLastChangedDate() {
        try {
            if($this->getShopOrderObject()->getUpdatedAt() !== null) {
                return $this->getShopOrderObject()->getUpdatedAt();
            }
        } catch (Exception $oEx) {

        }
        return null;
    }

    public static function getOutOfSyncOrdersArray($iOffset = 0, $blCount = false) {

        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $oCollection = $objectManager->create('Magento\Sales\Model\Order')->getCollection();
        $oSelect = $oCollection->getSelect();
        $oSelect
            ->joinRight(array('magnalister_orders' => 'magnalister_orders'), 'main_table.entity_id = magnalister_orders.current_orders_id')
            ->where("main_table.status != magnalister_orders.status and magnalister_orders.mpID = '" . MLModule::gi()->getMarketPlaceId() . "'");


        if($blCount){
            return $oCollection->count();
        }  else {
            $oSelect->limit(100 ,$iOffset);
            $aOut = array();
            foreach ($oCollection as $oShopOrder) {
                $aOut[] = $oShopOrder->getId();
            }
            return $aOut;
        }
    }

    /**
     *
     * @param array $aData
     * @return array
     */
    public function shopOrderByMagnaOrderData($aData) {
        $oSHopOrderHelper = MLMagento2Alias::getShopOrderHelper();
        try {
            $mReturn = $oSHopOrderHelper
                ->setOrder($this)
                ->setNewOrderData($aData)
                ->shopOrder();
            return $mReturn;
        } catch (Throwable $oEx) {
            MLMessage::gi()->addDebug($oEx);
            throw $oEx;
        }
    }


    public function getShopOrderTotalAmount() {
        return $this->getShopOrderObject()->getGrandTotal();
    }

    public function getShopOrderTotalTax() {
        return $this->getShopOrderObject()->getTaxAmount();
    }

    public function getShopOrderInvoice($sType) {
        $sPdf = '';

        if ($this->isInvoiceDocumentType($sType)) {
            foreach ($this->getShopOrderObject()->getInvoiceCollection() as $oInvoice) {
                $pdf = MLMagento2Alias::CreateObjectManagerProvider('\Magento\Sales\Model\Order\Pdf\Invoice')->getPdf(array($oInvoice));
                if(!empty($pdf)) {
                    $pdfFile = $pdf->render();
                    $sPdf = base64_encode($pdfFile);
                    break;
                }
            }
        } elseif ($this->isCreditNoteDocumentType($sType)) {
            foreach ($this->getShopOrderObject()->getCreditmemosCollection() as $oCreditMemo) {
                $pdf = MLMagento2Alias::CreateObjectManagerProvider('\Magento\Sales\Model\Order\Pdf\Creditmemo')->getPdf(array($oCreditMemo));
                if(!empty($pdf)) {
                    $pdfFile = $pdf->render();
                    $sPdf = base64_encode($pdfFile);
                    break;
                }
            }
        }
        return $sPdf;
    }

    public function getShopOrderInvoiceNumber($sType) {
        if ($this->isInvoiceDocumentType($sType)) {
            foreach ($this->getShopOrderObject()->getInvoiceCollection() as $oInvoice) {
                return $oInvoice->getIncrementId();
            }
        } elseif ($this->isCreditNoteDocumentType($sType)) {
            foreach ($this->getShopOrderObject()->getCreditmemosCollection() as $oCreditMemo) {
                return $oCreditMemo->getIncrementId();
            }
        }
        return '';
    }

    public function getShopOrderProducts() {
        return array();
    }

    public function getOrderIdForAcknowledge() {
        return $this->getShopOrderObject()->getIncrementId();
    }
}
