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

class ML_Temu_Model_Modul extends ML_Modul_Model_Modul_Abstract
{

    /**
     *
     * @var array $aPrice list of ML_Shop_Model_Price_Interface
     */
    protected $aPrice = array(
        'fixed' => null,
        'chinese' => null,
        'buyitnow' => null,
    );

    protected $aRequiredMatchingCarrierConfig = array(
        'orderstatus.returncarrier.matching' => '_config_order',
        'orderstatus.sendcarrier.matching' => '_config_order',
        'orderstatus.forwardercarrier.matching' => '_config_order',
    );

    protected $aRequiredShippingAddressConfig = array(
        'orderstatus.shippedaddress.city' => '_config_order',
        'orderstatus.shippedaddress.zip' => '_config_order',
    );

    /**
     * better cache it, for exceptions in temu-api
     * @var string side id
     */
    protected $sTemuSiteId = null;

    private $lastestAppVersion = 'v0';
    private $currentAppVersion = 'v0';

    /**
     * Returns regional units (currency, weight unit, volume unit) based on the seller's SiteID.
     * Caches auth info to avoid repeated API calls during bulk operations.
     *
     * @return array('currency' => string, 'weightUnit' => string, 'volumeUnit' => string)
     */
    public function getRegionalUnits()
    {
        static $aRegionalUnits = null;
        if ($aRegionalUnits !== null) {
            return $aRegionalUnits;
        }

        $aMapping = array(
            '105' => array('currency' => 'EUR', 'weightUnit' => 'g', 'volumeUnit' => 'cm'), // EU
            '100' => array('currency' => 'USD', 'weightUnit' => 'lb', 'volumeUnit' => 'in'), // US
            '102' => array('currency' => 'GBP', 'weightUnit' => 'g', 'volumeUnit' => 'cm'), // UK
            '108' => array('currency' => 'JPY', 'weightUnit' => 'g', 'volumeUnit' => 'cm'), // JP
            '109' => array('currency' => 'KRW', 'weightUnit' => 'g', 'volumeUnit' => 'cm'), // KR
        );

        $aDefault = array('currency' => 'EUR', 'weightUnit' => 'g', 'volumeUnit' => 'cm');

        try {
            $aAuthInfo = $this->getAuthInfo();
            $sSiteId = isset($aAuthInfo['regionId']) ? (string)$aAuthInfo['regionId'] : '';
            $aRegionalUnits = isset($aMapping[$sSiteId]) ? $aMapping[$sSiteId] : $aDefault;
        } catch (Exception $oEx) {
            $aRegionalUnits = $aDefault;
        }

        return $aRegionalUnits;
    }

    public function getConfig($sName = null)
    {
        if ($sName === 'lang') {
            // Read the persisted selection first; only fall back to the shop's
            // first language when nothing has been saved yet. Previously this
            // branch always returned the shop's first language, so a saved
            // "Sprache" value was ignored and reverted on every page reload.
            $mReturn = parent::getConfig($sName);
            if (empty($mReturn)) {
                $lang = array_keys(MLFormHelper::getShopInstance()->getDescriptionValues());
                $mReturn = current($lang);
            }
        } else if ($sName === 'currency') {
            $aUnits = $this->getRegionalUnits();
            $mReturn = $aUnits['currency'];
        } else {
            $mReturn = parent::getConfig($sName);
        }

        if ($sName === null) {// get all configuration related to this marketplace
            $mReturn['currency'] = $this->getConfig('currency');
            $mReturn['lang'] = $this->getConfig('lang');
        }

        return $mReturn;
    }

    public function getMarketPlaceName($blIntern = true)
    {
        return $blIntern ? 'temu' : MLI18n::gi()->get('sModuleNameTemu');
    }

    public function hasStore()
    {
        try {
            $aStore = MagnaConnector::gi()->submitRequestCached(array('ACTION' => 'HasStore'), 30 * 60);
            //$blHasStore = $aStore['DATA']['Answer'] == 'True';
            return $aStore['DATA'];
        } catch (Exception $oEx) { //no store
            return false;
        }
    }

