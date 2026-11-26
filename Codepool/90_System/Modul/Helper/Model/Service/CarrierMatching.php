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
 * $Id$
 *
 * (c) 2010 - 2014 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/**
 * Decides which row of a carrier / shipping-method matching configuration applies to an order.
 *
 * Deliberately pure: no MLModule, no database, no shop instance, so it can be unit tested
 * directly. Callers are responsible for reading the configuration and for logging.
 *
 * Production code in this repository must stay PHP 5.6 compatible -- hence stripos() rather
 * than str_starts_with()/str_contains().
 */
class ML_Modul_Helper_Model_Service_CarrierMatching {

    const MODE_EXACT       = 'exact';
    const MODE_STARTS_WITH = 'startswith';
    const MODE_CONTAINS    = 'contains';
    const MODE_ANY         = 'any';

    /**
     * Reads the match mode of a single row.
     *
     * Rows stored before match modes existed have no 'matchMode' key. Treating a missing or
     * unknown key as exact is what makes this change migration-free: every configuration that
     * exists today keeps behaving exactly as it did.
     *
     * @param array $aRow
     * @return string one of the MODE_* constants
     */
    protected function getRowMode($aRow) {
        if (!is_array($aRow) || !isset($aRow['matchMode'])) {
            return self::MODE_EXACT;
        }
        $sMode = (string)$aRow['matchMode'];
        $aKnownModes = array(self::MODE_EXACT, self::MODE_STARTS_WITH, self::MODE_CONTAINS, self::MODE_ANY);

        return in_array($sMode, $aKnownModes, true) ? $sMode : self::MODE_EXACT;
    }

    /**
     * Returns the key of the row that applies to this order, or null when none does.
     *
     * @param array       $aRows     rows from getConfig('orderstatus.*.matching')
     * @param string|null $sShopId   getShopOrderCarrierOrShippingMethodId()
     * @param string|null $sShopName getShopOrderCarrierOrShippingMethod(), null when not fetched
     * @param string      $sShopKey  row key holding the exact-mode id
     * @return int|string|null
     */
    public function findMatchingRowKey($aRows, $sShopId, $sShopName = null, $sShopKey = 'shopCarrier') {
        if (!is_array($aRows) || empty($aRows)) {
            return null;
        }

        $mKey = $this->findExactMatch($aRows, $sShopId, $sShopKey);
        if ($mKey !== null) {
            return $mKey;
        }

        // Partial modes compare the human readable NAME, not the ID. On Shopware 6, ShopwareCloud
        // and PrestaShop the ID is a UUID or a number, so a substring of it means nothing.
        $sName = ($sShopName === null) ? '' : trim((string)$sShopName);
        if ($sName !== '') {
            // Specificity order, so the result does not depend on how rows happen to be ordered.
            $aOrderedModes = array(self::MODE_STARTS_WITH, self::MODE_CONTAINS);
            foreach ($aOrderedModes as $sMode) {
                $mKey = $this->findLongestPatternMatch($aRows, $sName, $sMode);
                if ($mKey !== null) {
                    return $mKey;
                }
            }
        }

        // Last resort. Without a fallback row an unmatched order is sent to the marketplace with
        // no carrier at all, which Amazon rejects -- that silent failure is what this mode fixes.
        $aFallbackKeys = $this->getAnyRowKeys($aRows);

        return empty($aFallbackKeys) ? null : reset($aFallbackKeys);
    }

    /**
     * Compares the shop shipping method ID case-sensitively, as the lookup has always done.
     *
     * An empty order value is rejected up front: (string)null === '' used to match any row whose
     * configured value was empty, which sent the marketplace a carrier nobody configured.
     *
     * Public (not just used internally by findMatchingRowKey()) because
     * ML_Modul_Model_Service_SyncOrderStatus_Abstract::findTheConfigKey() -- the deprecated shim
     * kept for a possible customer-specific override under Codepool/10_Customer/ -- calls this
     * directly to run only the exact pass, without also running the fallback pass that
     * findMatchingRowKey() would reach when passed a null name.
     *
     * @param array       $aRows
     * @param string|null $sShopId
     * @param string      $sShopKey
     * @return int|string|null
     */
    public function findExactMatch($aRows, $sShopId, $sShopKey) {
        $sId = ($sShopId === null) ? '' : (string)$sShopId;
        if ($sId === '') {
            return null;
        }
        foreach ($aRows as $mKey => $aRow) {
            if ($this->getRowMode($aRow) !== self::MODE_EXACT) {
                continue;
            }
            if (is_array($aRow) && isset($aRow[$sShopKey]) && (string)$aRow[$sShopKey] === $sId) {
                return $mKey;
            }
        }

        return null;
    }

    /**
     * Returns the trimmed pattern of a row, or '' when the row carries none.
     *
     * @param array $aRow
     * @return string
     */
    protected function getRowPattern($aRow) {
        if (!is_array($aRow) || !isset($aRow['shopPattern'])) {
            return '';
        }

        return trim((string)$aRow['shopPattern']);
    }

