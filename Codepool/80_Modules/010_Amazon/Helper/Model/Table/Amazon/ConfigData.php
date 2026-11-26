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
 * (c) 2010 - 2022 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Form_Helper_Model_Table_ConfigData_Abstract');

class ML_Amazon_Helper_Model_Table_Amazon_ConfigData extends ML_Form_Helper_Model_Table_ConfigData_Abstract {

    protected $carrierOptions = array(
        'marketplaceCarrier',
        'shopFreeTextField',
        'matchShopShippingOptions',
        'databaseMatching',
        'orderFreeTextField',
        'freeText',
    );

    protected $shipmethodOptions = array(
        'shopFreeTextField',
        'matchShopShippingOptions',
        'databaseMatching',
        'orderFreeTextField',
        'freeText',
    );

    protected $timeUnits = array(
        'Days',
        'Hours',
        'Minutes',
    );
    protected $refundReasons = array(
        'NoInventory',
        'CustomerReturn',
        'GeneralAdjustment',
        'CouldNotShip',
        'DifferentItem',
        'Abandoned',
        'CustomerCancel',
        'PriceError',
    );

    protected $countryCodes = array(
        'JP' => 'JP',
        'US' => 'US',
        'TR' => 'TR',
        'AU' => 'AU',
        'SP' => 'SP',
        'ES' => 'ES',
        'GB' => 'UK',
        'FR' => 'FR',
        'DE' => 'DE',
        'IT' => 'IT',
        'CA' => 'CA',
        'NL' => 'NL',
        'SE' => 'SE',
        'PL' => 'PL',
        'SG' => 'SG',
    );

    /**
     * Gets Site list of amazon for config form.
     * 
     * @param array $aField
     */
    public function siteField(&$aField) {
        foreach (MLModule::gi()->getMarketPlaces() as $aMarketplace) {
            $aField['values'][$aMarketplace['Key']] = fixHTMLUTF8Entities($aMarketplace['Label']);
        }
        array_unshift($aField['values'],MLI18n::gi()->get('form_type_matching_select_optional'));
    }   
    
    /**
     * Gets Currency list of amazon for config form.
     */
    public function currencyField(&$aField) {
        foreach (MLModule::gi()->getMarketPlaces() as $aMarketplace) {
            $aField['values'][$aMarketplace['Key']] = fixHTMLUTF8Entities($aMarketplace['Currency']);
        }
    }
    /**
     * Gets Laguage list of amazon for config form.
     */
    public function langField(&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getDescriptionValues();
    }
    
    public function internationalShippingField(&$aField) {
        $aField['values'] = MLFormHelper::getModulInstance()->getShippingLocationValues();
    }
    
    /**
     * Handling time of the marketplace configuration: a fixed number of days, or a field the value
     * is taken from per item in the shop.
     *
     * The product preparation offers the same list, so an item can be put on a shop field while the
     * configuration holds a fixed value - see ML_Amazon_Model_Modul::getLeadtimeToShipValues().
     *
     * @param array $aField
     * @return void
     */
    public function leadtimetoshipField(&$aField) {
        $aField['values'] = MLModule::gi()->getLeadtimeToShipValues();
    }

