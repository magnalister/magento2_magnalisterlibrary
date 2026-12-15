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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_Abstract');
abstract class ML_Form_Controller_Widget_Form_PrepareAbstract extends ML_Form_Controller_Widget_Form_Abstract {

    protected static $valueIsSaved = null;
    /**
     * @var ML_Form_Helper_Model_Table_PrepareData_Abstract $oPrepareHelper
     */
    protected $oPrepareHelper=null;
    
    /**
     * @var ML_Shop_Model_Product_Abstract $oProduct 
     */
    protected $oProduct = null;
    
    /** 
     * @var ML_Database_Model_List $oSelectList 
     */
    protected $oSelectList = null;
    
    /** 
     * @var ML_Database_Model_list $oPrepareList 
     */
    protected $oPrepareList = null;

    // limit must be bigger than 1 there can be an issue with pagination when is set to 1
    protected $iPrepareProductsLimit = 5;
    protected $iPrepareProductsTotalCount = 0;

    /**
     * Whether this prepare action failed, for the 'error' flag of the ajax reply.
     *
     * Deliberately an own flag and not MLMessage: unrendered messages are kept in the
     * session across requests, so asking MLMessage would let an older, never displayed
     * error report the next, clean preparation as failed. And the other way round, the
     * marketplace services register part of their errors as a warning or only in their
     * own list, so a message is not there for every failure either.
     * @var bool
     */
    protected $blPrepareError = false;

    /**
     * Marks this prepare action as failed. Call it wherever an error is registered that
     * the merchant has to react to, together with the message that says what to correct.
     * @return self
     */
    protected function setPrepareError() {
        $this->blPrepareError = true;
        return $this;
    }

    /**
     * value of magnalister_selection.selectionname for create list-object
     * @return string
     */
    abstract protected function getSelectionNameValue();
    
    /**
     * here can be set some specific values for preparelist or other stuff
     * @return bool (true=redirect to parent controller, false=re-edit form)
     */
    abstract protected function triggerBeforeFinalizePrepareAction();
    
    protected function construct() {
        $this->oPrepareHelper = MLHelper::gi('Model_Table_' . MLModule::gi()->getMarketPlaceName() . '_PrepareData');

        $this->setProductTotalContAndSelectList();
        if ($this->oSelectList->getCountTotal() == 0) {
            MLMessage::gi()->addDebug('no product is selected');
            MLHttp::gi()->redirect($this->getParentUrl());
        }
        $this->oPrepareList = $this->getPrepareListOfProducts($this->oSelectList->get('pid'));
        $this->oProduct = $this->resolveProductFromSelection();
        $this->oPrepareHelper
            ->setRequestFields($this->aRequestFields)
            ->setRequestOptional($this->aRequestOptional)
            ->setPrepareList($this->oPrepareList)
            ->setProduct($this->oProduct)
        ;
    }

    /**
     * @param array $aProductIds magnalister_products.id
     * @return ML_Database_Model_List prepare rows of these products in the current marketplace
     */
    protected function getPrepareListOfProducts($aProductIds) {
        $oPrepareList = MLDatabase::factory(MLModule::gi()->getMarketPlaceName() . '_prepare')->getList();
        $oPrepareList->getQueryObject()->where($this->oPrepareHelper->getPrepareTableProductsIdField()." in ('" . implode("', '", $aProductIds) . "')");
        return $oPrepareList;
    }

    /**
     * Resolves the single product the prepare form operates on.
     *
     * Returns the product when the current selection is exactly one product, or when all
     * selected products share a single parent. Returns null when the selection spans more
     * than one parent (a genuine multi-product prepare) or none can be resolved; in that
     * case the single-product-only fields are not shown.
     *
     * @return ML_Shop_Model_Product_Abstract|null
     */
    protected function resolveProductFromSelection() {
        if ($this->oSelectList->getCountTotal() === 1) {
            $aList = $this->oSelectList->getList();
            return MLProduct::factory()->set('id', current($aList)->get('pid'));
        }
        $aParentIds = $this->getSelectionDistinctParentIds();
        if (count($aParentIds) === 1) {
            return MLProduct::factory()->set('id', reset($aParentIds));
        }
        return null;
    }

