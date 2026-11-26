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

/**
 * Temu Prepare Apply Controller
 *
 * Handles product selection and preparation for Temu upload.
 * Users can:
 * - Select products from the shop catalog
 * - Apply Temu categories and attributes
 * - Configure product details for upload
 *
 * Important Temu requirements:
 * - Prices in cents (conversion during upload)
 * - Max 500 SKUs per product
 * - Category-specific attributes required
 * - Image requirements vary by category type (Apparel vs Non-Apparel)
 */
class ML_Temu_Controller_Temu_Prepare_Apply extends ML_Productlist_Controller_Widget_ProductList_Selection {

    /**
     * The category attributes and the category independent attributes are matched and stored
     * apart, so each group gets its own reset option. Their matching is kept in the long-text
     * table and referenced by the *Id columns; the plain columns only hold old rows.
     *
     * @var array
     */
    protected $aPreparationResetFields = array(
        'reset_category_attributes' => array('ShopVariation', 'ShopVariationId'),
        'reset_category_independent_attributes' => array('CategoryIndependentShopVariation', 'CategoryIndependentShopVariationId'),
    );

    /**
     * Get the tab title for display
     *
     * @return string
     */
    public static function getTabTitle() {
        return MLI18n::gi()->get('temu_prepare_apply');
    }

    /**
     * Determine if this is the default sub-tab
     *
     * Returns true if EAN configuration is set (required for Temu).
     *
     * @return bool
     */
    public static function getTabDefault() {
       /**
     * @TODO return false; can be removed when the tab work properly
     */
        return false;
        $sValue = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.ean')->get('value');
        return (empty($sValue)) ? false : true;
    }

    /**
     * Get the product list name
     *
     * Validates that EAN configuration exists before showing the list.
     *
     * @return string
     * @throws Exception If EAN configuration is missing
     */
    protected function getListName() {
        $sValue = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.ean')->get('value');
        if (empty($sValue)) {
            MLMessage::gi()->addError($this->__('ML_ERROR_MISSING_PRODUCTS_EAN'), array('md5' => 1423132127));
            throw new Exception($this->__('ML_ERROR_MISSING_PRODUCTS_EAN'), 1423132127);
        }
        return parent::getListName();
    }

    /**
     * Constructor
     *
     * Handles unprepare and other view actions.
     */
    public function __construct() {
        parent::__construct();
        try {
            $sExecute = $this->oRequest->get('view');
            if (in_array($sExecute, array('unprepare', 'resetdescription'))) {
                $oModel = MLDatabase::factory('temu_prepare');
                $oList = MLDatabase::factory('selection')->set('selectionname', 'apply')->getList();
                foreach ($oList->get('pid') as $iPid) {
                    $oModel->init()->set('products_id', $iPid);
                    switch ($sExecute) {
                        case 'unprepare':
                            {
                                $oModel->delete();
                                break;
                            }
                    }
                }
            }
        } catch (Exception $oEx) {
            // Silently handle exception
        }

        MLSetting::gi()->add('aCss', array('magnalister.temu.prepare.css'), true);
    }

    static function getTabVisibility(){
        return true;
    }
}
