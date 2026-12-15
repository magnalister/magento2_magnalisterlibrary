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

class ML_Temu_Helper_Model_Table_Temu_PrepareData extends ML_Form_Helper_Model_Table_PrepareData_Abstract {

    /**
     * Spec value sent for a product prepared as "has no variation".
     * Fixed (not translated): Temu shows it to buyers in the marketplace language.
     */
    const NO_VARIATION_SPEC_NAME = 'Standard';

    public $aErrors = array();

    /**
     * @var ML_Shop_Model_Product_Abstract $oMasterProduct
     */
    protected $oMasterProduct = null;

    /**
     * Cached Prepare model with longtext fields loaded.
     * Reset on product change via resetFields().
     * @var ML_Temu_Model_Table_Temu_Prepare|null
     */
    protected $oPrepareModel = null;

    public function getPrepareTableProductsIdField() {
        return 'products_id';
    }

    public function setMasterProduct(ML_Shop_Model_Product_Abstract $oMasterProduct) {
        $this->oMasterProduct = $oMasterProduct;

        return $this;
    }

    /**
     * Get the Prepare model for the current product with longtext fields loaded.
     * The model's get() triggers load() → loadLongTextFields(), which reads
     * ShopVariation/CategoryIndependentShopVariation from magnalister_temu_prepare_longtext.
     *
     * @return ML_Temu_Model_Table_Temu_Prepare|null
     */
    protected function getLoadedPrepareModel() {
        if ($this->oPrepareModel === null && $this->oProduct !== null) {
            $this->oPrepareModel = MLDatabase::factory('temu_prepare');
            $this->oPrepareModel->init()->set('products_id', $this->oProduct->get('id'));
        }
        return $this->oPrepareModel;
    }

    public function resetFields() {
        $this->oPrepareModel = null;
        return parent::resetFields();
    }

    protected function products_idField(&$aField) {
        $aField['value'] = $this->oProduct->get('id');
    }

    public function skuField(&$aField) {
        $aField['value'] = $this->oProduct->getMarketPlaceSku();
    }

    public function masterSkuField(&$aField) {
        $aField['value'] = $this->oMasterProduct->getMarketPlaceSku();
    }

    /**
     * EAN from the shop field matched in the global product attribute configuration.
     * The API derives the barcode standard (EAN, UPC, ISBN) from the value itself.
     */
    protected function EANField(&$aField) {
        $sGlobalEanField = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.ean')->get('value');
        $aField['value'] = empty($sGlobalEanField)
            ? $this->oProduct->getEAN()
            : $this->oProduct->getModulField('general.ean', true);
    }

//    protected function titleDisabledField(&$aField) {
//        $aField['value'] =  MLI18n::gi()->get('ML_TEMU_PREPARE_TITLE_INFO');
//    }

