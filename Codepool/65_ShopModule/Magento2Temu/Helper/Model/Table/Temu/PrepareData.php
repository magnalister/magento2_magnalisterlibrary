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

MLFilesystem::gi()->loadClass('Temu_Helper_Model_Table_Temu_PrepareData');

/**
 * Magento 2 + Temu: transmit the correct NET price even when the Magento 2 store
 * stores catalog prices tax-exclusive (the Magento default).
 *
 * Temu requires the net (tax-exclusive) base price. The shared Magento 2 adapter
 * derives net by dividing final_price by (1 + storeVAT), which assumes the
 * catalog price is gross. When tax/calculation/price_includes_tax = 0
 * (the Magento default) the catalog price is ALREADY net, so the division
 * happens a second time (net-of-net) and the Temu listing is under-priced.
 *
 * This override keeps the shared adapter untouched and only changes which
 * existing branch we ask for:
 *   - tax-inclusive catalog: net branch (blGros = false) -> gross/(1 + VAT) = net
 *   - tax-exclusive catalog: gross branch (blGros = true) returns the stored
 *     (already net) value unchanged, avoiding the second division.
 * The merchant's price options are applied in both branches.
 */
class ML_Magento2Temu_Helper_Model_Table_Temu_PrepareData extends ML_Temu_Helper_Model_Table_Temu_PrepareData {

    protected function standardPriceField(&$aField) {
        $aField['value'] = $this->temuNetPrice();
    }

    protected function basePriceField(&$aField) {
        $aField['value'] = $this->temuNetPrice();
    }

    /**
     * The gross branch on a tax-exclusive shop, see temuNetPrice().
     *
     * @return bool
     */
    public function isBasePriceFromGrossBranch() {
        $blTaxIncl = $this->isShopTaxInclusive();
        // Prepare is interactive; on the rare unresolved case keep the historical net branch. The
        // recurring sync fails safe separately (skips the price).
        return ($blTaxIncl === null) ? false : !$blTaxIncl;
    }

    /**
     * @return bool|null whether the shop's prices include tax, null when unknown
     */
    protected function isShopTaxInclusive() {
        return MLHelper::gi('Model_Product_Magento2Tax')->isTaxInclusive((int) MLModule::gi()->getConfig('lang'));
    }

    private function temuNetPrice() {
        return $this->oProduct->getSuggestedMarketplacePrice($this->getPriceObject(), $this->isBasePriceFromGrossBranch());
    }

}
