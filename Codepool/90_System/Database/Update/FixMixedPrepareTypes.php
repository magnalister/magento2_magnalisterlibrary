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

MLFilesystem::gi()->loadClass('Core_Update_Abstract');

/**
 * Cleans up master products whose variants have mixed PrepareType categories
 * (some variants 'apply', some 'manual'/'auto') — the corrupted state that
 * triggered OTRS #2026032310000572. For each corrupted master, the surviving
 * workflow is chosen by meaning (#611388): if the master has any real matched
 * row (an ASIN in AIdentID, or IsComplete='true') the matched workflow is kept
 * and the 'apply' rows are deleted; otherwise the matched rows are empty stubs
 * and the 'apply' (create-new) rows are kept. See docs plan file for context.
 */
class ML_Database_Update_FixMixedPrepareTypes extends ML_Core_Update_Abstract {

    /** @var string */
    const LOG_FILE = 'update_fix_mixed_preparetypes';

    /**
     * Prepare tables that can hold mixed-PrepareType corruption — one entry
     * per marketplace whose product list exposes a dual-tab UI (Apply +
     * Match) where users could prepare the same master via different
     * categories. Cdiscount/GoogleShopping have no Match tab so the
     * corruption pattern cannot form there; Crowdfox/Dawanda are deprecated
     * (`00_Dev/OldMarketplaces/`).
     *
     * @var array<string, string> prepare table => products_id column name
     */
    protected $aMarketplaceTables = array(
        'magnalister_amazon_prepare'        => 'productsid',
        'magnalister_hitmeister_prepare'    => 'products_id',
        'magnalister_priceminister_prepare' => 'products_id',
    );

