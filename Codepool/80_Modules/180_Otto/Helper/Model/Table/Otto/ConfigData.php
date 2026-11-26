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

MLFilesystem::gi()->loadClass('Form_Helper_Model_Table_ConfigData_Abstract');

class ML_Otto_Helper_Model_Table_Otto_ConfigData extends ML_Form_Helper_Model_Table_ConfigData_Abstract {

    public function shippingprofileField(&$aField) {
        $aField['values'] = MLModule::gi()->getShippingProfiles();
    }

    /**
     * OTTO return warehouse sent on ship-confirm (value = returnAddressCarrierId). Deliberately not a
     * required config key: that would make isConfigured() false and stop the order import. OTTO needs the
     * id once the seller has more than one return warehouse or carrier, so that case only warns here.
     * Rows of orderstatus.shippedaddress can override it per ship-from location.
     *
     * @param array $aField
     */
    public function orderstatus_returnwarehouseField(&$aField) {
        $sI18nPrefix = 'formfields_otto__orderstatus.returnwarehouse__';
        $sValue = (isset($aField['value']) && is_string($aField['value'])) ? $aField['value'] : '';
        $aOptions = $this->getReturnWarehouseOptions();

        if (empty($aOptions)) {
            // list could not be loaded (OTTO unreachable or scope missing): claim nothing and keep a stored value
            $aField['values'] = array('' => MLI18n::gi()->get($sI18nPrefix.'notloaded'));
            if ($sValue !== '') {
                $aField['values'][$sValue] = MLI18n::gi()->get($sI18nPrefix.'savedvalue');
            }
            return;
        }

        $sFirstOption = count($aOptions) > 1 ? 'pleaseselect' : 'firstoption';
        $aField['values'] = array('' => MLI18n::gi()->get($sI18nPrefix.$sFirstOption)) + $aOptions;

        $sWarning = null;
        if ($sValue !== '' && !isset($aOptions[$sValue])) {
            // stored warehouse was deleted in the OTTO partner portal
            $aField['values'][$sValue] = MLI18n::gi()->get($sI18nPrefix.'unknown');
            $aField['disableditems'] = array($sValue);
            $sWarning = 'unknownwarning';
        } elseif ($sValue === '' && count($aOptions) > 1 && !$this->allShippedAddressesHaveReturnWarehouse()) {
            $sWarning = 'multiplewarning';
        }
        if ($sWarning !== null) {
            $aField['cssclasses'][] = 'ml-error';
            MLMessage::gi()->addWarn(MLI18n::gi()->get($sI18nPrefix.$sWarning));
        }
    }

    /**
     * Return warehouse per ship-from row of orderstatus.shippedaddress; empty = the global orderstatus.returnwarehouse.
     *
     * @param array $aField
     */
    public function orderstatus_shippedaddress_returnwarehouseField(&$aField) {
        $sI18nPrefix = 'formfields_otto__orderstatus.returnwarehouse__';
        $aOptions = $this->getReturnWarehouseOptions();
        $aField['values'] = array('' => MLI18n::gi()->get('formfields_otto__orderstatus.shippedaddress.returnwarehouse__firstoption')) + $aOptions;

        // one stored value per row
        foreach ((isset($aField['value']) && is_array($aField['value'])) ? $aField['value'] : array() as $sValue) {
            if (!is_string($sValue) || $sValue === '' || isset($aField['values'][$sValue])) {
                continue;
            }
            if (empty($aOptions)) {
                // list could not be loaded: keep the stored value
                $aField['values'][$sValue] = MLI18n::gi()->get($sI18nPrefix.'savedvalue');
            } else {
                // stored warehouse was deleted in the OTTO partner portal
                $aField['values'][$sValue] = MLI18n::gi()->get($sI18nPrefix.'unknown');
                $aField['disableditems'][] = $sValue;
                MLMessage::gi()->addWarn(MLI18n::gi()->get($sI18nPrefix.'unknownwarning'));
            }
        }
    }