    /**
     * SKUs whose title and description overrides of the API the prepare form shows: those the product
     * prepared alone is sent with, i.e. its selected variants, or itself when it has none. None when
     * several products are prepared together; title and description are single-product fields then.
     *
     * @return string[]
     */
    public function getProductOverrideSkus() {
        $oProduct = $this->resolveProductFromSelection();
        if ($oProduct === null || !$oProduct->exists()) {
            return array();
        }
        // a product that is not selected is not prepared here, so its overrides are not this form's to remove
        $aSelected = array_map('strval', (array)$this->oSelectList->get('pid'));
        $blProductSelected = in_array((string)$oProduct->get('id'), $aSelected, true);
        $aSkus = array();
        if ((int)$oProduct->get('parentid') === 0) {
            foreach ($oProduct->getVariants() as $oVariant) {
                if ($blProductSelected || in_array((string)$oVariant->get('id'), $aSelected, true)) {
                    $aSkus[] = (string)$oVariant->getMarketPlaceSku();
                }
            }
        }
        $aSkus = array_values(array_unique(array_filter($aSkus, 'strlen')));
        if (empty($aSkus) && $blProductSelected) {
            // no variants: the product is sent itself. Selected variants that are gone from the shop
            // must not end here, the parent's overrides would be removed instead of theirs
            $aSkus = array_values(array_filter(array((string)$oProduct->getMarketPlaceSku()), 'strlen'));
        }
        return $aSkus;
    }

    /**
     * Distinct ParentId values of the products in the CURRENT selection only.
     *
     * The query is scoped to this form's own selection name (e.g. 'apply') so that rows
     * from other selections in the same session (notably 'checkin'/Upload Items) are not
     * counted; otherwise an unrelated, different-parent product left selected elsewhere
     * would push the count above 1 and hide all single-product fields. OTRS #611625
     *
     * @return array list of ParentId values
     */
    protected function getSelectionDistinctParentIds() {
        $oProductTable = MLDatabase::factory('product', ML_Shop_Model_Product_Abstract::class);
        $oTable = MLDatabase::factory('selection', ML_Database_Model_Table_Selection::class)
            ->set('selectionname', $this->getSelectionNameValue());

        $oProductSelect = $oTable->getList()->getQueryObject()
            ->select('DISTINCT `ParentId`', true)
            ->join(array($oProductTable->getTableName(), 'p', $oTable->getTableName().'.pid=p.ID'), ML_Database_Model_Query_Select::JOIN_TYPE_INNER);

        $aParentIds = array();
        foreach ($oProductSelect->getResult() as $aRow) {
            $aParentIds[] = $aRow['ParentId'];
        }
        return $aParentIds;
    }

    protected function getFieldMethods($aField) {
        //var_dump(get_class($this->oProduct));
        if (
            !isset($aField['singleproduct']) 
            || $aField['singleproduct'] == false
            || $this->oProduct instanceof ML_Shop_Model_Product_Abstract // only single products
        ) {
            $aMethods = array('triggerBeforeField', $aField['name'].'Field', 'triggerAfterField');
        }else{
            $aMethods = array('triggerAfterField');
        }
        return $aMethods;
    }

    protected function triggerBeforeField(&$aField) {
        $aResultHelper = $this->oPrepareHelper->getField($aField['name']);
        $aResultHelper = array_change_key_case($aResultHelper, CASE_LOWER);
        $aField = array_merge($aField, $aResultHelper);
    }
    
    protected function triggerAfterField(&$aField) {
        // with this code all db-fields which are null are optional
        if (
                isset($aField['type']) && $aField['type'] != 'optional'
                &&
                (!isset($aField['autooptional'])||$aField['autooptional']==true)
        ) {
            $aInfo = $this->oPrepareList->getModel()->getTableInfo($aField['realname']);
            if (isset($aInfo['Null']) && $aInfo['Null'] == 'YES') {
                $aField['optional']['field']['type'] = $aField['type'];
                if(!isset($aField['optional']['defaultvalue'])) {
                    $aField['optional']['defaultvalue'] = true;//autogenerated optional is default=true
                }
                $aField['type'] = 'optional';
            }
        }
    }
    
