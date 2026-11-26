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
 * The decisions of the Walmart order status sync: the reason every CancelShipment row carries, the carrier list of
 * GetCarrierList as select values, and the settings an automatic sync needs.
 *
 * Pure - no ML calls (tested in 00_Dev/Test). SyncOrderStatus, ConfigData and
 * the module pass the settings and the API data in.
 */
class ML_Walmart_Helper_Model_Service_OrderSyncRules {

    /** orderstatus.cancelreason never saved. */
    const DEFAULT_CANCEL_REASON = 'SELLER_CANCEL_OUT_OF_STOCK';

    /** The reasons Walmart takes from a seller => i18n key of the label. */
    const CANCEL_REASONS = array(
        'SELLER_CANCEL_OUT_OF_STOCK' => 'walmart_cancelreason_out_of_stock',
        'SELLER_CANCEL_PRICING_ERROR' => 'walmart_cancelreason_pricing_error',
        'SELLER_CANCEL_ADDRESS_NOT_SERVICEABLE' => 'walmart_cancelreason_address_not_serviceable',
        'SELLER_CANCEL_FRAUD_STOP_SHIPMENT' => 'walmart_cancelreason_fraud_stop_shipment',
    );

    /** orderstatus.carrier.default values the base SyncOrderStatus reads as a source (getCarrier()). */
    const CARRIER_MATCHING = 'matchShopShippingOptions';
    const CARRIER_FREETEXT = 'freetext';

    /**
     * @return array reason => i18n key of its label
     */
    public function cancelReasons() {
        return self::CANCEL_REASONS;
    }

    /**
     * @param mixed $mReason orderstatus.cancelreason: NULL = never saved
     * @return string never empty: a missing reason is the default; any other
     *                value is sent as it is, and the API rejects one Walmart
     *                does not take (no silent repair)
     */
    public function cancelReason($mReason) {
        $sReason = is_scalar($mReason) ? trim((string)$mReason) : '';
        return ($sReason === '') ? self::DEFAULT_CANCEL_REASON : $sReason;
    }

    /**
     * @param array  $aRequest      what the base SyncOrderStatus sends: ACTION, DATA rows keyed by MOrderID
     * @param string $sCancelAction CancelShipment
     * @param mixed  $mReason       orderstatus.cancelreason
     * @return array every row of the cancel request with CancellationReason; any other request unchanged
     */
    public function withCancellationReason(array $aRequest, $sCancelAction, $mReason) {
        if (!isset($aRequest['ACTION'], $aRequest['DATA']) || $aRequest['ACTION'] !== $sCancelAction || !is_array($aRequest['DATA'])) {
            return $aRequest;
        }
        $sReason = $this->cancelReason($mReason);
        foreach (array_keys($aRequest['DATA']) as $mKey) {
            $aRequest['DATA'][$mKey]['CancellationReason'] = $sReason;
        }
        return $aRequest;
    }

    /**
     * @param mixed $mCarriers DATA of GetCarrierList: the carrier names as Walmart spells them
     * @return array name => name - the setting stores the name, never a list index; nothing when the call failed
     */
    public function carrierValues($mCarriers) {
        $aValues = array();
        if (!is_array($mCarriers)) {
            return $aValues;
        }
        foreach ($mCarriers as $mCarrier) {
            if (is_string($mCarrier) && trim($mCarrier) !== '') {
                $aValues[trim($mCarrier)] = trim($mCarrier);
            }
        }
        return $aValues;
    }

    /**
     * An automatic sync needs the "shipped" status and a carrier
     * source; the text source also its text. The matching table is checked row
     * by row (isMatchingIncomplete()) - the config form cannot point at it as a
     * missing key.
     *
     * @param mixed $mSync          orderstatus.sync
     * @param mixed $mCarrierSource orderstatus.carrier.default
     * @return string[]
     */
    public function requiredConfigKeys($mSync, $mCarrierSource) {
        if ($mSync !== 'auto') {
            return array();
        }
        $aKeys = array('orderstatus.shipped', 'orderstatus.carrier.default');
        if ($mCarrierSource === self::CARRIER_FREETEXT) {
            $aKeys[] = 'orderstatus.carrier.freetext';
        }
        return $aKeys;
    }

    /**
     * Otto's check of carrier matching rows (Otto Model/Modul.php).
     *
     * @param mixed $mMatching orderstatus.carrier.matching: rows array('marketplaceCarrier' => …, 'shopCarrier' => …)
     * @return bool no complete row, or a row with only one side chosen; blank extra rows are fine
     */
    public function isMatchingIncomplete($mMatching) {
        $blComplete = false;
        foreach ((is_array($mMatching) ? $mMatching : array()) as $mRow) {
            $sCarrier = (is_array($mRow) && isset($mRow['marketplaceCarrier'])) ? trim((string)$mRow['marketplaceCarrier']) : '';
            $sShop = (is_array($mRow) && isset($mRow['shopCarrier'])) ? trim((string)$mRow['shopCarrier']) : '';
            if (($sCarrier === '') !== ($sShop === '')) {
                return true;
            }
            $blComplete = $blComplete || $sCarrier !== '';
        }
        return !$blComplete;
    }

    /**
     * On save the carrier select is built before the matching table is stored:
     * the table being saved is the one to check.
     *
     * @param mixed $mPosted orderstatus.carrier.matching of the request, NULL when not posted
     * @param mixed $mStored orderstatus.carrier.matching as stored
     * @return mixed
     */
    public function matchingToCheck($mPosted, $mStored) {
        return ($mPosted !== null) ? $mPosted : $mStored;
    }

    /**
     * WooCommerce lists no order custom fields, so the base carrier select never
     * offers the magnalister order field: it is added to
     * the additional options, before the text option, when the shop module adds
     * the field "carrierCode" to every imported order. The base SyncOrderStatus
     * reads it through getAdditionalOrderField('carrierCode').
     *
     * @param array  $aValues   select values: option groups label => options
     * @param string $sGroup    label of the additional options group
     * @param string $sLabel    label of the order field option
     * @param bool   $blOffered the shop module adds the field "carrierCode"
     * @return array
     */
    public function withOrderFieldOption(array $aValues, $sGroup, $sLabel, $blOffered) {
        if (!$blOffered || isset($aValues[$sGroup]['orderFreetextField'])) {
            return $aValues;
        }
        $aGroup = (isset($aValues[$sGroup]) && is_array($aValues[$sGroup])) ? $aValues[$sGroup] : array('optGroupClass' => 'matching');
        $aWithField = array();
        foreach ($aGroup as $mKey => $sOption) {
            if ($mKey === 'freetext' || $mKey === 'optGroupClass') {
                $aWithField['orderFreetextField'] = $sLabel;
            }
            $aWithField[$mKey] = $sOption;
        }
        $aValues[$sGroup] = $aWithField;
        return $aValues;
    }
}
