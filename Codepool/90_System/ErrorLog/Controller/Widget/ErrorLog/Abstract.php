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
 * (c) 2010 - 2022 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Listings_Controller_Widget_Listings_ListingAbstract');

class ML_ErrorLog_Controller_Widget_ErrorLog_Abstract extends ML_Listings_Controller_Widget_Listings_ListingAbstract {

    protected $aParameters = array('controller');
    protected $sMarketplace = '';
    protected $aSetting = array();
    protected $aPostGet = array();
    protected $aData = array();
    protected $sCurrency = '';
    protected $iNumberOfItems = 0;
    protected $offset = 0;
    protected $iPages = 0;
    protected $iCurrentPage = 0;
    protected $aSort = array();
    protected $search = '';
    protected $blDeleteAction = false;

    public function __construct() {
        parent::__construct();
        $this->setCurrentState();
        $this->aSetting['itemLimit'] = $this->initItemLimit(50);
        $aConfig = MLModule::gi()->getConfig();
        $this->aPostGet = MLRequest::gi()->data();
        $this->sMarketplace = MLModule::gi()->getMarketPlaceName();
        $this->aSetting['maxTitleChars'] = 40;
        $this->aSetting['language'] = $aConfig['lang'];
        $this->sCurrency = $aConfig['currency'];
    }

    public function initAction() {
        if (isset($this->aPostGet['action'])) {
            if(in_array($this->aPostGet['action'], array('deleteall','delete'), true)){
                $this->blDeleteAction = true;
            }
            if (method_exists($this, 'action'.$this->aPostGet['action'])) {
                $this->{'action'.$this->aPostGet['action']}();
            }
        }
        $this->getSortOpt();
    }

