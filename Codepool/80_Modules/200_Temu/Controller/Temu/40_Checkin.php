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

/**
 * Temu Checkin Tab Controller
 *
 * Main tab controller for product upload (checkin).
 * This tab allows users to:
 * - View prepared products ready for upload
 * - Select products to upload to Temu
 * - Trigger the upload process
 *
 * Important Temu-specific considerations:
 * - Prices are converted to cents (x100) during upload
 * - Images must be uploaded to Temu gallery first
 * - Maximum 500 SKUs per product
 * - Products go through review process after upload
 */
class ML_Temu_Controller_Temu_Checkin extends ML_Productlist_Controller_Widget_ProductList_UploadAbstract {

    /**
     * Parameters to include in URLs
     *
     * @var array
     */
    protected $aParameters = array('controller');

    /**
     * Get the tab title for display
     *
     * @return string
     */
    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_CHECKIN');
    }

    /**
     * Determine if this tab should be active/accessible
     *
     * The checkin tab requires the module to be configured (OAuth connection).
     *
     * @return bool
     */
    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
    }

    /**
     * Get the product list widget
     *
     * Shows a message if no prepared products are available.
     *
     * @return string|array
     */
    public function getProductListWidget() {
        if ($this->isCurrentController()) {
            if (count($this->getProductList()->getMasterIds(true)) == 0) {
                MLMessage::gi()->addInfo($this->__('ML_Temu_TEXT_NO_MATCHED_PRODUCTS'));
            }
            return parent::getProductListWidget();
        } else {
            return $this->getChildController('summary')->render();
        }
    }

    /**
     * AJAX handler for the "Upload compliance only" button: the selected products go through
     * the same loop as the upload, but only their compliance data is sent to Temu.
     *
     * @return $this
     */
    protected function callAjaxCheckinComplianceAdd() {
        MLSetting::gi()->set('blTemuComplianceOnly', true);
        return $this->addItems();
    }

    /**
     * AJAX handler for dismissing the checkin warning
     *
     * @return bool
     */
    protected function callAjaxDontShowWarning() {
        MLModule::gi()->setConfig('checkin.dontshowwarning', 1, true);
        MLSetting::gi()->add(
            'aAjax', array(
                'success' => true,
                'error' => '',
            )
        );
        return true;
    }

    /**
     * Get variant count for a product (only prepared variants)
     *
     * @param ML_Database_Model_Table_Abstract $mProduct
     * @return int
     */
    public function getVariantCount($mProduct) {
        return MLDatabase::factory('temu_prepare')->getVariantCount($mProduct);
    }

    /**
     * Cached prepare data
     *
     * @var array
     */
    protected $aPrepare = array();

    /**
     * Selected product IDs
     *
     * @var array
     */
    protected $aSelected = array();

    /**
     * Get prepare data for a product
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return ML_Database_Model_Table_Abstract
     */
    public function getPrepareData(ML_Shop_Model_Product_Abstract $oProduct) {
        if (!isset($this->aPrepare[$oProduct->get('id')])) {
            $this->aPrepare[$oProduct->get('id')] = MLDatabase::factory('temu_prepare')->set('products_id', $oProduct->get('id'));
        }
        return $this->aPrepare[$oProduct->get('id')];
    }

    /**
     * Get price for a product
     *
     * Returns the prepared price if available, otherwise calculates from product.
     * Note: Prices are stored as decimal values and converted to cents during upload.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return float
     */
    public function getPrice(ML_Shop_Model_Product_Abstract $oProduct) {
        $oPrepare = $this->getPrepareData($oProduct);
        if ($oPrepare->get('price') !== null) {
            return $oPrepare->get('price');
        } else {
            // Net price — must match what AddItems transmits to Temu.
            return $oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), false, false);
        }
    }

    /**
     * Colour price alignment service (a seam so the list can be tested without the Temu API).
     *
     * @return ML_Temu_Helper_VariantPriceAlignment
     */
    protected function getPriceAlignment() {
        return MLHelper::gi('VariantPriceAlignment');
    }

    /**
     * Marketplace price cell. A prepared variant whose upload price differs from its own price because of
     * the colour price alignment shows the aligned price with a marker, on the basis of the cell (gross, or
     * the upload price itself where the shop's gross branch is the upload price, see
     * ML_Temu_Helper_VariantPriceAlignment::getCellPrice()); every other row stays as the parent renders it.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return array
     */
    public function getMarketplacePrice($oProduct) {
        $aCell = parent::getMarketplacePrice($oProduct);
        try {
            if ($oProduct->get('parentid') == 0 || !is_array($aCell) || !isset($aCell[0]['price'])) {
                return $aCell;
            }
            $oAlignment = $this->getPriceAlignment();
            if ($oAlignment->getMode() === ML_Temu_Helper_PriceAlignment::MODE_DISABLED) {
                return $aCell;
            }
            $oPrepare = MLDatabase::getPrepareTableInstance();
            $iPrepared = (int)$this->oDB->fetchOne(
                "SELECT COUNT(*) FROM " . $oPrepare->getTableName()
                . " WHERE " . $oPrepare->getMarketplaceIdFieldName() . " = '" . MLModule::gi()->getMarketPlaceId() . "'"
                . " AND " . $oPrepare->getProductIdFieldName() . " = " . (int)$oProduct->get('id')
            );
            if ($iPrepared < 1) {
                return $aCell;
            }
            $aPreview = $oAlignment->getPreviewPricesOfVariant($oProduct);
            $sSku = is_array($aPreview)
                ? ML_Temu_Helper_VariantPriceAlignment::findSku($aPreview, $oProduct->getMarketPlaceSku())
                : null;
            if ($sSku === null || empty($aPreview[$sSku]['changesOwnPrice'])) {
                return $aCell;
            }
            $aEntry = $aPreview[$sSku];
            $fGross = $oAlignment->getCellPrice((float)$aEntry['aligned'], $oProduct->getTax());
            $sMode = $oAlignment->getMode() === ML_Temu_Helper_PriceAlignment::MODE_LOWEST
                ? 'temu_pricealign_mode_lowest'
                : 'temu_pricealign_mode_highest';
            $sTitle = MLI18n::gi()->get('temu_pricealign_checkin_marker', array(
                'mode' => MLI18n::gi()->get($sMode),
            ));
            $aCell[0]['price'] = MLPrice::factory()->format($fGross, MLModule::gi()->getConfig('currency'), false)
                . ' <span class="ml-temu-pricealign-marker" title="'
                . htmlspecialchars(html_entity_decode((string)$sTitle, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8') . '">*</span>';
            return $aCell;
        } catch (Throwable $oExc) {
            MLMessage::gi()->addDebug($oExc->getMessage());
            return parent::getMarketplacePrice($oProduct);
        }
    }

    /**
     * Get stock for a product
     *
     * Uses the configured stock calculation settings.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return int
     */
    public function getStock(ML_Shop_Model_Product_Abstract $oProduct) {
        $aStockConf = MLModule::gi()->getStockConfig();
        return $oProduct->getSuggestedMarketplaceStock($aStockConf['type'], $aStockConf['value'], $aStockConf['max']);
    }

    /**
     * @TODO it can be removed when the tab work properly
     * @return false
     */
    public static function getTabDefault() {
        return false;
    }
    /**
     * @TODO it can be removed when the tab work properly
     * @return false
     */
    static function getTabVisibility(){
        return true;
    }
}
