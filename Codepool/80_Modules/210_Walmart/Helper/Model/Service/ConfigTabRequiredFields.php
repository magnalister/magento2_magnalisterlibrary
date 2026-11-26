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

/**
 * Finds the required config fields of one config tab that are empty or
 * invalid. A tab saved with such a field keeps the merchant on that tab, where
 * the field is named, instead of moving on to the next tab (or, after the last
 * tab, to the Account tab) without a word.
 */
class ML_Walmart_Helper_Model_Service_ConfigTabRequiredFields {

    /**
     * @param array    $aFormArray    the tab's getFormArray('aForm'): fieldsets with 'fields',
     *                                a field has 'name' and may have 'subfields'
     * @param string[] $aRequiredKeys config keys the module needs
     * @param callable $isValid       function(string $sKey): bool
     * @return string[] required keys of this tab that are empty or invalid, in form order
     */
    public function missingKeys(array $aFormArray, array $aRequiredKeys, $isValid) {
        $aMissing = array();
        foreach ($this->fieldNames($aFormArray) as $sName) {
            if (in_array($sName, $aRequiredKeys, true) && !call_user_func($isValid, $sName)) {
                $aMissing[] = $sName;
            }
        }
        return $aMissing;
    }

    /**
     * @param array $aFormArray
     * @return string[]
     */
    private function fieldNames(array $aFormArray) {
        $aNames = array();
        foreach ($aFormArray as $aFieldSet) {
            if (!isset($aFieldSet['fields']) || !is_array($aFieldSet['fields'])) {
                continue;
            }
            foreach ($aFieldSet['fields'] as $aField) {
                if (isset($aField['name'])) {
                    $aNames[] = $aField['name'];
                }
                if (isset($aField['subfields']) && is_array($aField['subfields'])) {
                    foreach ($aField['subfields'] as $aSubfield) {
                        if (is_array($aSubfield) && isset($aSubfield['name'])) {
                            $aNames[] = $aSubfield['name'];
                        }
                    }
                }
            }
        }
        return array_values(array_unique($aNames));
    }
}
