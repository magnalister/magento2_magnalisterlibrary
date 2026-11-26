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

/**
 * Temu Price and Stock Configuration Controller
 *
 * Handles price and stock synchronization settings including:
 * - Price calculation (surcharges/discounts)
 * - Stock quantity settings
 * - Synchronization options
 *
 * Important: Temu uses cents for pricing (multiply by 100).
 * This is handled during product upload, not in configuration.
 */
class ML_Temu_Controller_Temu_Config_PriceAndStock extends ML_Form_Controller_Widget_Form_ConfigAbstract {

    /**
     * Constructor - include price/stock widget view
     */
    public function __construct() {
        $this->includeView('widget_config_priceandstock', get_defined_vars());
        parent::__construct();
    }

    /**
     * Get the tab title for display
     *
     * @return string
     */
    public static function getTabTitle() {
        return MLI18n::gi()->get('temu_config_account_sync');
    }

    /**
     * Determine if this tab should be active/accessible
     *
     * The price/stock tab requires OAuth connection to be established first.
     *
     * @return bool
     */
    public static function getTabActive() {
        return self::calcConfigTabActive(__class__, false);
    }

    /**
     * AJAX handler for dismissing the order sync warning
     *
     * @return bool
     */
    protected function callAjaxDontShowWarning() {
        MLModule::gi()->setConfig('Orders.DontShowWarning', 1, true);
        MLSetting::gi()->add(
            'aAjax', array(
                'success' => true,
                'error' => '',
            )
        );
        return true;
    }

}
