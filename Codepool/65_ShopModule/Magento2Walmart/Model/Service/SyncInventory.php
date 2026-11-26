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

MLFilesystem::gi()->loadClass('Walmart_Model_Service_SyncInventory');

/**
 * Magento 2 price sync: when the store's tax mode cannot be read this run, no
 * price is sent rather than a possibly net-of-net one; a later run syncs it
 * (as Magento2Temu). Otherwise the price of
 * ML_Magento2Walmart_Helper_Model_Service_PriceAndStock.
 */
class ML_Magento2Walmart_Model_Service_SyncInventory extends ML_Walmart_Model_Service_SyncInventory {

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param array $aResponse
     * @return array
     */
    protected function getPrice(ML_Shop_Model_Product_Abstract $oProduct, $aResponse) {
        if (array_key_exists('Price', $aResponse)
            && MLHelper::gi('Model_Product_Magento2Tax')->isTaxInclusive((int)MLModule::gi()->getConfig('lang')) === null
        ) {
            return array();
        }
        return parent::getPrice($oProduct, $aResponse);
    }
}
