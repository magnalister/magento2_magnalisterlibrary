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
 * The Status cell of the Inventory tab: the display status the
 * API derives from Walmart's status axes (DisplayLabel) and,
 * below it, why - our last feed error (LastError) or Walmart's reasons for an
 * unpublished item. No ML calls: tested in 00_Dev/Test.
 */
class ML_Walmart_Helper_Model_Listings_InventoryStatus {

    /**
     * No LastError below these: queued again, the error of the previous upload
     * is outdated; still processing, the API keeps the bare status (INPROGRESS).
     */
    protected $aWithoutLastError = array('pending_creation', 'pending_update', 'publishing');

    /**
     * The reasons can be long (Walmart's texts run to several lines), so they
     * are not printed in the cell: an info icon before the label shows them as
     * a tooltip on hover and in a dialog on click (magnalister.walmart.inventory.js).
     *
     * @param array  $aItem        GetInventory row
     * @param string $sInfoIconUrl URL of the info icon, '' for a text sign
     * @return string|null the table cell, null without a DisplayLabel (older API: the caller falls back)
     */
    public function cell(array $aItem, $sInfoIconUrl = '') {
        $sLabel = isset($aItem['DisplayLabel']) ? trim((string)$aItem['DisplayLabel']) : '';
        if ($sLabel === '') {
            return null;
        }
        $aReasons = $this->reasons($aItem);
        if (!$aReasons) {
            return '<td>'.$this->escape($sLabel).'</td>';
        }
        $sIcon = ($sInfoIconUrl !== '')
            ? '<img src="'.$this->escape($sInfoIconUrl).'" alt="" />'
            : '<span class="ml-walmart-status-info-sign">&#9432;</span>';
        return '<td><span class="ml-info-tooltip ml-walmart-status-info ml-js-walmart-status-info" data-title="'.$this->escape($sLabel).'">'
            .$sIcon
            .'<span class="ml-info-tooltip-text">'.implode('<br />', array_map(array($this, 'reasonHtml'), $aReasons)).'</span>'
            .'</span> '.$this->escape($sLabel).'</td>';
    }

    /**
     * @param array $aItem
     * @return string[] our last feed error, then Walmart's unpublished reasons
     */
    protected function reasons(array $aItem) {
        $sStatus = isset($aItem['DisplayStatus']) ? (string)$aItem['DisplayStatus'] : '';
        $aReasons = array();
        $sLastError = isset($aItem['LastError']) ? trim((string)$aItem['LastError']) : '';
        if ($sLastError !== '' && !in_array($sStatus, $this->aWithoutLastError, true)) {
            $aReasons[] = $sLastError;
        }
        if ($sStatus === 'unpublished') {
            $aReasons = array_merge($aReasons, $this->unpublishedReasons($aItem));
        }
        return $aReasons;
    }

    /**
     * @param array $aItem
     * @return string[] UnpublishedReasons arrives as a JSON list (the mirror column) or already decoded
     */
    protected function unpublishedReasons(array $aItem) {
        $mReasons = isset($aItem['UnpublishedReasons']) ? $aItem['UnpublishedReasons'] : array();
        if (is_string($mReasons)) {
            $mReasons = json_decode($mReasons, true);
        }
        $aReasons = array();
        foreach ((array)$mReasons as $mReason) {
            if (is_string($mReason) && trim($mReason) !== '') {
                $aReasons[] = trim($mReason);
            }
        }
        return $aReasons;
    }

    /**
     * A reason, escaped, with Walmart's help links (||text@@@url||, also seen
     * with ‖ as delimiter) as links - only http(s) addresses.
     *
     * @param string $sText
     * @return string
     */
    protected function reasonHtml($sText) {
        $sEscaped = $this->escape($sText);
        $sHtml = preg_replace(
            '/(?:\|\||\x{2016})([^|\x{2016}]+?)@@@(https?:\/\/[^|\s\x{2016}]+)(?:\|\||\x{2016})/u',
            '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>',
            $sEscaped
        );
        return ($sHtml === null) ? $sEscaped : $sHtml;
    }

    /**
     * @param string $sText
     * @return string
     */
    protected function escape($sText) {
        return htmlspecialchars($sText, ENT_QUOTES, 'UTF-8');
    }
}
