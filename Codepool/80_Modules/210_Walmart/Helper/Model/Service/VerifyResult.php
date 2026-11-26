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

/**
 * Maps one VerifyAddItems reply onto the prepare rows of the page: every SKU gets its own Verified / PrepareError, and a SKU
 * on several rows (duplicate shop SKUs) updates all of them. No ML calls:
 * tested in 00_Dev/Test.
 */
class ML_Walmart_Helper_Model_Service_VerifyResult {

    /**
     * @param array       $aResponse       the reply (getResponse()); DATA without Success/Failed = no answer
     * @param array       $aSkuProductIds  sku => product ids
     * @param array       $aBuildErrors    sku => lines of variants that could not be built
     * @param string|null $sTransportError why the call gave no per-SKU answer
     * @return array array(
     *     'rows'      => productId => array('status' => 'OK'|'ERROR'|'OPEN', 'lines' => string[]),
     *     'warnings'  => sku => string[] "field: message",
     *     'unchecked' => string[] SKUs checked without the productType spec)
     */
    public function map(array $aResponse, array $aSkuProductIds, array $aBuildErrors, $sTransportError) {
        $aData = (isset($aResponse['DATA']) && is_array($aResponse['DATA'])) ? $aResponse['DATA'] : array();
        $blAnswered = array_key_exists('Success', $aData) || array_key_exists('Failed', $aData);
        $aErrors = $this->keyedLines(isset($aData['Errors']) ? $aData['Errors'] : array());
        $aRows = array();
        foreach ($aSkuProductIds as $sSku => $aProductIds) {
            $aOutcome = $this->outcome((string)$sSku, $aBuildErrors, $aErrors, $blAnswered, $sTransportError);
            foreach ((array)$aProductIds as $iProductId) {
                $aRows[$iProductId] = $aOutcome;
            }
        }
        return array(
            'rows' => $aRows,
            'warnings' => $this->warningLines(isset($aData['Warnings']) ? $aData['Warnings'] : array()),
            'unchecked' => isset($aData['SpecUnchecked']) ? array_values(array_map('strval', (array)$aData['SpecUnchecked'])) : array(),
        );
    }

    /**
     * Input errors of the form win: such a row is ERROR even when
     * Walmart would accept the rest; the input lines come first.
     *
     * @param array $aRows        map()['rows']
     * @param array $aParseErrors productId => lines
     * @return array
     */
    public function withParseErrors(array $aRows, array $aParseErrors) {
        foreach ($aParseErrors as $iProductId => $aLines) {
            $aPrevious = isset($aRows[$iProductId]) ? $aRows[$iProductId]['lines'] : array();
            $aRows[$iProductId] = array(
                'status' => 'ERROR',
                'lines' => array_values(array_unique(array_merge($aLines, $aPrevious))),
            );
        }
        return $aRows;
    }

    /**
     * @param string      $sSku
     * @param array       $aBuildErrors
     * @param array       $aErrors         sku => lines of the reply
     * @param bool        $blAnswered
     * @param string|null $sTransportError
     * @return array array('status' => ..., 'lines' => ...)
     */
    protected function outcome($sSku, array $aBuildErrors, array $aErrors, $blAnswered, $sTransportError) {
        if (isset($aBuildErrors[$sSku])) {
            return array('status' => 'ERROR', 'lines' => array_values($aBuildErrors[$sSku]));
        }
        if (!$blAnswered) {
            return array('status' => 'OPEN', 'lines' => array('verify: '.$this->transportReason($sTransportError)));
        }
        if (isset($aErrors[$sSku])) {
            return array('status' => 'ERROR', 'lines' => $aErrors[$sSku]);
        }
        return array('status' => 'OK', 'lines' => array());
    }

    /**
     * MagnaConnector ends every FATAL text with <br>, and the lines are escaped
     * wherever they are shown: the tags go, a line break becomes a space.
     *
     * @param string|null $sTransportError
     * @return string
     */
    protected function transportReason($sTransportError) {
        $sReason = trim(strip_tags(preg_replace('/<br\s*\/?>/i', ' ', (string)$sTransportError)));
        return ($sReason === '') ? 'no answer from the API' : $sReason;
    }

    /**
     * @param mixed $mBySku sku => lines (numeric SKUs arrive as integer keys)
     * @return array string sku => string[]
     */
    protected function keyedLines($mBySku) {
        $aOut = array();
        foreach ((array)$mBySku as $sSku => $aLines) {
            $aOut[(string)$sSku] = array_values(array_map('strval', (array)$aLines));
        }
        return $aOut;
    }

    /**
     * @param mixed $mBySku sku => array(field => message)
     * @return array sku => "field: message" lines
     */
    protected function warningLines($mBySku) {
        $aOut = array();
        foreach ((array)$mBySku as $sSku => $aFields) {
            foreach ((array)$aFields as $sField => $sMessage) {
                $aOut[(string)$sSku][] = $sField.': '.$sMessage;
            }
        }
        return $aOut;
    }
}
