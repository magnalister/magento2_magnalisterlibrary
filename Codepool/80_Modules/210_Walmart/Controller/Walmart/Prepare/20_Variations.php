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
MLFilesystem::gi()->loadClass('Walmart_Helper_Model_Service_IndependentAttributes');

/**
 * Walmart "Attributes Matching" tab.
 *
 * Two blocks: the fields every item needs whatever its product type (API
 * GetCategoryIndependentAttributes, identifier category_independent_attributes)
 * and the product type's attributes (API GetCategoryDetails, which the shared
 * VariationsAbstract fetches via callGetCategoryDetails). Both are stored in the
 * variant-matching table by identifier; a product without its own matching
 * uses them.
 *
 * This controller supplies what the shared React form needs on this tab: the bundle and its submit hook, the productType selector, the
 * Walmart contract keys and variation dimensions (PrepareAMCommon::enrichForReact),
 * a batch save and a save guard the shared VariationsAbstract lacks, and a lock
 * that serializes the parallel saves of the form's two instances.
 */
class ML_Walmart_Controller_Walmart_Prepare_Variations extends ML_Form_Controller_Widget_Form_VariationsAbstract {

    public function __construct() {
        parent::__construct();
        // The attribute-matching UI is React; without the bundle the tab is blank.
        MLSettingRegistry::gi()->addJs(array('react/dist/magnalister-variations.umd.js'));
        MLSettingRegistry::gi()->addCss(array('react/dist/style.css'));
        // Flushes the React matching before the tab's form submits.
        MLSettingRegistry::gi()->addJs(array('magnalister.walmart.prepareform.recursive.ajax.js'));
    }

    /**
     * Resolves a leaf productType (category) name for display.
     *
     * @param string $sCategoryId
     * @return string
     */
    protected function getCategoryName($sCategoryId) {
        $oCat = MLDatabase::factory(MLModule::gi()->getMarketPlaceName().'_categoriesmarketplace');
        return $oCat->init(true)->set('categoryid', $sCategoryId)->get('categoryname');
    }