    /**
     * Key of the row with the LONGEST matching pattern in $sMode, or null.
     *
     * Sorting rather than taking the first hit makes the outcome independent of row order, which
     * matters because the duplicate widget offers no reordering and re-serialises on every save.
     *
     * @param array  $aRows
     * @param string $sShopName already trimmed and non-empty
     * @param string $sMode     MODE_STARTS_WITH or MODE_CONTAINS
     * @return int|string|null
     */
    protected function findLongestPatternMatch($aRows, $sShopName, $sMode) {
        $aCandidates = array();
        $iPosition = 0;
        foreach ($aRows as $mKey => $aRow) {
            $iPosition++;
            if ($this->getRowMode($aRow) !== $sMode) {
                continue;
            }
            $sPattern = $this->getRowPattern($aRow);
            if ($sPattern === '') {
                // An empty pattern is never a catch-all. MODE_ANY is the catch-all.
                continue;
            }
            if (!$this->patternMatches($sShopName, $sPattern, $sMode)) {
                continue;
            }
            $aCandidates[] = array(
                'key'      => $mKey,
                'length'   => strlen($sPattern),
                'position' => $iPosition,
            );
        }

        if (empty($aCandidates)) {
            return null;
        }

        usort($aCandidates, array($this, 'compareCandidates'));
        $aWinner = reset($aCandidates);

        return $aWinner['key'];
    }

    /**
     * Longest pattern first; the original row position breaks ties.
     *
     * Public because usort() needs it as a callable. The position tie-break is required:
     * usort() is not stable in PHP 5.6, so without it two equally long patterns could resolve
     * differently depending on the PHP build.
     *
     * @param array $aLeft
     * @param array $aRight
     * @return int
     */
    public function compareCandidates($aLeft, $aRight) {
        if ($aLeft['length'] !== $aRight['length']) {
            return ($aLeft['length'] < $aRight['length']) ? 1 : -1;
        }
        if ($aLeft['position'] === $aRight['position']) {
            return 0;
        }

        return ($aLeft['position'] < $aRight['position']) ? -1 : 1;
    }

    /**
     * Case-insensitive on purpose: merchants type "dhl" while the shop shipping method is
     * called "DHL Paket".
     *
     * Uses mb_stripos() when available so accented shipping method names -- "Österreich Post",
     * "Envío estándar", "Livraison à domicile", all routine in three of the four supported UI
     * languages -- match regardless of case. Plain stripos() is byte-based and misses those, e.g.
     * "ÖSTERREICH" against "österreich Post". mbstring is not guaranteed on every host, so this
     * falls back to stripos() when the extension is not loaded.
     *
     * @param string $sShopName
     * @param string $sPattern already trimmed and non-empty
     * @param string $sMode
     * @return bool
     */
    protected function patternMatches($sShopName, $sPattern, $sMode) {
        if ($sMode === self::MODE_STARTS_WITH) {
            if (function_exists('mb_stripos')) {
                return mb_stripos($sShopName, $sPattern) === 0;
            }

            return stripos($sShopName, $sPattern) === 0;
        }
        if ($sMode === self::MODE_CONTAINS) {
            if (function_exists('mb_stripos')) {
                return mb_stripos($sShopName, $sPattern) !== false;
            }

            return stripos($sShopName, $sPattern) !== false;
        }

        return false;
    }

    /**
     * Keys of every row configured as the catch-all fallback, in configuration order.
     *
     * Callers use the count to warn about a configuration with more than one fallback; only the
     * first one is ever applied.
     *
     * @param array $aRows
     * @return array
     */
    public function getAnyRowKeys($aRows) {
        $aKeys = array();
        if (!is_array($aRows)) {
            return $aKeys;
        }
        foreach ($aRows as $mKey => $aRow) {
            if ($this->getRowMode($aRow) === self::MODE_ANY) {
                $aKeys[] = $mKey;
            }
        }

        return $aKeys;
    }

    /**
     * True when at least one row compares the shipping method NAME.
     *
     * Callers use this to skip fetching the name entirely for configurations that do not need it.
     * On ShopwareCloud that fetch costs two additional API calls per order, so a fallback-only or
     * all-exact configuration must not pay for it.
     *
     * @param array $aRows
     * @return bool
     */
    public function needsShopMethodName($aRows) {
        if (!is_array($aRows)) {
            return false;
        }
        foreach ($aRows as $aRow) {
            $sMode = $this->getRowMode($aRow);
            if ($sMode === self::MODE_STARTS_WITH || $sMode === self::MODE_CONTAINS) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compact per-row summary for the WrongConfiguration log, reporting the value each row's
     * mode actually uses so support can see at a glance why nothing matched.
     *
     * @param array  $aRows
     * @param string $sShopKey
     * @return array
     */
    public function describeRows($aRows, $sShopKey = 'shopCarrier') {
        $aDescription = array();
        if (!is_array($aRows)) {
            return $aDescription;
        }
        foreach ($aRows as $mKey => $aRow) {
            $sMode = $this->getRowMode($aRow);
            if ($sMode === self::MODE_EXACT) {
                $sValue = (is_array($aRow) && isset($aRow[$sShopKey])) ? (string)$aRow[$sShopKey] : '';
            } elseif ($sMode === self::MODE_ANY) {
                $sValue = '';
            } else {
                $sValue = $this->getRowPattern($aRow);
            }
            $aDescription[$mKey] = array(
                'matchMode' => $sMode,
                'shopValue' => $sValue,
            );
        }

        return $aDescription;
    }
}
