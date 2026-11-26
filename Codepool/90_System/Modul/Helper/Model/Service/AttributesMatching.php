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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
class ML_Modul_Helper_Model_Service_AttributesMatching
{
    public function isMultiSelectType($type)
    {
        return in_array(strtolower($type), array('multiselect', 'multiselectandtext'), true);
    }

    /**
     * Converts attribute matching configuration and product data values into array of MP attribute name and value pairs using
     * $product as concrete shop values repository and $defaultValuesProduct for values that are not found in $product.
     * Can be useful for master/variant products where some of matched attributes values are defined on master product and variant
     * product holds only specifics that vary
     *
     * @param array $attributeMatching Matching attribute configurations from AM
     * @param ML_Shop_Model_Product_Abstract $product Product with concrete values for attributes
     * @param ML_Shop_Model_Product_Abstract $defaultValuesProduct Values from this product instance will be used when $product
     * instance value is empty
     * @param array $filterBy Array of shop codes to include in result set
     *
     * @return array Key value pairs of matched MP attribute name and its value
     * @throws Exception
     */
    public function mergeConvertedMatchingToNameValue($attributeMatching, $product, $defaultValuesProduct, $filterBy = array())
    {
        return array_replace(
            $this->convertSingleProductMatchingToNameValue($attributeMatching, $defaultValuesProduct, $filterBy),
            $this->convertSingleProductMatchingToNameValue($attributeMatching, $product, $filterBy)
        );
    }
    static $convertSingleProductMatchingToNameValueCache = array();
    private $shopAttributeValueTemplate = array(
        'Shop' => array(
            'Key' => null,
            'Value' => null,
        ),
        'Marketplace' => array(
            'Key' => null,
            'Value' => null,
            'Info' => null,
        )
    );
    /**
     * Converts attribute matching configuration and product data values into array of MP attribute name and value pairs
     *
     * E. g.
     * Convert stored matched attribute in prepare table like
     *  {
     *      "manufacturer": {
     *          "Code": "p_vendor",
     *          "Kind": "Matching",
     *          "Required": true,
     *          "DataType": "Select",
     *          "AttributeName": "Marque",
     *          "Values": {
     *              "1": {
     *                  "Shop": {
     *                      "Key": "vendor_0",
     *                      "Value": "ACES INFINITY"
     *                  },
     *                  "Marketplace": {
     *                      "Key": "Aces Infinity",
     *                      "Value": "Aces Infinity",
     *                      "Info": "Aces Infinity - (assinged automatically)"
     *                  }
     *              }
     *          },
     *          "Error": false
     *      },
     *      "shoesType": {
     *          "Code": "attribute_value",
     *          "Kind": "Matching",
     *          "Required": true,
     *          "DataType": "Select",
     *          "AttributeName": "Type de chaussure",
     *          "Values": "Bottes",
     *          "Error": false
     *      },
     *      "color": {
     *          "Code": "c_Style",
     *          "Kind": "Matching",
     *          "Required": true,
     *          "DataType": "Select",
     *          "AttributeName": "Couleur",
     *          "Values": {
     *              "1": {
     *                  "Shop": {
     *                      "Key": "Style_Women's-Beige",
     *                      "Value": "Women's-Beige"
     *                  },
     *                  "Marketplace": {
     *                      "Key": "Beige",
     *                      "Value": "Beige",
     *                      "Info": "Beige - (assinged automatically)"
     *                  }
     *              },
     *              "2": {
     *                  "Shop": {
     *                      "Key": "Style_Women's-Red",
     *                      "Value": "Women's-Red"
     *                  },
     *                  "Marketplace": {
     *                      "Key": "Rouge",
     *                      "Value": "Rouge",
     *                      "Info": "Rouge - (assinged automatically)"
     *                  }
     *              },
     *              ...
     *          }
     *      }
     *  }
     *
     * to attribute matching that we should send to API
     *
     * {
     *     "manufacturer": "Aces Infinity",
     *     "shoesType": "Bottes",
     *     "color": "Multicolore",
     *     ...
     * }
     * @param array $attributeMatching Matching attribute configurations from AM
     * @param ML_Shop_Model_Product_Abstract $product Product with concrete values for attributes
     * @param array $filterBy Array of shop codes to include in result set
     *
     * @return array Key value pairs of matched MP attribute name and its value
     * @throws Exception
     */
    public function convertSingleProductMatchingToNameValue($attributeMatching, $product, $filterBy = array()) {
        if (empty($attributeMatching) || !is_array($attributeMatching)) {
            return array();
        }
        $cacheKey = md5(json_encode(array_keys($attributeMatching)).'__'.$product->get('MarketplaceIdentId').'__'.json_encode($filterBy));
        if(!isset(self::$convertSingleProductMatchingToNameValueCache[$cacheKey])) {
            $suffix = MLI18n::gi()->get('attributes_matching_type_auto_matched');
            $attributes = array();

            foreach ($attributeMatching as $mpCode => $attribute) {

                // Set mpCode to attribute artificially because some MP might want to override any of methods from this class and
                // attribute definition is not saved with mpCode in it, only way to get this info is with this key here in this loop
                $attribute['MPCode'] = $mpCode;

                if (!empty($filterBy) && !in_array($attribute['Code'], $filterBy)) {
                    //MLMessage::gi()->addDebug($mpCode.'--'.__LINE__.'__filter:'.microtime(true),);
                    continue;
                }
                if ($this->shouldUseShopValues($attribute)) {
                    //MLMessage::gi()->addDebug($mpCode.'--'.__LINE__.'__UseShopValues:'.microtime(true), array($attribute));
                    $attribute['Values'] = $this->fillAttributesShopValuesDirectly($attribute, $suffix);
                }

                if (!isset($attribute['Values']) || $this->valueIsEmpty($attribute['Values'])) {
                    //MLMessage::gi()->addDebug($mpCode.'--'.__LINE__.'__ValueIsEmpty:'.microtime(true), array($attribute));
                    continue;
                }

                $attributeValue = $attribute['Values'];
                //MLMessage::gi()->addDebug($mpCode.'--'.__LINE__.':'.microtime(true), array($attributeValue));
                if (!$this->attributeMatchedValueIsLiteral($attribute)) {
                    $attributeValue = $this->findMatchingAttributeValue(
                        $this->getShopAttributeForMatching($attribute, $product),
                        $attribute
                    );
                    //MLMessage::gi()->addDebug($mpCode.'--'.__LINE__.':'.microtime(true), array($attributeValue));
                }

                $attributeValue = $this->applyDateFormat($attributeValue, $attribute);
                $attributeValue = $this->shapeNumericValue($attribute, $attributeValue);

                if (!$this->valueIsEmpty($attributeValue)) {
                    //MLMessage::gi()->addDebug($mpCode.'--'.__LINE__.':'.microtime(true), array());
                    $attributeName = $this->stringStartsWith($mpCode, 'additional_attribute') ? $attribute['AttributeName'] : $mpCode;
                    $attributes = $this->convertSingleProductMatchingToNameValueManipulate($product, $attributes, $mpCode, $attribute, $attributeName, $attributeValue);
                }

            }
            //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($attributes));
            self::$convertSingleProductMatchingToNameValueCache[$cacheKey]= $attributes;
        }
        return self::$convertSingleProductMatchingToNameValueCache[$cacheKey];
    }

