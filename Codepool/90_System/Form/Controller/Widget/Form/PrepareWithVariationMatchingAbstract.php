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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_PrepareAbstract');

abstract class ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract extends ML_Form_Controller_Widget_Form_PrepareAbstract
{
    /** Products per page in the preview and take-matching-from selectors. */
    const PREVIEW_PAGE_SIZE = 50;

    /** Selected products one search request reads; the selector asks again for the rest. */
    const PREVIEW_SEARCH_SCAN_LIMIT = 200;

    /** Marks a saved matching among the take-matching-from sources: "saved:<id>". */
    const SAVED_MATCHING_SOURCE_PREFIX = 'saved:';

    /** Saved matchings listed in the take-matching-from selector. */
    const SAVED_MATCHING_LIMIT = 200;

    const SAVED_MATCHING_NAME_MAX_LENGTH = 100;

    const UNLIMITED_ADDITIONAL_ATTRIBUTES = PHP_INT_MAX;

    protected $aParameters = array('controller');
    protected $shopAttributes;
    protected $numberOfMaxAdditionalAttributes = 0;
    protected $aMPAttributes;

    protected $variationCache = array();

    public function construct()
    {
        MLSettingRegistry::gi()->addJs('select2/select2.min.js');
        MLSettingRegistry::gi()->addJs('select2/i18n/'.strtolower(MLLanguage::gi()->getCurrentIsoCode().'.js'));
        MLSetting::gi()->add('aCss', array('select2/select2.min.css'), true);
        parent::construct();
        $this->oPrepareHelper->bIsSinglePrepare = $this->oSelectList->getCountTotal() === '1';
    }

    public function render()
    {
        $this->getFormWidget();
        return $this;
    }

    public function renderAjax() {
        $action = MLRequest::gi()->data('action') ? ucfirst(MLRequest::gi()->data('action')) : null;
        if ($action !== null && method_exists($this, "reactAction".ucfirst($action))) {
            try {
                header('Access-Control-Allow-Origin: *');
                header('Content-type: application/json');
                header('Cache-Control: no-cache, must-revalidate');

                $response = $this->{"reactAction".ucfirst($action)}();
            } catch (\Exception $ex) {
                $response = array('success' => false, 'error' => array($ex->getMessage(), $ex->getFile().':'.$ex->getLine(),$ex->getTraceAsString()));
            }
            $response = $this->addAjaxDebugBar($response);
            echo json_encode($response);
            MagnalisterFunctions::stop();
        } else {
            parent::renderAjax();
        }
    }

    private function reactActionShopAttributes() {
        return $this->getShopAttributes();
    }

    private function reactActionGetShopAttributeValues() {
        $sAttributeCode = MLRequest::gi()->data('attributeCode');
        if (!empty($sAttributeCode)) {
            $values = MLFormHelper::getPrepareAMCommonInstance()->getShopAttributeValues($sAttributeCode);
            return array('success' => true, 'values' => $values);
        }
        throw new \Exception('Invalid attribute code');
    }

    /**
     * Everything the preview column and the take-matching-from selector need: the products
     * being prepared, the prepared products of the same category and the texts.
     * The Attributes Matching tab has no such action, which is how React hides both there.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionGetPreviewContext() {
        $sCategory = $this->getReactCategory();
        $aProducts = $this->findSelectedProductIds('', 0, self::PREVIEW_PAGE_SIZE + 1);
        $aSources = $this->findMatchingSourceProducts($sCategory, '', 0, self::PREVIEW_PAGE_SIZE + 1);

        return array(
            'success' => true,
            'products' => $this->describePreviewProducts(array_slice($aProducts, 0, self::PREVIEW_PAGE_SIZE)),
            'productsHasMore' => count($aProducts) > self::PREVIEW_PAGE_SIZE,
            'sourceTabs' => $this->describeMatchingSourceTabs($sCategory),
            'sourceProducts' => $this->describeSourceProducts(array_slice($aSources, 0, self::PREVIEW_PAGE_SIZE)),
            'sourcesHasMore' => count($aSources) > self::PREVIEW_PAGE_SIZE,
            'savedMatchings' => $this->describeSavedMatchings(),
            'i18n' => MLHelper::gi('AttributeMatchingView')->getTexts(),
        );
    }

    /**
     * One page of the products being prepared, optionally filtered by SKU or title. A preparation
     * can hold a very large selection, so the selector loads it page by page.
     *
     * @return array
     */
    private function reactActionPreviewProducts() {
        $sSearch = trim((string)MLRequest::gi()->data('search'));
        if ($sSearch === '') {
            $aIds = $this->findSelectedProductIds('', max(0, (int)MLRequest::gi()->data('offset')), self::PREVIEW_PAGE_SIZE + 1);
            $aPage = array(
                'ids' => array_slice($aIds, 0, self::PREVIEW_PAGE_SIZE),
                'hasMore' => count($aIds) > self::PREVIEW_PAGE_SIZE,
                'nextAfterId' => null,
                'partial' => false,
            );
        } else {
            $aPage = $this->findPreviewSearchProductIds($sSearch, max(0, (int)MLRequest::gi()->data('afterId')));
        }
        return array(
            'success' => true,
            'products' => $this->describePreviewProducts($aPage['ids']),
            'hasMore' => $aPage['hasMore'],
            'nextAfterId' => $aPage['nextAfterId'],
            'partial' => $aPage['partial'],
        );
    }

    /**
     * One page of the prepared products, of this tab and the other tabs of the marketplace,
     * whose matching can be taken over; optionally filtered by SKU.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionMatchingSourceProducts() {
        $aRows = $this->findMatchingSourceProducts(
            $this->getReactCategory(),
            (string)MLRequest::gi()->data('search'),
            max(0, (int)MLRequest::gi()->data('offset')),
            self::PREVIEW_PAGE_SIZE + 1
        );
        return array(
            'success' => true,
            'products' => $this->describeSourceProducts(array_slice($aRows, 0, self::PREVIEW_PAGE_SIZE)),
            'hasMore' => count($aRows) > self::PREVIEW_PAGE_SIZE,
        );
    }

    /**
     * For each selected product, what the current form matching sends; aggregated per
     * attribute so the form can say which shop values still lack a match anywhere in the
     * selection. Nothing is saved.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionPreviewIssues() {
        $sCategory = $this->getReactCategory();
        $aMatching = json_decode((string)MLRequest::gi()->data('attributesData'), true);
        if (!is_array($aMatching)) {
            throw new \Exception('Invalid parameters: attributesData is required');
        }
        /* @var $oService ML_Modul_Helper_Model_Service_AttributesMatching */
        $oService = MLHelper::gi('Model_Service_AttributesMatching');
        if (method_exists($oService, 'withDefaultCategoryId')) {
            $aMatching = $oService->withDefaultCategoryId($aMatching, $sCategory);
        }

        $aIssues = array();
        // ponytail: the first 50 selected products only; batch it if larger selections need the full picture
        $iChecked = 50;
        // One more than checked tells whether the selection is larger than what the counts cover
        $aProductIds = $this->findSelectedProductIds('', 0, $iChecked + 1);
        $blLimited = count($aProductIds) > $iChecked;
        foreach (array_slice($aProductIds, 0, $iChecked) as $sProductId) {
            $oProduct = MLProduct::factory()->set('id', $sProductId);
            if (!$oProduct->exists()) {
                continue;
            }
            $oMaster = $this->getLoadedPreviewMaster($oProduct);
            foreach ($oService->previewSingleProductMatching($aMatching, $oProduct, $oMaster) as $sKey => $aValue) {
                if (!isset($aIssues[$sKey])) {
                    $aIssues[$sKey] = array('total' => 0, 'empty' => 0, 'unmatched' => array(), 'limited' => $blLimited);
                }
                $aIssues[$sKey]['total']++;
                if ($aValue['state'] === 'productEmpty') {
                    $aIssues[$sKey]['empty']++;
                } elseif ($aValue['state'] === 'unmatched') {
                    $sShopValue = $aValue['shopValue'];
                    $aIssues[$sKey]['unmatched'][$sShopValue] = isset($aIssues[$sKey]['unmatched'][$sShopValue])
                        ? $aIssues[$sKey]['unmatched'][$sShopValue] + 1 : 1;
                }
            }
        }

