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

MLFilesystem::gi()->loadClass('Form_Helper_Model_Table_PrepareData_Abstract');
class ML_Check24_Helper_Model_Table_Check24_PrepareData extends ML_Form_Helper_Model_Table_PrepareData_Abstract{
    
    public $aErrors = array();

    public function getPrepareTableProductsIdField() {
        return 'products_id';    
    }
    
	protected function products_idField (&$aField) {
        $aField['value'] = $this->oProduct->get('id');
    }
	
	protected function shippingTimeField (&$aField) {
		$aField['values'] = array_slice(range(0, 30), 1, null, true);
		$aField['value'] = $this->getFirstValue($aField);
                MLMessage::gi()->addDebug( __FUNCTION__ , $aField);
    }
    protected function shopVariationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
    }

    public function marketplaceAttributesField() {
        $shopVariations = $this->getField('shopVariation', 'value');
        /* @var $attributesMatchingService ML_Modul_Helper_Model_Service_AttributesMatching */
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');

        return $attributesMatchingService->mergeConvertedMatchingToNameValue(
            $shopVariations, $this->oProduct, $this->oProduct
        );
    }

    public function marketplaceAttributesFieldUploadItem($oVariant) {
        $shopVariations = MLDatabase::factory('check24_prepare')
            ->set('products_id', $oVariant->get('id'))
            ->get('ShopVariation');
        /* @var $attributesMatchingService ML_Modul_Helper_Model_Service_AttributesMatching */
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
        return $attributesMatchingService->mergeConvertedMatchingToNameValue(
            $shopVariations, $oVariant, $oVariant
        );
    }

	protected function shippingCostField (&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        // !empty to prevent "deprecated" warning for strpos when empty
        if (!empty($aField['value']) && strpos($aField['value'], ',') !== false) {
            $aField['value'] = str_replace(',', '.', $aField['value']);
        }
    }

    protected function deliveryModeField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        MLMessage::gi()->addDebug(__FUNCTION__, $aField);
    }

    protected function deliveryModeTextField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        MLMessage::gi()->addDebug(__FUNCTION__, $aField);
    }
	
	protected function two_men_handlingField (&$aField) {
        $value = $this->getFirstValue($aField);

        // Allow empty
        if ($value === '' || $value === null) {
            $aField['value'] = '';
            return;
        }

        // Normalize comma to dot
        $normalized = str_replace(',', '.', $value);

        // Check if valid number
        if (is_numeric($normalized)) {
            $aField['value'] = $value;
        } else {
            // Invalid value → remove / reset / log as you want
            $aField['value'] = '';

            // Optional debug:
            // error_log("Invalid price value: " . $value);
        }
    }

	protected function installation_serviceField (&$aField) {
        $value = $this->getFirstValue($aField);

        // Allow empty
        if ($value === '' || $value === null) {
            $aField['value'] = '';
            return;
        }

        // Normalize comma to dot
        $normalized = str_replace(',', '.', $value);

        // Check if valid number
        if (is_numeric($normalized)) {
            $aField['value'] = $value;
        } else {
            // Invalid value → remove / reset / log as you want
            $aField['value'] = '';

            // Optional debug:
            // error_log("Invalid price value: " . $value);
        }
    }

	protected function removal_old_itemField (&$aField) {
        $value = $this->getFirstValue($aField);

        // Allow empty
        if ($value === '' || $value === null) {
            $aField['value'] = '';
            return;
        }

        // Normalize comma to dot
        $normalized = str_replace(',', '.', $value);

        // Check if valid number
        if (is_numeric($normalized)) {
            $aField['value'] = $value;
        } else {
            // Invalid value → remove / reset / log as you want
            $aField['value'] = '';

            // Optional debug:
            // error_log("Invalid price value: " . $value);
        }
    }

	protected function removal_packagingField (&$aField) {
        $value = $this->getFirstValue($aField);

        // Allow empty
        if ($value === '' || $value === null) {
            $aField['value'] = '';
            return;
        }

        // Normalize comma to dot
        $normalized = str_replace(',', '.', $value);

        // Check if valid number
        if (is_numeric($normalized)) {
            $aField['value'] = $value;
        } else {
            // Invalid value → remove / reset / log as you want
            $aField['value'] = '';

            // Optional debug:
            // error_log("Invalid price value: " . $value);
        }
    }
	protected function available_service_product_idsField (&$aField) {
		$aField['value'] = $this->getFirstValue($aField);
    }
	protected function logistics_providerField (&$aField) {
		$aField['value'] = $this->getFirstValue($aField);
    }
	protected function custom_tariffs_numberField (&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        if ($aField['value'] === null) {
            $aField['value'] = '';
        }
    }
	protected function return_shipping_costsField (&$aField) {
		$aField['value'] = $this->getFirstValue($aField);
MLMessage::gi()->addDebug( __FUNCTION__ , $aField);
    }

}
