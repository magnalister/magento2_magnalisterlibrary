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

MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_VariationsAbstract');

/**
 * Temu Prepare Variations Controller
 *
 * Handles variation matching between shop product variants and Temu specifications.
 * Key features:
 * - Category selection with search filter
 * - Brand matching for category-independent attributes
 * - Attribute matching for category-specific attributes
 *
 * Temu-specific considerations:
 * - Max 500 SKUs per product
 * - Max 44 total specification values per product
 * - Sale attributes (color, size, etc.) define variants
 */
class ML_Temu_Controller_Temu_Prepare_Variations extends ML_Form_Controller_Widget_Form_VariationsAbstract {

    /**
     * Constructor - add Temu-specific CSS and React bundle
     */
    public function __construct() {
        parent::__construct();
        MLSetting::gi()->add('aCss', array('magnalister.temu.prepare.css'), true);
        MLSettingRegistry::gi()->addJs(array(
            'react/dist/magnalister-variations.umd.js',
            'magnalister.react.variations.host.js',
            'magnalister.temu.variations.validation.js'
        ));
        MLSettingRegistry::gi()->addCss(array('react/dist/style.css'));
    }

    /**
     * Key for category-independent attributes (brand, etc.)
     * @var string
     */
    protected $categoryIndependentAttributes = 'category_independent_attributes';

    /**
     * Get category name from database
     *
     * @param string $sCategoryId
     * @return string
     */
    protected function getCategoryName($sCategoryId) {
        $oCat = MLDatabase::factory(MLModule::gi()->getMarketPlaceName().'_categoriesmarketplace');
        return $oCat->init(true)->set('categoryid', $sCategoryId)->get('categoryname');
    }

