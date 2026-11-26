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
 * Walmart's GTIN exemption decisions for the merchant:
 * (a) the box above the Inventory table, (b) the line under the prepare
 * form's independent matching block (barcode type "No GTIN"). render(), visible() and statusLine() make no ML
 * calls (tested in 00_Dev/Test); records(), texts() and pairLine() read the
 * API, the category table and the language.
 */
class ML_Walmart_Helper_Model_Listings_GtinExemptionBox {

    /** Text keys of render() / statusLine(); the i18n key is walmart_gtinexemption_<lower case key>. */
    const TEXT_KEYS = array('title', 'producttype', 'brand', 'status', 'reason', 'submitted', 'none',
        'status_APPROVED', 'status_DENIED', 'status_PROCESSING', 'status_NEEDS_INFO', 'status_CLOSED');

    /** Requests Walmart has not decided yet - always in the box. */
    const OPEN_STATUSES = array('PROCESSING', 'NEEDS_INFO');

    /** Days a decided request stays in the box after its last update. */
    const RECENT_DAYS = 30;

    /**
     * The stored decisions (API GetGtinExemptions), optionally of one product
     * type + brand. Fails soft: without the API reply none.
     *
     * @param string $sProductType
     * @param string $sBrand
     * @return array[]
     */
    public function records($sProductType = '', $sBrand = '') {
        $aRequest = array('ACTION' => 'GetGtinExemptions');
        if ($sProductType !== '' && $sBrand !== '') {
            $aRequest['ProductType'] = $sProductType;
            $aRequest['Brand'] = $sBrand;
        }
        try {
            $aResponse = MagnaConnector::gi()->submitRequest($aRequest);
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
            return array();
        }
        return isset($aResponse['DATA']['GtinExemptions']) ? (array)$aResponse['DATA']['GtinExemptions'] : array();
    }

    /**
     * @return array the texts of render() / statusLine() in the shop language
     */
    public function texts() {
        $aText = array();
        foreach (self::TEXT_KEYS as $sKey) {
            $aText[$sKey] = MLI18n::gi()->get('walmart_gtinexemption_'.strtolower($sKey));
        }
        return $aText;
    }

    /**
     * (b) the prepare form's line for a product type + brand, read when the
     * hint renders - never in the form's save loop.
     *
     * @param string $sCategoryId the prepared product type (category id)
     * @param string $sBrand
     * @return string '' while the pair is not known (no product type, several brands)
     */
    public function pairLine($sCategoryId, $sBrand) {
        $sCategoryId = trim((string)$sCategoryId);
        $sBrand = trim((string)$sBrand);
        if ($sCategoryId === '' || $sBrand === '') {
            return '';
        }
        $sProductType = (string)MLDatabase::factory('walmart_categoriesmarketplace')->init(true)
            ->set('categoryid', $sCategoryId)->get('categoryname');
        if ($sProductType === '') {
            return '';
        }
        $aRecords = $this->records($sProductType, $sBrand);
        return $this->statusLine($aRecords ? reset($aRecords) : null, $this->texts());
    }

    /**
     * (a) keeps the box short: open requests, and decided ones updated in the
     * last RECENT_DAYS days.
     *
     * @param array[] $aRecords GetGtinExemptions rows (UpdatedAt in UTC)
     * @param int     $iNow     timestamp
     * @return array[]
     */
    public function visible(array $aRecords, $iNow) {
        $aVisible = array();
        $iFrom = (int)$iNow - self::RECENT_DAYS * 86400;
        foreach ($aRecords as $aRecord) {
            $sUpdated = $this->value($aRecord, 'UpdatedAt');
            if (in_array(strtoupper($this->value($aRecord, 'Status')), self::OPEN_STATUSES, true)
                || ($sUpdated !== '' && strtotime($sUpdated.' UTC') >= $iFrom)) {
                $aVisible[] = $aRecord;
            }
        }
        return $aVisible;
    }

    /**
     * @param array[] $aRecords GetGtinExemptions rows
     * @param array   $aText    texts()
     * @return string '' without records
     */
    public function render(array $aRecords, array $aText) {
        if (!$aRecords) {
            return '';
        }
        $sRows = '';
        foreach ($aRecords as $aRecord) {
            $sRows .= '<tr>'
                .'<td>'.$this->escape($this->value($aRecord, 'ProductType')).'</td>'
                .'<td>'.$this->escape($this->value($aRecord, 'Brand')).'</td>'
                .'<td>'.$this->escape($this->statusLabel($this->value($aRecord, 'Status'), $aText)).'</td>'
                .'<td>'.$this->escape($this->value($aRecord, 'StatusReason')).'</td>'
                .'<td>'.$this->escape($this->value($aRecord, 'SubmissionTime')).'</td>'
                .'</tr>';
        }
        return '<div class="ml-walmart-gtinexemptions"><h3>'.$this->escape($aText['title']).'</h3>'
            .'<table class="datagrid"><thead><tr>'
            .'<th>'.$this->escape($aText['producttype']).'</th><th>'.$this->escape($aText['brand']).'</th>'
            .'<th>'.$this->escape($aText['status']).'</th><th>'.$this->escape($aText['reason']).'</th>'
            .'<th>'.$this->escape($aText['submitted']).'</th>'
            .'</tr></thead><tbody>'.$sRows.'</tbody></table></div>';
    }

    /**
     * @param array|null $aRecord the pair's record, null when none is known
     * @param array      $aText   texts()
     * @return string plain text (the caller escapes)
     */
    public function statusLine($aRecord, array $aText) {
        if (!is_array($aRecord)) {
            return $aText['none'];
        }
        $sLine = $this->value($aRecord, 'ProductType').' / '.$this->value($aRecord, 'Brand').': '
            .$this->statusLabel($this->value($aRecord, 'Status'), $aText);
        $sTime = $this->value($aRecord, 'SubmissionTime');
        return ($sTime === '') ? $sLine : $sLine.' ('.$sTime.' UTC)';
    }

    /**
     * @param string $sStatus Walmart's status
     * @param array  $aText
     * @return string the label, Walmart's value for an unknown status
     */
    protected function statusLabel($sStatus, array $aText) {
        $sKey = 'status_'.strtoupper($sStatus);
        return isset($aText[$sKey]) ? $aText[$sKey] : $sStatus;
    }

    /**
     * @param array  $aRecord
     * @param string $sKey
     * @return string
     */
    protected function value(array $aRecord, $sKey) {
        return isset($aRecord[$sKey]) ? trim((string)$aRecord[$sKey]) : '';
    }

    /**
     * @param string $sText
     * @return string
     */
    protected function escape($sText) {
        return htmlspecialchars((string)$sText, ENT_QUOTES, 'UTF-8');
    }
}
