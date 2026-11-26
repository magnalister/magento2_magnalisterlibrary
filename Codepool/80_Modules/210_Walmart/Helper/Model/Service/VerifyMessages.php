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
 * The messages after a prepare-form verify. One
 * product (or the variants of one master): every line once, with the SKUs
 * that carry it (at most 3 named), a matching attribute as a link that scrolls
 * the React form to its row. Several products: one line per failed product.
 * Either way at most 20 messages, then one "(+N more)". Everything is
 * HTML-escaped. No ML calls: tested in 00_Dev/Test.
 */
class ML_Walmart_Helper_Model_Service_VerifyMessages {

    /** Messages per save; the rest is counted in one last "(+N more)". */
    const MAX_MESSAGES = 20;

    /** SKUs named in front of a grouped line. */
    const MAX_SKUS_PER_LINE = 3;

    /**
     * @param array  $aFailed     list of array('sku' => string, 'name' => string, 'lines' => string[])
     * @param bool   $blSingle    one product / the variants of one master were saved
     * @param array  $aRowKeys    line field => React row key (attribute id, variation_dim_<axis>)
     * @param string $sMoreFormat translated "(+%d more)"
     * @param array  $aLabels     line field => the row's label the merchant reads ("Total Data Storage › Unit")
     * @return string[] HTML messages
     */
    public function errors(array $aFailed, $blSingle, array $aRowKeys, $sMoreFormat, array $aLabels = array()) {
        $aMessages = $blSingle
            ? $this->groupedLines($aFailed, $aRowKeys, $sMoreFormat, $aLabels)
            : $this->productLines($aFailed, $sMoreFormat, $aLabels);
        $iRest = count($aMessages) - self::MAX_MESSAGES;
        if ($iRest > 0) {
            $aMessages = array_slice($aMessages, 0, self::MAX_MESSAGES);
            $aMessages[] = sprintf($sMoreFormat, $iRest);
        }
        return $aMessages;
    }

    /**
     * "field: message" lines with the field replaced by its label - the lines
     * stored for the prepare list's error tooltip.
     *
     * @param string[] $aLines
     * @param array    $aLabels line field => label
     * @return string[]
     */
    public function labelLines(array $aLines, array $aLabels) {
        $aOut = array();
        foreach ($aLines as $sLine) {
            list($sField, $sRest) = $this->splitLine((string)$sLine);
            $aOut[] = ($sField !== '' && isset($aLabels[$sField])) ? $aLabels[$sField].$sRest : (string)$sLine;
        }
        return $aOut;
    }

    /**
     * @param array $aWarnings sku => lines
     * @return string[] "SKU: field: message", escaped
     */
    public function warnings(array $aWarnings) {
        $aMessages = array();
        foreach ($aWarnings as $sSku => $aLines) {
            foreach ((array)$aLines as $sLine) {
                $aMessages[] = $this->escape((string)$sSku).': '.$this->escape((string)$sLine);
            }
        }
        return $aMessages;
    }

    /**
     * Single mode: each distinct line once, in first-seen order, after the
     * SKUs that carry it - an unanswered verify of 500 variants is one message.
     *
     * @param array  $aFailed
     * @param array  $aRowKeys
     * @param string $sMoreFormat
     * @param array  $aLabels
     * @return string[]
     */
    protected function groupedLines(array $aFailed, array $aRowKeys, $sMoreFormat, array $aLabels) {
        $aSkusByLine = array();
        foreach ($aFailed as $aEntry) {
            foreach ($aEntry['lines'] as $sLine) {
                $aSkusByLine[(string)$sLine][(string)$aEntry['sku']] = (string)$aEntry['sku'];
            }
        }
        $aMessages = array();
        foreach ($aSkusByLine as $sLine => $aSkus) {
            $aMessages[] = $this->skuList(array_values($aSkus), $sMoreFormat).': '.$this->linkedLine((string)$sLine, $aRowKeys, $aLabels);
        }
        return $aMessages;
    }

