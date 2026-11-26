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

MLFilesystem::gi()->loadClass('Temu_Controller_Temu_Checkin');

/**
 * Magento 2 + Temu: keep the checkin controller's fallback price tax-aware, matching
 * the upload payload (ML_Magento2Temu_Helper_Model_Table_Temu_PrepareData) and the
 * price sync (ML_Magento2Temu_Model_Service_SyncInventory).
 *
 * getPrice() returns the stored prepared price when one exists; only its fallback
 * recomputes from the product. In that fallback the shared Magento 2 adapter derives
 * net by dividing final_price by (1 + storeVAT), which assumes the catalog price is
 * gross. When tax/calculation/price_includes_tax = 0 (the Magento default) the
 * catalog price is ALREADY net, so the division would happen a second time
 * (net-of-net). We ask for the gross branch there, which returns the stored
 * (already net) value unchanged. The shared adapter is left untouched.
 */
class ML_Magento2Temu_Controller_Temu_Checkin extends ML_Temu_Controller_Temu_Checkin {

    public function getPrice(ML_Shop_Model_Product_Abstract $oProduct) {
        $oPrepare = $this->getPrepareData($oProduct);
        if ($oPrepare->get('price') !== null) {
            return $oPrepare->get('price');
        }
        $blTaxIncl = MLHelper::gi('Model_Product_Magento2Tax')->isTaxInclusive((int) MLModule::gi()->getConfig('lang'));
        $blGros = ($blTaxIncl === null) ? false : !$blTaxIncl; // unresolved -> keep historical net branch
        return $oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), $blGros, false);
    }

}
