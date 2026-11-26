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

class ML_Temu_Controller_Temu_Listings extends ML_Tabs_Controller_Widget_Tabs_Filesystem_Abstract {

    public function __construct() {
        parent::__construct();
        // Show the net-price rollout review notice here too (see ML_Temu_Helper_NetPriceRollout).
        // loadClass() throws when the class map cannot resolve the file, so catch rather than rely on
        // the class_exists() check alone.
        try {
            MLFilesystem::gi()->loadClass('Temu_Helper_NetPriceRollout');
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }
        if (class_exists('ML_Temu_Helper_NetPriceRollout', false)) {
            ML_Temu_Helper_NetPriceRollout::renderReviewNotice();
        }
    }

    public static function getTabTitle() {
        return MLI18n::gi()->get('ML_GENERIC_INVENTORY');
    }

    public static function getTabActive() {
        return MLModule::gi()->isConfigured();
    }

    /**
     * @TODO it can be removed when the tab work properly
     * @return false
     */
    static function getTabVisibility(){
        return true;
    }
}

