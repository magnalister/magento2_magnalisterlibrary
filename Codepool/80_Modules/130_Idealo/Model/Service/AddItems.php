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

class ML_Idealo_Model_Service_AddItems extends ML_Modul_Model_Service_AddItems_Abstract {

    /**
     * Returns the default campaign parameter name.
     * Override in subclasses to change the default (e.g. 'campaignCode' for Shopware 6).
     *
     * @return string
     */
    protected function getDefaultCampaignParameterName() {
        return 'mlcampaign';
    }

    /**
     * Builds the campaign query string to append to a product URL.
     * Returns the query string including the correct separator (? or &),
     * or an empty string if no campaign link is configured.
     *
     * @param string $sUrl The product URL to which the campaign parameter will be appended.
     * @return string
     */
    public function getCampaignLink($sUrl = '') {
        $sCampaingLink = MLModule::gi()->getConfig('campaignlink');

        if (empty($sCampaingLink)) {
            return '';
        }

        $sCampaingParameterName = MLModule::gi()->getConfig('campaignparametername');
        if (empty($sCampaingParameterName)) {
            $sCampaingParameterName = $this->getDefaultCampaignParameterName();
        }

        $sSeparator = (strpos($sUrl, '?') !== false) ? '&' : '?';

        return $sSeparator.$sCampaingParameterName.'='.$sCampaingLink;
    }

    protected function getSubSystem() {
        return 'ComparisonShopping';
    }