    public function isAuthed($blResetCache = false)
    {
        if (MLSetting::gi()->blSkipMarketplaceIsAuthed) {
            return true;
        }
        $aSettings = MLSetting::gi()->get('aModules');
        foreach (array_keys($this->getAuthKeys($aSettings)) as $sAuthkey) {
            if ($this->getConfig($sAuthkey) === null) {
                return false;
            }
        }
        if ($blResetCache) {
            MLCache::gi()->delete(strtoupper(__class__).'__'.$this->getMarketPlaceId().'_authed');
        }
        if (!MLCache::gi()->exists(strtoupper(__class__).'__'.$this->getMarketPlaceId().'_authed')) {
            $sCachKey = md5(json_encode(MagnaConnector::gi()->getAddRequestsProps()));
            if(isset(self::$aIsAuthedErrorCaches[$sCachKey])){
                return false;
            }
            try {
                MagnaConnector::gi()->submitRequest(array(
                    'ACTION' => 'IsAuthed',
                ), $blResetCache);
                MLCache::gi()->set(strtoupper(__class__).'__'.$this->getMarketPlaceId().'_authed', true,  8 * 60 * 60);
                MLMessage::gi()->remove('authError_'.get_class($this));
            } catch (MagnaException $oEx) {
                self::$aIsAuthedErrorCaches[$sCachKey] = $oEx;
                $oEx->setCriticalStatus(false);
                MLMessage::gi()->addDebug($oEx);
                MLMessage::gi()->addError(
                    sprintf(MLI18n::gi()->get('ML_MAGNACOMPAT_ERROR_ACCESS_DENIED'), MLModule::gi()->getMarketPlaceName(false)),
                    array('md5' => 'authError_' . get_class($this))
                );
                return false;
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
                return false;
            }
        }
        return true;
    }

    /**
     * Return the lastest available app version
     *
     * @return string
     * @see self::isAuthed()
     */
    public function getLastestAppVersion()
    {
        return $this->lastestAppVersion;
    }

    /**
     * @return string
     */
    public function getCurrentAppVersion()
    {
        return $this->currentAppVersion;
    }

