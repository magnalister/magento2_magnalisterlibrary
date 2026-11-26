<?php
/**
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
 * $Id$
 *
 * (c) 2010 - 2018 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_VariationsAbstract');

class ML_Metro_Controller_Metro_Prepare_Variations extends ML_Form_Controller_Widget_Form_VariationsAbstract {

    public function __construct() {
        parent::__construct();

        // Load React bundle and styles for Metro variations
        MLSettingRegistry::gi()->addJs(array(
                'react/dist/magnalister-variations.umd.js',
                'magnalister.react.variations.host.js')
        );
        MLSettingRegistry::gi()->addJs(array(
                'magnalister.react.prepareform.recursive.ajax.js')
        );
        MLSettingRegistry::gi()->addCss(array(
                'react/dist/style.css')
        );
    }

    protected function getCategoryName($sCategoryId){

        $oCat = MLDatabase::factory(MLModule::gi()->getMarketPlaceName().'_categoriesmarketplace');
        return $oCat->init(true)->set('categoryid', $sCategoryId)->get('categoryname');

    }

    /**
     * Override saveAction to handle React-based variation matching
     *
     * @param bool $blExecute Whether to execute the action
     * @return void
     */
    public function saveAction($blExecute = true) {
        if ($blExecute) {
            $aActions = $this->getRequest($this->sActionPrefix);
            $savePrepare = isset($aActions['saveaction']) && $aActions['saveaction'] === '1';
            $aMatching = $this->getRequestField();
            $sIdentifier = isset($aMatching['variationgroups.value']) ? $aMatching['variationgroups.value'] : null;

            if ($sIdentifier === 'none' || $sIdentifier === '') {
                MLMessage::gi()->addError(self::getMessage('_prepare_match_variations_no_selection'));
            } elseif ($savePrepare && $sIdentifier !== null) {
                MLRequest::gi()->set('resetForm', true);
                MLMessage::gi()->addSuccess(self::getMessage('_prepare_variations_saved'));
            }
        }
    }
}