    /**
     * Resolves, per matched attribute, the value upload would send for one product.
     *
     * Runs the same conversion as upload, so marketplace overrides apply. An empty variant
     * value falls back to the master product, as the variation uploads do.
     *
     * @param array $attributeMatching Matching in the stored format, keyed by marketplace attribute code
     * @param ML_Shop_Model_Product_Abstract $product
     * @param ML_Shop_Model_Product_Abstract|null $masterProduct
     * @return array Per attribute code: 'state' (matched|ownValue|productEmpty|unmatched|notMatched),
     *               'value' (what is sent) and 'shopValue' (the product's raw shop value)
     */
    public function previewSingleProductMatching($attributeMatching, $product, $masterProduct = null) {
        $preview = array();
        if (!is_array($attributeMatching)) {
            return $preview;
        }
        foreach ($attributeMatching as $mpCode => $attribute) {
            if (!is_array($attribute)) {
                continue;
            }
            $attribute += array('Code' => '', 'Kind' => 'Matching', 'Values' => null);
            $single = array($mpCode => $attribute);

            // The conversion cache is keyed by attribute codes only, not by the matching itself.
            self::$convertSingleProductMatchingToNameValueCache = array();
            $converted = $masterProduct === null
                ? $this->convertSingleProductMatchingToNameValue($single, $product)
                : $this->mergeConvertedMatchingToNameValue($single, $product, $masterProduct);
            $value = $this->previewDisplayValue($converted);

            if (trim($value) !== '') {
                $state = $this->attributeMatchedValueIsLiteral($attribute) ? 'ownValue' : 'matched';
                $preview[$mpCode] = array('state' => $state, 'value' => $value, 'shopValue' => '');
                continue;
            }

            // A chosen shop attribute without value rows still sends nothing; say why.
            $isMatched = $attribute['Code'] !== '' && !$this->attributeMatchedValueIsLiteral($attribute);
            if (!$isMatched) {
                $preview[$mpCode] = array('state' => 'notMatched', 'value' => '', 'shopValue' => '');
                continue;
            }

            $shopValue = $this->previewShopValue($attribute, $product);
            if (trim($shopValue) === '' && $masterProduct !== null) {
                $shopValue = $this->previewShopValue($attribute, $masterProduct);
            }
            $preview[$mpCode] = array(
                'state' => trim($shopValue) === '' ? 'productEmpty' : 'unmatched',
                'value' => '',
                'shopValue' => $shopValue,
            );
        }
        self::$convertSingleProductMatchingToNameValueCache = array();

        return $preview;
    }

