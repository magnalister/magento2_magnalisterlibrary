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

MLFilesystem::gi()->loadClass('Modul_Helper_Model_Service_AttributesMatching');
class ML_Ebay_Helper_Model_Service_AttributesMatching extends ML_Modul_Helper_Model_Service_AttributesMatching {

    protected function findMatchingMPValueForExactShopValue($shopAttributeValue, $matchedAttributeValues)
    {
        if (empty($matchedAttributeValues) || !is_array($matchedAttributeValues)) {
            return '';
        }
        if(!is_array($shopAttributeValue)){
            if (empty($shopAttributeValue)) {
                $shopAttributeValue = array();
            } else {
                $shopAttributeValue = array($shopAttributeValue);
            }
        }
        $attributeValue = '';
        if (count($shopAttributeValue) > 1) {
            // if there is more than one attribute value set in the shop, make an array of attribute values
            $attributeValue = array();
        }

        foreach ($matchedAttributeValues as $value) {
            // A row whose marketplace value was cleared must not hide a later valid row
            if (!isset($value['Marketplace']) || !$this->hasMatchedMarketplaceKey($value['Marketplace'])) {
                continue;
            }
            // Shop side set back to "please choose" by an older React build: the old Value stayed
            if (isset($value['Shop']) && $this->hasClearedShopKey($value['Shop'])) {
                continue;
            }
            if (!is_array($value['Shop']['Value'])) {
                $aJson = $value['Shop']['Value'] !== null ? json_decode($value['Shop']['Value'], true) : null;
                if (is_array($aJson)) {
                    $value['Shop']['Value'] = $aJson;
                } else {
                    $value['Shop']['Value'] = array($value['Shop']['Value']);
                }
            }

            if (!is_array($shopAttributeValue)) {
                $shopAttributeValue = array($shopAttributeValue);
            }

            $missingShopValues = array_diff($value['Shop']['Value'], $shopAttributeValue);
            $missingMatchedValues = array_diff($shopAttributeValue, $value['Shop']['Value']);

            // In some cases shop attribute has like "&amp;" = "&" since this is the same try convert it during check
            $missingShopValues2 = array_diff(
                array_map("html_entity_decode", $value['Shop']['Value']),
                array_map("html_entity_decode", $shopAttributeValue)
            );
            $missingMatchedValues2 = array_diff(
                array_map("html_entity_decode", $shopAttributeValue),
                array_map("html_entity_decode", $value['Shop']['Value'])
            );

            if (count($shopAttributeValue) > 1) {
                // if there is more than one attribute value set in the shop, add values to the array
                foreach ($shopAttributeValue as $shopValue) {
                    if ($shopValue == $value['Shop']['Value'][0]) {
                        $mpValue = $this->getMatchedMarketplaceValue($value['Marketplace']);
                        // A custom entry without text adds nothing to the list
                        if ($mpValue !== '' || $value['Marketplace']['Key'] !== '__custom__') {
                            $attributeValue[] = $mpValue;
                        }
                    }
                }
            }

            if ((count($missingShopValues) === 0 && count($missingMatchedValues) === 0)
                || (count($missingShopValues2) === 0 && count($missingMatchedValues2) === 0)
            ) {
                if ($value['Marketplace']['Key'] === 'manual') {
                    $wordsInInfo = explode('-', $value['Marketplace']['Info']);
                    array_pop($wordsInInfo);
                    $attributeValue = trim(implode('-', $wordsInInfo));
                    break;
                }

                $attributeValue = $this->getMatchedMarketplaceValue($value['Marketplace']);
                break;
            }
        }

        if (empty($attributeValue)) {
            foreach ($matchedAttributeValues as $value) {
                if (1 == count($shopAttributeValue) && $shopAttributeValue[0] == $value['Shop']['Key']
                    && isset($value['Marketplace']) && $this->hasMatchedMarketplaceKey($value['Marketplace'])
                ) {
                    $attributeValue = $this->getMatchedMarketplaceValue($value['Marketplace']);

                    break;
                }
            }
        }

        // Last-resort case-insensitive Shop.Value fallback. Mirrors the base class fix for OTRS #607757
        // (auto-filled matching list collapses cases via SQL DISTINCT, but the actual product value is read
        // case-preserved). Runs only for single scalar shop values; the existing Shop.Key path above takes
        // precedence so eBay's primary semantics are not affected.
        if (empty($attributeValue) && count($shopAttributeValue) === 1) {
            $attributeValue = $this->findMatchingMPValueForExactShopValueCaseInsensitive(
                $shopAttributeValue[0],
                $matchedAttributeValues
            );
        }

        return $attributeValue;
    }
}