    protected function titleField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, $this->oProduct->getName());
    }

    protected function productNameField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, $this->oProduct->getName());
    }

    protected function masterProductNameField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, $this->oMasterProduct->getName());
    }

    protected function standardPriceField(&$aField) {
        // Temu treats the transmitted base price as tax-exclusive and adds its
        // service fee plus VAT on top, so the net price must be transmitted.
        $aField['value'] = $this->oProduct->getSuggestedMarketplacePrice($this->getPriceObject(), $this->isBasePriceFromGrossBranch());
    }

    protected function basePriceField(&$aField) {
        $aField['value'] = $this->oProduct->getSuggestedMarketplacePrice($this->getPriceObject(), $this->isBasePriceFromGrossBranch());
    }

    /**
     * Whether the base price is the gross branch of getSuggestedMarketplacePrice().
     * That is the case where the shop adapter's gross branch returns the stored,
     * tax-exclusive price unchanged (Shopify and Magento 2 with prices excluding
     * tax, see their PrepareData). Shops that store net prices but compute a gross
     * price in that branch (e.g. WooCommerce, PrestaShop, Shopware) stay on the
     * net branch. A price cell that shows the gross branch then shows the base
     * price itself.
     *
     * @return bool
     */
    public function isBasePriceFromGrossBranch() {
        return false;
    }

    /** @return ML_Shop_Model_Price_Interface the price object of the marketplace */
    protected function getPriceObject() {
        return MLModule::gi()->getPriceObject();
    }

    protected function quantityField(&$aField)
    {
        $aField['value'] = $this->oProduct->getStock();
    }

    protected function brandField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, $this->oProduct->getManufacturer());
    }

    /**
     * Get Images for item preparation and upload
     *
     * @param $aField
     * @return void
     */
    protected function imagesField(&$aField) {
        $aImages = $aProductImages = $this->oProduct->getImages();
        if ($this->oProduct->get('parentid') !== '0') {
            $aImages = array_merge($aProductImages, $this->oProduct->getParent()->getImages());
        }
        foreach ($aImages as $sImage) {
            try {
                $aField['values'][$sImage] = MLImage::gi()->resizeImage($sImage, 'products', 80, 80);
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
                //$this->aErrors[] = 'temu_prepare_images_not_exist';
            }
        }

        // Check for already prepared data
        if (isset($aField['values'])) {
            reset($aImages);
            $aField['value'] = $this->getFirstValue($aField, array_keys($aField['values']));
            $aField['value'] = empty($aField['value']) ? array_keys($aField['values']) : $aField['value'];
            $aField['value'] = (array)$aField['value'];
        } else {
            $aField['value'] = (array)$this->getFirstValue($aField, $aImages);
        }

        if (!isset($aField['value']) || $aField['value'] === '') {
            $this->aErrors[] = 'ML_TEMU_ERROR_MISSING_IMAGES';
        }

        // When uploading items, a variant keeps only its own shop images that are selected.
        // Selected images of no variant (e.g. main product images) are added to every variant,
        // and the whole selection is sent as the master detail images (see AddItems).
        if (!empty($aField['additemmode'])) {
            $aSelectedImages = $aField['value'];
            $aField['value'] = array();
            foreach ($aProductImages as $sImage) {
                if (in_array($sImage, $aSelectedImages, true)) {
                    $aField['value'][] = $sImage;
                }
            }
        }
    }

    protected function catIdField(&$aField) {
        $aField['value'] = $this->getField('primarycategory', 'value');
        if (empty($aField['value'])) {
            $this->aErrors[] = 'ML_TEMU_ERROR_MISSING_CATEGORY';
        }
    }

    protected function catNameField(&$aField) {
        $aField['value'] = $this->getField('primarycategoryname', 'value');
    }

    protected function primaryCategoryIdField(&$aField) {
        $aField['value'] = $this->getField('primarycategory', 'value');
    }

    protected function primaryCategoryNameField(&$aField) {
        $sCategoryID = $this->getField('primarycategory', 'value');
        $oCat = MLDatabase::factory('Temu_CategoriesMarketplace');
        $oCat->init(true)->set('categoryid', $sCategoryID);
        $sCat = $oCat->get('categoryname');

        $aField['value'] = $sCat;
    }
    /**
     * This function is needed only for additem, and it has no meaning in preparation
     * @param $aField
     */
    public function vatField(&$aField) {
        $taxClassId = $this->oProduct->getTaxClassId();
        $taxConfiguration = MLModule::gi()->getConfig('vat');
        $aField['value'] = isset($taxConfiguration[$taxClassId]) ? $taxConfiguration[$taxClassId] : '';
    }

    protected function manufacturerField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, $this->oProduct->getManufacturer());
    }

    protected function descriptionField(&$aField) {
        $sDescription = $this->getFirstValue($aField, $this->oProduct->getDescription());
        $aField['value'] = sanitizeProductDescription(
            $sDescription,
            '<p><ul><ol><li><span><br><b><div><h1><h2><h3><h4><h5><h6><blockquote><i><font><s><u><o><sup><sub><ins><del><strong><strike><tt><code><big><small><br><span><em>)',
            '_keep_all_'
        );

        if (!isset($aField['value']) || $aField['value'] === '') {
            $this->aErrors[] = 'ML_TEMU_ERROR_MISSING_DESCRIPTION';
        }
    }

    protected function msrpPriceField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        if(isset($aField['value'])) {
            $aField['value'] = str_replace(',', '.', trim($aField['value']));
            if ((string)((float)$aField['value']) != $aField['value']) {
                $this->aErrors[] = 'ML_TEMU_ERROR_WRONG_MANUFACTURERSSUGGESTEDRETAILPRICE';
            } else {
                $aField['value'] = number_format($aField['value'], 2);
            }
            if ($aField['value'] <= 0) {
                $aField['value'] = '';
            }
        }
    }

    protected function currencyField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('currency');
    }

    protected function MarketplaceAttributesField(&$aField) {
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
        $oPrepare = $this->getLoadedPrepareModel();
        $storedAttributes = $oPrepare !== null ? $oPrepare->get('ShopVariation') : array();

        // Filter out variation_dim_* entries — those are handled by specDetailsField
        if (is_array($storedAttributes)) {
            foreach ($storedAttributes as $sKey => $aAttr) {
                if (strpos($sKey, 'variation_dim_') === 0) {
                    unset($storedAttributes[$sKey]);
                }
            }
        }

        // Default UseShopValues=true for all Temu attributes during upload
        // but NOT for freetext/attribute_value — those are literal values that must be sent as-is
        if (is_array($storedAttributes)) {
            foreach ($storedAttributes as &$aAttr) {
                if (is_array($aAttr) && !isset($aAttr['UseShopValues'])
                    && !in_array($aAttr['Code'], array('freetext', 'attribute_value'))
                ) {
                    $aAttr['UseShopValues'] = "1";
                }
            }
            unset($aAttr);
        }

        /** @var ML_Modul_Helper_Model_Service_AttributesMatching $attributesMatchingService */
        $aCatAttributes = $attributesMatchingService->mergeConvertedMatchingToNameValue(
            $storedAttributes,
            $this->oProduct,
            $this->oMasterProduct//If a value is matched only for main variant, this matching will be used for not matched variant in the product as default
        );

        $aKeys = array_keys($aCatAttributes);
        foreach ($aKeys as $sKey){
            $value = $this->checkAndConvertAttributeByType($aCatAttributes[$sKey]);
            if (isset($storedAttributes[$sKey]['Code']) && $storedAttributes[$sKey]['Code'] === 'attribute_value') {
                $value = array('vid' => $value);
            }
            $aCatAttributes[pack('H*',$sKey)] = $value;
            unset($aCatAttributes[$sKey]);
        }

        $aField['value'] = $aCatAttributes;
    }

    protected function CategoryAttributesField(&$aField) {
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
        $oPrepare = $this->getLoadedPrepareModel();
        $storedAttributes = $oPrepare !== null ? $oPrepare->get('ShopVariation') : array();

        // Filter out variation_dim_* entries — those are handled by specDetailsField
        if (is_array($storedAttributes)) {
            foreach ($storedAttributes as $sKey => $aAttr) {
                if (strpos($sKey, 'variation_dim_') === 0) {
                    unset($storedAttributes[$sKey]);
                }
            }
        }

        /** @var ML_Modul_Helper_Model_Service_AttributesMatching $attributesMatchingService */
        $aCatAttributes = $attributesMatchingService->mergeConvertedMatchingToNameValue(
            $storedAttributes,
            $this->oProduct,
            $this->oMasterProduct//If a value is matched only for main variant, this matching will be used for not matched variant in the product as default
        );

        // Drop child attributes whose parent's RESOLVED value (for this variant)
        // does not trigger them — including children whose parent resolved to no
        // value at all (so it is absent from the payload and its children would be
        // orphans). This keeps the upload payload consistent per variant instead of
        // submitting every child of every matched parent value.
        $aCatAttributes = $this->filterResolvedChildAttributes($aCatAttributes);

        $aKeys = array_keys($aCatAttributes);
        foreach ($aKeys as $sKey){
            $value = $this->checkAndConvertAttributeByType($aCatAttributes[$sKey]);
            // Select attributes carry a marketplace value id (vid) and must be sent
            // wrapped as {"vid": ...} — this covers both attributes matched to a fixed
            // marketplace value (Code = attribute_value) and attributes matched to a
            // shop attribute that resolves to a vid (DataType = select). Free-text
            // attributes keep their plain value.
            $sCode = isset($storedAttributes[$sKey]['Code']) ? $storedAttributes[$sKey]['Code'] : '';
            $sDataType = isset($storedAttributes[$sKey]['DataType']) ? $storedAttributes[$sKey]['DataType'] : '';
            if ($sCode === 'attribute_value' || $sDataType === 'select') {
                $value = array('vid' => $value);
            }
            $aCatAttributes[pack('H*',$sKey)] = $value;
            unset($aCatAttributes[$sKey]);
        }

        $aField['value'] = $aCatAttributes;
    }

    /**
     * Remove orphaned/mismatched child attributes from the RESOLVED category
     * attributes before they are assembled into the VerifyAddItems/AddItems payload.
     *
     * The payload is built per variant. A child attribute only applies when the
     * parent's value resolved for THIS variant triggers it. Children are matched as
     * literal marketplace values, so they always resolve and would otherwise be
     * submitted regardless of the parent — including when the parent resolves to no
     * value at all (and is therefore absent from the payload), leaving the children
     * orphaned. This drops those children so only the ones valid for the variant's
     * resolved parent value are sent.
     *
     * The parent-child metadata is not persisted, so it is (re)loaded from
     * GetCategoryDetails (cached) using the prepared category id.
     *
     * Fail-open: on a missing category id, an API error, or a category with no
     * hierarchy, the resolved attributes are returned unchanged.
     *
     * @param array $aResolvedCatAttributes Resolved category attributes keyed by hex name.
     * @return array
     */
    protected function filterResolvedChildAttributes($aResolvedCatAttributes) {
        if (!is_array($aResolvedCatAttributes) || empty($aResolvedCatAttributes)) {
            return $aResolvedCatAttributes;
        }

        $sCategoryId = $this->getField('primarycategory', 'value');
        if (empty($sCategoryId)) {
            return $aResolvedCatAttributes;
        }

        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetCategoryDetails',
                'DATA' => array('CategoryID' => $sCategoryId),
            ), 60);
        } catch (MagnaException $e) {
            return $aResolvedCatAttributes;
        }

        if (!isset($aResponse['STATUS']) || $aResponse['STATUS'] !== 'SUCCESS'
            || empty($aResponse['DATA']['attributes']) || !is_array($aResponse['DATA']['attributes'])) {
            return $aResolvedCatAttributes;
        }

        MLFilesystem::gi()->loadClass('Temu_Helper_Model_ParentChildVisibility');
        if (!class_exists('ML_Temu_Helper_Model_ParentChildVisibility', false)) {
            return $aResolvedCatAttributes;
        }

        return ML_Temu_Helper_Model_ParentChildVisibility::filterResolvedOrphans(
            $aResolvedCatAttributes,
            $aResponse['DATA']['attributes']
        );
    }

    /**
     * Casts the variable to boolean if it has 'true' or 'false' as string
     * TODO Temu returns data type but this is not imported in v3 maybe later we can
     * TODO import data type and validate and cast attributes based on data given from temu
     *
     * @param $variable
     * @param $marketplaceDataType
     * @return mixed
     */
    private function checkAndConvertAttributeByType($variable, $marketplaceDataType = null) {
        // check for boolean
        if (    is_string($variable)
            && (strtolower($variable) === 'false' || strtolower($variable) === 'true')
        ) {
            $variable = filter_var($variable, FILTER_VALIDATE_BOOLEAN);
        }

        // check if variable is a string with a float value (dot for decimals)
        if (is_string($variable) && preg_match('/^-?\d+\.\d*$/', $variable)) {
            $variable = (float)$variable; // cast to float
        }

        // check if variable is a string with a float value (comma for decimals)
        if (is_string($variable) && preg_match('/^-?\d+\,\d*$/', $variable)) {
            $variable = (float)str_replace(',', '.', $variable);
        }

        //converts float values from string with comma to real floats
        return $variable;
    }

    protected function CategoryIndependentAttributesField(&$aField) {
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
        /** @var ML_Modul_Helper_Model_Service_AttributesMatching $attributesMatchingService */
        $oPrepare = $this->getLoadedPrepareModel();
        $storedCatIndepAttributes = $oPrepare !== null ? $oPrepare->get('CategoryIndependentShopVariation') : array();
        $aCatAttributes = $attributesMatchingService->mergeConvertedMatchingToNameValue(
            $storedCatIndepAttributes,
            $this->oProduct,
            $this->oMasterProduct//If a value is matched only for main variant, this matching will be used for not matched variant in the product as default
        );
        $aKeys = array_keys($aCatAttributes);
        foreach ($aKeys as $sKey){
            $aCatAttributes[pack('H*',$sKey)] = $this->checkAndConvertAttributeByType($aCatAttributes[$sKey]);
            unset($aCatAttributes[$sKey]);
        }

        $aField['value'] = $aCatAttributes;
    }

    protected function CategoryIndependentShopVariationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
    }

    public function processingTimeField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }

    public function shippingTypeField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }

    public function featureField(&$aField) {
        $aField['value'] = $this->getFirstValue(
            $aField,
            $this->stringToArray(
                $this->oProduct->getMetaDescription(),
                5,
                500
            )
        );
    }

    /**
     * only for add item request
     * @param $aField
     */
    public function featuresField(&$aField) {
        $aField['value'] = $this->getField('feature', 'value');
    }

    protected function variationGroups_ValueField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        $aField['optional'] = array('active' => true);
    }

    protected function primaryCategoryField(&$aField) {
        // variationgroups.value is general key for category
        // but in table of prepare we have primary category field
        // in preparation we get correct category from variationgroups.value posted value
        // and in additem we get that value from primary category field of prepare table
        if ($this->getField('variationgroups.value', 'value') !== null) {
            $aField['value'] = $this->getField('variationgroups.value', 'value');
        } else {
            $aField['value'] = $this->getFirstValue($aField);
        }

        if (empty($aField['value'])) {
            $this->aErrors[] = 'ML_TEMU_ERROR_MISSING_CATEGORY';
        }
    }

    protected function shopVariationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
    }

    // ==================== P11: Shipping Template ====================

    /**
     * The shipping template chosen in the preparation is matched as the category-independent
     * "Shipping Template" attribute, so it must win over the config default. Otherwise the
     * top-level value (config default) shadows the chosen template on upload.
     */
    protected function costTemplateIdField(&$aField) {
        $aCatIndependentAttributes = array();
        $this->CategoryIndependentAttributesField($aCatIndependentAttributes);
        if (!empty($aCatIndependentAttributes['value']['CostTemplateId'])) {
            $aField['value'] = $aCatIndependentAttributes['value']['CostTemplateId'];
            return;
        }
        $aField['value'] = $this->getFirstValue($aField);
        if (empty($aField['value'])) {
            $aField['value'] = MLModule::gi()->getConfig('upload.costtemplateid');
        }
    }