    /**
     * @param array $attribute
     * @param ML_Shop_Model_Product_Abstract $product
     * @return string The product's shop value for the matched shop attribute, '' when it has none
     */
    protected function previewShopValue($attribute, $product) {
        $shopAttribute = $this->getShopAttributeForMatching($attribute, $product);
        if (!is_array($shopAttribute) || !isset($shopAttribute['value'])) {
            return '';
        }
        return $this->joinPreviewValue($shopAttribute['value']);
    }

    /**
     * Text the preview shows for one converted attribute: the value the merchant recognises,
     * not the upload structure around it. Marketplaces that upload a structure override it.
     *
     * @param mixed $converted Result of the upload conversion for one attribute
     * @return string
     */
    protected function previewDisplayValue($converted) {
        return $this->joinPreviewValue($converted);
    }

    /**
     * Flattens a converted value, which can be nested for some marketplaces, into display text.
     * Leading and trailing spaces stay: they are sent as well, so the preview must show them.
     *
     * @param mixed $value
     * @return string
     */
    protected function joinPreviewValue($value) {
        if (!is_array($value)) {
            return $value === null || is_bool($value) ? '' : (string)$value;
        }
        $parts = array();
        foreach ($value as $part) {
            $part = $this->joinPreviewValue($part);
            if (trim($part) !== '') {
                $parts[] = $part;
            }
        }
        return implode(', ', $parts);
    }

    /**
     * Returns the shop attribute configuration together with the value of the given product.
     * Override this method if a marketplace needs to read the shop value differently (e.g. all values of a property).
     *
     * @param array $matchedAttribute AM matching configuration for attribute
     * @param ML_Shop_Model_Product_Abstract $product Product with concrete values for attributes
     *
     * @return array Shop attribute configuration with value for attribute in shop
     */
    protected function getShopAttributeForMatching($matchedAttribute, $product) {
        return MLFormHelper::getShopInstance()->getFlatShopAttributesForMatching($matchedAttribute['Code'], $product);
    }

    /**
     * Based on AM matching configuration for attribute and shop attribute value, locates matched MP value and returns it.
     * Empty string will be returned  when no matching is found
     *
     * @param array $shopAttribute Shop attribute configuration with value for attribute in shop
     * @param array $matchedAttribute AM matching configuration for attribute
     *
     * @return array|mixed|string Matched MP attribute value for specific shop attribute value.
     */
    protected function findMatchingAttributeValue($shopAttribute, $matchedAttribute){
        //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($shopAttribute,$matchedAttribute));
        if (!isset($shopAttribute['value'])) {
            return '';
        }

        // For shop text attributes take directly shop value, for other go through matched values and find matched value
        $class = MLFormHelper::getShopInstance();
        if (!$this->valueIsEmpty($shopAttribute['value']) && ($shopAttribute['type'] === $class::Shop_Attribute_Type_Key_Text)) {
            return $shopAttribute['value'];
        }
        //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($shopAttribute, $matchedAttribute));
        $attributeValue = $this->findMatchingMPValue($shopAttribute, $matchedAttribute);
        //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($attributeValue));

        $mReturn = $this->convertMatchedAttributeValue($matchedAttribute, $attributeValue);
        //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($mReturn));
        return $mReturn;
    }

