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

MLFilesystem::gi()->loadClass('Modul_Helper_Model_Service_AttributesMatching');

class ML_TEMU_Helper_Model_Service_AttributesMatching extends ML_Modul_Helper_Model_Service_AttributesMatching {

    private function isMultipleAllowed($matchedAttribute) {
        if (empty($matchedAttribute['CategoryId'])) {
            return false;
        }

        $attributes = array();
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetCategoryDetails',
                'DATA' => array(
                    'CategoryID' => $matchedAttribute['CategoryId']
                )
            ), 60);

            if ($aResponse['STATUS'] == 'SUCCESS' && isset($aResponse['DATA']) && is_array($aResponse['DATA'])) {
                $attributes = $aResponse['DATA']['attributes'];
            }
        } catch (MagnaException $e) {
        }

        $attributeFieldName = hex2bin($matchedAttribute['MPCode']);
        return !empty($attributes[$attributeFieldName]['multiValue']);
    }

    protected function convertMatchedAttributeValue($matchedAttribute, $attributeValue) {
        if (    !empty($attributeValue)
            && is_array($attributeValue)
            && $this->matchedMPAttributeIsText($matchedAttribute)
            && !$this->isMultipleAllowed($matchedAttribute)
        ) {
            $attributeValue = join(', ', $attributeValue);
        }

        return $attributeValue;
    }

    /**
     * Preserve an explicit value matching for select attributes.
     *
     * UseShopValues (the base fillAttributesShopValuesDirectly) rewrites the value
     * list to a raw shop-value passthrough (Marketplace.Key = shop value name). That
     * is only meaningful for free-text marketplace attributes; a Temu `select`
     * attribute must resolve to a marketplace value id (vid). When the stored
     * matching already carries an explicit shop→marketplace mapping (each row has a
     * Marketplace.Key), overwriting it with the passthrough would submit the shop
     * value (e.g. "Edelstahl") instead of the mapped vid (e.g. "2171"). Keep the
     * mapping in that case so the resolution returns the vid.
     *
     * @param array  $attribute
     * @param string $suffix
     * @return array
     */
    protected function fillAttributesShopValuesDirectly($attribute, $suffix) {
        if (isset($attribute['DataType']) && $attribute['DataType'] === 'select'
            && !empty($attribute['Values']) && is_array($attribute['Values'])) {
            foreach ($attribute['Values'] as $aRow) {
                if (is_array($aRow) && isset($aRow['Marketplace']['Key'])
                    && $aRow['Marketplace']['Key'] !== '') {
                    return $attribute['Values'];
                }
            }
        }

        return parent::fillAttributesShopValuesDirectly($attribute, $suffix);
    }
}
