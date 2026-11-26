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

MLFilesystem::gi()->loadClass('Walmart_Helper_Model_Service_PriceAndStock');

/**
 * The one NET price of upload, verify, Upload tab and sync (D15) must not be
 * net of net on Magento 2. The shared adapter derives net by dividing
 * final_price by (1 + VAT of the store's default country), i.e. it assumes a
 * gross catalog price; with tax/calculation/price_includes_tax = 0 (the Magento
 * default) the catalog price is already net. Same correction as Magento2Temu:
 * a tax-inclusive store asks for the net branch, a tax-exclusive one for the
 * gross branch, which returns the stored (net) price with the price options
 * applied. An unknown tax mode keeps the net branch (the sync skips the price).
 */
class ML_Magento2Walmart_Helper_Model_Service_PriceAndStock extends ML_Walmart_Helper_Model_Service_PriceAndStock {

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return float USD, two decimals
     */
    public function price($oProduct) {
        $mTaxInclusive = MLHelper::gi('Model_Product_Magento2Tax')->isTaxInclusive((int)MLModule::gi()->getConfig('lang'));
        $blGross = ($mTaxInclusive === null) ? false : !$mTaxInclusive;
        return round((float)$oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), $blGross), 2);
    }
}
