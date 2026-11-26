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

MLFilesystem::gi()->loadClass('Modul_Helper_Model_Service_OrderData_Normalize');

/**
 * A Walmart order as the shop gets it: Walmart has
 * collected the payment, and the sales tax Walmart collected is shown as
 * handled by Walmart. The decisions live in OrderImportRules.
 */
class ML_Walmart_Helper_Model_Service_OrderData_Normalize extends ML_Modul_Helper_Model_Service_OrderData_Normalize {

    /**
     * @return $this
     */
    protected function normalizeOrder() {
        parent::normalizeOrder();
        $this->aOrder['Order']['Payed'] = true;
        return $this;
    }

    /**
     * @return $this
     */
    protected function normalizeMpSpecific() {
        parent::normalizeMpSpecific();
        $oRules = $this->rules();
        $this->aOrder['MPSpecific'] = $oRules->withStatusLabel(
            $oRules->withTaxText($this->aOrder['MPSpecific'], MLI18n::gi()->get('ML_WALMART_TAX_BY_WALMART'))
        );
        return $this;
    }

    /**
     * Coupon Walmart pays: gets the item number of the "Walmart Promotion"
     * setting (called by the base normalizeTotals() per Totals type).
     *
     * @param array $aTotal
     */
    protected function normalizeTotalTypeWalmartDiscount(&$aTotal) {
        $this->withDiscountSku($aTotal, ML_Walmart_Helper_Model_Service_OrderImportRules::WALMART_DISCOUNT_SKU);
    }

    /**
     * Discount the seller pays: as normalizeTotalTypeWalmartDiscount().
     *
     * @param array $aTotal
     */
    protected function normalizeTotalTypeWalmartSellerDiscount(&$aTotal) {
        $this->withDiscountSku($aTotal, ML_Walmart_Helper_Model_Service_OrderImportRules::SELLER_DISCOUNT_SKU);
    }

    /**
     * @param array  $aTotal   a discount line, Type is a key of DISCOUNT_SKU_CONFIG
     * @param string $sDefault the API's item number when the line has none
     */
    private function withDiscountSku(array &$aTotal, $sDefault) {
        $aConfig = ML_Walmart_Helper_Model_Service_OrderImportRules::DISCOUNT_SKU_CONFIG;
        $aTotal['SKU'] = $this->rules()->discountSku(
            MLModule::gi()->getConfig($aConfig[$aTotal['Type']]),
            isset($aTotal['SKU']) ? $aTotal['SKU'] : $sDefault
        );
    }

    /**
     * The base returns the saved value as is, so the "own name" option of the
     * shipping method select (Shopify) became a shipping method 'textfield'.
     *
     * @param array $aTotal
     * @return string
     */
    protected function getShippingCode($aTotal) {
        return $this->rules()->shippingMethod(
            MLModule::gi()->getConfig('orderimport.shippingmethod'),
            MLModule::gi()->getConfig('orderimport.shippingmethod.name'),
            MLModule::gi()->getMarketPlaceName(false)
        );
    }

    /**
     * @return ML_Walmart_Helper_Model_Service_OrderImportRules
     */
    protected function rules() {
        return MLHelper::gi('Model_Service_OrderImportRules');
    }
}
