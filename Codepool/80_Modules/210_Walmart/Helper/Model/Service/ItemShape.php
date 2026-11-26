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
 * Pure item-shape rules of the Walmart AddItems builder: variation axes, variant keys and the image order. No ML calls:
 * tested in 00_Dev/Test.
 */
class ML_Walmart_Helper_Model_Service_ItemShape {

    /** Prefix of the axis keys in the matching (PrepareAMCommon::VARIATION_PREFIX). */
    const AXIS_PREFIX = 'variation_dim_';

    /** Walmart allows at most three variantAttributeNames. */
    const MAX_AXES = 3;

    /**
     * Splits the resolved matching of one variant: variation_dim_<id> becomes
     * the attribute <id> - single items too (T-Shirts need clothingSize) - and
     * every axis with a value is listed. Other keys pass unchanged (flat
     * parent__child keys, lists stay lists); empty values are not sent. Ids
     * stay strings (Temu's (int) cast would turn a Walmart name into 0).
     *
     * @param array $aResolved attribute id => value (mergeConvertedMatchingToNameValue())
     * @return array array('attributes' => id => value, 'axes' => string[])
     */
    public function splitAxes(array $aResolved) {
        $aAttributes = array();
        $aAxes = array();
        foreach ($aResolved as $sKey => $mValue) {
            if (!$this->hasValue($mValue)) {
                continue;
            }
            $sKey = (string)$sKey;
            if (strpos($sKey, self::AXIS_PREFIX) === 0) {
                $sKey = substr($sKey, strlen(self::AXIS_PREFIX));
                $aAxes[] = $sKey;
            }
            $aAttributes[$sKey] = $mValue;
        }
        return array('attributes' => $aAttributes, 'axes' => $aAxes);
    }

    /**
     * The stored matching restricted to the product type it is sent with: a product keeps the rows of a product type it had before, the
     * form shows only the current type's, and Walmart rejects a field the type
     * does not have. Without the type's details nothing is dropped - the API
     * pre-flight still reports such a field.
     *
     * @param array $aMatching        stored matching (ShopVariation), attribute key => matching
     * @param array $aCategoryDetails GetCategoryDetails reply of the product type (PrepareAMCommon)
     * @return array
     */
    public function forProductType(array $aMatching, array $aCategoryDetails) {
        $aKnown = array();
        if (isset($aCategoryDetails['DATA']['attributes']) && is_array($aCategoryDetails['DATA']['attributes'])) {
            foreach (array_keys($aCategoryDetails['DATA']['attributes']) as $sKey) {
                $aKnown[(string)$sKey] = true;
            }
        }
        if (isset($aCategoryDetails['DATA']['variation_details']) && is_array($aCategoryDetails['DATA']['variation_details'])) {
            foreach ($aCategoryDetails['DATA']['variation_details'] as $aDimension) {
                if (isset($aDimension['id']) && is_scalar($aDimension['id'])) {
                    $aKnown[self::AXIS_PREFIX.$aDimension['id']] = true;
                }
            }
        }
        if (!$aKnown) {
            return $aMatching;
        }
        return array_intersect_key($aMatching, $aKnown);
    }

    /**
     * Variant keys of one variant: only a child of a master with at
     * least two variants in the shop gets them; the master's first variant in
     * shop order is the primary one, also when it is not in this batch.
     *
     * @param string   $sVariantId      magnalister product id of the variant
     * @param string   $sMasterSku      marketplace SKU of the master
     * @param string[] $aShopVariantIds ids of all the master's variants, shop order
     * @param string[] $aAxes           axes with a value (splitAxes())
     * @return array VariantGroupId / IsPrimaryVariant / VariantAttributeNames, array() for a plain item
     */
    public function variantKeys($sVariantId, $sMasterSku, array $aShopVariantIds, array $aAxes) {
        if (count($aShopVariantIds) < 2) {
            return array();
        }
        return array(
            'VariantGroupId' => (string)$sMasterSku,
            'IsPrimaryVariant' => (string)reset($aShopVariantIds) === (string)$sVariantId,
            'VariantAttributeNames' => array_slice(array_values($aAxes), 0, self::MAX_AXES),
        );
    }

    /**
     * Images of one variant: the candidates are its own images - its
     * master's only when it has none, because a master's getImages() merges
     * every variant's media on Shopware 6 and WooCommerce (Otto's upload keeps
     * only the variant's own images too). They are restricted to the prepared
     * selection when the selection holds any of them, and the main image goes
     * first when it is a candidate - a main image of another variant is
     * ignored, so each variant leads with its own photo. imagemultipleselect's
     * 'false' entry is never a candidate.
     *
     * @param string[]    $aVariantImages
     * @param string[]    $aMasterImages  only used when the variant has no images
     * @param mixed       $mSelected  prepared Images (list), null = all
     * @param string|null $sMainImage prepared MainImage, null = the first image
     * @return string[]
     */
    public function orderImages(array $aVariantImages, array $aMasterImages, $mSelected, $sMainImage) {
        $aCandidates = array_values(array_unique($aVariantImages ? $aVariantImages : $aMasterImages));
        $aSelected = array_values(array_intersect($aCandidates, (array)$mSelected));
        $aImages = $aSelected ? $aSelected : $aCandidates;
        if (is_string($sMainImage) && in_array($sMainImage, $aCandidates, true)) {
            $aImages = array_values(array_diff($aImages, array($sMainImage)));
            array_unshift($aImages, $sMainImage);
        }
        return $aImages;
    }

    /**
     * @param mixed $mValue
     * @return bool false for null, blank strings and lists without a value
     */
    protected function hasValue($mValue) {
        if (is_array($mValue)) {
            foreach ($mValue as $mEntry) {
                if ($this->hasValue($mEntry)) {
                    return true;
                }
            }
            return false;
        }
        return $mValue !== null && trim((string)$mValue) !== '';
    }
}
