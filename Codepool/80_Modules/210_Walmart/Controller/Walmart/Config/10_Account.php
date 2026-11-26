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

class ML_Walmart_Controller_Walmart_Config_Account extends ML_Form_Controller_Widget_Form_ConfigAbstract {

    public static function getTabTitle() {
        return MLI18n::gi()->get('walmart_config_account_title');
    }

    public static function getTabActive() {
        // Keep the Account tab reachable whenever the marketplace is authenticated,
        // so the connection can always be viewed/managed even if required config on
        // the other tabs is still incomplete. The shared config-completeness gating
        // in calcConfigTabActive() would otherwise lock the Account tab (and hide its
        // content) until every required field is set — because none of Walmart's
        // required keys live on the Account tab. The setup wizard keeps its default
        // step-sequencing behaviour.
        if (!MLRequest::gi()->data('wizard') && MLModule::gi()->isAuthed()) {
            return true;
        }
        return self::calcConfigTabActive(__class__, true);
    }

    protected function callAjaxGetTokenCreationLink() {
        switch ($this->getRequest('what')) {
            case 'token':
            case 'oauth.token':
                // ACTION name per API-side AuthorizationProcessor (seller OAuth feature); paramless like OTTO
                $sAction = 'GetTokenCreationLink';
                break;
            default :
                $sAction = '';
        }
        try {
            $result = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => $sAction
            ));
            $iframeURL = isset($result['DATA']['TokenLink'])
                ? $result['DATA']['TokenLink']
                : (isset($result['DATA']['iframeUrl']) ? $result['DATA']['iframeUrl'] : '');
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
     * "Disconnect" button of the account widget: removes the seller connection
     * (ML_Walmart_Helper_Model_Service_Disconnect); the widget reloads the page.
     *
     * @return void
     */
    protected function callAjaxRevokeToken() {
        $sError = MLHelper::gi('Model_Service_Disconnect')->disconnect(MagnaConnector::gi(), MLModule::gi());
        MLSetting::gi()->add(
            'aAjax', array(
                'success' => $sError === '',
                'error'   => $sError,
            )
        );
    }

}
