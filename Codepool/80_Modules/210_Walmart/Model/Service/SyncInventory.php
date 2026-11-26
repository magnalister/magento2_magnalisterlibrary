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
 * Combined stock + price half of the shared do=SyncInventory cron.
 *
 * Walmart follows the house contract again (Otto pattern): the
 * base class sends the changed rows as ACTION UpdateItems with the partial
 * {SKU, Price?, Quantity?} payload, the API only QUEUES them, and its
 * HandlePendingItems cron performs the pushes inside Walmart's hourly price
 * budget. Everything the API needs is therefore already in the base class -
 * only the three Walmart nuances below remain.
 */
class ML_Walmart_Model_Service_SyncInventory extends ML_Modul_Model_Service_SyncInventory_Abstract {

    /** Walmart prices are decimal USD (no cents integer, no 4-decimal API store). */
    protected $iPriceNumberOfDecimalPlace = 2;

    /**
     * No second publish phase: HandlePendingItems performs the update on the
     * API side, and Walmart's UploadItems ACTION is a no-op (as on Otto).
     * The base request timeouts also stay: UpdateItems only writes queue rows.
     */
    protected function uploadItems() {
    }

    /**
     * Mirror rows can carry Price = NULL (foreign or not-yet-priced listings);
     * isset() would silently skip the price half for exactly those rows.
     * Same null-price nuance as Temu — check key existence instead.
     * Net price - the same value the AddItems builder sends.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param array $aResponse api-response row of the current product
     * @return array
     */
    protected function getPrice(ML_Shop_Model_Product_Abstract $oProduct, $aResponse) {
        $aPrice = array();
        if (array_key_exists('Price', $aResponse)) {
            $aPrice['Price'] = MLHelper::gi('Model_Service_PriceAndStock')->price($oProduct);
        }
        return $aPrice;
    }

    /**
     * The same stock the AddItems builder sends.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param array $aResponse api-response row of the current product
     * @return array
     */
    protected function getStock(ML_Shop_Model_Product_Abstract $oProduct, $aResponse) {
        return array('Quantity' => MLHelper::gi('Model_Service_PriceAndStock')->stock($oProduct));
    }

    /**
     * Counterpart of the null-safe getPrice(): a NULL mirror price must still
     * count as "changed" when the shop now has a real price.
     *
     * @param mixed $fPriceValue
     * @param array $aItem
     * @param int|string $sPriceType
     * @param bool $blPriceChanged
     * @return bool
     */
    public function compareProductPrice($fPriceValue, $aItem, $sPriceType, $blPriceChanged) {
        if (array_key_exists($sPriceType, $aItem) && ($aItem[$sPriceType] != $fPriceValue)) {
            $blPriceChanged = true;
        }
        return $blPriceChanged;
    }
}
