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

class ML_Temu_Controller_Temu_Config_Account extends ML_Form_Controller_Widget_Form_ConfigAbstract {

    public static function getTabTitle() {
        return MLI18n::gi()->get('temu_config_account_title');
    }

    public static function getTabActive() {
        return self::calcConfigTabActive(__class__, true);
    }

    /**
     * AJAX handler for generating OAuth token creation link.
     *
     * This method is called via AJAX when the user clicks "Connect to Temu" button.
     * It communicates with the API to generate the OAuth authorization URL.
     *
     * The region parameter is passed as region code (e.g., 'DE' for Germany)
     * which is used to lookup the configuration served by the API via
     * ML_Temu_Model_Modul::getTemuRegionsConfiguration().
     *
     * @return void
     */
    protected function callAjaxGetTokenCreationLink() {
        $sWhat = $this->getRequest('what');

        // Determine the API action based on the request
        switch ($sWhat) {
            case 'oauth.token':
            case 'token':
                $sAction = 'GetTokenCreationLink';
                break;
            default:
                $sAction = '';
        }

        // Get regions and their centrally configured default from the API.
        /** @var ML_Temu_Model_Modul $oModule */
        $oModule = MLModule::gi();
        $aRegionConfiguration = $oModule->getTemuRegionsConfiguration();
        $aRegions = $aRegionConfiguration['regions'];

        // Get the selected region code from the request or use the API default.
        $sRegionCode = $this->getRequest('region');
        if (empty($sRegionCode)) {
            $sRegionCode = $aRegionConfiguration['default'];
        }

        // Validate region code
        if (!isset($aRegions[$sRegionCode])) {
            MLSetting::gi()->add(
                'aAjax', array(
                    'iframeUrl' => '',
                    'error' => 'Invalid region selected: ' . $sRegionCode,
                )
            );
            return;
        }

        // Get region data - an incomplete entry would build a doomed OAuth call
        $aRegionData = $aRegions[$sRegionCode];
        if (!isset($aRegionData['regionId'], $aRegionData['siteId'], $aRegionData['dataArea'])) {
            MLSetting::gi()->add(
                'aAjax', array(
                    'iframeUrl' => '',
                    'error' => 'Incomplete region configuration for: ' . $sRegionCode,
                )
            );
            return;
        }

        $iRegionId = $aRegionData['regionId'];
        $iSiteId = $aRegionData['siteId'];
        $sDataArea = $aRegionData['dataArea'];

        try {
            $aRequest = array(
                'ACTION' => $sAction,
                'SiteId' => $iSiteId,
                'RegionId' => $iRegionId,
                'DataArea' => $sDataArea,
            );

            $result = MagnaConnector::gi()->submitRequest($aRequest);

            $iframeURL = isset($result['DATA']['iframeUrl']) ? $result['DATA']['iframeUrl'] : '';

            MLSetting::gi()->add(
                'aAjax', array(
                    'iframeUrl' => $iframeURL,
                    'error'     => '',
                )
            );
        } catch (MagnaException $e) {
            MLSetting::gi()->add(
                'aAjax', array(
                    'iframeUrl' => '',
                    'error'     => $e->getMessage(),
                )
            );
        }
    }

    /**
     * AJAX handler for disconnecting the Temu account.
     *
     * Called from the "Access Data" tab after the seller confirmed the
     * disconnect. Deleting the stored token is what makes a new authorization
     * possible at all: while one is stored the connect button stays disabled,
     * so there was no way to re-authorize or move to a different Temu account.
     *
     * The token only goes away on the magnalister side - the app stays
     * authorized in Temu Seller Center, so connecting again does not require
     * the seller to re-approve anything there.
     *
     * @return void
     */
    protected function callAjaxRevokeToken() {
        try {
            MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'RevokeToken',
            ));

            MLSetting::gi()->add('aAjax', array('error' => ''));
        } catch (MagnaException $e) {
            MLSetting::gi()->add('aAjax', array('error' => $e->getMessage()));
        }
    }
}
