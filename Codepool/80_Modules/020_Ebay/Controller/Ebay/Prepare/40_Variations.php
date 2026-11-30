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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_VariationsAbstract');

class ML_Ebay_Controller_Ebay_Prepare_Variations extends ML_Form_Controller_Widget_Form_VariationsAbstract
{
    protected $numberOfMaxAdditionalAttributes = self::UNLIMITED_ADDITIONAL_ATTRIBUTES;

    public function __construct() {
        parent::__construct();

        // Load React bundle and styles for eBay variations
        MLSettingRegistry::gi()->addJs(array(
                'react/dist/magnalister-variations.umd.js',
                'magnalister.react.variations.host.js',
                'magnalister.react.prepareform.recursive.ajax.js')
        );
        MLSettingRegistry::gi()->addCss(array(
                'react/dist/style.css')
        );
    }

    public function getRequest($sName = null)
    {
        $mParent = parent::getRequest($sName);
        if (is_array($mParent) && $sName == $this->sFieldPrefix) {
            if (array_key_exists('variationgroups', $mParent)) {
                foreach ($mParent['variationgroups'] as &$aCategory) {
                    $aPackedAttributes = array();
                    foreach ($aCategory as $sAttributeKey => $aAttributeValue) {
                        // Legacy PHP forms send hex-encoded keys; React component sends plain text.
                        $sRawKey = (string)$sAttributeKey;
                        $bIsHex = ctype_xdigit($sRawKey) && (strlen($sRawKey) % 2 === 0);
                        $sDecodedKey = $bIsHex ? pack('H*', $sRawKey) : $sRawKey;
                        $aPackedAttributes[$sDecodedKey] = $aAttributeValue;
                    }
                    $aCategory = $aPackedAttributes;
                }
            }
        } elseif ($sName === null && array_key_exists($this->sFieldPrefix, $mParent)) {
            $mParent[$this->sFieldPrefix] = $this->getRequest($this->sFieldPrefix);
        }
        return $mParent;
    }

    public function callAjaxGetField() {
        try{
            $aOriginalAjaxData =  $this->getAjaxData();
            $aAjaxData = $aOriginalAjaxData;
            $unpackedKey = '';
            $packedKey = '';
            if(isset($aAjaxData['method'])) {
                if (strpos($aAjaxData['method'], 'variationgroups') !== false) {
                    $unpackedKey = explode('.', $aAjaxData['method']);
                    $unpackedKey = $unpackedKey[2];
                    $bIsHex = ctype_xdigit((string)$unpackedKey) && (strlen((string)$unpackedKey) % 2 === 0);
                    $packedKey = $bIsHex ? pack('H*', $unpackedKey) : $unpackedKey;
                    $packedKey = str_replace('.', '!dot!', $packedKey);

                    $aAjaxData['method'] = str_replace($unpackedKey, $packedKey, $aAjaxData['method']);
                    if (isset($aAjaxData['field'])) {
                        $aAjaxData['field']['name'] = str_replace($unpackedKey, $packedKey, $aAjaxData['field']['name']);
                        $aAjaxData['field']['id'] = str_replace($unpackedKey, $packedKey, $aAjaxData['field']['id']);
                    }
                }
            }

            if(isset($aAjaxData['method'])) {
                if(isset($aAjaxData['field'])) {
                    $aField=$aAjaxData['field'];
                    $sField=$this->getRequestField($aField['name']);
                } else {
                    $aField=array('name'=>$aAjaxData['method']);
                    $sField=null;
                }
                unset($aField['value']);// value will come from do-method (request-isset value)
                if (array_key_exists('subfields', $aField)) {
                    foreach ($aField['subfields'] as &$aSubField) {
                        unset($aSubField['value']);// value will come from do-method (request-isset value)
                    }
                }
                $aField=$this->getField($aField);
                MLMessage::gi()->addDebug('ajax-field: '.$aField['realname'], $aField);
                if (isset($aField['type'])) {
                    $domId = $aField['id'];
                    if (!empty($packedKey) && !empty($unpackedKey)) {
                        $sPackedKeyDot2Underscore = str_replace('.', '_', $packedKey);
                        $domId = str_replace(strtolower($sPackedKeyDot2Underscore), $unpackedKey, $domId);
                        $aField['doKeyPacking'] = true;
                    }
                    MLSetting::gi()->add('aAjaxPlugin', array('dom' => array( '#'.$domId.'_ajax'=> $this->includeTypeBuffered($aField))));
                    return parent::finalizeAjax();
                }
            }
        }catch(Exception $oEx){
            MLMessage::gi()->addError($oEx->getMessage());
        }
    }

