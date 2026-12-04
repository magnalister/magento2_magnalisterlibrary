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

MLFilesystem::gi()->loadClass('Form_Helper_Controller_Widget_Form_PrepareAMCommon');

class ML_Temu_Helper_Controller_Widget_Form_PrepareAMCommon extends ML_Form_Helper_Controller_Widget_Form_PrepareAMCommon {

    protected $categoryIndependentAttributes = 'category_independent_attributes';

    public function getCategoryDetails($sCategoryId) {
        if ($sCategoryId !== $this->categoryIndependentAttributes) {
            if ($this->consumeCategoryDetailsRefresh($sCategoryId)) {
                // Same request (same cache key) as the parent, but drops the cached copy first.
                MagnaConnector::gi()->submitRequestCached(array(
                    'ACTION' => 'GetCategoryDetails',
                    'DATA' => array('CategoryID' => $sCategoryId),
                ), 3600, true);
            }
            $result = parent::getCategoryDetails($sCategoryId);
        } else {
            $result = array();
        }
        return $result;
    }

    /**
     * Session key of the "category details are stale" flag, per marketplace and category.
     *
     * @param string $sCategoryId
     * @return string
     */
    protected function getCategoryDetailsRefreshKey($sCategoryId) {
        return 'TEMU_CATEGORY_DETAILS_REFRESH_' . MLModule::gi()->getMarketPlaceId() . '_' . $sCategoryId;
    }

    /**
     * Marks the cached category details of a category as outdated (e.g. a check learned a new
     * governance field), so the next read fetches them again.
     *
     * @param string $sCategoryId
     * @return void
     */
    public function flagCategoryDetailsRefresh($sCategoryId) {
        if ($sCategoryId !== null && $sCategoryId !== '' && $sCategoryId !== $this->categoryIndependentAttributes) {
            MLSession::gi()->set($this->getCategoryDetailsRefreshKey($sCategoryId), true);
        }
    }

    /**
     * Returns whether the category details must be fetched again and clears the flag.
     *
     * @param string $sCategoryId
     * @return bool
     */
    public function consumeCategoryDetailsRefresh($sCategoryId) {
        $sKey = $this->getCategoryDetailsRefreshKey($sCategoryId);
        if (MLSession::gi()->get($sKey)) {
            MLSession::gi()->delete($sKey);
            return true;
        }
        return false;
    }

}
