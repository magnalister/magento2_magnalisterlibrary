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

class ML_Walmart_Model_Modul extends ML_Modul_Model_Modul_Abstract {

    public function getMarketPlaceName($blIntern = true) {
        return $blIntern ? 'walmart' : MLI18n::gi()->get('sModuleNameWalmart');
    }

    /**
     * The API sends the products with Tax false, so every product gets the
     * fallback rate: a never-saved one would be NULL, which Shopware 6 cannot book.
     *
     * @return array
     */
    protected function getDefaultConfigValues() {
        return array_merge(parent::getDefaultConfigValues(), array('mwst.fallback' => '0.00'));
    }

    public function getConfig($sName = null) {
        if ($sName === 'currency') {
            $mReturn = 'USD';
        } else {
            $mReturn = parent::getConfig($sName);
        }

        if ($sName === null) {// merge
            $mReturn['lang'] = $this->getConfig('lang');
            $mReturn['currency'] = 'USD';
        }

        return $mReturn;
    }

    public function hasStore() {
        try {
            $aStore = MagnaConnector::gi()->submitRequestCached(array('ACTION' => 'HasStore'), 30 * 60);
            return $aStore['DATA'];
        } catch (Exception $oEx) { //no store
            return false;
        }
    }

    /**
     * Per-request cache for {@see getCountryOfOriginOptions()} - null until resolved;
     * an empty array (API unavailable) is a resolved value too, so a failure is not
     * retried for every row of a prepare-save.
     * @var array|null
     */
    protected $aCountryOfOriginOptions = null;

    /**
     * Walmart's closed country-of-origin list (Orderable spec), name => name,
     * for the prepare form and Config › Prepare; cached for a day, and kept for
     * the rest of the request, an empty answer too. Empty (plus a message) when
     * the API cannot answer - verify then reports the country.
     *
     * @return array
     */
    public function getCountryOfOriginOptions() {
        if ($this->aCountryOfOriginOptions !== null) {
            return $this->aCountryOfOriginOptions;
        }
        try {
            $aResponse = MagnaConnector::gi()->submitRequestCached(array('ACTION' => 'GetCountryOfOriginOptions'), 86400);
            $aCountries = (isset($aResponse['DATA']['Countries']) && is_array($aResponse['DATA']['Countries']))
                ? $aResponse['DATA']['Countries'] : array();
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
            $aCountries = array();
        }
        if (!$aCountries) {
            MLMessage::gi()->addError(MLI18n::gi()->get('ML_WALMART_ERROR_COUNTRY_LIST_UNAVAILABLE'), array('md5' => 'walmart_country_list'));
            $this->aCountryOfOriginOptions = array();
            return $this->aCountryOfOriginOptions;
        }
        $this->aCountryOfOriginOptions = array_combine($aCountries, $aCountries);
        return $this->aCountryOfOriginOptions;
    }

    /**
     * Walmart has no access data to check - a shop is connected through
     * Config › Account "Connect to Walmart". A shop that is not connected is
     * asked for that instead of the generic "access data seem to be false".
     *
     * @param bool $blResetCache
     * @return bool
     */
    public function isAuthed($blResetCache = false) {
        $blAuthed = parent::isAuthed($blResetCache);
        if (!$blAuthed) {
            $sMd5 = 'authError_'.get_class($this);
            MLMessage::gi()->remove($sMd5);
            MLMessage::gi()->addError(MLI18n::gi()->get('ML_WALMART_ERROR_NOT_CONNECTED'), array('md5' => $sMd5));
        }
        return $blAuthed;
    }

