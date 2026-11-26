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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/**
 * Builds the one-line explanations a SyncOrderStatus run streams for states that used to
 * produce no output at all.
 *
 * Before this helper existed, a run whose order status sync was switched off, or that had no
 * out-of-sync orders, or whose API call failed, printed nothing between "start sync" and
 * "end sync" - the run looked identical to a successful one.
 *
 * Deliberately pure: no MLModule, no database, no stream, so the wording can be unit tested
 * directly. Callers decide when to print and are still responsible for their MLLog entries.
 *
 * Production code in this repository must stay PHP 5.6 compatible.
 */
class ML_Modul_Helper_Model_Service_SyncOrderStatusMessage {

    /**
     * @param mixed $mConfiguredValue value of getConfig('orderstatus.sync')
     * @return string
     */
    public function syncDisabled($mConfiguredValue) {
        $sValue = ($mConfiguredValue === null || $mConfiguredValue === '')
            ? 'not configured'
            : (string)$mConfiguredValue;

        return 'Skipped: order status sync is "'.$sValue.'"';
    }

    /**
     * @return string
     */
    public function nothingToDo() {
        return 'Nothing to do: no orders out of sync';
    }

    /**
     * skipAOModifyOrderProcessing() is overridden by marketplace modules as well as shop modules
     * (Amazon skips AFN orders there, for example), so the line does not name either one.
     *
     * @param mixed $mOrderId marketplace order id, may be missing
     * @return string
     */
    public function orderSkipped($mOrderId) {
        return 'Order '.$this->formatOrderId($mOrderId).' skipped by module rule';
    }

    /**
     * @param mixed  $mOrderId marketplace order id, may be missing
     * @param string $sMessage exception message
     * @param string $sLogKey  MLLog key holding the backtrace
     * @return string
     */
    public function orderException($mOrderId, $sMessage, $sLogKey) {
        return 'Order '.$this->formatOrderId($mOrderId).': exception during synchronization: '
            .$this->formatMessage($sMessage).' (see log '.$sLogKey.')';
    }

    /**
     * @param string $sAction  API action, e.g. ConfirmShipment
     * @param string $sMessage exception message
     * @param string $sLogKey  MLLog key holding request and backtrace
     * @return string
     */
    public function apiFailed($sAction, $sMessage, $sLogKey) {
        return 'API "'.$sAction.'" failed: '.$this->formatMessage($sMessage)
            .' (see log '.$sLogKey.')';
    }

    /**
     * Covers every _WrongConfiguration case: an unresolvable carrier, an unmatched carrier row,
     * more than one fallback row. The $sProblem texts already name the setting, so the prefix
     * stays neutral rather than claiming every one of them is a carrier failure.
     *
     * @param string $sProblem same text that goes into the WrongConfiguration log
     * @return string
     */
    public function wrongConfiguration($sProblem) {
        return 'Configuration problem: '.$sProblem;
    }

    /**
     * The always-printed exception line. Carries the basename only: the full path is noise in a
     * browser window and exposes the shop's directory layout. blDebug still prints the full path
     * separately.
     *
     * @param string $sMessage
     * @param string $sFile
     * @param int    $iLine
     * @return string
     */
    public function exceptionLine($sMessage, $sFile, $iLine) {
        return 'Exception: '.$this->formatMessage($sMessage)
            .' ('.basename($sFile).':'.$iLine.')';
    }

    /**
     * @param mixed $mOrderId
     * @return string
     */
    protected function formatOrderId($mOrderId) {
        return ($mOrderId === null || $mOrderId === '') ? '<unknown>' : (string)$mOrderId;
    }

    /**
     * @param mixed $sMessage
     * @return string
     */
    protected function formatMessage($sMessage) {
        return ($sMessage === null || $sMessage === '') ? '<no message>' : (string)$sMessage;
    }
}