//    protected function shipmentLimitDayField(&$aField) {
//        $aField['value'] = $this->getFirstValue($aField);
//        if ($aField['value'] === null) {
//            $aField['value'] = MLModule::gi()->getConfig('upload.shipmentlimitday');
//        }
//    }

    protected function fulfillmentTypeField(&$aField) {
        $aField['value'] = '1'; // Seller fulfillment (only option currently)
    }

    // ==================== P12: Bullet Points ====================

    public function bulletPointsField(&$aField) {
        $aField['value'] = $this->getFirstValue(
            $aField,
            $this->stringToArray(
                $this->oProduct->getMetaDescription(),
                6,
                200 // TEMU rejects bullet points longer than 200 characters (VerifyAddItems)
            )
        );
    }

    protected function stringToArray($sString, $iCount, $iMaxChars) {
        // Helper for php8 compatibility - can't pass null to explode
        $sString = MLHelper::gi('php8compatibility')->checkNull($sString);
        $aArray = explode(',', $sString);
        foreach ($aArray as $key => $value) {
            $aArray[$key] = trim($value);
        }

        $aOut = array_slice($aArray, 0, $iCount);
        foreach ($aOut as $sKey => $sBullet) {
            $aOut[$sKey] = trim($sBullet);
            if (empty($aOut[$sKey])) {
                continue;
            }
            // Truncate at a word boundary so a bullet never exceeds $iMaxChars and is not cut mid-word.
            $sBullet = str_replace("\n", "", $sBullet);
            $aOut[$sKey] = substr($sBullet, 0, strpos(wordwrap($sBullet, $iMaxChars, "\n", true) . "\n", "\n"));
        }
        return $aOut;
    }

    protected function getImageSize() {
        $sSize = MLModule::gi()->getConfig('imagesize');
        $iSize = $sSize === null ? 500 : (int)$sSize;
        return $iSize;
    }

    protected function specDetailsField(&$aField) {
        $oPrepare = $this->getLoadedPrepareModel();
        $storedAttributes = $oPrepare !== null ? $oPrepare->get('ShopVariation') : array();

        if (!is_array($storedAttributes)) {
            $aField['value'] = array();
            return;
        }

        // Prepared as "product has no variation" (flag set in the prepare form)
        if (isset($storedAttributes['variation_dim_none'])) {
            $aField['value'] = $this->buildNoVariationSpecDetails();
            return;
        }

        $aRawSpecs = array();
        $aShopAttrDimensions = array();
        foreach ($storedAttributes as $sKey => $aAttr) {
            if (strpos($sKey, 'variation_dim_') !== 0 || !is_array($aAttr)) {
                continue;
            }

            $iDimensionId = (int)substr($sKey, strlen('variation_dim_'));

            if (isset($aAttr['Code']) && $aAttr['Code'] === 'attribute_value') {
                // Literal/fixed value: Values carries the chosen value — a preset value id for a
                // select spec, or custom text for a free-text spec. routeSpecDetails() decides the
                // final specId vs specName placement.
                if (!empty($aAttr['Values'])) {
                    $aRawSpecs[] = array(
                        'parentSpecId' => $iDimensionId,
                        'value' => $aAttr['Values'],
                    );
                }
            } else {
                // Shop attribute matching: collect for batch resolution.
                // If the variation carries explicit value->specId mappings, keep them as-is:
                // enabling UseShopValues would overwrite Values with generic shop values and
                // lose the specIds. But when there is NO such mapping (e.g. a metafield or a
                // plain shop attribute matched to a free-text Temu spec), enable UseShopValues
                // so convertSingleProductMatchingToNameValue resolves the raw shop value and
                // provides it as the spec value (routeSpecDetails() then places it in specId or,
                // for a free-text spec, specName). Otherwise the empty-Values guard
                // (ML_Modul_Helper_Model_Service_AttributesMatching::convertSingleProductMatchingToNameValue)
                // drops the whole dimension and nothing is sent for it.
                if (empty($aAttr['Values'])) {
                    $aAttr['UseShopValues'] = true;
                } else {
                    unset($aAttr['UseShopValues']);
                }
                $aShopAttrDimensions[$sKey] = $aAttr;
            }
        }
        // Resolve shop attribute dimensions via mergeConvertedMatchingToNameValue
        if (!empty($aShopAttrDimensions)) {
            $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
            /** @var ML_Modul_Helper_Model_Service_AttributesMatching $attributesMatchingService */
            $aResolvedValues = $attributesMatchingService->mergeConvertedMatchingToNameValue(
                $aShopAttrDimensions,
                $this->oProduct,
                $this->oMasterProduct
            );

            foreach ($aResolvedValues as $sKey => $mValue) {
                if (strpos($sKey, 'variation_dim_') === 0 && !empty($mValue)) {
                    $iDimensionId = (int)substr($sKey, strlen('variation_dim_'));
                    $aRawSpecs[] = array(
                        'parentSpecId' => $iDimensionId,
                        'value' => $mValue,
                    );
                }
            }
        }

        // Route each raw value to specId (preset) or specName (custom / free-text) based on the
        // category's preset value list. Prevents Temu errorCode 150010076 ("SKU specification
        // value ID is incorrect") for free-text specs such as "Quantity". The central API
        // (ML ProductUploadHelper::normalizeSpecDetails) enforces the same rule as a backstop.
        $aField['value'] = self::routeSpecDetails($aRawSpecs, $this->loadVariationDetailsForRouting());
    }

    /**
     * SpecDetails for a product prepared as "has no variation".
     *
     * Temu requires 1-2 variations per SKU, so an empty SpecDetails is rejected. Instead the
     * first dimension of the category that accepts a custom value is sent with a neutral value.
     * Returns an empty array when the product has variants (the same spec on several SKUs would
     * collide on Temu) or when the category has no such dimension - the API then rejects the
     * item with its usual "at least one variation" message.
     *
     * @return array
     */
    protected function buildNoVariationSpecDetails() {
        if (is_object($this->oMasterProduct) && (int)$this->oMasterProduct->getVariantCount() > 1) {
            return array();
        }
        foreach ($this->loadVariationDetailsForRouting() as $aDimension) {
            $sType = isset($aDimension['type']) ? strtolower((string)$aDimension['type']) : '';
            if (isset($aDimension['id']) && ($sType === 'text' || $sType === 'selectandtext')) {
                return array(array(
                    'parentSpecId' => (int)$aDimension['id'],
                    'specName'     => self::NO_VARIATION_SPEC_NAME,
                ));
            }
        }
        return array();
    }

    /**
     * Route raw (parentSpecId, value) pairs to Temu specDetails entries.
     *
     * The placement is decided by the spec's control TYPE from variation_details — the reliable
     * signal:
     *   - 'select'                 → preset-only spec         → specId
     *   - 'text' / 'selectAndText' → custom value is expected → specName
     * For a missing/unknown type it falls back to preset-list membership. A custom value sent as
     * `specId` is what triggers Temu errorCode 150010076; `specName` is always accepted for custom
     * values.
     *
     * When a dimension is not present in $aVariationDetails (details unavailable), the value keeps
     * the legacy `specId` placement, so the central API stays the single backstop and no
     * regression is introduced.
     *
     * @param array $aRawSpecs list of array('parentSpecId' => int, 'value' => mixed)
     * @param array $aVariationDetails category variation_details (each: id, type, specList[])
     * @return array specDetails entries (each array('parentSpecId'=>int, 'specId'|'specName'=>mixed))
     */
    public static function routeSpecDetails(array $aRawSpecs, array $aVariationDetails) {
        // Index parentSpecId => array('type' => controlType, 'presets' => array(specId(str) => true)).
        // The control type is the reliable signal for specId vs specName; the preset list is only
        // used as a fallback when the type is missing.
        $aDimsById = array();
        foreach ($aVariationDetails as $aDimension) {
            if (!isset($aDimension['id'])) {
                continue;
            }
            $iId = (int)$aDimension['id'];
            $aPresets = array();
            if (!empty($aDimension['specList']) && is_array($aDimension['specList'])) {
                foreach ($aDimension['specList'] as $aSpec) {
                    if (isset($aSpec['specId'])) {
                        $aPresets[(string)$aSpec['specId']] = true;
                    }
                }
            }
            $aDimsById[$iId] = array(
                'type'    => isset($aDimension['type']) ? strtolower((string)$aDimension['type']) : '',
                'presets' => $aPresets,
            );
        }

        $aSpecDetails = array();
        foreach ($aRawSpecs as $aRaw) {
            $iParent = (int)$aRaw['parentSpecId'];
            $mValue = $aRaw['value'];

            if (!isset($aDimsById[$iParent])) {
                // Unknown dimension (no category data) → keep legacy specId placement; the central
                // API stays the backstop.
                $aSpecDetails[] = array('parentSpecId' => $iParent, 'specId' => $mValue);
                continue;
            }

            $sType = $aDimsById[$iParent]['type'];
            if ($sType === 'select') {
                // Preset-only spec → the value is a preset value id.
                $aSpecDetails[] = array('parentSpecId' => $iParent, 'specId' => $mValue);
            } elseif ($sType === 'text' || $sType === 'selectandtext') {
                // Custom-capable spec → the value is a custom value; Temu expects specName.
                $aSpecDetails[] = array('parentSpecId' => $iParent, 'specName' => (string)$mValue);
            } elseif (isset($aDimsById[$iParent]['presets'][(string)$mValue])) {
                // Unknown/missing control type → fall back to preset-list membership.
                $aSpecDetails[] = array('parentSpecId' => $iParent, 'specId' => $mValue);
            } else {
                $aSpecDetails[] = array('parentSpecId' => $iParent, 'specName' => (string)$mValue);
            }
        }
        return $aSpecDetails;
    }

    /**
     * Load the current product's category variation_details for spec routing.
     *
     * Fully guarded: any failure (missing category, unavailable AM instance, transport error)
     * returns an empty array, which makes routeSpecDetails() fall back to the legacy specId
     * behaviour. getCategoryDetails() is request-cached, so this adds at most one cached lookup
     * per category during AddItems.
     *
     * @return array variation_details (possibly empty)
     */
    protected function loadVariationDetailsForRouting() {
        try {
            $sCatId = $this->getField('primarycategory', 'value');
            if (empty($sCatId)) {
                return array();
            }
            $oAmCommon = MLFormHelper::getPrepareAMCommonInstance();
            if (!is_object($oAmCommon) || !method_exists($oAmCommon, 'getCategoryDetails')) {
                return array();
            }
            $aDetails = $oAmCommon->getCategoryDetails($sCatId);
            if (isset($aDetails['DATA']['variation_details']) && is_array($aDetails['DATA']['variation_details'])) {
                return $aDetails['DATA']['variation_details'];
            }
        } catch (Exception $e) {
            // Best-effort only; the central API enforces the same rule as the backstop.
        }
        return array();
    }
}