    public function actionDelete() {
        if (!empty($this->aPostGet['ids']) && is_array($this->aPostGet['ids'])) {
            foreach ($this->aPostGet['ids'] as $id) {
                $ids[] = (int)$id;
            }

            $ids = array_unique($ids);
            MLDatabase::getDbInstance()->query("
                DELETE FROM ".TABLE_MAGNA_ERRORLOG."
                      WHERE id IN ('".implode("', '", $ids)."')
            ");
        }
    }

    public function actionDeleteAll() {
        $oErrorLogList = MLErrorLog::gi()->init(true)->getList();
        $oSelect = $oErrorLogList->getQueryObject();
        $oSelect->doDelete();
    }

    public function prepareData() {
        $this->importErrorLog();
        $this->backfillErrorType();
        $oErrorlogList = MLErrorLog::gi()->init(true)->getList();
        $oSelect = $oErrorlogList->getQueryObject();

        if (array_key_exists('tfSearch', $this->aPostGet) && !empty($this->aPostGet['tfSearch'])) {

            $this->search = trim($this->aPostGet['tfSearch']);
            $sSearch = MLDatabase::getDbInstance()->escape($this->search);
            $oSelect->where("`ErrorCode` LIKE '%".$sSearch."%' OR `data` LIKE '%".$sSearch."%' OR `errormessage` LIKE '%".$sSearch."%'");
        }

        $this->iNumberOfItems = (int)$oSelect->getCount();
        $this->iPages = ceil($this->iNumberOfItems / $this->aSetting['itemLimit']);
        $this->iCurrentPage = 1;

        if (isset($this->aPostGet['page']) && ctype_digit($this->aPostGet['page']) && (1 <= (int)$this->aPostGet['page']) && ((int)$this->aPostGet['page'] <= $this->iPages)) {
            $this->iCurrentPage = (int)$this->aPostGet['page'];
        }

        $this->offset = ($this->iCurrentPage - 1) * $this->aSetting['itemLimit'];
        $oErrorlogList->getQueryObject()->limit($this->offset, $this->aSetting['itemLimit'])->orderBy(" {$this->aSort['order']} {$this->aSort['type']} ")
            ->orderBy('id DESC'); // unique tiebreaker, otherwise pages repeat or skip entries with the same sort value (e.g. ErrorType)
        $this->aData = $oErrorlogList->getList();
    }

    /**
     * Columns of the error log table: the marketplace columns of getFields() plus the
     * error type (Fatal, Error, Warning, Notice) the API error log shows, in front of
     * the error message. Marketplaces override getFields() completely, so the type is
     * added here for all of them.
     *
     * @return array
     */
    public function getListFields() {
        $aFields = $this->getFields();
        if (isset($aFields['ErrorType'])) {
            return $aFields;
        }
        $aErrorType = array(
            'ErrorType' => array(
                'Label' => MLI18n::gi()->get('errorlog_column_errortype'),
                'Sorter' => 'ErrorType',
                'Field' => 'ErrorType',
            ),
        );
        $aResult = array();
        $blInserted = false;
        foreach ($aFields as $sKey => $aField) {
            if (!$blInserted && isset($aField['Field']) && strtolower($aField['Field']) === 'errormessage') {
                $aResult = array_merge($aResult, $aErrorType);
                $blInserted = true;
            }
            $aResult[$sKey] = $aField;
        }
        return $blInserted ? $aResult : array_merge($aResult, $aErrorType);
    }

    public function getFields() {
        return array(
            'SKU' => array(
                'Label' => MLI18n::gi()->get('ML_AMAZON_LABEL_ADDITIONAL_DATA'),
                'Sorter' => 'products_model',
                'Field' => 'SKU',
            ),
            'ErrorMessage' => array(
                'Label' => MLI18n::gi()->get('ML_GENERIC_ERROR_MESSAGES'),
                'Sorter' => 'errormessage',
                'Field' => 'errormessage',
            ),
            'DateAdded' => array(
                'Label' => MLI18n::gi()->get('ML_LABEL_CHANGELOG_DATE'),
                'Sorter' => 'dateadded',
                'Field' => 'dateadded',
            ),
        );
    }

    /**
     * Returns the Marketplace Title
     *
     * @return mixed|string
     */
    public function getShopTitle() {

        try {
            $aModules = MLSetting::gi()->get('aModules');
            if (isset($aModules[$this->sMarketplace]['title'])) {
                $title = $aModules[$this->sMarketplace]['title'];
            } elseif (!isset($aModules[$this->sMarketplace]['settings']['subsystem'])) {
                throw new Exception;
            } else {
                $title = $aModules[$this->sMarketplace]['settings']['subsystem'];
            }
            return $title;
        } catch (Exception $exc) {
            return $this->sMarketplace;
        }
    }

    public function getErrorLogWidget() {
        $this->includeView('widget_errorlog_errorlog', get_defined_vars());
    }

    public function getData() {
        return $this->aData;
    }

    public function getNumberOfItems() {
        return $this->iNumberOfItems;
    }

    public function getOffset() {
        return $this->offset;
    }

    protected function getSortOpt() {
        $sorting = isset($this->aPostGet['sorting']) ? $this->aPostGet['sorting'] : '';
        $order = 'DESC';
        if (strpos($sorting, '-asc') !== false) {
            $order = 'ASC';
            $sorting = str_replace('-asc', '', $sorting);
        } else if (strpos($sorting, '-desc') !== false) {
            $sorting = str_replace('-desc', '', $sorting);
        } else {
            // Show error log by date added as default
            $sorting = 'dateadded';
        }

        // only a column of the table may be sorted; the value goes into ORDER BY as it is
        $aSorters = array();
        foreach ($this->getListFields() as $aField) {
            if (!empty($aField['Sorter'])) {
                $aSorters[] = $aField['Sorter'];
            }
        }
        if (!in_array($sorting, $aSorters, true)) {
            $sorting = 'dateadded';
        }

        $this->aSort['order'] = $sorting;
        $this->aSort['type'] = $order;
    }

    protected function isSearchable() {
        return true;
    }

    protected function getCurrentPage() {
        return $this->iCurrentPage;
    }

    protected function getTotalPage() {
        return $this->iPages;
    }

    public function getEmptyDataLabel() {
        return $this->search === '' ? 'ML_GENERIC_NO_ERRORS_YET' : 'ML_LABEL_NO_SEARCH_RESULTS';
    }

    /**
     * Cell of the error type column: the type as the API error log stores it
     * (Fatal, Error, Warning, Notice), translated; a dash when the row has none.
     *
     * @param ML_ErrorLog_Model_Table_ErrorLog $oErrorlog
     */
    public function getErrorType($oErrorlog) {
        $sType = trim((string)$oErrorlog->get('ErrorType'));
        if ($sType === '') {
            echo '&ndash;';
            return;
        }
        $sKey = strtolower(preg_replace('/[^a-z]/i', '', $sType));
        $sLabel = MLI18n::gi()->get('errorlog_errortype_'.$sKey);
        if (!is_string($sLabel) || $sLabel === '' || $sLabel === 'errorlog_errortype_'.$sKey) {
            $sLabel = $sType;
        }
        echo '<span class="ml-errorlog-type ml-errorlog-type-'.$sKey.'">'.fixHTMLUTF8Entities($sLabel).'</span>';
    }

    public function getSKU($oErrorlog) {
        $oProduct = null;
        $aData = $oErrorlog->get('data');
        $sSku = '';
        if (isset($aData['SKU']) && $aData['SKU'] != '') {
            $sSku = $aData['SKU'];
        } else if ($oErrorlog->get('products_model') != '') {
            $sSku = $oErrorlog->get('products_model');
        }
        if ($sSku != '') {
            $oProduct = MLProduct::factory()->getByMarketplaceSKU($sSku);
            if (!$oProduct->exists()) {
                $oProduct = null;
            }
        }
        $this->includeView('widget_errorlog_cell_maindata', array('oErrorlog' => $oErrorlog, 'oProduct' => $oProduct));
    }

    protected function importErrorLog() {
        $begin = MLModule::gi()->getConfig('errorlog.lastdate');
        if($this->blDeleteAction){// if user is trying to delete error, means he received all errors, we don't need to get older errors
            $now = new DateTime();
            $now->setTimezone(new DateTimeZone('Europe/Berlin'));
            $begin = $now->format('Y-m-d H:i:s');
        } else {
            if ($begin === false || $begin === null) {
                $begin = time() - 60 * 60 * 24 * 12;
            } else {
                $begin = strtotime($begin.' +0000') + 1;
            }

            $begin = gmdate('Y-m-d H:i:s', max($begin, time() - 60 * 60 * 24 * 12));
        }

        $request = array(
            'ACTION' => 'GetErrorLogForDateRange',
            'BEGIN' => $begin,
            'OFFSET' => array(
                'COUNT' => 1000,
                'START' => 0
            ),
        );
        #echo print_m($request, '$request');
        try {
            $result = MagnaConnector::gi()->submitRequest($request);
        } catch (MagnaException $e) {
            $result['DATA'] = array();
        }
        #echo print_m($result, '$result');
        #return;
        $newbegin = '';
        if (array_key_exists('DATA', $result) && !empty($result['DATA'])) {
            foreach ($result['DATA'] as $item) {
                $this->processErrorAdditonalData($item);
                $data = $this->buildImportRow($item);
                $sMd5 = $this->getImportMd5($data);
                $data['md5'] = $sMd5;
                $data['ErrorType'] = $this->getApiErrorType($item);
                if (!MLDatabase::getDbInstance()->recordExists(TABLE_MAGNA_ERRORLOG, array('md5' => $sMd5))) {
                    MLDatabase::getDbInstance()->insert(TABLE_MAGNA_ERRORLOG, $data, true);
                }
                if ($begin < $item['DateAdded']) {
                    $begin = $item['DateAdded'];
                }
            }
            $newbegin = $item['DateAdded'];
        }
        if (!empty($newbegin)) {
            MLModule::gi()->setConfig('errorlog.lastdate', $begin);
        }
    }

    /**
     * The row of the local error log for an error the API sent, without md5 and
     * ErrorType: the md5 is built over exactly this row, so it must stay as it was
     * before ErrorType existed, otherwise every old entry would be imported twice.
     *
     * @param array $item one entry of GetErrorLogForDateRange
     * @return array
     */
    protected function buildImportRow($item) {
        $marketplaceId = array_key_exists('MarketplaceId', $item) ? $item['MarketplaceId'] : $item['MpId'];
        return array(
            'mpID' => $marketplaceId,
            'BatchId' => !empty($item['BatchId']) ? $item['BatchId'] : null,
            'products_id' => isset($item['ErrorData']['SKU']) ? magnaSKU2pID($item['ErrorData']['SKU']) : 0,
            'products_model' => isset($item['ErrorData']['SKU']) ? $item['ErrorData']['SKU'] : '',
            'dateadded' => $item['DateAdded'],
            'ErrorCode' => !empty($item['ErrorCode']) ? $item['ErrorCode'] : null,
            'errormessage' => $item['ErrorMessage'],
            'errorrecommendation' => isset($item['ErrorRecommendation']) ? $item['ErrorRecommendation'] : '',
            'data' => json_encode($item['ErrorData']),
        );
    }

    /**
     * @param array $aRow row of buildImportRow()
     * @return string duplicate check of the import
     */
    protected function getImportMd5($aRow) {
        return md5(json_encode($aRow));
    }

    /**
     * @param array $item one entry of GetErrorLogForDateRange
     * @return string ErrorType as the API error log stores it (Fatal, Error, Warning, Notice), empty if none
     */
    protected function getApiErrorType($item) {
        return isset($item['ErrorType']) && is_string($item['ErrorType']) ? trim($item['ErrorType']) : '';
    }

    /**
     * Fill old entries in bounded batches. Version 2 also retries entries the old
     * import-md5 matching missed (old hash formats or deleted shop products).
     */
    protected function backfillErrorType() {
        if ((int)MLModule::gi()->getConfig('errorlog.errortypefilled') >= 2) {
            return;
        }
        $oDb = MLDatabase::getDbInstance();
        $iMpId = (int)MLModule::gi()->getMarketPlaceId();
        $sWhere = "mpID = '".$iMpId."' AND ErrorType = ''";
        $sWhereImported = $sWhere." AND errorrecommendation IS NOT NULL";
        $iCount = 1000;
        $iLocalLimit = 500;

        $aState = MLModule::gi()->getConfig('errorlog.errortypebackfill');
        if (is_string($aState)) {
            $aState = json_decode($aState, true);
        }
        if (!is_array($aState) || !isset($aState['version']) || $aState['version'] !== 2) {
            $aState = array('version' => 2, 'ownAfter' => 0, 'ownDone' => false);
        }

        if (empty($aState['ownDone'])) {
            $aOwnRows = $oDb->fetchArray("SELECT id, data FROM ".TABLE_MAGNA_ERRORLOG." WHERE ".$sWhere
                ." AND errorrecommendation IS NULL AND id > ".(int)$aState['ownAfter']
                ." ORDER BY id ASC LIMIT ".$iLocalLimit);
            if (!is_array($aOwnRows)) {
                return;
            }
            $aIdsByType = array();
            foreach ($aOwnRows as $aRow) {
                $sType = ML_ErrorLog_Model_Table_ErrorLog::getErrorTypeFromLevel(json_decode($aRow['data'], true));
                if (in_array($sType, array('Fatal', 'Error', 'Warning', 'Notice'), true)) {
                    $aIdsByType[$sType][] = (int)$aRow['id'];
                }
            }
            if (!$this->updateBackfilledErrorTypes($aIdsByType, $sWhere." AND errorrecommendation IS NULL")) {
                return;
            }
            if (!empty($aOwnRows)) {
                $aLastRow = end($aOwnRows);
                $aState['ownAfter'] = (int)$aLastRow['id'];
            }
            $aState['ownDone'] = count($aOwnRows) < $iLocalLimit;
            MLModule::gi()->setConfig('errorlog.errortypebackfill', $aState);
            if (!$aState['ownDone']) {
                return;
            }
        }

        if (empty($aState['from']) || empty($aState['to']) || !isset($aState['start'])) {
            $aRange = $oDb->fetchRow("SELECT MIN(dateadded) AS dFrom, MAX(dateadded) AS dTo, COUNT(*) AS iCount FROM ".TABLE_MAGNA_ERRORLOG." WHERE ".$sWhereImported);
            if (!is_array($aRange)) {
                return;
            }
            if (empty($aRange['iCount']) || empty($aRange['dFrom'])) {
                $this->finishErrorTypeBackfill();
                return;
            }
            $aState['from'] = $aRange['dFrom'];
            $aState['to'] = $aRange['dTo'];
            $aState['start'] = 0;
            // Save the fixed range before calling the API, including on a failed first call.
            MLModule::gi()->setConfig('errorlog.errortypebackfill', $aState);
        }

        $sRangeWhere = $sWhereImported." AND dateadded BETWEEN '".$oDb->escape($aState['from'])."' AND '".$oDb->escape($aState['to'])."'";
        $mLeft = $oDb->fetchOne("SELECT COUNT(*) FROM ".TABLE_MAGNA_ERRORLOG." WHERE ".$sRangeWhere);
        if ($mLeft === false) {
            return;
        }
        if ((int)$mLeft === 0) {
            $this->finishErrorTypeBackfill();
            return;
        }

        try {
            $result = MagnaConnector::gi()->submitRequest(array(
                'ACTION' => 'GetErrorLogForDateRange',
                'BEGIN' => $aState['from'],
                'END' => $aState['to'],
                'OFFSET' => array('COUNT' => $iCount, 'START' => (int)$aState['start']),
            ));
        } catch (MagnaException $e) {
            return;
        }
        if (!isset($result['DATA']) || !is_array($result['DATA'])) {
            return; // A malformed response is not an empty final page.
        }
        $aItems = $result['DATA'];
        $aMatches = array();
        $aDates = array();
        foreach ($aItems as $item) {
            $sType = ucfirst(strtolower($this->getApiErrorType($item)));
            $iItemMpId = isset($item['MarketplaceId']) ? (int)$item['MarketplaceId'] : (isset($item['MpId']) ? (int)$item['MpId'] : $iMpId);
            if ($iItemMpId !== $iMpId || !isset($item['DateAdded'], $item['ErrorMessage'])
                || !in_array($sType, array('Fatal', 'Error', 'Warning', 'Notice'), true)) {
                continue;
            }
            // Amazon takes its SKU/data from AdditionalData; this hook does not load products.
            $this->processErrorAdditonalData($item);
            $aRow = array(
                'dateadded' => $item['DateAdded'],
                'products_model' => isset($item['ErrorData']['SKU']) ? $item['ErrorData']['SKU'] : '',
                'errormessage' => $item['ErrorMessage'],
                'BatchId' => !empty($item['BatchId']) ? $item['BatchId'] : null,
                'errorrecommendation' => isset($item['ErrorRecommendation']) ? $item['ErrorRecommendation'] : '',
            );
            $aMatches[$this->getErrorTypeMatchKey($aRow)][] = array(
                'type' => $sType,
                'code' => !empty($item['ErrorCode']) ? (string)$item['ErrorCode'] : '',
                'data' => isset($item['ErrorData']) ? $item['ErrorData'] : null,
            );
            $aDates[] = $item['DateAdded'];
        }

        if (!empty($aMatches)) {
            $iAfter = isset($aState['localAfter']) ? (int)$aState['localAfter'] : 0;
            $aRows = $oDb->fetchArray("SELECT id, dateadded, products_model, errormessage, BatchId, ErrorCode, errorrecommendation, data FROM ".TABLE_MAGNA_ERRORLOG
                ." WHERE ".$sRangeWhere." AND dateadded BETWEEN '".$oDb->escape(min($aDates))."' AND '".$oDb->escape(max($aDates))."'"
                ." AND id > ".$iAfter." ORDER BY id ASC LIMIT ".$iLocalLimit);
            if (!is_array($aRows)) {
                return;
            }
            $aIdsByType = array();
            foreach ($aRows as $aRow) {
                $sKey = $this->getErrorTypeMatchKey($aRow);
                if (!isset($aMatches[$sKey])) {
                    continue;
                }
                $aData = json_decode($aRow['data'], true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    continue;
                }
                $aTypes = array();
                foreach ($aMatches[$sKey] as $aMatch) {
                    // ErrorCode was not stored before November 2025. The remaining
                    // persisted fields still identify those entries without their old md5.
                    if ($aRow['ErrorCode'] !== null && (string)$aRow['ErrorCode'] !== $aMatch['code']) {
                        continue;
                    }
                    if ($aData == $aMatch['data']) {
                        $aTypes[$aMatch['type']] = true;
                    }
                }
                if (count($aTypes) === 1) { // Conflicting API types are not guessed.
                    $aIdsByType[key($aTypes)][] = (int)$aRow['id'];
                }
            }
            if (!$this->updateBackfilledErrorTypes($aIdsByType, $sWhereImported)) {
                return;
            }
            if (count($aRows) === $iLocalLimit) {
                // A dense API time range can contain many local rows. Resume the same
                // API page with the next local block rather than loading them all.
                $aLastRow = end($aRows);
                $aState['localAfter'] = (int)$aLastRow['id'];
                MLModule::gi()->setConfig('errorlog.errortypebackfill', $aState);
                return;
            }
        }

        unset($aState['localAfter']);
        $aState['start'] = (int)$aState['start'] + $iCount;
        $blFinished = count($aItems) < $iCount;
        if (isset($result['ROWCOUNT'])) {
            $blFinished = $blFinished || $aState['start'] >= (int)$result['ROWCOUNT'];
        }
        if ($blFinished) {
            $this->finishErrorTypeBackfill();
        } else {
            MLModule::gi()->setConfig('errorlog.errortypebackfill', $aState);
        }
    }

    /** Stable stored fields only: neither the shop product ID nor the historical md5. */
    protected function getErrorTypeMatchKey($aRow) {
        return json_encode(array(
            (string)$aRow['dateadded'], (string)$aRow['products_model'],
            (string)$aRow['errormessage'], (string)$aRow['BatchId'],
            (string)$aRow['errorrecommendation'],
        ));
    }

    /** Do not advance the cursor if any batch failed; successful updates are idempotent. */
    protected function updateBackfilledErrorTypes($aIdsByType, $sWhere) {
        $oDb = MLDatabase::getDbInstance();
        foreach ($aIdsByType as $sType => $aIds) {
            if ($oDb->query("UPDATE ".TABLE_MAGNA_ERRORLOG." SET ErrorType = '".$oDb->escape($sType)."' WHERE ".$sWhere
                ." AND id IN (".implode(', ', array_map('intval', $aIds)).")") === false) {
                return false;
            }
        }
        return true;
    }

    protected function finishErrorTypeBackfill() {
        MLModule::gi()->setConfig('errorlog.errortypebackfill', '');
        MLModule::gi()->setConfig('errorlog.errortypefilled', 2);
    }

    /**
     * @todo in V3 dont use serialize please use/create model for this table and just use save function (it uses json_encode).
     *       also extend data-field there are already keys existing like MOrderID, we need it for sync orders
     *       and test it, in shopadmin order view magnalister-tab
     */
    protected function processErrorAdditonalData(&$item) {
        //        $data = $item['ErrorData'];
        //		if (isset($data['MOrderID'])) {
        //			$o = MLDatabase::getDbInstance()->fetchOne('
        //				SELECT data FROM ' . TABLE_MAGNA_ORDERS . '
        //				WHERE special=\''.MLDatabase::getDbInstance()->escape($data['MOrderID']).'\'
        //			');
        //			if ($o === false) return;
        //			$o = @unserialize($o);
        //			if (!is_array($o)) {
        //				$o = array();
        //			}
        //			$o['ML_ERROR_LABEL'] = 'ML_GENERIC_ERROR_ORDERSYNC_FAILED';
        //			#echo print_m($o);
        //			$o = serialize($o);
        //			MLDatabase::getDbInstance()->update(TABLE_MAGNA_ORDERS, array('data' => $o), array('special' => $data['MOrderID']));
        //		}
    }
}
