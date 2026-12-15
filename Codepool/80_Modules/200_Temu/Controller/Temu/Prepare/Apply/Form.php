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

MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract');

class ML_Temu_Controller_Temu_Prepare_Apply_Form extends ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract {

    /** @var ML_Temu_Helper_Model_Table_Temu_PrepareData $oPrepareHelper */
    protected $oPrepareHelper = null;

    /**
     * @var array Store verification errors to share between functions
     */
    protected $verificationErrors = array();

    protected $categoryIndependentAttributes = 'category_independent_attributes';

    /**
     * Reserved ShopVariation key for "product has no variation" (see View/widget/form/type/variations.php)
     */
    const NO_VARIATION_KEY = 'variation_dim_none';

    /**
     * What the current attribute-matching save request writes, read before
     * premergeShopVariationBatchRequest() mixes the stored matching into the payload:
     * 'flag' = the "no variation" flag, 'dimension' = a real variation dimension, null = neither.
     *
     * @var string|null
     */
    private $sNoVariationSaveTarget = null;

    /**
     * The shared prepare flow processes selections in pages of iPrepareProductsLimit
     * (default 5) and builds the VerifyAddItems/AddItems variant list from the
     * current page only. Selection rows are VARIANTS, so a product whose variant
     * count exceeds the page size loses the surplus variants from the request
     * (e.g. a 6-variant product uploaded with only 5). Raising the page size to
     * the maximum variant count Temu accepts makes every variant of a master fit
     * into one page — without affecting the shared abstract used by other
     * marketplaces.
     *
     * The shop-level iMaxVariantCount defaults to PHP_INT_MAX (only Cdiscount
     * overrides it), so it must be capped: an uncapped max() disables paging
     * entirely and a bulk prepare of many masters (this form extends the
     * multi-select ProductList selection) would process the whole selection in a
     * single recursive-ajax request — timeout risk. Temu allows at most 500 SKUs
     * per product (see Prepare/20_Variations.php), so 500 is sufficient for any
     * uploadable master; a lower cap would silently re-introduce the lost-variant
     * bug for masters between the cap and 500 variants.
     */
    const PREPARE_PAGE_VARIANT_CAP = 500;

    public function __construct() {
        $iMaxVariantCount = (int)MLSetting::gi()->get('iMaxVariantCount');
        $this->iPrepareProductsLimit = max(
            $this->iPrepareProductsLimit,
            min($iMaxVariantCount, self::PREPARE_PAGE_VARIANT_CAP),
            50
        );

        parent::__construct();

        // Load React bundle and styles for Temu variations
        MLSettingRegistry::gi()->addJs(array(
            'react/dist/magnalister-variations.umd.js',
            'magnalister.react.variations.host.js',
            'magnalister.temu.variations.validation.js'
        ));
        MLSettingRegistry::gi()->addCss(array('react/dist/style.css'));

        // The shared React save bridge flushes every mounted instance (variation and
        // category-independent group) before the form submits.
        MLSettingRegistry::gi()->addJs(array('magnalister.react.prepareform.recursive.ajax.js'));
    }