    /**
     * Gets detailed authorization information for UI display.
     *
     * @return array Authorization details including mall ID, expiration, etc.
     */
    public function getAuthInfo()
    {
        try {
            $aResult = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'IsAuthed',
            ));
        } catch (MagnaException $oEx) {
            // A shop that is not connected gets STATUS=ERROR, which the
            // connector turns into an exception - but its payload is the reply
            // we want: it says why the last attempt failed, which is the only
            // place that reason is available to the UI.
            $aResponse = $oEx->getResponse();
            $aResult = is_array($aResponse) ? $aResponse : array();
        } catch (Exception $oEx) {
            $aResult = array();
        }

        if (isset($aResult['DATA']) && is_array($aResult['DATA'])) {
            return array(
                'authorized' => isset($aResult['DATA']['Authorized']) ? (bool)$aResult['DATA']['Authorized'] : false,
                'mallId' => isset($aResult['DATA']['MallId']) ? $aResult['DATA']['MallId'] : '',
                'expiresAt' => isset($aResult['DATA']['ExpiresAt']) ? $aResult['DATA']['ExpiresAt'] : '',
                'region' => isset($aResult['DATA']['Region']) ? $aResult['DATA']['Region'] : '',
                'message' => isset($aResult['DATA']['Message']) ? $aResult['DATA']['Message'] : '',
                'regionId' => isset($aResult['DATA']['RegionId']) ? $aResult['DATA']['RegionId'] : '',
                // null means "not known", e.g. a shop authorized before the
                // scope list was recorded, or a cached reply from before the
                // API started sending it. The UI hides the row then instead
                // of claiming the permission is missing.
                'priceChangeScopeGranted' => isset($aResult['DATA']['PriceChangeScopeGranted'])
                    ? (bool)$aResult['DATA']['PriceChangeScopeGranted']
                    : null,
                // Why the last connection attempt failed, e.g. a region
                // mismatch or a permission the seller did not grant. Keyed
                // error_code / error_message.
                'lastError' => isset($aResult['DATA']['LastError']) && is_array($aResult['DATA']['LastError'])
                    ? $aResult['DATA']['LastError']
                    : array(),
            );
        }

        return array(
            'authorized' => false,
            'mallId' => '',
            'expiresAt' => '',
            'region' => '',
            'message' => '',
            'priceChangeScopeGranted' => null,
            'lastError' => array(),
        );
    }

    /**
     * Checks if the token is expiring soon (within 7 days).
     *
     * @param string $sExpiresAt Expiration datetime string
     * @return bool True if token expires within 7 days
     */
    public function isTokenExpiringSoon($sExpiresAt)
    {
        if (empty($sExpiresAt)) {
            return false;
        }

        $iExpiresTimestamp = strtotime($sExpiresAt);
        $iWarningThreshold = 7 * 24 * 60 * 60; // 7 days in seconds

        return ($iExpiresTimestamp - time()) < $iWarningThreshold;
    }


    public function getDaysValue()
    {
        $oI18n = MLI18n::gi();
        return array(
            '0' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_X'),
            '1' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_0'),
            '2' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_1'),
            '4' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_2'),
            '5' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_3'),
            '6' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_4'),
            '7' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_5'),
            '8' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_6'),
            '9' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_7'),
            '10' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_8'),
            '11' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_9'),
            '12' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_10'),
            '13' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_13'),
            '14' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_14'),
            '15' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_15'),
            '16' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_16'),
            '17' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_17'),
            '18' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_18'),
            '19' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_19'),
            '20' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_20'),
            '21' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_21'),
            '22' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_22'),
            '23' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_23'),
            '24' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_24'),
            '25' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_25'),
            '26' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_26'),
            '27' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_27'),
            '28' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_28'),
            '29' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_29'),
            '30' => $oI18n->get('ML_TEMU_LABEL_LISTINGDURATION_DAYS_30'),
        );
    }

    public function getStockConfig($sType = null)
    {
        $max = $this->getConfig('maxquantity');
        return array(
            'type' => $this->getConfig('quantity.type'),
            'value' => $this->getConfig('quantity.value'),
            'max' => $max > 0 ? $max : null
        );
    }

    /**
     * Canonical interpretation of the Buy-Shipping checkbox. A stored/submitted
     * string 'false'/'0'/'' (or a real false/null) means OFF. This is the SINGLE source of
     * truth shared by the config→API mapping, the order-status pre-check, the per-order guard
     * and the config-screen validation, so plugin-side routing never disagrees with the
     * FulfillmentMode synchronised to the API. Without it, PHP truthiness treats the string
     * 'false' as enabled and the plugin would validate 'self' while the API is set to 'auto'.
     *
     * @param mixed $mValue Raw config/form value
     * @return bool
     */
    public static function isBuyShippingEnabled($mValue)
    {
        return !in_array($mValue, array('', '0', 0, 'false', false, null), true);
    }

    /**
     * @return array('configKeyName'=>array('api'=>'apiKeyName', 'value'=>'currentSantizedValue'))
     */
    protected function getConfigApiKeysTranslation()
    {
        $sDate = $this->getConfig('preimport.start');
        //magento tip to find empty date
        $sDate = (preg_replace('#[ 0:-]#', '', $sDate) === '') ? date('Y-m-d') : $sDate;
        $sDate = date('Y-m-d', strtotime($sDate));

        // Checked = use Buy Shipping when assigned by Temu (auto mode).
        // Unchecked (default) = force Self-Fulfillment for all orders.
        $sFulfillmentMode = self::isBuyShippingEnabled($this->getConfig('orderstatus.temu.usebuyshipping')) ? 'auto' : 'self';

        return array(
            'import' => array('api' => 'Orders.Import', 'value' => ($this->getConfig('import') ? 'true' : 'false')),
            'preimport.start' => array('api' => 'Orders.Import.Start', 'value' => $sDate),
            // Sync fulfillment config to API
            'orderstatus.temu.usebuyshipping' => array('api' => 'Orders.FulfillmentMode', 'value' => $sFulfillmentMode),
            'orderstatus.temu.warehouseid' => array('api' => 'Orders.WarehouseId', 'value' => $this->getConfig('orderstatus.temu.warehouseid')),
            'orderstatus.temu.buyshipping.weightamount' => array('api' => 'Orders.BuyShipping.DefaultWeight', 'value' => $this->getConfig('orderstatus.temu.buyshipping.weightamount')),
            'orderstatus.temu.buyshipping.weightunit' => array('api' => 'Orders.BuyShipping.WeightUnit', 'value' => $this->getConfig('orderstatus.temu.buyshipping.weightunit')),
            'orderstatus.temu.buyshipping.length' => array('api' => 'Orders.BuyShipping.DefaultLength', 'value' => $this->getConfig('orderstatus.temu.buyshipping.length')),
            'orderstatus.temu.buyshipping.width' => array('api' => 'Orders.BuyShipping.DefaultWidth', 'value' => $this->getConfig('orderstatus.temu.buyshipping.width')),
            'orderstatus.temu.buyshipping.height' => array('api' => 'Orders.BuyShipping.DefaultHeight', 'value' => $this->getConfig('orderstatus.temu.buyshipping.height')),
            'orderstatus.temu.buyshipping.dimensionunit' => array('api' => 'Orders.BuyShipping.DimensionUnit', 'value' => $this->getConfig('orderstatus.temu.buyshipping.dimensionunit')),
            'orderstatus.temu.buyshipping.shiplater' => array('api' => 'Orders.BuyShipping.ShipLater', 'value' => $this->getConfig('orderstatus.temu.buyshipping.shiplater') ? 'true' : 'false'),
            'orderstatus.temu.buyshipping.logisticstype' => array('api' => 'Orders.BuyShipping.LogisticsType', 'value' => $this->getConfig('orderstatus.temu.buyshipping.logisticstype')),
            'orderstatus.sendcarrier.select' => array('api' => 'Orders.CarrierId', 'value' => $this->getConfig('orderstatus.sendcarrier.select')),
        );
    }

    public function isConfigured()
    {
        $bReturn = parent::isConfigured();
        $sCurrency = $this->getConfig('currency');
        $aFields = MLRequest::gi()->data('field');
        if (!MLHttp::gi()->isAjax() && $aFields !== null && isset($aFields['currency'])) { // saving new site in configuration
            $sCurrency = $aFields['currency'];
        }
        if (!empty($sCurrency) && !array_key_exists($sCurrency, MLCurrency::gi()->getList())) {
            MLMessage::gi()->addWarn(sprintf(MLI18n::gi()->ML_GENERIC_ERROR_CURRENCY_NOT_IN_SHOP, $sCurrency));
            return false;
        }

        return $bReturn;
        $missingConfigKeys = array();
//        foreach ($this->aRequiredMatchingCarrierConfig as $sName => $sController) {
//            $configData = $this->getConfig($sName);
//            if (is_array($configData)) {
//                foreach ($configData as $value) {
//                    if ($value !== '' && ($value['marketplaceCarrier'] === '' || $value['shopCarrier'] === '') && !in_array($sName, $missingConfigKeys)) {
//                        $missingConfigKeys[$sName] = $sController;
//                    }
//                }
//            }
//        }
//
//        foreach ($this->aRequiredShippingAddressConfig as $name => $sController) {
//            $configData = $this->getConfig($name);
//            if (is_array($configData)) {
//                foreach ($configData as $value) {
//                    if ($value === '' && !in_array($name, $missingConfigKeys)) {
//                        $missingConfigKeys[$name] = $sController;
//                    }
//                }
//            }
//        }
        $aRequest = MLRequest::gi()->data();
        if (count($missingConfigKeys) != 0 && strpos($aRequest['controller'], '_config') === false && !isset($aRequest['field'])) {
            MLMessage::gi()->addDebug($this->getMarketPlaceName() . '(' . $this->getMarketPlaceId() . ') missing ' . (count($missingConfigKeys)) . ' config-keys.', $missingConfigKeys);
            MLHttp::gi()->redirect(MLHttp::gi()->getUrl(array(
                'controller' => $this->getMarketPlaceName() . ':' . $this->getMarketPlaceId() . current($missingConfigKeys)
            )));
            return false;
        } else {
            return $bReturn;
        }
    }

    public function getTemuCancellationReasons()
    {
        try {
            $result = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetCancellationReasons',
            ));

            if (isset($result['DATA'])) {
                return $result['DATA'];
            }
        } catch (MagnaException $e) {
        }
        return array('noselection' => MLI18n::gi()->ML_ERROR_API);
    }

    public function getTemuOptionsConfiguration($filter)
    {
        // For Carriers filter, try to use the new GetCarrierList action first
        if ($filter === 'Carriers') {
            try {
                $result = MagnaConnector::gi()->submitRequestCached(array(
                    'ACTION' => 'GetCarrierList',
                ), 30 * 60);

                if (isset($result['DATA']['Carriers']) && is_array($result['DATA']['Carriers'])) {
                    $carriers = array();
                    foreach ($result['DATA']['Carriers'] as $carrier) {
                        $carrierId = isset($carrier['CarrierId']) ? $carrier['CarrierId'] : '';
                        $carrierName = isset($carrier['CarrierName']) ? $carrier['CarrierName'] : '';
                        if (!empty($carrierId)) {
                            $carriers[$carrierId] = $carrierName;
                        }
                    }
                    if (!empty($carriers)) {
                        return array('Carriers' => $carriers);
                    }
                }
            } catch (MagnaException $e) {
                // Fall back to GetOptionsConfiguration
            }
        }

        // Fallback to original GetOptionsConfiguration for backward compatibility
        $request = array(
            'ACTION' => 'GetOptionsConfiguration',
            'FILTER' => $filter,
        );

        try {
            $result = MagnaConnector::gi()->submitRequestCached($request);

            if (isset($result['DATA'])) {
                return $result['DATA'];
            }
        } catch (MagnaException $e) {
        }

        return array($filter => array(MLI18n::gi()->ML_ERROR_API));
    }

    /**
     * Groups the API's warehouse list into option groups by the country each warehouse
     * ships from.
     *
     * A Temu mall can hold warehouses in several countries and the same warehouse name
     * may exist in more than one of them, so a flat list makes it easy to confirm
     * shipments from the wrong warehouse. The select view turns a nested array into an
     * option group; the option value stays the warehouse id, so configurations saved
     * before this grouping keep working unchanged.
     *
     * Insertion order is kept rather than sorted again: the API already orders the list
     * with the seller's own market first and the rest by country.
     *
     * @param array $aWarehouses DATA.Warehouses as the API sends it
     * @return array Country name => (warehouse id => label)
     */
    public static function groupWarehousesByCountry($aWarehouses)
    {
        if (!is_array($aWarehouses)) {
            return array();
        }

        $aGrouped = array();
        foreach ($aWarehouses as $aWarehouse) {
            if (!is_array($aWarehouse) || empty($aWarehouse['WarehouseId'])) {
                continue;
            }

            $sWarehouseId = $aWarehouse['WarehouseId'];
            $sGroup = (isset($aWarehouse['CountryName']) && $aWarehouse['CountryName'] !== '')
                ? $aWarehouse['CountryName']
                : MLI18n::gi()->get('ML_TEMU_WAREHOUSE_GROUP_OTHER_COUNTRY');

            $aGrouped[$sGroup][$sWarehouseId] =
                (isset($aWarehouse['WarehouseName']) && $aWarehouse['WarehouseName'] !== '')
                    ? $aWarehouse['WarehouseName']
                    : $sWarehouseId;
        }

        // Warehouses sharing a name inside one country would be indistinguishable
        // options; where that happens the id is what tells them apart.
        foreach ($aGrouped as $sGroup => $aItems) {
            $aCounts = array_count_values($aItems);
            foreach ($aItems as $sWarehouseId => $sLabel) {
                if ($aCounts[$sLabel] > 1) {
                    $aGrouped[$sGroup][$sWarehouseId] = $sLabel . ' (' . $sWarehouseId . ')';
                }
            }
        }

        return $aGrouped;
    }

    /**
     * Get list of warehouses from Temu API, grouped by the country they ship from.
     *
     * @return array Country name => (warehouse id => label); empty when the API is unreachable
     */
    public function getTemuWarehouses()
    {
        try {
            $result = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetWarehouseList',
            ), 30 * 60);

            if (isset($result['DATA']['Warehouses']) && is_array($result['DATA']['Warehouses'])) {
                return self::groupWarehousesByCountry($result['DATA']['Warehouses']);
            }
        } catch (MagnaException $e) {
        }

        return array();
    }

    /**
     * Get the Temu region configuration used by the account connection flow.
     *
     * The list lives in the API config (MarketPlaces/Temu/.config.php) instead of in
     * the plugin, so a new or changed Temu market no longer requires a plugin release.
     * Each region holds regionId, siteId, dataArea, name and currency. The API also
     * provides the default region so both the dropdown and direct AJAX requests use
     * the same centrally managed configuration.
     *
     * Returns an empty region list and default when the API is unreachable - same
     * behavior as getTemuWarehouses() above: the dropdown stays empty rather than
     * offering a stale local copy. Only successful requests are cached, so this
     * recovers by itself on the next page load.
     *
     * @param bool $blCachePurge Force a fresh request instead of using the cached list
     * @return array Array with regions keyed by country code and a validated default
     */
    public function getTemuRegionsConfiguration($blCachePurge = false)
    {
        try {
            $result = MagnaConnector::gi()->submitRequestCached(array(
                'ACTION' => 'GetAvailableRegions',
            ), 6 * 60 * 60, $blCachePurge);

            if (isset($result['DATA']['Regions']) && is_array($result['DATA']['Regions'])) {
                $aRegions = $result['DATA']['Regions'];
                $sDefaultRegion = isset($result['DATA']['Default']) && is_string($result['DATA']['Default'])
                    ? $result['DATA']['Default']
                    : '';

                if (!isset($aRegions[$sDefaultRegion])) {
                    if (isset($aRegions['DE'])) {
                        // Preserve the previous plugin default for older API responses.
                        $sDefaultRegion = 'DE';
                    } else {
                        $aRegionCodes = array_keys($aRegions);
                        $sDefaultRegion = empty($aRegionCodes) ? '' : reset($aRegionCodes);
                    }
                }

                return array(
                    'regions' => $aRegions,
                    'default' => $sDefaultRegion,
                );
            }
        } catch (MagnaException $e) {
        }

        return array(
            'regions' => array(),
            'default' => '',
        );
    }

    /**
     * Get the list of Temu regions (countries) a seller can transact in.
     *
     * @param bool $blCachePurge Force a fresh request instead of using the cached list
     * @return array Regions keyed by country code, empty array on failure
     */
    public function getTemuRegions($blCachePurge = false)
    {
        $aRegionConfiguration = $this->getTemuRegionsConfiguration($blCachePurge);

        return $aRegionConfiguration['regions'];
    }

    /**
     * if attribute name in GetCategoryDetail contains some specific character, those are not allowed in jquery selector,
     * it is better to encode them by preparation and attribute matching to hex, and by add-item we can decode them to real name
     * @return bool
     */
    public function isNeededPackingAttrinuteName()
    {
        return true;
    }

    /**
     * Import for Order Status Sync of Prestashop
     *
     * @return string[]
     */
    public function getStatusConfigurationKeyToBeConfirmedOrCanceled()
    {
        return array(
            'orderstatus.shipped',
            'orderstatus.canceled',
        );
    }

    /**
     * @inheritDoc
     */
    public function getPriceConfigurationUrlPostfix()
    {
        return '_priceandstock';
    }

    public function getListOfConfigurationKeysNeedShopValidationOnlyActive()
    {
        return array(
            'orderimport.paymentmethod' => 'config_order',
            'orderimport.shippingmethod' => 'config_order',
        );
    }

    /**
     * Checks whether an old shipping carrier configuration exists, if this is the case redirect to configuration
     * */
    public function addRequiredConfigurationKeys($aRequiredConfig)
    {
        $carrier = MLModule::gi()->getConfig('orderstatus.carrier');
        $sendCarrier = MLModule::gi()->getConfig('orderstatus.sendcarrier.select');

        if (!empty($carrier) && empty($sendCarrier)) {
            MLHttp::gi()->redirect(MLHttp::gi()->getUrl(array(
                'controller' => $this->getMarketPlaceName() . ':' . $this->getMarketPlaceId() . '_config_order')));
            MLMessage::gi()->addWarn('Temu: Shipping carrier must be reconfigured after update');
        } elseif (!empty($carrier) && !empty($sendCarrier)) {
            MLDatabase::factory('config')
                ->set('mpId', MLModule::gi()->getMarketPlaceId())
                ->set('mkey', 'orderstatus.carrier')
                ->delete();
        }
        return $aRequiredConfig;
    }
}