    public function orderstatus_syncField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('amazon_configform_orderstatus_sync_values');
    }

    public function stocksync_toMarketplaceField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('amazon_configform_sync_values');
    }
    
    public function stocksync_fromMarketplaceField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('amazon_configform_stocksync_values');
    }    
    
    public function inventorysync_priceField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('amazon_configform_pricesync_values');
    }
    
    public function importField (&$aField) {
        $aField['value'] = isset($aField['value']) && in_array($aField['value'], array('true','false') )? $aField['value'] : 'true';
        $aField['values'] = array('true' => MLI18n::gi()->get('ML_BUTTON_LABEL_YES'),'false' => MLI18n::gi()->get('ML_BUTTON_LABEL_NO'));
    }
    
    public function mail_sendField(&$aField) {
        $aField['values'] = array(
            "true" => MLI18n::gi()->get('ML_BUTTON_LABEL_YES'),
            "false" => MLI18n::gi()->get('ML_BUTTON_LABEL_NO'));
    }    
    
    public function mail_copyField(&$aField) {
        $aField['values'] = array(
            "true" => MLI18n::gi()->get('ML_BUTTON_LABEL_YES'),
            "false" => MLI18n::gi()->get('ML_BUTTON_LABEL_NO'));
    }
    
    public function orderstatus_fbaField(&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getOrderStatusValues();
    }
    
    public function orderstatus_cancelledField(&$aField) {
        $this->orderstatus_canceledField($aField);
    }
    
    public function orderimport_shippingmethodField (&$aField) {
        if(method_exists(MLFormHelper::getShopInstance(), 'getShippingMethodValues')){
            $aField['values'] = MLFormHelper::getShopInstance()->getShippingMethodValues();
        }else{
            $aField['values'] = MLI18n::gi()->get('amazon_configform_orderimport_shipping_values');
        }        
    }
    
    public function orderimport_paymentmethodField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('amazon_configform_orderimport_payment_values');
    }
    
    public function orderimport_fbashippingmethodField (&$aField) {
        $this->orderimport_shippingmethodField($aField);
    }
    
    public function orderimport_fbapaymentmethodField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('amazon_configform_orderimport_payment_values');
    }
    
    public function shippingservice_carrierwillpickupField(&$aField) {
        $aService = MLModule::gi()->MfsGetConfigurationValues('ServiceOptions');
        $aField['values'] = array_key_exists('CarrierWillPickUp', $aService) ? $aService['CarrierWillPickUp'] : array();
    }
    
    public function shippingservice_deliveryexperienceField(&$aField) {
        $aService = MLModule::gi()->MfsGetConfigurationValues('ServiceOptions');
        $aField['values'] = array_key_exists('DeliveryExperience', $aService) ? $aService['DeliveryExperience'] : array();
    }
     
    public function shippinglabel_size_unitField(&$aField) {
        $aField['values'] = MLModule::gi()->MfsGetConfigurationValues('SizeUnits');
    }
     
    public function shippinglabel_weight_unitField(&$aField) {
        $aField['values'] = MLModule::gi()->MfsGetConfigurationValues('WeightUnits');
    }
    
    public function shippinglabel_address_countryField(&$aField) {
        $aField['values'] = MLModule::gi()->MfsGetConfigurationValues('Countries');
    }

    public function b2b_price_addKindField (&$aField) {
        $aField['values'] = MLI18n::gi()->get('configform_price_addkind_values');
    }

    public function b2b_price_factorField (&$aField) {
        $aField['value'] = isset($aField['value']) ? str_replace(',', '.',trim($aField['value'])) : 0;
        if ((string)((float)$aField['value']) != $aField['value']) {
            $this->addError($aField, MLI18n::gi()->get('configform_price_factor_error'));
        } else {
            $aField['value'] = number_format($aField['value'], 2);
        }
    }

    public function b2b_price_signalField (&$aField) {
        $aField['value'] = isset($aField['value']) ? str_replace(',', '.',trim($aField['value'])) : '';
        if (!empty($aField['value']) && (string)((int)$aField['value']) != $aField['value']) {
            $this->addError($aField, MLI18n::gi()->get('configform_price_signal_error'));
        }
    }

    public function b2b_price_groupField (&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getCustomerGroupValues();
    }

    public function b2b_tax_code_categoryField(&$aField)
    {
        $aField['values'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'))
            + MLModule::gi()->getMainCategories();
    }

    public function b2bselltoField(&$aField) {
        $aField['values'] = $aField['i18n']['values'];
    }

    public function b2bdiscounttypeField(&$aField) {
        $aField['values'] = $aField['i18n']['values'];
    }

    /**
     * Transforms the B2B Tax Code data for duplicate field display.
     * Converts old matching format (key=>value pairs) to duplicate format (indexed arrays)
     */
    public function b2b_tax_codeField(&$aField) {
        // Get current saved values for the subfields
        $taxclassValues = MLModule::gi()->getConfig('b2b.tax_code.taxclass');
        $amazoncodeValues = MLModule::gi()->getConfig('b2b.tax_code.amazoncode');

        // If subfield values exist and are arrays, they're already in the right format
        if (!empty($taxclassValues) && is_array($taxclassValues)) {
            if (!empty($aField['subfields'])) {
                if (isset($aField['subfields']['taxclass'])) {
                    $aField['subfields']['taxclass']['value'] = $taxclassValues;
                }
                if (isset($aField['subfields']['amazoncode'])) {
                    $aField['subfields']['amazoncode']['value'] = $amazoncodeValues;
                }
            }
            return;
        }

        // Check for old matching type data format and convert it
        $oldMatchingData = MLModule::gi()->getConfig('b2b.tax_code');
        if (!empty($oldMatchingData) && is_array($oldMatchingData)) {
            $taxclassArray = array();
            $amazoncodeArray = array();
            $index = 0;

            foreach ($oldMatchingData as $shopTax => $amazonCode) {
                if (!empty($shopTax) || !empty($amazonCode)) {
                    $taxclassArray[$index] = (string)$shopTax;
                    $amazoncodeArray[$index] = (string)$amazonCode;
                    $index++;
                }
            }

            // Set the transformed values on the subfields
            if (!empty($aField['subfields'])) {
                if (isset($aField['subfields']['taxclass'])) {
                    $aField['subfields']['taxclass']['value'] = $taxclassArray;
                }
                if (isset($aField['subfields']['amazoncode'])) {
                    $aField['subfields']['amazoncode']['value'] = $amazoncodeArray;
                }
            }
        }
    }

    /**
     * Populates the shop tax class dropdown for B2B Tax Code duplicate field
     */
    public function b2b_tax_code_taxclassField(&$aField) {
        $shopTaxes = MLFormHelper::getShopInstance()->getTaxClasses();
        $aField['values'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'));
        if ($shopTaxes) {
            foreach ($shopTaxes as $tax) {
                $aField['values'][$tax['value']] = $tax['label'];
            }
        }
    }

    /**
     * Populates the Amazon B2B tax code dropdown for B2B Tax Code duplicate field
     */
    public function b2b_tax_code_amazoncodeField(&$aField) {
        $aField['values'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'))
            + $this->callApi(array(
                'ACTION' => 'GetB2BProductTaxCode',
                'CATEGORY' => '',
            ), 8*60*60);
    }
    
    public function b2b_tax_code_specificField(&$aField)
    {
        $catSelector = 'b2b.tax_code_category';

        $aField['ajax'] = array(
            'selector' => '#' . $this->getFieldId($catSelector),
            'trigger' => 'change',
            'duplicated' => true,
            'field' => array(
                'type' => 'matching',
            ),
        );

        $aField['cssclass'] = 'js-b2b';

        $selectedCat = $this->getRequestField($catSelector);
        if ($selectedCat) {
            $category = reset($selectedCat);
            if (isset($aField['postname'])) {
                // this means ajax call. field is inside "duplicate" so it has "[X]" suffix
                // and this is index of value for selected category
                $oldName = explode('][', $aField['postname']);
                $valueKey = rtrim(end($oldName), ']');
                if (isset($selectedCat[$valueKey])) {
                    $category = $selectedCat[$valueKey];
                }
            }
        } else {
            $category = MLModule::gi()->getConfig($catSelector);
            $category = $category ? reset($category) : '';
        }

        $this->setTaxMatchingField($aField, $category);
        if (empty($category)) {
            // hide field. do not add type => hidden because we need the field for ajax to work properly.
            $aField['cssclass'] = 'hide';
        }
    }

    private function setTaxMatchingField(&$aField, $category = '') {
        $shopTaxes = MLFormHelper::getShopInstance()->getTaxClasses();
        $aField['valuessrc'] = array();
        if ($shopTaxes) {
            foreach ($shopTaxes as $tax) {
                $aField['valuessrc'][$tax['value']] = array('i18n' => $tax['label'], 'required' => true);
            }
        }

        $aField['valuesdst'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'))
            + $this->callApi(array(
                'ACTION' => 'GetB2BProductTaxCode',
                'CATEGORY' => $category,
            ), 8*60*60);
    }
    
    public function itemConditionField(&$aField){
        $aField['values'] = MLFormHelper::getModulInstance()->getConditionValues();
    }

    /**
     * For attribute matching you should implement this function
     * but amazon use some other method for primaryCategory
     * @param $aField
     * @return mixed
     */
    public function primaryCategoryField(&$aField) {

    }

    public function amazonvcsinvoice_invoicenumber_matchingField(&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getOrderFreeTextFieldsAttributes();
    }

    public function amazonvcsinvoice_reversalinvoicenumber_matchingField(&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getOrderFreeTextFieldsAttributes();
    }

    /**
     * Populates the select for carriers
     *
     * @param $options
     * @param $aField
     * @param $matchType
     * @param string $requestCarriers
     * @return mixed
     * @throws MLAbstract_Exception
     */
    protected function selectWithMatchingOptionsFromTypeValueGenerator($options, $aField, $matchType, $requestCarriers = 'GetCarriers') {
        // list of available options
        if (empty($options)) {
            $options = array(
                'marketplaceCarrier',
                'shopFreeTextField',
                'matchShopShippingOptions',
                'databaseMatching',
                'orderFreeTextField',
                'freeText',
            );
        }

        $optGroups = array();
        $marketplaceCarriers = array();
        $matchingElement = array();
        // First element is pure text that explains that nothing is selected so it should not be added
        $aFirstElement = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        // Marketplace carriers
        if (in_array('marketplaceCarrier', $options)) {
            $apiMarketplaceCarriers = MLModule::gi()->getCarrierCodes();
            foreach ($apiMarketplaceCarriers as $key => $marketplaceCarrier) {
                if ($marketplaceCarrier === 'Other') {
                    continue;
                }
                $marketplaceCarriers[$marketplaceCarrier] = $marketplaceCarrier;
            }

            if (!empty($apiMarketplaceCarriers)) {
                $marketplaceCarriers['optGroupClass'] = 'marketplaceCarriers';
                $optGroups += array(MLI18n::gi()->get('amazon_config_carrier_option_group_marketplace_carrier') => $marketplaceCarriers);
            }
        }

        // Free text fields - additional fields
        if (in_array('shopFreeTextField', $options) && method_exists(MLFormHelper::getShopInstance(), 'getOrderFreeTextFieldsAttributes')) {
            $aShopFreeTextFieldsAttributes = MLFormHelper::getShopInstance()->getOrderFreeTextFieldsAttributes();
            if (!empty($aShopFreeTextFieldsAttributes)) {
                $aShopFreeTextFieldsAttributes['optGroupClass'] = 'freetextfield';
                $optGroups += array(MLI18n::gi()->get('amazon_config_carrier_option_group_shopfreetextfield_option_'.$matchType).':' => $aShopFreeTextFieldsAttributes);
            }
        }

        // matching option key value "returnCarrierMatching" must be the same as "matching" value on form fields
        if (in_array('matchShopShippingOptions', $options)) {
            $matchingElement['matchShopShippingOptions'] = MLI18n::gi()->get('amazon_config_carrier_option_matching_option_'.$matchType);
        }
        // Database matching will be implemented later on
        if (false && in_array('databaseMatching', $options)) {
            $matchingElement['database'] = MLI18n::gi()->get('amazon_config_carrier_option_database_option');
        }
        // Check for Order FreeText Field Option
        if (in_array('orderFreeTextField', $options)) {
            $matchingElement['orderFreetextField'] = MLI18n::gi()->get('amazon_config_carrier_option_orderfreetextfield_option');
        }
        // Check for FreeText Option
        if (in_array('freeText', $options)) {
            $matchingElement['freetext'] = MLI18n::gi()->get('amazon_config_carrier_option_freetext_option_'.$matchType);
        }
        if (!empty($matchingElement)) {
            $matchingElement['optGroupClass'] = 'matching';
            $optGroups += array(MLI18n::gi()->get('amazon_config_carrier_option_group_additional_option') => $matchingElement);
        }

        $aField['values'] = $aFirstElement + $optGroups;
        return $aField;
    }

    public function orderstatus_carrier_selectField(&$field) {
        $field = $this->selectWithMatchingOptionsFromTypeValueGenerator($this->carrierOptions, $field, 'carrier');
    }

    public function orderstatus_shipmethod_selectField(&$field) {
        $field = $this->selectWithMatchingOptionsFromTypeValueGenerator($this->shipmethodOptions, $field, 'shipmethod');
    }

    public function orderstatus_shippedaddressField(&$field) {
        $field['values'] = array('' => MLI18n::gi()->ConfigFormEmptySelect) + MLFormHelper::getShopInstance()->getOrderStatusValues();
    }

    /**
     * Populates two drop downs for select
     *
     * @param $field
     * @param bool $carrierMatching
     * @return mixed
     * @throws MLAbstract_Exception
     */
    public function carrierOrShipMethodMatching($field, $carrierMatching = true) {
        $field['i18n']['matching'] = array(
            'titlesrc' => MLI18n::gi()->get('amazon_config_carrier_matching_title_marketplace_shipmethod'),
            'titledst' => MLI18n::gi()->get('amazon_config_carrier_matching_title_shop_carrier')
        );
        $field['valuesdst'] = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));
        $field['valuessrc'] = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        $shopCarriers = MLFormHelper::getShopInstance()->getShopShippingModuleValues();
        if (!empty($shopCarriers)) {
            $field['valuesdst'] = $field['valuesdst'] + $shopCarriers;
        }


        if ($carrierMatching) {
            $field['i18n']['matching']['titlesrc'] = MLI18n::gi()->get('amazon_config_carrier_matching_title_marketplace_carrier');
            $aMarketplaceCarriers = array();
            foreach (MLModule::gi()->getCarrierCodes() as $key => $marketplaceCarrier) {
                $aMarketplaceCarriers[$marketplaceCarrier] = $marketplaceCarrier;
            }
            $aMarketplaceCarriers['Other'] = MLI18n::gi()->amazon_config_carrier_other;
            if (!empty($aMarketplaceCarriers)) {
                $field['valuessrc'] = $field['valuessrc'] + $aMarketplaceCarriers;
            }
        }

        return $field;
    }

    public function orderstatus_carrier_matchingField(&$field) {
        $field = $this->carrierOrShipMethodMatching($field);
    }

    public function orderstatus_shipmethod_matchingField(&$field) {
        $field = $this->carrierOrShipMethodMatching($field, false);
    }

    public function orderstatus_shippedaddress_countrycodeField(&$aField) {
        $oI18n = MLI18n::gi();
        $aField['values'] = array('' => $oI18n->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'))
            + MLModule::gi()->MfsGetConfigurationValues('Countries');
        $aField['html-data']['amazon-reverse-charge-alert'] = htmlspecialchars(json_encode(array(
            'title' => html_entity_decode($oI18n->get('amazon_config_orderimport__field__orderstatus.shippedaddress.countrycode__reversechargealerttitle'), ENT_QUOTES, 'UTF-8'),
            'content' => $oI18n->get('amazon_config_orderimport__field__orderstatus.shippedaddress.countrycode__reversechargealert'),
            'ok' => $oI18n->get('ML_BUTTON_LABEL_OK'),
        )), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Populates the shipping template dropdown with merchant shipping groups from Amazon.
     * Shows enumName (display name) but stores enum key (ID) for API submission.
     * Also handles migration of old display names to enum keys.
     *
     * @param array $aField
     */
    public function shipping_template_nameField(&$aField) {
        $aShippingGroups = MLModule::gi()->getMerchantShippingGroups();

        $aField['values'] = array('' => MLI18n::gi()->get('form_type_matching_select_optional'));

        foreach ($aShippingGroups as $sKey => $sName) {
            $aField['values'][$sKey] = $sName;
        }

        // Migration: Old duplicate config to single value - take only the default
        if (isset($aField['value']) && is_array($aField['value'])) {
            $aDefaultSettings = MLModule::gi()->getConfig('shipping.template');
            $sDefaultValue = '';

            if (is_array($aDefaultSettings)) {
                foreach ($aDefaultSettings as $iKey => $aTemplate) {
                    if (isset($aTemplate['default']) && $aTemplate['default'] == '1' && isset($aField['value'][$iKey])) {
                        $sDefaultValue = $aField['value'][$iKey];
                        break;
                    }
                }
            }

            // If no default found, take first non-empty value
            if (empty($sDefaultValue)) {
                foreach ($aField['value'] as $sVal) {
                    if (!empty($sVal)) {
                        $sDefaultValue = $sVal;
                        break;
                    }
                }
            }

            $aField['value'] = $sDefaultValue;
        }

        // Map old display name or numeric index to enum key
        if (!empty($aField['value']) && is_string($aField['value'])) {
            $aField['value'] = MLModule::gi()->resolveShippingGroupKey($aField['value'], $aShippingGroups);
        }
    }

    public function imagesizeField(&$aField) {
        $aField['values'] =  array(
            500 => '500px',
            600 => '600px',
            700 => '700px',
            800 => '800px',
            900 => '900px',
            1000 => '1000px',
            1200 => '1200px',
            1300 => '1300px',
            1400 => '1400px',
            1500 => '1500px',
            1600 => '1600px',
            1700 => '1700px',
            1800 => '1800px',
            1900 => '1900px',
            2000 => '2000px',
            2100 => '2100px',
            2200 => '2200px',
            2300 => '2300px',
            2400 => '2400px',
            2500 => '2500px',
            2600 => '2600px',
            2700 => '2700px',
            2800 => '2800px',
            2900 => '2900px',
            3000 => '3000px',
            3100 => '3100px',
            3200 => '3200px',
            3300 => '3300px',
            3400 => '3400px',
            3500 => '3500px',
            3600 => '3600px',
            3700 => '3700px',
            3800 => '3800px',
            3900 => '3900px',
        );
    }


}