    /**
     * Locates matched MP value for all select shop attribute types. Empty string will be returned  when no matching is found
     *
     * @param array $shopAttribute Shop attribute configuration with value for attribute in shop
     * @param array $matchedAttribute AM matching configuration for attribute
     *
     * @return array|mixed|string Matched MP attribute value for specific shop attribute value.
     */
    protected function findMatchingMPValue($shopAttribute, $matchedAttribute)
    {
        $attributeValue = $this->findMatchingMPValueForExactShopValue($shopAttribute['value'], $matchedAttribute['Values']);
        //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($attributeValue,$shopAttribute['value'],$matchedAttribute['Values']));
        // Try to match shop values one by one if full combination is not matched and matching is MP text -> Shop multiSelect
        if ($this->valueIsEmpty($attributeValue) && $this->matchedMPAttributeIsText($matchedAttribute) &&
            in_array(strtolower($shopAttribute['type']), array('multiselect', 'multiselectandtext')) &&
            !empty($shopAttribute['value']) && is_array($shopAttribute['value'])
        ) {
            $matchedMpValues = array();
            foreach ($shopAttribute['value'] as $shopValue) {
                $mpValue = $this->findMatchingMPValueForExactShopValue($shopValue, $matchedAttribute['Values']);
                // If matching MP value is not found, break loop and consider whole value as unmatched
                if ($this->valueIsEmpty($mpValue)) {
                    break;
                }

                $matchedMpValues[] = $mpValue;
            }

            // If all individual shop values are matched, compose MP value out of matched MP values
            if (count($matchedMpValues) === count($shopAttribute['value'])) {
                $attributeValue = $matchedMpValues;
            }
        }

        // Case-insensitive fallback. Recovers matches when the auto-filled shop matching list collapsed
        // case via SQL DISTINCT (e.g. Shopify vendor "Profino" in matching vs actual product value "PROFINO").
        // Scoped tightly: runs only when the exact and multi-select paths above produced no match,
        // and only for non-empty scalar shop values matched against non-text marketplace attributes.
        if ($this->valueIsEmpty($attributeValue)
            && !empty($shopAttribute['value'])
            && !is_array($shopAttribute['value'])
            && !$this->matchedMPAttributeIsText($matchedAttribute)
        ) {
            $attributeValue = $this->findMatchingMPValueForExactShopValueCaseInsensitive(
                $shopAttribute['value'],
                $matchedAttribute['Values']
            );
        }

        return $attributeValue;
    }

