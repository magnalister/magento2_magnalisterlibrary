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
 * (c) 2010 - 2014 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_VariationsAbstract');

class ML_Hood_Controller_Hood_Prepare_Variations extends ML_Form_Controller_Widget_Form_VariationsAbstract
{
    protected $numberOfMaxAdditionalAttributes = self::UNLIMITED_ADDITIONAL_ATTRIBUTES;

    public function __construct() {
        parent::__construct();

        // Load React bundle and styles for Hood variations
        MLSettingRegistry::gi()->addJs(array(
                'react/dist/magnalister-variations.umd.js',
                'magnalister.react.variations.host.js',
                'magnalister.react.prepareform.recursive.ajax.js')
        );
        MLSettingRegistry::gi()->addCss(array(
                'react/dist/style.css')
        );
    }

    /**
     * Override saveAction to handle React-based variation matching
     *
     * The React component saves via AJAX endpoints (reactActionSaveAttributeMatching),
     * not through the legacy form submission. This override prevents the parent's
     * saveAction from showing errors when the form is submitted without the legacy
     * variationgroups data structure.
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

            // Only show error if explicitly selected 'none' or empty string
            // For React-based saves, variationgroups might not be in the request at all
            if ($sIdentifier === 'none' || $sIdentifier === '') {
                MLMessage::gi()->addError(self::getMessage('_prepare_match_variations_no_selection'));
            } elseif ($savePrepare && $sIdentifier !== null) {
                // Only show success if this is a legacy form save with valid identifier
                MLRequest::gi()->set('resetForm', true);
                MLMessage::gi()->addSuccess(self::getMessage('_prepare_variations_saved'));
            }
            // If sIdentifier is null (React-based save), do nothing - React handles its own messages
        }
    }

}
