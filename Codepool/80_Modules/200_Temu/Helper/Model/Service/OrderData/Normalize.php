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

MLFilesystem::gi()->loadClass('Modul_Helper_Model_Service_OrderData_Normalize');

class ML_Temu_Helper_Model_Service_OrderData_Normalize extends ML_Modul_Helper_Model_Service_OrderData_Normalize {

    protected function normalizeAddressSets () {

        $buyerId = isset($this->aOrder['MPSpecific']['BuyerId']) ? $this->aOrder['MPSpecific']['BuyerId'] : '';

        parent::normalizeAddressSets();
        $this->aOrder['AddressSets']['Main']['EMailIdent'] = $this->temuFindCustomerIdent(
            $buyerId,
            $this->aOrder['AddressSets']['Main']['EMail']
        );
        return $this;
    }

    protected function normalizeOrder() {
        parent::normalizeOrder();

        $this->aOrder['Order']['Status'] = MLModule::gi()->getConfig('orderstatus.open');

        foreach ($this->aOrder['Totals'] as $aTotal) {
                $this->aOrder['Order']['Payed'] = true;
                break;
        }
        return $this;
    }

    protected function temuFindCustomerIdent ($sBuyer, $sDefault) {
        if (MLModule::gi()->getConfig('customersync')) {
            $sResult = MLDatabase::getDbInstance()->fetchOne("
                SELECT orderdata
                FROM magnalister_orders
                WHERE orderdata like  '%\"BuyerId\":\"".$sBuyer."\"%'
                AND platform = '".  MLModule::gi()->getMarketPlaceName()."'
                ORDER BY inserttime desc
                LIMIT 1
            ");
            $aResult = json_decode($sResult, true);
            if (
                !empty($aResult)
                && isset($aResult['AddressSets']['Main']['EMail'])
            ) {
                return $aResult['AddressSets']['Main']['EMail'];
            }
        }
        return $sDefault;
    }

    protected function normalizeMpSpecific () {
        parent::normalizeMpSpecific();

        $this->aOrder['MPSpecific']['InternalComment'] =
            sprintf(MLI18n::gi()->get('ML_GENERIC_AUTOMATIC_ORDER_MP_SHORT'), MLModule::gi()->getMarketPlaceName(false) )."\n".
            MLModule::gi()->getMarketPlaceName(false).' '.MLI18n::gi()->get('ML_LABEL_ORDER_ID').': '.$this->aOrder['MPSpecific']['MOrderID']."\n\n"
            .$this->aOrder['Order']['Comments']
        ;

        $this->normalizeShippingLabel();
    }

    /**
     * FEAT-019-P05: Transform raw shipping label fields from API into a single display-ready field.
     * Removes raw ShippingLabelStatus/DownloadLink/ErrorMsg and adds formatted ShippingLabel entry.
     */
    private function normalizeShippingLabel() {
        $sStatus = isset($this->aOrder['MPSpecific']['ShippingLabelStatus'])
            ? $this->aOrder['MPSpecific']['ShippingLabelStatus'] : null;
        $sLink = isset($this->aOrder['MPSpecific']['ShippingLabelDownloadLink'])
            ? $this->aOrder['MPSpecific']['ShippingLabelDownloadLink'] : '';
        $sError = isset($this->aOrder['MPSpecific']['ShippingLabelErrorMsg'])
            ? $this->aOrder['MPSpecific']['ShippingLabelErrorMsg'] : '';

        unset(
            $this->aOrder['MPSpecific']['ShippingLabelStatus'],
            $this->aOrder['MPSpecific']['ShippingLabelDownloadLink'],
            $this->aOrder['MPSpecific']['ShippingLabelErrorMsg']
        );

        if ($sStatus === null) {
            return;
        }

        $this->aOrder['MPSpecific']['ShippingLabel'] = self::formatShippingLabelValue($sStatus, $sLink, $sError);
    }

    /**
     * Formats shipping label status into display-ready HTML.
     * Used by both normalizeMpSpecific (import) and extendSaveOrderData (sync).
     *
     * @param string $sStatus PENDING|CREATING|READY|CACHED|ERROR
     * @param string $sLink Download URL (when CACHED)
     * @param string $sError Error message (when ERROR)
     * @return string Display-ready HTML string
     */
    public static function formatShippingLabelValue($sStatus, $sLink = '', $sError = '') {
        switch ($sStatus) {
            case 'CACHED':
                return '<a href="' . htmlspecialchars($sLink) . '" target="_blank">'
                    . htmlspecialchars(MLI18n::gi()->get('temu_order_label_cached')) . '</a>';
            case 'PENDING':
                return htmlspecialchars(MLI18n::gi()->get('temu_order_label_pending'));
            case 'CREATING':
                return htmlspecialchars(MLI18n::gi()->get('temu_order_label_creating'));
            case 'READY':
                return htmlspecialchars(MLI18n::gi()->get('temu_order_label_ready'));
            case 'ERROR':
                return htmlspecialchars(MLI18n::gi()->get('temu_order_label_error')) . ' — ' . htmlspecialchars($sError);
            default:
                return htmlspecialchars($sStatus);
        }
    }

    /**
     * FEAT-016-P05: Get shipping method code from configuration
     *
     * Handles the 'orderimport.shippingmethod' setting including the textfield option
     * for custom shipping method names.
     *
     * @param array $aTotal Total data from order
     * @return string Shipping method code/name
     */
    protected function getShippingCode($aTotal) {
        $sShippingMethod = MLModule::gi()->getConfig('orderimport.shippingmethod');

        if (!empty($sShippingMethod)) {
            // Handle textfield option for custom shipping method name
            if ('textfield' === $sShippingMethod) {
                $sShipping = MLModule::gi()->getConfig('orderimport.shippingmethod.name');
                return $sShipping === '' ? MLModule::gi()->getMarketPlaceName() : $sShipping;
            }

            return $sShippingMethod;
        }

        // Default to marketplace name
        return MLModule::gi()->getMarketPlaceName();
    }
}
