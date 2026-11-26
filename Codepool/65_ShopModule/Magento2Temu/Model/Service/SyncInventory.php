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

MLFilesystem::gi()->loadClass('Temu_Model_Service_SyncInventory');

/**
 * Magento 2 + Temu price sync: applies the same net-price correction as the
 * upload path (see ML_Magento2Temu_Helper_Model_Table_Temu_PrepareData) so the
 * price sync compares net-vs-net and does not push a net-of-net value on a
 * tax-exclusive Magento 2 store. The shared Magento 2 adapter is left untouched.
 */
class ML_Magento2Temu_Model_Service_SyncInventory extends ML_Temu_Model_Service_SyncInventory {

    protected function getPrice(ML_Shop_Model_Product_Abstract $oProduct, $aResponse) {
        $aPrice = array();
        if (array_key_exists('Price', $aResponse)) {
            $blTaxIncl = MLHelper::gi('Model_Product_Magento2Tax')->isTaxInclusive((int) MLModule::gi()->getConfig('lang'));
            if ($blTaxIncl === null) {
                // Store tax mode unavailable this run (detection error) — skip the price field rather
                // than risk a net-of-net value; a later run with the tax mode available will sync it.
                return $aPrice;
            }
            $aPrice['Price'] = $oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), !$blTaxIncl);
        }
        return $aPrice;
    }

}