    public function prepareAction($blExecute = true) {
        if ($blExecute) {
            $aSelectionToDelete =  array();
            // assigned inside the try, but read in the ajax block below, which runs after
            // an exception as well: staying on the form is the right answer then.
            $blRedirect = false;
            try {
                $oProductBackup = $this->oProduct;
                $aCols = array_keys($this->oPrepareList->getModel()->getTableInfo());
                $blError = false;
                $data = $this->oSelectList->get('pid');
                foreach ($data as $sProductsId) {
                    try {
                        $this->oProduct = MLProduct::factory()->set('id', $sProductsId);
                        $aSelectionToDelete[] = $sProductsId;
                        if ($this->oProduct->exists()) {
                            $aRow = $this->oPrepareHelper
                                    ->setProduct($this->oProduct)
                                    ->setPrepareList(null)//only values from request, and single entree from db
                                    ->getPrepareData($aCols, 'value')
                            ;
                            try {
                                $oCurrentPrepared = $this->oPrepareList->getByKey('[' . $sProductsId . ']');
                                foreach ($aRow as $sField => $aCollumn) {
                                    $oCurrentPrepared->set($sField, $aCollumn);
                                }
                            } catch (Exception $oEx) {
                                $aData = array();
                                foreach ($aRow as $sField => $aCollumn) {
                                    $aData[$sField] = $aCollumn;
                                }
                                $this->oPrepareList->add($aData);
                            }
                        } else {//shop-product dont exists                        
                            try {
                                $this->oPrepareList->getByKey('[' . $sProductsId . ']')->delete();
                            } catch(Exception $oEx) {//already deleted?
                            }
                            try {
                                $this->oSelectList->getByKey('[' . $sProductsId . ']')->delete();
                            } catch(Exception $oEx) {//already deleted?
                            }
                            $blError = true;
                        }
                    } catch(Exception $oEx) {
                        MLMessage::gi()->addDebug($oEx);
                        // also as an error, not debug only: this aborts the product and
                        // the reply below reports the run as failed, so the merchant has
                        // to be told why instead of facing a form that just stays put.
                        MLMessage::gi()->addError($oEx, '', false);
                        $this->setPrepareError();
                        $blError = true;
                    }
                }
                if ($blError) {
                    $this->oPrepareList->reset();
                    $this->oSelectList->reset();
                }
                $blRedirect = $this->triggerBeforeFinalizePrepareAction();
                if ($this->getRequest('saveToConfig') == 'true' && $blRedirect) {
                    $this->oPrepareHelper->saveToConfig();
                }
                if (method_exists($this->oPrepareList->getModel(), 'getPreparedTimestampFieldName')) {
                    MLHelper::gi('PreparedTimestamp')->applyTo($this->oPrepareList);
                }
                $this->oPrepareList->save();
                $this->aRequestFields = array();
                $this->aRequestOptional = array();
                $this->oProduct = $oProductBackup;
                $this->oPrepareHelper
                    ->setRequestFields($this->aRequestFields)
                    ->setRequestOptional($this->aRequestOptional)
                    ->setPrepareList($this->oPrepareList)
                    ->setProduct($this->oProduct)
                ;
                if ($blRedirect && !(MLSetting::gi()->blPreventRedirect)) {
                    if (!MLHttp::gi()->isAjax()) {
                        MLHttp::gi()->redirect($this->getParentUrl());
                    }
                }
            } catch(Exception $oEx) {
                // Recursive preparation reloads the form; keep the error for that page.
                MLMessage::gi()->addError($oEx, '', false);
                // the reply below reports the run as failed from this flag alone, so an
                // exception that aborts the whole action has to set it too - without it
                // the last page still answered success and the merchant got the green
                // box for a run that saved nothing.
                $this->setPrepareError();
            }
            if (MLHttp::gi()->isAjax()) {
                $redirect = false;
                if ($blRedirect && !(MLSetting::gi()->blPreventRedirect)) {
                    $redirect = true;
                }
                if ((int)MLRequest::gi()->data('offset') === 0) {
                    $currentOffset = $this->iPrepareProductsLimit;
                } else {
                    $requestOffset = (ctype_digit(MLRequest::gi()->data('offset'))) ? (int)MLRequest::gi()->data('offset') : 0;
                    $currentOffset = $requestOffset + $this->iPrepareProductsLimit;
                }

                if ($currentOffset >= $this->iPrepareProductsTotalCount) {
                    $success = true;
                    if($blRedirect) {
                        MLDatabase::factory('selection', ML_Database_Model_Table_Selection::class)->getList()->getQueryObject()->doDelete();
                    }
                } else {
                    $success = false;
                }
                // The recursive-ajax dialog compares against true (=== true) and shows
                // the green success box for everything else, so a hard-coded '' meant the
                // merchant was told "saved" even when the preparation failed - a failed
                // marketplace verification (missing mandatory data) being the case that
                // brought this up.
                MLSetting::gi()->add(
                    'aAjax',
                    array(
                        'success' => $success,
                        'error' => $this->blPrepareError,
                        'offset' => $currentOffset,
                        'info' => array(
                            'total' => $this->iPrepareProductsTotalCount,
                            'current' => $currentOffset,
                            'purge' => false,
                            'redirect' => $redirect
                        ),
                    )
                );
                $this->finalizeAjax();
            } else {
                return $this;
            }
        } else {
            return array(
                'aI18n' => array('label' => MLI18n::gi()->get('form_action_prepare')),
                'aForm' => array(
                    'type' => 'submit', 
                    'position' => 'right',
                )
            );
        }
    }
    
