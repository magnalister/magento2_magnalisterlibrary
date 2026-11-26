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

MLFilesystem::gi()->loadClass('Productlist_Controller_Widget_ProductList_Selection');

class ML_Walmart_Controller_Walmart_Prepare_Apply extends ML_Productlist_Controller_Widget_ProductList_Selection {

    /**
     * Reset dialog of the prepare list: the prepare columns each option
     * clears. resetPreparation() reads this property; the base mapping cleared
     * the legacy ShopVariation column while Walmart loads the matching from
     * ShopVariationId, so the attribute reset did nothing. The attribute reset
     * clears both matching blocks (product type and the independent fields -
     * product name, key features and the rest are matched there now).
     *
     * @var array
     */
    protected $aPreparationResetFields = array(
        'reset_description' => 'Description',
        'reset_pictures' => array('Images', 'MainImage'),
        'reset_attributes' => array('ShopVariationId', 'CategoryIndependentShopVariationId'),
    );

    public static function getTabTitle() {
        return MLI18n::gi()->get('walmart_prepare_apply');
    }

    /**
     * Always the landing tab.
     *
     * @return bool
     */
    public static function getTabDefault() {
        return true;
    }

    /**
     * The net price the upload sends (PriceAndStock), like Upload Items and
     * Inventory - the base shows the gross price, which Walmart never gets.
     * The base still decides whether a price is shown at all (prepared or not,
     * a master with variants gets a dash).
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return array list of array('price' => string)
     */
    public function getMarketplacePrice($oProduct) {
        $aPrice = parent::getMarketplacePrice($oProduct);
        $sPrice = isset($aPrice[0]['price']) ? $aPrice[0]['price'] : '';
        if ($sPrice === '&mdash;' || $sPrice === MLI18n::gi()->Productlist_Cell_sNotPreparedYet) {
            return $aPrice;
        }
        if ($oProduct->get('parentid') == 0) {
            $oProduct = $this->getFirstVariant($oProduct);
        }
        /* @var $oPriceAndStock ML_Walmart_Helper_Model_Service_PriceAndStock */
        $oPriceAndStock = MLHelper::gi('Model_Service_PriceAndStock');
        return array(array('price' => MLPrice::factory()->format(
            $oPriceAndStock->price($oProduct),
            MLModule::gi()->getConfig('currency'),
            false
        )));
    }
}