    /**
     * Several products: "<name> (<SKU>): <first line> (+N more)" per product.
     *
     * @param array  $aFailed
     * @param string $sMoreFormat
     * @param array  $aLabels
     * @return string[]
     */
    protected function productLines(array $aFailed, $sMoreFormat, array $aLabels) {
        $aMessages = array();
        foreach ($aFailed as $aEntry) {
            $iMore = count($aEntry['lines']) - 1;
            $aFirst = $this->labelLines(array((string)reset($aEntry['lines'])), $aLabels);
            $aMessages[] = $this->escape($aEntry['name']).' ('.$this->escape($aEntry['sku']).'): '
                .$this->escape($aFirst[0])
                .($iMore > 0 ? ' '.sprintf($sMoreFormat, $iMore) : '');
        }
        return $aMessages;
    }

    /**
     * @param string[] $aSkus
     * @param string   $sMoreFormat
     * @return string "A, B, C (+2 more)", escaped
     */
    protected function skuList(array $aSkus, $sMoreFormat) {
        $aNamed = array();
        foreach (array_slice($aSkus, 0, self::MAX_SKUS_PER_LINE) as $sSku) {
            $aNamed[] = $this->escape($sSku);
        }
        $iRest = count($aSkus) - self::MAX_SKUS_PER_LINE;
        return implode(', ', $aNamed).($iRest > 0 ? ' '.sprintf($sMoreFormat, $iRest) : '');
    }

    /**
     * "field: message" with the field shown as its label, and as a scroll link
     * when it is a matching attribute.
     *
     * @param string $sLine
     * @param array  $aRowKeys
     * @param array  $aLabels
     * @return string
     */
    protected function linkedLine($sLine, array $aRowKeys, array $aLabels) {
        list($sField, $sRest) = $this->splitLine($sLine);
        $sLabel = ($sField !== '' && isset($aLabels[$sField])) ? (string)$aLabels[$sField] : $sField;
        if ($sField === '' || !isset($aRowKeys[$sField]) || !preg_match('/^[A-Za-z0-9_]+$/', (string)$aRowKeys[$sField])) {
            return $this->escape(($sField === '') ? $sLine : $sLabel.$sRest);
        }
        return $this->scrollLink($sLabel, (string)$aRowKeys[$sField]).$this->escape($sRest);
    }

    /**
     * @param string $sLine "field: message"
     * @return array array(field, ": message"); array('', line) without a field
     */
    protected function splitLine($sLine) {
        $iColon = strpos($sLine, ': ');
        return ($iColon === false) ? array('', $sLine) : array(substr($sLine, 0, $iColon), substr($sLine, $iColon));
    }

    /**
     * Temu's scroll link (convertAttributeKeysToScrollLinks()): the React form
     * gives every attribute row the id attr-row-<key>; an optional attribute
     * that is not shown yet is added first. $sKey is an identifier (checked by
     * the caller), so it needs no escaping inside the script.
     *
     * @param string $sLabel
     * @param string $sKey
     * @return string
     */
    protected function scrollLink($sLabel, $sKey) {
        $sOnClick = "(function(e){e.preventDefault();"
            ."function show(el){el.scrollIntoView({behavior:'smooth',block:'center'});"
            ."el.style.animation='ml-attr-highlight 0.4s ease-in-out 6';"
            ."setTimeout(function(){el.style.animation='';},2500);}"
            ."var el=document.getElementById('attr-row-".$sKey."');"
            ."if(el){show(el);}"
            ."else if(typeof window.magnalisterAddOptionalAttribute==='function'){"
            ."window.magnalisterAddOptionalAttribute('".$sKey."',function(){"
            ."setTimeout(function(){var n=document.getElementById('attr-row-".$sKey."');if(n){show(n);}},150);});}"
            ."})(event);return false;";

        return '<a href="#attr-row-'.$sKey.'" class="ml-js-noBlockUi ml-attribute-scroll-link"'
            .' data-attribute-key="'.$sKey.'" onclick="'.$sOnClick.'" style="text-decoration:underline;">'
            .$this->escape($sLabel).'</a>';
    }

    /**
     * @param mixed $mText
     * @return string
     */
    protected function escape($mText) {
        return htmlspecialchars((string)$mText, ENT_QUOTES, 'UTF-8');
    }
}
