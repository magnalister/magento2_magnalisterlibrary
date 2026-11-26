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

MLFilesystem::gi()->loadClass('Tabs_Controller_Widget_Tabs_Filesystem_Abstract');

class ML_Temu_Controller_Temu_Config extends ML_Tabs_Controller_Widget_Tabs_Filesystem_Abstract {

    public function __construct() {
        parent::__construct();
        MLSetting::gi()->add('aJs', 'magnalister.temu.orderimport.form.js');
        MLSetting::gi()->add('aCss', array('magnalister.temu.orderimport.css'), true);
        // OTRS 613249 net-price rollout: the update disabled the automatic Temu price sync
        // (see ML_Temu_Update_DisablePriceSyncForNetRollout). Prompt the merchant once to review
        // the net-price configuration and re-enable the price sync consciously. Dismissible via
        // callAjaxDismissPriceSyncNotice below. Same call as on the Prepare and Listings tabs.
        // loadClass() throws when the class map cannot resolve the file, so catch rather than
        // rely on the class_exists() check alone.
        try {
            MLFilesystem::gi()->loadClass('Temu_Helper_NetPriceRollout');
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }
        if (class_exists('ML_Temu_Helper_NetPriceRollout', false)) {
            ML_Temu_Helper_NetPriceRollout::renderReviewNotice();
        }
    }

    /**
     * Dismiss the net-price rollout notice for the current Temu marketplace.
     * @return bool
     */
    protected function callAjaxDismissPriceSyncNotice() {
        MLModule::gi()->setConfig('inventorysync.price.netrolloutnotice', '0', true);
        MLSetting::gi()->add('aAjax', array('success' => true, 'error' => ''));
        return true;
    }

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_CONFIGURATION');
    }

}
