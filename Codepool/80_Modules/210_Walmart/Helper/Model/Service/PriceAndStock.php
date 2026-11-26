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
 * The one price and stock of a Walmart item: the AddItems builder and
 * the price/stock sync both read it, so verify, upload and sync can never send
 * different values. The price is NET - Walmart US adds the sales tax at
 * checkout; a gross shop price would carry VAT a US sale does not owe.
 */
class ML_Walmart_Helper_Model_Service_PriceAndStock {

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return float USD, two decimals
     */
    public function price($oProduct) {
        return round((float)$oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), false), 2);
    }

    /**
     * The base sync's stock expression (Modul::getStockConfig() normalises
     * "max" differently and is not used by the sync).
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return int
     */
    public function stock($oProduct) {
        return (int)$oProduct->getSuggestedMarketplaceStock(
            MLModule::gi()->getConfig('quantity.type'),
            MLModule::gi()->getConfig('quantity.value'),
            MLModule::gi()->getConfig('maxquantity')
        );
    }
}