    /**
     * Whether every ship-from row with an order status has its own return warehouse, so the global one is never used.
     *
     * @return bool
     */
    protected function allShippedAddressesHaveReturnWarehouse() {
        $aStatuses = MLModule::gi()->getConfig('orderstatus.shippedaddress');
        $aWarehouses = MLModule::gi()->getConfig('orderstatus.shippedaddress.returnwarehouse');
        $blRowFound = false;
        foreach (is_array($aStatuses) ? $aStatuses : array() as $mKey => $sStatus) {
            if ($sStatus === '' || $sStatus === null) {
                continue;
            }
            if (!is_array($aWarehouses) || empty($aWarehouses[$mKey])) {
                return false;
            }
            $blRowFound = true;
        }

        return $blRowFound;
    }

    /**
     * Selectable return warehouses as returnAddressCarrierId => label, one per warehouse+carrier combination.
     *
     * @return array
     */
    protected function getReturnWarehouseOptions() {
        $aOptions = array();
        foreach (MLModule::gi()->getReturnWarehouses() as $aWarehouse) {
            $sRecipient = isset($aWarehouse['returnRecipient']) ? $aWarehouse['returnRecipient'] : '';
            $aAddress = array_filter(array(
                trim((isset($aWarehouse['returnZipCode']) ? $aWarehouse['returnZipCode'] : '').' '.(isset($aWarehouse['returnCity']) ? $aWarehouse['returnCity'] : '')),
                isset($aWarehouse['returnCountry']) ? $aWarehouse['returnCountry'] : '',
            ), 'strlen');
            $aCarriers = (isset($aWarehouse['carriers']) && is_array($aWarehouse['carriers'])) ? $aWarehouse['carriers'] : array();
            foreach ($aCarriers as $aCarrier) {
                if (empty($aCarrier['returnAddressCarrierId'])) {
                    continue;
                }
                $sCarrier = isset($aCarrier['returnCarrier']) ? $aCarrier['returnCarrier'] : '';
                $sLabel = trim($sRecipient.' – '.$sCarrier).(empty($aAddress) ? '' : ' ('.implode(', ', $aAddress).')');
                // the recipient is free text from the OTTO portal and the option template prints labels unescaped
                $aOptions[$aCarrier['returnAddressCarrierId']] = fixHTMLUTF8Entities($sLabel);
            }
        }

        return $aOptions;
    }

    public function processingTimeField(&$aField) {
        $aField['values']['DEFAULT'] = MLI18n::gi()->get('ML_OTTO_PROCESSING_TIME_DEFAULT_VALUE');
        for ($i = 1; $i < 100; $i++) {
            $aField['values'][$i] = $i;
        }
    }

    /**
     * Offer Select and FreeText option in shop order details of shop
     *
     * @param $aField
     * @throws MLAbstract_Exception
     */
    public function orderstatus_returncarrier_selectField(&$aField) {
        if (isset($aField['matching'])) {
            $aField = $this->carrierWithFreeText($aField['matching'], $aField, 'return');
        }
    }

    public function orderstatus_returncarrier_matchingField(&$aField) {
        $aField = $this->carrierMatching($aField, 'return');
//        $this->duplicateValidation($aField, 'return.carrier');
    }

    /**
     * Commom Option to enter return tracking information on Order Details pages of shop
     *
     * @param $aField
     * @throws MLAbstract_Exception
     */
    public function orderstatus_returntrackingkeyField(&$aField) {
        $aField['values'] = array(
            'orderFreeTextField' => MLI18n::gi()->get('otto_config_free_text_attributes_opt_group_value'),
        );
    }

    public function orderstatus_sendcarrier_selectField (&$aField) {
        if (isset($aField['matching'])) {
            $aField = $this->carrierSelect($aField['matching'], $aField);
        }
    }

    public function orderstatus_sendcarrier_matchingField(&$aField) {
        $aField = $this->carrierMatching($aField);
//        $this->duplicateValidation($aField, 'orderstatus.standardshipping');
    }

    public function orderstatus_forwardercarrier_selectField (&$aField) {
        if (isset($aField['matching'])) {
            $aField = $this->carrierSelect($aField['matching'], $aField, 'forwarding');
        }
    }

    public function orderstatus_forwardercarrier_matchingField(&$aField) {
        $aField = $this->carrierMatching($aField, 'forwarding');
    }

    /**
     * Count duplicate rows from the prepared subfields, never from the legacy VAT map.
     */
    public function vatField(&$aField) {
        $aField['value'] = isset($aField['subfields']['taxclass']['value'])
            ? $aField['subfields']['taxclass']['value'] : array();
    }