    /**
     * AJAX handler: Get categories list with search and pagination
     *
     * Returns leaf categories only (Temu requires leaf category selection).
     *
     * @return $this
     */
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
                'id'   => $aCategory['CategoryID'],
                'text' => html_entity_decode($aCategory['CategoryName'], ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'),
            );
        }

        // Pagination
        $iLength = 50;
        $iPageLength = (int)MLRequest::gi()->data('categoryfilterPage') * $iLength;
        $iOffset = (($iPageLength) - $iLength);

        // Response
        MLSetting::gi()->add('aAjax', array(
            'results' => array_slice($aFinalCategories, $iOffset, $iLength),
            'pagination' => array(
                'more' => (count($aFinalCategories) > $iPageLength) ? true : false,
            )
        ));

        return $this;
    }

    /**
     * AJAX handler: Get brands for matching
     *
     * Supports both shop-side and marketplace-side brand selection.
     *
     * @return $this
     */
    public function callAjaxGetBrands() {
        $aNewArray = array();
        $brands = array();
        $aFinalBrands = array();
        $excludeAuto = MLRequest::gi()->data('brandmatchingExcludeAuto');

        if (MLRequest::gi()->data('brandmatching') == 'PreloadBrandCache') {
            $this->getCategoryIndependentAttributes();
        }

        // Get shop brands
        $matchingValue = MLRequest::gi()->data('brandmatchingShopMatchingValue');
        if (MLRequest::gi()->data('brandmatching') == 'GetBrands' && $matchingValue != '') {
            $sVariationValue = MLRequest::gi()->data('brandmatchingVariationValue');
            $sCustomIdentifier = MLRequest::gi()->data('brandmatchingCustomIdentifier');
            $sMPAttributeCode = MLRequest::gi()->data('brandmatchingMpAttributeCode');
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

        // Get marketplace brands
        if (MLRequest::gi()->data('brandmatching') == 'GetBrands' && $matchingValue == '') {
            $results = $this->getCategoryIndependentAttributes();
            if (isset($results['DATA']['attributes'][current(unpack('H*', 'Brand'))]['values'])) {
                $brands = $results['DATA']['attributes'][current(unpack('H*', 'Brand'))]['values'];
            }

            // Exclude auto match options
            if (!$excludeAuto) {
                $aNewArray = array(
                    'auto' => MLI18n::gi()->get('form_type_matching_select_auto'),
                    'reset' => MLI18n::gi()->get('form_type_matching_select_reset'),
                );
            }
        }

        if (!empty($brands)) {
            $brands = $aNewArray + $brands;

            // Exclude auto match options
            if (!$excludeAuto) {
                $aFinalBrands = [
                    ['text' => MLI18n::gi()->get('temu_config_matching_options')],
                    ['text' => MLI18n::gi()->get('temu_config_matching_shop_values')]
                ];
            } else {
                $aFinalBrands = [['text' => MLI18n::gi()->get('temu_config_matching_shop_values')]];
            }

            if (MLRequest::gi()->data('brandmatching') == 'GetBrands' && $matchingValue == '') {
                // Exclude auto match options
                if (!$excludeAuto) {
                    $aFinalBrands = [
                        ['text' => MLI18n::gi()->get('temu_config_matching_options')],
                        ['text' => MLI18n::gi()->get('temu_config_matching_temu_values')]
                    ];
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

            // Search filter
            $sSearch = MLRequest::gi()->data('brandmatchingSearch');
            if (!empty($sSearch) && isset($aFinalBrands[1]['children'])) {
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
            $aBrandCount = isset($aFinalBrands[1]['children']) ? count($aFinalBrands[1]['children']) : 0;

            if (isset($aFinalBrands[1]['children'])) {
                $aFinalBrands[1]['children'] = array_slice($aFinalBrands[1]['children'], $iOffset, $iLength);
            }

            if ((int)MLRequest::gi()->data('brandmatchingPage') !== 1 && isset($aFinalBrands[1]['children'])) {
                $aBrandPage = [['text' => MLI18n::gi()->get('temu_config_matching_temu_values')]];
                $aBrandPage[0]['children'] = $aFinalBrands[1]['children'];
                $aFinalBrands = $aBrandPage;
            }

            // Response
            MLSetting::gi()->add('aAjax', array(
                'results' => $aFinalBrands,
                'pagination' => array(
                    'more' => ($aBrandCount > $iPageLength) ? true : false,
                )
            ));
        }

        return $this;
    }

    /**
     * AJAX handler: Refresh brand cache
     */
    public function callAjaxRefreshBrands() {
        $this->getCategoryIndependentAttributes(true);
    }

    /**
     * Get category-independent attributes from API (cached)
     *
     * @param bool $forceRefresh Force cache refresh
     * @return array
     */
    public function getCategoryIndependentAttributes($forceRefresh = false) {
        $aCategoryIndependentAttributes = MagnaConnector::gi()->submitRequestCached(array(
            'ACTION' => 'GetCategoryIndependentAttributes',
        ), 86400, $forceRefresh);

        if (MLModule::gi()->isNeededPackingAttrinuteName()) {
            $aCodedKeys = array();
            foreach ($aCategoryIndependentAttributes['DATA']['attributes'] as $aCategoryIndependentAttribute) {
                $aCodedKeys[current(unpack('H*', $aCategoryIndependentAttribute['name']))] = $aCategoryIndependentAttribute;
            }
            $aCategoryIndependentAttributes['DATA']['attributes'] = $aCodedKeys;
        }

        return $aCategoryIndependentAttributes;
    }

    /**
     * Get marketplace category-independent attributes for variation matching
     *
     * @param string $sVariationValue
     * @return array
     */
    public function getMPCategoryIndependentAttributes($sVariationValue) {
        $aValues = $this->getCategoryIndependentAttributes();
        $result = array();

        if ($aValues && isset($aValues['DATA']['attributes'])) {
            foreach ($aValues['DATA']['attributes'] as $key => $value) {
                $result[$key] = array(
                    'value' => $value['title'],
                    'required' => isset($value['mandatory']) ? $value['mandatory'] : true,
                    'changed' => isset($value['changed']) ? $value['changed'] : null,
                    'desc' => isset($value['desc']) ? $value['desc'] : '',
                    'help' => isset($value['help']) ? $value['help'] : null,
                    'values' => isset($value['values']) ? $value['values'] : array(), // Values stripped - React fetches on demand via AJAX
                    'dataType' => !empty($value['type']) ? $value['type'] : 'text',
                    'isbrand' => isset($value['name']) && $value['name'] === 'Brand' ? 1 : 0,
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

        $this->checkAttributesFromDB(
            $sVariationValue,
            MLI18n::gi()->get(MLModule::gi()->getMarketPlaceName() . '_prepare_category_independent_title')
        );

        $aResultFromDB = $this->getAttributesFromDB($sVariationValue);

        if ($this->getNumberOfMaxAdditionalAttributes() > 0) {
            $additionalAttributes = array();
            $newAdditionalAttributeIndex = 0;
            $positionOfIndexInAdditionalAttribute = 2;

            if ($aResultFromDB) {
                foreach ($aResultFromDB as $key => $value) {
                    if (strpos($key, 'additional_attribute_') === 0) {
                        $additionalAttributes[$key] = $value;
                        $additionalAttributeIndex = explode('_', $key);
                        $additionalAttributeIndex = (int)$additionalAttributeIndex[$positionOfIndexInAdditionalAttribute];
                        $newAdditionalAttributeIndex = ($newAdditionalAttributeIndex > $additionalAttributeIndex)
                            ? $newAdditionalAttributeIndex + 1
                            : $additionalAttributeIndex + 1;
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

        return $result;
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
     * Get marketplace attribute values for matching
     *
     * @param string $sCategoryId
     * @param string $sMpAttributeCode
     * @param string|bool $sAttributeCode
     * @return array
     */
    protected function getMPAttributeValues($sCategoryId, $sMpAttributeCode, $sAttributeCode = false) {
        if ($sCategoryId === $this->categoryIndependentAttributes) {
            $response = $this->getCategoryIndependentAttributes();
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
     * Check attributes from database for inconsistencies
     *
     * Shows a notice if products are prepared with different attribute matching
     * than what's configured in the Variation Matching tab.
     *
     * @param string $sIdentifier Category identifier
     * @param string $sIdentifierName Category name for display
     */
    protected function checkAttributesFromDB($sIdentifier, $sIdentifierName) {
        $aValue = MLDatabase::getVariantMatchingTableInstance()->getMatchedVariations(
            $sIdentifier,
            $this->getCustomIdentifier()
        );

        $oPrepareTable = MLDatabase::getPrepareTableInstance();
        $marketplaceID = MLModule::gi()->getMarketPlaceId();

        if ($sIdentifier === $this->categoryIndependentAttributes) {
            // Skip check for category-independent attributes due to performance
            return;
        }

        $sLongTextTable = 'magnalister_temu_prepare_longtext';
        $query = "SELECT DISTINCT COALESCE(lt.Value, p.ShopVariation) AS ShopVariationValue
            FROM {$oPrepareTable->getTableName()} p
            LEFT JOIN {$sLongTextTable} lt ON lt.TextId = p.ShopVariationId AND lt.ReferenceFieldName = 'shopvariation'
            WHERE p.mpID = $marketplaceID
                AND p.{$oPrepareTable->getPrimaryCategoryFieldName()} = '".$this->oDB->escape($sIdentifier)."'";

        $aPreparedDataQuery = $this->oDB->query($query);
        $bFoundDifferent = false;

        while (($aPreparedData = MLDatabase::getDbInstance()->fetchNext($aPreparedDataQuery)) && !$bFoundDifferent) {
            if (!empty($aPreparedData) && !empty($aPreparedData['ShopVariationValue'])) {
                $aPreparedDataValue = json_decode($aPreparedData['ShopVariationValue'], true);
                if ($aPreparedDataValue != $aValue) {
                    MLMessage::gi()->addNotice(
                        self::getMessage('_prepare_variations_notice', array('category_name' => $sIdentifierName))
                    );
                    $bFoundDifferent = true;
                }
            }
        }
    }

    /**
     * Save variation matching configuration
     *
     * React saves per-attribute via AJAX (handled by inherited reactActionSaveAttributeMatching
     * in VariationsAbstract). This saveAction() only validates category selection on full form submit.
     *
     * @param bool $blExecute Whether to execute the save
     */
    public function saveAction($blExecute = true) {
        if ($blExecute) {
            $aActions = $this->getRequest($this->sActionPrefix);
            $savePrepare = $aActions['saveaction'] === '1';
            $aMatching = $this->getRequestField();
            $sIdentifier = $aMatching['variationgroups.value'];
            if ($sIdentifier === 'none') {
                MLMessage::gi()->addError(self::getMessage('_prepare_match_variations_no_selection'));
            } else {
                if ($savePrepare) {
                    MLRequest::gi()->set('resetForm', true);
                    MLMessage::gi()->addSuccess(self::getMessage('_prepare_variations_saved'));
                }
            }
        }
    }

    /**
     * Reset variation matching configuration
     *
     * @param bool $blExecute Whether to execute the reset
     */
    public function resetAction($blExecute = true) {
        if (!$blExecute) {
            return;
        }

        $aActions = $this->getRequest($this->sActionPrefix);
        $reset = isset($aActions['resetaction']) && $aActions['resetaction'] === '1';

        if (!$reset) {
            return;
        }

        $aMatching = $this->getRequestField();
        $sIdentifiers = array();

        if (isset($aMatching['variationgroups.value'])) {
            $sIdentifiers[] = $aMatching['variationgroups.value'];
        }
        $sIdentifiers[] = $this->categoryIndependentAttributes;
        $sCustomIdentifier = $this->getCustomIdentifier();

        foreach ($sIdentifiers as $sIdentifier) {
            if (!empty($sIdentifier) && $sIdentifier !== 'none') {
                $oVariantMatching = $this->getVariationDb();
                $oVariantMatching->deleteVariation($sIdentifier, $sCustomIdentifier);
            }
        }

        MLRequest::gi()->set('resetForm', true);
        MLMessage::gi()->addSuccess(self::getMessage('_prepare_variations_reset_success'));
    }

   /**
     * @TODO it can be removed when the tab work properly
     * @return false
     */
    static function getTabVisibility(){
        return true;
    }

    /**
     * Enrich attributes with parent-child metadata (refPid, childAttributes,
     * parentRefPid, triggerVid, groupId) from the raw API response.
     *
     * The base class getMPVariationAttributes() builds a simplified result array
     * that omits these fields.  This method merges them back in from the original
     * GetCategoryDetails response so the React component can compute hierarchical
     * attribute visibility.
     *
     * @param array  &$aResult          Attribute result array (hex-encoded keys)
     * @param string  $sVariationValue  Category / variation group identifier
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

    /**
     * Batch save attribute matchings from React (category-level, Temu only).
     *
     * The React client flushes ALL pending changes in ONE request whenever the
     * attribute set has a parent/child hierarchy (only Temu attributes carry
     * parentRefPid), so parent and child land atomically in the stored blob and
     * the child can never be dropped against a stale parent value.
     *
     * The shared VariationsAbstract only implements the per-attribute
     * reactActionSaveAttributeMatching; without this method the batch action fell
     * through to parent::renderAjax(), which renders the form and answers
     * {"success":true,...} WITHOUT persisting anything — the client showed a
     * success toast while the change was silently dropped (BUG-018, found on the
     * Temu Attributes Matching tab). Implemented HERE instead of in the shared
     * abstract so no core (90_System) file changes for other marketplaces.
     *
     * Must be protected (not private): the dispatch in VariationsAbstract::renderAjax()
     * invokes reactAction* methods from the parent-class scope via method_exists().
     *
     * Request parameters:
     * - variationGroup: Category identifier
     * - attributesData: JSON object {attributeKey: {...attribute data...}, ...}
     * - customIdentifier: Custom identifier (optional)
     *
     * @return array ['success' => true, 'message' => '...']
     * @throws \Exception If parameters are invalid
     */
    protected function reactActionSaveAttributeMatchingBatch() {
        $variationGroup = MLRequest::gi()->data('variationGroup');
        $customIdentifier = MLRequest::gi()->data('customIdentifier', '');
        $aAttributesDataRaw = MLRequest::gi()->data('attributesData');

        $aAttributesData = null;
        if ($aAttributesDataRaw !== null && $aAttributesDataRaw !== '') {
            $aAttributesData = json_decode($aAttributesDataRaw, true);
        }

        if (empty($variationGroup) || empty($aAttributesData) || !is_array($aAttributesData)) {
            throw new \Exception('Invalid parameters: variationGroup and attributesData are required');
        }

        // Load existing matching data for this category and MERGE the batch into it.
        // getAttributesFromDB() reads fresh from the DB on the first call in this
        // request; the abstract's internal cache is private and cannot be cleared
        // from here, which is harmless — the AJAX request terminates right after
        // the save (MagnalisterFunctions::stop() in renderAjax).
        $existingData = $this->getAttributesFromDB($variationGroup, $customIdentifier);
        if (!is_array($existingData)) {
            $existingData = array();
        }
        foreach ($aAttributesData as $sAttrKey => $aAttrData) {
            // Never let an incoming entry with an empty Code overwrite an existing
            // entry that already has a real matching (same rule as the product-level
            // batch save in PrepareWithVariationMatchingAbstract)
            $blIncomingHasCode = is_array($aAttrData) && isset($aAttrData['Code']) && $aAttrData['Code'] !== '';
            $blExistingHasCode = isset($existingData[$sAttrKey]) && is_array($existingData[$sAttrKey])
                && isset($existingData[$sAttrKey]['Code']) && $existingData[$sAttrKey]['Code'] !== '';
            if (!$blIncomingHasCode && $blExistingHasCode) {
                continue;
            }
            $existingData[$sAttrKey] = $aAttrData;
        }

        // Save the updated matching data back to the database in ONE write
        $oVariantMatching = $this->getVariationDb();
        $oVariantMatching
            ->set('Identifier', $variationGroup)
            ->set('CustomIdentifier', empty($customIdentifier) ? '' : $customIdentifier)
            ->set('ShopVariation', json_encode($existingData))
            ->set('ModificationDate', date('Y-m-d H:i:s'))
            ->save();

        return array(
            'success' => true,
            'message' => 'Batch attribute matching saved successfully'
        );
    }
}
