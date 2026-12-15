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
 * Pure, stateless helper implementing Temu's "same colour = same price" rule
 * for apparel variations. Given per-variant prices grouped by a colour key,
 * it sets every variant of a colour to the highest or lowest valid price of
 * that colour. Prices already listed on Temu ("fixed") decide the target of
 * their colour. No ML dependencies - unit-testable in isolation.
 */
class ML_Temu_Helper_PriceAlignment {

    const MODE_DISABLED = 'disabled';
    const MODE_HIGHEST  = 'highest';
    const MODE_LOWEST   = 'lowest';

    /** Temu's parent spec id of the colour attribute. */
    const COLOUR_PARENT_SPEC_ID = 1001;

    /**
     * @param array  $aVariants index => array('key' => string, 'price' => mixed, 'fixed' => bool (optional))
     * @param string $sMode      one of MODE_DISABLED|MODE_HIGHEST|MODE_LOWEST
     * @return array             index => array('price' => mixed, 'wasOverridden' => bool)
     */
    public static function align(array $aVariants, $sMode) {
        $aResult = array();

        if ($sMode !== self::MODE_HIGHEST && $sMode !== self::MODE_LOWEST) {
            foreach ($aVariants as $iIndex => $aVariant) {
                $mPrice = isset($aVariant['price']) ? $aVariant['price'] : null;
                $aResult[$iIndex] = array('price' => $mPrice, 'wasOverridden' => false);
            }
            return $aResult;
        }

        // Per colour: min or max over the valid (numeric, > 0) prices. A colour
        // with at least one valid fixed price takes its target from those only.
        $aAllTarget   = array();
        $aFixedTarget = array();
        foreach ($aVariants as $aVariant) {
            $mPrice = isset($aVariant['price']) ? $aVariant['price'] : null;
            if (!is_numeric($mPrice) || (float)$mPrice <= 0) {
                continue;
            }
            $sKey   = (string)$aVariant['key'];
            $fPrice = (float)$mPrice;
            self::merge($aAllTarget, $sKey, $fPrice, $sMode);
            if (!empty($aVariant['fixed'])) {
                self::merge($aFixedTarget, $sKey, $fPrice, $sMode);
            }
        }

        foreach ($aVariants as $iIndex => $aVariant) {
            $sKey    = (string)$aVariant['key'];
            $mPrice  = isset($aVariant['price']) ? $aVariant['price'] : null;
            $blValid = is_numeric($mPrice) && (float)$mPrice > 0;
            if ($blValid) {
                $fTarget      = array_key_exists($sKey, $aFixedTarget) ? $aFixedTarget[$sKey] : $aAllTarget[$sKey];
                $blOverridden = abs((float)$mPrice - $fTarget) > 0.00001;
                $aResult[$iIndex] = array('price' => $blOverridden ? $fTarget : $mPrice, 'wasOverridden' => $blOverridden);
            } else {
                $aResult[$iIndex] = array('price' => $mPrice, 'wasOverridden' => false);
            }
        }

        return $aResult;
    }

    /**
     * Colour key of a variant from its Temu SpecDetails: 'id:<specId>', else
     * 'name:<lower-cased trimmed specName>'; null when it has no colour.
     *
     * @param array $aSpecDetails list of array('parentSpecId' => .., 'specId' => .., 'specName' => ..)
     * @return string|null
     */
    public static function colourKey(array $aSpecDetails) {
        foreach ($aSpecDetails as $aSpec) {
            if (!is_array($aSpec) || !isset($aSpec['parentSpecId']) || !is_numeric($aSpec['parentSpecId'])
                || (int)$aSpec['parentSpecId'] !== self::COLOUR_PARENT_SPEC_ID) {
                continue;
            }
            if (isset($aSpec['specId']) && $aSpec['specId'] !== '') {
                return 'id:'.$aSpec['specId'];
            }
            $sName = isset($aSpec['specName']) ? mb_strtolower(trim((string)$aSpec['specName'])) : '';
            return $sName === '' ? null : 'name:'.$sName;
        }
        return null;
    }

    /**
     * @param mixed $mValue stored setting value
     * @return string       MODE_HIGHEST or MODE_LOWEST for exactly those values, else MODE_DISABLED
     */
    public static function normaliseMode($mValue) {
        if ($mValue === self::MODE_HIGHEST || $mValue === self::MODE_LOWEST) {
            return $mValue;
        }
        return self::MODE_DISABLED;
    }

    /**
     * Gross price of an aligned net price with the variant's tax rate. The rate is used directly,
     * not a ratio of rounded prices, so all variants of one colour show the same gross price.
     *
     * @param float $fAlignedNet
     * @param float|int|string|null $fTaxPercent tax rate in percent
     * @return float the net price unchanged when the tax rate is not numeric or negative
     */
    public static function grossFor($fAlignedNet, $fTaxPercent) {
        if (!is_numeric($fTaxPercent) || $fTaxPercent < 0) {
            return (float)$fAlignedNet;
        }
        return round($fAlignedNet * (1 + $fTaxPercent / 100), 2);
    }

    /**
     * An aligned net price on the basis of a price cell: a cell that shows the
     * price the upload sends (a shop whose gross branch returns the stored,
     * tax-exclusive price unchanged: Shopify or Magento 2 with prices excluding
     * tax) shows the aligned price itself, any other cell the gross price
     * (grossFor()). The basis comes from the shop, so every marked size of a
     * colour shows the same price. A size whose own price is the colour price is
     * not marked and keeps the shop's cell, which can differ by a few cents where
     * the price options are applied to gross and net separately (e.g. Shopware 6,
     * WooCommerce).
     *
     * @param float $fAlignedNet
     * @param bool $blCellShowsBasePrice see ML_Temu_Helper_Model_Table_Temu_PrepareData::isBasePriceFromGrossBranch()
     * @param float|int|string|null $fTaxPercent tax rate in percent
     * @return float
     */
    public static function cellPriceFor($fAlignedNet, $blCellShowsBasePrice, $fTaxPercent) {
        if ($blCellShowsBasePrice) {
            return round((float)$fAlignedNet, 2);
        }
        return self::grossFor($fAlignedNet, $fTaxPercent);
    }

    private static function merge(array &$aTarget, $sKey, $fPrice, $sMode) {
        if (!array_key_exists($sKey, $aTarget)) {
            $aTarget[$sKey] = $fPrice;
        } elseif ($sMode === self::MODE_HIGHEST) {
            $aTarget[$sKey] = max($aTarget[$sKey], $fPrice);
        } else {
            $aTarget[$sKey] = min($aTarget[$sKey], $fPrice);
        }
    }
}
