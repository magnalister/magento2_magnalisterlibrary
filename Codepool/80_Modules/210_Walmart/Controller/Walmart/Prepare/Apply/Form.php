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
MLFilesystem::gi()->loadClass('Walmart_Helper_Model_Service_IndependentAttributes');

/**
 * Walmart prepare form. Its attribute matching is the shared React component
 * (View/widget/form/type/variations.php): the API delivers Walmart's
 * groups as flat parent__child attributes and its conditionally required
 * attributes as parent-child links, so the component needs no Walmart code -
 * this controller feeds it and keeps its saves intact.
 *
 * Save: each page of the recursive save stores the
 * rows and verifies ALL of them in one VerifyAddItems call through the same
 * AddItems builder the upload uses; Verified / PrepareError are written per
 * row. Business validation lives in the API - the form only parses input.
 *
 * The fields every item needs whatever its product type (product name, brand,
 * key features, MSRP, barcode + type, country of origin, shipping weight, lag
 * time) are a second matching block, as Otto/Temu's category-independent
 * attributes: identifier category_independent_attributes, stored in
 * CategoryIndependentShopVariation(Id) - its saves never touch ShopVariation.
 */
class ML_Walmart_Controller_Walmart_Prepare_Apply_Form extends ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract {

    /**
     * Selection rows per page of the recursive save (Temu's rule): the
     * rows are variants, and with the base size of 5 a master's variants would
     * be split over several requests. iMaxVariantCount defaults to
     * PHP_INT_MAX, so it is capped - uncapped, a bulk selection would run in
     * one request.
     */
    const PREPARE_PAGE_VARIANT_CAP = 500;

    /** @var array|null productId => row before a React save, read while the save lock is held */
    protected $aMatchingBefore = null;

    /** The independent block's prepare columns and long-text reference. */
    const INDEPENDENT_FIELD = 'CategoryIndependentShopVariation';
    const INDEPENDENT_ID_FIELD = 'CategoryIndependentShopVariationId';
    const INDEPENDENT_REFERENCE = 'categoryindependentshopvariation';

