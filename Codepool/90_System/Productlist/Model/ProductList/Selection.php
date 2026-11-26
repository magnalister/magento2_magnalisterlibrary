<?php

abstract class ML_Productlist_Model_ProductList_Selection extends ML_Productlist_Model_ProductList_Abstract {

    /**
     * Per-request cache of selected pids keyed by "mpid|selectionname|session_id".
     * Loaded once on first isSelected() call; subsequent lookups are in-memory.
     *
     * @see https://otrs.magnalister.com ticket #610757 — eliminates a 96×/upload
     *  COUNT(*) N+1 against magnalister_selection from getProductArray().
     * @var array<string, array<string|int, true>>
     */
    private static $aSelectedPidsCache = array();

    public function isSelected(ML_Shop_Model_Product_Abstract $oProduct) {
        $sCacheKey = $this->getSelectedPidsCacheKey();
        if (!array_key_exists($sCacheKey, self::$aSelectedPidsCache)) {
            self::$aSelectedPidsCache[$sCacheKey] = $this->loadSelectedPids();
        }
        return isset(self::$aSelectedPidsCache[$sCacheKey][$oProduct->get('id')]);
    }

    /**
     * Cache key for the current marketplace / selection name / session combination.
     * These three values are constant within a request, so the entry only needs
     * to be loaded once per (subclass, request).
     */
    protected function getSelectedPidsCacheKey() {
        return MLModule::gi()->getMarketPlaceId()
            . '|' . $this->getSelectionName()
            . '|' . MLShop::gi()->getSessionId();
    }

    /**
     * Single SELECT pid FROM magnalister_selection ... that backs isSelected().
     * Returns an associative array keyed by pid for O(1) membership checks.
     *
     * @return array<string|int, true>
     */
    protected function loadSelectedPids() {
        $sSql = "SELECT pID FROM magnalister_selection
                 WHERE mpID = '" . MLModule::gi()->getMarketPlaceId() . "'
                   AND selectionname = '" . $this->getSelectionName() . "'
                   AND session_id = '" . MLShop::gi()->getSessionId() . "'";
        $aResult = array();
        foreach (MLDatabase::getDbInstance()->fetchArray($sSql, true) as $sPid) {
            $aResult[$sPid] = true;
        }
        return $aResult;
    }

    /**
     * Invalidates the per-request selected-pids cache for this list's current
     * marketplace + selection name + session, e.g. after a batch INSERT/DELETE
     * on magnalister_selection. Safe to call even when nothing was cached.
     *
     * @see https://otrs.magnalister.com ticket #610757
     */
    public function invalidateSelectedPidsCache() {
        unset(self::$aSelectedPidsCache[$this->getSelectedPidsCacheKey()]);
    }

    protected function getAdditemListData($iFrom, $iCount) {
        $aList = array();
        $sSql = "
            SELECT %s
              FROM magnalister_selection s, 
                   magnalister_products p 
             WHERE     s.pID = p.ID
                   AND s.session_id = '".MLShop::gi()->getSessionId()."'
                   AND s.selectionname = 'checkin'
                   AND mpid = '" . MLModule::gi()->getMarketPlaceId() . "'
        ";
        $iCountTotal = MLDatabase::getDbInstance()->fetchOne(sprintf($sSql, ' COUNT(DISTINCT p.ParentId) '));
        foreach (MLDatabase::getDbInstance()->fetchArray(sprintf($sSql, ' DISTINCT p.ParentId ')." LIMIT ".$iFrom.", ".$iCount) as $aRow) {
            $oProduct = MLProduct::factory()->set("id", $aRow['ParentId']);
            if ($oProduct->exists()) {
                $aList[$aRow['ParentId']] = $oProduct;
            }
        }
        return array(
            'List' => $aList,
            'CountTotal' => $iCountTotal,
        );
    }

    abstract public function getSelectionName();
}