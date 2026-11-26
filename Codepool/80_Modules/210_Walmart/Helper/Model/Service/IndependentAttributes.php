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
 * The prepare form's matching block for the fields every Walmart item needs
 * whatever its product type (the API's GetCategoryIndependentAttributes rows).
 * Its names are the item keys AddItems sends; the barcode is sent as
 * Barcode / BarcodeType - the API turns them into Walmart's product ID.
 *
 * - prefill(): the rows a merchant never touched start with the source the
 *   field had before it became a matching row.
 * - resolve(): matched values (variant over master, already resolved) into
 *   the item fields; an unmatched row falls back to that same source, so a
 *   merchant who changes nothing uploads what was uploaded before.
 *
 * Pure - no ML calls: tested in 00_Dev/Test.
 */
class ML_Walmart_Helper_Model_Service_IndependentAttributes {

    /** variationGroup / identifier of the block (as Otto and Temu). */
    const IDENTIFIER = 'category_independent_attributes';

    const NAMES = array('ProductName', 'Brand', 'KeyFeatures', 'SuggestedRetailPrice', 'BarcodeType', 'Barcode',
        'CountryOfOrigin', 'ShippingWeight', 'FulfillmentLagTime');

    /** Stored Code of a fixed marketplace value (the React "attribute value" choice). */
    const FIXED_VALUE = 'attribute_value';

    const TYPE_AUTO = 'AUTO';

    const TYPE_EXEMPT = 'EXEMPT';

    /** Rows a shop default field can preselect. */
    const SHOP_DEFAULT_ROWS = array('ProductName', 'Brand', 'KeyFeatures', 'Barcode', 'SuggestedRetailPrice');

    /**
     * Product fields most shop systems offer under these codes, used when the
     * shop has no default-field helper for the row (Shopware 6): the title,
     * the manufacturer, the meta description, the weight with its unit.
     */
    const COMMON_FIELDS = array(
        'ProductName' => array('Name', 'name', 'title', 'product_name'),
        'Brand' => array('ManufacturerId', 'Manufacturer', 'manufacturer', 'brand'),
        'KeyFeatures' => array('MetaDescription', 'meta_description', 'metadescription'),
        'ShippingWeight' => array('Weight_ValueWithUnit'),
    );

    /** Rows the upload fills from the shop when they are unmatched (resolve()). */
    const SHOP_FILLED_ROWS = array('ProductName', 'Brand', 'KeyFeatures', 'ShippingWeight');

    /** Stored Codes of a typed or fixed value: the same for every variant. */
    const LITERAL_CODES = array('freetext', self::FIXED_VALUE);

    /** Walmart's lag time when nothing is set. */
    const DEFAULT_LAG_TIME = 1;

    /**
     * Verify-line fields => rows of the block, for the scroll links under the
     * form: the row names, plus "Barcode type" - the API's wording of the type.
     *
     * @return array line field => row name
     */
    public function rowKeys() {
        $aKeys = array_combine(self::NAMES, self::NAMES);
        $aKeys['Barcode type'] = 'BarcodeType';
        return $aKeys;
    }

    /**
     * A row the upload fills from the shop must not block Save when this shop
     * has nothing to preselect for it: without a matching it is optional.
     *
     * @param array $aRows        name => React row (independentAttributesForReact())
     * @param array $aSavedValues name => stored or preselected matching
     * @return array the rows, 'required' => false where that applies
     */
    public function relaxRequired(array $aRows, array $aSavedValues) {
        foreach (self::SHOP_FILLED_ROWS as $sName) {
            if (isset($aRows[$sName]) && empty($aSavedValues[$sName]['Code'])) {
                $aRows[$sName]['required'] = false;
            }
        }
        return $aRows;
    }

    /**
     * @param array $aStoredRow one stored matching row
     * @return bool a typed or fixed value - the same for every variant
     */
    public function isLiteral($aStoredRow) {
        return is_array($aStoredRow) && isset($aStoredRow['Code']) && in_array($aStoredRow['Code'], self::LITERAL_CODES, true);
    }

    /**
     * @param array    $aDefaults row => the shop's default field code for it ('' = none);
     *                            without one the row tries COMMON_FIELDS
     * @param string[] $aOffered  codes the shop offers in its matching list
     * @param array    $aConfig   countryoforigin, fulfillmentlagtime (Config › Prepare), globalEan (Global configuration › EAN field)
     * @return array row => array('Code' => shop code) or array('Code' => 'attribute_value', 'Values' => value);
     *               ShippingWeight only with a weight field that carries its unit
     */
    public function prefill(array $aDefaults, array $aOffered, array $aConfig) {
        $aOffered = array_flip(array_map('strval', $aOffered));
        $aPrefill = array();
        $aCommon = self::COMMON_FIELDS;
        foreach (array_merge(self::SHOP_DEFAULT_ROWS, array('ShippingWeight')) as $sRow) {
            $aCandidates = array(isset($aDefaults[$sRow]) ? (string)$aDefaults[$sRow] : '');
            if ($sRow === 'Barcode') {
                $aCandidates[] = isset($aConfig['globalEan']) ? (string)$aConfig['globalEan'] : '';
            }
            if (isset($aCommon[$sRow])) {
                $aCandidates = array_merge($aCandidates, $aCommon[$sRow]);
            }
            foreach ($aCandidates as $sCode) {
                if ($sCode !== '' && isset($aOffered[$sCode])) {
                    $aPrefill[$sRow] = array('Code' => $sCode);
                    break;
                }
            }
        }
        $aPrefill['BarcodeType'] = $this->fixed(self::TYPE_AUTO);
        foreach (array('CountryOfOrigin' => 'countryoforigin', 'FulfillmentLagTime' => 'fulfillmentlagtime') as $sRow => $sKey) {
            $sValue = isset($aConfig[$sKey]) ? trim((string)$aConfig[$sKey]) : '';
            if ($sValue !== '') {
                $aPrefill[$sRow] = $this->fixed($sValue);
            }
        }
        return $aPrefill;
    }

    /**
     * @param array  $aMatched row => matched value (missing or '' = unmatched)
     * @param array  $aShop    name, manufacturer, metaDescription, weightLb (float|null), barcode (Global configuration EAN)
     * @param array  $aConfig  countryoforigin, fulfillmentlagtime, separator (Config › Prepare)
     * @param ML_Walmart_Helper_Model_Service_FieldValues $oValues
     * @param object $oString  ML_Modul_Helper_String
     * @param object|null $oConvertor ML_Core_Helper_UnitConvertor, for a matched weight with its unit
     * @return array array('item' => item fields, 'errors' => field => i18n key)
     */
    public function resolve(array $aMatched, array $aShop, array $aConfig, $oValues, $oString, $oConvertor = null) {
        $aErrors = array();
        $sSeparator = isset($aConfig['separator']) ? $aConfig['separator'] : '';
        $aItem = array(
            'ProductName' => $this->text($aMatched, 'ProductName', $this->value($aShop, 'name')),
            'Brand' => $this->text($aMatched, 'Brand', $this->value($aShop, 'manufacturer')),
            'BulletPoints' => $this->keyFeatures($aMatched, $aShop, $sSeparator, $oValues, $oString),
        );
        $sMsrp = $this->text($aMatched, 'SuggestedRetailPrice', '');
        if ($sMsrp !== '') {
            $mMsrp = $oValues->money($sMsrp);
            if ($mMsrp === false) {
                $aErrors['SuggestedRetailPrice'] = 'ML_WALMART_ERROR_WRONG_MSRP';
            } elseif ($mMsrp !== null) {
                $aItem['SuggestedRetailPrice'] = $mMsrp;
            }
        }
        $aItem = array_merge($aItem, $this->barcode($aMatched, $this->value($aShop, 'barcode')), array(
            'CountryOfOrigin' => $this->text($aMatched, 'CountryOfOrigin', $this->value($aConfig, 'countryoforigin')),
            'ShippingWeight' => $this->shippingWeight($aMatched, $aShop, $oValues, $oConvertor, $aErrors),
            'FulfillmentLagTime' => $this->lagTime($aMatched, $aConfig),
        ));
        return array('item' => $aItem, 'errors' => $aErrors);
    }

    /**
     * @param string $sValue
     * @return array
     */
    protected function fixed($sValue) {
        return array('Code' => self::FIXED_VALUE, 'Values' => (string)$sValue);
    }

    /**
     * @param array  $aMatched
     * @param string $sShopBarcode the variant's Global configuration EAN, for an unmatched row
     * @return array BarcodeType ('' = auto-detect) and Barcode ('' with the exemption)
     */
    protected function barcode(array $aMatched, $sShopBarcode) {
        $sType = strtoupper($this->text($aMatched, 'BarcodeType', ''));
        if ($sType === self::TYPE_AUTO) {
            $sType = '';
        }
        return array(
            'BarcodeType' => $sType,
            'Barcode' => ($sType === self::TYPE_EXEMPT) ? '' : $this->text($aMatched, 'Barcode', $sShopBarcode),
        );
    }

    /**
     * @param array  $aMatched
     * @param array  $aShop
     * @param string $sSeparator
     * @param ML_Walmart_Helper_Model_Service_FieldValues $oValues
     * @param object $oString
     * @return string[]
     */
    protected function keyFeatures(array $aMatched, array $aShop, $sSeparator, $oValues, $oString) {
        $mMatched = isset($aMatched['KeyFeatures']) ? $aMatched['KeyFeatures'] : null;
        if (is_array($mMatched) && $oValues->cleanList($mMatched)) {
            return $oValues->cleanList($mMatched);
        }
        $sText = is_scalar($mMatched) ? trim((string)$mMatched) : '';
        if ($sText === '') {
            $sText = $this->value($aShop, 'metaDescription');
        }
        return $oValues->keyFeatures($sText, $sSeparator, $oString);
    }

    /**
     * @param array $aMatched
     * @param array $aShop
     * @param ML_Walmart_Helper_Model_Service_FieldValues $oValues
     * @param object|null $oConvertor
     * @param array $aErrors
     * @return string|float|null a plain matched number is read as pounds, a number with its unit
     *                           ("0.25 Kg") is converted; unmatched = the shop weight in pounds
     */
    protected function shippingWeight(array $aMatched, array $aShop, $oValues, $oConvertor, array &$aErrors) {
        $sText = $this->text($aMatched, 'ShippingWeight', '');
        $mParsed = $oValues->positiveNumber($sText);
        if ($mParsed === false && $oConvertor !== null) {
            $fPounds = $oValues->weightTextInPounds($sText, $oConvertor);
            $mParsed = ($fPounds === null) ? false : (string)$fPounds;
        }
        if ($mParsed === false) {
            $aErrors['ShippingWeight'] = 'ML_WALMART_ERROR_WRONG_SHIPPINGWEIGHT';
            return null;
        }
        if ($mParsed !== null) {
            return $mParsed;
        }
        return isset($aShop['weightLb']) ? $aShop['weightLb'] : null;
    }

    /**
     * @param array $aMatched
     * @param array $aConfig
     * @return int
     */
    protected function lagTime(array $aMatched, array $aConfig) {
        $sValue = $this->text($aMatched, 'FulfillmentLagTime', $this->value($aConfig, 'fulfillmentlagtime'));
        return ($sValue === '' || !is_numeric($sValue)) ? self::DEFAULT_LAG_TIME : (int)$sValue;
    }

    /**
     * A matched value as text: a list is joined (a scalar row matched to a
     * multi-value shop field), surrounding spaces dropped.
     *
     * @param array  $aMatched
     * @param string $sRow
     * @param string $sFallback used when the row is unmatched or empty
     * @return string
     */
    protected function text(array $aMatched, $sRow, $sFallback) {
        $mValue = isset($aMatched[$sRow]) ? $aMatched[$sRow] : null;
        if (is_array($mValue)) {
            $mValue = implode(', ', array_filter(array_map('trim', array_filter($mValue, 'is_scalar')), 'strlen'));
        }
        $sValue = is_scalar($mValue) ? trim((string)$mValue) : '';
        return ($sValue === '') ? (string)$sFallback : $sValue;
    }

    /**
     * @param array  $aSource
     * @param string $sKey
     * @return string
     */
    protected function value(array $aSource, $sKey) {
        return (isset($aSource[$sKey]) && is_scalar($aSource[$sKey])) ? trim((string)$aSource[$sKey]) : '';
    }
}
