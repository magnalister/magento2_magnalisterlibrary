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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

class ML_Tools_Controller_Main_Tools_OrdersList extends ML_Core_Controller_Abstract {
    protected $aParameters = array('controller');
    protected $aData = null;

    /** @var int */
    protected $iPerPage = 25;
    /** @var int */
    protected $iTotal = 0;
    /** @var array */
    protected $aOrders = array();
    /** @var array */
    protected $aMarketplaces = array();
    /** @var string|null */
    protected $sActionMessage = null;

    public function getRequestedMpId() {
        $sMp = $this->getRequest('filter_mpid');
        return ($sMp === null || $sMp === '') ? '' : (string)$sMp;
    }

    public function getRequestedSpecial() {
        $sSpecial = $this->getRequest('filter_special');
        return ($sSpecial === null) ? '' : (string)$sSpecial;
    }

    /**
     * Splits the raw special filter input into a list of trimmed, non-empty order numbers.
     * Accepts comma, semicolon, whitespace and newline as separators.
     *
     * @return string[]
     */
    public function getRequestedSpecialList() {
        $sRaw = $this->getRequestedSpecial();
        if ($sRaw === '') {
            return array();
        }
        $aParts = preg_split('/[\s,;]+/', $sRaw);
        $aOut = array();
        foreach ($aParts as $sPart) {
            $sPart = trim($sPart);
            if ($sPart !== '') {
                $aOut[] = $sPart;
            }
        }
        return array_values(array_unique($aOut));
    }

    public function getRequestedSort() {
        $sSort = $this->getRequest('sort');
        return ($sSort === 'asc') ? 'asc' : 'desc';
    }

    public function getRequestedPage() {
        $iPage = (int)$this->getRequest('page');
        return ($iPage < 1) ? 1 : $iPage;
    }

    public function getPerPage() {
        return $this->iPerPage;
    }

    public function getTotal() {
        return $this->iTotal;
    }

    public function getOrders() {
        return $this->aOrders;
    }

    public function getMarketplaces() {
        return $this->aMarketplaces;
    }

    public function getActionMessage() {
        return $this->sActionMessage;
    }

    public function getTotalPages() {
        if ($this->iPerPage <= 0) {
            return 1;
        }
        return max(1, (int)ceil($this->iTotal / $this->iPerPage));
    }

    /**
     * Build marketplace filter list from existing orders, joined with names from the shop info.
     */
    protected function loadMarketplaces() {
        $oDb = MLDatabase::getDbInstance();
        $aRows = $oDb->fetchArray('
            SELECT DISTINCT `mpID`, `platform`
            FROM `'.TABLE_MAGNA_ORDERS.'`
            ORDER BY `mpID` ASC
        ');
        $aShopNames = array();
        try {
            $aShopNames = MLShop::gi()->getMarketplaces();
        } catch (Exception $oEx) {
            $aShopNames = array();
        }
        $aResult = array();
        foreach ($aRows as $aRow) {
            $sId = $aRow['mpID'];
            $sName = isset($aShopNames[$sId]) ? $aShopNames[$sId] : $aRow['platform'];
            $aResult[$sId] = $sName.' ('.$sId.')';
        }
        $this->aMarketplaces = $aResult;
    }

    protected function handleBulkAction() {
        if ($this->getRequest('action') !== 'resetStatus') {
            return;
        }
        $aIds = $this->getRequest('selectedids');
        if (!is_array($aIds) || empty($aIds)) {
            $this->sActionMessage = 'No orders selected.';
            return;
        }
        $oDb = MLDatabase::getDbInstance();
        $aEscaped = array();
        foreach ($aIds as $sId) {
            $aEscaped[] = "'".$oDb->escape($sId)."'";
        }
        $sIn = implode(',', $aEscaped);
        $oDb->query('
            UPDATE `'.TABLE_MAGNA_ORDERS.'`
            SET `status` = \'0\'
            WHERE `current_orders_id` IN ('.$sIn.')
        ');
        $iAffected = $oDb->affectedRows();
        $this->sActionMessage = 'Order status reset to 0 for '.$iAffected.' order(s).';
    }

    protected function loadOrders() {
        $oDb = MLDatabase::getDbInstance();
        $sWhere = '1=1';
        $sMp = $this->getRequestedMpId();
        if ($sMp !== '') {
            $sWhere .= " AND `mpID` = '".$oDb->escape($sMp)."'";
        }
        $aSpecials = $this->getRequestedSpecialList();
        if (!empty($aSpecials)) {
            $aEscaped = array();
            foreach ($aSpecials as $sValue) {
                $aEscaped[] = "'".$oDb->escape($sValue)."'";
            }
            $sWhere .= ' AND `special` IN ('.implode(',', $aEscaped).')';
        }

        $aCount = $oDb->fetchArray('
            SELECT COUNT(*) AS cnt
            FROM `'.TABLE_MAGNA_ORDERS.'`
            WHERE '.$sWhere
        );
        $this->iTotal = isset($aCount[0]['cnt']) ? (int)$aCount[0]['cnt'] : 0;

        $sSort = $this->getRequestedSort() === 'asc' ? 'ASC' : 'DESC';
        $iPage = $this->getRequestedPage();
        $iOffset = ($iPage - 1) * $this->iPerPage;

        $this->aOrders = $oDb->fetchArray('
            SELECT `current_orders_id`, `orders_id`, `special`, `platform`, `mpID`, `status`, `insertTime`, `order_status_sync_last_check_date`
            FROM `'.TABLE_MAGNA_ORDERS.'`
            WHERE '.$sWhere.'
            ORDER BY `insertTime` '.$sSort.'
            LIMIT '.(int)$iOffset.', '.(int)$this->iPerPage.'
        ');
    }

    public function handle() {
        $this->handleBulkAction();
        $this->loadMarketplaces();
        $this->loadOrders();
        return $this->aOrders;
    }
}
