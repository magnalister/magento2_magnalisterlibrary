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

MLFilesystem::gi()->loadClass('Productlist_Controller_Widget_ProductList_UploadAbstract');

class ML_Walmart_Controller_Walmart_Checkin extends ML_Productlist_Controller_Widget_ProductList_UploadAbstract {

    protected $aParameters = array('controller');

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_CHECKIN');
    }

    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
    }

    /**
     * Only the verified variants can be uploaded (Otto/Temu pattern).
     *
     * @param ML_Database_Model_Table_Abstract $mProduct
     * @return int
     */
    public function getVariantCount($mProduct) {
        return MLDatabase::factory('walmart_prepare')->getVariantCount($mProduct);
    }

    /**
     * The prepare row of a variant (the base keys it by a column this table does not have).
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return ML_Walmart_Model_Table_Walmart_Prepare
     */
    public function getPrepareData(ML_Shop_Model_Product_Abstract $oProduct) {
        if (!isset($this->aPrepare[$oProduct->get('id')])) {
            $this->aPrepare[$oProduct->get('id')] = MLDatabase::factory('walmart_prepare')->set('products_id', $oProduct->get('id'));
        }
        return $this->aPrepare[$oProduct->get('id')];
    }

    /**
     * The net price the upload sends (PriceAndStock) - the base shows the
     * gross shop price. PriceAndStock already converts to the module currency,
     * so the formatting must not convert again.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return array list of array('price' => string)
     */
    public function getMarketplacePrice($oProduct) {
        if ($oProduct->get('parentid') == 0) {
            if (!$oProduct->isSingle()) {
                return array(array('price' => '&mdash;'));
            }
            $oProduct = $this->getFirstVariant($oProduct);
        }
        if (!$this->getPrepareData($oProduct)->exists()) {
            return array(array('price' => MLI18n::gi()->Productlist_Cell_sNotPreparedYet));
        }
        return array(array('price' => MLPrice::factory()->format(
            $this->priceAndStock()->price($oProduct),
            MLModule::gi()->getConfig('currency'),
            false
        )));
    }

    /**
     * The stock the upload sends (PriceAndStock) - the base reads the stock
     * configuration differently.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return int
     */
    public function getStock(ML_Shop_Model_Product_Abstract $oProduct) {
        return $this->priceAndStock()->stock($oProduct);
    }

    /**
     * @return ML_Walmart_Helper_Model_Service_PriceAndStock
     */
    protected function priceAndStock() {
        return MLHelper::gi('Model_Service_PriceAndStock');
    }
}
