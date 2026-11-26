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

class ML_Check24_Model_Service_AddItems extends ML_Modul_Model_Service_AddItems_Abstract {

    protected function uploadItems() {
        $aRequest = array(
            'ACTION' => 'UploadItems',
            'SUBSYSTEM' => $this->oModul->getMarketPlaceName(),
            'MARKETPLACEID' => $this->oModul->getMarketPlaceId(),
        );
        try {
            if (!MLSetting::gi()->get('blDryAddItems')) {
                $aResponse = MagnaConnector::gi()->submitRequest($aRequest);
                if (isset($aResponse['ERRORS'])) {
                    foreach ($aResponse['ERRORS'] as $aError) {
                        $sMessage = (isset($aError['SUBSYSTEM']) ? $aError['SUBSYSTEM'].' : ' : '').(isset($aError['ERRORDATA']) && isset($aError['ERRORDATA']['SKU']) ? ' Item SKU ( '.$aError['ERRORDATA']['SKU'].' ) ' : '').$aError['ERRORMESSAGE'];
                        MLMessage::gi()->addWarn($sMessage, '', false);
                        MLErrorLog::gi()->addApiError($aError);
                    }
                }
                $this->additionalErrorManagement($aResponse);
            }
        } catch (MagnaException $oEx) {
            $this->handleException($oEx);
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }

        MLMessage::gi()->addDebug('Api Response: upload', json_indent(json_encode((isset($aResponse) && !empty($aResponse)) ? $aResponse : $aRequest)));
        if (isset($oEx)) {
            throw $oEx;
        } else {
            $aStatistic = $this->oList->getStatistic();
            if ($aStatistic['iCountPerPage'] != $aStatistic['iCountTotal']) {
                throw new Exception('list not finished');
            }
        }
    }
    protected function getFieldDefiedMasterShouldFromPrepare() {
        return array(
            'MarketplaceAttributes'=>array('optional' => array('active' => true)),
        );
    }
    protected function getProductArray() {

        $oHelperCheck24 = MLHelper::gi('Model_Table_Check24_PrepareData');
        /* @var $oHelperCheck24 ML_Check24_Helper_Model_Table_Check24_PrepareData */
        //$attributeMatchingAttributesAndValue= $oHelperCheck24->marketplaceAttributesField();

        $oHelper = MLHelper::gi('Model_Service_Product');
        $aMasterProducts = array();
        foreach ($this->oList->getList() as $oProduct) {
            $sParentSku = $oProduct->getMarketPlaceSku();
            foreach ($this->oList->getVariants($oProduct) as $oVariant) {
                if ($this->oList->isSelected($oVariant)) {
                    $this->UpdateShopVariationProductPrepareByOldData($oVariant);
                    $oHelper->resetData();
                    $aMasterProducts[$oVariant->get('id')] = $oHelper->setVariant($oVariant)->getData();
                    $aMasterProducts[$oVariant->get('id')]['MasterSKU'] = $sParentSku;
                    $aMasterProducts[$oVariant->get('id')]['MarketplaceAttributes']= $oHelperCheck24->marketplaceAttributesFieldUploadItem($oVariant);
                }
            }
        }

        return $aMasterProducts;
    }
    public function UpdateShopVariationProductPrepareByOldData($oVariant)
    {
        $shopVariations = MLDatabase::factory('check24_prepare')
            ->set('products_id', $oVariant->get('id'))
            ->get('ShopVariation');
        $data = MLDatabase::factory('check24_prepare')
            ->set('products_id', $oVariant->get('id'));
        if(isset($shopVariations) ) if (!is_array($shopVariations) ) {
            if (!empty($data->get('Marke'))) {
                $variationShopGenerator = array();
                $variationShopGenerator['brand'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "GPSR - Brand",
                    'AttributeId' => "brand",
                    'Values' => $data->get('Marke'),
                    "Error" => false
                );
                $variationShopGenerator['manufacturer_name'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "GPSR - Manufacturer Name",
                    'AttributeId' => 'manufacturer_name',
                    'Values' => $data->get('Hersteller_Name'),
                    "Error" => false
                );
                $variationShopGenerator['manufacturer_street'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "GPSR - Manufacturer Street Address",
                    'AttributeId' => "manufacturer_street",
                    'Values' => $data->get('Hersteller_Strasse_Hausnummer'),
                    "Error" => false
                );
                $variationShopGenerator['manufacturer_postcode'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "GPSR - Manufacturer Zip Code",
                    'AttributeId' => "manufacturer_postcode",
                    'Values' => $data->get('Hersteller_PLZ'),
                    "Error" => false
                );
                $variationShopGenerator['manufacturer_city'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "GPSR - Manufacturer City",
                    'AttributeId' => "manufacturer_city",
                    'Values' => $data->get('Hersteller_Stadt'),
                    "Error" => false
                );
                $variationShopGenerator['manufacturer_country'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "Manufacturer State",
                    'AttributeId' => "manufacturer_country",
                    'Values' => $data->get('Hersteller_Land'),
                    "Error" => false
                );
                $variationShopGenerator['manufacturer_email'] = array(
                    'Code' => "freetext",
                    'Kind' => "FreeText",
                    'Required' => true,
                    'DataType' => "text",
                    'AttributeName' => "GPSR - Manufacturer E-Mail",
                    'AttributeId' => "manufacturer_email",
                    'Values' => $data->get('Hersteller_Email'),
                    "Error" => false
                );
                if ($data->get('Hersteller_Telefonnummer') !== null) {
                    $variationShopGenerator['manufacturer_phone_number'] = array(
                        'Code' => "freetext",
                        'Kind' => "FreeText",
                        'Required' => true,
                        'DataType' => "text",
                        'AttributeName' => "GPSR - Manufacturer Phone",
                        'AttributeId' => "manufacturer_phone_number",
                        'Values' => $data->get('Hersteller_Telefonnummer'),
                        "Error" => false
                    );
                }
                MLDatabase::factory('check24_prepare')
                    ->set('products_id', $oVariant->get('id'))
                    ->set('ShopVariation', json_encode($variationShopGenerator))->save();
            }
        }
    }
    /**
     * Skip quantity check during validation mode (prepare verification).
     * Stock is irrelevant for data validation - it only matters during actual upload.
     * @return boolean
     */
    protected function checkQuantity() {
        if ($this->sAction === 'VerifyAddItems') {
            return !empty($this->aData);
        }
        return parent::checkQuantity();
    }

    public function setValidationMode($blValidation) {
        $this->sAction = $blValidation ? 'VerifyAddItems' : 'AddItems';
        return $this;
    }

    /**
     * Overridden method, because of asynchronous upload concept,
     * since cron will fire the action for product upload to MP, method uploadItems is not needed.
     *
     * @return $this
     * @throws Exception
     */
    public function execute() {
        $this->addItems();
        return $this;
    }

}