    /**
     * Returns true whenever any prepare table still contains a master with
     * mixed PrepareTypes — self-gating, so a regression that produces new
     * corruption in the future is also picked up on the next plugin update.
     *
     * @return bool
     */
    public function needExecution() {
        $oDb = MLDatabase::getDbInstance();

        foreach ($this->aMarketplaceTables as $sPrepareTable => $sProductIdCol) {
            if (!$oDb->tableExists($sPrepareTable)) {
                continue;
            }

            $sCorruptedSql = "
                SELECT 1
                  FROM `" . $sPrepareTable . "` prepare
             INNER JOIN magnalister_products variant ON prepare." . $sProductIdCol . " = variant.id
             INNER JOIN magnalister_products master ON variant.parentid = master.id
                 WHERE prepare.PrepareType IN ('apply', 'manual', 'auto')
              GROUP BY prepare.mpID, master.id
                HAVING SUM(prepare.PrepareType = 'apply') > 0
                   AND SUM(prepare.PrepareType IN ('manual', 'auto')) > 0
                 LIMIT 1
            ";

            $aResult = $oDb->fetchArray($sCorruptedSql);
            if (!empty($aResult)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return $this
     */
    public function execute() {
        try {
            $iTotalDeleted = 0;
            $iTotalMastersFixed = 0;

            foreach ($this->aMarketplaceTables as $sPrepareTable => $sProductIdCol) {
                if (!MLDatabase::getDbInstance()->tableExists($sPrepareTable)) {
                    continue;
                }

                $aResult = $this->cleanupTable($sPrepareTable, $sProductIdCol);
                $iTotalDeleted += $aResult['deleted'];
                $iTotalMastersFixed += $aResult['mastersFixed'];
            }

            MLLog::gi()->add(self::LOG_FILE, array(
                'PHP'               => __METHOD__ . '(' . __LINE__ . ')',
                'Summary'           => 'Cleanup finished',
                'MastersFixedTotal' => $iTotalMastersFixed,
                'RowsDeletedTotal'  => $iTotalDeleted,
            ));
        } catch (\Exception $oEx) {
            MLLog::gi()->add(self::LOG_FILE, array(
                'PHP'   => __METHOD__ . '(' . __LINE__ . ')',
                'Error' => $oEx->getMessage(),
                'Trace' => $oEx->getTraceAsString(),
            ));
            MLMessage::gi()->addDebug($oEx);
        }

        return parent::execute();
    }

    /**
     * @param string $sPrepareTable
     * @param string $sProductIdCol
     * @return array{deleted:int, mastersFixed:int}
     */
    protected function cleanupTable($sPrepareTable, $sProductIdCol) {
        $oDb = MLDatabase::getDbInstance();
        $iDeleted = 0;
        $iMastersFixed = 0;

        $sCorruptedSql = "
            SELECT prepare.mpID AS mpID, master.id AS masterId
              FROM `" . $sPrepareTable . "` prepare
         INNER JOIN magnalister_products variant ON prepare." . $sProductIdCol . " = variant.id
         INNER JOIN magnalister_products master ON variant.parentid = master.id
             WHERE prepare.PrepareType IN ('apply', 'manual', 'auto')
          GROUP BY prepare.mpID, master.id
            HAVING SUM(prepare.PrepareType = 'apply') > 0
               AND SUM(prepare.PrepareType IN ('manual', 'auto')) > 0
        ";

        $aCorrupted = $oDb->fetchArray($sCorruptedSql);
        if (empty($aCorrupted)) {
            return array('deleted' => 0, 'mastersFixed' => 0);
        }

        foreach ($aCorrupted as $aRow) {
            $iMpId = (int)$aRow['mpID'];
            $iMasterId = (int)$aRow['masterId'];

            // Fix #611388: choose the surviving workflow by MEANING, not by PreparedTS. A real match
            // — a matched row carrying an ASIN (AIdentID) or flagged IsComplete='true' — must never be
            // deleted. Earliest-timestamp was unsafe: when an empty manual stub shares a second with the
            // real rows (the Pattern-A "same burst" case the analysis documents) the tie fell to
            // variant.id and could delete the genuine ASIN matches (master 389341 lost all 5). So: if the
            // master holds any real matched row, the matched workflow wins (keep manual/auto, drop apply);
            // otherwise the matched rows are empty stubs and create-new is the real one (keep apply).
            $iRealMatches = (int)$oDb->fetchOne("
                SELECT COUNT(*)
                  FROM `" . $sPrepareTable . "` prepare
             INNER JOIN magnalister_products variant ON prepare." . $sProductIdCol . " = variant.id
                 WHERE variant.parentid = " . $iMasterId . "
                   AND prepare.mpID = " . $iMpId . "
                   AND prepare.PrepareType IN ('manual', 'auto')
                   AND ((prepare.AIdentID IS NOT NULL AND prepare.AIdentID <> '')
                        OR prepare.IsComplete = 'true')
            ");
            $sWinnerType = ($iRealMatches > 0) ? 'manual' : 'apply';

            $sLoserInClause = ($sWinnerType === 'apply')
                ? "'manual','auto'"
                : "'apply'";

            $sDoomedSql = "
                SELECT prepare." . $sProductIdCol . " AS variantId,
                       prepare.PrepareType AS prepareType,
                       prepare.PreparedTS AS preparedTs
                  FROM `" . $sPrepareTable . "` prepare
             INNER JOIN magnalister_products variant ON prepare." . $sProductIdCol . " = variant.id
                 WHERE variant.parentid = " . $iMasterId . "
                   AND prepare.mpID = " . $iMpId . "
                   AND prepare.PrepareType IN (" . $sLoserInClause . ")
            ";
            $aDoomed = $oDb->fetchArray($sDoomedSql);
            if (empty($aDoomed)) {
                continue;
            }

            $sDeleteSql = "
                DELETE prepare
                  FROM `" . $sPrepareTable . "` prepare
             INNER JOIN magnalister_products variant ON prepare." . $sProductIdCol . " = variant.id
                 WHERE variant.parentid = " . $iMasterId . "
                   AND prepare.mpID = " . $iMpId . "
                   AND prepare.PrepareType IN (" . $sLoserInClause . ")
            ";
            $oDb->query($sDeleteSql);

            $iDeleted += count($aDoomed);
            $iMastersFixed++;

            MLLog::gi()->add(self::LOG_FILE, array(
                'PHP'           => __METHOD__ . '(' . __LINE__ . ')',
                'Table'         => $sPrepareTable,
                'mpID'          => $iMpId,
                'MasterId'      => $iMasterId,
                'WinnerType'    => $sWinnerType,
                'DeletedRows'   => $aDoomed,
            ));
        }

        return array('deleted' => $iDeleted, 'mastersFixed' => $iMastersFixed);
    }

}