    /**
     * Normalize saved VAT pairs before each subfield enters the form's field cache.
     * Request values retain their indices and empty rows for duplicate add/remove actions.
     * An explicitly empty modern mapping must not fall back to the legacy configuration.
     *
     * @param array|null $aValidTaxClasses Available shop tax classes (Shopify collections).
     * @return array
     */
    private function getVatMatchingValues($aValidTaxClasses = null) {
        $aTaxClasses = $this->getRequestField('vat.taxclass');
        $aOttoCodes = $this->getRequestField('vat.ottocode');
        if ($aTaxClasses !== null || $aOttoCodes !== null) {
            return array(
                'taxclass' => is_array($aTaxClasses) ? $aTaxClasses : array(),
                'ottocode' => is_array($aOttoCodes) ? $aOttoCodes : array(),
            );
        }

        $aTaxClasses = MLModule::gi()->getConfig('vat.taxclass');
        $aOttoCodes = MLModule::gi()->getConfig('vat.ottocode');
        if (!is_array($aTaxClasses) && !is_array($aOttoCodes)) {
            $aLegacyMatching = MLModule::gi()->getConfig('vat');
            $aTaxClasses = $aOttoCodes = array();
            foreach (is_array($aLegacyMatching) ? $aLegacyMatching : array() as $sTaxClass => $sCode) {
                $aTaxClasses[] = (string)$sTaxClass;
                $aOttoCodes[] = (string)$sCode;
            }
        }
        $aTaxClasses = is_array($aTaxClasses) ? $aTaxClasses : array();
        $aOttoCodes = is_array($aOttoCodes) ? $aOttoCodes : array();
        if ($aValidTaxClasses === null) {
            $aValidTaxClasses = array();
            foreach (MLFormHelper::getShopInstance()->getTaxClasses() as $aTaxClass) {
                $aValidTaxClasses[$aTaxClass['value']] = $aTaxClass['label'];
            }
        }

        $aValues = array('taxclass' => array(), 'ottocode' => array());
        $aIndices = array_keys($aTaxClasses + $aOttoCodes);
        sort($aIndices, SORT_NUMERIC);
        foreach ($aIndices as $iIndex) {
            $sTaxClass = isset($aTaxClasses[$iIndex]) ? $aTaxClasses[$iIndex] : '';
            $sCode = isset($aOttoCodes[$iIndex]) ? $aOttoCodes[$iIndex] : '';
            if ((string)$sTaxClass === '' && (string)$sCode === '') {
                continue;
            }
            if ((string)$sTaxClass !== '' && !array_key_exists($sTaxClass, $aValidTaxClasses)) {
                continue;
            }
            $aValues['taxclass'][] = $sTaxClass;
            $aValues['ottocode'][] = $sCode;
        }
        return $aValues;
    }