    /**
     * Goes through matched attribute values configuration and tries to locate matched MP value based on shop value(s)
     *
     * @param mixed|array|string $shopAttributeValue Attribute value from shop (multi select value is array)
     * @param array $matchedAttributeValues Shop to MP value mappings from AM
     *
     * @return mixed|string Matched MP attribute value for specific shop attribute value.
     */
    protected function findMatchingMPValueForExactShopValue($shopAttributeValue, $matchedAttributeValues)
    {
        if (empty($matchedAttributeValues) || !is_array($matchedAttributeValues)) {
            return '';
        }

        $attributeValue = '';
        foreach ($matchedAttributeValues as $value) {
            // Skip if value is not an array or doesn't have expected structure
            if (!is_array($value) || !isset($value['Shop']) || !is_array($value['Shop']) || !isset($value['Shop']['Value'])) {
                continue;
            }

            // A row without shop value (shop side set to "please choose", or only the marketplace
            // side chosen) must not match products that have no value for the attribute
            if ($value['Shop']['Value'] === '') {
                continue;
            }

            // Shop side set back to "please choose" by an older React build: the old Value stayed
            if ($this->hasClearedShopKey($value['Shop'])) {
                continue;
            }

            if (!is_array($value['Shop']['Value'])) {
                $aJson = json_decode($value['Shop']['Value'], true);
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

            if ((count($missingShopValues) === 0 && count($missingMatchedValues) === 0)
                || (count($missingShopValues2) === 0 && count($missingMatchedValues2) === 0)
            ) {
                // Check if Marketplace key exists and is an array
                if (!isset($value['Marketplace']) || !is_array($value['Marketplace'])) {
                    continue;
                }

                // A row whose marketplace value was cleared must not hide a later valid row
                if (!$this->hasMatchedMarketplaceKey($value['Marketplace'])) {
                    continue;
                }

                if ($this->marketplaceSpecific($value['Marketplace']) !== null) {
                    $attributeValue = $this->marketplaceSpecific($value['Marketplace']);
                    break;
                }
                if ($value['Marketplace']['Key'] === 'manual') {
                    if (isset($value['Marketplace']['Info'])) {
                        $wordsInInfo = explode('-', $value['Marketplace']['Info']);
                        array_pop($wordsInInfo);
                        $attributeValue = trim(implode('-', $wordsInInfo));
                        break;
                    }
                }

                $attributeValue = $this->getMatchedMarketplaceValue($value['Marketplace']);
                break;
            }
        }

        //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array($value['Shop']['Value'], $shopAttributeValue,$shopAttributeValue, $value['Shop']['Value'], $attributeValue,$matchedAttributeValues,$shopAttributeValue));
        return $attributeValue;
    }

    /**
     * Last-resort case-insensitive variant of findMatchingMPValueForExactShopValue. Used as a guarded
     * fallback from findMatchingMPValue when the exact-match lookup returned empty and the matched MP
     * attribute is not a free-text type. Compares values folded with mb_strtolower(html_entity_decode(...)).
     *
     * @param mixed|array|string $shopAttributeValue
     * @param array $matchedAttributeValues
     *
     * @return mixed|string Matched MP attribute value, or empty string when no case-folded match is found.
     */
    protected function findMatchingMPValueForExactShopValueCaseInsensitive($shopAttributeValue, $matchedAttributeValues)
    {
        if (empty($matchedAttributeValues) || !is_array($matchedAttributeValues)) {
            return '';
        }

        $fold = static function ($v) {
            $decoded = html_entity_decode((string)$v);
            return function_exists('mb_strtolower')
                ? mb_strtolower($decoded, 'UTF-8')
                : strtolower($decoded);
        };

        if (!is_array($shopAttributeValue)) {
            $shopAttributeValue = array($shopAttributeValue);
        }
        $foldedShop = array_map($fold, $shopAttributeValue);

        foreach ($matchedAttributeValues as $value) {
            if (!is_array($value) || !isset($value['Shop']) || !is_array($value['Shop']) || !isset($value['Shop']['Value'])) {
                continue;
            }

            // Shop side set back to "please choose" by an older React build: the old Value stayed
            if ($this->hasClearedShopKey($value['Shop'])) {
                continue;
            }

            if (!is_array($value['Shop']['Value'])) {
                $aJson = json_decode($value['Shop']['Value'], true);
                $value['Shop']['Value'] = is_array($aJson) ? $aJson : array($value['Shop']['Value']);
            }
            $foldedMatched = array_map($fold, $value['Shop']['Value']);

            if (count(array_diff($foldedMatched, $foldedShop)) !== 0
                || count(array_diff($foldedShop, $foldedMatched)) !== 0
            ) {
                continue;
            }

            if (!isset($value['Marketplace']) || !is_array($value['Marketplace'])) {
                continue;
            }

            // A row whose marketplace value was cleared must not hide a later valid row
            if (!$this->hasMatchedMarketplaceKey($value['Marketplace'])) {
                continue;
            }

            if ($this->marketplaceSpecific($value['Marketplace']) !== null) {
                return $this->marketplaceSpecific($value['Marketplace']);
            }

            if ($value['Marketplace']['Key'] === 'manual' && isset($value['Marketplace']['Info'])) {
                $wordsInInfo = explode('-', $value['Marketplace']['Info']);
                array_pop($wordsInInfo);
                return trim(implode('-', $wordsInInfo));
            }

            return $this->getMatchedMarketplaceValue($value['Marketplace']);
        }

        return '';
    }

    /**
     * Whether the shop values replace the value matching of this attribute.
     *
     * The form offers the "use shop values" checkbox only for text-type attributes. On any other
     * type the flag is a leftover from before the marketplace changed the attribute's type; the
     * form hides it and shows the matching table, so a table the merchant filled in wins.
     *
     * @param array $attribute AM matching configuration for attribute
     * @return bool
     */
    protected function shouldUseShopValues($attribute)
    {
        if (empty($attribute['UseShopValues'])) {
            return false;
        }
        $checkboxIsOffered = empty($attribute['DataType']) || stripos($attribute['DataType'], 'text') !== false;

        return $checkboxIsOffered || empty($attribute['Values']);
    }

    protected function stringStartsWith($haystack, $needle)
    {
        return strpos($haystack, $needle) === 0;
    }

    /**
     * Checks if value is considered as empty value by AM
     *
     * @param mixed $attributeValue Value to check
     *
     * @return bool <b>TRUE</b> if attribute value is empty; otherwise, <b>FALSE</b>
     */
    protected function valueIsEmpty($attributeValue)
    {
        return ($attributeValue === null) || ($attributeValue === '');
    }

    public function attributeMatchedValueIsLiteral($attribute)
    {
        return in_array($attribute['Code'], array('freetext', 'attribute_value'));
    }

    protected function matchedMPAttributeIsText($matchedAttribute)
    {
        $mpAttributeIsText = $matchedAttribute['Kind'] === 'FreeText';
        if (!empty($matchedAttribute['DataType'])) {
            $class = MLFormHelper::getShopInstance();
            $mpAttributeIsText = $matchedAttribute['DataType'] === $class::Shop_Attribute_Type_Key_Text;
        }

        return $mpAttributeIsText;
    }

    /**
     * Joins multiple values into single string value using ', ' as a separator if matched MP attribute is text type and
     * attribute value is multiple (array of values). Override this method if needed for specific MP.
     *
     * @param array $matchedAttribute AM matching configuration for attribute
     * @param mixed|array|string $attributeValue Matched shop attribute value
     *
     * @return mixed|array|string Converted and MP adjusted attribute value
     */
    protected function convertMatchedAttributeValue($matchedAttribute, $attributeValue) {
        if (!empty($attributeValue) && is_array($attributeValue) && $this->matchedMPAttributeIsText($matchedAttribute)) {
            $attributeValue = join(', ', $attributeValue);
        }

        return $attributeValue;
    }

    /**
     * Shapes the value by the stored numeric value option, per ";"-separated part: 'number' keeps the first number of
     * each part, 'drop' keeps only the parts that are a plain number. A value with no part left returns null (omit);
     * any other option returns the value unchanged.
     */
    protected function shapeNumericValue($matchedAttribute, $attributeValue) {
        $option = isset($matchedAttribute['NumericValue']) ? $matchedAttribute['NumericValue'] : 'raw';
        if ($option !== 'number' && $option !== 'drop') {
            return $attributeValue;
        }

        $isList = is_array($attributeValue);
        $parts = $isList ? $attributeValue : explode(';', (string)$attributeValue);
        $kept = array();
        foreach ($parts as $part) {
            if (!is_scalar($part)) {
                continue;
            }
            if ($option === 'drop') {
                if (preg_match('/^\s*-?\d+(?:[.,]\d+)?\s*$/', (string)$part)) {
                    $kept[] = $part;
                }
            } elseif (preg_match('/-?\d+(?:[.,]\d+)?/', (string)$part, $match)) {
                $kept[] = str_replace(',', '.', $match[0]);
            }
        }
        if (empty($kept)) {
            return null;
        }
        return $isList ? $kept : implode(';', $kept);
    }

    protected function convertSingleProductMatchingToNameValueManipulate($product, $attributesToUpload, $marketplaceAttributeCode, $attributeData, $attributeName, $attributeValue) {
        $attributesToUpload[$attributeName] = $attributeValue;
        return $attributesToUpload;
    }

    protected function marketplaceSpecific($Marketplace) {
        return null;
    }

    /**
     * Whether a value matching row still points to a marketplace value.
     *
     * When the merchant sets the marketplace dropdown of a row back to "please choose", older
     * React builds kept the label in Value and saved Key = "". Such a row matches nothing: it is
     * skipped, so it can neither upload a value nor hide a later valid row for the same shop value.
     * Value is not used as a fallback on purpose, the merchant removed the matching.
     *
     * @param array $marketplace Marketplace part of one value matching row
     * @return bool
     */
    protected function hasMatchedMarketplaceKey($marketplace) {
        if (!is_array($marketplace) || !isset($marketplace['Key'])) {
            return false;
        }

        return $this->isFilledMatchingKey($marketplace['Key']);
    }

    /**
     * Whether the shop side of a value matching row was set back to "please choose".
     *
     * Older React builds then saved Shop.Key = "" but kept the old label in Shop.Value. The form
     * shows such a row without a shop value, so the upload must not find it by the leftover Value.
     * A row without any Key entry is not treated as cleared: it is matched by its Value as before.
     *
     * @param array $shop Shop part of one value matching row
     * @return bool
     */
    protected function hasClearedShopKey($shop) {
        return is_array($shop) && isset($shop['Key']) && !$this->isFilledMatchingKey($shop['Key']);
    }

    /**
     * Whether a matching key (Shop.Key or Marketplace.Key) holds a value. Multiselect keys are arrays.
     *
     * @param mixed $key
     * @return bool
     */
    protected function isFilledMatchingKey($key) {
        if (is_array($key)) {
            foreach ($key as $singleKey) {
                if (is_scalar($singleKey) && trim((string)$singleKey) !== '') {
                    return true;
                }
            }
            return false;
        }
        return is_scalar($key) && trim((string)$key) !== '';
    }

    /**
     * Returns the marketplace value a matching row stands for.
     *
     * The React matching keeps a custom entry without text under the internal key "__custom__"
     * and may copy that key into Value. The marker is never a marketplace value: such a row
     * resolves to its custom text, or to "" so that nothing is uploaded.
     *
     * @param array $marketplace Marketplace part of one value matching row
     * @return mixed
     */
    protected function getMatchedMarketplaceValue($marketplace) {
        if ($marketplace['Key'] !== '__custom__') {
            return $marketplace['Key'];
        }
        if (!isset($marketplace['Value']) || $marketplace['Value'] === '__custom__') {
            return '';
        }
        return $marketplace['Value'];
    }

    /**
     * Applies a date format transformation to the attribute value if the matching config contains a DateFormat.
     * Only reformats the value if it can be parsed as a valid date.
     *
     * @param mixed $attributeValue The attribute value (typically a date string like '2024-03-15')
     * @param array $matchedAttribute AM matching configuration for the attribute
     * @return mixed The formatted date string, or the original value if no formatting applies
     */
    protected function applyDateFormat($attributeValue, $matchedAttribute) {
        if (empty($matchedAttribute['DateFormat']) || !is_string($attributeValue) || $attributeValue === '') {
            return $attributeValue;
        }
        $timestamp = strtotime($attributeValue);
        if ($timestamp === false) {
            return $attributeValue;
        }
        return date($matchedAttribute['DateFormat'], $timestamp);
    }

    static private $fillAttributesShopValuesDirectlyCache = array();
    protected function fillAttributesShopValuesDirectly($attribute, $suffix) {
        if(!isset(self::$fillAttributesShopValuesDirectlyCache[$attribute['Code']])) {
            $shopAttributeValues = MLFormHelper::getPrepareAMCommonInstance()->getShopAttributeValues($attribute['Code']);
            $values = [];

            foreach ($shopAttributeValues as $shopAttributeId => $shopAttributeName) {
                $entry = $this->shopAttributeValueTemplate;
                $entry['Shop']['Key'] = $shopAttributeId;
                $entry['Shop']['Value'] = $shopAttributeName;
                $entry['Marketplace']['Key'] = $shopAttributeName;
                $entry['Marketplace']['Value'] = $shopAttributeName;
                $entry['Marketplace']['Info'] = $shopAttributeName . $suffix;

                $values[] = $entry;
            }
            self::$fillAttributesShopValuesDirectlyCache[$attribute['Code']] = $values;
        }

        return self::$fillAttributesShopValuesDirectlyCache[$attribute['Code']];
    }
}
