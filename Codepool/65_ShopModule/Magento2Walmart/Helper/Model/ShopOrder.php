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

MLFilesystem::gi()->loadClass('Magento2_Helper_Model_ShopOrder');

/**
 * Walmart has no VAT fallback field (its tax group replaces formgroups__mwst),
 * so for an order line whose SKU is not in the shop the Magento 2 import got
 * getFallbackTax() = NULL and getProductPrice(float ...) threw a TypeError: the
 * order was never imported. Walmart sends every line with tax 0 (the sales tax
 * is Walmart's), so the fallback rate is 0.
 */
class ML_Magento2Walmart_Helper_Model_ShopOrder extends ML_Magento2_Helper_Model_ShopOrder {

    /**
     * @return float
     */
    protected function getFallbackTax() {
        return 0.0;
    }
}
