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

MLFilesystem::gi()->loadClass('Form_Helper_Model_Table_PrepareData_Abstract');

/**
 * The value of one Walmart prepare field for one variant - one resolver per field, shared by the form (render + save) and the
 * AddItems builder. Values go through getFirstValue(): request, prepare row,
 * Config › Prepare, then the shop product.
 *
 * Rules: no product call without a product (with several masters selected the
 * resolvers run with oProduct = null). The fields every item needs whatever its
 * product type are a matching block (CategoryIndependentShopVariation), parsed
 * when AddItems builds the item; missing values, lengths and counts are the API's job.
 */
class ML_Walmart_Helper_Model_Table_Walmart_PrepareData extends ML_Form_Helper_Model_Table_PrepareData_Abstract {

    public $aErrors = array();

    /** The SKU snapshot is always active. */
    const ALWAYS_ACTIVE_FIELDS = array('sku');

    /** HTML kept in the description (Otto's list). */
    const DESCRIPTION_TAGS = '<p><ul><ol><li><span><br><b><div><h1><h2><h3><h4><h5><h6><blockquote><i><font><s><u><o><sup><sub><ins><del><strong><strike><tt><code><big><small><em>';

    /** @var ML_Shop_Model_Product_Abstract|null */
    protected $oMasterProduct = null;

    public function getPrepareTableProductsIdField() {
        return 'products_id';
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oMasterProduct
     * @return $this
     */
    public function setMasterProduct(ML_Shop_Model_Product_Abstract $oMasterProduct) {
        $this->oMasterProduct = $oMasterProduct;
        return $this;
    }

    /**
     * The SKU snapshot is always active - with autooptional off no
     * ml[optional][...] is posted for it, and the base would then drop the
     * value of its nullable column.
     *
     * @param string|array $aField
     * @return bool
     */
    public function optionalIsActive($aField) {
        if (is_array($aField)) {
            $sName = isset($aField['realname']) ? $aField['realname'] : (isset($aField['name']) ? $aField['name'] : '');
        } else {
            $sName = (string)$aField;
        }
        if (in_array(strtolower($sName), self::ALWAYS_ACTIVE_FIELDS, true)) {
            return true;
        }
        return parent::optionalIsActive($aField);
    }

    protected function products_idField(&$aField) {
        $aField['value'] = $this->oProduct->get('id');
    }

    /** Snapshot for lookups - the builder always reads the shop. */
    protected function skuField(&$aField) {
        $aField['value'] = $this->oProduct === null ? null : $this->oProduct->getMarketPlaceSku();
    }

    protected function descriptionField(&$aField) {
        $sValue = $this->shopFallback($aField, $this->oProduct === null ? null : $this->oProduct->getDescription());
        $aField['value'] = ($sValue === null || $sValue === '')
            ? $sValue
            : sanitizeProductDescription($sValue, self::DESCRIPTION_TAGS, '_keep_all_');
    }

    protected function imagesField(&$aField) {
        $aImages = $this->productImages();
        $this->addThumbnails($aField, $aImages);
        $mValue = $this->getFirstValue($aField, $aImages);
        $aField['value'] = empty($mValue) ? $aImages : (array)$mValue;
    }

    protected function mainImageField(&$aField) {
        $aImages = $this->productImages();
        $this->addThumbnails($aField, $aImages);
        $aField['value'] = $this->shopFallback($aField, $aImages ? reset($aImages) : null);
    }

    protected function variationGroups_ValueField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        $aField['optional'] = array('active' => true);
    }

    /**
     * variationgroups.value is the form's productType; the prepare table keeps
     * it as PrimaryCategory (read by the builder).
     */
    protected function primaryCategoryField(&$aField) {
        $sCategory = $this->getField('variationgroups.value', 'value');
        $aField['value'] = ($sCategory !== null && $sCategory !== '') ? $sCategory : $this->getFirstValue($aField);
    }

    /** The matching React saved (ShopVariationId, loaded as ShopVariation). */
    protected function shopVariationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
    }

    /**
     * The product-type-independent matching React saved
     * (CategoryIndependentShopVariationId, loaded as CategoryIndependentShopVariation);
     * AddItems resolves it per variant.
     */
    protected function categoryIndependentShopVariationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
    }

    /**
     * getFirstValue() with the shop value as the last fallback. For the builder
     * (additemmode) an empty typed value means "not set" too - an empty value
     * is stored as '', not NULL.
     *
     * @param array $aField
     * @param mixed $mShop
     * @return mixed
     */
    protected function shopFallback($aField, $mShop) {
        $mValue = $this->getFirstValue($aField, $mShop);
        if (!empty($aField['additemmode']) && ($mValue === '' || $mValue === array())) {
            return $mShop;
        }
        return $mValue;
    }

    /**
     * @return string[] the product's images plus its master's (Otto)
     */
    protected function productImages() {
        if ($this->oProduct === null) {
            return array();
        }
        $aImages = $this->oProduct->getImages();
        if ((string)$this->oProduct->get('parentid') !== '0') {
            $aImages = array_merge($aImages, $this->oProduct->getParent()->getImages());
        }
        return array_values(array_unique($aImages));
    }

    /**
     * 80x80 thumbnails for the image selects - the builder needs none.
     *
     * @param array    $aField
     * @param string[] $aImages
     * @return void
     */
    protected function addThumbnails(&$aField, array $aImages) {
        if (!empty($aField['additemmode'])) {
            return;
        }
        foreach ($aImages as $sImage) {
            try {
                $aField['values'][$sImage] = MLImage::gi()->resizeImage($sImage, 'products', 80, 80);
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
            }
        }
    }
}