    protected function getProductArray() {
        /* @var $oPrepareHelper ML_Idealo_Helper_Model_Table_Idealo_PrepareData */
        $oPrepareHelper = MLHelper::gi('Model_Table_idealo_PrepareData');
        $aMasterProducts = array();
        foreach ($this->oList->getList() as $oProduct) {
            /* @var $oProduct ML_Shop_Model_Product_Abstract */
            foreach ($this->oList->getVariants($oProduct) as $oVariant) {
                /* @var $oVariant ML_Shop_Model_Product_Abstract */
                if ($this->oList->isSelected($oVariant)) {
                    $aPrepareFields = array(
                        'ItemTitle' => array('optional' => array('active' => true)),
                        'SKU' => array('optional' => array('active' => true)),
                        'Description' => array('optional' => array('active' => true)),
                        'ShippingCostMethod' => array('optional' => array('active' => true)),
                        'ShippingCost' => array('optional' => array('active' => true)),
                        'ShippingTime' => array('optional' => array('active' => true)),
                        'PaymentMethod' => array('optional' => array('active' => true)),
                        'Image' => array('optional' => array('active' => true)),
                        'Price' => array('optional' => array('active' => true)),
                        'Quantity' => array('optional' => array('active' => true)),
                        'BasePrice' => array('optional' => array('active' => true)),
                        'BasePriceString' => array('optional' => array('active' => true)),
                        'ItemUrl' => array('optional' => array('active' => true)),
                        'Manufacturer' => array('optional' => array('active' => true)),
                        'ItemWeight' => array('optional' => array('active' => true)),
                        'ManufacturerPartNumber' => array('optional' => array('active' => true)),
                        'EAN' => array('optional' => array('active' => true)),
                        'MerchantCategory' => array('optional' => array('active' => true)),
                        'Deposit' => array('optional' => array('active' => true)),
                        // idealo item condition / specific condition. The 'realname' maps to the
                        // itemConditionType / itemCondition prepare columns, while the array key is
                        // the name expected by the API ("conditionType" / "condition").
                        'conditionType' => array('realname' => 'itemConditionType', 'optional' => array('active' => true)),
                        'condition' => array('realname' => 'itemCondition', 'optional' => array('active' => true)),
                        // idealo standard-feed columns, submitted on top level with the exact (case-sensitive)
                        // API name as the array key. The 'realname' maps to the camelCase prepare column.
                        'freeReturnDays' => array('optional' => array('active' => true)),
                        'eec_spectrum' => array('realname' => 'eecSpectrum', 'optional' => array('active' => true)),
                        'eec_efficiencyClass' => array('realname' => 'eecEfficiencyClass', 'optional' => array('active' => true)),
                        'eec_labelUrl' => array('realname' => 'eecLabelUrl', 'optional' => array('active' => true)),
                        'eec_dataSheetUrl' => array('realname' => 'eecDataSheetUrl', 'optional' => array('active' => true)),
                        'eec_version' => array('realname' => 'eecVersion', 'optional' => array('active' => true)),
                    );
                    $iVariantID = $oVariant->get('id');
                    $aMasterProducts[$iVariantID] = $oPrepareHelper
                        ->setPrepareList(null)
                        ->setProduct($oVariant)
                        ->getPrepareData($aPrepareFields, 'value');

                    // shipping-cost = itemWeight
                    if ($aMasterProducts[$iVariantID]['ShippingCostMethod'] === '__ml_weight') {
                        $aMasterProducts[$iVariantID]['ShippingCost'] = $aMasterProducts[$iVariantID]['ItemWeight'];
                    }
                    unset($aMasterProducts[$iVariantID]['ShippingCostMethod']);
                    if ($aMasterProducts[$iVariantID]['ShippingTime']['type'] === '__ml_lump') {
                        $aMasterProducts[$iVariantID]['ShippingTime'] = $aMasterProducts[$iVariantID]['ShippingTime']['value'];
                    } else {
                        $aMasterProducts[$iVariantID]['ShippingTime'] = $aMasterProducts[$iVariantID]['ShippingTime']['type'];
                    }

                    // campaign link (affiliate link), empty if not configured
                    $aMasterProducts[$iVariantID]['ItemUrl'] .= $this->getCampaignLink($aMasterProducts[$iVariantID]['ItemUrl']);

                    // Resolve Deposit composite to final value
                    if (isset($aMasterProducts[$iVariantID]['Deposit']) && is_array($aMasterProducts[$iVariantID]['Deposit'])) {
                        $aDeposit = $aMasterProducts[$iVariantID]['Deposit'];
                        if (isset($aDeposit['type']) && $aDeposit['type'] === 'freetext') {
                            $aMasterProducts[$iVariantID]['Deposit'] = isset($aDeposit['value']) ? $aDeposit['value'] : null;
                        } elseif (isset($aDeposit['type']) && $aDeposit['type'] !== '') {
                            $aMasterProducts[$iVariantID]['Deposit'] = $oVariant->getModulField($aDeposit['type']);
                        } else {
                            $aMasterProducts[$iVariantID]['Deposit'] = null;
                        }
                    }
                    // Validate and sanitize deposit
                    if (isset($aMasterProducts[$iVariantID]['Deposit']) && $aMasterProducts[$iVariantID]['Deposit'] !== null) {
                        $sDeposit = str_replace(',', '.', trim($aMasterProducts[$iVariantID]['Deposit']));
                        if (is_numeric($sDeposit) && (float)$sDeposit > 0) {
                            $aMasterProducts[$iVariantID]['Deposit'] = $sDeposit;
                        } else {
                            $aMasterProducts[$iVariantID]['Deposit'] = null;
                        }
                    }

                    // Send deposit as a top-level field (renamed from the 'Deposit' prepare column)
                    if (isset($aMasterProducts[$iVariantID]['Deposit']) && $aMasterProducts[$iVariantID]['Deposit'] !== null) {
                        $aMasterProducts[$iVariantID]['deposit'] = $aMasterProducts[$iVariantID]['Deposit'];
                    }
                    unset($aMasterProducts[$iVariantID]['Deposit']);

                    foreach ($aMasterProducts[$iVariantID] as $sKey => $mValue) {
                        if ($mValue === null) {
                            unset($aMasterProducts[$iVariantID][$sKey]);
                        }
                        if ($sKey === 'Image' && is_array($mValue)) {
                            $aImages = array();
                            foreach ($mValue as $sImage) {
                                try {
                                    $aImage = MLImage::gi()->resizeImage($sImage, 'products', 500, 500);
                                    $aImages[] = array('URL' => $aImage['url']);
                                } catch (Exception $ex) {
                                    // Happens if image doesn't exist.
                                }
                            }
                            $aMasterProducts[$iVariantID][$sKey] = $aImages;
                        }
                    }
                }
            }
        }
        return $aMasterProducts;
    }

    public function uploadItems() {
        return true;
    }
}