    /**
     * select2 data source for the productType (category) picker — leaf productTypes
     * from the imported Walmart taxonomy, searchable + paged.
     *
     * @return $this
     */
    public function callAjaxGetCategories() {
        $tableName = 'magnalister_'.MLModule::gi()->getMarketPlaceName().'_categories_marketplace';
        $sSearch = MLRequest::gi()->data('categoryfilterSearch');
        $aFinalCategories = array();

        $sql = "SELECT CategoryID, CategoryName FROM $tableName WHERE LeafCategory = 1 AND AvailableStatus = 0";
        if (!empty($sSearch)) {
            $sql .= " AND CategoryName LIKE '%".MLDatabase::getDbInstance()->escape($sSearch)."%'";
        }

        $results = MLDatabase::getDbInstance()->fetchArray($sql);
        foreach ($results as $aCategory) {
            $aFinalCategories[] = array(
                'id'   => $aCategory['CategoryID'],
                'text' => html_entity_decode($aCategory['CategoryName'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            );
        }

        $iLength = 50;
        $iPageLength = (int)MLRequest::gi()->data('categoryfilterPage') * $iLength;
        $iOffset = $iPageLength - $iLength;

        MLSetting::gi()->add('aAjax', array(
            'results'    => array_slice($aFinalCategories, $iOffset, $iLength),
            'pagination' => array(
                'more' => count($aFinalCategories) > $iPageLength,
            ),
        ));

        return $this;
    }

    /**
     * @param string $sVariationValue productType (category) id
     * @return array
     */
    public function getMPVariationAttributes($sVariationValue) {
        return MLFormHelper::getPrepareAMCommonInstance()->enrichForReact(
            parent::getMPVariationAttributes($sVariationValue),
            $this->callGetCategoryDetails($sVariationValue)
        );
    }

    /**
     * @param string $sVariationValue category_independent_attributes
     * @return array name => row of the independent block (PrepareAMCommon)
     */
    public function getMPCategoryIndependentAttributes($sVariationValue) {
        return MLFormHelper::getPrepareAMCommonInstance()->independentAttributesForReact();
    }

    /**
     * @param string      $sCategoryId
     * @param string      $sMpAttributeCode
     * @param string|bool $sAttributeCode
     * @return array
     */
    protected function getMPAttributeValues($sCategoryId, $sMpAttributeCode, $sAttributeCode = false) {
        if ($sCategoryId === ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER) {
            return MLFormHelper::getPrepareAMCommonInstance()->independentAttributeValues($sMpAttributeCode, $sAttributeCode);
        }
        if (strpos($sMpAttributeCode, 'variation_dim_') !== 0) {
            return parent::getMPAttributeValues($sCategoryId, $sMpAttributeCode, $sAttributeCode);
        }

        return MLFormHelper::getPrepareAMCommonInstance()->variationDimensionValues(
            $this->callGetCategoryDetails($sCategoryId),
            $sMpAttributeCode,
            $sAttributeCode
        );
    }

    /**
     * React saves every matching via AJAX; the full submit only confirms the
     * productType choice (the shared saveAction would rebuild the matching from
     * form fields the React form never posts).
     *
     * @param bool $blExecute
     * @return void
     */
    public function saveAction($blExecute = true) {
        if (!$blExecute) {
            return;
        }
        $aActions = $this->getRequest($this->sActionPrefix);
        $aMatching = $this->getRequestField();
        $sIdentifier = isset($aMatching['variationgroups.value']) ? $aMatching['variationgroups.value'] : 'none';
        if ($sIdentifier === 'none' || $sIdentifier === '') {
            MLMessage::gi()->addError(self::getMessage('_prepare_match_variations_no_selection'));
        } elseif (isset($aActions['saveaction']) && $aActions['saveaction'] === '1') {
            MLRequest::gi()->set('resetForm', true);
            MLMessage::gi()->addSuccess(self::getMessage('_prepare_variations_saved'));
        }
    }

    /**
     * Serializes the parallel React saves into one productType's matching.
     *
     * @return void
     */
    public function renderAjax() {
        $sLock = null;
        if (in_array(MLRequest::gi()->data('action'), array('saveAttributeMatching', 'saveAttributeMatchingBatch'), true)) {
            $sLock = MLFormHelper::getPrepareAMCommonInstance()->acquireSaveLock('category_'.MLRequest::gi()->data('variationGroup'));
        }

        parent::renderAjax();
        MLFormHelper::getPrepareAMCommonInstance()->releaseSaveLock($sLock);
    }

    /**
     * Batch save of the React form. VariationsAbstract implements only the
     * per-attribute save; the component sends a batch whenever the attribute set
     * has parent-child links, and without this method the batch fell through to
     * renderAjax() and was answered "success" without being stored.
     * Protected, not private: VariationsAbstract::renderAjax() dispatches it.
     *
     * @return array
     * @throws Exception on missing parameters
     */
    protected function reactActionSaveAttributeMatchingBatch() {
        $sVariationGroup = MLRequest::gi()->data('variationGroup');
        $sCustomIdentifier = MLRequest::gi()->data('customIdentifier', '');
        $sRaw = MLRequest::gi()->data('attributesData');
        $aIncoming = ($sRaw !== null && $sRaw !== '') ? json_decode($sRaw, true) : null;

        if (empty($sVariationGroup) || empty($aIncoming) || !is_array($aIncoming)) {
            throw new Exception('Invalid parameters: variationGroup and attributesData are required');
        }

        $aExisting = $this->getAttributesFromDB($sVariationGroup, $sCustomIdentifier);
        $aExisting = is_array($aExisting) ? $aExisting : array();
        foreach ($aIncoming as $sKey => $aData) {
            // an incoming entry without a Code never overwrites a real matching
            $blIncomingHasCode = is_array($aData) && isset($aData['Code']) && $aData['Code'] !== '';
            $blExistingHasCode = isset($aExisting[$sKey]['Code']) && $aExisting[$sKey]['Code'] !== '';
            if ($blIncomingHasCode || !$blExistingHasCode) {
                $aExisting[$sKey] = $aData;
            }
        }

        $this->getVariationDb()
            ->set('Identifier', $sVariationGroup)
            ->set('CustomIdentifier', empty($sCustomIdentifier) ? '' : $sCustomIdentifier)
            ->set('ShopVariation', json_encode($aExisting))
            ->set('ModificationDate', date('Y-m-d H:i:s'))
            ->save();

        return array('success' => true, 'message' => 'Batch attribute matching saved successfully');
    }

    /**
     * @return bool
     */
    static function getTabVisibility() {
        return true;
    }
}
