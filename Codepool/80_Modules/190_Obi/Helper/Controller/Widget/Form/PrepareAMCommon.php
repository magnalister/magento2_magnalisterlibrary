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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Form_Helper_Controller_Widget_Form_PrepareAMCommon');

class ML_Obi_Helper_Controller_Widget_Form_PrepareAMCommon extends ML_Form_Helper_Controller_Widget_Form_PrepareAMCommon {

    protected $categoryIndependentAttributes = 'category_independent_attributes';

    /**
     * @param string $sCategoryId
     * @return array
     */
    public function getCategoryDetails($sCategoryId) {
        if ($sCategoryId === $this->categoryIndependentAttributes) {
            return array(
                'STATUS' => 'SUCCESS',
                'DATA' => array('attributes' => array())
            );
        }

        $aCategoryDetails = MagnaConnector::gi()->submitRequestCached(array(
            'ACTION' => 'GetCategoryDetails',
            'DATA' => array('CategoryID' => $sCategoryId),
        ));

        if (MLModule::gi()->isNeededPackingAttrinuteName()) {
            $aCodedKeys = array();
            $attributes = isset($aCategoryDetails['DATA']['attributes']) ? $aCategoryDetails['DATA']['attributes'] : array();
            foreach ($attributes as $aCategoryDetail) {
                $aCodedKeys[current(unpack('H*', $aCategoryDetail['name']))] = $aCategoryDetail;
            }
            $aCategoryDetails['DATA']['attributes'] = $aCodedKeys;
        }

        return $aCategoryDetails;
    }

}