    public function __construct() {
        $this->iPrepareProductsLimit = max(
            $this->iPrepareProductsLimit,
            min((int)MLSetting::gi()->get('iMaxVariantCount'), self::PREPARE_PAGE_VARIANT_CAP),
            50
        );
        parent::__construct();
        MLSettingRegistry::gi()->addJs(array('react/dist/magnalister-variations.umd.js'));
        MLSettingRegistry::gi()->addCss(array('react/dist/style.css'));
        // Flushes the React matching before the prepare form submits.
        MLSettingRegistry::gi()->addJs(array('magnalister.walmart.prepareform.recursive.ajax.js'));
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
     * React saves the matching via AJAX and the submitted form carries no
     * matching fields - writing them here would wipe what React saved. Only the
     * productType is stored.
     *
     * @param array  $shopVariation empty for the React form
     * @param string $category
     * @return void
     */
    protected function saveShopVariationAndPrimaryCategory($shopVariation, $category) {
        $oPrepareTable = MLDatabase::getPrepareTableInstance();
        $this->oPrepareList->set($oPrepareTable->getPrimaryCategoryFieldName(), $category);
    }

    /**
     * Serializes the parallel React saves into one product's prepare record,
     * and gives the rows they mark for re-verification the "matching changed" reason.
     *
     * @return void
     */
    public function renderAjax() {
        $sLock = null;
        $sAction = MLRequest::gi()->data('action');
        if (in_array($sAction, array('saveAttributeMatching', 'saveAttributeMatchingBatch'), true)) {
            $oQuery = $this->oSelectList->getQueryObject();
            $aSelected = $oQuery->getResult();
            $aFirst = $aSelected ? reset($aSelected) : array();
            // saveAttributeMatching marks every selected row (base getAll()); the Batch action marks only this page (base getResult()).
            // Registered before the lock: shutdown functions run in registration order, so the matching-changed step
            // still holds the lock; the snapshot is read after the lock, once a parallel save has finished.
            $sWhere = $this->markMatchingChangedAtShutdown($sAction === 'saveAttributeMatching' ? $oQuery->getAll() : $aSelected);
            $sLock = MLFormHelper::getPrepareAMCommonInstance()->acquireSaveLock(isset($aFirst['pID']) ? 'product_'.$aFirst['pID'] : '');
            if ($sWhere !== null) {
                $this->aMatchingBefore = $this->matchingSnapshot($sWhere);
            }
        }

        // routed on the request alone: a missed lock must never send this block to the product-type save
        if (in_array($sAction, array('saveAttributeMatching', 'saveAttributeMatchingBatch'), true)
            && MLRequest::gi()->data('variationGroup') === ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER) {
            // ends the request; the save lock is released at shutdown, after the matching-changed step
            $this->renderIndependentSave($sAction);
        }

        parent::renderAjax();
        MLFormHelper::getPrepareAMCommonInstance()->releaseSaveLock($sLock);
    }

    /**
     * Runs once per page of the recursive save: stores the productType
     * (React already saved the matching) and, on the real Save, verifies the
     * page. The last page decides where the merchant lands: true = the
     * product list, false = the form.
     *
     * @return bool
     */
    protected function triggerBeforeFinalizePrepareAction() {
        $aActions = $this->getRequest($this->sActionPrefix);
        $blSave = isset($aActions['prepareaction']) && $aActions['prepareaction'] === '1';
        $this->oPrepareList->set('preparetype', $this->getSelectionNameValue());
        $this->setPreparedStatus(true);
        $aParseErrors = $this->collectParseErrors();

        $aMatching = $this->getRequestField();
        $sIdentifier = $this->validateAndGetCategoryIdentifier($aMatching);
        if ($sIdentifier === false) {
            return false;
        }

        $this->finalizePreparation($blSave, array(), null, $sIdentifier, $this->getCustomIdentifier(), $aMatching);
        if (!$blSave) {
            return false;
        }

        // Stored as OPEN (prepared, not verified) until this page's verify has
        // finished; only a completed verify writes OK/ERROR.
        $this->oPrepareList->set('verified', 'OPEN');
        $this->oPrepareList->save();
        return $this->verifyPage($aParseErrors, $sIdentifier);
    }

    /**
     * Items = every row saved in this request - the base verifies only the
     * first master of the first page and copies that result to the others.
     *
     * @return ML_Walmart_Model_Service_AddItems
     */
    protected function verifyItemByMarketplace() {
        $oList = MLProductList::gi('generic');
        foreach ($this->oSelectList->get('pid') as $sProductId) {
            $oProduct = MLProduct::factory()->set('id', $sProductId);
            if ($oProduct->exists()) {
                $oList->addVariant($oProduct);
            }
        }
        /* @var $oService ML_Walmart_Model_Service_AddItems */
        $oService = MLService::getAddItemsInstance()->setValidationMode(true)->setProductList($oList);
        try {
            $oService->execute();
        } catch (Exception $oEx) {
            $this->addVerifyFailure($oService, $oEx);
        } catch (Throwable $oEx) { // PHP 7+ (shop code fails with Error/TypeError), never reached on PHP 5.6
            $this->addVerifyFailure($oService, $oEx);
        }
        return $oService;
    }

    /**
     * The failure becomes the transport reason (getFirstError()): the rows of
     * the page stay OPEN instead of the whole save aborting.
     *
     * @param ML_Walmart_Model_Service_AddItems $oService
     * @param Exception|Throwable $oEx
     * @return void
     */
    protected function addVerifyFailure($oService, $oEx) {
        MLMessage::gi()->addDebug($oEx);
        $oService->addError($oEx->getMessage());
    }

    /**
     * One VerifyAddItems call for the page; Verified / PrepareError per row.
     *
     * @param array  $aParseErrors productId => input-error lines of this page
     * @param string $sIdentifier  productType (category id) of the form
     * @return bool true when no row of the page is ERROR or OPEN
     */
    protected function verifyPage(array $aParseErrors, $sIdentifier) {
        $oService = $this->verifyItemByMarketplace();
        /* @var $oResult ML_Walmart_Helper_Model_Service_VerifyResult */
        $oResult = MLHelper::gi('Model_Service_VerifyResult');
        $aResult = $oResult->map(
            (array)$oService->getResponse(),
            $oService->getSkuProductIds(),
            $oService->getBuildErrors(),
            $oService->getFirstError()
        );
        $aRows = $oResult->withParseErrors($aResult['rows'], $aParseErrors);
        $aLabels = $this->attributeLabels($sIdentifier);
        $this->writeRowOutcomes($this->labeledRows($aRows, $aLabels));
        $this->addVerifyMessages(
            $this->failedEntries($aRows, $oService->getSkuProductIds()),
            $aResult,
            $oService->getSkuProductTypes(),
            $sIdentifier,
            $aLabels
        );

        foreach ($aRows as $aOutcome) {
            if ($aOutcome['status'] !== 'OK') {
                return false;
            }
        }
        $this->addSavedMessage();
        return true;
    }

    /**
     * @return array productId => "Field: message" lines of the input errors
     */
    protected function collectParseErrors() {
        $aOut = array();
        foreach ((array)$this->oPrepareHelper->aErrors as $mError) {
            if (is_array($mError) && isset($mError['product_id'], $mError['field'], $mError['message'])) {
                $aOut[$mError['product_id']][] = $mError['field'].': '.MLI18n::gi()->get($mError['message']);
            }
        }
        return $aOut;
    }

    /**
     * setPreparedStatus() knows only OK/ERROR - OPEN and the lines are written here.
     *
     * @param array $aRows productId => array('status' => ..., 'lines' => ...)
     * @return void
     */
    protected function writeRowOutcomes(array $aRows) {
        foreach ($aRows as $iProductId => $aOutcome) {
            try {
                $oRow = $this->oPrepareList->getByKey('['.$iProductId.']');
            } catch (Exception $oEx) {
                continue;
            }
            if ($oRow === null) {
                continue;
            }
            $oRow->set('verified', $aOutcome['status']);
            $oRow->set('prepareerror', $aOutcome['lines'] ? $aOutcome['lines'] : null);
        }
    }

    /**
     * @param array $aRows          productId => outcome
     * @param array $aSkuProductIds sku => product ids
     * @return array list of array('sku', 'name', 'lines') - one per SKU with a failed row
     */
    protected function failedEntries(array $aRows, array $aSkuProductIds) {
        $aFailed = array();
        foreach ($aSkuProductIds as $sSku => $aProductIds) {
            $iProductId = reset($aProductIds);
            if (!isset($aRows[$iProductId]) || $aRows[$iProductId]['status'] === 'OK') {
                continue;
            }
            $aFailed[] = array(
                'sku' => (string)$sSku,
                'name' => (string)MLProduct::factory()->set('id', $iProductId)->getName(),
                'lines' => $aRows[$iProductId]['lines'],
            );
        }
        return $aFailed;
    }

    /**
     * The error, warning and success messages after the verify - all with $blShowInAjax = false so they survive the recursive AJAX.
     *
     * @param array  $aFailed          failedEntries()
     * @param array  $aResult          VerifyResult::map()
     * @param array  $aSkuProductTypes sku => productType
     * @param string $sIdentifier
     * @param array  $aLabels attributeLabels()
     * @return void
     */
    protected function addVerifyMessages(array $aFailed, array $aResult, array $aSkuProductTypes, $sIdentifier, array $aLabels = array()) {
        /* @var $oMessages ML_Walmart_Helper_Model_Service_VerifyMessages */
        $oMessages = MLHelper::gi('Model_Service_VerifyMessages');
        $blSingle = count($this->getSelectionDistinctParentIds()) === 1;
        $aRowKeys = ($blSingle && $aFailed) ? $this->attributeRowKeys($sIdentifier) : array();
        foreach ($oMessages->errors($aFailed, $blSingle, $aRowKeys, MLI18n::gi()->get('walmart_prepare_verify_more'), $aLabels) as $sMessage) {
            MLMessage::gi()->addError($sMessage, '', false);
        }
        foreach ($oMessages->warnings($aResult['warnings']) as $sMessage) {
            MLMessage::gi()->addNotice($sMessage, '', false);
        }
        $aProductTypes = array();
        foreach ($aResult['unchecked'] as $sSku) {
            if (!empty($aSkuProductTypes[$sSku])) {
                $aProductTypes[$aSkuProductTypes[$sSku]] = true;
            }
        }
        foreach (array_keys($aProductTypes) as $sProductType) {
            $sEscaped = htmlspecialchars((string)$sProductType, ENT_QUOTES, 'UTF-8');
            MLMessage::gi()->addNotice(sprintf(MLI18n::gi()->get('walmart_prepare_verify_spec_unchecked'), $sEscaped), '', false);
        }
    }

    /**
     * Fails soft: a cold-cache category-details call can throw (e.g. the API is
     * unreachable) - the messages then just have no scroll links instead of
     * blocking the save.
     *
     * @param string $sIdentifier productType (category id)
     * @return array line field => React row key: attribute ids as they are, axes as variation_dim_<axis>
     */
    protected function attributeRowKeys($sIdentifier) {
        try {
            $aDetails = $this->callGetCategoryDetails($sIdentifier);
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
            return array();
        }
        $aKeys = array();
        if (!empty($aDetails['DATA']['attributes'])) {
            foreach (array_keys($aDetails['DATA']['attributes']) as $sKey) {
                $aKeys[(string)$sKey] = (string)$sKey;
            }
        }
        if (!empty($aDetails['DATA']['variation_details'])) {
            foreach ($aDetails['DATA']['variation_details'] as $aDimension) {
                $aKeys[(string)$aDimension['id']] = ML_Walmart_Helper_Controller_Widget_Form_PrepareAMCommon::VARIATION_PREFIX.$aDimension['id'];
            }
        }
        return array_merge($aKeys, MLHelper::gi('Model_Service_IndependentAttributes')->rowKeys());
    }


    /**
     * The labels the merchant reads for the attribute keys the API names in
     * its lines: the product type's attributes and variation dimensions, and
     * the independent block's rows. Fails soft like attributeRowKeys().
     *
     * @param string $sIdentifier productType (category id)
     * @return array attribute key => label
     */
    protected function attributeLabels($sIdentifier) {
        $aLabels = array();
        foreach (MLFormHelper::getPrepareAMCommonInstance()->independentAttributesForReact() as $sName => $aRow) {
            if (!empty($aRow['value'])) {
                $aLabels[(string)$sName] = (string)$aRow['value'];
            }
        }
        try {
            $aDetails = $this->callGetCategoryDetails($sIdentifier);
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
            return $aLabels;
        }
        foreach (isset($aDetails['DATA']['attributes']) ? (array)$aDetails['DATA']['attributes'] : array() as $sKey => $aAttribute) {
            if (is_array($aAttribute) && !empty($aAttribute['title'])) {
                $aLabels[(string)$sKey] = (string)$aAttribute['title'];
            }
        }
        foreach (isset($aDetails['DATA']['variation_details']) ? (array)$aDetails['DATA']['variation_details'] : array() as $aDimension) {
            if (is_array($aDimension) && isset($aDimension['id']) && !empty($aDimension['name'])) {
                $aLabels[(string)$aDimension['id']] = (string)$aDimension['name'];
            }
        }
        return $aLabels;
    }

    /**
     * @param array $aRows   productId => array('status', 'lines')
     * @param array $aLabels attributeLabels()
     * @return array the rows with labelled lines (stored for the list's error tooltip)
     */
    protected function labeledRows(array $aRows, array $aLabels) {
        /* @var $oMessages ML_Walmart_Helper_Model_Service_VerifyMessages */
        $oMessages = MLHelper::gi('Model_Service_VerifyMessages');
        foreach ($aRows as $iProductId => $aOutcome) {
            if (!empty($aOutcome['lines'])) {
                $aRows[$iProductId]['lines'] = $oMessages->labelLines((array)$aOutcome['lines'], $aLabels);
            }
        }
        return $aRows;
    }

    /**
     * prepareSavedSuccess with the link to the Upload tab (Temu, Amazon).
     *
     * @return void
     */
    protected function addSavedMessage() {
        $sUploadUrl = str_replace('_prepare_apply_form', '_checkin', $this->getCurrentUrl());
        MLMessage::gi()->addSuccess(str_replace('{#link#}', $sUploadUrl, MLI18n::gi()->get('prepareSavedSuccess')), '', false);
    }

    /**
     * A React matching save marks the rows ERROR for re-verification
     * (base); their PrepareError must then say why instead of showing the last
     * verify errors. The React form also saves when it mounts, with the same
     * matching: a row whose matchings (ShopVariationId, CategoryIndependentShopVariationId) did not change gets its
     * previous Verified / PrepareError back, so opening the form never undoes
     * a verify. The save ends the request inside renderAjax(), so this runs at
     * shutdown - after the save is written.
     *
     * @param array $aSelected selection rows (pID)
     * @return string|null " WHERE ..." of the touched rows for matchingSnapshot(), null when there are none
     */
    private function markMatchingChangedAtShutdown(array $aSelected) {
        $aIds = array();
        foreach ($aSelected as $aRow) {
            if (isset($aRow['pID'])) {
                $aIds[] = (int)$aRow['pID'];
            }
        }
        if (!$aIds) {
            return null;
        }
        $sTable = MLDatabase::getPrepareTableInstance()->getTableName();
        $iMpId = (int)MLModule::gi()->getMarketPlaceId();
        $sWhere = ' WHERE mpID = '.$iMpId.' AND products_id IN ('.implode(', ', $aIds).')';
        $sError = json_encode(array(MLI18n::gi()->get('walmart_prepare_matching_changed')));
        register_shutdown_function(function () use ($sTable, $iMpId, $sWhere, $sError) {
            try {
                $aBefore = (array)$this->aMatchingBefore;
                $oDb = MLDatabase::getDbInstance();
                foreach ((array)$oDb->fetchArray('SELECT products_id, ShopVariationId, '.self::INDEPENDENT_ID_FIELD.', Verified FROM '.$sTable.$sWhere) as $aRow) {
                    $iId = (int)$aRow['products_id'];
                    $aKey = array('mpID' => $iMpId, 'products_id' => $iId);
                    if (isset($aBefore[$iId])
                        && (string)$aBefore[$iId]['ShopVariationId'] === (string)$aRow['ShopVariationId']
                        && (string)$aBefore[$iId][self::INDEPENDENT_ID_FIELD] === (string)$aRow[self::INDEPENDENT_ID_FIELD]) {
                        $oDb->update($sTable, array('Verified' => $aBefore[$iId]['Verified'], 'PrepareError' => $aBefore[$iId]['PrepareError']), $aKey);
                    } elseif ($aRow['Verified'] === 'ERROR') {
                        $oDb->update($sTable, array('PrepareError' => $sError), $aKey);
                    }
                }
            } catch (Exception $oEx) {
                // the next Save verifies again anyway
            }
        });
        return $sWhere;
    }

    /**
     * @param string $sWhere " WHERE ..." of the rows the React save touches
     * @return array productId => array('ShopVariationId', 'CategoryIndependentShopVariationId', 'Verified', 'PrepareError') before the save
     */
    private function matchingSnapshot($sWhere) {
        $aBefore = array();
        $sQuery = 'SELECT products_id, ShopVariationId, '.self::INDEPENDENT_ID_FIELD.', Verified, PrepareError FROM '
            .MLDatabase::getPrepareTableInstance()->getTableName().$sWhere;
        foreach ((array)MLDatabase::getDbInstance()->fetchArray($sQuery) as $aRow) {
            $aBefore[(int)$aRow['products_id']] = $aRow;
        }
        return $aBefore;
    }

    // ── Product-type-independent matching block ─────────────────────────────

    /**
     * @param string $sVariationValue category_independent_attributes
     * @return array name => row of the independent block (PrepareAMCommon)
     */
    public function getMPCategoryIndependentAttributes($sVariationValue) {
        return MLFormHelper::getPrepareAMCommonInstance()->independentAttributesForReact();
    }

    /**
     * The block reads its own column (the product's, else the global matching
     * of the Attributes Matching tab); everything else as before.
     *
     * @param string $sIdentifier
     * @param string $sCustomIdentifier
     * @return array|null
     */
    protected function getPreparedData($sIdentifier, $sCustomIdentifier) {
        if ($sIdentifier !== ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER) {
            return parent::getPreparedData($sIdentifier, $sCustomIdentifier);
        }
        $aStored = $this->oPrepareList->get(strtolower(self::INDEPENDENT_FIELD));
        $sProductId = $this->getProductId();
        $aValue = null;
        if (!empty($aStored) && isset($aStored['['.$sProductId.']'])) {
            $aValue = $aStored['['.$sProductId.']'];
        } elseif (!empty($aStored)) {
            $aValue = reset($aStored);
        }
        return empty($aValue) ? $this->getAttributesFromDB($sIdentifier, $sCustomIdentifier) : $aValue;
    }

    /**
     * @param string $sIdentifier
     * @param string $sCustomIdentifier
     * @param string $sAttributeCode
     * @return mixed
     */
    protected function getErrorValue($sIdentifier, $sCustomIdentifier, $sAttributeCode) {
        if ($sIdentifier !== ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER) {
            return parent::getErrorValue($sIdentifier, $sCustomIdentifier, $sAttributeCode);
        }
        $aValue = $this->oPrepareList->get(strtolower(self::INDEPENDENT_FIELD));
        $sProductId = $this->getProductId();
        if (!empty($aValue['['.$sProductId.']'][$sAttributeCode]['Error'])) {
            return $aValue['['.$sProductId.']'][$sAttributeCode]['Error'];
        }
        return false;
    }

    /**
     * Walmart's known GTIN exemption decision for the product type + brand of
     * the product, shown under the block (it stood under the old Product ID type).
     *
     * @return string HTML, '' without a product type or a decision
     */
    public function gtinExemptionHint() {
        $sCategory = (string)$this->oPrepareHelper->getField('primarycategory', 'value');
        if ($sCategory === '' || $this->oProduct === null) {
            return '';
        }
        $aMatched = MLHelper::gi('Model_Service_AttributesMatching')->mergeConvertedMatchingToNameValue(
            (array)$this->getPreparedData(ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER, ''),
            $this->oProduct,
            $this->oProduct
        );
        $sBrand = (isset($aMatched['Brand']) && is_scalar($aMatched['Brand']) && trim((string)$aMatched['Brand']) !== '')
            ? trim((string)$aMatched['Brand']) : trim((string)$this->oProduct->getManufacturer());
        $sLine = MLHelper::gi('Model_Listings_GtinExemptionBox')->pairLine($sCategory, $sBrand);
        return ($sLine === '') ? '' : '<p class="small">'.htmlspecialchars($sLine, ENT_QUOTES, 'UTF-8').'</p>';
    }

    /**
     * Answers a React save of the independent block and ends the request.
     *
     * @param string $sAction saveAttributeMatching | saveAttributeMatchingBatch
     * @return void
     */
    protected function renderIndependentSave($sAction) {
        header('Content-type: application/json');
        header('Cache-Control: no-cache, must-revalidate');
        try {
            $aResponse = ($sAction === 'saveAttributeMatching') ? $this->saveIndependentAttribute() : $this->saveIndependentAttributeBatch();
        } catch (Exception $oEx) {
            $aResponse = array('success' => false, 'error' => array($oEx->getMessage()));
        }
        echo json_encode($this->addAjaxDebugBar($aResponse));
        MagnalisterFunctions::stop();
    }

    /**
     * One row saved (or deleted) for every selected product: the first
     * product's matching is read-modify-written, the others get its TextId.
     *
     * @return array React save reply
     */
    private function saveIndependentAttribute() {
        $aSelected = $this->oSelectList->getQueryObject()->getAll();
        $sAttributeKey = MLRequest::gi()->data('attributeKey');
        $sActionType = MLRequest::gi()->data('actionType');
        $sRaw = MLRequest::gi()->data('attributeData');
        $mAttributeData = ($sRaw !== null && $sRaw !== '') ? json_decode($sRaw, true) : null;
        if (empty($sAttributeKey)) {
            throw new Exception('Invalid parameters: attributeKey is required');
        }
        $iMpId = MLModule::gi()->getMarketPlaceId();
        $aOldTextIds = $this->independentTextIds($aSelected, $iMpId);
        $aErrors = array();
        $aActions = array();
        $sNewTextId = null;
        $aFirst = reset($aSelected);
        if ($aFirst) {
            $sProductId = $aFirst['pID'];
            try {
                $aMatching = $this->persistedIndependentMatching($iMpId, $sProductId);
                if (empty($aMatching)) {
                    $aMatching = (array)$this->getAttributesFromDB(ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER, '');
                }
                if ($sActionType === 'delete') {
                    unset($aMatching[$sAttributeKey]);
                    $aActions[$sProductId] = 'deleted';
                } else {
                    $aMatching[$sAttributeKey] = $mAttributeData;
                    $aActions[$sProductId] = 'updated';
                }
                $sNewTextId = $this->saveIndependentMatching($iMpId, $sProductId, $aMatching, $this->getSelectionNameValue());
            } catch (Exception $oEx) {
                $aErrors[] = array('product' => $sProductId, 'error' => $oEx->getMessage());
            }
        }
        if ($sNewTextId && count($aSelected) > 1) {
            $aActions = array_merge($aActions, $this->shareIndependentTextId($aSelected, $iMpId, $sNewTextId, $sActionType, $aErrors));
        }
        $this->cleanupIndependentTextIds($aOldTextIds);
        return array('success' => empty($aErrors), 'action' => $aActions, 'error' => $aErrors, 'newTextId' => $sNewTextId);
    }

    /**
     * All rows at once (the React mount and the flush before submit) for every
     * selected product, merged into the stored matching so a stale payload
     * cannot drop a row changed meanwhile; a complete payload (completeMatching,
     * the flush before submit) is the whole truth and drops rows it no longer has.
     * The mount's initialization never creates a prepare row: a product only
     * looked at stays unprepared (the upload falls back to the shop values).
     *
     * @return array React save reply
     */
    private function saveIndependentAttributeBatch() {
        $sRaw = MLRequest::gi()->data('attributesData');
        $aAttributes = ($sRaw !== null && $sRaw !== '') ? json_decode($sRaw, true) : null;
        if (empty($aAttributes) || !is_array($aAttributes)) {
            throw new Exception('Invalid parameters: attributesData is required');
        }
        $iMpId = MLModule::gi()->getMarketPlaceId();
        $aSelected = $this->filterProductsForAttributeMatchingInitialization(
            $this->oSelectList->getQueryObject()->getAll(),
            $iMpId,
            self::INDEPENDENT_ID_FIELD,
            self::INDEPENDENT_FIELD
        );
        if ($this->isMissingOnlyAttributeMatchingInitialization()) {
            $aSelected = $this->withPrepareRow($aSelected, $iMpId);
        }
        if (empty($aSelected)) {
            return array('success' => true, 'action' => array(), 'error' => array(), 'newTextId' => null);
        }
        $aOldTextIds = $this->independentTextIds($aSelected, $iMpId);
        $aErrors = array();
        $aActions = array();
        $sNewTextId = null;
        $aFirst = reset($aSelected);
        $sProductId = $aFirst['pID'];
        try {
            $aMatching = $this->persistedIndependentMatching($iMpId, $sProductId);
            foreach ($aAttributes as $sKey => $mValue) {
                $aMatching[$sKey] = $mValue;
            }
            if (MLRequest::gi()->data('completeMatching') === '1') {
                $aMatching = array_intersect_key($aMatching, $aAttributes);
            }
            $sNewTextId = $this->saveIndependentMatching($iMpId, $sProductId, $aMatching, $this->getAttributeMatchingSavePrepareType());
            $aActions[$sProductId] = 'saved';
        } catch (Exception $oEx) {
            $aErrors[] = array('product' => $sProductId, 'error' => $oEx->getMessage());
        }
        if ($sNewTextId && count($aSelected) > 1) {
            $aActions = array_merge($aActions, $this->shareIndependentTextId($aSelected, $iMpId, $sNewTextId, MLRequest::gi()->data('actionType'), $aErrors));
        }
        $this->cleanupIndependentTextIds($aOldTextIds);
        return array('success' => empty($aErrors), 'action' => $aActions, 'error' => $aErrors, 'newTextId' => $sNewTextId);
    }

    /**
     * @param array $aSelected selection rows (pID)
     * @param int   $iMpId
     * @return array the rows whose product already has a prepare row
     */
    private function withPrepareRow(array $aSelected, $iMpId) {
        $oDb = MLDatabase::getDbInstance();
        $aIds = array();
        foreach ($aSelected as $aRow) {
            if (!empty($aRow['pID'])) {
                $aIds[] = $oDb->escape($aRow['pID']);
            }
        }
        if (!$aIds) {
            return array();
        }
        $sField = $this->getPrepareProductIdFieldName();
        $aExisting = array();
        foreach ((array)$oDb->fetchArray('SELECT '.$sField.' FROM '.$this->getPrepareTableName()
            ." WHERE mpID = '".$oDb->escape($iMpId)."' AND ".$sField." IN ('".implode("', '", $aIds)."')") as $aRow) {
            $aExisting[(string)$aRow[$sField]] = true;
        }
        $aOut = array();
        foreach ($aSelected as $aRow) {
            if (isset($aRow['pID']) && isset($aExisting[(string)$aRow['pID']])) {
                $aOut[] = $aRow;
            }
        }
        return $aOut;
    }

    /**
     * Writes one product's independent matching (never PrimaryCategory or
     * ShopVariation) and marks the row for re-verification.
     *
     * @param int    $iMpId
     * @param string $sProductId
     * @param array  $aMatching
     * @param string $sPrepareType
     * @return string|null the TextId the matching is stored under
     */
    private function saveIndependentMatching($iMpId, $sProductId, array $aMatching, $sPrepareType) {
        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $oPrepare->set('mpid', $iMpId);
        $oPrepare->set($oPrepare->getProductIdFieldName(), $sProductId);
        $oPrepare->set('preparetype', $sPrepareType);
        $oPrepare->set(self::INDEPENDENT_FIELD, $aMatching);
        $oPrepare->set('Verified', 'ERROR');
        MLHelper::gi('PreparedTimestamp')->applyTo($oPrepare);
        $oPrepare->save();
        return $oPrepare->get(self::INDEPENDENT_ID_FIELD);
    }

    /**
     * The stored independent matching of one product, read straight from the
     * DB (the model's load does not return it before a save) - no global fallback.
     *
     * @param int    $iMpId
     * @param string $sProductId
     * @return array
     */
    private function persistedIndependentMatching($iMpId, $sProductId) {
        $oDb = MLDatabase::getDbInstance();
        $aRow = $oDb->fetchRow('SELECT '.self::INDEPENDENT_ID_FIELD.' FROM '.$this->getPrepareTableName()
            ." WHERE mpID = '".$oDb->escape($iMpId)."' AND ".$this->getPrepareProductIdFieldName()." = '".$oDb->escape($sProductId)."'");
        if (empty($aRow[self::INDEPENDENT_ID_FIELD])) {
            return array();
        }
        $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
        $oLongText->set('TextId', $aRow[self::INDEPENDENT_ID_FIELD]);
        $oLongText->set('ReferenceFieldName', self::INDEPENDENT_REFERENCE);
        $mValue = $oLongText->exists() ? $oLongText->get('Value') : null;
        return is_array($mValue) ? $mValue : array();
    }

    /**
     * @param array $aSelected selection rows (pID)
     * @param int   $iMpId
     * @return array TextId => true of the selected rows before the save
     */
    private function independentTextIds(array $aSelected, $iMpId) {
        $oDb = MLDatabase::getDbInstance();
        $aIds = array();
        foreach ($aSelected as $aRow) {
            if (!empty($aRow['pID'])) {
                $aIds[] = $oDb->escape($aRow['pID']);
            }
        }
        if (!$aIds) {
            return array();
        }
        $aTextIds = array();
        $sQuery = 'SELECT DISTINCT '.self::INDEPENDENT_ID_FIELD.' FROM '.$this->getPrepareTableName()
            ." WHERE mpID = '".$oDb->escape($iMpId)."' AND ".$this->getPrepareProductIdFieldName()." IN ('".implode("', '", $aIds)."')"
            .' AND '.self::INDEPENDENT_ID_FIELD." IS NOT NULL AND ".self::INDEPENDENT_ID_FIELD." != ''";
        foreach ((array)$oDb->fetchArray($sQuery) as $aRow) {
            $aTextIds[$aRow[self::INDEPENDENT_ID_FIELD]] = true;
        }
        return $aTextIds;
    }

    /**
     * The other selected products get the first product's TextId.
     *
     * @param array  $aSelected
     * @param int    $iMpId
     * @param string $sTextId
     * @param string $sActionType
     * @param array  $aErrors
     * @return array productId => action
     */
    private function shareIndependentTextId(array $aSelected, $iMpId, $sTextId, $sActionType, array &$aErrors) {
        $oPrepare = MLDatabase::factory($this->getPrepareFactoryName());
        $sProductIdField = $oPrepare->getProductIdFieldName();
        $aRows = array();
        $aActions = array();
        foreach (array_slice($aSelected, 1) as $aSelection) {
            $aRows[] = array_merge(array(
                'mpID' => $iMpId,
                $sProductIdField => $aSelection['pID'],
                self::INDEPENDENT_ID_FIELD => $sTextId,
                self::INDEPENDENT_FIELD => null,
                'Verified' => 'ERROR',
                'PrepareType' => $this->getAttributeMatchingSavePrepareType(),
            ), MLHelper::gi('PreparedTimestamp')->getData());
            $aActions[$aSelection['pID']] = ($sActionType === 'delete') ? 'deleted' : 'updated';
        }
        if (!$aRows) {
            return $aActions;
        }
        try {
            MLDatabase::getDbInstance()->batchinsert(
                $this->getPrepareTableName(),
                $aRows,
                false,
                array_values(array_diff(array_keys($aRows[0]), array('mpID', $sProductIdField)))
            );
        } catch (Exception $oEx) {
            $aErrors[] = array('batch_update' => 'failed', 'error' => $oEx->getMessage());
        }
        return $aActions;
    }

    /**
     * Deletes the old TextIds no row uses any more.
     *
     * @param array $aOldTextIds TextId => true
     * @return void
     */
    private function cleanupIndependentTextIds(array $aOldTextIds) {
        if (!$aOldTextIds) {
            return;
        }
        $oDb = MLDatabase::getDbInstance();
        $aUsed = array();
        $sQuery = 'SELECT DISTINCT '.self::INDEPENDENT_ID_FIELD.' FROM '.$this->getPrepareTableName()
            .' WHERE '.self::INDEPENDENT_ID_FIELD." IN ('".implode("', '", array_map(array($oDb, 'escape'), array_keys($aOldTextIds)))."')";
        foreach ((array)$oDb->fetchArray($sQuery) as $aRow) {
            $aUsed[$aRow[self::INDEPENDENT_ID_FIELD]] = true;
        }
        foreach (array_keys($aOldTextIds) as $sTextId) {
            if (isset($aUsed[$sTextId])) {
                continue;
            }
            $oLongText = MLDatabase::factory($this->getPrepareLongTextFactoryName());
            $oLongText->set('TextId', $sTextId);
            $oLongText->set('ReferenceFieldName', self::INDEPENDENT_REFERENCE);
            if ($oLongText->exists()) {
                $oLongText->delete();
            }
        }
    }
}