    /**
     * Populates the shop tax class dropdown for VAT duplicate field
     */
    public function vat_taxclassField(&$aField) {
        $shopTaxes = MLFormHelper::getShopInstance()->getTaxClasses();
        $aField['values'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'));
        if ($shopTaxes) {
            foreach ($shopTaxes as $tax) {
                $aField['values'][$tax['value']] = $tax['label'];
            }
        }
        $aValues = $this->getVatMatchingValues($aField['values']);
        $aField['value'] = $aValues['taxclass'];
    }

    /**
     * Populates the OTTO VAT code dropdown for VAT duplicate field
     */
    public function vat_ottocodeField(&$aField) {
        $aField['values'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'))
            + $this->callApi(array('ACTION' => 'GetVatCodes', 'SUBSYSTEM' => 'otto'), 60);
        $aValues = $this->getVatMatchingValues();
        $aField['value'] = $aValues['ottocode'];
    }

    private function setTaxMatchingField(&$aField) {
        $shopTaxes = MLFormHelper::getShopInstance()->getTaxClasses();
        $aField['valuessrc'] = array();
        if ($shopTaxes) {
            foreach ($shopTaxes as $tax) {
                $aField['valuessrc'][$tax['value']] = array('i18n' => $tax['label'], 'required' => true);
            }
        }

        $aField['valuesdst'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'))
            + $this->callApi(array('ACTION' => 'GetVatCodes', 'SUBSYSTEM' => 'otto'), 60);
    }

    public function orderstatus_acceptedField(&$aField) {
        $this->orderstatus_canceledField($aField);
        $aField['values'] = array('auto' => 'Auto Acceptance') + $aField['values'];
    }

    public function primaryCategoryField(&$aField) {
        $aRequest = MLRequest::gi()->data();
        if (MLModule::gi()->getMarketPlaceName().':'.MLModule::gi()->getMarketPlaceId().'_prepare_variations' === $aRequest['controller']) {
            $aField['values'] = MLDatabase::factory(MLModule::gi()->getMarketPlaceName() . '_variantmatching')->getTopPrimaryCategories();
        } else {
            $aField['values'] = MLDatabase::factory( MLModule::gi()->getMarketPlaceName() . '_prepare')->getTopPrimaryCategories();
        }
    }

    public function orderstatus_shippedaddress_codeField(&$aField) {
        $aField['values'] = MLModule::gi()->getOttoShippingSettings('countries');
    }
//    public function orderstatus_shippedaddress_cityField(&$aField) {
//        $this->duplicateValidation($aField, 'orderstatus.shippedaddress');
//    }
//    public function orderstatus_shippedaddress_zipField(&$aField) {
//        $this->duplicateValidation($aField, 'orderstatus.shippedaddress');
//    }

    // only for shopify and shopware payment status


    public function orderstatus_shippedaddressField(&$aField) {
        $aField['values'] = array('' => MLI18n::gi()->ConfigFormEmptySelect) + MLFormHelper::getShopInstance()->getOrderStatusValues();
    }

    public function orderstatus_confirm_shippingField(&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getOrderStatusValues();
    }

    public function orderstatus_carrier_defaultField(&$aField) {
        $aField['values'] = array('auto' => 'no entry');
    }

    public function paymentmethodsField(&$aField) {
        $aField['values'] = array('auto' => 'Automatic Allocation');
    }

    public function shippingserviceField(&$aField) {
        $aField['values'] = array('auto' => 'Automatic Allocation');
    }

    public function customfieldshipingtrackingnumberField(&$aField) {
        $aField['values'] = array('' => 'Choose one') + array('auto' => 'Let magnalister create this field');
    }

    /**
     * Inserts the free text fields in specific position in carrier select
     *
     * @param $matchingElement - matching option key value "returnCarrierMatching" must be the same as "matching" value on form fields
     * @param $aField
     * @param $carrierType
     * @return mixed
     * @throws MLAbstract_Exception
     */
    protected function carrierWithFreeText($matchingElementValue, $aField, $carrierType = 'standard') {
        $aField = $this->carrierSelect($matchingElementValue, $aField, $carrierType);
        $optGroup[MLI18n::gi()->get('otto_config_free_text_attributes_opt_group').':'] = array(
            'orderFreeTextField' => MLI18n::gi()->get('otto_config_free_text_attributes_opt_group_value'),
            'optGroupClass' => 'freetext'
        );

        // inserts free text field between marketplace carrier values and matching option
        $aField['values'] = array_slice($aField['values'], 0, 2, true) + $optGroup +
            array_slice($aField['values'], 2, count($aField['values']) - 1, true);

        return $aField;
    }

    /**
     * Populates the select for carriers
     *
     * @param $matchingElement - matching option key value "returnCarrierMatching" must be the same as "matching" value on form fields
     * @param $aField
     * @param $carrierType
     * @return mixed
     * @throws MLAbstract_Exception
     */
    public function carrierSelect($matchingElementValue, $aField, $carrierType = 'standard') {
        $optGroups = array();
        $marketplaceCarriers = array();
        $matchingElement = array();
        // First element is pure text that explains that nothing is selected so it should not be added
        $aFirstElement = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        // Marketplace carriers
        $apiMarketplaceCarriers = MLModule::gi()->getOttoShippingSettings($carrierType);
        foreach ($apiMarketplaceCarriers as $key => $marketplaceCarrier) {
            $marketplaceCarriers[$key] = $marketplaceCarrier;
        }
        if (!empty($apiMarketplaceCarriers)) {
            $marketplaceCarriers['optGroupClass'] = 'marketplaceCarriers';
            $optGroups += array(MLI18n::gi()->get('otto_config_carrier_option_group_marketplace_carrier') => $marketplaceCarriers);
        }

        // Free text fields - additional fields
        if (method_exists(MLFormHelper::getShopInstance(), 'getOrderFreeTextFieldsAttributes')) {
            $aShopFreeTextFieldsAttributes = MLFormHelper::getShopInstance()->getOrderFreeTextFieldsAttributes();
            if (!empty($aShopFreeTextFieldsAttributes)) {
                $aShopFreeTextFieldsAttributes['optGroupClass'] = 'freetext';
                $optGroups += array(MLI18n::gi()->get('otto_config_free_text_attributes_opt_group') . ':' => $aShopFreeTextFieldsAttributes);
            }
        }

        // matching option key value "returnCarrierMatching" must be the same as "matching" value on form fields
        $matchingElement[$matchingElementValue] = MLI18n::gi()->get('otto_config_carrier_option_matching_option');
        $matchingElement['optGroupClass'] = 'matching';
        $optGroups += array(MLI18n::gi()->get('otto_config_carrier_option_group_additional_option') => $matchingElement);

        $aField['values'] = $aFirstElement + $optGroups;
        return $aField;
    }

    /**
     * Populates two drop downs for select
     *
     * @param $aField
     * @param $carrierType
     * @return mixed
     * @throws MLAbstract_Exception
     */
    public function carrierMatching($aField, $carrierType = 'standard') {
        $shopCarriers = MLFormHelper::getShopInstance()->getShopShippingModuleValues();
        
        $apiMarketplaceCarriers = MLModule::gi()->getOttoShippingSettings($carrierType);
        $aField['i18n']['matching'] = array(
            'titlesrc' => MLI18n::gi()->get('otto_config_carrier_matching_title_marketplace_carrier'),
            'titledst' => MLI18n::gi()->get('otto_config_carrier_matching_title_shop_carrier')
        );
        $aField['valuesdst'] = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));
        $aField['valuessrc'] = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        if (!empty($shopCarriers)) {
            $aField['valuesdst'] = $aField['valuesdst'] + $shopCarriers;

        }
        if (!empty($apiMarketplaceCarriers)) {
            $aField['valuessrc'] = $aField['valuessrc'] + $apiMarketplaceCarriers;
        }

        return $aField;
    }

    /**
     * TODO fix validation after fix on system validation
     * Validates matching case for carrier and shipping address options
     *
     * @param $aField
     * @throws MLAbstract_Exception
     */
    private function duplicateValidation($aField, $transKey) {
        if(isset($aField['value']) && is_array($aField['value'])) {
            foreach ($aField['value'] as $value) {
                if ((isset($value['marketplaceCarrier'], $value['shopCarrier']) && ($value['marketplaceCarrier'] == '' || $value['marketplaceCarrier'] == ''))) {
                    $filedSetTrans = MLI18n::gi()->get('otto_config_order');
                    $filedTrans = MLI18n::gi()->get('formfields_otto');

                    $sLegend = isset($filedSetTrans['legend']['orderstatus']) ? $filedSetTrans['legend']['orderstatus'].' > ' : '';
                    $sLabel = isset($filedTrans[$transKey]['label']) ? $filedTrans[$transKey]['label'].' > ' : '';
                    $filed = isset($aField['i18n']['label']) ? $aField['i18n']['label'].' > ' : '';
                    $tableHeaderFirst = isset($aField['i18n']['matching']['titlesrc']) ? $aField['i18n']['matching']['titlesrc'].', ' : '';
                    $tableHeaderSecond = isset($aField['i18n']['matching']['titledst']) ? $aField['i18n']['matching']['titledst'] : '';

                    MLMessage::gi()->addError(
                        MLModule::gi()->getMarketPlaceName(false).'('.MLModule::gi()->getMarketPlaceId().') '.sprintf(
                            ML_CONFIG_FIELD_EMPTY_OR_MISSING,
                            $sLegend.$sLabel.$filed.$tableHeaderFirst.$tableHeaderSecond
                        )
                    );
                    break;
                }
            }
        }
    }

    /**
     * Returns available images sizes
     *
     * @param $aField
     */
    public function imagesizeField(&$aField) {
        $aField['values'] = array();

        for ($i = 1000; $i <= 4500; $i += 100) {
            $aField['values'][(string)$i] = $i."px";
        }
    }
}
