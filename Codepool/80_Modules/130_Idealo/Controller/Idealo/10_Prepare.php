<?php
/**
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
 * (c) 2010 - 2019 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Productlist_Controller_Widget_ProductList_Selection');

class ML_Idealo_Controller_Idealo_Prepare extends ML_Productlist_Controller_Widget_ProductList_Selection  {

    protected $aPreparationResetFields = array(
        'reset_title' => 'Title',
        'reset_description' => 'Description',
        'reset_pictures' => 'Image',
        // Resetting to null makes the upload fall back to the configuration values
        // ("use from configuration"). Shipping cost resets both the amount and its method.
        'reset_shippingcost' => array('ShippingCost', 'ShippingCostMethod'),
        'reset_shippingtime' => 'ShippingTime',
    );
    /**
     * The idealo prepare product list stores its selection under 'match' (not the default
     * 'apply'), so the reset popup ("Reset (parts of) Item Preparation" and "Undo complete
     * preparation") must operate on that selection to affect the products the user selected.
     *
     * @return string
     */
    protected function getResetSelectionName() {
        return 'match';
    }

    public function render(){
        $this->getProductListWidget();
        return $this;
    }
    
}