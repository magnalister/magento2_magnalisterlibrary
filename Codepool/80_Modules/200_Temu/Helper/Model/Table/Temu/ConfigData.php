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

MLFilesystem::gi()->loadClass('Form_Helper_Model_Table_ConfigData_Abstract');

class ML_Temu_Helper_Model_Table_Temu_ConfigData extends ML_Form_Helper_Model_Table_ConfigData_Abstract {

    public function processingTimeField(&$aField) {
        for ($i = 0; $i < 100; $i++) {
            $aField['values'][$i] = $i;
        }
    }

    public function stocksync_fromMarketplaceField(&$aField) {
        $aField['values'] = MLI18n::gi()->get('temu_configform_stocksync_values');
    }

    public function orderstatus_carrierField(&$aField) {
        if (isset($aField['matching'])) {
            $aField = $this->carrierSelect($aField['matching'], $aField);
        }
    }

    /**
     * Current value of a config field — the submitted form value while saving,
     * the stored config otherwise.
     */
    private function getCurrentFieldValue($sKey) {
        $aRequest = MLRequest::gi()->data('ml');
        if (is_array($aRequest) && isset($aRequest['field']) && is_array($aRequest['field'])
            && array_key_exists($sKey, $aRequest['field'])) {
            return $aRequest['field'][$sKey];
        }
        return MLModule::gi()->getConfig($sKey);
    }

    private function isOrderStatusSyncActive() {
        return $this->getCurrentFieldValue('orderstatus.sync') == 'auto';
    }

    /**
     * Fulfillment config (carrier/warehouse/logistics type) is only required when a
     * "shipped" shop status is actually mapped — otherwise no ConfirmShipment can ever be
     * produced (cancellation-only setup). Mirrors the runtime pre-check in
     * ML_Temu_Model_Service_SyncOrderStatus::execute() so the form and the cron enforce the
     * exact same condition.
     */
    private function isShipmentConfigRequired() {
        return $this->isOrderStatusSyncActive()
            && !empty($this->getCurrentFieldValue('orderstatus.shipped'));
    }

    private function isBuyShippingEnabled() {
        return ML_Temu_Model_Modul::isBuyShippingEnabled($this->getCurrentFieldValue('orderstatus.temu.usebuyshipping'));
    }

    public function orderstatus_openField(&$aField) {
        $aField['values'] = MLFormHelper::getShopInstance()->getOrderStatusValues();
    }

    /**
     * Populates the warehouse dropdown from Temu API
     *
     * @param array $aField
     * @return void
     */
    public function orderstatus_temu_usebuyshippingField(&$aField) {
        // Toggle Buy Shipping fieldset visibility based on checkbox state.
        // Checked = use Buy Shipping when assigned by Temu -> show Buy-Shipping defaults fieldset.
        $aField['i18n']['hint'] = '<script>
            jQuery(function() {
                function temuToggleFulfillmentFieldsets() {
                    var checked = jQuery("input[type=\'checkbox\'][name=\'ml[field][orderstatus.temu.usebuyshipping]\']").is(":checked");
                    jQuery(".temu-buyshipping-fieldset").toggle(checked);
                }
                temuToggleFulfillmentFieldsets();
                jQuery("input[type=\'checkbox\'][name=\'ml[field][orderstatus.temu.usebuyshipping]\']").on("change", temuToggleFulfillmentFieldsets);
            });
            </script>';
    }

    public function orderstatus_temu_buyshipping_weightunitField(&$aField) {
        $aField['values'] = array(
            'KILOGRAM' => 'kg',
            'POUND' => 'lb',
        );
    }

    public function orderstatus_temu_buyshipping_dimensionunitField(&$aField) {
        $aField['values'] = array(
            'CENTIMETER' => 'cm',
            'INCH' => 'in',
        );
    }