    public function callAjaxGetCategories() {
        $tableName = 'magnalister_'.MLModule::gi()->getMarketPlaceName().'_categories_marketplace';
        $sSearch = MLRequest::gi()->data('categoryfilterSearch');
        $aFinalCategories = array();

        // Build optimized query - only select needed columns, filter at SQL level
        $sql = "SELECT CategoryID, CategoryName FROM $tableName WHERE LeafCategory = 1 AND AvailableStatus = 0";
        if (!empty($sSearch)) {
            $sql .= " AND CategoryName LIKE '%" . MLDatabase::getDbInstance()->escape($sSearch) . "%'";
        }

        $results = MLDatabase::getDbInstance()->fetchArray($sql);

        foreach ($results as $aCategory) {
            $aFinalCategories[] = array(
                'id' => $aCategory['CategoryID'],
                'text' => html_entity_decode($aCategory['CategoryName'], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8'),
            );
        }

        // Search is already filtered in SQL query above

        // Pagination
        $iLength = 50;
        $iPageLength = (int)MLRequest::gi()->data('categoryfilterPage') * $iLength;
        $iOffset = (($iPageLength) - $iLength);

        // response
        MLSetting::gi()->add('aAjax', array(
            'results' => array_slice($aFinalCategories, $iOffset, $iLength),
            'pagination' => array(
                'more' => (count($aFinalCategories) > $iPageLength) ? true : false,
            )
        ));

        return $this;
    }

    public function callAjaxGetBrands() {
        $aNewArray = array();
        $brands = array();
        $aFinalBrands = array();
        $excludeAuto = MLRequest::gi()->data('brandmatchingExcludeAuto');
        $sCustomIdentifier = MLRequest::gi()->data('brandmatchingCustomIdentifier');
        $sMPAttributeCode = MLRequest::gi()->data('brandmatchingMpAttributeCode');
//        if (MLRequest::gi()->data('brandmatching') == 'PreloadBrandCache') {
//            $this->getCategoryIndependentAttributes();
//        }

        //get shop brands
        $matchingValue = MLRequest::gi()->data('brandmatchingShopMatchingValue');
        if (MLRequest::gi()->data('brandmatching') == 'GetBrands' && $matchingValue != '') {
            $sVariationValue = MLRequest::gi()->data('brandmatchingVariationValue');
            $sAttributeCode = $matchingValue;
            $aShopAttributes = $this->getShopAttributeDetails($sAttributeCode);
            $brands = $aShopAttributes['values'];
            $aMatchedAttributes = $this->getAttributeValues($sVariationValue, $sCustomIdentifier, $sMPAttributeCode);
            if (is_array($aMatchedAttributes)) {
                foreach ($aMatchedAttributes as $aValue) {
                    if (isset($aValue['Shop']['Key']) && !is_array($aValue['Shop']['Key'])) {
                        unset($brands[$aValue['Shop']['Key']]);
                    }
                }
            }
            $aNewArray = array(
                'all' => MLI18n::gi()->get('form_type_matching_select_all'),
            );
        }

        //get marketplace brands
        if (MLRequest::gi()->data('brandmatching') == 'GetBrands' && $matchingValue == '') {
            $results = $this->getCategoryIndependentAttributes();
            $brands = $results['DATA']['attributes'][current(unpack('H*', 'Brand'))]['values'];
            //exclude auto match options
            if(!$excludeAuto) {
                $aNewArray = array(
                    'auto' => MLI18n::gi()->get('form_type_matching_select_auto'),
                    'reset' => MLI18n::gi()->get('form_type_matching_select_reset'),
                );
            }
        }

        if (!empty($brands)) {
            $brands = $aNewArray + $brands;
            //exclude auto match options
            if (!$excludeAuto) {
                $aFinalBrands = [['text' => MLI18n::gi()->get('temu_config_matching_options')], ['text' => MLI18n::gi()->get('temu_config_matching_shop_values')]];
            } else {
                $aFinalBrands = [['text' => MLI18n::gi()->get('temu_config_matching_shop_values')]];
            }
            if (MLRequest::gi()->data('brandmatching') == 'GetBrands' && $matchingValue == '') {
                //exclude auto match options
                if (!$excludeAuto) {
                    $aFinalBrands = [['text' => MLI18n::gi()->get('temu_config_matching_options')], ['text' => MLI18n::gi()->get('temu_config_matching_temu_values')]];
                } else {
                    $aFinalBrands = [['text' => MLI18n::gi()->get('temu_config_matching_temu_values')]];
                }
            }

            foreach ($brands as $id => $text) {
                if (in_array($id, ['all', 'auto', 'reset'])) {
                    $aFinalBrands[0]['children'][] = array(
                        'id' => $id,
                        'text' => $text
                    );
                } else {
                    $aFinalBrands[1]['children'][] = array(
                        'id' => $id,
                        'text' => $text
                    );
                }
            }

            $sSearch = MLRequest::gi()->data('brandmatchingSearch');
            if (!empty($sSearch)) {
                foreach ($aFinalBrands[1]['children'] as $sKey => $aBrand) {
                    if (stripos($aBrand['text'], $sSearch) === false) {
                        unset($aFinalBrands[1]['children'][$sKey]);
                    }
                }
            }

            // Pagination
            $iLength = 50;
            $iPageLength = (int)MLRequest::gi()->data('brandmatchingPage') * $iLength;
            $iOffset = (($iPageLength) - $iLength);
            $aBrandCount = count($aFinalBrands[1]['children']);
            $aFinalBrands[1]['children'] = array_slice($aFinalBrands[1]['children'], $iOffset, $iLength);

            if((int)MLRequest::gi()->data('brandmatchingPage') !== 1) {
                $aBrandPage = [['text' => MLI18n::gi()->get('temu_config_matching_temu_values')]];
                $aBrandPage[0]['children'] = $aFinalBrands[1]['children'];

                $aFinalBrands = $aBrandPage;
            }

            // response
            MLSetting::gi()->add('aAjax', array(
                'validation' => $this->getErrorValue('category_independent_attributes', $sCustomIdentifier, $sMPAttributeCode),
                'results' => $aFinalBrands,
                'pagination' => array(
                    'more' => ($aBrandCount > $iPageLength) ? true : false,
                )
            ));
        }

        return $this;
    }

    public function callAjaxRefreshBrands() {
        $this->getCategoryIndependentAttributes(false, true);
    }

    public function getCategoryIndependentAttributes($getAllAttributes = false, $forceRefresh = false) {
        $request = array(
            'ACTION' => 'GetCategoryIndependentAttributes',
        );
        if ($forceRefresh) {
            $request['DATA'] = array(
                'ForceUpdate' => true,
            );
        }

        $aCategoryDetails = MagnaConnector::gi()->submitRequestCached($request, 86400, $forceRefresh);

        if (MLModule::gi()->isNeededPackingAttrinuteName()) {
            $aCodedKeys = array();
            foreach ($aCategoryDetails['DATA']['attributes'] as $aCategoryDetail) {
                if (!$getAllAttributes && !$this->oProduct instanceof ML_Shop_Model_Product_Abstract && !$aCategoryDetail['multi']) {
                    continue;
                }
                $aCodedKeys[current(unpack('H*', $aCategoryDetail['name']))] = $aCategoryDetail;
            }

            $aCategoryDetails['DATA']['attributes'] = $aCodedKeys;
        }
        return $aCategoryDetails;
    }

    public function getMPCategoryIndependentAttributes($sVariationValue) {
        if ($this->aMPAttributes !== null) {
            return $this->aMPAttributes;
        }

        $aValues = $this->getCategoryIndependentAttributes(true);
        $result = array();
        if ($aValues && !empty($aValues['DATA']['attributes'])) {
            foreach ($aValues['DATA']['attributes'] as $key => $value) {
                $result[$key] = array(
                    'value' => $value['title'],
                    'required' => isset($value['mandatory']) ? $value['mandatory'] : true,
                    'changed' => isset($value['changed']) ? $value['changed'] : null,
                    'desc' => isset($value['desc']) ? $value['desc'] : '',
                    'help' => isset($value['help']) ? $value['help'] : null,
                    'values' => !empty($value['values']) ? $value['values'] : array(),
                    'dataType' => !empty($value['type']) ? $value['type'] : 'text',
                    'isbrand' => $value['name'] === 'Brand' ? 1 : 0,
                );
                // Parent-child fields (e.g. "Province of origin – China" under "Country of Origin"),
                // the same React uses for category attributes.
                foreach (array('refPid', 'childAttributes', 'parentRefPid', 'triggerVid', 'groupId') as $sField) {
                    if (isset($value[$sField])) {
                        $result[$key][$sField] = $value[$sField];
                    }
                }
            }
        }
        unset($aValues); // Free API response memory early

        $aResultFromDB = $this->getPreparedData($sVariationValue, '');

        if (!is_array($aResultFromDB)) {
            $aResultFromDB = $this->getAttributesFromDB($sVariationValue);
        }

        if ($this->getNumberOfMaxAdditionalAttributes() > 0) {
            $additionalAttributes = array();
            $newAdditionalAttributeIndex = 0;
            $positionOfIndexInAdditionalAttribute = 2;

            if (!empty($aResultFromDB)) {
                foreach ($aResultFromDB as $key => $value) {
                    if (strpos($key, 'additional_attribute_') === 0) {
                        $additionalAttributes[$key] = $value;
                        $additionalAttributeIndex = explode('_', $key);
                        $additionalAttributeIndex = (int)$additionalAttributeIndex[$positionOfIndexInAdditionalAttribute];
                        $newAdditionalAttributeIndex = ($newAdditionalAttributeIndex > $additionalAttributeIndex) ?
                            $newAdditionalAttributeIndex + 1 : $additionalAttributeIndex + 1;
                    }
                }
            }

            $additionalAttributes['additional_attribute_'.$newAdditionalAttributeIndex] = array();

            foreach ($additionalAttributes as $attributeKey => $attributeValue) {
                $result[$attributeKey] = array(
                    'value' => self::getMessage('_prepare_variations_additional_attribute_label'),
                    'custom' => true,
                    'required' => false,
                );
            }
        }

        $this->detectChanges($result, $sVariationValue);

        return $result;
    }

    protected function getMPAttributeValues($sCategoryId, $sMpAttributeCode, $sAttributeCode = false)
    {
        if ($sCategoryId === $this->categoryIndependentAttributes) {
            $response = $this->getCategoryIndependentAttributes(true);
        } else {
            $response = $this->callGetCategoryDetails($sCategoryId);
        }

        $fromMP = false;
        $aValues = array();

        if (isset($response['DATA']['attributes'])) {
            foreach ($response['DATA']['attributes'] as $key => $attribute) {
                if ($key === $sMpAttributeCode && !empty($attribute['values'])) {
                    $aValues = $attribute['values'];
                    $fromMP = true;
                    break;
                }
            }
        }

        // Also check variation_details for variation_dim_* attributes
        if (empty($aValues) && strpos($sMpAttributeCode, 'variation_dim_') === 0 && !empty($response['DATA']['variation_details'])) {
            $sDimensionId = substr($sMpAttributeCode, strlen('variation_dim_'));
            foreach ($response['DATA']['variation_details'] as $aDimension) {
                if ((string)$aDimension['id'] === $sDimensionId && !empty($aDimension['specList'])) {
                    foreach ($aDimension['specList'] as $aSpec) {
                        $aValues[(string)$aSpec['specId']] = $aSpec['specName'];
                    }
                    $fromMP = true;
                    break;
                }
            }
        }

        if (empty($aValues) && $sAttributeCode) {
            $shopValues = $this->getShopAttributeValues($sAttributeCode);
            foreach ($shopValues as $value) {
                $aValues[$value] = $value;
            }
        }

        return array(
            'values' => $aValues,
            'from_mp' => $fromMP
        );
    }

    /**
     * Checks for each attribute whether it is prepared differently in Attributes Matching tab,
     * and if so, marks it Modified.
     * Arrays cannot be compared directly because values could be in different order (with different numeric keys).
     *
     * @param $result
     * @param $sIdentifier
     */
    protected function detectChanges(&$result, $sIdentifier) {
        // similar validation exists in ML_Productlist_Model_ProductList_Abstract::isPreparedDifferently
        $globalMatching = MLDatabase::getVariantMatchingTableInstance()->getMatchedVariations($sIdentifier, $this->getCustomIdentifier());

        $sShopVariationField = $sIdentifier === $this->categoryIndependentAttributes ?
            MLDatabase::getPrepareTableInstance()->getCategoryIndependentShopVariationFieldName() :
            MLDatabase::getPrepareTableInstance()->getShopVariationFieldName();

        $oPrepareTable = MLDatabase::getPrepareTableInstance();
        $sProductId = $this->getProductId();

        $oPrepareTable->set($oPrepareTable->getProductIdFieldName(), $sProductId);

        if ($sIdentifier !== $this->categoryIndependentAttributes) {
            $productMatching = $oPrepareTable
                ->set($oPrepareTable->getPrimaryCategoryFieldName(), $sIdentifier)
                ->get($sShopVariationField);
        } else {
            $productMatching = $oPrepareTable->get($sShopVariationField);
        }

        if (is_array($globalMatching)) {
            foreach ($globalMatching as $attributeCode => $attributeSettings) {
                // If attribute is deleted on MP do not detect changes for that attribute at all since whole attribute is missing!
                if (!isset($result[$attributeCode])) {
                    continue;
                }

                // attribute is matched globally but not on product
                if ($productMatching !== 'null' && $productMatching !== null && empty($productMatching[$attributeCode])) {
                    $result[$attributeCode]['modified'] = true;
                    continue;
                }

                if (empty($productMatching)) {
                    continue;
                }

                $productAttrs = $productMatching[$attributeCode];

                if (!array_key_exists('Values', $productAttrs) || !array_key_exists('Values', $attributeSettings)) {
                    continue;
                }

                if (!is_array($productAttrs['Values']) || !is_array($attributeSettings['Values'])) {
                    $result[$attributeCode]['modified'] = $productAttrs != $attributeSettings;
                    continue;
                }

                $productAttrsValues = $productAttrs['Values'];
                $attributeSettingsValues = $attributeSettings['Values'];
                unset($productAttrs['Values']);
                unset($attributeSettings['Values']);

                // first compare without values (optimization)
                $allValuesMatched = count($productAttrsValues) === count($attributeSettingsValues);
                if ($productAttrs['Code'] == $attributeSettings['Code'] && $allValuesMatched) {
                    // compare values
                    // values could be in different order so we need to iterate through array and check one by one
                    foreach ($productAttrsValues as $attribute) {
                        // Since $productAttrsValues can be array of (string) values, we must check for existence of Info to
                        // avoid Fatal error: Cannot unset string offsets
                        if (!empty($attribute['Marketplace']['Info'])) {
                            unset($attribute['Marketplace']['Info']);
                        }

                        $found = false;
                        foreach ($attributeSettingsValues as $value) {
                            if (!empty($value['Marketplace']['Info'])) {
                                unset($value['Marketplace']['Info']);
                            }

                            if ($attribute == $value) {
                                $found = true;
                                break;
                            }
                        }

                        if (!$found) {
                            $allValuesMatched = false;
                            break;
                        }
                    }
                }

                $result[$attributeCode]['modified'] = !$allValuesMatched;
            }
        }
    }

    /**
     * @param $sIdentifier
     * @param $sCustomIdentifier
     * @return mixed
     */
    protected function getPreparedData($sIdentifier, $sCustomIdentifier)
    {
        if ($sIdentifier !== $this->categoryIndependentAttributes) {

            $sProductId = $this->getProductId();

            $oPrepareTable = MLDatabase::getPrepareTableInstance();
            $sPrimaryCategory = $this->oPrepareList->get($oPrepareTable->getPrimaryCategoryFieldName());

            $sPrimaryCategoryValue = isset($sPrimaryCategory['['.$sProductId.']'])
                ? $sPrimaryCategory['['.$sProductId.']'] : reset($sPrimaryCategory);

            if (!empty($sPrimaryCategory)) {
                if ($sPrimaryCategoryValue === $sIdentifier) {
                    $aValue = $this->getPreparedShopVariationForList($this->oPrepareList);
                }
            }
        } else {
            $aValue = $this->getPreparedShopVariationForList($this->oPrepareList, true);
        }

        if (!isset($aValue)) {
            $aValue = $this->getAttributesFromDB($sIdentifier, $sCustomIdentifier);
        }

        return $aValue;
    }

    /**
     * Temu override: Skip attribute matching loop (React handles it)
     *
     * This override replaces the parent's full triggerBeforeFinalizePrepareAction method.
     * Instead of processing the entire attribute matching loop,
     * we only execute the general logic methods.
     *
     * Attribute matching is now handled entirely by the React component (AmazonVariations.tsx)
     * which saves data via AJAX (reactActionSaveAttributeMatching in base class).
     */
    protected function triggerBeforeFinalizePrepareAction() {
            $aActions = $this->getRequest($this->sActionPrefix);
            $savePrepare = $aActions['prepareaction'] === '1';
            $this->oPrepareList->set('preparetype', $this->getSelectionNameValue());
            $this->setPreparedStatus(true);

            // Step 1: Check for prepare errors (general logic)
            if ($this->processPrepareErrorsCheck($savePrepare)) {
                return false;
            }

            $aMatching = $this->getRequestField();

            // Step 2: Process variation theme data (general logic)
            $variationThemeData = $this->processVariationThemeData($aMatching);
            $submittedVariationThemeCode = $variationThemeData['submittedVariationThemeCode'];

            // Step 3: Validate category identifier (general logic)
            $sIdentifier = $this->validateAndGetCategoryIdentifier($aMatching);
            if ($sIdentifier === false) {
                return false;
            }

            $sCustomIdentifier = $this->getCustomIdentifier();

            // Temu-specific: React component handles all attribute matching
            // We skip the entire attribute matching loop from base class
            // and instead only process general validations

            $aErrors = array();

            // Step 4: Process general validations (general logic)
            $this->processGeneralValidations(
                $savePrepare,
                0, // numberOfMatchedAdditionalAttributes - not applicable for React-based matching
                $this->getNumberOfMaxAdditionalAttributes(),
                $submittedVariationThemeCode,
                $aErrors
            );

            // Step 5: Finalize preparation (general logic)
            // Note: We pass null for $oVariantMatching to skip saveToAttributesMatchingTable
            // because React already saved via AJAX
            $blReturn = $this->finalizePreparation(
                $savePrepare,
                $aErrors,
                null, // Don't save to AttributesMatchingTable - React handles saves
                $sIdentifier,
                $sCustomIdentifier,
                $aMatching
            );

            // Step 6: Temu API verification (after save, before allowing upload)
            $category = $this->getField('variationgroups.value', 'value');
            if ($category !== 'none') {
                $this->oPrepareList->save();
                $oService = $this->verifyItemByMarketplace();
                $hasVerificationError = $oService->haveError();
                $blReturn = $blReturn && !$hasVerificationError;
                if ($blReturn && $savePrepare) {
                    $message = MLI18n::gi()->{'prepareSavedSuccess'};
                    $uploadUrl = $this->getCurrentUrl();
                    $uploadUrl = str_replace('_prepare_apply_form', '_checkin', $uploadUrl);
                    $messageWithLink = str_replace('{#link#}', $uploadUrl, $message);
                    MLMessage::gi()->addSuccess($messageWithLink, '', false);
                }
            } else {
                $this->setPreparedStatus(false);
            }

        return $blReturn;
    }

    protected function verifyItemByMarketplace() {
        $oService = parent::verifyItemByMarketplace();
        $verifyResponse = $oService->getResponse();
        if (isset($verifyResponse['ERRORS'])) {
            $this->verificationErrors = $verifyResponse['ERRORS'];
        } else {
            $this->verificationErrors = array();
        }
        if (!empty($verifyResponse['DATA']['ComplianceFieldsAdded'])) {
            $sCategory = $this->getField('variationgroups.value', 'value');
            MLFormHelper::getPrepareAMCommonInstance()->flagCategoryDetailsRefresh($sCategory);
        }
        return $oService;
    }

    /**
     * Override: Strip attribute values to reduce memory usage.
     * React fetches values on demand via reactActionGetShopAttributeValues AJAX.
     *
     * @param string $sVariationValue
     * @return array
     */
    public function getMPVariationAttributes($sVariationValue) {
        $aResult = parent::getMPVariationAttributes($sVariationValue);

        // Enrich category attributes with parent-child metadata from API response
        $this->enrichWithParentChildMetadata($aResult, $sVariationValue);

        // Append variation dimensions from variation_details
        $aCategoryDetails = $this->callGetCategoryDetails($sVariationValue);
        if (!empty($aCategoryDetails['DATA']['variation_details'])) {
            foreach ($aCategoryDetails['DATA']['variation_details'] as $aDimension) {
                $sKey = 'variation_dim_' . $aDimension['id'];
                $aValues = array();
                if (!empty($aDimension['specList'])) {
                    foreach ($aDimension['specList'] as $aSpec) {
                        $aValues[(string)$aSpec['specId']] = $aSpec['specName'];
                    }
                }
                $aResult[$sKey] = array(
                    'value'    => $aDimension['name'],
                    'required' => !empty($aDimension['required']),
                    'dataType' => !empty($aDimension['type']) ? $aDimension['type'] : 'text',
                    'values'   => $aValues,
                    'section'  => 'variation',
                );
            }
        }

        return $aResult;
    }

    /**
     * @see ML_Temu_Controller_Temu_Prepare_Variations::enrichWithParentChildMetadata
     */
    protected function enrichWithParentChildMetadata(&$aResult, $sVariationValue) {
        $aCategoryDetails = $this->callGetCategoryDetails($sVariationValue);
        if (empty($aCategoryDetails['DATA']['attributes'])) {
            return;
        }

        $aParentChildFields = array('refPid', 'childAttributes', 'parentRefPid', 'triggerVid', 'groupId');

        foreach ($aCategoryDetails['DATA']['attributes'] as $sKey => $aApiAttr) {
            if (!isset($aResult[$sKey])) {
                continue;
            }
            foreach ($aParentChildFields as $sField) {
                if (isset($aApiAttr[$sField])) {
                    $aResult[$sKey][$sField] = $aApiAttr[$sField];
                }
            }
        }
    }

    protected function autoMatch($categoryId, $sMpAttributeCode, &$aAttributes)
    {
        $aMPAttributeValues = $this->getMPAttributeValues($categoryId, $sMpAttributeCode, $aAttributes['Code']);
        $sInfo = self::getMessage('_prepare_variations_auto_matched');
        $blFound = false;
        if ($aAttributes['Values']['0']['Shop']['Key'] === 'all') {
            $newValue = array();
            $i = 0;
            foreach ($this->getShopAttributeValues($aAttributes['Code']) as $keyAttribute => $valueAttribute) {
                $blFoundInMP = false;
                foreach ($aMPAttributeValues['values'] as $key => $value) {
                    if (strcasecmp($valueAttribute, $value) == 0) {
                        $newValue[$i]['Shop']['Key'] = $keyAttribute;
                        $newValue[$i]['Shop']['Value'] = $valueAttribute;
                        $newValue[$i]['Marketplace']['Key'] = $key;
                        $newValue[$i]['Marketplace']['Value'] = $key;
                        // $value can be array if it is multi value, so that`s why this is checked
                        // and converted to string if it is. That is done because this information will be displayed in matched
                        // table.
                        $newValue[$i]['Marketplace']['Info'] = (is_array($value) ? implode(', ', $value) : $value) . $sInfo;
                        $blFound = $blFoundInMP = true;
                        $i++;
                        break;
                    }
                }
            }

            $aAttributes['Values'] = $newValue;
        } else {
            foreach ($aMPAttributeValues['values'] as $key => $value) {
                if (strcasecmp($aAttributes['Values']['0']['Shop']['Value'], $value) == 0) {
                    $aAttributes['Values']['0']['Marketplace']['Key'] = $key;
                    $aAttributes['Values']['0']['Marketplace']['Value'] = $key;
                    // $value can be array if it is multi value, so that`s why this is checked
                    // and converted to string if it is. That is done because this information will be displayed in matched
                    // table.
                    $aAttributes['Values']['0']['Marketplace']['Info'] =
                        (is_array($value) ? implode(', ', $value) : $value) . $sInfo;
                    $blFound = true;
                    break;
                }
            }
        }

        if (!$blFound) {
            MLMessage::gi()->addWarn(MLI18n::gi()->temu_prepare_match_notice_not_all_auto_matched, null, false);
            unset($aAttributes['Values']['0']);
        }

        $this->checkNewMatchedCombination($aAttributes['Values']);
    }

    /**
     * ShopVariation in new approach will be saved via AJAX and React.
     * We DON'T need to load/set it here because Prepare.php save() already handles TextId preservation.
     *
     * @param array $shopVariation Parameter from request (empty since React already saved)
     * @param string $category
     */
    protected function saveShopVariationAndPrimaryCategory($shopVariation, $category)
    {
        if ($category !== $this->categoryIndependentAttributes) {
            $oPrepareTable = MLDatabase::getPrepareTableInstance();
            $this->oPrepareList->set($oPrepareTable->getPrimaryCategoryFieldName(), $category);
        }
    }

    /**
     * Remove child attributes orphaned by the current parent selection from the
     * merged ShopVariation before it is persisted.
     *
     * Temu category attributes form a parent → child hierarchy: a parent value
     * (e.g. Lining Ingredients = Polyester) triggers a child (its "Component
     * proportion" free-text). When the parent value is changed or removed the
     * previously-saved child no longer applies, yet the non-destructive save merge
     * keeps it, so it lingers in the stored record (and older records may even hold
     * children under a superseded synthetic attribute-id format). This drops every
     * stored child that is not visible for the parent's current selection.
     *
     * Only runs for category attributes (the category-independent group has no
     * hierarchy). The parent-child metadata is (re)loaded from GetCategoryDetails
     * (cached). Fail-open: on the CI group, a missing category id, an API error, or
     * a category with no hierarchy the attributes are returned unchanged.
     *
     * @param array  $aShopVariation Merged attribute matching keyed by hex name.
     * @param string $sMainCategory  Prepared marketplace category id.
     * @return array
     */
    protected function pruneStaleChildAttributes($aShopVariation, $sMainCategory)
    {
        // Runs right before every save persists the merged ShopVariation
        $aShopVariation = $this->applyNoVariationExclusivity($aShopVariation);

        if (!is_array($aShopVariation) || empty($aShopVariation)
            || $sMainCategory === null || $sMainCategory === ''
            || $sMainCategory === $this->categoryIndependentAttributes) {
            return $aShopVariation;
        }

        try {
            $blPurge = MLFormHelper::getPrepareAMCommonInstance()->consumeCategoryDetailsRefresh($sMainCategory);
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetCategoryDetails',
                'DATA' => array('CategoryID' => $sMainCategory),
            ), 60, $blPurge);
        } catch (MagnaException $e) {
            return $aShopVariation;
        }

