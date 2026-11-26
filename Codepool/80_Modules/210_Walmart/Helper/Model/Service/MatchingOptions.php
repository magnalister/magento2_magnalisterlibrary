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
 * Order of the value sources in the Walmart matching form: the
 * group "Additional Options" (own value, Walmart value) comes first. At the
 * end of the shop's attributes - often far more than a hundred - it was missed,
 * although it is the only value source a simple product has for a free-text
 * variant axis.
 *
 * Pure - no ML calls (tested in 00_Dev/Test).
 */
class ML_Walmart_Helper_Model_Service_MatchingOptions {

    /** optGroupClass of the group PrepareAMCommon::initializeShopAttributeSelections() appends. */
    const ADDITIONAL_OPTIONS = 'additionalOptions';

    /**
     * @param array $aShopAttributes group name => options (optGroupClass marks a group), or a plain option
     * @return array the same entries, the additional options first
     */
    public function additionalOptionsFirst(array $aShopAttributes) {
        $aFirst = array();
        foreach ($aShopAttributes as $sKey => $mEntry) {
            if (is_array($mEntry) && isset($mEntry['optGroupClass']) && $mEntry['optGroupClass'] === self::ADDITIONAL_OPTIONS) {
                $aFirst[$sKey] = $mEntry;
            }
        }
        return $aFirst + $aShopAttributes;
    }
}