    public function orderstatus_temu_buyshipping_logisticstypeField(&$aField) {
        // With Buy Shipping enabled the API needs the logistics type for
        // shipment.create — mandatory while order status sync is active.
        if ($this->isShipmentConfigRequired() && $this->isBuyShippingEnabled() && empty($aField['value'])) {
            $this->addError($aField, MLI18n::gi()->get('ML_TEMU_CONFIG_ORDERSTATUS_LOGISTICSTYPE_REQUIRED'));
        }

        $aField['values'] = array(
            '' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'),
        );

        try {
            $result = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetLogisticsTypes',
            ), 60 * 60);

            if (isset($result['DATA']) && is_array($result['DATA'])) {
                foreach ($result['DATA']['LogisticsTypes'] as $type) {
                    $sKey = isset($type['ShipCompanyId']) ? $type['ShipCompanyId'] : '';
                    $sName =  $type['ShipLogisticsType'] . " (".$type['ShippingCompanyName'].")";
                    if (!empty($sKey)) {
                        $aField['values'][$sKey] = $sName;
                    }
                }
            }
        } catch (MagnaException $e) {
            // Fallback: provide common values
            $aField['values']['Standard'] = 'Standard';
            $aField['values']['Economy'] = 'Economy';
            $aField['values']['Express'] = 'Express';
        }
    }

    public function orderstatus_temu_warehouseidField(&$aField) {
        // Grouped by the country each warehouse ships from: a mall can hold warehouses in
        // several countries, and the same name may exist in more than one of them. The
        // "please select" entry stays a plain option above the groups.
        $aField['values'] = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        $blListRead = false;
        $aWarehouses = array();

        try {
            $result = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetWarehouseList',
            ), 30 * 60);

            if (isset($result['DATA']['Warehouses']) && is_array($result['DATA']['Warehouses'])) {
                $blListRead = true;
                $aWarehouses = $result['DATA']['Warehouses'];
                $aField['values'] += ML_Temu_Model_Modul::groupWarehousesByCountry($aWarehouses);
            }
        } catch (MagnaException $oEx) {
            // Never silent: an empty dropdown and a failed request look identical to the
            // merchant, and the message below would otherwise blame them for not picking
            // a warehouse they were never offered.
            $oEx->setCriticalStatus(false);
            MLMessage::gi()->addDebug($oEx);
        }

        if (!$blListRead && !empty($aField['value'])) {
            // The list could not be read, which says nothing about whether the configured
            // warehouse still exists. Without this the select renders it as "invalid" and,
            // because that option is disabled, saving the form would drop the setting.
            $aField['values'][$aField['value']] = $aField['value'];
        }

        // The API refuses every ConfirmShipment without a warehouse — mandatory in
        // both fulfillment modes, but only when a shipped status is mapped (a cancellation-only
        // setup produces no ConfirmShipment and must not be flagged).
        if ($this->isShipmentConfigRequired() && empty($aField['value'])) {
            if (!$blListRead) {
                $sMessage = 'ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_UNAVAILABLE';
            } elseif (empty($aWarehouses)) {
                $sMessage = 'ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_NONE_IN_ACCOUNT';
            } else {
                $sMessage = 'ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_REQUIRED';
            }
            $this->addError($aField, MLI18n::gi()->get($sMessage));
        }
    }

    public function orderstatus_shippedField(&$aField) {
        $aField['values'] = array(
                '' => MLI18n::gi()->get('ML_LABEL_DONT_USE')) +
            MLFormHelper::getShopInstance()->getOrderStatusValues();
    }

    public function orderstatus_canceledField(&$aField) {
        $aField['values'] = array(
                '' => MLI18n::gi()->get('ML_LABEL_DONT_USE')) +
            MLFormHelper::getShopInstance()->getOrderStatusValues();

    }

    /**
     * Required cancellation reason if an order should be canceled
     *      @ToDo: Reasons could be fetched from API using GetOptionsConfiguration
     *
     * @param $aField
     * @return void
     * @throws MLAbstract_Exception
     */
    public function orderstatus_cancelReasonField(&$aField) {
        $aField['values'] = MLI18n::gi()->get('temu_configform_orderstatus_cancelreason');
    }

    /**
     * Optional Configuration if order should be set as returned
     *
     * @param $aField
     * @return void
     * @throws MLAbstract_Exception
     */
    public function orderstatus_returnField(&$aField) {
        $aField['values'] = array(
                '' => MLI18n::gi()->get('ML_LABEL_DONT_USE')) +
            MLFormHelper::getShopInstance()->getOrderStatusValues();
    }

    /**
     * Populates the shipping cost template dropdown from Temu API
     *
     * @param array $aField
     * @return void
     */
    public function upload_costtemplateidField(&$aField) {
        $aField['values'] = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        try {
            $result = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetShippingTemplates',
            ), 30 * 60);

            if (isset($result['DATA']['Templates']) && is_array($result['DATA']['Templates'])) {
                foreach ($result['DATA']['Templates'] as $template) {
                    $templateId = isset($template['TemplateId']) ? $template['TemplateId'] : '';
                    $templateName = isset($template['TemplateName']) ? $template['TemplateName'] : '';

                    if (!empty($templateId)) {
                        $aField['values'][$templateId] = $templateName;
                    }
                }
            }
        } catch (MagnaException $e) {
            // API error - keep just the "please select" option
        }

    }

    /**
     * Populates the shipment limit day dropdown
     *
     * @param array $aField
     * @return void
     */
    public function upload_shipmentlimitdayField(&$aField) {
        $aField['values'] = array(
            '0' => MLI18n::gi()->get('temu_config_upload_shipmentlimitday_0'),
            '1' => MLI18n::gi()->get('temu_config_upload_shipmentlimitday_1'),
            '2' => MLI18n::gi()->get('temu_config_upload_shipmentlimitday_2'),
        );
    }

    /**
     * Populates the "align variant prices of a colour" dropdown
     *
     * @param array $aField
     * @return void
     */
    public function price_alignvariantsField(&$aField) {
        $aField['values'] = array(
            'disabled' => MLI18n::gi()->get('temu_config_price_alignvariants_disabled'),
            'highest' => MLI18n::gi()->get('temu_config_price_alignvariants_highest'),
            'lowest' => MLI18n::gi()->get('temu_config_price_alignvariants_lowest'),
        );
    }

    /**
     * Carrier Selection in order config
     *
     * @param $aField
     * @return void
     * @throws MLAbstract_Exception
     */
    public function orderstatus_sendcarrier_selectField(&$aField) {
        if (isset($aField['matching'])) {
            $aField = $this->carrierSelect($aField['matching'], $aField);
        }

        // Shipping confirmations cannot be sent without a carrier — mandatory in every
        // fulfillment mode (Buy Shipping still routes self-fulfilled orders per Temu's per-order
        // assignment), but only when a shipped status is mapped (a cancellation-only setup sends
        // no ConfirmShipment and must not be flagged). This hook (not orderstatus_carrierField)
        // is the one dispatched for the Temu carrier field, whose formfield 'name' is
        // 'orderstatus.sendcarrier'.
        if ($this->isShipmentConfigRequired()) {
            $mValue = isset($aField['value']) ? $aField['value'] : $this->getCurrentFieldValue('orderstatus.sendcarrier.select');
            if ($mValue === null || $mValue === '') {
                $this->addError($aField, MLI18n::gi()->get('ML_TEMU_CONFIG_ORDERSTATUS_CARRIER_REQUIRED'));
            }
        }
    }

    /**
     * Carrier Matching in order config
     *
     * @param $aField
     * @return void
     * @throws MLAbstract_Exception
     */
    public function orderstatus_sendcarrier_matchingField(&$aField) {
        $aField = $this->carrierMatching($aField);
    }

    public function orderstatus_carrier_defaultField(&$aField) {
        $aField['values'] = array('auto' => 'no entry');
    }

    /**
     * Populates the select for carriers
     *
     * @param $matchingElementValue - matching option key value "returnCarrierMatching" must be the same as "matching" value on form fields
     * @param $aField
     * @param $filter
     * @return mixed
     * @throws MLAbstract_Exception
     */
    public function carrierSelect($matchingElementValue, $aField, $filter = 'Carriers') {
        $optGroups = array();
        $marketplaceCarriers = array();
        $matchingElement = array();
        // First element is pure text that explains that nothing is selected so it should not be added
        $aFirstElement = array('' => MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT'));

        // Marketplace carriers
        $apiMarketplaceCarriers = MLModule::gi()->getTemuOptionsConfiguration($filter);

        foreach ($apiMarketplaceCarriers[$filter] as $key => $marketplaceCarrier) {
            $marketplaceCarriers[$key] = $marketplaceCarrier;
        }
        if (!empty($apiMarketplaceCarriers)) {
            $marketplaceCarriers['optGroupClass'] = 'marketplaceCarriers';
            $optGroups += array(MLI18n::gi()->get('temu_config_carrier_option_group_marketplace_carrier') => $marketplaceCarriers);
        }

        // Free text fields - additional fields
        if (method_exists(MLFormHelper::getShopInstance(), 'getOrderFreeTextFieldsAttributes')) {
            $aShopFreeTextFieldsAttributes = MLFormHelper::getShopInstance()->getOrderFreeTextFieldsAttributes();
            if (!empty($aShopFreeTextFieldsAttributes)) {
                $aShopFreeTextFieldsAttributes['optGroupClass'] = 'freetext';
                $optGroups += array(MLI18n::gi()->get('temu_config_free_text_attributes_opt_group').':' => $aShopFreeTextFieldsAttributes);
            }
        }

        // matching option key value "returnCarrierMatching" must be the same as "matching" value on form fields
        $matchingElement[$matchingElementValue] = MLI18n::gi()->get('temu_config_carrier_option_matching_option');
        $matchingElement['optGroupClass'] = 'matching';
        $optGroups += array(MLI18n::gi()->get('temu_config_carrier_option_group_additional_option') => $matchingElement);

        $aField['values'] = $aFirstElement + $optGroups;
        return $aField;
    }

    /**
     * Populates two dropdowns for select
     *
     * @param $aField
     * @param $carrierType
     * @return mixed
     * @throws MLAbstract_Exception
     */
    public function carrierMatching($aField, $filter = 'Carriers') {
        $shopCarriers = MLFormHelper::getShopInstance()->getShopShippingModuleValues();
        $apiMarketplaceCarriers = MLModule::gi()->getTemuOptionsConfiguration($filter);

        $aField['i18n']['matching'] = array(
            'titlesrc' => MLI18n::gi()->get('temu_config_carrier_matching_title_marketplace_carrier'),
            'titledst' => MLI18n::gi()->get('temu_config_carrier_matching_title_shop_carrier')
        );
        $aField['valuesdst'] = array('' => MLI18n::gi()->get('ML_LABEL_DONT_USE'));
        $aField['valuessrc'] = array('' => MLI18n::gi()->get('ML_LABEL_DONT_USE'));

        if (!empty($shopCarriers)) {
            $aField['valuesdst'] = $aField['valuesdst'] + $shopCarriers;

        }
        if (!empty($apiMarketplaceCarriers[$filter])) {
            $aField['valuessrc'] = $aField['valuessrc'] + $apiMarketplaceCarriers[$filter];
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

    /**
     * @inheritDoc
     */
    public function primaryCategoryField(&$aField) {
        $aRequest = MLRequest::gi()->data();
        if (MLModule::gi()->getMarketPlaceName().':'.MLModule::gi()->getMarketPlaceId().'_prepare_variations' === $aRequest['controller']) {
            $aField['values'] = MLDatabase::factory(MLModule::gi()->getMarketPlaceName() . '_variantmatching')->getTopPrimaryCategories();
        } else {
            $aField['values'] = MLDatabase::factory(MLModule::gi()->getMarketPlaceName() . '_prepare')->getTopPrimaryCategories();
        }
    }
}
