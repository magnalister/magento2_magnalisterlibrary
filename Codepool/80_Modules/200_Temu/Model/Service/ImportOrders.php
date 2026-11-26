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
 * Temu Order Import Service
 *
 * FEAT-016: Order Import Configuration Integration
 * - P01: Read Import Pending Setting (controls parentOrderStatusList)
 * - P02: Read Email Blacklisting Setting (prefixes email with "blacklisted-")
 */
class ML_Temu_Model_Service_ImportOrders extends ML_Modul_Model_Service_ImportOrders_Abstract {

    /**
     * Prefix for blacklisted email addresses
     * @var string
     */
    protected $sBlackListedMailPrefix = 'blacklisted-';

    public function canDoOrder(ML_Shop_Model_Order_Abstract $oOrder, &$aOrder) {
        if ($oOrder->get('orders_id') === null) {//only new orders
            return 'Create order';
        } else {
            //throw new Exception('Order aleready exists');
            throw MLException::factory('Model_Service_ImportOrders_OrderExist')->setShopOrder($oOrder);
        }
    }

    /**
     * Manipulate API request to include status filter.
     *
     * Only imports CONFIRMED (2) and PROCESSING (3) orders.
     * PENDING (1) orders are excluded as customers may still change address/quantity.
     *
     * @param array $aRequest Original API request
     * @return array Modified API request with parentOrderStatusList
     */
    protected function manipulateRequest($aRequest) {
        $aRequest = parent::manipulateRequest($aRequest);
        $aRequest['parentOrderStatusList'] = array(2, 3);
        return $aRequest;
    }

    /**
     * FEAT-016-P02: Apply email blacklisting if configured
     *
     * When 'orderimport.blacklisting' is enabled, prefixes all email addresses
     * with "blacklisted-" to prevent marketing emails to marketplace customers.
     *
     * @param array $aOrder Order data from API
     * @return array Modified order data
     */
    protected function normalizeOrder($aOrder) {
        // FEAT-016-P02: Check for email blacklisting configuration
        $sBlacklistEmails = MLModule::gi()->getConfig('orderimport.blacklisting');

        if (isset($sBlacklistEmails) && $sBlacklistEmails === '1') {
            // Apply blacklist prefix to all email addresses in AddressSets
            if (array_key_exists('AddressSets', $aOrder)) {
                foreach ($aOrder['AddressSets'] as &$addressSet) {
                    if (!empty($addressSet['EMail'])) {
                        // Only prefix if not already blacklisted (avoid double-prefix)
                        if (strpos($addressSet['EMail'], $this->sBlackListedMailPrefix) !== 0) {
                            $addressSet['EMail'] = $this->sBlackListedMailPrefix . $addressSet['EMail'];
                        }
                    }
                }
            }
        }

        // FEAT-044: Override discount-line SKUs with configured item numbers.
        // Temu emits discount Totals with default SKUs (__TEMU_DISCOUNT__ / __SELLER_DISCOUNT__);
        // replace them with the merchant-configured values when set.
        if (array_key_exists('Totals', $aOrder)) {
            foreach ($aOrder['Totals'] as &$aTotal) {
                if (!array_key_exists('Type', $aTotal)) {
                    continue;
                }
                if ($aTotal['Type'] === 'TemuDiscount') {
                    $sTemuDiscountSKU = MLModule::gi()->getConfig('orderimport.temupromotionsdiscount.temu_sku');
                    if ($sTemuDiscountSKU !== null && $sTemuDiscountSKU !== '') {
                        $aTotal['SKU'] = $sTemuDiscountSKU;
                    }
                } elseif ($aTotal['Type'] === 'SellerDiscount') {
                    $sSellerDiscountSKU = MLModule::gi()->getConfig('orderimport.temupromotionsdiscount.seller_sku');
                    if ($sSellerDiscountSKU !== null && $sSellerDiscountSKU !== '') {
                        $aTotal['SKU'] = $sSellerDiscountSKU;
                    }
                }
            }
            unset($aTotal); // break the reference from the foreach
        }

        return parent::normalizeOrder($aOrder);
    }

    /**
     * E-Mail to Buyer (Overwrite function because of blacklisted email feature)
     *
     * When sending promotion emails, removes the "blacklisted-" prefix so the
     * email actually reaches the customer.
     *
     * @param array $aOrder
     * @param null $oOrder
     * @return bool|mixed
     */
    protected function sendPromotionMail($aOrder, $oOrder = null) {
        // Check for email blacklisting configuration
        $sBlacklistEmails = MLModule::gi()->getConfig('orderimport.blacklisting');

        if (isset($sBlacklistEmails) && $sBlacklistEmails === '1') {
            // Remove blacklist prefix for sending the actual email
            if (!empty($aOrder['AddressSets']['Main']['EMail'])
                && (substr($aOrder['AddressSets']['Main']['EMail'], 0, strlen($this->sBlackListedMailPrefix)) === $this->sBlackListedMailPrefix)
            ) {
                $aOrder['AddressSets']['Main']['EMail'] = substr(
                    $aOrder['AddressSets']['Main']['EMail'],
                    strlen($this->sBlackListedMailPrefix)
                );
            }
        }

        return parent::sendPromotionMail($aOrder, $oOrder);
    }
}