    /**
     * Uncached token/connection details for the account widget.
     * ExpiresAt and SellerId stay empty until the seller-OAuth ACTION exposes them.
     *
     * @return array
     */
    public function getAuthInfo() {
        $aInfo = array(
            'authorized' => false,
            'mode' => '',
            'grantType' => '',
            'sellerId' => '',
            'expiresAt' => '',
        );
        try {
            $aResult = MagnaConnector::gi()->submitRequest(array('ACTION' => 'GetTokenInfo'));
            if (!empty($aResult['DATA'])) {
                $aData = $aResult['DATA'];
                $aInfo['authorized'] = !empty($aData['authorized']);
                $aInfo['mode'] = isset($aData['environment']) ? $aData['environment'] : '';
                $aInfo['grantType'] = isset($aData['grantType']) ? $aData['grantType'] : '';
                $aInfo['sellerId'] = isset($aData['sellerId']) ? $aData['sellerId'] : '';
                // Widget expiry warning tracks the year-long refresh token, not the
                // short-lived access token ('expiresAt'). API sends a unix timestamp;
                // consumers parse via strtotime(), so normalize to a date string.
                $sExpiresAt = isset($aData['refreshTokenExpiresAt']) ? $aData['refreshTokenExpiresAt'] : '';
                if ($sExpiresAt !== '' && is_numeric($sExpiresAt)) {
                    $sExpiresAt = date('Y-m-d H:i:s', (int)$sExpiresAt);
                }
                $aInfo['expiresAt'] = $sExpiresAt;
            }
        } catch (Exception $oEx) {
            // not connected — widget renders the not-connected state
        }
        return $aInfo;
    }

    /**
     * The orders of this marketplace run in the Walmart sandbox. The flag lives only
     * in the magnalister API; asked on every Walmart screen, so cached for a minute.
     *
     * @return bool
     */
    public function isOrdersSandbox() {
        try {
            $aResult = MagnaConnector::gi()->submitRequestCached(array('ACTION' => 'GetTokenInfo'), 60);
            return !empty($aResult['DATA']['ordersSandbox']);
        } catch (Exception $oEx) {
            return false;
        }
    }

    /**
     * Walmart refresh tokens live one year — warn 30 days before expiry.
     * Returns false while ExpiresAt is not exposed by the API layer.
     *
     * @param string $sExpiresAt
     * @return bool
     */
    public function isTokenExpiringSoon($sExpiresAt) {
        if (empty($sExpiresAt)) {
            return false;
        }
        $iExpires = strtotime($sExpiresAt);
        if (empty($iExpires)) {
            return false;
        }
        return ($iExpires - time()) < (30 * 24 * 60 * 60);
    }

    protected function getConfigApiKeysTranslation() {
        $sDate = $this->getConfig('preimport.start');
        //magento tip to find empty date
        $sDate = (preg_replace('#[ 0:-]#', '', $sDate) === '') ? date('Y-m-d') : $sDate;
        $sDate = date('Y-m-d', strtotime($sDate));

        return array(
            'import' => array('api' => 'Orders.Import', 'value' => ($this->getConfig('import') ? 'true' : 'false')),
            'preimport.start' => array('api' => 'Orders.Import.Start', 'value' => $sDate),
        );
    }

    /**
     * An automatic order status sync needs the
     * "shipped" status and a carrier source. Only in the UI, as for eBay: a
     * cron ("do" set) never stops because of it, so stock sync and order
     * import keep running.
     *
     * @param array $aRequiredConfig
     * @return array
     */
    public function addRequiredConfigurationKeys($aRequiredConfig) {
        if (MLRequest::gi()->data('do') !== null) {
            return $aRequiredConfig;
        }
        /* @var $oRules ML_Walmart_Helper_Model_Service_OrderSyncRules */
        $oRules = MLHelper::gi('Model_Service_OrderSyncRules');
        return array_merge($aRequiredConfig, $oRules->requiredConfigKeys(
            $this->getConfig('orderstatus.sync'),
            $this->getConfig('orderstatus.carrier.default')
        ));
    }

    /**
     * Quantity knobs for the stock half of the shared SyncInventory cron and
     * the product-upload stock suggestion (same shape as Otto).
     *
     * @param string|null $sType
     * @return array
     */
    public function getStockConfig($sType = null) {
        $max = $this->getConfig('maxquantity');
        return array(
            'type' => $this->getConfig('quantity.type'),
            'value' => $this->getConfig('quantity.value'),
            'max' => $max > 0 ? $max : null
        );
    }

}
