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

MLFilesystem::gi()->loadClass('Form_Controller_Widget_Form_ConfigAbstract');

class ML_Walmart_Controller_Walmart_Config_Order extends ML_Form_Controller_Widget_Form_ConfigAbstract {

    /** @var bool true while saveAction() stores this tab */
    private $blSaving = false;

    public static function getTabTitle() {
        return MLI18n::gi()->get('walmart_config_order_title');
    }

    public static function getTabActive() {
        return self::calcConfigTabActive(__class__, false);
    }

    /**
     * A module that is not completely configured is a wizard, and the wizard
     * sends the merchant from its last tab (this one) to the Account tab - no
     * word about the empty field. While a required field of this tab is empty
     * the save stays here instead, where the field is named.
     */
    public function saveAction($blExecute = true) {
        if (!$blExecute) {
            return parent::saveAction(false);
        }
        $this->blSaving = true;
        try {
            parent::saveAction(true);
        } finally {
            $this->blSaving = false;
        }
        if ($this->missingRequiredKeys()) {
            // staying here: the tabs only name empty fields outside the wizard
            MLRequest::gi()->set('wizard', null, true);
        }
        return $this;
    }

    /**
     * Also asked before the values are stored (the form is built first), so
     * this only answers and changes nothing.
     */
    protected function isWizard() {
        if ($this->blSaving && $this->missingRequiredKeys()) {
            return false;
        }
        return parent::isWizard();
    }

    /**
     * @return string[] required config keys of this tab that are empty or invalid
     */
    private function missingRequiredKeys() {
        $aModules = MLSetting::gi()->get('aModules');
        $aRequired = array_merge(
            $aModules[MLModule::gi()->getMarketPlaceName()]['requiredConfigKeys'],
            MLModule::gi()->getListOfConfigurationKeysNeedShopValidation()
        );
        $aRequired = MLModule::gi()->addRequiredConfigurationKeys($aRequired);
        // the form definition, not getFormArray(): that builds the Save button, which asks isWizard() again
        $aForm = MLSetting::gi()->get('walmart_config_order');
        MLFormHelper::getShopInstance()->manipulateForm($aForm);
        /* @var $oFields ML_Walmart_Helper_Model_Service_ConfigTabRequiredFields */
        $oFields = MLHelper::gi('Model_Service_ConfigTabRequiredFields');
        return $oFields->missingKeys($aForm, $aRequired, function ($sKey) {
            return self::isValidated(MLModule::gi()->getConfigAndDefaultConfig($sKey), $sKey);
        });
    }

}
