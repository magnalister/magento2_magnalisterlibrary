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
 * Pure parsing of the Walmart prepare form values and of the shop values they
 * fall back to - shared by the form save and the
 * AddItems builder, so both read a value the same way. No ML calls: tested in
 * 00_Dev/Test.
 */
class ML_Walmart_Helper_Model_Service_FieldValues {

    /**
     * Shop weight units the unit convertor does not know => its name: "lbs",
     * and Shopify's GraphQL enum (inventoryItem.measurement.weight.unit).
     */
    const WEIGHT_UNITS = array(
        'lbs' => 'lb',
        'grams' => 'g',
        'kilograms' => 'kg',
        'ounces' => 'oz',
        'pounds' => 'lb',
    );

    /** Walmart's keyFeatures cap. */
    const MAX_KEY_FEATURES = 10;

    /** Separator when Config › Prepare has none: keeps "1,000 mAh" and "10,5 cm" intact. */
    const DEFAULT_SEPARATOR = ', ';

    /** Orderable.fulfillmentLagTime range 0-99. */
    const MAX_LAG_TIME = 99;

    /**
     * A typed MSRP.
     *
     * @param mixed $mValue
     * @return string|null|false "12.50"; null = no MSRP (empty or 0); false = not a number >= 0
     */
    public function money($mValue) {
        $sValue = trim(str_replace(',', '.', (string)$mValue));
        if ($sValue === '') {
            return null;
        }
        if (!is_numeric($sValue) || (float)$sValue < 0) {
            return false;
        }
        return ((float)$sValue > 0) ? number_format((float)$sValue, 2, '.', '') : null;
    }

    /**
     * A typed shipping weight (lb).
     *
     * @param mixed $mValue
     * @return string|null|false "0.5"; null = use the shop weight; false = not a number > 0
     */
    public function positiveNumber($mValue) {
        $sValue = trim(str_replace(',', '.', (string)$mValue));
        if ($sValue === '') {
            return null;
        }
        if (!is_numeric($sValue) || (float)$sValue <= 0) {
            return false;
        }
        return (string)(float)$sValue;
    }

    /**
     * The shop weight in lb, rounded to Walmart's 0.001 - no global fallback.
     *
     * @param mixed  $mWeight    getWeight(): array('Unit' => ..., 'Value' => ...), empty when the shop has none
     * @param object $oConvertor ML_Core_Helper_UnitConvertor: convertWeight($value, $from, $to), null for unknown units
     * @return float|null null when the shop has no usable weight
     */
    public function weightInPounds($mWeight, $oConvertor) {
        if (!is_array($mWeight) || !isset($mWeight['Value'], $mWeight['Unit'])) {
            return null;
        }
        $sValue = trim(str_replace(',', '.', (string)$mWeight['Value']));
        if ($sValue === '' || !is_numeric($sValue)) {
            return null;
        }
        $sUnit = strtolower(trim((string)$mWeight['Unit']));
        $aUnits = self::WEIGHT_UNITS;
        $mPounds = $oConvertor->convertWeight((float)$sValue, isset($aUnits[$sUnit]) ? $aUnits[$sUnit] : $sUnit, 'lb');
        $fPounds = ($mPounds === null) ? 0.0 : round($mPounds, 3);
        return ($fPounds > 0) ? $fPounds : null;
    }

    /**
     * A weight written with its unit ("0.25 Kg", "500 g", "1,5 lbs") in lb.
     *
     * @param mixed  $mText
     * @param object $oConvertor ML_Core_Helper_UnitConvertor
     * @return float|null null when it is no number with a known unit
     */
    public function weightTextInPounds($mText, $oConvertor) {
        if (!is_scalar($mText) || !preg_match('/^\s*([0-9]+(?:[.,][0-9]+)?)\s*([A-Za-z]+)\s*$/', (string)$mText, $aMatch)) {
            return null;
        }
        return $this->weightInPounds(array('Value' => $aMatch[1], 'Unit' => $aMatch[2]), $oConvertor);
    }

    /**
     * Key features from a shop text (the meta description).
     *
     * @param string|null $sText
     * @param string|null $sSeparator Config › Prepare value; empty = ", "
     * @param object      $oString    ML_Modul_Helper_String
     * @return string[]
     */
    public function keyFeatures($sText, $sSeparator, $oString) {
        $sSeparator = (is_string($sSeparator) && $sSeparator !== '') ? $sSeparator : self::DEFAULT_SEPARATOR;
        return $this->cleanList($oString->splitBySeparator($sText, $sSeparator));
    }

    /**
     * A key-features list: trimmed, empty entries dropped, at most 10.
     *
     * @param mixed $mValue typed KeyFeatures[0..9], or a split text
     * @return string[]
     */
    public function cleanList($mValue) {
        $aOut = array();
        foreach ((array)$mValue as $mEntry) {
            $sEntry = is_scalar($mEntry) ? trim((string)$mEntry) : '';
            if ($sEntry !== '' && count($aOut) < self::MAX_KEY_FEATURES) {
                $aOut[] = $sEntry;
            }
        }
        return $aOut;
    }

    /**
     * @return array 0..99 => 0..99 - the lag-time select of the form and of Config › Prepare
     */
    public function lagTimeOptions() {
        $aValues = range(0, self::MAX_LAG_TIME);
        return array_combine($aValues, $aValues);
    }
}