        if (!isset($aResponse['STATUS']) || $aResponse['STATUS'] !== 'SUCCESS'
            || empty($aResponse['DATA']['attributes']) || !is_array($aResponse['DATA']['attributes'])) {
            return $aShopVariation;
        }

        MLFilesystem::gi()->loadClass('Temu_Helper_Model_ParentChildVisibility');
        if (!class_exists('ML_Temu_Helper_Model_ParentChildVisibility', false)) {
            return $aShopVariation;
        }

        return ML_Temu_Helper_Model_ParentChildVisibility::filterStaleChildren(
            $aShopVariation,
            $aResponse['DATA']['attributes']
        );
    }

    /**
     * Override renderAjax to intercept category-independent attribute saves.
     *
     * The abstract's private methods (processFirstProduct, batchUpdateRemainingProducts, etc.)
     * hardcode 'ShopVariation'/'ShopVariationId' field names and always set PrimaryCategory.
     * For category-independent attributes we need:
     * - CategoryIndependentShopVariation / CategoryIndependentShopVariationId
     * - ReferenceFieldName = 'categoryindependentshopvariation'
     * - PrimaryCategory must NOT be overwritten
     */
    public function renderAjax() {
        $action = MLRequest::gi()->data('action');
        $sVariationGroup = MLRequest::gi()->data('variationGroup');
        $bIsSaveAction = in_array($action, array('saveAttributeMatching', 'saveAttributeMatchingBatch'));

        // BUG-004 (Temu-isolated fix — do NOT move to the shared abstract, it is used by
        // every marketplace): all attribute-matching saves (category-independent, variation
        // and category) write into a single per-product prepare record that TWO React
        // instances update concurrently. Serialize those writes with a per-product MySQL
        // named lock and MERGE batch payloads, so one instance's save can never overwrite
        // the other's attributes (lost update). The lock auto-releases when the request ends
        // (the CI handlers and parent::renderAjax() both terminate via MagnalisterFunctions::stop()).
        $iMpId = null;
        $sFirstProductId = null;
        $sLock = null;
        if ($bIsSaveAction) {
            $iMpId = MLModule::gi()->getMarketPlaceId();
            $aSelected = $this->oSelectList->getQueryObject()->getResult();
            if (!empty($aSelected)) {
                $aFirst = reset($aSelected);
                $sFirstProductId = isset($aFirst['pID']) ? $aFirst['pID'] : null;
            }
            $sLock = $this->acquireShopVariationLock($iMpId, $sFirstProductId);
            $this->sNoVariationSaveTarget = $this->detectNoVariationSaveTarget($action);
        }

        if ($sVariationGroup === $this->categoryIndependentAttributes && $bIsSaveAction) {
            try {
                header('Access-Control-Allow-Origin: *');
                header('Content-type: application/json');
                header('Cache-Control: no-cache, must-revalidate');

                if ($action === 'saveAttributeMatching') {
                    $response = $this->saveCategoryIndependentAttribute();
                } else {
                    $response = $this->saveCategoryIndependentAttributeBatch();
                }
            } catch (\Exception $ex) {
                $response = array(
                    'success' => false,
                    'error' => array($ex->getMessage(), $ex->getFile().':'.$ex->getLine(), $ex->getTraceAsString())
                );
            }
            $response = $this->addAjaxDebugBar($response);
            $this->releaseShopVariationLock($sLock);
            echo json_encode($response);
            MagnalisterFunctions::stop();
        } else {
            // Variation + category attributes share the ShopVariation blob. For batch saves the
            // abstract OVERWRITES ShopVariation with the incoming payload; pre-merge the incoming
            // attributes into the persisted blob first so that overwrite becomes a lossless
            // full-set write. Single saves already read-modify-write in the abstract; the lock
            // above serializes both against the concurrent instance.
            if ($bIsSaveAction && $action === 'saveAttributeMatchingBatch' && !empty($sFirstProductId)) {
                $this->premergeShopVariationBatchRequest($iMpId, $sFirstProductId);
            }
            parent::renderAjax();
            // Save actions terminate inside parent::renderAjax() (lock auto-releases on connection
            // close); release explicitly for any non-terminating path.
            $this->releaseShopVariationLock($sLock);
        }
    }

    /**
     * Find out whether this save writes the "no variation" flag or a real variation dimension.
     *
     * Must run before premergeShopVariationBatchRequest(): afterwards a batch payload also
     * holds every stored key and no longer tells what the merchant actually sent.
     *
     * @param string $sAction saveAttributeMatching | saveAttributeMatchingBatch
     * @return string|null 'flag', 'dimension' or null
     */
    private function detectNoVariationSaveTarget($sAction) {
        if ($sAction === 'saveAttributeMatching') {
            if (MLRequest::gi()->data('actionType') === 'delete') {
                return null;
            }
            $aKeys = array((string)MLRequest::gi()->data('attributeKey'));
        } else {
            $aIncoming = json_decode((string)MLRequest::gi()->data('attributesData'), true);
            $aKeys = is_array($aIncoming) ? array_keys($aIncoming) : array();
        }

        $sTarget = null;
        foreach ($aKeys as $sKey) {
            $sKey = (string)$sKey;
            if ($sKey === self::NO_VARIATION_KEY) {
                $sTarget = 'flag';
            } elseif (strpos($sKey, 'variation_dim_') === 0) {
                // A real dimension wins: the merchant picked a variation after all
                return 'dimension';
            }
        }
        return $sTarget;
    }

    /**
     * "Product has no variation" and a real variation dimension exclude each other.
     *
     * A save only merges into the stored ShopVariation, so without this the flag survives a
     * category change: the next dimension saved in the new category lands next to the old
     * flag, and on reload (and at upload) the flag wins and hides that dimension.
     *
     * @param array $aShopVariation merged matching about to be saved
     * @return array
     */
    private function applyNoVariationExclusivity($aShopVariation) {
        if (!is_array($aShopVariation) || $this->sNoVariationSaveTarget === null) {
            return $aShopVariation;
        }
        if ($this->sNoVariationSaveTarget === 'dimension') {
            unset($aShopVariation[self::NO_VARIATION_KEY]);
            return $aShopVariation;
        }
        // Flag saved: drop dimensions still stored from before, they would come back once
        // the flag is removed again
        foreach (array_keys($aShopVariation) as $sKey) {
            if ($sKey !== self::NO_VARIATION_KEY && strpos((string)$sKey, 'variation_dim_') === 0) {
                unset($aShopVariation[$sKey]);
            }
        }
        return $aShopVariation;
    }

    /**
     * BUG-004: Acquire a per-product MySQL named lock to serialize concurrent
     * read-modify-write saves into the same prepare record. MySQL named locks are visible
     * across PHP-FPM processes, so two concurrent React save requests for the same product
     * run one after the other instead of clobbering each other.
     *
     * @param int $iMpId
     * @param string|null $sProductId
     * @return string|null lock name if acquired (pass to releaseShopVariationLock), null otherwise
     */
    private function acquireShopVariationLock($iMpId, $sProductId) {
        if (empty($sProductId)) {
            return null;
        }
        try {
            // Named locks are capped at 64 chars — hash to stay within the limit
            $sLockName = 'mlsv_'.md5($iMpId.'_'.$sProductId);
            $sSql = "SELECT GET_LOCK('".MLDatabase::getDbInstance()->escape($sLockName)."', 5) AS l";
            $aRow = MLDatabase::getDbInstance()->fetchRow($sSql);
            if ($aRow && isset($aRow['l']) && (string)$aRow['l'] === '1') {
                return $sLockName;
            }
        } catch (Exception $e) {
            // Proceed without the lock rather than blocking the save entirely
        }
        return null;
    }

    /**
     * BUG-004: Release a named lock acquired via acquireShopVariationLock().
     *
     * @param string|null $sLockName
     */
    private function releaseShopVariationLock($sLockName) {
        if (empty($sLockName)) {
            return;
        }
        try {
            $sSql = "SELECT RELEASE_LOCK('".MLDatabase::getDbInstance()->escape($sLockName)."') AS r";
            MLDatabase::getDbInstance()->fetchRow($sSql);
        } catch (Exception $e) {
            // ignore — the lock auto-releases when the DB connection closes
        }
    }

    /**
     * BUG-004: Load the currently persisted ShopVariation array for a product directly from
     * the DB (bypassing the model load() quirk). Only what is already stored on the prepare
     * record is returned — no global variantmatching fallback — because the goal is solely to
     * preserve the concurrent instance's already-saved keys during a batch merge.
     *
     * @param int $iMpId
     * @param string $sProductId
     * @return array
     */
    private function loadPersistedShopVariation($iMpId, $sProductId) {
        $aShopVariation = array();
        try {
            $sProductIdField = $this->getPrepareProductIdFieldName();
            $sSql = "SELECT ShopVariationId FROM ".$this->getPrepareTableName()."
                     WHERE mpID = '".MLDatabase::getDbInstance()->escape($iMpId)."'
                     AND {$sProductIdField} = '".MLDatabase::getDbInstance()->escape($sProductId)."'";
            $aRow = MLDatabase::getDbInstance()->fetchRow($sSql);
            if ($aRow && !empty($aRow['ShopVariationId'])) {
                $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                $oLongText->set('TextId', $aRow['ShopVariationId']);
                $oLongText->set('ReferenceFieldName', 'shopvariation');
                if ($oLongText->exists()) {
                    $aTmp = $oLongText->get('Value');
                    if (is_array($aTmp)) {
                        $aShopVariation = $aTmp;
                    }
                }
            }
        } catch (Exception $e) {
            $aShopVariation = array();
        }
        return $aShopVariation;
    }

    /**
     * BUG-004: Rewrite the incoming batch `attributesData` request param so it contains the
     * persisted ShopVariation MERGED with the incoming attributes. The abstract batch handler
     * then overwrites ShopVariation with this already-complete set — losslessly preserving the
     * other React instance's attributes.
     *
     * @param int $iMpId
     * @param string $sProductId
     */
    private function premergeShopVariationBatchRequest($iMpId, $sProductId) {
        $sRaw = MLRequest::gi()->data('attributesData');
        if ($sRaw === null || $sRaw === '') {
            return;
        }
        $aIncoming = json_decode($sRaw, true);
        if (!is_array($aIncoming)) {
            return;
        }
        $aMerged = $this->loadPersistedShopVariation($iMpId, $sProductId);
        foreach ($aIncoming as $sKey => $mVal) {
            $aMerged[$sKey] = $mVal;
        }
        MLRequest::gi()->overwrite('attributesData', json_encode($aMerged));
    }

    /**
     * BUG-004: Load the currently persisted CategoryIndependentShopVariation array for a
     * product directly from the DB, so the batch CI save can MERGE instead of overwrite.
     *
     * @param int $iMpId
     * @param string $sProductId
     * @return array
     */
    private function loadPersistedCategoryIndependentShopVariation($iMpId, $sProductId) {
        $aShopVariation = array();
        try {
            $sProductIdField = $this->getPrepareProductIdFieldName();
            $sSql = "SELECT CategoryIndependentShopVariationId FROM ".$this->getPrepareTableName()."
                     WHERE mpID = '".MLDatabase::getDbInstance()->escape($iMpId)."'
                     AND {$sProductIdField} = '".MLDatabase::getDbInstance()->escape($sProductId)."'";
            $aRow = MLDatabase::getDbInstance()->fetchRow($sSql);
            if ($aRow && !empty($aRow['CategoryIndependentShopVariationId'])) {
                $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                $oLongText->set('TextId', $aRow['CategoryIndependentShopVariationId']);
                $oLongText->set('ReferenceFieldName', 'categoryindependentshopvariation');
                if ($oLongText->exists()) {
                    $aTmp = $oLongText->get('Value');
                    if (is_array($aTmp)) {
                        $aShopVariation = $aTmp;
                    }
                }
            }
        } catch (Exception $e) {
            $aShopVariation = array();
        }
        return $aShopVariation;
    }

    /**
     * Save a single category-independent attribute.
     *
     * Mirrors the abstract's processFirstProduct logic but uses:
     * - CategoryIndependentShopVariationId instead of ShopVariationId
     * - CategoryIndependentShopVariation instead of ShopVariation
     * - 'categoryindependentshopvariation' as ReferenceFieldName
     * - Does NOT set PrimaryCategory
     */
    private function saveCategoryIndependentAttribute() {
        $error = array();
        $selectedProducts = $this->oSelectList->getQueryObject()->getAll();

        $sAttributeKey = MLRequest::gi()->data('attributeKey');
        $sActionType = MLRequest::gi()->data('actionType');
        $aAttributeDataRaw = MLRequest::gi()->data('attributeData');

        $aAttributeData = null;
        if ($aAttributeDataRaw !== null && $aAttributeDataRaw !== '') {
            $aAttributeData = json_decode($aAttributeDataRaw, true);
        }

        if (empty($sAttributeKey)) {
            throw new \Exception('Invalid parameters: attributeKey is required');
        }

        $iMpId = MLModule::gi()->getMarketPlaceId();

        // Step 1: Collect old CategoryIndependentShopVariationId TextIds
        $aOldTextIds = $this->collectCategoryIndependentOldTextIds($selectedProducts, $iMpId);

        // Step 2: Process first product
        $firstProduct = reset($selectedProducts);
        $sNewTextId = null;
        $resultAction = array();

        if ($firstProduct) {
            $sProductId = $firstProduct['pID'];
            $sProductIdField = $this->getPrepareProductIdFieldName();

            try {
                // Load existing CategoryIndependentShopVariationId directly from DB
                $sSql = "SELECT CategoryIndependentShopVariationId FROM " . $this->getPrepareTableName() . "
                         WHERE mpID = '" . MLDatabase::getDbInstance()->escape($iMpId) . "'
                         AND {$sProductIdField} = '" . MLDatabase::getDbInstance()->escape($sProductId) . "'";
                $aExistingRow = MLDatabase::getDbInstance()->fetchRow($sSql);

                $aShopVariation = array();
                if ($aExistingRow && !empty($aExistingRow['CategoryIndependentShopVariationId'])) {
                    $sExistingTextId = $aExistingRow['CategoryIndependentShopVariationId'];
                    try {
                        $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                        $oLongText->set('TextId', $sExistingTextId);
                        $oLongText->set('ReferenceFieldName', 'categoryindependentshopvariation');
                        if ($oLongText->exists()) {
                            $aShopVariation = $oLongText->get('Value');
                        }
                    } catch (Exception $oEx) {
                        $aShopVariation = array();
                    }
                }

                // Fallback: load from variationmatching table
                if (empty($aShopVariation)) {
                    $sCustomIdentifier = '';
                    $aShopVariation = $this->getAttributesFromDB($this->categoryIndependentAttributes, $sCustomIdentifier);
                    if (!is_array($aShopVariation)) {
                        $aShopVariation = array();
                    }
                }

                // Apply action
                if ($sActionType === 'delete') {
                    if (isset($aShopVariation[$sAttributeKey])) {
                        unset($aShopVariation[$sAttributeKey]);
                        $resultAction[$sProductId] = 'deleted';
                    }
                } else {
                    $aShopVariation[$sAttributeKey] = $aAttributeData;
                    $resultAction[$sProductId] = 'updated';
                }

                // Save using model — set CategoryIndependentShopVariation, NOT ShopVariation
                $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
                $oPrepare->set('mpid', $iMpId);
                $oPrepare->set($oPrepare->getProductIdFieldName(), $sProductId);
                if (MLDatabase::getDbInstance()->columnExistsInTable('preparetype', $oPrepare->getTableName())) {
                    $oPrepare->set('preparetype', $this->getSelectionNameValue());
                }

                $oPrepare->set('CategoryIndependentShopVariation', $aShopVariation);
                // Do NOT set PrimaryCategory — it must stay as the real category

                $oPrepare->set('Verified', 'ERROR');
                MLHelper::gi('PreparedTimestamp')->applyTo($oPrepare);
                $oPrepare->save();

                $sNewTextId = $oPrepare->get('CategoryIndependentShopVariationId');

            } catch (Exception $e) {
                $error[] = array(
                    'product' => $sProductId,
                    'error' => $e->getMessage(),
                    'errorTrace' => $e->getFile().':'.$e->getLine()."\n".$e->getTraceAsString()
                );
            }
        }

        // Step 3: Batch update remaining products
        if ($sNewTextId && count($selectedProducts) > 1) {
            $aBatchResult = $this->batchUpdateCategoryIndependentProducts(
                $selectedProducts, $iMpId, $sNewTextId, $sActionType, $error
            );
            $resultAction = array_merge($resultAction, $aBatchResult);
        }

        // Step 4: Cleanup unused old TextIds
        $this->cleanupCategoryIndependentTextIds($aOldTextIds);

        return array(
            'success' => empty($error),
            'message' => 'Category-independent attribute ' . ($sActionType === 'delete' ? 'deleted' : 'saved') . ' successfully',
            'action' => $resultAction,
            'error' => $error,
            'newTextId' => $sNewTextId,
            'selectedProducts' => $selectedProducts
        );
    }

    /**
     * Batch save all category-independent attributes at once.
     */
    private function saveCategoryIndependentAttributeBatch() {
        $error = array();
        $selectedProducts = $this->oSelectList->getQueryObject()->getResult();

        $sActionType = MLRequest::gi()->data('actionType');
        $aAttributesDataRaw = MLRequest::gi()->data('attributesData');

        $aAttributesData = null;
        if ($aAttributesDataRaw !== null && $aAttributesDataRaw !== '') {
            $aAttributesData = json_decode($aAttributesDataRaw, true);
        }

        if (empty($aAttributesData) || !is_array($aAttributesData)) {
            throw new \Exception('Invalid parameters: attributesData is required');
        }

        $iMpId = MLModule::gi()->getMarketPlaceId();
        $selectedProducts = $this->filterProductsForAttributeMatchingInitialization(
            $selectedProducts,
            $iMpId,
            'CategoryIndependentShopVariationId',
            'CategoryIndependentShopVariation'
        );
        if (empty($selectedProducts)) {
            return array(
                'success' => true,
                'message' => 'All selected products already have category-independent attribute matching',
                'action' => array(),
                'error' => array(),
                'newTextId' => null,
                'selectedProducts' => array()
            );
        }

        // Step 1: Collect old TextIds
        $aOldTextIds = $this->collectCategoryIndependentOldTextIds($selectedProducts, $iMpId);

        // Step 2: Process first product with ALL attributes
        $sFirstProductId = reset($selectedProducts)['pID'];
        $sNewTextId = null;
        $resultAction = array();

        try {
            $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
            $oPrepare->set('mpid', $iMpId);
            $oPrepare->set($oPrepare->getProductIdFieldName(), $sFirstProductId);
            if (MLDatabase::getDbInstance()->columnExistsInTable('preparetype', $oPrepare->getTableName())) {
                $oPrepare->set('preparetype', $this->getAttributeMatchingSavePrepareType());
            }

            // BUG-004: merge into the persisted CI blob instead of overwriting so a mount
            // batch-save with a stale snapshot cannot drop an attribute changed meanwhile.
            $aMerged = $this->loadPersistedCategoryIndependentShopVariation($iMpId, $sFirstProductId);
            foreach ($aAttributesData as $sCiKey => $mCiVal) {
                $aMerged[$sCiKey] = $mCiVal;
            }
            $oPrepare->set('CategoryIndependentShopVariation', $aMerged);
            // Do NOT set PrimaryCategory

            $oPrepare->set('Verified', 'ERROR');
            MLHelper::gi('PreparedTimestamp')->applyTo($oPrepare);
            $oPrepare->save();

            $sNewTextId = $oPrepare->get('CategoryIndependentShopVariationId');
            $resultAction[$sFirstProductId] = 'saved';

        } catch (Exception $e) {
            $error[] = array(
                'product' => $sFirstProductId,
                'error' => $e->getMessage()
            );
        }

        // Step 3: Batch update remaining products
        if ($sNewTextId && count($selectedProducts) > 1) {
            $aBatchResult = $this->batchUpdateCategoryIndependentProducts(
                $selectedProducts, $iMpId, $sNewTextId, $sActionType, $error
            );
            $resultAction = array_merge($resultAction, $aBatchResult);
        }

        // Step 4: Cleanup
        $this->cleanupCategoryIndependentTextIds($aOldTextIds);

        return array(
            'success' => empty($error),
            'message' => 'Batch category-independent attributes saved successfully',
            'action' => $resultAction,
            'error' => $error,
            'newTextId' => $sNewTextId,
            'selectedProducts' => $selectedProducts
        );
    }

    /**
     * Collect old CategoryIndependentShopVariationId TextIds from selected products.
     */
    private function collectCategoryIndependentOldTextIds($selectedProducts, $iMpId) {
        $aOldTextIds = array();
        $aProductIds = array();
        foreach ($selectedProducts as $selectedProduct) {
            if (!empty($selectedProduct['pID'])) {
                $aProductIds[] = $selectedProduct['pID'];
            }
        }

        if (!empty($aProductIds)) {
            $sProductIdsPlaceholders = "'" . implode("','", array_map(array(MLDatabase::getDbInstance(), 'escape'), $aProductIds)) . "'";
            $sProductIdField = $this->getPrepareProductIdFieldName();
            $sSql = "SELECT DISTINCT CategoryIndependentShopVariationId
                     FROM " . $this->getPrepareTableName() . "
                     WHERE mpID = '" . MLDatabase::getDbInstance()->escape($iMpId) . "'
                     AND {$sProductIdField} IN ({$sProductIdsPlaceholders})
                     AND CategoryIndependentShopVariationId IS NOT NULL
                     AND CategoryIndependentShopVariationId != ''";
            $aRows = MLDatabase::getDbInstance()->fetchArray($sSql);
            foreach ($aRows as $aRow) {
                $aOldTextIds[$aRow['CategoryIndependentShopVariationId']] = true;
            }
        }

        return $aOldTextIds;
    }

    /**
     * Batch update remaining products with same CategoryIndependentShopVariationId TextId.
     */
    private function batchUpdateCategoryIndependentProducts($selectedProducts, $iMpId, $sNewTextId, $sActionType, &$error) {
        $resultAction = array();
        $remainingProducts = array_slice($selectedProducts, 1);

        if (empty($remainingProducts)) {
            return $resultAction;
        }

        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $sProductIdField = $oPrepare->getProductIdFieldName();

        $batchUpdateData = array();
        foreach ($remainingProducts as $selectedProduct) {
            $sProductId = $selectedProduct['pID'];
            $aProductData = array_merge(array(
                'mpID' => $iMpId,
                $sProductIdField => $sProductId,
                'CategoryIndependentShopVariationId' => $sNewTextId,
                'CategoryIndependentShopVariation' => null,
                'Verified' => 'ERROR',
            ), MLHelper::gi('PreparedTimestamp')->getData());
            if (MLDatabase::getDbInstance()->columnExistsInTable('preparetype', $oPrepare->getTableName())) {
                $aProductData['PrepareType'] = $this->getAttributeMatchingSavePrepareType();
            }

            $batchUpdateData[] = $aProductData;
            $resultAction[$sProductId] = $sActionType === 'delete' ? 'deleted' : 'updated';
        }

        try {
            $aFieldsToUpdate = array_keys($batchUpdateData[0]);
            $aFieldsToUpdate = array_diff($aFieldsToUpdate, array('mpID', $sProductIdField));

            MLDatabase::getDbInstance()->batchinsert(
                $this->getPrepareTableName(),
                $batchUpdateData,
                false,
                array_values($aFieldsToUpdate)
            );
        } catch (Exception $e) {
            $error[] = array(
                'batch_update' => 'failed',
                'error' => $e->getMessage()
            );
        }

        return $resultAction;
    }

    /**
     * Delete unused old CategoryIndependentShopVariationId TextIds from PrepareLongText.
     */
    private function cleanupCategoryIndependentTextIds($aOldTextIds) {
        if (empty($aOldTextIds)) {
            return;
        }

        $aOldTextIdsList = array_keys($aOldTextIds);
        $sTextIdsPlaceholders = "'" . implode("','", array_map(array(MLDatabase::getDbInstance(), 'escape'), $aOldTextIdsList)) . "'";
        $sSql = "SELECT CategoryIndependentShopVariationId, COUNT(*) as cnt
                 FROM " . $this->getPrepareTableName() . "
                 WHERE CategoryIndependentShopVariationId IN ({$sTextIdsPlaceholders})
                 GROUP BY CategoryIndependentShopVariationId";

        $aStillUsed = MLDatabase::getDbInstance()->fetchArray($sSql);
        $aStillUsedSet = array();
        foreach ($aStillUsed as $aRow) {
            $aStillUsedSet[$aRow['CategoryIndependentShopVariationId']] = true;
        }

        foreach ($aOldTextIdsList as $sOldTextId) {
            if (!isset($aStillUsedSet[$sOldTextId])) {
                $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                $oLongText->set('TextId', $sOldTextId);
                $oLongText->set('ReferenceFieldName', 'categoryindependentshopvariation');
                if ($oLongText->exists()) {
                    $oLongText->delete();
                }
            }
        }
    }

    public function triggerAfterField(&$aField, $parentCall = false)
    {
        parent::triggerAfterField($aField, true);

        if ($parentCall) {
            return;
        }

        $sName = $aField['realname'];

        // when top variation groups drop down is changed, its value is updated in getRequestValue
        // otherwise, it should remain empty.
        // without second condition this function will be executed recursevly because of the second line below.
        if (!isset($aField['value'])) {
            $sProductId = $this->getProductId();

            $oPrepareTable = MLDatabase::getPrepareTableInstance();

            $aPrimaryCategories = $this->oPrepareList->get($oPrepareTable->getPrimaryCategoryFieldName());
            $sPrimaryCategoriesValue = isset($aPrimaryCategories['[' . $sProductId . ']'])
                ? $aPrimaryCategories['[' . $sProductId . ']'] : reset($aPrimaryCategories);

            if ($sName === 'variationgroups.value') {
                $aField['value'] = $sPrimaryCategoriesValue;
            } else {
                // check whether we're getting value for standard group or for custom variation mathing group
                $sCustomGroupName = $this->getField('variationgroups.value', 'value');
                $aCustomIdentifier = explode(':', $sCustomGroupName);

                if (count($aCustomIdentifier) == 2 && ($sName === 'attributename' || $sName === 'customidentifier')) {
                    $aField['value'] = $aCustomIdentifier[$sName === 'attributename' ? 0 : 1];
                    return;
                }

                $aNames = explode('.', $sName);
                if (count($aNames) == 4 && strtolower($aNames[3]) === 'code') {
                    $category = strtolower($aNames[1]);
                    $categoryIndependent = $category === $this->categoryIndependentAttributes ? true : false;
                    $aValue = $this->getPreparedShopVariationForList($this->oPrepareList, $categoryIndependent);
                    if (!isset($aValue) || (strtolower($sPrimaryCategoriesValue) !== $category && $category !== $this->categoryIndependentAttributes)) {
                        // real name is in format "variationgroups.qnvjagzvcm1hda____.rm9ybwf0.code"
                        $sCustomIdentifier = count($aCustomIdentifier) == 2 ? $aCustomIdentifier[1] : '';
                        if (empty($sCustomIdentifier)) {
                            $sCustomIdentifier = $this->getCustomIdentifier();
                        }
                        $aValue = $this->getAttributesFromDB($aNames[1], $sCustomIdentifier);
                    }

                    if ($aValue) {
                        foreach ($aValue as $sKey => &$aMatch) {
                            if (strtolower($sKey) === $aNames[2]) {
                                if (!isset($aMatch['Code'])) {
                                    // this will happen only if attribute was matched and then deleted from the shop
                                    $aMatch['Code'] = '';
                                }
                                $aField['value'] = $aMatch['Code'];
                                break;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Gets ShopVariation data fof given prepare list and current product
     *
     * @param ML_Database_Model_list $oPrepareList Where to look for ShopVariation field data
     *
     * @param bool $getCategoryIndependentField Get category independent variations if st true
     *
     * @param bool $setDefaultValue If set to true in case when exact match by product id is not found
     * first value from the list will be returned. Set this to false to get only exact product id match
     *
     * @return mixed|null ShopVariation field data or null if nothing is found for current product
     */
    protected function getPreparedShopVariationForList($oPrepareList, $getCategoryIndependentField = false, $setDefaultValue = true)
    {
        $sProductId = $this->getProductId();
        $aValue = null;

        $dbFieldName = $getCategoryIndependentField ?
            MLDatabase::getPrepareTableInstance()->getCategoryIndependentShopVariationFieldName() :
            MLDatabase::getPrepareTableInstance()->getShopVariationFieldName();
        $aShopVariation = $oPrepareList->get($dbFieldName);
        if (!empty($aShopVariation) && isset($aShopVariation['[' . $sProductId . ']'])) {
            $aValue = $aShopVariation['[' . $sProductId . ']'];
        } else if (!empty($aShopVariation) && $setDefaultValue) {
            $aValue = reset($aShopVariation);
        }

        return $aValue;
    }

    protected function getErrorValue($sIdentifier, $sCustomIdentifier, $sAttributeCode)
    {
        if ($sIdentifier === $this->categoryIndependentAttributes) {
            $aValue = $this->oPrepareList->get('categoryindependentshopvariation');
        } else {
            $aValue = $this->oPrepareList->get('shopvariation');
        }

        $sProductIds = $this->oPrepareList->get('products_id');
        foreach ($sProductIds as $sProductId) {
            if (!empty($aValue['['.$sProductId.']'])) {
                foreach ($aValue['['.$sProductId.']'] as $sKey => $aMatch) {
                    if ($sKey === $sAttributeCode) {
                        return isset($aMatch['Error']) ? $aMatch['Error'] : false;
                    }
                }
            }
        }

        return false;
    }

    protected function variationThemeAllDataField(&$aField) {
        $aField['type'] = 'ajax';
        $aField['ajax'] = array(
            'selector' => '#' . $this->getField('variationgroups.value', 'id'),
            'trigger' => 'change',
            'field' => array (
                'type' => 'hidden',
                'value' => '',
            ),
        );

        $categoryId = $this->getField('variationgroups.value', 'value');
        if ($categoryId != '') {
            $categoryDetails = $this->callGetCategoryDetails($categoryId);

            if (!empty($categoryDetails['DATA']['variation_details'])) {
                $aField['ajax']['field']['value'] = htmlspecialchars(json_encode($categoryDetails['DATA']['variation_details']));
                $aField['value'] = htmlspecialchars(json_encode($categoryDetails['DATA']['variation_details']));
            }
        }
    }

    /**
     * Get category attributes for conditional rules processing
     *
     * @param string $categoryId The category ID
     * @return array Array of category attributes
     */
    protected function getCategoryAttributesForRules($categoryId) {
        if (empty($categoryId) || $categoryId === 'none' || $categoryId === 'new') {
            return array();
        }

        try {
            // Get category details from API
            $categoryDetails = $this->callGetCategoryDetails($categoryId);

            // Extract attribute definitions (with values) from category details
            $attributes = array();

            // Get attributes from main category data with their values
            if (isset($categoryDetails['DATA']['attributes']) && is_array($categoryDetails['DATA']['attributes'])) {
                foreach ($categoryDetails['DATA']['attributes'] as $attrName => $attrData) {
                    if (is_array($attrData) && isset($attrData['values'])) {
                        $attributes[$attrName] = $attrData;
                    }
                }
            }

            // Get variation attributes if available
            if (isset($categoryDetails['DATA']['variation_details']) && is_array($categoryDetails['DATA']['variation_details'])) {
                foreach ($categoryDetails['DATA']['variation_details'] as $theme) {
                    if (isset($theme['attributes']) && is_array($theme['attributes'])) {
                        foreach ($theme['attributes'] as $attrName) {
                            // Get the full attribute definition from the main attributes list
                            if (isset($categoryDetails['DATA']['attributes'][$attrName])) {
                                $attributes[$attrName] = $categoryDetails['DATA']['attributes'][$attrName];
                            }
                        }
                    }
                }
            }

            return $attributes;

        } catch (Exception $e) {
            MLMessage::gi()->addDebug('Error fetching category attributes for conditional rules for category ' . $categoryId . ': ' . $e->getMessage());
        }

        return array();
    }
}
