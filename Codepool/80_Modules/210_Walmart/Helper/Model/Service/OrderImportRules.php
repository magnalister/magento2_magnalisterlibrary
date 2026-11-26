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
 * The decisions of the Walmart order import: which order the shop creates,
 * what the magnalister order details show, which payment status and shipping
 * method an order gets. An order is imported once and never updated (Otto,
 * Temu).
 *
 * Pure - no ML calls (tested in 00_Dev/Test). ImportOrders and the OrderData
 * Normalize helper pass the settings and the shop values in.
 */
class ML_Walmart_Helper_Model_Service_OrderImportRules {

    /** MPSpecific key of the Walmart status; the order details (hook_orderdetails) translate key and value. */
    const STATUS_KEY = 'ML_WALMART_ORDER_STATUS';

    /** Walmart's rolled-up order status => i18n key of its label. */
    const STATUS_LABELS = array(
        'Created' => 'ML_WALMART_ORDER_STATUS_CREATED',
        'Acknowledged' => 'ML_WALMART_ORDER_STATUS_ACKNOWLEDGED',
        'Shipped' => 'ML_WALMART_ORDER_STATUS_SHIPPED',
        'Delivered' => 'ML_WALMART_ORDER_STATUS_DELIVERED',
        'Cancelled' => 'ML_WALMART_ORDER_STATUS_CANCELLED',
    );

    /**
     * The discount lines the API sends (Temu: TemuDiscount / SellerDiscount):
     * Totals type and default item number of a coupon Walmart pays and of a
     * discount the seller pays.
     */
    const WALMART_DISCOUNT_TYPE = 'WalmartDiscount';
    const WALMART_DISCOUNT_SKU = '__WALMART_COUPON__';
    const SELLER_DISCOUNT_TYPE = 'WalmartSellerDiscount';
    const SELLER_DISCOUNT_SKU = '__WALMART_DISCOUNT__';

    /** Totals type => the "Walmart Promotion" setting with its item number. */
    const DISCOUNT_SKU_CONFIG = array(
        self::WALMART_DISCOUNT_TYPE => 'orderimport.walmartpromotionsdiscount.walmart_sku',
        self::SELLER_DISCOUNT_TYPE => 'orderimport.walmartpromotionsdiscount.seller_sku',
    );

    /**
     * "Walmart Promotion" setting: the item number a discount line gets in
     * the shop order (Temu: orderimport.temupromotionsdiscount).
     *
     * @param mixed  $mConfig the line's setting from DISCOUNT_SKU_CONFIG
     * @param string $sSent   the SKU the API sent
     * @return string the configured item number, the sent one when none is set
     */
    public function discountSku($mConfig, $sSent) {
        $sConfig = is_scalar($mConfig) ? trim((string)$mConfig) : '';
        return ($sConfig === '') ? (string)$sSent : $sConfig;
    }

    /**
     * @param array $aOrder normalized V3 order
     * @return bool the order has at least one product - an order without one is never created
     */
    public function hasProducts(array $aOrder) {
        return isset($aOrder['Products']) && is_array($aOrder['Products']) && count($aOrder['Products']) > 0;
    }

    /**
     * Walmart collects and remits the US sales tax, the products
     * arrive net. MPSpecific.Tax ("<amount> USD", sent only when
     * Walmart collected tax) says so, like eBay's ML_EBAY_TAX_BY_EBAY.
     *
     * @param array  $aMpSpecific
     * @param string $sLabel ML_WALMART_TAX_BY_WALMART
     * @return array
     */
    public function withTaxText(array $aMpSpecific, $sLabel) {
        $sTax = (isset($aMpSpecific['Tax']) && is_scalar($aMpSpecific['Tax'])) ? trim((string)$aMpSpecific['Tax']) : '';
        if ($sTax !== '') {
            $aMpSpecific['Tax'] = $sTax.' ('.$sLabel.')';
        }
        return $aMpSpecific;
    }

    /**
     * Walmart has collected the payment of every order it
     * releases, so an order arrives paid unless the merchant chose otherwise.
     *
     * @param mixed  $mConfig     orderimport.paymentstatus: NULL = never saved
     * @param string $sPaidStatus the shop's "paid" payment status
     * @return string the payment status of a new shop order
     */
    public function paymentStatus($mConfig, $sPaidStatus) {
        $sConfig = is_scalar($mConfig) ? trim((string)$mConfig) : '';
        return ($sConfig === '') ? (string)$sPaidStatus : $sConfig;
    }

    /**
     * The shipping method select saves 'textfield' for its "own name" option
     * (Shopify) and the name in orderimport.shippingmethod.name, as the base
     * getPaymentCode() reads it for the payment method.
     *
     * @param mixed  $mConfig      orderimport.shippingmethod
     * @param mixed  $mOwnName     orderimport.shippingmethod.name
     * @param string $sMarketplace the marketplace name, when nothing is set
     * @return string the shipping method the shop order gets
     */
    public function shippingMethod($mConfig, $mOwnName, $sMarketplace) {
        $sConfig = is_scalar($mConfig) ? trim((string)$mConfig) : '';
        if ($sConfig === 'textfield') {
            $sConfig = is_scalar($mOwnName) ? trim((string)$mOwnName) : '';
        }
        return ($sConfig === '') ? (string)$sMarketplace : $sConfig;
    }

    /**
     * Walmart sends the state of an address as its code (Suburb "AR", API
     * V3OrderBuilder), a shop lists it under the ISO 3166-2 code "US-AR"
     * (Shopware 6 country_state.short_code). A state name is not a code.
     *
     * @param array $aAddress address set with CountryCode and Suburb
     * @return string e.g. "US-AR"; '' = no state code
     */
    public function stateShortCode(array $aAddress) {
        $sCountry = (isset($aAddress['CountryCode']) && is_scalar($aAddress['CountryCode'])) ? trim((string)$aAddress['CountryCode']) : '';
        $sState = (isset($aAddress['Suburb']) && is_scalar($aAddress['Suburb'])) ? trim((string)$aAddress['Suburb']) : '';
        if (!preg_match('/^[A-Za-z]{2}$/', $sCountry) || !preg_match('/^[A-Za-z0-9]{1,3}$/', $sState)) {
            return '';
        }
        return strtoupper($sCountry).'-'.strtoupper($sState);
    }

    /**
     * The order details show the Walmart status as a label: Status becomes
     * STATUS_KEY => the label's i18n key, in the same place. A status without a
     * label shows as Walmart sends it.
     *
     * @param array $aMpSpecific
     * @return array
     */
    public function withStatusLabel(array $aMpSpecific) {
        if (!array_key_exists('Status', $aMpSpecific)) {
            return $aMpSpecific;
        }
        $aLabels = self::STATUS_LABELS;
        $aOut = array();
        foreach ($aMpSpecific as $sKey => $mValue) {
            if ($sKey !== 'Status') {
                $aOut[$sKey] = $mValue;
                continue;
            }
            $sStatus = is_scalar($mValue) ? (string)$mValue : '';
            $aOut[self::STATUS_KEY] = isset($aLabels[$sStatus]) ? $aLabels[$sStatus] : $sStatus;
        }
        return $aOut;
    }
}