    public function unprepareAction($blExecute = true) {
        if ($blExecute) {
            $this->oPrepareList->delete();
            $this->aRequestFields=array();
            $this->aRequestOptional=array();
            $this->oPrepareHelper
                ->setRequestFields($this->aRequestFields)
                ->setRequestOptional($this->aRequestOptional)
                ->setPrepareList($this->oPrepareList)
            ;
            return $this;
        } else {
            return array(
                'aI18n' => array('buttontext' => MLI18n::gi()->get('form_action_unprepare')),
                'aForm' => array(
                    'type' => 'postbutton',
                    'position' => 'left',
                    'action' => $this->getCurrentUrl(array()),  // Base URL without parameters
                    'params' => array(
                        MLHttp::gi()->parseFormFieldName('method')=>'unprepare'
                    )  // POST parameters
                )
            );
        }
    }

    public function callAjaxUnprepare() {
            // In ajax requests oSelectList and oPrepareList only hold the first iPrepareProductsLimit selected
            // products (see setProductTotalContAndSelectList()). Unprepare has to cover the whole selection:
            // otherwise a product with more than 5 variants kept the other variants prepared, the form showed
            // their category again after the reload and the attribute matching saved the removed variants back.
            $aProductIds = array();
            foreach ($this->oSelectList->getQueryObject()->getAll() as $aSelected) {
                $aProductIds[] = $aSelected['pID'];
            }
            $this->oPrepareList = $this->getPrepareListOfProducts($aProductIds);
            $this->oPrepareList->delete();
            $this->aRequestFields=array();
            $this->aRequestOptional=array();
            $this->oPrepareHelper
                ->setRequestFields($this->aRequestFields)
                ->setRequestOptional($this->aRequestOptional)
                ->setPrepareList($this->oPrepareList)
            ;
            return $this;
    }

    /**
     * checks if a field is active, or not
     *
     * @param string|array $aField
     *
     * @return bool
     */
    protected function optionalIsActive($aField) {
        return $this->oPrepareHelper->optionalIsActive($aField);
    }

    protected function includeType($aField, $aVars = array(), $blAddFileErrorToMessage = true, $sAltType = null) {
//        new dBug($aField);
        if (isset($aField['type']) && (isset($this->oProduct) || !isset($aField['singleproduct']) || !$aField['singleproduct'] || (isset($aField['multiprepareonlyswitch']) && $aField['multiprepareonlyswitch']))) {
            return parent::includeType($aField, $aVars, $blAddFileErrorToMessage, $sAltType);
        }
        return $this;
    }

    public function valueIsSaved() {
        if (self::$valueIsSaved === null) {
            self::$valueIsSaved = $this->oPrepareList->getCountTotal() > 0;
        }
        return self::$valueIsSaved;
    }

    public function getSavedValue($aField) {
        $sField = $aField['realname'];
        $aData = $this->oPrepareList->get(str_replace('.', '_', $sField), true);

        return is_array($aData) ? current($aData) : $aData;
    }

    /**
     * Set the iPrepareProductsTotalCount and oSelectList for recursive ajax we use in progress bar functionality
     *
     * @return void
     */
    private function setProductTotalContAndSelectList() {
        $oTableCurrentPage = MLDatabase::factory('selection',ML_Database_Model_Table_Selection::class)->set('selectionname', $this->getSelectionNameValue());
        if (MLHttp::gi()->isAjax()){
            if (MLRequest::gi()->data('total') === null) {
                $oTableCurrentPage->setLimit(0, $this->iPrepareProductsLimit);
                $this->iPrepareProductsTotalCount = $oTableCurrentPage->getList()->getCountTotal();
                //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($this->iPrepareProductsTotalCount));
            } else {
                $this->iPrepareProductsTotalCount = (int)MLRequest::gi()->data('total') ;
                $requestOffset = (int)MLRequest::gi()->data('offset');
                //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($requestOffset,$this->iPrepareProductsTotalCount));
                $oTableCurrentPage->setLimit($requestOffset, $this->iPrepareProductsLimit);
            }
        }
        $this->oSelectList = $oTableCurrentPage->getList();
    }
}