        return array('success' => true, 'issues' => $aIssues);
    }

    /**
     * Resolves, for one product being prepared, what each attribute of the current, unsaved
     * form matching would send. Nothing is saved.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionPreviewAttributeValues() {
        $sCategory = $this->getReactCategory();
        $sProductId = (string)MLRequest::gi()->data('productId');
        $aMatching = json_decode((string)MLRequest::gi()->data('attributesData'), true);
        if ($sProductId === '' || !is_array($aMatching)) {
            throw new \Exception('Invalid parameters: productId and attributesData are required');
        }
        if (!$this->isSelectedProduct($sProductId)) {
            throw new \Exception('The product is not part of this preparation');
        }

        $oProduct = MLProduct::factory()->set('id', $sProductId);
        if (!$oProduct->exists()) {
            throw new \Exception('The product does not exist any more');
        }
        $oMaster = $this->getLoadedPreviewMaster($oProduct);

        /* @var $oService ML_Modul_Helper_Model_Service_AttributesMatching */
        $oService = MLHelper::gi('Model_Service_AttributesMatching');
        // OTTO resolves an attribute through its category, which React-saved matchings do not carry.
        if (method_exists($oService, 'withDefaultCategoryId')) {
            $aMatching = $oService->withDefaultCategoryId($aMatching, $sCategory);
        }

        return array(
            'success' => true,
            'productId' => $sProductId,
            'values' => $oService->previewSingleProductMatching($aMatching, $oProduct, $oMaster),
        );
    }

    /**
     * Returns a matching to take over: the category's general matching, or the prepare
     * snapshot of another product in the same category. Nothing is saved here; React
     * saves the taken matching into the selected products' rows like any other edit.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionGetMatchingSource() {
        $sCategory = $this->getReactCategory();
        $sSource = (string)MLRequest::gi()->data('source');
        $iMpId = $this->getReactSourceMpId();
        $blCurrentTab = $iMpId === (int)MLModule::gi()->getMarketPlaceId();
        if (strpos($sSource, self::SAVED_MATCHING_SOURCE_PREFIX) === 0) {
            $aMatching = $this->loadSavedMatching((int)substr($sSource, strlen(self::SAVED_MATCHING_SOURCE_PREFIX)));
        } elseif ($sSource === 'general') {
            $aMatching = $blCurrentTab
                ? $this->getAttributesFromDB($sCategory, $this->getReactCustomIdentifier())
                : $this->loadGeneralMatching($sCategory, $iMpId);
        } elseif ($sSource !== '') {
            $aMatching = $this->loadPreparedMatchingSnapshot($sSource, $sCategory, $iMpId);
        } else {
            throw new \Exception('Invalid parameters: source is required');
        }

        return array(
            'success' => true,
            'source' => $sSource,
            'matching' => is_array($aMatching) ? $aMatching : array(),
        );
    }

    /**
     * Merges the selected attributes into an existing matching by id or saves them by name.
     * Attributes for other categories and this matching's defaults are retained.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionSaveMatching() {
        $sCategory = $this->getReactCategory();
        $sName = trim((string)MLRequest::gi()->data('name'));
        $sSavedId = (string)MLRequest::gi()->data('savedMatchingId');
        if ($sSavedId !== '' && (!ctype_digit($sSavedId) || (int)$sSavedId < 1)) {
            throw new \Exception('Invalid saved matching id');
        }
        $aMatching = json_decode((string)MLRequest::gi()->data('matching'), true);
        if (($sSavedId === '' && $sName === '') || !is_array($aMatching) || empty($aMatching)) {
            throw new \Exception('Invalid parameters: matching and a name or id are required');
        }
        $iLength = function_exists('mb_strlen') ? mb_strlen($sName, 'UTF-8') : strlen($sName);
        if ($iLength > self::SAVED_MATCHING_NAME_MAX_LENGTH) {
            throw new \Exception('The name is too long');
        }
        // what the source category said about an attribute does not hold for the next one
        foreach ($aMatching as $sKey => $aValue) {
            if (is_array($aValue)) {
                unset($aMatching[$sKey]['Required'], $aMatching[$sKey]['DataType'], $aMatching[$sKey]['Error']);
            }
        }

        $oDb = MLDatabase::getDbInstance();
        $sTable = $this->getSavedMatchingTableName();
        $sScope = $this->savedMatchingScopeCondition();
        $sTarget = $sSavedId !== '' ? 'Id = '.(int)$sSavedId : "Name = '".$oDb->escape($sName)."'";
        $aExisting = $oDb->fetchRow("SELECT Id, Matching FROM ".$sTable." WHERE ".$sScope." AND ".$sTarget);
        $blMerged = is_array($aExisting) && isset($aExisting['Id']);
        if ($sSavedId !== '' && !$blMerged) {
            throw new \Exception('The saved matching does not exist any more');
        }
        $sStored = $blMerged ? (string)$aExisting['Matching'] : '';
        $aStored = json_decode($sStored, true);
        // "+" keeps numeric attribute keys, array_merge() would renumber them.
        $sMatching = json_encode($aMatching + (is_array($aStored) ? $aStored : array()));
        if ($sMatching === false) {
            throw new \Exception('The matching could not be encoded');
        }
        $aRow = array(
            'mpID' => (int)MLModule::gi()->getMarketPlaceId(),
            'SourceIdentifier' => $sCategory,
            'Matching' => $sMatching,
            'ModificationDate' => date('Y-m-d H:i:s'),
        );
        if ($blMerged) {
            $iId = (int)$aExisting['Id'];
            // Guard against another tab changing or deleting the matching after the read.
            $sUnchanged = "AND ".$sScope." AND BINARY Matching = '".$oDb->escape($sStored)."'";
            if (!$oDb->update($sTable, $aRow, array('Id' => $iId), $sUnchanged)
                || ($oDb->affectedRows() === 0 && $oDb->fetchOne("SELECT Matching FROM ".$sTable.
                    " WHERE ".$sScope." AND Id = ".$iId) !== $sMatching)) {
                throw new \Exception('The saved matching could not be updated');
            }
        } else {
            if (!$oDb->insert($sTable, $this->getSavedMatchingScope() + array('Name' => $sName, 'DefaultFor' => '[]') + $aRow)) {
                throw new \Exception('The matching could not be saved');
            }
            $iId = (int)$oDb->getLastInsertID();
        }
        if (MLRequest::gi()->data('setDefault') === '1') {
            $this->setSavedMatchingDefault($iId, $sCategory, true);
        }

        return array(
            'success' => true,
            'id' => (string)$iId,
            'merged' => $blMerged,
            'savedMatchings' => $this->describeSavedMatchings(),
        );
    }

    /**
     * @return array
     * @throws Exception
     */
    private function reactActionDeleteSavedMatching() {
        $this->getReactCategory();
        $oDb = MLDatabase::getDbInstance();
        $oDb->query("DELETE FROM ".$this->getSavedMatchingTableName()."
            WHERE ".$this->savedMatchingScopeCondition()." AND Id = ".(int)MLRequest::gi()->data('savedMatchingId'));
        return array('success' => true, 'savedMatchings' => $this->describeSavedMatchings());
    }

    /**
     * Makes a saved matching the one offered when a preparation of this category opens, or
     * stops offering it.
     *
     * @return array
     * @throws Exception
     */
    private function reactActionSetSavedMatchingDefault() {
        $this->setSavedMatchingDefault(
            (int)MLRequest::gi()->data('savedMatchingId'),
            $this->getReactCategory(),
            MLRequest::gi()->data('isDefault') === '1'
        );
        return array('success' => true, 'savedMatchings' => $this->describeSavedMatchings());
    }

    /**
     * Keeps at most one default per category: the category leaves every other saved matching.
     *
     * @param int $iId
     * @param string $sCategory
     * @param bool $blDefault
     */
    private function setSavedMatchingDefault($iId, $sCategory, $blDefault) {
        $oDb = MLDatabase::getDbInstance();
        $sTable = $this->getSavedMatchingTableName();
        $aRows = $oDb->fetchArray("SELECT Id, DefaultFor FROM ".$sTable." WHERE ".$this->savedMatchingScopeCondition());
        foreach (is_array($aRows) ? $aRows : array() as $aRow) {
            $aCategories = json_decode((string)$aRow['DefaultFor'], true);
            $aCategories = is_array($aCategories) ? $aCategories : array();
            $aNext = array_values(array_diff($aCategories, array($sCategory)));
            if ($blDefault && (int)$aRow['Id'] === (int)$iId) {
                $aNext[] = $sCategory;
            }
            if ($aNext !== $aCategories) {
                $oDb->update($sTable, array('DefaultFor' => json_encode($aNext)), array('Id' => (int)$aRow['Id']));
            }
        }
    }

    /**
     * The saved matchings of this marketplace and attribute group, by name. Never breaks
     * the context it is part of.
     *
     * @return array
     */
    private function describeSavedMatchings() {
        $sCategory = (string)MLRequest::gi()->data('variationGroup');
        $aList = array();
        try {
            $aRows = MLDatabase::getDbInstance()->fetchArray("SELECT Id, Name, Matching, DefaultFor
                FROM ".$this->getSavedMatchingTableName()."
                WHERE ".$this->savedMatchingScopeCondition()."
                ORDER BY Name
                LIMIT ".self::SAVED_MATCHING_LIMIT);
            foreach (is_array($aRows) ? $aRows : array() as $aRow) {
                $aMatching = json_decode((string)$aRow['Matching'], true);
                $aCategories = json_decode((string)$aRow['DefaultFor'], true);
                $aList[] = array(
                    'id' => (string)$aRow['Id'],
                    'name' => (string)$aRow['Name'],
                    'attributeCount' => is_array($aMatching) ? count($aMatching) : 0,
                    'isDefault' => is_array($aCategories) && in_array($sCategory, $aCategories, true),
                );
            }
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }
        return $aList;
    }

    /**
     * @param int $iId
     * @return array
     * @throws Exception
     */
    private function loadSavedMatching($iId) {
        $mMatching = MLDatabase::getDbInstance()->fetchOne("SELECT Matching FROM ".$this->getSavedMatchingTableName()."
            WHERE ".$this->savedMatchingScopeCondition()." AND Id = ".(int)$iId);
        if (!is_string($mMatching)) {
            throw new \Exception('The saved matching does not exist any more');
        }
        $aMatching = json_decode($mMatching, true);
        return is_array($aMatching) ? $aMatching : array();
    }

    /**
     * Saved matchings are shared by all tabs of a marketplace; OTTO's category independent
     * attributes keep their own.
     *
     * @return array
     */
    private function getSavedMatchingScope() {
        return array(
            'Marketplace' => strtolower(MLModule::gi()->getMarketPlaceName()),
            'AttributeGroup' => MLRequest::gi()->data('variationGroup') === 'category_independent_attributes'
                ? 'category_independent' : 'category',
        );
    }

    /**
     * @return string
     */
    private function savedMatchingScopeCondition() {
        $oDb = MLDatabase::getDbInstance();
        $aConditions = array();
        foreach ($this->getSavedMatchingScope() as $sColumn => $sValue) {
            $aConditions[] = $sColumn." = '".$oDb->escape($sValue)."'";
        }
        return implode(' AND ', $aConditions);
    }

    /**
     * Creates the table on first use in a session.
     *
     * @return string
     */
    private function getSavedMatchingTableName() {
        return MLDatabase::factory('savedmatching')->getTableName();
    }

    /**
     * @return string
     * @throws Exception
     */
    private function getReactCategory() {
        $sCategory = (string)MLRequest::gi()->data('variationGroup');
        if ($sCategory === '') {
            throw new \Exception('Invalid parameters: variationGroup is required');
        }
        return $sCategory;
    }

    /**
     * The tab a matching is taken from: this one, or another tab of the same marketplace.
     *
     * @return int
     * @throws Exception
     */
    private function getReactSourceMpId() {
        $sMpId = (string)MLRequest::gi()->data('sourceMpId');
        if ($sMpId === '') {
            return (int)MLModule::gi()->getMarketPlaceId();
        }
        if (!array_key_exists((int)$sMpId, $this->getSameMarketplaceTabs())) {
            throw new \Exception('The source tab does not belong to this marketplace');
        }
        return (int)$sMpId;
    }

    /**
     * This tab first, then every other tab of the same marketplace, with its label.
     *
     * @return array mpID => label
     */
    private function getSameMarketplaceTabs() {
        $iCurrent = (int)MLModule::gi()->getMarketPlaceId();
        $sMarketplace = strtolower(MLModule::gi()->getMarketPlaceName());
        $aLabels = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.tabident')->get('value');
        if (!is_array($aLabels)) {
            $aLabels = array();
        }

        $aIds = array($iCurrent);
        foreach (MLShop::gi()->getMarketplaces() as $iMpId => $sName) {
            if ((int)$iMpId !== $iCurrent && strtolower($sName) === $sMarketplace) {
                $aIds[] = (int)$iMpId;
            }
        }

        $aTabs = array();
        foreach ($aIds as $iMpId) {
            $aTabs[$iMpId] = isset($aLabels[$iMpId]) && trim($aLabels[$iMpId]) !== ''
                ? trim($aLabels[$iMpId])
                : MLModule::gi()->getMarketPlaceName(false).' '.$iMpId;
        }
        return $aTabs;
    }

    /**
     * The tabs a matching can come from: this one, and every other tab of the marketplace
     * that has a general matching or a prepared product in the category.
     *
     * @param string $sCategory
     * @return array
     */
    private function describeMatchingSourceTabs($sCategory) {
        $iCurrent = (int)MLModule::gi()->getMarketPlaceId();
        $aTabs = array();
        foreach ($this->getSameMarketplaceTabs() as $iMpId => $sLabel) {
            $blCurrent = $iMpId === $iCurrent;
            $aGeneral = $blCurrent
                ? $this->getAttributesFromDB($sCategory, $this->getReactCustomIdentifier())
                : $this->loadGeneralMatching($sCategory, $iMpId);
            if (!$blCurrent && empty($aGeneral) && !$this->hasPreparedProductInCategory($sCategory, $iMpId)) {
                continue;
            }
            $aTabs[] = array(
                'mpId' => (string)$iMpId,
                'label' => $sLabel,
                'current' => $blCurrent,
                'hasGeneralMatching' => !empty($aGeneral),
            );
        }
        return $aTabs;
    }

    /**
     * The stored general matching of a category in another tab, without the defaults a
     * marketplace adds for its own form.
     *
     * @param string $sCategory
     * @param int $iMpId
     * @return array
     */
    private function loadGeneralMatching($sCategory, $iMpId) {
        $oDb = MLDatabase::getDbInstance();
        $mMatching = $oDb->fetchOne("SELECT ShopVariation FROM ".$this->getVariationDb()->getTableName()."
            WHERE mpID = ".(int)$iMpId."
            AND Identifier = '".$oDb->escape($sCategory)."'
            AND CustomIdentifier = '".$oDb->escape($this->getReactCustomIdentifier())."'");
        $aMatching = is_string($mMatching) ? json_decode($mMatching, true) : null;
        return is_array($aMatching) ? $aMatching : array();
    }

    /**
     * @return string
     */
    private function getReactCustomIdentifier() {
        $sCustomIdentifier = MLRequest::gi()->data('customIdentifier');
        return is_string($sCustomIdentifier) ? $sCustomIdentifier : '';
    }

    /**
     * Conditions on the selection table (alias s) for the products being prepared.
     *
     * @return string
     */
    private function selectedProductsCondition() {
        $oDb = MLDatabase::getDbInstance();
        return "s.mpID = ".(int)MLModule::gi()->getMarketPlaceId()."
            AND s.selectionname = '".$oDb->escape($this->getSelectionNameValue())."'
            AND s.session_id = '".$oDb->escape(MLShop::gi()->getSessionId())."'";
    }

    private function skuSearchCondition($sSearch) {
        $sSearch = trim($sSearch);
        return $sSearch === '' ? '' : " AND ".$this->skuMatchExpression($sSearch);
    }

    /** SQL expression for a literal substring of the product's or master's SKU. */
    private function skuMatchExpression($sSearch) {
        $oDb = MLDatabase::getDbInstance();
        $sLike = "'%".$oDb->escape(strtr($sSearch, array('!' => '!!', '%' => '!%', '_' => '!_')))."%' ESCAPE '!'";
        return "(p.ProductsSku LIKE {$sLike} OR p.MarketplaceIdentSku LIKE {$sLike} OR m.ProductsSku LIKE {$sLike})";
    }

    /**
     * One page of the selected product ids, never the whole selection, which can hold up to
     * a million products. Variants follow their master because both are ordered by id.
     *
     * @param string $sSearch
     * @param int $iOffset
     * @param int $iLimit
     * @return string[]
     */
    private function findSelectedProductIds($sSearch, $iOffset, $iLimit) {
        $oDb = MLDatabase::getDbInstance();
        $sProducts = MLProduct::factory()->getTableName();
        $aRows = $oDb->fetchArray("SELECT s.pID AS ProductId
            FROM ".MLDatabase::factory('selection')->getTableName()." s
            INNER JOIN {$sProducts} p ON p.ID = s.pID
            LEFT JOIN {$sProducts} m ON m.ID = p.ParentId
            WHERE ".$this->selectedProductsCondition().$this->skuSearchCondition($sSearch)."
            ORDER BY s.pID
            LIMIT ".(int)$iOffset.", ".(int)$iLimit);

        $aIds = array();
        foreach (is_array($aRows) ? $aRows : array() as $aRow) {
            $aIds[] = (string)$aRow['ProductId'];
        }
        return $aIds;
    }

    /**
     * One page of the selection matching by SKU or by the shop's product title, including
     * inherited titles. Shops store titles differently, so they are read through the product
     * model, for at most PREVIEW_SEARCH_SCAN_LIMIT products per request: "partial" tells the
     * selector to ask again from "nextAfterId".
     *
     * @param string $sSearch
     * @param int $iAfterId Product id the previous page stopped at, 0 for the first page
     * @return array ids, hasMore, nextAfterId, partial
     */
    private function findPreviewSearchProductIds($sSearch, $iAfterId) {
        $sProducts = MLProduct::factory()->getTableName();
        // ponytail: one model read per product without a SKU hit; a stored title column if big selections search slowly
        $aRows = MLDatabase::getDbInstance()->fetchArray("SELECT s.pID AS ProductId, p.ParentId, p.ProductsSku,
                p.MarketplaceIdentSku, m.ProductsSku AS MasterSku
            FROM ".MLDatabase::factory('selection')->getTableName()." s
            INNER JOIN {$sProducts} p ON p.ID = s.pID
            LEFT JOIN {$sProducts} m ON m.ID = p.ParentId
            WHERE ".$this->selectedProductsCondition()." AND s.pID > ".(int)$iAfterId."
            ORDER BY s.pID LIMIT ".self::PREVIEW_SEARCH_SCAN_LIMIT);
        $aRows = is_array($aRows) ? $aRows : array();
        $blSelectionEnd = count($aRows) < self::PREVIEW_SEARCH_SCAN_LIMIT;
        $aIds = array();
        $aMasterMatches = array();
        foreach ($aRows as $iIndex => $aRow) {
            $iAfterId = (int)$aRow['ProductId'];
            $iParentId = (int)$aRow['ParentId'];
            $blMatches = $this->previewTextMatches(
                $aRow['ProductsSku']."\n".$aRow['MarketplaceIdentSku']."\n".$aRow['MasterSku'],
                $sSearch
            );
            if (!$blMatches && $iParentId > 0) {
                if (!isset($aMasterMatches[$iParentId])) {
                    $aMasterMatches[$iParentId] = $this->previewTitleMatches($iParentId, $sSearch);
                }
                $blMatches = $aMasterMatches[$iParentId];
            }
            if (!$blMatches && !$this->previewTitleMatches($iAfterId, $sSearch)) {
                continue;
            }
            $aIds[] = (string)$iAfterId;
            if (count($aIds) === self::PREVIEW_PAGE_SIZE) {
                $blMore = !$blSelectionEnd || $iIndex < count($aRows) - 1;
                return array('ids' => $aIds, 'hasMore' => $blMore, 'nextAfterId' => $blMore ? (string)$iAfterId : null, 'partial' => false);
            }
        }
        return array(
            'ids' => $aIds,
            'hasMore' => !$blSelectionEnd,
            'nextAfterId' => $blSelectionEnd ? null : (string)$iAfterId,
            'partial' => !$blSelectionEnd,
        );
    }

    private function previewTitleMatches($iProductId, $sSearch) {
        try {
            $oProduct = MLProduct::factory()->set('id', $iProductId);
            return $oProduct->exists() && $this->previewTextMatches((string)$oProduct->getName(), $sSearch);
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
            return false;
        }
    }

    /** Literal substring test ignoring case, the same for SKUs and titles. */
    private function previewTextMatches($sText, $sSearch) {
        return function_exists('mb_stripos')
            ? mb_stripos($sText, $sSearch, 0, 'UTF-8') !== false
            : stripos($sText, $sSearch) !== false;
    }

    /**
     * @param string $sProductId
     * @return bool Whether the product is one of those being prepared
     */
    private function isSelectedProduct($sProductId) {
        $oDb = MLDatabase::getDbInstance();
        return (bool)$oDb->fetchOne("SELECT 1
            FROM ".MLDatabase::factory('selection')->getTableName()." s
            WHERE ".$this->selectedProductsCondition()."
            AND s.pID = '".$oDb->escape($sProductId)."'
            LIMIT 1");
    }

    /**
     * SQL pieces for prepared products of the category with a stored matching, or null
     * when the prepare table has no category column.
     *
     * @param string $sCategory
     * @return array|null from, where
     */
    private function preparedSourceSql($sCategory) {
        $oDb = MLDatabase::getDbInstance();
        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $sTable = $this->getPrepareTableName();
        $sIdField = $oPrepare->getProductIdFieldName();
        $sCategoryField = $oPrepare->getPrimaryCategoryFieldName();
        if (!$oDb->columnExistsInTable($sCategoryField, $sTable)) {
            return null;
        }
        $sMatching = $oDb->columnExistsInTable('ShopVariationId', $sTable)
            ? "pr.ShopVariationId IS NOT NULL AND pr.ShopVariationId <> ''"
            : "pr.ShopVariation IS NOT NULL AND pr.ShopVariation NOT IN ('', 'null', '[]', '{}')";
        return array(
            'from' => "{$sTable} pr",
            'id' => "pr.{$sIdField}",
            'where' => "pr.{$sCategoryField} = '".$oDb->escape($sCategory)."' AND {$sMatching}",
        );
    }

    /**
     * @param string $sCategory
     * @param int $iMpId
     * @return bool
     */
    private function hasPreparedProductInCategory($sCategory, $iMpId) {
        $aSql = $this->preparedSourceSql($sCategory);
        if ($aSql === null) {
            return false;
        }
        return (bool)MLDatabase::getDbInstance()->fetchOne("SELECT 1 FROM {$aSql['from']}
            WHERE pr.mpID = ".(int)$iMpId." AND {$aSql['where']} LIMIT 1");
    }

    /**
     * One page of prepared products whose matching can be taken over: this tab first (without
     * the products being prepared), then the other tabs of the marketplace.
     *
     * @param string $sCategory
     * @param string $sSearch
     * @param int $iOffset
     * @param int $iLimit
     * @return array rows with ProductId and MpId
     */
    private function findMatchingSourceProducts($sCategory, $sSearch, $iOffset, $iLimit) {
        $aSql = $this->preparedSourceSql($sCategory);
        if ($aSql === null) {
            return array();
        }
        $iCurrent = (int)MLModule::gi()->getMarketPlaceId();
        $aMpIds = array_map('intval', array_keys($this->getSameMarketplaceTabs()));
        $sProducts = MLProduct::factory()->getTableName();
        $aRows = MLDatabase::getDbInstance()->fetchArray("SELECT {$aSql['id']} AS ProductId, pr.mpID AS MpId
            FROM {$aSql['from']}
            INNER JOIN {$sProducts} p ON p.ID = {$aSql['id']}
            LEFT JOIN {$sProducts} m ON m.ID = p.ParentId
            LEFT JOIN ".MLDatabase::factory('selection')->getTableName()." s
                ON s.pID = {$aSql['id']} AND pr.mpID = {$iCurrent} AND ".$this->selectedProductsCondition()."
            WHERE pr.mpID IN (".implode(',', $aMpIds).")
            AND {$aSql['where']}
            AND s.pID IS NULL".$this->skuSearchCondition($sSearch)."
            ORDER BY pr.mpID = {$iCurrent} DESC, pr.mpID, {$aSql['id']}
            LIMIT ".(int)$iOffset.", ".(int)$iLimit);
        return is_array($aRows) ? $aRows : array();
    }

    /**
     * @param array $aRows rows with ProductId and MpId
     * @return array products as the selectors show them, each with its tab
     */
    private function describeSourceProducts($aRows) {
        $aProducts = array();
        foreach ($aRows as $aRow) {
            foreach ($this->describePreviewProducts(array((string)$aRow['ProductId'])) as $aProduct) {
                $aProduct['mpId'] = (string)$aRow['MpId'];
                $aProducts[] = $aProduct;
            }
        }
        return $aProducts;
    }

    /**
     * The stored matching of one prepared product, or an empty array when the product is
     * not prepared in this category.
     *
     * @param string $sProductId
     * @param string $sCategory
     * @param int $iMpId
     * @return array
     */
    private function loadPreparedMatchingSnapshot($sProductId, $sCategory, $iMpId) {
        $oDb = MLDatabase::getDbInstance();
        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $sTable = $this->getPrepareTableName();
        $sCategoryField = $oPrepare->getPrimaryCategoryFieldName();
        $blUsesLongText = $oDb->columnExistsInTable('ShopVariationId', $sTable);
        $sMatchingField = $blUsesLongText ? 'ShopVariationId' : 'ShopVariation';

        $aRow = $oDb->fetchRow("SELECT {$sCategoryField} AS Category, {$sMatchingField} AS Matching
            FROM {$sTable}
            WHERE mpID = ".(int)$iMpId."
            AND ".$oPrepare->getProductIdFieldName()." = '".$oDb->escape($sProductId)."'");
        if (!is_array($aRow) || (string)$aRow['Category'] !== (string)$sCategory || empty($aRow['Matching'])) {
            return array();
        }

        if (!$blUsesLongText) {
            $aMatching = is_array($aRow['Matching']) ? $aRow['Matching'] : json_decode($aRow['Matching'], true);
            return is_array($aMatching) ? $aMatching : array();
        }

        $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
        $oLongText->set('TextId', $aRow['Matching']);
        $oLongText->set('ReferenceFieldName', 'shopvariation');
        $aMatching = $oLongText->exists() ? $oLongText->get('Value') : array();
        return is_array($aMatching) ? $aMatching : array();
    }

    /**
     * The master of a variant with its shop product loaded. getParent() only fills the table row,
     * and shop models (e.g. WooCommerce) read attribute values from the shop product without loading it.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return ML_Shop_Model_Product_Abstract|null null for a product without master or when the master is gone
     */
    private function getLoadedPreviewMaster($oProduct) {
        if ((int)$oProduct->get('parentid') <= 0) {
            return null;
        }
        $oMaster = $oProduct->getParent();
        return $oMaster->exists() ? $oMaster : null;
    }

    /**
     * Products as the React selectors show them, variants carrying their master.
     *
     * @param string[] $aProductIds
     * @return array
     */
    private function describePreviewProducts($aProductIds) {
        $aProducts = array();
        foreach ($aProductIds as $sProductId) {
            $oProduct = MLProduct::factory()->set('id', $sProductId);
            if (!$oProduct->exists()) {
                continue;
            }
            $aProduct = array(
                'id' => (string)$sProductId,
                'sku' => (string)$oProduct->getSku(),
                'marketplaceSku' => (string)$oProduct->get('MarketplaceIdentSku'),
                'name' => (string)$oProduct->getName(),
                'variation' => $this->describeVariation($oProduct),
                'masterId' => '',
                'masterSku' => '',
                'masterName' => '',
            );
            if ((int)$oProduct->get('parentid') > 0) {
                $oMaster = $oProduct->getParent();
                $aProduct['masterId'] = (string)$oMaster->get('id');
                $aProduct['masterSku'] = (string)$oMaster->getSku();
                $aProduct['masterName'] = (string)$oMaster->getName();
            }
            $aProducts[] = $aProduct;
        }
        return $aProducts;
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return string Variation values such as "Red / M", '' for a product without variation
     */
    private function describeVariation($oProduct) {
        $aValues = array();
        try {
            foreach ((array)$oProduct->getVariatonData() as $aVariation) {
                if (is_array($aVariation) && isset($aVariation['value']) && $aVariation['value'] !== '') {
                    $aValues[] = (string)$aVariation['value'];
                }
            }
        } catch (Exception $oEx) {
            return '';
        }
        return implode(' / ', $aValues);
    }

    /**
     * Save attribute matching from React component
     *
     * This method receives a single attribute's data from React and saves it to the database.
     * It handles:
     * - Adding/Updating attributes (action=save or action not specified)
     * - Deleting attributes (action=delete)
     *
     * IMPORTANT: We load the specific prepare record by mpID and ProductsID, then only set
     * ShopVariation field. This prevents other fields from being overwritten with config values.
     *
     * Each attribute is saved independently, so multiple attributes can coexist:
     * {"attr1": {...}, "attr2": {...}, "attr3": {...}}
     *
     * @return array Success response with message
     * @throws \Exception If parameters are invalid or save fails
     */
    private function reactActionSaveAttributeMatching() {
        $error = array();
        $selectedProducts = $this->oSelectList->getQueryObject()->getAll();

        $sAttributeKey = MLRequest::gi()->data('attributeKey');
        $sMainCategory = MLRequest::gi()->data('variationGroup'); // This is the main category (PrimaryCategory)
        $sActionType = MLRequest::gi()->data('actionType'); // 'save' or 'delete'
        $aAttributeDataRaw = MLRequest::gi()->data('attributeData');
        $sVariationThemeRaw = MLRequest::gi()->data('variationTheme'); // Optional variation theme

        // Decode attributeData if provided
        $aAttributeData = null;
        if ($aAttributeDataRaw !== null && $aAttributeDataRaw !== '') {
            $aAttributeData = json_decode($aAttributeDataRaw, true);
        }

        // Decode variationTheme if provided (e.g., "SIZE/COLOR")
        $sVariationTheme = null;
        if ($sVariationThemeRaw !== null && $sVariationThemeRaw !== '') {
            $sVariationTheme = $sVariationThemeRaw;
        }

        if (empty($sAttributeKey) || empty($sMainCategory)) {
            throw new \Exception('Invalid parameters: attributeKey and variationGroup are required');
        }

        $iMpId = MLModule::gi()->getMarketPlaceId();

        if ($this->usesDirectShopVariationStorage()) {
            return $this->saveDirectAttributeMatching(
                $selectedProducts,
                $iMpId,
                $sAttributeKey,
                $sActionType,
                $aAttributeData,
                $sMainCategory,
                $sVariationTheme
            );
        }

        // Process single attribute save
        $result = $this->processSingleAttributeSave(
            $selectedProducts,
            $iMpId,
            $sAttributeKey,
            $sActionType,
            $aAttributeData,
            $sMainCategory,
            $sVariationTheme,
            $error
        );

        $blSuccess = empty($error);
        if ($blSuccess) {
            $sMessage = 'Attribute matching ' . ($sActionType === 'delete' ? 'deleted' : 'saved') . ' successfully';
        } else {
            // Surface the real failure reason instead of a misleading "saved successfully" message.
            $sMessage = 'Failed to ' . ($sActionType === 'delete' ? 'delete' : 'save')
                . ' attribute matching for "' . $sAttributeKey . '": '
                . $this->formatAttributeMatchingErrors($error);
        }

        return array(
            'success' => $blSuccess,
            'message' => $sMessage,
            'action'  => $result['resultAction'],
            'error' => $error,
            'newTextId' => $result['newTextId'],
            'selectedProducts' => $selectedProducts
        );
    }

    /**
     * Save multiple attributes at once (batch save)
     *
     * All attributes are saved together in one ShopVariation JSON with single TextId
     * Request format: {attributesData: {"attr1": {...}, "attr2": {...}}}
     *
     * @return array Success response
     * @throws \Exception If parameters are invalid
     */
    private function reactActionSaveAttributeMatchingBatch() {
        $error = array();
        // getAll() includes every selected variant, not just the AJAX prepare page.
        $selectedProducts = $this->oSelectList->getQueryObject()->getAll();

        $sMainCategory = MLRequest::gi()->data('variationGroup');
        $sVariationThemeRaw = MLRequest::gi()->data('variationTheme');
        $sActionType = MLRequest::gi()->data('actionType'); // 'save' or 'delete'
        $aAttributesDataRaw = MLRequest::gi()->data('attributesData');

        // Decode variationTheme if provided
        $sVariationTheme = null;
        if ($sVariationThemeRaw !== null && $sVariationThemeRaw !== '') {
            $sVariationTheme = $sVariationThemeRaw;
        }

        // Decode attributesData - this is an OBJECT {attr1: {...}, attr2: {...}}
        $aAttributesData = null;
        if ($aAttributesDataRaw !== null && $aAttributesDataRaw !== '') {
            $aAttributesData = json_decode($aAttributesDataRaw, true);
        }

        if (empty($sMainCategory) || empty($aAttributesData) || !is_array($aAttributesData)) {
            throw new \Exception('Invalid parameters: variationGroup and attributesData are required');
        }

        $iMpId = MLModule::gi()->getMarketPlaceId();

        $selectedProducts = $this->filterProductsForAttributeMatchingInitialization(
            $selectedProducts,
            $iMpId,
            'ShopVariationId',
            'ShopVariation'
        );
        if (empty($selectedProducts)) {
            return array(
                'success' => true,
                'message' => 'All selected products already have attribute matching',
                'action' => array(),
                'error' => array(),
                'newTextId' => null,
                'selectedProducts' => array()
            );
        }

        if ($this->usesDirectShopVariationStorage()) {
            return $this->saveDirectAttributeMatchingBatch(
                $selectedProducts,
                $iMpId,
                $aAttributesData,
                $sMainCategory,
                $sVariationTheme
            );
        }

        // Step 1: Collect old TextIds
        $aOldTextIds = $this->collectOldTextIds($selectedProducts, $iMpId, $error);

        // Step 2: Process first product with ALL attributes at once
        $sFirstProductId = reset($selectedProducts)['pID'];

        // MERGE the incoming attributes into the product's existing ShopVariation instead of
        // replacing it wholesale. This batch is fired once on first render from a stale React
        // snapshot that omits required aspects which still had an empty Code at mount (e.g. the
        // manually mapped eBay item specific "Type" => attr4). The previous plain replace
        // ($aShopVariation = $aAttributesData;) let a late-arriving batch wipe an attribute that
        // a concurrent single-attribute save had already merged in, so the upload sent "Type"
        // empty and eBay rejected the listing. This mirrors the load-existing + merge logic
        // already used by processFirstProduct() (#608085).
        $aShopVariation = $this->loadExistingShopVariation($iMpId, $sFirstProductId, $sMainCategory);
        foreach ($aAttributesData as $sAttrKey => $aAttrData) {
            // Never let an incoming entry with an empty Code overwrite an existing entry that
            // already has a real Code: an empty Code is dropped at upload (see
            // AttributesMatching::convertSingleProductMatchingToNameValue()).
            $blIncomingHasCode = is_array($aAttrData) && isset($aAttrData['Code']) && $aAttrData['Code'] !== '';
            $blExistingHasCode = isset($aShopVariation[$sAttrKey]) && is_array($aShopVariation[$sAttrKey])
                && isset($aShopVariation[$sAttrKey]['Code']) && $aShopVariation[$sAttrKey]['Code'] !== '';
            if (!$blIncomingHasCode && $blExistingHasCode) {
                continue;
            }
            $aShopVariation[$sAttrKey] = $aAttrData;
        }

        // A save the merchant triggers sends EVERY matched attribute, not just the ones edited
        // since the last flush, and marks the payload complete. That list is then the whole
        // truth, so a key missing from it is one the merchant no longer has and has to go.
        // Without this the merge above can only ever grow the stored matching, which is how an
        // attribute the marketplace dropped from its category kept being uploaded long after it
        // disappeared from the preparation screen.
        // The periodic flush and the initial render batch send a partial payload and do not set
        // the flag, so they keep merging as before.
        if (MLRequest::gi()->data('completeMatching') === '1') {
            $aShopVariation = $this->dropAttributesMissingFromCompleteMatching($aShopVariation, $aAttributesData);
        }

        $sNewTextId = null;
        $aPrepareData = null;
        $resultAction = array();

        try {
            $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
            $oPrepare->set('mpid', $iMpId);
            $oPrepare->set($oPrepare->getProductIdFieldName(), $sFirstProductId);
            if ($this->prepareTableHasPrepareTypeColumn($oPrepare->getTableName())) {
                $oPrepare->set('preparetype', $this->getAttributeMatchingSavePrepareType());
            }

            // Prune child attributes orphaned by the current parent selection before
            // persisting (the merge above is intentionally non-destructive).
            $aShopVariation = $this->pruneStaleChildAttributes($aShopVariation, $sMainCategory);

            // Set ShopVariation with ALL attributes
            $oPrepare->set('ShopVariation', $aShopVariation);

            // Set MainCategory
            $this->setCategoryOfMatchingSave($oPrepare, $sMainCategory);

            // Set variation_theme if provided
            if ($sVariationTheme !== null && $sVariationTheme !== '') {
                $aVariationTheme = array($sVariationTheme => array());
                $oPrepare->set('variation_theme', json_encode($aVariationTheme));
            }

            // Mark for re-verification
            $oPrepare->set('Verified', 'ERROR');
            MLHelper::gi('PreparedTimestamp')->applyTo($oPrepare);
            $oPrepare->save();

            // Get generated TextId
            $sNewTextId = $oPrepare->get('ShopVariationId');

            // Get prepare data for batch update
            if ($oPrepare->exists()) {
                $aPrepareData = $oPrepare->data(true, false);
            }

            $resultAction[$sFirstProductId] = 'saved';

        } catch (Exception $e) {
            $error[] = array(
                'product' => $sFirstProductId,
                'error' => $e->getMessage()
            );
        }

        // Step 3: Batch update remaining products
        if ($sNewTextId && count($selectedProducts) > 1) {
            $aBatchResult = $this->batchUpdateRemainingProducts(
                $selectedProducts,
                $iMpId,
                $sNewTextId,
                $aPrepareData,
                $sActionType,
                $sMainCategory,
                $sVariationTheme,
                $error
            );
            $resultAction = array_merge($resultAction, $aBatchResult);
        }

        // Step 4: Cleanup unused TextIds — only when the save actually succeeded.
        // If the save failed (no new TextId / errors collected), the products still
        // point at their old TextId, so deleting it here would wipe the previously
        // saved attribute matchings (the "all attributes removed but one" symptom).
        if (empty($error) && $sNewTextId) {
            $this->cleanupUnusedTextIds($aOldTextIds, $error);
        }

        $blSuccess = empty($error);
        return array(
            'success' => $blSuccess,
            'message' => $blSuccess
                ? 'Batch attribute matching saved successfully'
                : 'Failed to batch save attribute matching: ' . $this->formatAttributeMatchingErrors($error),
            'action' => $resultAction,
            'error' => $error,
            'newTextId' => $sNewTextId,
            'selectedProducts' => $selectedProducts
        );
    }

    /**
     * Drops the stored rows a complete payload no longer has, but only rows of the section
     * the payload was sent from.
     *
     * A complete payload is the whole truth only for the React instance that sent it. Temu and
     * Walmart mount two instances on the same ShopVariation, one for the variation dimensions
     * (variation_dim_*) and one for the other attributes, and the save flushes both, each with
     * only its own keys. Treating either payload as the whole matching let the instance that
     * saved last delete the other one's rows. Marketplaces with a single instance have no
     * variation_dim_* keys, so their payload covers one section and every missing key goes.
     *
     * @param array $aShopVariation stored matching, merged with the payload
     * @param array $aCompleteMatching complete payload of one instance
     * @return array
     */
    protected function dropAttributesMissingFromCompleteMatching(array $aShopVariation, array $aCompleteMatching) {
        $aPayloadSections = array();
        foreach (array_keys($aCompleteMatching) as $sKey) {
            $aPayloadSections[$this->getAttributeMatchingSection($sKey)] = true;
        }
        foreach (array_keys($aShopVariation) as $sKey) {
            if (!array_key_exists($sKey, $aCompleteMatching)
                && isset($aPayloadSections[$this->getAttributeMatchingSection($sKey)])
            ) {
                unset($aShopVariation[$sKey]);
            }
        }
        return $aShopVariation;
    }

    /**
     * The React instance an attribute key belongs to on forms that split one ShopVariation.
     *
     * @param string|int $sAttributeKey
     * @return string
     */
    protected function getAttributeMatchingSection($sAttributeKey) {
        return strpos((string)$sAttributeKey, 'variation_dim_') === 0 ? 'variationDimensions' : 'attributes';
    }

    /**
     * Whether a matching save also stores the variation group as primary category.
     * False where the attributes do not depend on a category and the group is a placeholder.
     *
     * @return bool
     */
    protected function storesCategoryWithMatching() {
        return true;
    }

    /**
     * @param ML_Database_Model_Table_Prepare_Abstract $oPrepare
     * @param string                                   $sMainCategory
     */
    private function setCategoryOfMatchingSave($oPrepare, $sMainCategory) {
        if ($this->storesCategoryWithMatching()) {
            $oPrepare->set($oPrepare->getPrimaryCategoryFieldName(), $sMainCategory);
        }
    }

    /**
     * Whether this marketplace stores the matching directly in ShopVariation.
     *
     * @return bool
     */
    private function usesDirectShopVariationStorage() {
        $oDb = MLDatabase::getDbInstance();
        $sPrepareTable = $this->getPrepareTableName();

        return $oDb->columnExistsInTable('ShopVariation', $sPrepareTable)
            && !$oDb->columnExistsInTable('ShopVariationId', $sPrepareTable);
    }

    /**
     * Amazon/Kaufland use PrepareType, while Temu uses preparetype.
     * The DESC-based column lookup compares names case-sensitively.
     *
     * @param string $sTableName
     * @return bool
     */
    private function prepareTableHasPrepareTypeColumn($sTableName) {
        $oDb = MLDatabase::getDbInstance();
        return $oDb->columnExistsInTable('preparetype', $sTableName)
            || $oDb->columnExistsInTable('PrepareType', $sTableName);
    }

    /**
     * Save or delete one matching on every selected direct-storage prepare row.
     *
     * @param array       $selectedProducts
     * @param int         $iMpId
     * @param string      $sAttributeKey
     * @param string      $sActionType
     * @param array|null  $aAttributeData
     * @param string      $sMainCategory
     * @param string|null $sVariationTheme
     * @return array
     */
    private function saveDirectAttributeMatching($selectedProducts, $iMpId, $sAttributeKey, $sActionType, $aAttributeData, $sMainCategory, $sVariationTheme) {
        $error = array();
        $resultAction = array();

        foreach ($selectedProducts as $selectedProduct) {
            if (empty($selectedProduct['pID'])) {
                continue;
            }
            $sProductId = $selectedProduct['pID'];

            try {
                $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
                $oPrepare->set('mpid', $iMpId);
                $oPrepare->set($oPrepare->getProductIdFieldName(), $sProductId);
                if ($this->prepareTableHasPrepareTypeColumn($oPrepare->getTableName())) {
                    $oPrepare->set('preparetype', $this->getSelectionNameValue());
                }

                $aShopVariation = array();
                if ($oPrepare->exists()) {
                    $aLoaded = $oPrepare->get('ShopVariation');
                    if (is_array($aLoaded)) {
                        $aShopVariation = $aLoaded;
                    }
                }

                if ($sActionType === 'delete') {
                    if (isset($aShopVariation[$sAttributeKey])) {
                        unset($aShopVariation[$sAttributeKey]);
                        $resultAction[$sProductId] = 'deleted';
                    } else {
                        $resultAction[$sProductId] = 'noop';
                    }
                } else {
                    $aShopVariation[$sAttributeKey] = $aAttributeData;
                    $resultAction[$sProductId] = 'updated';
                }

                $aShopVariation = $this->pruneStaleChildAttributes($aShopVariation, $sMainCategory);
                $oPrepare->set('ShopVariation', $aShopVariation);
                $this->setCategoryOfMatchingSave($oPrepare, $sMainCategory);
                $this->setDirectStorageVariationTheme($oPrepare, $sVariationTheme);
                $oPrepare->set('Verified', 'ERROR');
                $oPrepare->save();
            } catch (Exception $e) {
                unset($resultAction[$sProductId]);
                $error[] = array(
                    'product' => $sProductId,
                    'error' => $e->getMessage(),
                    'errorTrace' => $e->getFile().':'.$e->getLine()."\n".$e->getTraceAsString()
                );
            }
        }

        $blSuccess = empty($error);
        return array(
            'success' => $blSuccess,
            'message' => $blSuccess
                ? 'Attribute matching ' . ($sActionType === 'delete' ? 'deleted' : 'saved') . ' successfully'
                : 'Failed to ' . ($sActionType === 'delete' ? 'delete' : 'save')
                . ' attribute matching for "' . $sAttributeKey . '": ' . $this->formatAttributeMatchingErrors($error),
            'action' => $resultAction,
            'error' => $error,
            'newTextId' => null,
            'selectedProducts' => $selectedProducts
        );
    }

    /**
     * Merge a complete React batch into every selected direct-storage row.
     *
     * @param array       $selectedProducts
     * @param int         $iMpId
     * @param array       $aAttributesData
     * @param string      $sMainCategory
     * @param string|null $sVariationTheme
     * @return array
     */
    private function saveDirectAttributeMatchingBatch($selectedProducts, $iMpId, $aAttributesData, $sMainCategory, $sVariationTheme) {
        $error = array();
        $resultAction = array();

        foreach ($selectedProducts as $selectedProduct) {
            if (empty($selectedProduct['pID'])) {
                continue;
            }
            $sProductId = $selectedProduct['pID'];

            try {
                $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
                $oPrepare->set('mpid', $iMpId);
                $oPrepare->set($oPrepare->getProductIdFieldName(), $sProductId);
                if ($this->prepareTableHasPrepareTypeColumn($oPrepare->getTableName())) {
                    $oPrepare->set('preparetype', $this->getAttributeMatchingSavePrepareType());
                }

                $aShopVariation = array();
                if ($oPrepare->exists()) {
                    $aLoaded = $oPrepare->get('ShopVariation');
                    if (is_array($aLoaded)) {
                        $aShopVariation = $aLoaded;
                    }
                }

                foreach ($aAttributesData as $sAttributeKey => $aAttributeData) {
                    $blIncomingHasCode = is_array($aAttributeData)
                        && isset($aAttributeData['Code'])
                        && $aAttributeData['Code'] !== '';
                    $blExistingHasCode = isset($aShopVariation[$sAttributeKey])
                        && is_array($aShopVariation[$sAttributeKey])
                        && isset($aShopVariation[$sAttributeKey]['Code'])
                        && $aShopVariation[$sAttributeKey]['Code'] !== '';
                    if (!$blIncomingHasCode && $blExistingHasCode) {
                        continue;
                    }
                    $aShopVariation[$sAttributeKey] = $aAttributeData;
                }

                $aShopVariation = $this->pruneStaleChildAttributes($aShopVariation, $sMainCategory);
                $oPrepare->set('ShopVariation', $aShopVariation);
                $this->setCategoryOfMatchingSave($oPrepare, $sMainCategory);
                $this->setDirectStorageVariationTheme($oPrepare, $sVariationTheme);
                $oPrepare->set('Verified', 'ERROR');
                $oPrepare->save();
                $resultAction[$sProductId] = 'saved';
            } catch (Exception $e) {
                $error[] = array(
                    'product' => $sProductId,
                    'error' => $e->getMessage(),
                    'errorTrace' => $e->getFile().':'.$e->getLine()."\n".$e->getTraceAsString()
                );
            }
        }

        $blSuccess = empty($error);
        return array(
            'success' => $blSuccess,
            'message' => $blSuccess
                ? 'Batch attribute matching saved successfully'
                : 'Failed to batch save attribute matching: ' . $this->formatAttributeMatchingErrors($error),
            'action' => $resultAction,
            'error' => $error,
            'newTextId' => null,
            'selectedProducts' => $selectedProducts
        );
    }

    /**
     * Persist an optional variation theme only when the direct-storage schema has it.
     *
     * @param ML_Database_Model_Table_Prepare_Abstract $oPrepare
     * @param string|null                              $sVariationTheme
     */
    private function setDirectStorageVariationTheme($oPrepare, $sVariationTheme) {
        if ($sVariationTheme !== null
            && $sVariationTheme !== ''
            && MLDatabase::getDbInstance()->columnExistsInTable('variation_theme', $oPrepare->getTableName())
        ) {
            $oPrepare->set('variation_theme', json_encode(array($sVariationTheme => array())));
        }
    }

    /**
     * Loads the currently stored ShopVariation matching for a product so that saves can MERGE
     * into it instead of replacing it. Falls back to the global variation matching when the
     * product has no per-product ShopVariation yet. Same load strategy as processFirstProduct().
     *
     * @param int $iMpId
     * @param string $sProductId
     * @param string $sMainCategory
     * @return array
     */
    private function loadExistingShopVariation($iMpId, $sProductId, $sMainCategory) {
        $aShopVariation = array();

        $sProductIdField = $this->getPrepareProductIdFieldName();
        $sSql = "SELECT ShopVariationId FROM " . $this->getPrepareTableName() . "
                 WHERE mpID = '" . MLDatabase::getDbInstance()->escape($iMpId) . "'
                 AND {$sProductIdField} = '" . MLDatabase::getDbInstance()->escape($sProductId) . "'";
        $aExistingRow = MLDatabase::getDbInstance()->fetchRow($sSql);

        if ($aExistingRow && !empty($aExistingRow['ShopVariationId'])) {
            try {
                $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                $oLongText->set('TextId', $aExistingRow['ShopVariationId']);
                $oLongText->set('ReferenceFieldName', 'shopvariation');
                if ($oLongText->exists()) {
                    $aLoaded = $oLongText->get('Value');
                    if (is_array($aLoaded)) {
                        $aShopVariation = $aLoaded;
                    }
                }
            } catch (Exception $oEx) {
                $aShopVariation = array();
            }
        }

        // No per-product ShopVariation yet -> fall back to the global variation matching,
        // so a save preserves attributes that only exist there so far.
        if (empty($aShopVariation)) {
            $aShopVariation = $this->getAttributesFromDB($sMainCategory, '');
            if (!is_array($aShopVariation)) {
                $aShopVariation = array();
            }
        }

        return $aShopVariation;
    }

    /**
     * Process single attribute save - common logic extracted from reactActionSaveAttributeMatching
     *
     * @param array $selectedProducts Selected products
     * @param int $iMpId Marketplace ID
     * @param string $sAttributeKey Attribute key
     * @param string $sActionType Action type ('save' or 'delete')
     * @param array|null $aAttributeData Attribute data
     * @param string $sMainCategory Main category
     * @param string|null $sVariationTheme Variation theme
     * @param array &$error Error array reference
     * @return array Result with newTextId, prepareData, resultAction
     */
    private function processSingleAttributeSave($selectedProducts, $iMpId, $sAttributeKey, $sActionType, $aAttributeData, $sMainCategory, $sVariationTheme, &$error) {
        // Step 1: Collect old TextIds
        $aOldTextIds = $this->collectOldTextIds($selectedProducts, $iMpId, $error);

        // Step 2: Process the first product
        $aFirstProductResult = $this->processFirstProduct(
            reset($selectedProducts),
            $iMpId,
            $sAttributeKey,
            $sActionType,
            $aAttributeData,
            $sMainCategory,
            $sVariationTheme,
            $error
        );

        $sNewTextId = $aFirstProductResult['newTextId'];
        $aPrepareData = $aFirstProductResult['prepareData'];
        $resultAction = $aFirstProductResult['resultAction'];

        // Step 3: Batch update remaining products
        if ($sNewTextId && count($selectedProducts) > 1) {
            $aBatchResult = $this->batchUpdateRemainingProducts(
                $selectedProducts,
                $iMpId,
                $sNewTextId,
                $aPrepareData,
                $sActionType,
                $sMainCategory,
                $sVariationTheme,
                $error
            );
            $resultAction = array_merge($resultAction, $aBatchResult);
        }

        // Step 4: Cleanup unused TextIds — only when the save actually succeeded.
        // If the save failed (no new TextId / errors collected), the products still
        // point at their old TextId, so deleting it here would wipe the previously
        // saved attribute matchings (the "all attributes removed but one" symptom).
        if (empty($error) && $sNewTextId) {
            $this->cleanupUnusedTextIds($aOldTextIds, $error);
        }

        return array(
            'newTextId' => $sNewTextId,
            'prepareData' => $aPrepareData,
            'resultAction' => $resultAction
        );
    }

    /**
     * Build a human-readable message from the collected $error array so the real
     * failure reason is surfaced to the React component instead of a misleading
     * "saved successfully" message.
     *
     * @param array $error Error array collected during the save steps
     * @return string
     */
    private function formatAttributeMatchingErrors($error) {
        $aMessages = array();
        foreach ((array) $error as $aErr) {
            if (is_array($aErr) && isset($aErr['error'])) {
                $sMsg = is_scalar($aErr['error']) ? (string) $aErr['error'] : json_encode($aErr['error']);
                // Include the originating file:line (first line of errorTrace) so the
                // exact source of warnings/exceptions is visible in the React error.
                if (!empty($aErr['errorTrace'])) {
                    $sLocation = strtok((string) $aErr['errorTrace'], "\n");
                    if ($sLocation !== false && $sLocation !== '') {
                        $sMsg .= ' [' . $sLocation . ']';
                    }
                }
                $aMessages[] = $sMsg;
            } elseif (is_scalar($aErr)) {
                $aMessages[] = (string) $aErr;
            }
        }
        return empty($aMessages) ? 'Unknown error' : implode('; ', $aMessages);
    }

    /**
     * Step 1: Collect old TextIds from selected products using single query
     *
     * @param array $selectedProducts List of selected products
     * @param int $iMpId Marketplace ID
     * @param array &$error Error array reference
     * @return array Old TextIds (TextId => true)
     */
    private function collectOldTextIds($selectedProducts, $iMpId, &$error) {
        $aOldTextIds = array();

        try {
            $aProductIds = array();
            foreach ($selectedProducts as $selectedProduct) {
                if (!empty($selectedProduct['pID'])) {
                    $aProductIds[] = $selectedProduct['pID'];
                }
            }

            if (!empty($aProductIds)) {
                // Single query to get all old TextIds for selected products
                $sProductIdsPlaceholders = "'" . implode("','", array_map(array(MLDatabase::getDbInstance(), 'escape'), $aProductIds)) . "'";
                $sProductIdField = $this->getPrepareProductIdFieldName();
                $sSql = "SELECT DISTINCT ShopVariationId
                         FROM " . $this->getPrepareTableName() . "
                         WHERE mpID = '" . MLDatabase::getDbInstance()->escape($iMpId) . "'
                         AND {$sProductIdField} IN ({$sProductIdsPlaceholders})
                         AND ShopVariationId IS NOT NULL
                         AND ShopVariationId != ''";

                $aOldTextIdRows = MLDatabase::getDbInstance()->fetchArray($sSql);
                foreach ($aOldTextIdRows as $aRow) {
                    $aOldTextIds[$aRow['ShopVariationId']] = true;
                }
            }
        } catch (Exception $e) {
            $error[] = array(
                'step' => 'collect_old_textids',
                'error' => $e->getMessage()
            );
        }

        return $aOldTextIds;
    }

    /**
     * Step 2: Process first product to generate new TextId
     *
     * @param array $firstProduct First product data
     * @param int $iMpId Marketplace ID
     * @param string $sAttributeKey Attribute key to save/delete
     * @param string $sActionType 'save' or 'delete'
     * @param array|null $aAttributeData Attribute data to save
     * @param string $sMainCategory Primary category (main category)
     * @param string|null $sVariationTheme Variation theme (e.g., "SIZE/COLOR")
     * @param array &$error Error array reference
     * @return array Array with 'newTextId' and 'resultAction'
     */
    private function processFirstProduct($firstProduct, $iMpId, $sAttributeKey, $sActionType, $aAttributeData, $sMainCategory, $sVariationTheme, &$error) {
        $sNewTextId = null;
        $aPrepareData = null;
        $resultAction = array();

        if (!$firstProduct) {
            return array('newTextId' => $sNewTextId, 'prepareData' => $aPrepareData, 'resultAction' => $resultAction);
        }

        try {
            $sProductId = $firstProduct['pID'];

            /** @var $oPrepare ML_Database_Model_Table_Prepare_Abstract */
            $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());

            /**
             * IMPORTANT: Load existing ShopVariation data directly from database
             *
             * WHY THIS APPROACH IS NEEDED:
             * The Prepare model has a critical bug when loading existing records:
             * - When you call set('mpid', ...) and set('productsid', ...) BEFORE calling get()
             * - The model's internal load() mechanism gets confused
             * - Even though exists() returns true, get('ShopVariation') returns NULL
             * - The aData array gets populated with keys but NULL values
             *
             * SYMPTOMS OF THIS BUG:
             * - Database shows ShopVariationId = "abc123..." (has value)
             * - $oPrepare->get('ShopVariationId') returns NULL
             * - $oPrepare->get('ShopVariation') returns NULL
             * - Raw SQL query shows data exists
             * - Model's aData array has the field name but value is NULL
             *
             * ROOT CAUSE:
             * The parent model class (ML_Database_Model_Table_Abstract) has a complex
             * load() mechanism that gets disrupted when key fields are set() before load().
             * When set() is called on key fields:
             * 1. The model marks those fields as "modified" in memory
             * 2. When get() is called, it triggers load()
             * 3. But load() sees some fields are already "set", so it doesn't fully populate aData
             * 4. Result: Fields exist in aData but with NULL values
             *
             * SOLUTION:
             * Bypass the model entirely for loading:
             * 1. Query database directly to get ShopVariationId
             * 2. Load from PrepareLongText directly using that TextId
             * 3. Then use the model ONLY for saving (not loading)
             *
             * HOW TO IDENTIFY SIMILAR ISSUES:
             * - Symptoms: get() returns NULL but database has data
             * - Debug: Check if set() was called on key fields before get()
             * - Solution: Load data directly via SQL before using model
             *
             * LESSON LEARNED:
             * Never call set() on key fields before calling get() on other fields
             * in the same model instance. Either:
             * A) Load first, then set() and save()
             * B) Bypass model's get() and query database directly (this approach)
             */
            $sProductIdField = $this->getPrepareProductIdFieldName();
            $sSql = "SELECT ShopVariationId FROM " . $this->getPrepareTableName() . "
                     WHERE mpID = '" . MLDatabase::getDbInstance()->escape($iMpId) . "'
                     AND {$sProductIdField} = '" . MLDatabase::getDbInstance()->escape($sProductId) . "'";
            $aExistingRow = MLDatabase::getDbInstance()->fetchRow($sSql);

            $aShopVariation = array();
            if ($aExistingRow && !empty($aExistingRow['ShopVariationId'])) {
                // Load existing data from PrepareLongText table
                $sExistingTextId = $aExistingRow['ShopVariationId'];

                try {
                    $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                    $oLongText->set('TextId', $sExistingTextId);
                    $oLongText->set('ReferenceFieldName', 'shopvariation');
                    if ($oLongText->exists()) {
                        $aShopVariation = $oLongText->get('Value');
                    }
                } catch (Exception $oEx) {
                    // If loading fails, start with empty array
                    $aShopVariation = array();
                }
            }

            /**
             * IMPORTANT: If ShopVariation is empty in amazon_prepare, load from amazon_variationmatching
             *
             * WHY THIS IS NEEDED:
             * When user first opens the page, attribute matching data might only exist in
             * amazon_variationmatching table (not yet in amazon_prepare). If user then changes
             * just one attribute, we need to preserve all other attributes from variationmatching.
             *
             * SCENARIO:
             * 1. User opens page - attributes loaded from amazon_variationmatching
             * 2. User changes attribute "color" only
             * 3. Without this check: Only "color" would be saved, other attributes lost
             * 4. With this check: Load all attributes from variationmatching, then merge "color" change
             *
             * SOLUTION:
             * If amazon_prepare has no ShopVariation data, check amazon_variationmatching table
             * and load existing attribute matching from there as base data.
             */
            if (empty($aShopVariation)) {
                $sCustomIdentifier = ''; // Can be extended to support custom identifiers if needed
                $aShopVariation = $this->getAttributesFromDB($sMainCategory, $sCustomIdentifier);
                if (!is_array($aShopVariation)) {
                    $aShopVariation = array();
                }
            }

            // Now set up the model for saving (not loading!)
            $oPrepare->set('mpid', $iMpId);
            $oPrepare->set($oPrepare->getProductIdFieldName(), $sProductId);
            if ($this->prepareTableHasPrepareTypeColumn($oPrepare->getTableName())) {
                $oPrepare->set('preparetype', $this->getSelectionNameValue());
            }

            // Apply action (delete or save)
            if ($sActionType === 'delete') {
                if (isset($aShopVariation[$sAttributeKey])) {
                    unset($aShopVariation[$sAttributeKey]);
                    $resultAction[$sProductId] = 'deleted';
                }
            } else {
                $aShopVariation[$sAttributeKey] = $aAttributeData;
                $resultAction[$sProductId] = 'updated';
            }

            if ($this->prepareTableHasPrepareTypeColumn($oPrepare->getTableName())) {
                // Now set preparetype AFTER loading existing data
                $oPrepare->set('preparetype', $this->getSelectionNameValue());
            }
            // Prune child attributes orphaned by the current parent selection before
            // persisting. The merge above is intentionally non-destructive, so a child
            // whose parent value changed would otherwise linger in the stored record.
            $aShopVariation = $this->pruneStaleChildAttributes($aShopVariation, $sMainCategory);

            // Save ShopVariation
            $oPrepare->set('ShopVariation', $aShopVariation);

            // Save MainCategory (MainCategory)
            $this->setCategoryOfMatchingSave($oPrepare, $sMainCategory);

            // Save variation_theme if provided (as JSON: {"SIZE/COLOR":[]})
            if ($sVariationTheme !== null && $sVariationTheme !== '') {
                $aVariationTheme = array($sVariationTheme => array());
                $oPrepare->set('variation_theme', json_encode($aVariationTheme));
            }

            // Mark product for re-verification since attribute matching changed
            $oPrepare->set('Verified', 'ERROR');
            MLHelper::gi('PreparedTimestamp')->applyTo($oPrepare);
            $oPrepare->save();

            // Get the new TextId that was generated
            $sNewTextId = $oPrepare->get('ShopVariationId');

            // Get all prepare data from first product to use as template for remaining products
            $aPrepareData = null;
            if ($oPrepare->exists()) {
                $aPrepareData = $oPrepare->data(true, false);
            }

        } catch (Exception $e) {
            $error[] = array(
                'product' => $sProductId,
                'error' => $e->getMessage(),
                'errorTrace' => $e->getFile().':'.$e->getLine()."\n".$e->getTraceAsString()
            );
        }

        return array(
            'newTextId'    => $sNewTextId,
            'prepareData'  => $aPrepareData,
            'resultAction' => $resultAction
        );
    }

    /**
     * Step 3: Batch update remaining products with same TextId
     *
     * Uses the complete data from the first product as a template, only changing ProductsID
     * for each remaining product. This ensures all fields from the first product (Description,
     * Bulletpoint, etc.) are copied to remaining products.
     *
     * @param array $selectedProducts All selected products
     * @param int $iMpId Marketplace ID
     * @param string $sNewTextId New TextId to assign
     * @param array|null $aPrepareData Complete prepare data from first product (from $oPrepare->data())
     * @param string $sActionType 'save' or 'delete'
     * @param string $sMainCategory Primary category (main category)
     * @param string|null $sVariationTheme Variation theme (e.g., "SIZE/COLOR")
     * @param array &$error Error array reference
     * @return array Result actions for updated products
     */
    private function batchUpdateRemainingProducts($selectedProducts, $iMpId, $sNewTextId, $aPrepareData, $sActionType, $sMainCategory, $sVariationTheme, &$error) {
        $resultAction = array();
        $batchUpdateData = array();

        // Prepare batch update data for remaining products
        $remainingProducts = array_slice($selectedProducts, 1);

        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $sProductIdField = $oPrepare->getProductIdFieldName();
        foreach ($remainingProducts as $selectedProduct) {
            $sProductId = $selectedProduct['pID'];
            $aProductData = array_merge(array(
                'mpID' => $iMpId,
                $sProductIdField => $sProductId,
                'ShopVariationId' => $sNewTextId,
                'ShopVariation' => null,
                'Verified'      => 'ERROR',
                'PreparedTS'    => date('Y-m-d H:i:s'),
            ), MLHelper::gi('PreparedTimestamp')->getData());
            if ($this->storesCategoryWithMatching()) {
                $aProductData[$oPrepare->getPrimaryCategoryFieldName()] = $sMainCategory;
            }
            if ($this->prepareTableHasPrepareTypeColumn($oPrepare->getTableName())) {
                $aProductData['PrepareType'] = $this->getAttributeMatchingSavePrepareType();
            }

            // Add variation_theme if provided
            if ($sVariationTheme !== null && $sVariationTheme !== '') {
                $aVariationTheme = array($sVariationTheme => array());
                $aProductData['variation_theme'] = json_encode($aVariationTheme);
            }


            $batchUpdateData[] = $aProductData;
            $resultAction[$sProductId] = $sActionType === 'delete' ? 'deleted' : 'updated';
        }

        // Execute batch update using INSERT ... ON DUPLICATE KEY UPDATE
        if (!empty($batchUpdateData)) {
            try {
                // Update every column of the batch rows except the primary keys
                $aFieldsToUpdate = array_keys($batchUpdateData[0]);

                // Exclude primary keys from update list
                $aFieldsToUpdate = array_diff($aFieldsToUpdate, array('mpID', $sProductIdField));

                MLDatabase::getDbInstance()->batchinsert(
                    $this->getPrepareTableName(),
                    $batchUpdateData, false, // Don't use REPLACE
                    array_values($aFieldsToUpdate) // Use INSERT ... ON DUPLICATE KEY UPDATE
                );
            } catch (Exception $e) {
                $error[] = array(
                    'batch_update' => 'failed',
                    'error' => $e->getMessage()
                );
            }
        }

        return $resultAction;
    }

    /**
     * Step 4: Delete unused old TextIds from PrepareLongText
     *
     * @param array $aOldTextIds Old TextIds to check (TextId => true)
     * @param array &$error Error array reference
     */
    private function cleanupUnusedTextIds($aOldTextIds, &$error) {
        if (empty($aOldTextIds)) {
            return;
        }

        try {
            $aOldTextIdsList = array_keys($aOldTextIds);

            // Check which old TextIds are still being used by ANY product
            $sTextIdsPlaceholders = "'" . implode("','", array_map(array(MLDatabase::getDbInstance(), 'escape'), $aOldTextIdsList)) . "'";
            $sSql = "SELECT ShopVariationId, COUNT(*) as cnt
                     FROM " . $this->getPrepareTableName() . "
                     WHERE ShopVariationId IN ({$sTextIdsPlaceholders})
                     GROUP BY ShopVariationId";

            $aStillUsed = MLDatabase::getDbInstance()->fetchArray($sSql);
            $aStillUsedSet = array();
            foreach ($aStillUsed as $aRow) {
                $aStillUsedSet[$aRow['ShopVariationId']] = true;
            }

            // Delete TextIds that are no longer used by any product
            foreach ($aOldTextIdsList as $sOldTextId) {
                if (!isset($aStillUsedSet[$sOldTextId])) {
                    $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
                    $oLongText->set('TextId', $sOldTextId);
                    $oLongText->set('ReferenceFieldName', 'shopvariation');
                    if ($oLongText->exists()) {
                        $oLongText->delete();
                    }
                }
            }
        } catch (Exception $oEx) {
            $error[] = array(
                'cleanup' => 'failed',
                'error' => $oEx->getMessage()
            );
        }
    }


    public function getRequestField($sName = null, $blOptional = false)
    {
        if (count($this->aRequestFields) == 0) {
            $this->aRequestFields = $this->getRequest($this->sFieldPrefix);
            $this->aRequestFields = is_array($this->aRequestFields) ? $this->aRequestFields : array();
        }

        return parent::getRequestField($sName, $blOptional);
    }

    /**
     * @return int
     */
    public function getNumberOfMaxAdditionalAttributes()
    {
        return $this->numberOfMaxAdditionalAttributes;
    }

    protected function getSelectionNameValue()
    {
        return 'apply';
    }

    /**
     * Initial React hydration may materialize a displayed global or bulk matching, but it must
     * never overwrite a product-specific matching that already exists.
     *
     * @return bool
     */
    protected function isMissingOnlyAttributeMatchingInitialization()
    {
        return MLRequest::gi()->data('initializationMode') === 'missingOnly';
    }

    /**
     * Initial materialization always belongs to the normal preparation workflow. In
     * marketplaces with separate match/apply modes it must not create a manual/auto match row.
     *
     * @return string
     */
    protected function getAttributeMatchingSavePrepareType()
    {
        return $this->isMissingOnlyAttributeMatchingInitialization()
            ? 'apply'
            : $this->getSelectionNameValue();
    }

    /**
     * Keep only products without persisted matching in the normal apply workflow.
     * Existing manual/auto rows must never be converted by initial React hydration,
     * even if their attribute matching is empty.
     * A single query is used so bulk initialization does not add one lookup per product.
     *
     * @param array  $selectedProducts
     * @param int    $iMpId
     * @param string $sReferenceField Deduplicated long-text reference field
     * @param string $sStorageField   Direct-storage matching field
     * @return array
     * @throws Exception When the existing-row lookup fails
     */
    protected function filterProductsForAttributeMatchingInitialization(
        $selectedProducts,
        $iMpId,
        $sReferenceField,
        $sStorageField
    ) {
        if (!$this->isMissingOnlyAttributeMatchingInitialization()) {
            return $selectedProducts;
        }

        $aProductIds = array();
        foreach ($selectedProducts as $aSelectedProduct) {
            if (isset($aSelectedProduct['pID']) && $aSelectedProduct['pID'] !== '') {
                $aProductIds[] = $aSelectedProduct['pID'];
            }
        }
        if (empty($aProductIds)) {
            return array();
        }

        $oDb = MLDatabase::getDbInstance();
        $sPrepareTable = $this->getPrepareTableName();
        $sProductIdField = $this->getPrepareProductIdFieldName();
        $blUsesReference = $oDb->columnExistsInTable($sReferenceField, $sPrepareTable);
        $sPersistedField = $blUsesReference ? $sReferenceField : $sStorageField;
        if (!$oDb->columnExistsInTable($sPersistedField, $sPrepareTable)) {
            throw new Exception('Cannot determine persisted attribute matching field');
        }

        // a row saved before the reference column existed still holds its matching inline
        $blHasLegacyValue = $blUsesReference && $oDb->columnExistsInTable($sStorageField, $sPrepareTable);
        $sLegacyField = $blHasLegacyValue ? ', ' . $sStorageField : '';

        $sProductIds = "'" . implode("','", array_map(array($oDb, 'escape'), $aProductIds)) . "'";
        $blHasPrepareType = $this->prepareTableHasPrepareTypeColumn($sPrepareTable);
        $sModeField = $blHasPrepareType ? ', PrepareType AS PrepareType' : '';
        $sSql = "SELECT {$sProductIdField}, {$sPersistedField}{$sLegacyField}{$sModeField}
                 FROM {$sPrepareTable}
                 WHERE mpID = '" . $oDb->escape($iMpId) . "'
                 AND {$sProductIdField} IN ({$sProductIds})";

        $aRows = $oDb->fetchArray($sSql);
        if ($aRows === false) {
            throw new Exception('Failed to load existing attribute matching rows');
        }

        $aProductsWithMatching = array();
        foreach ($aRows as $aRow) {
            if (!isset($aRow[$sProductIdField]) || !array_key_exists($sPersistedField, $aRow)) {
                continue;
            }
            if ($blHasPrepareType && isset($aRow['PrepareType'])
                && $aRow['PrepareType'] !== '' && $aRow['PrepareType'] !== 'apply') {
                $aProductsWithMatching[(string) $aRow[$sProductIdField]] = true;
                continue;
            }
            $mPersistedValue = $aRow[$sPersistedField];
            $blHasMatching = $blUsesReference
                ? $mPersistedValue !== null && $mPersistedValue !== ''
                : $this->hasStoredAttributeMatchingValue($mPersistedValue);
            if (!$blHasMatching && $blHasLegacyValue && isset($aRow[$sStorageField])) {
                $blHasMatching = $this->hasStoredAttributeMatchingValue($aRow[$sStorageField]);
            }
            if ($blHasMatching) {
                $aProductsWithMatching[(string) $aRow[$sProductIdField]] = true;
            }
        }

        $aMissingProducts = array();
        foreach ($selectedProducts as $aSelectedProduct) {
            $sProductId = isset($aSelectedProduct['pID']) ? (string) $aSelectedProduct['pID'] : '';
            if ($sProductId !== '' && !isset($aProductsWithMatching[$sProductId])) {
                $aMissingProducts[] = $aSelectedProduct;
            }
        }

        return $aMissingProducts;
    }

    /**
     * @param mixed $mValue
     * @return bool
     */
    private function hasStoredAttributeMatchingValue($mValue)
    {
        if (is_array($mValue)) {
            return !empty($mValue);
        }
        if ($mValue === null || $mValue === '') {
            return false;
        }
        if (!is_string($mValue)) {
            return !empty($mValue);
        }

        $sValue = trim($mValue);
        if ($sValue === '' || $sValue === 'null' || $sValue === '[]' || $sValue === '{}') {
            return false;
        }

        $mDecoded = json_decode($sValue, true);
        return json_last_error() === JSON_ERROR_NONE ? !empty($mDecoded) : true;
    }

    public function getModificationDate()
    {
        $aRows = $this->oPrepareList->getList();
        return count($aRows) > 0 ? current($aRows)->get(MLDatabase::getPrepareTableInstance()->getPreparedTimestampFieldName()) : '';
    }

    protected function getCustomIdentifier()
    {
        $sCustomIdentifier = $this->getRequestField('customidentifier');
        return !empty($sCustomIdentifier) ? $sCustomIdentifier : '';
    }

    /**
     * Remove Hint like "Zusatzfelder:" or "Eigenschaften:"
     * @param $aValue
     */
    protected function removeCustomAttributeHint(&$aValue) {
        // if custom attribute and not empty
        if (isset($aValue['CustomAttributeNameCode']) && $aValue['Code'] != '') {
            $sDelimiter = ': ';
            $aExplode = explode($sDelimiter, $aValue['AttributeName']);
            if (!empty($aExplode)) {
                $aValue['AttributeName']= str_replace($aExplode[0].$sDelimiter, '', $aValue['AttributeName']);
            }
        }
    }

    protected function validateCustomAttributes(
        $key,
        &$value,
        &$previouslyMatchedAttributes,
        &$aErrors,
        &$emptyCustomName,
        $savePrepare,
        $isSelectedAttribute,
        &$numberOfMatchedAdditionalAttributes
    ) {
        if (!isset($value['CustomAttributeNameCode']) || $value['Code'] == '') {
            $previouslyMatchedAttributes[$key] = $value;
            return;
        }

        $invalidName = false;
        if (strpos($key, 'additional_attribute_') === 0) {
            $numberOfMatchedAdditionalAttributes++;
        }

        if (empty($value['AttributeName'])) {
            if ($this->shouldValidateAttribute($savePrepare, $isSelectedAttribute)) {
                $value['Error'] = true;
            }

            if (!$emptyCustomName && $savePrepare) {
                $aErrors[] = self::getMessage('_prepare_variations_error_empty_custom_attribute_name');
            }
            $emptyCustomName = true;

        } else {
            foreach ($previouslyMatchedAttributes as $previouslyMatchedAttribute) {
                if ($previouslyMatchedAttribute['AttributeName'] === $value['AttributeName']) {
                    $invalidName = true;
                    break;
                }
            }

            if ($invalidName && $this->shouldValidateAttribute($savePrepare, $isSelectedAttribute)) {
                $value['Error'] = true;
                if ($savePrepare) {
                    $aErrors[] = self::getMessage(
                        '_prepare_variations_error_duplicated_custom_attribute_name',
                        array(
                            'attributeName' => $value['AttributeName'],
                            'marketplace' => MLModule::gi()->getMarketPlaceName(false),
                        )
                    );
                }
            }
        }
        $previouslyMatchedAttributes[$key] = $value;
    }

    protected function getCategoryIdentifierValue()
    {
        $aMatching = $this->getRequestField();
        return isset($aMatching['variationgroups.value']) ? $aMatching['variationgroups.value'] : '';
    }

    /**
     * Checks if prepare has any errors which should be considered only if $savePrepare === true (button for saving all
     * data from form is pressed).
     *
     * @param $savePrepare Bool False or code of submitted attribute
     * @return bool
     */
    protected function prepareHasErrors($savePrepare)
    {
        return $savePrepare && !empty($this->oPrepareHelper->aErrors);
    }

    /**
     * Sets prepared status to error if there are any errors
     */
    protected function setPreparedStatusToError()
    {
        $productIDs = array();
        foreach ($this->oPrepareHelper->aErrors as $error) {
            if (is_array($error)) {
                $productIDs[] = $error['product_id'];
                $error = $error['message'];
            }
            MLMessage::gi()->addError(MLI18n::gi()->get($error), null, !MLHttp::gi()->isAjax());
            MLMessage::gi()->addDebug(MLI18n::gi()->get($error));

        }

        $this->setPrepareError();
        $this->setPreparedStatus(false, $productIDs);
    }

    /**
     * Gets the data that is needed for proper validation of attributes when there is some variation theme chosen. All
     * attributes that make variation theme and variation theme code are needed for validation. Code is needed because
     * if code for splitting all variations, or 'null' code is submitted, validation should not be done.
     *
     * @param array $aMatching Used for transmitting variation theme data
     * @return array Data that is needed for variation theme validation
     */
    protected function getVariationThemeValidationData($aMatching)
    {
        $variationThemeAttributes = null;
        $submittedVariationThemeCode = '';

        if (isset($aMatching['variationthemealldata'])) {
            $variationThemes = json_decode(htmlspecialchars_decode($aMatching['variationthemealldata']), true);

            $submittedVariationTheme = array();
            if (isset($aMatching['variationthemecode']) && is_array($aMatching['variationthemecode'])) {
                // When submitting ajax field in V3 submitted value is an array. That array has format :
                // variationthemecode => array($codeOfDependingField => $variationThemeCode);
                $submittedVariationTheme = array_values($aMatching['variationthemecode']);
            }

            $submittedVariationThemeCode = reset($submittedVariationTheme);
            $variationThemeAttributes = array();
            if (isset($variationThemes[$submittedVariationThemeCode]['attributes'])) {
                $variationThemeAttributes = $variationThemes[$submittedVariationThemeCode]['attributes'];

            }
        }

        return array(
            'variationThemeAttributes' => $variationThemeAttributes,
            'submittedVariationThemeCode' => $submittedVariationThemeCode,
        );
    }

    /**
     * Saves variation theme black list. In some marketplaces there is list of attributes that can not be used as
     * variation ones. They are saved in prepare table because later will be used for making the addItems request(split
     * and skip)
     *
     * @param array $aMatching Used for transmitting variation theme blacklist data
     */
    protected function saveVariationThemeBlacklist(&$aMatching)
    {
        if (isset($aMatching['variationthemeblacklist'])) {
            $variationThemeBlacklistHTMLDecoded = htmlspecialchars_decode($aMatching['variationthemeblacklist']);
            $variationThemeBlacklist = json_decode($variationThemeBlacklistHTMLDecoded, true);

            $this->oPrepareList->set('VariationThemeBlacklist', $variationThemeBlacklist);
            unset($aMatching['variationthemeblacklist']);
        }
    }

    /**
     * @param array $aMatching
     * @param string $identifier
     * @return string
     */
    protected function getIdentifier($aMatching)
    {
        $identifier = $this->getCategoryIdentifierValue();
        if (empty($identifier) && !empty($aMatching['variationgroups'])) {
            $variationGroupKeys = array_keys($aMatching['variationgroups']);
            $identifier = array_shift($variationGroupKeys);
        }

        if ($identifier === 'new') {
            $identifier = $aMatching['variationgroups.code'];
        }

        return $identifier;
    }

    protected function attributeIsMatched($value) {
        return  $value['Code'] !== '' && (!empty($value['Values']) || (isset($value['Values']) && $value['Values'] === '0'));
    }

    /**
     * Sets validated data for mandatory or variation theme attributes.
     *
     * @param array $attributeProperties Properties of an attribute that is being validated
     * @param bool $isVariationThemeAttribute Flag for checking whether it is an attribute from variation theme
     * @param mixed $savePrepare Bool False or code of submitted attribute
     * @param bool $isSelectedAttribute Flag representing whether it is an attribute on which save or delete is invoked
     * @param string $attributeName Name of an attribute needed for error log
     * @param array $aMatching Whole matching
     * @param array $aErrors Whole errors array that will be returned to client
     * @param string $key Code for unset from matching
     */
    protected function setValidatedDataForRequiredOrVariationThemeAttribute(
        &$attributeProperties,
        $isVariationThemeAttribute,
        $savePrepare,
        $isSelectedAttribute,
        $attributeName,
        &$aMatching,
        &$aErrors,
        $key
    ) {
        if ($this->attributeIsMatched($attributeProperties)) {
            return;
        }

        if ($this->isRequiredAttribute($attributeProperties, $isVariationThemeAttribute)) {
            $this->setPreparedStatus(false);

            if ($this->shouldValidateAttribute($savePrepare, $isSelectedAttribute)) {
                $attributeProperties['Error'] = true;

                if ($savePrepare) {
                    $aErrors = $this->setMissingRequiredAttrbiteError($attributeName, $aErrors);
                }
            }
        }

        // $key should be unset whenever item does not have any errors and condition
        // (isset($value['Required']) && $value['Required'] && $savePrepare) is not true. That way only required data
        // or data with errors will be saved to DB.
        if ((!$this->isRequiredAttribute($attributeProperties, $isVariationThemeAttribute) || !$savePrepare) &&
            empty($attributeProperties['Error'])
        ) {
            unset($aMatching[$key]);
        }

        // Unset previous values if code is empty (can happen when user click on "-" attribute button
        $attributeProperties['Values'] = array();
    }

    /**
     * Sets attribute properties when no selection code is submitted.
     *
     * @param array $attributeProperties Properties of an attribute that is being validated
     * @param bool $isVariationThemeAttribute Flag for checking whether it is an attribute from variation theme
     * @param mixed $savePrepare Bool False or code of submitted attribute
     * @param bool $isSelectedAttribute Flag representing whether it is an attribute on which save or delete is invoked
     * @param string $attributeName Name of an attribute needed for error log
     * @param array $aErrors Whole errors array that will be returned to client
     */
    protected function setValidatedNoSelectionAttribute(
        &$attributeProperties,
        $isVariationThemeAttribute,
        $savePrepare,
        $isSelectedAttribute,
        $attributeName,
        &$aErrors
    ) {
        if ($attributeProperties['Values']['0']['Shop']['Key'] !== 'noselection' &&
            $attributeProperties['Values']['0']['Marketplace']['Key'] !== 'noselection'
        ) {
            return;
        }

        unset($attributeProperties['Values']['0']);

        if (empty($attributeProperties['Values']) &&
            $this->isRequiredAttribute($attributeProperties, $isVariationThemeAttribute) &&
            $this->shouldValidateAttribute($savePrepare, $isSelectedAttribute)
        ) {
            if ($savePrepare) {
                $aErrors[] = self::getMessage('_prepare_variations_error_text',
                    array('attribute_name' => $attributeName));
            }
            $attributeProperties['Error'] = true;
        }

        foreach ($attributeProperties['Values'] as $k => &$v) {
            if (empty($v['Marketplace']['Info']) || $v['Marketplace']['Key'] === 'manual') {
                $v['Marketplace']['Info'] = $v['Marketplace']['Value'] .
                    self::getMessage('_prepare_variations_free_text_add');
            }
        }
    }

    protected function isRequiredAttribute($attributeProperties, $isVariationThemeAttribute)
    {
        return (isset($attributeProperties['Required']) && $attributeProperties['Required']) || $isVariationThemeAttribute;
    }

    protected function shouldValidateAttribute($savePrepare, $isSelectedAttribute)
    {
        return $savePrepare || $isSelectedAttribute;
    }

    /**
     * Sets attribute values depending on shop key.
     *
     * @param array $attributeProperties
     * @param string $info
     */
    protected function setAttributeValues(&$attributeProperties, $info)
    {
        if ($attributeProperties['Values']['0']['Shop']['Key'] === 'all') {
            $newValue = array();
            $i = 0;
            $matchedMpValue = $attributeProperties['Values']['0']['Marketplace']['Value'];

            foreach ($this->getShopAttributeValues($attributeProperties['Code']) as $keyAttribute => $valueAttribute) {
                $newValue[$i]['Shop']['Key'] = $keyAttribute;
                $newValue[$i]['Shop']['Value'] = $valueAttribute;
                $newValue[$i]['Marketplace']['Key'] = $attributeProperties['Values']['0']['Marketplace']['Key'];
                $newValue[$i]['Marketplace']['Value'] = $attributeProperties['Values']['0']['Marketplace']['Key'];
                // $matchedMpValue can be array if it is multi value, so that`s why this is checked and converted to
                // string if it is. That is done because this information will be displayed in matched table.
                $newValue[$i]['Marketplace']['Info'] = (is_array($matchedMpValue) ? implode(', ', $matchedMpValue)
                        : $matchedMpValue) . $info;
                $i++;
            }

            $attributeProperties['Values'] = $newValue;
        } else {
            foreach ($attributeProperties['Values'] as $k => &$v) {
                if (empty($v['Marketplace']['Info'])) {
                    // $v['Marketplace']['Value'] can be array if it is multi value, so that`s why this is checked
                    // and converted to string if it is. That is done because this information will be displayed in
                    // matched table.
                    $v['Marketplace']['Info'] = (is_array($v['Marketplace']['Value']) ?
                            implode(', ', $v['Marketplace']['Value'])  : $v['Marketplace']['Value']) . $info;
                }

                if ($v['Marketplace']['Key'] === 'manual') {
                    $v['Marketplace']['Key'] = $v['Marketplace']['Value'];

                } else if ($v['Marketplace']['Key'] === 'notmatch') {//to keep not match in matching here we shouldn't do anything

                } else {
                    $v['Marketplace']['Value'] = $v['Marketplace']['Key'];
                }
            }
        }

        $attributeProperties['Values'] = $this->fixAttributeValues($attributeProperties['Values']);
    }

    /**
     * Hook: drop stale/orphaned child attributes from the merged ShopVariation
     * before it is persisted.
     *
     * The batch/single save merges the incoming attributes into the product's
     * existing ShopVariation non-destructively (so a stale React snapshot cannot
     * wipe a concurrently-saved attribute). That merge, however, never removes an
     * attribute that is no longer present — which leaves children orphaned once
     * their parent value changes. Marketplaces with a parent-child attribute
     * hierarchy (e.g. Temu) override this to remove those orphans.
     *
     * Default: no-op (return unchanged) so marketplaces without a hierarchy are
     * unaffected.
     *
     * @param array  $aShopVariation Merged attribute matching keyed by hex name.
     * @param string $sMainCategory  Prepared marketplace category id.
     * @return array Filtered attribute matching.
     */
    protected function pruneStaleChildAttributes($aShopVariation, $sMainCategory)
    {
        return $aShopVariation;
    }

    /**
     * Saves shop variation and chosen category to DB.
     *
     * @param array $shopVariation
     * @param string $category
     */
    protected function saveShopVariationAndPrimaryCategory($shopVariation, $category)
    {
        $oPrepareTable = MLDatabase::getPrepareTableInstance();
        if (empty($shopVariation) && !empty($category)) {
            $this->keepSavedShopVariationPerProduct($category, 'ShopVariation', true);
            // No single request value represents distinct product snapshots.
            unset($this->aRequestFields['shopvariation']);
            $this->oPrepareHelper->setRequestFields($this->aRequestFields);
            $this->oPrepareList->set($oPrepareTable->getPrimaryCategoryFieldName(), $category);
            return;
        }

        // React saves the attribute matching via AJAX into the prepare rows of the selected
        // products, never into the category's general matching (variantmatching table), so
        // the prepare form POST carries no matching and $shopVariation is empty here.
        // Without this fallback the prepare snapshot (ShopVariation column, read at upload
        // to build e.g. Etsy CategoryOptionalAttributes / property_values) would be
        // overwritten with an empty array. Fall back to the category's general matching,
        // which is stored in the same format as the prepare snapshot.
        if (empty($shopVariation) && !empty($category)) {
            $aSavedMatching = $this->getAttributesFromDB($category, $this->getCustomIdentifier());
            if (!empty($aSavedMatching)) {
                $shopVariation = $aSavedMatching;
            }
        }

        $this->oPrepareList->set('shopvariation', json_encode($shopVariation));
        // for first preparation we should add calculated shopvariaton to request field
        // otherwise it try to read it from prepare table, but prepare table is always empty in first preparation
        $this->aRequestFields['shopvariation'] = $shopVariation;
        $this->oPrepareHelper->setRequestFields($this->aRequestFields);
        $this->oPrepareList->set($oPrepareTable->getPrimaryCategoryFieldName(), $category);
    }

    /**
     * The form omits React's AJAX-saved matching. Restore each product independently:
     * a category-wide value would overwrite both product overrides and intentional
     * empty snapshots in a mixed batch. All rows are read with a single query.
     *
     * @param string $category
     * @param string $sStorageField Prepare column that holds the matching, e.g. ShopVariation
     * @param bool $blCheckCategory Keep a saved matching only if the row belongs to $category
     * @return array Kept matching per product id
     */
    protected function keepSavedShopVariationPerProduct($category, $sStorageField, $blCheckCategory)
    {
        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $sProductIdField = $oPrepare->getProductIdFieldName();
        $sCategoryField = $oPrepare->getPrimaryCategoryFieldName();
        $aDefaultMatching = $this->getAttributesFromDB($category, $this->getCustomIdentifier());
        if (!is_array($aDefaultMatching)) {
            $aDefaultMatching = array();
        }

        $aPreparedProducts = $this->oPrepareList->getList();
        $aProductIds = array();
        foreach ($aPreparedProducts as $oPreparedProduct) {
            $aProductIds[] = $oPreparedProduct->get($sProductIdField);
        }

        $aSavedRows = array();
        if (!empty($aProductIds)) {
            $oDb = MLDatabase::getDbInstance();
            $sPrepareTable = $this->getPrepareTableName();
            // e.g. Check24 has no category column, so no saved row can belong to $category there.
            $sCategoryColumn = $oDb->columnExistsInTable($sCategoryField, $sPrepareTable) ? ", {$sPrepareTable}.{$sCategoryField}" : '';
            $sProductIds = "'".implode("','", array_map(array($oDb, 'escape'), $aProductIds))."'";
            $aStorageSql = strtolower($sStorageField) === strtolower($oPrepare->getShopVariationFieldName())
                ? $oPrepare->getShopVariationSql($sPrepareTable)
                : array($sPrepareTable.'.'.$sStorageField, '');
            $aRows = $oDb->fetchArray("SELECT {$sPrepareTable}.{$sProductIdField}{$sCategoryColumn}, {$aStorageSql[0]} AS {$sStorageField}
                FROM {$sPrepareTable} {$aStorageSql[1]}
                WHERE {$sPrepareTable}.mpID = '".$oDb->escape(MLModule::gi()->getMarketPlaceId())."'
                AND {$sPrepareTable}.{$sProductIdField} IN ({$sProductIds})");
            foreach (is_array($aRows) ? $aRows : array() as $aRow) {
                if (isset($aRow[$sProductIdField])) {
                    $aSavedRows[(string)$aRow[$sProductIdField]] = $aRow;
                }
            }
        }

        $aKeptMatching = array();
        foreach ($aPreparedProducts as $oPreparedProduct) {
            $sProductId = (string)$oPreparedProduct->get($sProductIdField);
            $aProductMatching = null;
            if (isset($aSavedRows[$sProductId]) && (!$blCheckCategory
                || (isset($aSavedRows[$sProductId][$sCategoryField])
                    && (string)$aSavedRows[$sProductId][$sCategoryField] === (string)$category))
            ) {
                $aProductMatching = isset($aSavedRows[$sProductId][$sStorageField])
                    ? $aSavedRows[$sProductId][$sStorageField] : null;
                if (is_string($aProductMatching)) {
                    $aProductMatching = json_decode($aProductMatching, true);
                }
            }
            if (!is_array($aProductMatching)) {
                $aProductMatching = $aDefaultMatching;
            }
            $oPreparedProduct->set(strtolower($sStorageField), json_encode($aProductMatching));
            $aKeptMatching[$sProductId] = $aProductMatching;
        }

        return $aKeptMatching;
    }

    /**
     * @param array $errors
     *
     */
    protected function setAllErrorsAndPreparedStatus($errors) {
        if (!empty($errors)) {
            foreach ($errors as $error) {
                MLMessage::gi()->addError($error, null, !MLHttp::gi()->isAjax());
            }
            $this->setPrepareError();
            $this->setPreparedStatus(false);
        }
    }

    /**
     * Check if prepare has errors and handle error status
     *
     * Extracted general logic from triggerBeforeFinalizePrepareAction
     * @param mixed $savePrepare Bool False or code of submitted attribute
     * @return bool True if has errors, false otherwise
     */
    protected function processPrepareErrorsCheck($savePrepare) {
        if ($this->prepareHasErrors($savePrepare)) {
            $this->setPreparedStatusToError();
            return true;
        }
        return false;
    }

    /**
     * Process and save variation theme data
     *
     * Extracted general logic from triggerBeforeFinalizePrepareAction
     * @param array $aMatching Request matching data (passed by reference, modified)
     * @return array Array with keys: 'variationThemeAttributes', 'submittedVariationThemeCode', 'variationThemeExists'
     */
    protected function processVariationThemeData(&$aMatching) {
        $variationThemeData = $this->getVariationThemeValidationData($aMatching);
        $variationThemeAttributes = $variationThemeData['variationThemeAttributes'];
        $submittedVariationThemeCode = $variationThemeData['submittedVariationThemeCode'];

        $variationThemeExists = isset($aMatching['variationthemealldata']);
        if ($variationThemeExists) {
            // Save variation theme to prepare table and it will be later used for making addItems request(split & skip)
            $this->oPrepareList->set('variation_theme', json_encode(array($submittedVariationThemeCode => $variationThemeAttributes), true));
            unset($aMatching['variationthemecode']);
            unset($aMatching['variationthemealldata']);
        }

        $this->saveVariationThemeBlacklist($aMatching);

        return array(
            'variationThemeAttributes'    => $variationThemeAttributes,
            'submittedVariationThemeCode' => $submittedVariationThemeCode,
            'variationThemeExists'        => $variationThemeExists
        );
    }

    /**
     * Validate and get category identifier
     *
     * Extracted general logic from triggerBeforeFinalizePrepareAction
     * @param array $aMatching Request matching data
     * @return string|false Category identifier or false if validation failed
     */
    protected function validateAndGetCategoryIdentifier($aMatching) {
        $sIdentifier = $this->getIdentifier($aMatching);

        if (empty($sIdentifier)) {
            MLMessage::gi()->addError(MLI18n::gi()->get(self::getMPName() . '_prepareform_category'), null, !MLHttp::gi()->isAjax());
            $this->setPrepareError();
            $this->setPreparedStatus(false);
            return false;
        }

        return $sIdentifier;
    }

    /**
     * Process general validations (max attributes, variation theme mandatory check)
     *
     * Extracted general logic from triggerBeforeFinalizePrepareAction
     * @param mixed $savePrepare Bool False or code of submitted attribute
     * @param int $numberOfMatchedAdditionalAttributes Current number of matched additional attributes
     * @param int $maxNumberOfAdditionalAttributes Maximum allowed additional attributes
     * @param string $submittedVariationThemeCode Submitted variation theme code
     * @param array $aErrors Errors array (passed by reference)
     */
    protected function processGeneralValidations($savePrepare, $numberOfMatchedAdditionalAttributes, $maxNumberOfAdditionalAttributes, $submittedVariationThemeCode, &$aErrors) {
        if ($savePrepare && $numberOfMatchedAdditionalAttributes > $maxNumberOfAdditionalAttributes) {
            // If there is a limit on number of custom attributes, validation message should be displayed.
            $aErrors[] = self::getMessage('_prepare_variations_error_maximal_number_custom_attributes_exceeded', array('numberOfAttributes' => $maxNumberOfAdditionalAttributes));
        }

        // If variation theme is defined for that category and mandatory but nothing is selected.
        if ($submittedVariationThemeCode === 'null') {
            $aErrors[] = self::getMessage('_prepare_variations_theme_mandatory_error');
        }
    }

    /**
     * Finalize preparation: save data and handle errors
     *
     * Extracted general logic from triggerBeforeFinalizePrepareAction
     * @param mixed $savePrepare Bool False or code of submitted attribute
     * @param array $aErrors Errors array
     * @param ML_Database_Model_Table_VariantMatching_Abstract|null $oVariantMatching Variant matching DB object
     * @param string $sIdentifier Category identifier
     * @param string $sCustomIdentifier Custom identifier
     * @param array $aMatching Request matching data
     * @return bool True if preparation completed successfully, false otherwise
     */
    protected function finalizePreparation($savePrepare, $aErrors, $oVariantMatching, $sIdentifier, $sCustomIdentifier, $aMatching) {
        $this->saveShopVariationAndPrimaryCategory($aMatching, $sIdentifier);

        $this->setAllErrorsAndPreparedStatus($aErrors);
        if (!empty($aErrors) || !$savePrepare) {
            // stay on prepare form
            return false;
        }

        if ($oVariantMatching !== null) {
            $this->saveToAttributesMatchingTable($oVariantMatching, $this->getAttributeIdentifier($sIdentifier), $sCustomIdentifier, $aMatching);
        }

        return true;
    }

    protected function triggerBeforeFinalizePrepareAction()
    {
        $aActions = $this->getRequest($this->sActionPrefix);
        $savePrepare = $aActions['prepareaction'] === '1';
        $this->oPrepareList->set('preparetype', $this->getSelectionNameValue());
        $this->setPreparedStatus(true);

        if ($this->prepareHasErrors($savePrepare)) {
            $this->setPreparedStatusToError();
            return false;
        }

        $aMatching = $this->getRequestField();

        $variationThemeData = $this->getVariationThemeValidationData($aMatching);
        $variationThemeAttributes = $variationThemeData['variationThemeAttributes'];
        $submittedVariationThemeCode = $variationThemeData['submittedVariationThemeCode'];

        $variationThemeExists = isset($aMatching['variationthemealldata']);
        if ($variationThemeExists) {
            // Save variation theme to prepare table and it will be later used for making addItems request(split & skip)
            $this->oPrepareList->set(
                'variation_theme',
                json_encode(array($submittedVariationThemeCode => $variationThemeAttributes),true)
            );
            unset($aMatching['variationthemecode']);
            unset($aMatching['variationthemealldata']);
        }

        $this->saveVariationThemeBlacklist($aMatching);
        $sIdentifier = $this->getIdentifier($aMatching);

        if (empty($sIdentifier)) {
            MLMessage::gi()->addError(MLI18n::gi()->get(self::getMPName() . '_prepareform_category'), null, !MLHttp::gi()->isAjax());

            $this->setPrepareError();
            $this->setPreparedStatus(false);

            return false;
        }

        $sCustomIdentifier = $this->getCustomIdentifier();

        if (isset($aMatching['variationgroups'])) {
            if (!empty($aMatching['variationgroups']['new'])) {
                $aMatching = $aMatching['variationgroups']['new'];
            } else if(!empty($aMatching['variationgroups'][$sIdentifier])) {
                $aMatching = $aMatching['variationgroups'][$sIdentifier];
            } else {
                $aMatching = $this->getMatchingFallback($aMatching['variationgroups']);

            }

            $oVariantMatching = $this->getVariationDb();
            unset($aMatching['variationgroups.code']);

            $aErrors = array();
            $previouslyMatchedAttributes = array();
            $emptyCustomName = false;
            $maxNumberOfAdditionalAttributes = $this->getNumberOfMaxAdditionalAttributes();
            $numberOfMatchedAdditionalAttributes = 0;
            
            foreach ($aMatching as $key => &$value) {
                if (isset($value['Required'])) {
                    // If value is required convert Required to boolean value.
                    $value['Required'] = in_array($value['Required'],array(1, true, '1', 'true'),true);
                }

                // Initial value for error is false.
                $value['Error'] = false;
                // Flag used for validating only those attributes for which save or delete button is pressed.
                $isSelectedAttribute = $key === $aActions['prepareaction'];


                // AttributeName can be absent when an attribute is submitted without
                // the attribute-level field (e.g. the React form-POST bridge only
                // carries matching-table attributes). Read defensively.
                $sAttributeName = isset($value['AttributeName']) ? $value['AttributeName'] : '';
                // If variation theme is sent in request and submitted attribute is in attributes of variation theme
                // that is variation theme attribute for which validation should be the same as for required attribute.
                $isVariationThemeAttribute = $variationThemeExists && in_array($key, $variationThemeAttributes);

                if (!isset($value['Code'])) {
                    // this will happen only if attribute was matched and then it was deleted from the shop
                    $value['Code'] = '';
                }

                $this->setValidatedDataForRequiredOrVariationThemeAttribute(
                    $value,
                    $isVariationThemeAttribute,
                    $savePrepare,
                    $isSelectedAttribute,
                    $sAttributeName,
                    $aMatching,
                    $aErrors,
                    $key
                );

                // this field is only available on attributes that are FreeText Kind
                // this is used to improve auto matching if checked no matched values will be saved
                // we will use shop values and do the matching during product upload
                if (isset($value['UseShopValues']) && $value['UseShopValues'] === '1') {
                    $value['Values'] = array();
                } else {
                    $this->transformMatching($value);
                    $this->validateCustomAttributes($key, $value, $previouslyMatchedAttributes, $aErrors, $emptyCustomName,
                        $savePrepare, $isSelectedAttribute, $numberOfMatchedAdditionalAttributes);
                    $this->removeCustomAttributeHint($value);

                    // this field is only available on attributes that are FreeText Kind
                    // this is used to improve auto matching if checked no matched values will be saved
                    // we will use shop values and do the matching during product upload
                    if (isset($value['UseShopValues']) && $value['UseShopValues'] === '1') {
                        $value['Values'] = array();
                    } else {

                        if (!$this->attributeIsMatched($value) || !is_array($value['Values']) ||
                            !isset($value['Values']['FreeText'])
                        ) {
                            continue;
                        }

                        $sInfo = self::getMessage('_prepare_variations_manualy_matched');
                        $sFreeText = $value['Values']['FreeText'];
                        unset($value['Values']['FreeText']);
                        $isNoSelection = $value['Values']['0']['Shop']['Key'] === 'noselection'
                            || $value['Values']['0']['Marketplace']['Key'] === 'noselection';

                        $this->setValidatedNoSelectionAttribute(
                            $value,
                            $isVariationThemeAttribute,
                            $savePrepare,
                            $isSelectedAttribute,
                            $sAttributeName,
                            $aErrors
                        );

                        if ($isNoSelection) {
                            continue;
                        }

                        if ($value['Values']['0']['Marketplace']['Key'] === 'reset') {
                            $aMatching[$key]['Values'] = array();
                            continue;
                        }

                        // here is useful for first matching not updating matched value
                        if ($value['Values']['0']['Marketplace']['Key'] === 'manual') {
                            $sInfo = self::getMessage('_prepare_variations_free_text_add');
                            if (empty($sFreeText)) {
                                if ($this->shouldValidateAttribute($savePrepare, $isSelectedAttribute)) {
                                    if ($savePrepare) {
                                        $aErrors = $this->setMissingFreetextAttributesError($key, $aErrors);
                                    }
                                    $value['Error'] = true;
                                }

                                unset($value['Values']['0']);
                                continue;
                            }

                            $value['Values']['0']['Marketplace']['Value'] = $sFreeText;
                        }

                        if ($value['Values']['0']['Marketplace']['Key'] === 'auto') {
                            $this->autoMatch($sIdentifier, $key, $value);
                            $value['Values'] = $this->fixAttributeValues($value['Values']);
                            // Validate if auto match didn't find any matching
                            if (empty($value['Values']) &&
                                $this->isRequiredAttribute($value, $isVariationThemeAttribute) &&
                                $this->shouldValidateAttribute($savePrepare, $isSelectedAttribute)
                            ) {
                                if ($savePrepare) {
                                    $aErrors = $this->setMissingRequiredAttrbiteError($sAttributeName, $aErrors);
                                }

                                $value['Error'] = true;
                            }
                            continue;
                        }

                        $this->checkNewMatchedCombination($value['Values']);
                        $this->setAttributeValues($value, $sInfo);
                    }
                }
            }
            
            if ($savePrepare && $numberOfMatchedAdditionalAttributes > $maxNumberOfAdditionalAttributes) {
                // If there is a limit on number of custom attributes, validation message should be displayed.
                $aErrors[] = self::getMessage('_prepare_variations_error_maximal_number_custom_attributes_exceeded',
                    array('numberOfAttributes' => $maxNumberOfAdditionalAttributes));
            }

            // If variation theme is defined for that category and mandatory but nothing is selected.
            if ($submittedVariationThemeCode === 'null') {
                $aErrors[] = self::getMessage('_prepare_variations_theme_mandatory_error');
            }

            $this->saveShopVariationAndPrimaryCategory($aMatching, $sIdentifier);

            $this->setAllErrorsAndPreparedStatus($aErrors);
            if (!empty($aErrors) || !$savePrepare) {
                // stay on prepare form
                return false;
            }

            $this->saveToAttributesMatchingTable($oVariantMatching, $this->getAttributeIdentifier($sIdentifier), $sCustomIdentifier, $aMatching);
            //MLMessage::gi()->addSuccess(self::getMessage('_prepare_match_variations_saved'));
        } else {// if nothing is matched in attribute matching we should save varaiationgroups as primary category of marketplace
            $this->oPrepareList->set(MLDatabase::getPrepareTableInstance()->getPrimaryCategoryFieldName(), $sIdentifier);
        }
        return true;
    }
    protected function getAttributeIdentifier($categoryID) {
        return $categoryID;
    }
    /**
     * Saves prepare attributes to AM table if it does not exist.
     *
     * @param ML_Database_Model_Table_VariantMatching_Abstract $oVariantMatching
     * @param string $sIdentifier
     * @param string $sCustomIdentifier
     * @param array $aMatching
     * @throws Exception
     */
    protected function saveToAttributesMatchingTable($oVariantMatching, $sIdentifier, $sCustomIdentifier, $aMatching) {
        $aShopVariation = $oVariantMatching
            ->set('Identifier', $sIdentifier)
            ->set('CustomIdentifier', $sCustomIdentifier)
            ->get('ShopVariation');

        if (!isset($aShopVariation)) {
            $oVariantMatching
                ->set('Identifier', $sIdentifier)
                ->set('CustomIdentifier', $sCustomIdentifier)
                ->set('ShopVariation', json_encode($aMatching))
                ->set('ModificationDate', date('Y-m-d H:i:s'))
                ->save();
        }
    }

    protected function fixAttributeValues($values) {
        if (isset($values['0']) && !empty($values['0']['Marketplace']['Info'])) {
            $fixedValues = array();
            $i = 1;
            foreach ($values as $value) {
                $fixedValues[$i] = $value;
                $i++;
            }

            return $fixedValues;
        }

        return $values;
    }

    protected function setPreparedStatus($verified, $productIDs = array()) {
        $status = $verified ? 'OK' : 'ERROR';

        if (!empty($productIDs)) {
            foreach ($productIDs as $key) {
                $prepareItem = $this->oPrepareList->getByKey('[' . $key . ']');
                if (isset($prepareItem)) {
                    $prepareItem->set('verified', $status);
                }
            }
        } else {
            $this->oPrepareList->set('verified', $status);
        }
    }

    public function triggerBeforeField(&$aField)
    {
        parent::triggerBeforeField($aField);
        $sName = $aField['realname'];
        if ($sName === 'variationgroups.value') {
            return;
        }
        $aRequestTriggerField = MLRequest::gi()->data('ajaxData');
        if (MLHttp::gi()->isAjax() && $aRequestTriggerField !== null) {
            if ($aRequestTriggerField['method'] === 'variationmatching') {
                unset($aField['value']);
                return;
            }
        }

        if (!isset($aField['value'])) {
            $mValue = null;
            $aRequestFields = $this->getRequestField();
            $aNames = explode('.', $aField['realname']);
            $value = null;
            if (count($aNames) > 1 && isset($aRequestFields[$aNames[0]])) {
                // parent real name is in format "variationgroups.qnvjagzvcm1hda____.rm9ybwf0.code"
                // and name in request is "[variationgroups][Buchformat][Format][Code]"
                $sName = $sKey = $aNames[0];
                $aTmp = $aRequestFields[$aNames[0]];
                $iMax = count($aNames);
                for ($i = 1;  $i < $iMax; $i++) {
                    if (is_array($aTmp)) {
                        foreach ($aTmp as $key => $value) {
                            if (strtolower($key) === 'code') {
                                break;
                            } elseif (strtolower($key) == $aNames[$i]) {
                                $sName .= '.' . $key;
                                $sKey = $key;
                                $aTmp = $value;
                                break;
                            }
                        }
                    } else {
                        break;
                    }
                }

                if (isset($sKey) && $sKey !== $aNames[0] && !is_array($value)) {
                    $mValue = array($sKey => $value, 'name' => $sName);
                }
            }

            if ($mValue != null) {
                $aField['value'] = reset($mValue);
                $aField['valuearr'] = $mValue;
            }
        }
    }

    public function triggerAfterField(&$aField, $parentCall = false)
    {
        //TODO Check this parent call
        parent::triggerAfterField($aField);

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
                if (!empty($sCustomGroupName)) {
                    $aCustomIdentifier = explode(':', $sCustomGroupName);
                } else {
                    $aCustomIdentifier = array();
                }

                if (count($aCustomIdentifier) == 2 && ($sName === 'attributename' || $sName === 'customidentifier')) {
                    $aField['value'] = $aCustomIdentifier[$sName === 'attributename' ? 0 : 1];
                    return;
                }

                $aNames = explode('.', $sName);
                if (count($aNames) == 4 && strtolower($aNames[3]) === 'code') {
                    $aValue = $this->getPreparedShopVariationForList($this->oPrepareList);
                    if (empty($aValue) || empty($sPrimaryCategoriesValue) || strtolower($sPrimaryCategoriesValue) !== strtolower($aNames[1])) {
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
     * Detects if matched attribute is deleted on shop.
     * @param array $savedAttribute
     * @param string $warningMessageCode message code that should be displayed
     * @return bool
     */
    public function detectIfAttributeIsDeletedOnShop($savedAttribute, &$warningMessageCode) {
        return MLFormHelper::getPrepareAMCommonInstance()->detectIfAttributeIsDeletedOnShop($savedAttribute, $warningMessageCode);
    }

    protected function variationGroupsField(&$aField)
    {
        $aField['subfields']['variationgroups.value']['values'] = array('' => '..') + $this->getPrimaryCategoryFieldValues();

        foreach ($aField['subfields'] as &$aSubField) {
            //adding current cat, if not in top cat
            if (!array_key_exists((string)$aSubField['value'], $aSubField['values'])) {
                $oCat = MLDatabase::factory(self::getMPName().'_categories'.$aSubField['cattype']);
                $oCat->init(true)->set('categoryid', $aSubField['value'] ? $aSubField['value'] : 0);
                $sCat = '';
                foreach ($oCat->getCategoryPath() as $oParentCat) {
                    $sCat = $oParentCat->get('categoryname').' &gt; '.$sCat;
                }
                if (empty($sCat)) {
                    $aSubField['values'][$aSubField['value']] = MLI18n::gi()->{'ml_prepare_form_category_notvalid'};
                } else {
                    $aSubField['values'][$aSubField['value']] = substr($sCat, 0, -6);
                }
            }
        }
    }

    protected function variationMatchingField(&$aField)
    {
        $aField['ajax'] = array(
            'selector' => '#' . $this->getField('variationgroups.value', 'id'),
            'trigger' => 'change',
            'field' => array(
                'type' => 'switch',
            ),
        );
    }

    protected function variationGroups_ValueField(&$aField)
    {
        $aField['type'] = 'categoryselect';
        $aField['cattype'] = 'marketplace';
    }

    protected function getPrimaryCategoryFieldValues()
    {
        return ML::gi()->instance('controller_' . self::getMPName() . '_config_prepare')
            ->getField('primarycategory', 'values');
    }

    protected function callGetCategoryDetails($sCategoryId) {
        return MLFormHelper::getPrepareAMCommonInstance()->getCategoryDetails($sCategoryId);
    }

    /**
     * Serialized data for variation pattern(variation theme) will be submitted through the hidden field.
     * @param $aField
     */
    protected function variationThemeAllDataField(&$aField)
    {
        $aField['type'] = 'ajax';
        $aField['ajax'] = array(
            'selector' => '#' . $this->getField('variationgroups.value', 'id'),
            'trigger' => 'change',
            'field' => array (
                'type' => 'hidden',
                'value' => '',
            ),
        );

        $mParentValue = $this->getField('variationgroups.value', 'value');
        if ($mParentValue != '') {
            $categoryDetails = $this->callGetCategoryDetails($mParentValue);

            if (!empty($categoryDetails['DATA']['variation_details'])) {
                $aField['ajax']['field']['value'] = htmlspecialchars(json_encode($categoryDetails['DATA']['variation_details']));
                $aField['value'] = htmlspecialchars(json_encode($categoryDetails['DATA']['variation_details']));
            }
        }
    }

    /**
     * Serialized data for variation blacklist will be submitted through the hidden field.
     * @param $aField
     */
    protected function variationThemeBlacklistField(&$aField)
    {
        $aField['type'] = 'ajax';
        $aField['ajax'] = array(
            'selector' => '.variationMatchingSelector .input select',
            'trigger' => 'change',
            'field' => array(
                'type' => 'hidden',
                'value' => '',
            )
        );

        $mParentValue = $this->getField('variationgroups.value', 'value');
        if (!empty($mParentValue)) {
            $categoryDetails = $this->callGetCategoryDetails($mParentValue);

            if (!empty($categoryDetails['DATA']['variation_details_blacklist'])) {
                $aField['ajax']['field']['value'] = htmlspecialchars(json_encode($categoryDetails['DATA']['variation_details_blacklist']));
            }
        }
    }

    /**
     * For all marketplaces that have variation pattern(variation theme) select with options from marketplace
     * will be displayed.
     * @param $aField
     */
    protected function variationThemeCodeField(&$aField)
    {
        // Helper for php8 compatibility - can't pass null to htmlspecialchars_decode 
        $sValue = MLHelper::gi('php8compatibility')->checkNull($this->getField('variationthemealldata', 'value'));
        $variationThemes = json_decode(htmlspecialchars_decode($sValue), true);
        $aField['type'] = 'ajax';
        $aField['ajax'] = array(
            'selector' => '#' . $this->getField('variationgroups.value', 'id'),
            'trigger' => 'change',
        );

        $mParentValue = $this->getField('variationgroups.value', 'value');

        if (is_array($variationThemes) && count($variationThemes) > 0 && $mParentValue != '') {

                $variationThemeNames = array();
                foreach ($variationThemes as $variationThemeKey => $variationTheme) {
                    $variationThemeNames[$variationThemeKey] = $variationTheme['name'];
                }

                $aField['values'] = array('null' => $this->__('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT')) + $variationThemeNames;
                $primaryCategory = $this->oPrepareList->get('PrimaryCategory');
                $differentCategory = $mParentValue !== array_pop($primaryCategory);
                $savedVariationThemes = $differentCategory ? array() : $this->oPrepareList->get('variation_theme');

                $savedVariationTheme = array_pop($savedVariationThemes);
                if (empty($savedVariationTheme)) {
                    $savedVariationTheme = array('null' => array());
                }

                $savedVariationThemeCode = key($savedVariationTheme);

                // Value of an ajax field in V3 an array. That array has format :
                // $aField['value'] = array($codeOfDependingField => $variationThemeCode);
                $aField['value'] = array($mParentValue => $savedVariationThemeCode);
                $aField['ajax']['field']['type'] = 'dependonfield';
                $aField['dependonfield']['depend'] = 'variationgroups.value';
                $aField['dependonfield']['field']['type'] = 'select';

                // Add error styling if variation theme validation failed
                if ($this->hasVariationThemeError()) {
                    $aField['ajax']['field']['cssclasses'] = array('ml-error');
                    $aField['labelErrorClass'] = 'ml-error-label';
                }
            }
    }

    public function getMPVariationAttributes($sVariationValue) {
        if ($this->aMPAttributes !== null) {
            return $this->aMPAttributes;
        }

        $aValues = $this->callGetCategoryDetails($sVariationValue);
        $result = array();
        if ($aValues && !empty($aValues['DATA']['attributes'])) {
            foreach ($aValues['DATA']['attributes'] as $key => $value) {
                $result[$key] = array(
                    'value' => $value['title'],
                    'required' => isset($value['mandatory']) ? $value['mandatory'] : true,
                    'changed' => isset($value['changed']) ? $value['changed'] : null,
                    'desc' => isset($value['desc']) ? $value['desc'] : '',
                    'values' => !empty($value['values']) ? $value['values'] : array(),
                    'dataType' => !empty($value['type']) ? $value['type'] : 'text',
                    'numericType' => (!empty($value['dataType']) && in_array($value['dataType'], array('FLOAT', 'INTEGER'), true)) ? $value['dataType'] : null,
                    'categoryId' => !empty($value['categoryId']) ? $value['categoryId'] : null,
                    'attributeId' => !empty($value['id']) ? $value['id'] : null,
                    'custom' => !empty($value['custom']) ? $value['custom'] : false,
                    'editableName' => !empty($value['editableName']) ? $value['editableName'] : false,
                );
            }
        }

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

            $additionalAttributes['additional_attribute_' . $newAdditionalAttributeIndex] = array();

            foreach ($additionalAttributes as $attributeKey => $attributeValue) {
                $result[$attributeKey] = array(
                    'value' => self::getMessage('_prepare_variations_additional_attribute_label'),
                    'custom' => true,
                    'required' => false,
                );
            }
        }

        $this->detectChanges($result, $sVariationValue);

        $this->aMPAttributes = $result;
        return $this->aMPAttributes;
    }

    /**
     * @param $sIdentifier
     * @param $sCustomIdentifier
     * @return mixed
     */
    protected function getPreparedData($sIdentifier, $sCustomIdentifier)
    {
        $sProductId = $this->getProductId();

        $oPrepareTable = MLDatabase::getPrepareTableInstance();
        $sPrimaryCategory = $this->oPrepareList->get($oPrepareTable->getPrimaryCategoryFieldName());

        $sPrimaryCategoryValue = isset($sPrimaryCategory['[' . $sProductId . ']'])
            ? $sPrimaryCategory['[' . $sProductId . ']'] : reset($sPrimaryCategory);

        if (!empty($sPrimaryCategory)) {
            if ($sPrimaryCategoryValue === $sIdentifier) {
                $aValue = $this->getPreparedShopVariationForList($this->oPrepareList);
            }
        }

        if (empty($aValue)) {
            $aValue = $this->getAttributesFromDB($sIdentifier, $sCustomIdentifier);
        }

        return $aValue;
    }

    /**
     * Gets ShopVariation data fof given prepare list and current product
     *
     * @param ML_Database_Model_list $oPrepareList Where to look for ShopVariation field data
     *
     * @param bool $setDefaultValue If set to true in case when exact match by product id is not found
     * first value from the list will be returned. Set this to false to get only exact product id match
     *
     * @return mixed|null ShopVariation field data or null if nothing is found for current product
     */
    protected function getPreparedShopVariationForList($oPrepareList, $setDefaultValue = true)
    {
        $sProductId = $this->getProductId();
        $aValue = null;

        $aShopVariation = $oPrepareList->get(MLDatabase::getPrepareTableInstance()->getShopVariationFieldName());
        if (!empty($aShopVariation) && isset($aShopVariation['[' . $sProductId . ']'])) {
            $aValue = $aShopVariation['[' . $sProductId . ']'];
        } else if (!empty($aShopVariation) && $setDefaultValue) {
            $aValue = reset($aShopVariation);
        }

        return $aValue;
    }

    protected function getAttributeValues($sIdentifier, $sCustomIdentifier, $sAttributeCode = null, $bFreeText = false)
    {
        $aValue = $this->getPreparedData($sIdentifier, $sCustomIdentifier);
        if ($aValue) {
            if ($sAttributeCode !== null) {
                foreach ($aValue as $sKey => $aMatch) {
                    if ($sKey === $sAttributeCode) {
                        return isset($aMatch['Values']) ? $aMatch['Values'] : ($bFreeText ? '' : array());
                    }
                }
            } else {
                return $aValue;
            }
        }

        if ($bFreeText) {
            return '';
        }

        return array();
    }

    protected function getUseShopValues($sIdentifier, $sCustomIdentifier, $sAttributeCode = null) {
        $aValue = $this->getPreparedData($sIdentifier, $sCustomIdentifier);
        $result = null;
        if (is_array($aValue)) {
            if ($sAttributeCode !== null) {
                foreach ($aValue as $sKey => $aMatch) {
                    if ($sKey === $sAttributeCode && isset($aMatch['UseShopValues'])) {
                        $result = $aMatch['UseShopValues'];
                        break;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Returns the stored date format for a matched attribute from prepared data.
     * Used to format date-type metafield values before sending them to the marketplace.
     *
     * @param string $sIdentifier Variation identifier (e.g. main category)
     * @param string $sCustomIdentifier Custom identifier (e.g. variation theme)
     * @param string|null $sAttributeCode Marketplace attribute code
     * @return string|null PHP date format string (e.g. 'd.m.Y') or null if not set
     */
    protected function getDateFormat($sIdentifier, $sCustomIdentifier, $sAttributeCode = null) {
        $aValue = $this->getPreparedData($sIdentifier, $sCustomIdentifier);
        $result = null;
        if (is_array($aValue)) {
            if ($sAttributeCode !== null) {
                foreach ($aValue as $sKey => $aMatch) {
                    if ($sKey === $sAttributeCode && isset($aMatch['DateFormat'])) {
                        $result = $aMatch['DateFormat'];
                        break;
                    }
                }
            }
        }

        return $result;
    }

    protected function getShopAttributes()
    {
        if ($this->shopAttributes == null) {
            $this->shopAttributes = MLFormHelper::getPrepareAMCommonInstance()->getSortedShopAttributes();
        }

        return $this->shopAttributes;
    }

    protected function getShopAttributeValues($sAttributeCode) {
        return MLFormHelper::getPrepareAMCommonInstance()->getShopAttributeValues($sAttributeCode);
    }
    
    protected function getMPAttributeValues($sCategoryId, $sMpAttributeCode, $sAttributeCode = false) {
        $response = $this->callGetCategoryDetails($sCategoryId);
        $fromMP = false;
        $sType = '';
        foreach ($response['DATA']['attributes'] as $key => $attribute) {
            if ($key === $sMpAttributeCode && !empty($attribute['values'])) {
                $aValues = $attribute['values'];
                $sType = $attribute['type']; 
                $fromMP = true;
                break;
            }
        }

        if (!isset($aValues)) {
            if ($sAttributeCode) {
                $shopValues = $this->getShopAttributeValues($sAttributeCode);
                foreach ($shopValues as $value) {
                    $aValues[$value] = $value;
                }
            } else {
                $aValues = array();
            }
        } else if (    $sAttributeCode
                    && (    $sType == 'text'
                         || $sType == 'selectAndText'
                         || $sType == 'multiSelectAndText')
        ) {
                // predefined values exist, but free text is allowed => add shop's values to selection
                // at the end and sorted, so that it's visible that it's added
                $shopValues = $this->getShopAttributeValues($sAttributeCode);
                asort($shopValues);
                $aLowerValues = array_map('mb_strtolower', $aValues);
                foreach ($shopValues as $value) {
                    if ($value === null || array_search(mb_strtolower($value), $aLowerValues) !== false) {
                        continue;
                    }
                    $aValues[$value] = $value;
                }
        }

        return array(
            'values' => isset($aValues) ? $aValues : array(),
            'from_mp' => $fromMP
        );
    }

    /**
     * get attribute matching from attribute matching table e.g. magnalister_amazon_variationmatching
     * @param $sIdentifier
     * @param $sCustomIdentifier
     * @return array|mixed|null
     */
    protected function getAttributesFromDB($sIdentifier, $sCustomIdentifier = '') {
        if ($sCustomIdentifier === null) {
            $sCustomIdentifier = '';
        }

        $hashParams = md5($sIdentifier.$sCustomIdentifier.'ShopVariation');
        if (!array_key_exists($hashParams, $this->variationCache)) {
            $this->variationCache[$hashParams] = $this->getVariationDb()
                ->set('Identifier', $sIdentifier)
                ->set('CustomIdentifier', $sCustomIdentifier)
                ->get('ShopVariation');
        }

        if ($this->variationCache[$hashParams]) {
            return $this->variationCache[$hashParams];
        }

        return array();
    }

    protected function getErrorValue($sIdentifier, $sCustomIdentifier, $sAttributeCode)
    {
        $aValue = $this->oPrepareList->get('shopvariation');
        $sProductId = $this->getProductId();

        if (!empty($aValue['[' . $sProductId . ']']) && is_array($aValue['[' . $sProductId . ']'])) {
            foreach ($aValue['[' . $sProductId . ']'] as $sKey => $aMatch) {
                if ($sKey === $sAttributeCode) {
                    return $aMatch['Error'];
                }
            }
        }

        return false;
    }

    protected function callApi($actionName, $aData = array(), $iLifeTime = 60)
    {
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array('ACTION' => $actionName, 'DATA' => $aData), $iLifeTime);
            if ($aResponse['STATUS'] == 'SUCCESS' && isset($aResponse['DATA']) && is_array($aResponse['DATA'])) {
                return $aResponse['DATA'];
            }
        } catch (MagnaException $e) {

        }

        return array();
    }

    /**
     * @return ML_Database_Model_Table_VariantMatching_Abstract
     */
    protected function getVariationDb()
    {
        return MLDatabase::getVariantMatchingTableInstance();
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
                // if value is not found in mp values and if attribute can be added as freetext, it is added here as freetext
                if(!$blFoundInMP && isset($aAttributes['DataType']) && strpos(strtolower($aAttributes['DataType']), 'text') !== false ) {
                    $newValue[$i]['Shop']['Key'] = $keyAttribute;
                    $newValue[$i]['Shop']['Value'] = $valueAttribute;
                    $newValue[$i]['Marketplace']['Key'] = $valueAttribute;
                    $newValue[$i]['Marketplace']['Value'] = $valueAttribute;
                    $newValue[$i]['Marketplace']['Info'] = $valueAttribute. self::getMessage('_prepare_variations_free_text_add');
                    $blFound = true;
                    $i++;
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
            unset($aAttributes['Values']['0']);
        }

        $this->checkNewMatchedCombination($aAttributes['Values']);
    }

    protected function checkNewMatchedCombination(&$aAttributes)
    {
        foreach ($aAttributes as $key => $value) {
            if ($key === 0) {
                continue;
            }

            if (isset($aAttributes['0']) && $value['Shop']['Key'] === $aAttributes['0']['Shop']['Key']) {
                unset($aAttributes[$key]);
                break;
            }
        }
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

        $oPrepareTable = MLDatabase::getPrepareTableInstance();

        $sShopVariationField = $oPrepareTable->getShopVariationFieldName();
        $sProductId = $this->getProductId();

        $oPrepareTable->set($oPrepareTable->getProductIdFieldName(), $sProductId);
        $mainCategory = $oPrepareTable->get($oPrepareTable->getPrimaryCategoryFieldName());

        if ($mainCategory !== $sIdentifier) {
            return;
        }

        $productMatching = $oPrepareTable
            ->set($oPrepareTable->getPrimaryCategoryFieldName(), $sIdentifier)
            ->get($sShopVariationField);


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
     * Gets all data for marketplace attribute which is supplied.
     * @param $categoryId
     * @param $mpAttributeCode
     * @param $shopAttributeCode
     * @return array
     */
    public function getMPAttributes($categoryId, $mpAttributeCode, $shopAttributeCode)
    {
        $mpValues = $this->callGetCategoryDetails($categoryId);

        $valuesAndFromMp = $this->getMPAttributeValues($categoryId, $mpAttributeCode, $shopAttributeCode);
        $result = array(
            'values' => $valuesAndFromMp['values'],
            'from_mp' => $valuesAndFromMp['from_mp'],
        );

        if (isset($mpValues['DATA']) && isset($mpValues['DATA']['attributes'][$mpAttributeCode])) {
            $mpAttribute = $mpValues['DATA']['attributes'][$mpAttributeCode];
            $result = array_merge($result, array(
                    'value' => $mpAttribute['title'],
                    'required' => isset($mpAttribute['mandatory']) ? $mpAttribute['mandatory'] : true,
                    'changed' => isset($mpAttribute['changed']) ? $mpAttribute['changed'] : null,
                    'desc' => isset($mpAttribute['desc']) ? $mpAttribute['desc'] : '',
                    'dataType' => !empty($mpAttribute['type']) ? $mpAttribute['type'] : 'text',
                    'limit' => !empty($mpAttribute['limit']) ? $mpAttribute['limit'] : null,
                )
            );
        } else {
            $result['dataType'] = 'text';
        }

        return $result;
    }

    protected function getShopAttributeDetails($sAttributeCode)
    {
        return array(
            'values' => $this->getShopAttributeValues($sAttributeCode),
            'attributeDetails' => MLFormHelper::getShopInstance()->getFlatShopAttributesForMatching($sAttributeCode),
        );
    }

    /**
     * In case that multiple values are sent for shop and marketplace, that information will be json_encoded array.
     * Deserialization is done so that it can be properly saved to database.
     * @param $matchedAttribute
     */
    protected function transformMatching(&$matchedAttribute)
    {
        if (isset($matchedAttribute['Values']) && is_array($matchedAttribute['Values'])) {
            $emptyOptionValue = 'noselection';
            $multiSelectKey = 'multiselect';

            foreach ($matchedAttribute['Values'] as &$matchedAttributeValue) {
                if (is_array($matchedAttributeValue)) {
                    if (is_array($matchedAttributeValue['Shop']['Key'])) {
                        $matchedAttributeValue['Shop']['Value'] =
                            json_decode($matchedAttributeValue['Shop']['Value'], true);

                    } else if (strtolower($matchedAttributeValue['Shop']['Key']) === $multiSelectKey){
                        // If multi select is chosen but nothing is selected from multiple select, this value should be ignored.
                        $matchedAttributeValue['Shop']['Key'] = $emptyOptionValue;
                    }

                    if (is_array($matchedAttributeValue['Marketplace']['Key'])) {
                        $matchedAttributeValue['Marketplace']['Value'] =
                            json_decode($matchedAttributeValue['Marketplace']['Value'], true);

                    } else if (strtolower($matchedAttributeValue['Marketplace']['Key']) === $multiSelectKey) {
                        // If multi select is chosen but nothing is selected from multiple select, this value should be ignored.
                        $matchedAttributeValue['Marketplace']['Key'] = $emptyOptionValue;
                    }
                }
            }
        }
    }

    protected function getProductId()
    {
        if (isset($this->oProduct)) {
            $aVariations = $this->oProduct->getVariants();
            if (isset($aVariations) && count($aVariations) > 1) {
                return $aVariations[0]->get('id');
            }

            return $sProductId = $this->oProduct->get('id');
        }

        return null;
    }

    protected static function getMessage($sIdentifier, $aReplace = array())
    {
        return MLI18n::gi()->get(MLModule::gi()->getMarketPlaceName() . $sIdentifier, $aReplace);
    }

    protected static function getMPName()
    {
        return MLModule::gi()->getMarketPlaceName();
    }

    /**
     * Get the factory name for prepare model (e.g., 'amazon_prepare', 'ebay_prepare')
     * Used to make the abstract class marketplace-agnostic
     * @return string
     */
    protected function getPrepareFactoryName()
    {
        return strtolower(MLModule::gi()->getMarketPlaceName(true)) . '_prepare';
    }

    /**
     * Get the factory name for prepare longtext model (e.g., 'amazon_preparelongtext', 'ebay_preparelongtext')
     * Used to make the abstract class marketplace-agnostic
     * @return string
     */
    protected function getPrepareLongTextFactoryName()
    {
        return strtolower(MLModule::gi()->getMarketPlaceName(true)) . '_preparelongtext';
    }

    /**
     * Get the prepare table name (e.g., 'magnalister_amazon_prepare', 'magnalister_ebay_prepare')
     * Used to make the abstract class marketplace-agnostic
     * @return string
     */
    protected function getPrepareTableName()
    {
        return 'magnalister_' . strtolower(MLModule::gi()->getMarketPlaceName(true)) . '_prepare';
    }

    /**
     * Get the ProductsID field name from prepare model
     * Amazon uses 'ProductsID', eBay uses 'products_id'
     * @return string
     */
    protected function getPrepareProductIdFieldName()
    {
        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        return $oPrepare->getProductIdFieldName();
    }

    public function getManipulateMarketplaceAttributeValues($values) {
        return MLFormHelper::getPrepareAMCommonInstance()->getManipulateMarketplaceAttributeValues($values);
    }

    /**
     * Only for eBay and Hood
     * @return ML_Ebay_Model_Service_AddItems|ML_Amazon_Model_Service_AddItems|ML_Hood_Model_Service_AddItems
     * @throws MLAbstract_Exception
     * @throws ML_Filesystem_Exception
     */
    protected function verifyItemByMarketplace() {
        list($oProduct, $oProductList) = $this->getFirstSelectedProduct();

        /* @var $oService ML_Ebay_Model_Service_AddItems|ML_Amazon_Model_Service_AddItems */
        $oService = MLService::getAddItemsInstance()->setValidationMode(true)->setProductList($oProductList);
        $cacheKey = MLModule::gi()->getMarketPlaceName(false).'_' . MLModule::gi()->getMarketPlaceId() . '_VerifyAddItems_Error';
        if (MLRequest::gi()->data('offset') == 0) {
            MLCache::gi()->delete($cacheKey);
            try {
                $oService->execute();
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug(__FUNCTION__.'::'.__LINE__.': exception', ['exception' => $oEx]);
                $this->handleMarketplaceSpecificError($oEx, $oProduct, $oService);
                // The verify was aborted, so nothing reached the marketplace. If the
                // marketplace-specific handling did not register an error - it only
                // knows a few error codes, and a PHP warning turned into an
                // ErrorException by the shop is none of them - register it here.
                // Otherwise haveError() stays false, the product is marked
                // verified='OK' and the form reports success although no API request
                // was ever sent.
                if (!$oService->haveError()) {
                    $sMessage = $oEx->getMessage();
                    if ('' === trim($sMessage)) {
                        $sMessage = get_class($oEx).' ('.$oEx->getCode().')';
                    }
                    $oService->addError($sMessage);
                    MLMessage::gi()->addError($sMessage, '', false);
                }
            }
            // One place for both outcomes, and never a falsy value while there is an
            // error. The pages after this one read the value back and anything falsy
            // means "no error" to them, so the error state has to survive as something
            // true. Two ways it did not:
            //   - the API answered with an error, so execute() did not throw at all and
            //     the plain false was cached although haveError() was true,
            //   - or it threw with an empty message, because the marketplace sends the
            //     text per item and MagnaConnector builds the exception message from
            //     the overall FATAL entries only.
            // Either way every page but the first set verified='OK' and reported the
            // preparation as saved. A product with more variants than one page holds
            // (iPrepareProductsLimit) always has such a following page, which is why
            // this only ever showed on variation products.
            $mCachedError = false;
            if ($oService->haveError()) {
                $mCachedError = trim((string)$oService->getFirstError());
                if ('' === $mCachedError) {
                    $mCachedError = 'VerifyAddItems reported an error without a message';
                }
            }
            MLCache::gi()->set($cacheKey, $mCachedError);

        } else {
            $error = MLCache::gi()->get($cacheKey);
            if ($error) {
                $oService->addError($error);
            }
        }

        if ($oService->haveError()) {
            // The service is the only place that knows about all of them: part of the
            // marketplace errors never reaches MLMessage, or only as a warning.
            $this->setPrepareError();
            $this->oPrepareList->set('verified', 'ERROR');
        } else {
            $this->oPrepareList->set('verified', 'OK');
        }
        return $oService;
    }

    /**
     * Only for eBay and Hood
     * @return ML_Productlist_Model_ProductList_ShopAbstract
     * @throws Exception
     */
    protected function getFirstSelectedProduct() {
        $iParentId = null;
        foreach ($this->oSelectList->getList() as $oVariant) {
            $sProductsId = $oVariant->get('pid');
            $oProduct = MLProduct::factory()->set('id', $sProductsId);
            if (
                $iParentId !== null &&
                $iParentId != $oProduct->get('parentid')
            ) {
                break;
            }
            $oProductList = MLProductList::gi('generic')->addVariant($oProduct);
            $iParentId = $oProduct->get('parentid');
        }
        return array($oProduct, $oProductList);
    }


    /**
     * @param Exception $oEx
     * @param $oProduct ML_Shop_Model_Product_Abstract
     * @param $oService ML_Ebay_Model_Service_AddItems
     * @return void
     * @throws MLAbstract_Exception
     */
    protected function handleMarketplaceSpecificError($oEx, $oProduct, $oService) {

    }
    protected function getExtraFieldset($mParentValue) {

    }

    /**
     * Implement the function in marketplace to add fields to extra field set for attributes matching
     *
     * @param $aSubfield
     * @param $aSubfieldExtra
     * @param $aAjaxField
     * @return void
     */
    protected function populateExtraFieldsetFields($aSubfield, $aSubfieldExtra, $aAjaxField) {

    }

    protected function getExtraFieldsetView($aExtraFieldsetOptional) {

    }

    /**
     * Implement the function in marketplace to get the type of the values for extra field set in attributes matching
     *
     */
    protected function getExtraFieldsetType() {
        return null;
    }

    protected function isAttributeExtra($key) {
        return false;
    }

    protected function getMatchingFallback($variationGroups) {
    }

    protected function setMissingFreetextAttributesError($key, array $aErrors) {
        $aErrors[] = $key . self::getMessage('_prepare_variations_error_free_text');
        return $aErrors;
    }

    protected function setMissingRequiredAttrbiteError($sAttributeName, array $aErrors) {
        $aErrors[] = self::getMessage('_prepare_variations_error_text', array('attribute_name' => $sAttributeName));
        return $aErrors;
    }

    /**
     * Check if there's a variation theme error by looking for the specific error message
     * @return bool
     */
    protected function hasVariationThemeError() {
        $messages = MLMessage::gi()->getAll();
        $variationThemeErrorMessage = self::getMessage('_prepare_variations_theme_mandatory_error');

        //6 is index errors in messages
        if (!empty($messages[6])) {
            foreach ($messages[6] as $errorMessage) {
                if (strpos($errorMessage['message'], $variationThemeErrorMessage) !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function getVariationGroup() {
        return MLFormHelper::getPrepareAMCommonInstance()->getVariationGroup(
            $this->getField('variationgroups.value', 'value'),
            $this->getField('attributename', 'value')
        );
    }

    function initializeShopAttributeSelections($aShopAttributes) {
        return MLFormHelper::getPrepareAMCommonInstance()->initializeShopAttributeSelections($aShopAttributes);
    }
}