    protected function variationGroupsField(&$aField)
    {
        $sMarketplaceName = MLModule::gi()->getMarketPlaceName();
        $aField['subfields']['variationgroups.value']['select2'] = true;
        $aField['subfields']['variationgroups.value']['values'] = array('' => '..') +
            ML::gi()->instance('controller_' . $sMarketplaceName . '_config_prepare')->getField('primarycategory', 'values');

        foreach ($aField['subfields'] as &$aSubField) {
            // adding current cat, if not in top cat
            if (isset($aSubField['value']) && !array_key_exists($aSubField['value'], $aSubField['values'])) {
                $oCat = MLDatabase::factory($sMarketplaceName . '_categories' . $aSubField['cattype']);
                $oCat->init(true)->set('categoryid', $aSubField['value'] ? $aSubField['value'] : 0);
                $sCat = '';
                foreach ($oCat->getCategoryPathArray() as $oParentCat) {
                    $sCat = $oParentCat->get('categoryname') . ' &gt; ' . $sCat;
                }

                $aSubField['values'][$aSubField['value']] = substr($sCat, 0, -6);
            }
        }
    }
    
    protected function getAttributesFromDB($sIdentifier, $sCustomIdentifier = '') {
        $aParent = parent::getAttributesFromDB($sIdentifier, $sCustomIdentifier = '');
        $aCategoryDetails = $this->callGetCategoryDetails($sIdentifier);
        if (isset($aCategoryDetails['DATA']) && isset($aCategoryDetails['DATA']['attributes'])) {
            $aProductListingDetailsFieldNames = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetConfigItemSpecProductListingDetailsFieldNames',
            ), 60 * 60 * 12);
            if (isset($aProductListingDetailsFieldNames['DATA'])) {
                foreach ($aCategoryDetails['DATA']['attributes'] as $aCategoryDetail) {
                    foreach ($aProductListingDetailsFieldNames['DATA'] as $sProductListingDetailsFieldName => $aProductListingDetailsFieldName) {
                        if (!isset($aParent[$aCategoryDetail['name']]) && in_array($aCategoryDetail['name'], $aProductListingDetailsFieldName)) {
                            $sConfigCode = null;
                            if ($sProductListingDetailsFieldName === 'Brand') {
                                $sConfigCode = 'productfield.brand';
                            } elseif ($sProductListingDetailsFieldName === 'MPN') {
                                $sConfigCode = 'general.manufacturerpartnumber';
                            } elseif ($sProductListingDetailsFieldName === 'EAN') {
                                $sConfigCode = 'general.ean';
                            }
                            if ($sConfigCode !== null) {
                                $aValues = array();
                                foreach ($this->getShopAttributeValues(MLModule::gi()->getConfig($sConfigCode)) as $sId => $sName) {
                                    $aValues[] = array(
                                        'Shop' => array('Key' => $sId, 'Value' => $sName), 
                                        'Marketplace' => array('Key' => 'manual', 'Value' => $sName, 'Info' => $sName.self::getMessage('_prepare_variations_free_text_add'))
                                    );
                                }
                                $aParent[$aCategoryDetail['name']] = array(
                                    'Code' => MLModule::gi()->getConfig($sConfigCode),
                                    'Kind' => 'Matching',
                                    'Required' => true,
                                    'DataType' => 'selectAndText',
                                    'AttributeName' => $aCategoryDetail['name'],
                                    'CategoryId' => $sIdentifier,
                                    'Error' => false,
                                    'Values' => $aValues,
                                );
                            }
                        }
                    }
                }
            }
        }
        return $aParent;
    }
    
    protected function prepareFieldByFormHelper(&$aField) {
        if (isset($aField['realname'])) {
            $sMethod = str_replace('.', '_', $aField['realname'] . 'field');

            #echo print_m($sMethod, __FUNCTION__.__LINE__)."\n";

            $sMethod = str_replace('!dot!', '.', $sMethod);
            #echo print_m($sMethod, __FUNCTION__.__LINE__)."\n";

            if (method_exists($this->oConfigHelper, $sMethod)) {
                $this->oConfigHelper->{$sMethod}($aField);
            }
        }
    }

    public function getRequestValue(&$aField) {
        try {
            if (MLRequest::gi()->data('resetForm')) {
                unset($aField['value']);
                return;
            }
        } catch (MagnaException $ex) {
        }

        parent::getRequestValue($aField);
        $sName = $aField['realname'];
        if ($sName === 'variationgroups.value') {
            return;
        }

        if (MLHttp::gi()->isAjax()) {
            $aRequestTriggerField = MLRequest::gi()->get('ajaxData');
            if ($aRequestTriggerField['method'] === 'variationmatching') {
                unset($aField['value']);
                return;
            }
        }

        if (!isset($aField['value'])) {
            $mValue = null;
            $aRequestFields = $this->getRequestField();
            $aNames = explode('.', $aField['realname']);
            foreach ($aNames as &$aName) {
                $aName = str_replace('!dot!', '.', $aName);
            }
            $value = null;
            if (count($aNames) > 1 && isset($aRequestFields[$aNames[0]])) {
                // parent real name is in format "variationgroups.qnvjagzvcm1hda____.rm9ybwf0.code"
                // and name in request is "[variationgroups][Buchformat][Format][Code]"
                $sName = $sKey = $aNames[0];
                $aTmp = $aRequestFields[$aNames[0]];
                $value = null;
                for ($i = 1; $i < count($aNames); $i++) {
                    if (is_array($aTmp)) {
                        foreach ($aTmp as $key => $value) {
                            if (strtolower($key) === 'code') {
                                break;
                            } elseif (strtolower($key) == $aNames[$i]) {
                                $sName .= '.'.str_replace('.', '!dot!', $key);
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

    public function getValue(&$aField) {
        $sName = $aField['realname'];

        // when top variation groups drop down is changed, its value is updated in getRequestValue
        // otherwise, it should remain empty.
        // without second condition this function will be executed recursively because of the second line below.
        if (!isset($aField['value']) && $sName !== 'variationgroups.value') {
            // check whether we're getting value for standard group or for custom variation matching group
            $sCustomGroupName = $this->getField('variationgroups.value', 'value');
            $aCustomIdentifier = array();
            if (isset($sCustomGroupName)) {
                $aCustomIdentifier = explode(':', $sCustomGroupName);
            }

            if (count($aCustomIdentifier) == 2 && ($sName === 'attributename' || $sName === 'customidentifier')) {
                $aField['value'] = $aCustomIdentifier[$sName === 'attributename' ? 0 : 1];
                return;
            }

            $aNames = explode('.', $sName);
            if (count($aNames) == 4 && strtolower($aNames[3]) === 'code') {
                // real name is in format "variationgroups.qnvjagzvcm1hda____.rm9ybwf0.code"
                $sCustomIdentifier = count($aCustomIdentifier) == 2 ? $aCustomIdentifier[1] : '';
                $aValue = $this->getAttributesFromDB($aNames[1], $sCustomIdentifier);
                if ($aValue) {
                    $sRawKey = (string)$aNames[2];
                    $bIsHex = ctype_xdigit($sRawKey) && (strlen($sRawKey) % 2 === 0);
                    $aFieldName = strtolower($bIsHex ? pack('H*', $sRawKey) : $sRawKey);

                    foreach ($aValue as $sKey => $aMatch) {
                        $sKeyReplacedDot = str_replace('.', '!dot!', $sKey);
                        if (strtolower($sKey) === $aFieldName || strtolower($sKeyReplacedDot) === $aFieldName) {
                            if (!isset($aMatch['Code'])) {
                                // this will happen only if attribute was matched and then it was deleted from the shop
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

    /**
     * Adds a notice when a product of this category is prepared with another matching than the
     * one in the Attributes Matching tab.
     *
     * @param $sIdentifier
     * @param $sIdentifierName
     */
    protected function checkAttributesFromDB($sIdentifier, $sIdentifierName)
    {
        $aValue = MLDatabase::getVariantMatchingTableInstance()->getMatchedVariations($sIdentifier);
        foreach ($this->getPreparedVariations($sIdentifier) as $prepareValue) {
            // comparing arrays! do not use '!=='
            if ($prepareValue != $aValue) {
                MLMessage::gi()->addNotice(self::getMessage('_prepare_variations_notice', array('category_name' => $sIdentifierName)));
                return;
            }
        }
    }

    /**
     * Up to two distinct matchings of the products prepared in this category, as primary or as
     * secondary category. A matching saved since the longtext table is referenced by ShopVariationId
     * and its ShopVariation column is empty; older rows still carry the JSON in ShopVariation.
     *
     * @param string $sIdentifier eBay category id
     * @return array decoded matchings
     */
    protected function getPreparedVariations($sIdentifier)
    {
        $oDb = MLDatabase::getDbInstance();
        $aJson = array();
        foreach (array('PrimaryCategory', 'SecondaryCategory') as $sCategoryField) {
            // covered by the IDX_mpid_*category keys of the prepare table
            $sWhere = "mpID = ".(int)MLModule::gi()->getMarketPlaceId()."
                AND ".$sCategoryField." = '".$oDb->escape($sIdentifier)."'";

            // 2 are enough to find out whether prepared data differ from the default data
            $aTextIds = $oDb->fetchArray("SELECT DISTINCT ShopVariationId FROM magnalister_ebay_prepare
                WHERE ".$sWhere." AND ShopVariationId IS NOT NULL AND ShopVariationId <> ''
                LIMIT 2", true);
            if (is_array($aTextIds) && !empty($aTextIds)) {
                $aValues = $oDb->fetchArray("SELECT Value FROM magnalister_ebay_prepare_longtext
                    WHERE ReferenceFieldName = 'shopvariation'
                    AND TextId IN ('".implode("', '", array_map(array($oDb, 'escape'), $aTextIds))."')", true);
                $aJson = array_merge($aJson, is_array($aValues) ? $aValues : array());
            }

            $aLegacy = $oDb->fetchArray("SELECT DISTINCT ShopVariation FROM magnalister_ebay_prepare
                WHERE ".$sWhere." AND (ShopVariationId IS NULL OR ShopVariationId = '') AND ShopVariation IS NOT NULL
                LIMIT 2", true);
            $aJson = array_merge($aJson, is_array($aLegacy) ? $aLegacy : array());
        }

        $aMatchings = array();
        foreach ($aJson as $sJson) {
            $aMatchings[] = json_decode((string)$sJson, true);
        }
        return $aMatchings;
    }

    /**
     * Override saveAction to handle React-based variation matching
     *
     * The React component saves via AJAX endpoints (reactActionSaveAttributeMatching),
     * not through the legacy form submission. This override prevents the parent's
     * saveAction from showing "please select a category" error when the form is
     * submitted without the legacy variationgroups data structure.
     *
     * @param bool $blExecute Whether to execute the action
     * @return void
     */
    public function saveAction($blExecute = true) {
        if ($blExecute) {
            $aActions = $this->getRequest($this->sActionPrefix);
            $savePrepare = isset($aActions['saveaction']) && $aActions['saveaction'] === '1';
            $aMatching = $this->getRequestField();
            $sIdentifier = isset($aMatching['variationgroups.value']) ? $aMatching['variationgroups.value'] : null;

            // Only show error if explicitly selected 'none' or empty string
            // For React-based saves, variationgroups might not be in the request at all
            if ($sIdentifier === 'none' || $sIdentifier === '') {
                MLMessage::gi()->addError(self::getMessage('_prepare_match_variations_no_selection'));
            } elseif ($savePrepare && $sIdentifier !== null) {
                // Only show success if this is a legacy form save with valid identifier
                MLRequest::gi()->set('resetForm', true);
                MLMessage::gi()->addSuccess(self::getMessage('_prepare_variations_saved'));
            }
            // If sIdentifier is null (React-based save), do nothing - React handles its own messages
        }
    }

}
