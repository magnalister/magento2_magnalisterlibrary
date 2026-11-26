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

/**
 * Config-form field data helper for Walmart.
 *
 * ML_Form_Controller_Widget_Form_ConfigAbstract::construct() instantiates
 * MLHelper::gi('model_table_walmart_configdata') for every config tab. Without
 * this concrete subclass the lookup throws and no config form renders at all.
 *
 * All of Walmart's config fields (lang, orderstatus.open, customergroup,
 * orderimport.shop, quantity, importactive) resolve to the field methods
 * provided by the abstract. This class implements primaryCategoryField() (the
 * only abstract method that must be implemented) plus its own
 * countryOfOriginField() and fulfillmentLagTimeField(), for the Config ›
 * Prepare defaults countryoforigin / fulfillmentlagtime. Config › Prepare's
 * prepare.bulletpointseparator needs no field method: it is a plain
 * separatorinput, not a select. Config › Orders › Order status import
 * lists the shop statuses with the defaults of OrderImportRules. Config ›
 * Orders › Order status sync lists Walmart's carriers
 * (GetCarrierList), the shop shipping methods of the matching table and
 * Walmart's four seller cancellation reasons; orderstatus.sync and
 * orderstatus.shipped use the abstract's methods.
 */
class ML_Walmart_Helper_Model_Table_Walmart_ConfigData extends ML_Form_Helper_Model_Table_ConfigData_Abstract {

    /**
     * The productTypes the Product Type dropdown lists
     * (PrepareWithVariationMatchingAbstract::getPrimaryCategoryFieldValues()):
     * on the Attributes Matching tab those with a saved matching, newest first;
     * in the prepare form those of the prepared products, most used first
     * (Otto, Temu).
     *
     * @param array $aField
     * @return void
     */
    public function primaryCategoryField(&$aField) {
        $sMarketplace = MLModule::gi()->getMarketPlaceName();
        $aRequest = MLRequest::gi()->data();
        $blVariations = isset($aRequest['controller'])
            && $aRequest['controller'] === $sMarketplace.':'.MLModule::gi()->getMarketPlaceId().'_prepare_variations';
        $aField['values'] = MLDatabase::factory($sMarketplace.($blVariations ? '_variantmatching' : '_prepare'))->getTopPrimaryCategories();
    }

    /**
     * Config › Prepare: Walmart's country list with an empty choice - the
     * country cannot be changed once an item exists on Walmart.
     *
     * @param array $aField
     * @return void
     */
    public function countryOfOriginField(&$aField) {
        $aField['values'] = array('' => MLI18n::gi()->get('walmart_prepare_please_select'))
            + MLModule::gi()->getCountryOfOriginOptions();
    }

    /**
     * @param array $aField
     * @return void
     */
    public function fulfillmentLagTimeField(&$aField) {
        $aField['values'] = MLHelper::gi('Model_Service_FieldValues')->lagTimeOptions();
    }

    /**
     * As orderstatus.canceled - the shop statuses, never saved: the
     * shop's cancel status.
     *
     * @param array $aField
     * @return void
     */
    public function orderstatus_cancelledField(&$aField) {
        $this->orderstatus_canceledField($aField);
    }

    /**
     * The carrier ConfirmShipment sends (base
     * SyncOrderStatus_Abstract::getCarrier()) - a Walmart carrier of
     * GetCarrierList, the shop-shipping-method matching table, an order field
     * (Shopware 6: order custom fields; other shops: the magnalister order
     * field "carrierCode"), or a text. No shop value: Walmart takes only the
     * carriers on its list. With the matching table, a
     * half-filled row or no complete row is an error on the form (Otto).
     *
     * @param array $aField
     * @return void
     */
    public function orderstatus_carrier_defaultField(&$aField) {
        $aField = $this->selectWithMatchingOptionsFromTypeValueGenerator(
            array('marketplaceCarrier', 'shopFreeTextField', 'matchShopShippingOptions', 'freeText'),
            $aField,
            'carrier',
            'GetCarrierList'
        );
        $oRules = $this->orderSyncRules();
        $aField['values'] = $oRules->withOrderFieldOption(
            isset($aField['values']) ? $aField['values'] : array(),
            MLI18n::gi()->get('config_carrier_option_group_additional_option'),
            MLI18n::gi()->get('config_carrier_option_orderfreetextfield_option'),
            $this->shopAddsCarrierField()
        );
        $mMatching = $oRules->matchingToCheck(
            $this->getRequestField('orderstatus.carrier.matching'),
            MLModule::gi()->getConfig('orderstatus.carrier.matching')
        );
        if (isset($aField['value']) && $aField['value'] === $oRules::CARRIER_MATCHING && $oRules->isMatchingIncomplete($mMatching)) {
            $this->addError($aField, MLI18n::gi()->get('walmart_config_carrier_matching_incomplete'));
        }
    }

    /**
     * @return bool the shop module adds the magnalister order field "carrierCode" to every
     *              imported order (WooCommerceWalmart/Setting/order.php); unset elsewhere
     */
    protected function shopAddsCarrierField() {
        $aFields = MLSetting::gi()->{'magnalister_shop_order_additional_field'};
        return is_array($aFields) && isset($aFields['carrierCode']);
    }

    /**
     * The rows "Walmart carrier" - "shop shipping method".
     *
     * @param array $aField
     * @return void
     */
    public function orderstatus_carrier_matchingField(&$aField) {
        $aField['i18n']['matching'] = array(
            'titlesrc' => MLI18n::gi()->get('config_carrier_matching_title_marketplace_carrier'),
            'titledst' => MLI18n::gi()->get('config_carrier_matching_title_shop_carrier'),
        );
        $sPleaseSelect = MLI18n::gi()->get('ML_AMAZON_LABEL_APPLY_PLEASE_SELECT');
        $aField['valuessrc'] = array('' => $sPleaseSelect)
            + $this->orderSyncRules()->carrierValues($this->callApiCarriers(array('ACTION' => 'GetCarrierList'), 60));
        $aField['valuesdst'] = array('' => $sPleaseSelect) + MLFormHelper::getShopInstance()->getShopShippingModuleValues();
    }

    /**
     * Walmart's four seller reasons, default "Out of stock"
     * (formfields_walmart).
     *
     * @param array $aField
     * @return void
     */
    public function orderstatus_cancelreasonField(&$aField) {
        $aField['values'] = array();
        foreach ($this->orderSyncRules()->cancelReasons() as $sReason => $sI18nKey) {
            $aField['values'][$sReason] = MLI18n::gi()->get($sI18nKey);
        }
    }

    /**
     * @return ML_Walmart_Helper_Model_Service_OrderSyncRules
     */
    protected function orderSyncRules() {
        return MLHelper::gi('Model_Service_OrderSyncRules');
    }

}
