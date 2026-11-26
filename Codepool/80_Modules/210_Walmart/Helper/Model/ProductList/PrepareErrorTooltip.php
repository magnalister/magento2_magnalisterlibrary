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
 * The verify errors (PrepareError) in the status tooltip of the Walmart
 * prepare list. The cell views print the group
 * title raw into title="...": every line is escaped and joined with &#10;
 * (native tooltips break there, <br> would show literally). A master's view
 * keeps one group per colour, so its failing variants' lines go to every
 * failing group. Chosen over overriding the two cell views, which would copy
 * their markup.
 */
class ML_Walmart_Helper_Model_ProductList_PrepareErrorTooltip {

    /** Lines shown per product; more end in "…". */
    const MAX_LINES = 10;

    /** Statuses whose tooltip gets the lines. */
    const FAILED_STATUSES = array('ERROR', 'OPEN');

    /** @var array "m<id>" / "v<id>" => string[] lines already loaded in this request */
    protected $aLoadedLines = array();

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param array $aPrepared getPreparedFieldData() of the base list
     * @return array
     */
    public function decorate($oProduct, array $aPrepared) {
        $blMaster = ((string)$oProduct->get('parentid') === '0');
        return $this->appendLines($aPrepared, $this->loadLines($oProduct->get('id'), $blMaster), $blMaster);
    }

    /**
     * @param array    $aPrepared master: list of groups; variant: one group
     * @param string[] $aLines
     * @param bool     $blMaster
     * @return array
     */
    public function appendLines(array $aPrepared, array $aLines, $blMaster) {
        if (!$aLines) {
            return $aPrepared;
        }
        $sText = $this->tooltipText($aLines);
        if (!$blMaster) {
            return $this->appendToGroup($aPrepared, $sText);
        }
        foreach ($aPrepared as $iGroup => $aGroup) {
            $aPrepared[$iGroup] = is_array($aGroup) ? $this->appendToGroup($aGroup, $sText) : $aGroup;
        }
        return $aPrepared;
    }

    /**
     * @param string[] $aLines
     * @return string escaped lines joined with &#10;, at most 10 then "…"
     */
    public function tooltipText(array $aLines) {
        $aLines = array_values(array_unique($aLines));
        $aOut = array();
        foreach (array_slice($aLines, 0, self::MAX_LINES) as $sLine) {
            $aOut[] = htmlspecialchars((string)$sLine, ENT_QUOTES, 'UTF-8');
        }
        if (count($aLines) > self::MAX_LINES) {
            $aOut[] = '…';
        }
        return implode('&#10;', $aOut);
    }

    /**
     * @param mixed $mError stored PrepareError: a JSON list of lines (or older plain text)
     * @return string[]
     */
    public function decode($mError) {
        if (!is_string($mError) || trim($mError) === '') {
            return array();
        }
        $mDecoded = json_decode($mError, true);
        if (!is_array($mDecoded)) {
            return array($mError);
        }
        $aLines = array();
        foreach ($mDecoded as $mLine) {
            if (is_scalar($mLine) && trim((string)$mLine) !== '') {
                $aLines[] = (string)$mLine;
            }
        }
        return $aLines;
    }

    /**
     * @param array  $aGroup
     * @param string $sText
     * @return array
     */
    protected function appendToGroup(array $aGroup, $sText) {
        if (isset($aGroup['status'], $aGroup['title']) && in_array($aGroup['status'], self::FAILED_STATUSES, true)) {
            $aGroup['title'] .= '&#10;'.$sText;
        }
        return $aGroup;
    }

    /**
     * PrepareError of the variant, or of every failing variant of the master.
     *
     * @param int  $iProductId
     * @param bool $blMaster
     * @return string[]
     */
    protected function loadLines($iProductId, $blMaster) {
        $sKey = ($blMaster ? 'm' : 'v').(int)$iProductId;
        if (isset($this->aLoadedLines[$sKey])) {
            return $this->aLoadedLines[$sKey];
        }
        $sTable = MLDatabase::getPrepareTableInstance()->getTableName();
        $iMpId = (int)MLModule::gi()->getMarketPlaceId();
        if ($blMaster) {
            $sQuery = 'SELECT p.PrepareError FROM '.$sTable.' p'
                .' INNER JOIN magnalister_products mp ON mp.id = p.products_id'
                .' WHERE p.mpID = '.$iMpId.' AND mp.parentid = '.(int)$iProductId
                ." AND p.Verified IN ('ERROR', 'OPEN')";
        } else {
            // Variant query has no Verified filter because appendToGroup() only appends to failing groups.
            $sQuery = 'SELECT PrepareError FROM '.$sTable
                .' WHERE mpID = '.$iMpId.' AND products_id = '.(int)$iProductId;
        }
        $aLines = array();
        foreach ((array)MLDatabase::getDbInstance()->fetchArray($sQuery, true) as $mError) {
            $aLines = array_merge($aLines, $this->decode($mError));
        }
        $this->aLoadedLines[$sKey] = $aLines;
        return $aLines;
    }
}
