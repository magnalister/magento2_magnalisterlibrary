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

class ML_Tools_Controller_Main_Tools_CloudShopLog extends ML_Core_Controller_Abstract {

    protected $aParameters = array('controller');

    /**
     * @var ML_CloudShop_Model_Table_CloudShop_ApiLog
     */
    protected $oApiLogTable = null;

    /**
     * @var ML_CloudShop_Model_Table_CloudShop_SyncLog
     */
    protected $oSyncLogTable = null;

    /**
     * @var ML_CloudShop_Model_Table_CloudShop_JobStatus
     */
    protected $oJobStatusTable = null;

    /**
     * Constructor - Initialize tables
     */
    public function __construct() {
        parent::__construct();

        try {
            MLFilesystem::gi()->loadClass('CloudShop_Model_Table_CloudShop_ApiLog');
            MLFilesystem::gi()->loadClass('CloudShop_Model_Table_CloudShop_SyncLog');
            MLFilesystem::gi()->loadClass('CloudShop_Model_Table_CloudShop_JobStatus');

            $this->oApiLogTable = new ML_CloudShop_Model_Table_CloudShop_ApiLog();
            $this->oSyncLogTable = new ML_CloudShop_Model_Table_CloudShop_SyncLog();
            $this->oJobStatusTable = new ML_CloudShop_Model_Table_CloudShop_JobStatus();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to initialize CloudShop Log tables: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Get API logs data with filters and pagination
     */
    public function callAjaxGetApiLogs() {
        $iPage = max(1, (int)MLRequest::gi()->data('page', 1));
        $iPerPage = max(10, min(100, (int)MLRequest::gi()->data('perpage', 25)));
        $iOffset = ($iPage - 1) * $iPerPage;

        // Build filters
        $aFilters = array();
        if (MLRequest::gi()->data('date_from')) {
            $aFilters['DateFrom'] = MLRequest::gi()->data('date_from') . ' 00:00:00';
        }
        if (MLRequest::gi()->data('date_to')) {
            $aFilters['DateTo'] = MLRequest::gi()->data('date_to') . ' 23:59:59';
        }
        if (MLRequest::gi()->data('url')) {
            $aFilters['URL'] = MLRequest::gi()->data('url');
        }
        if (MLRequest::gi()->data('http_method')) {
            $aFilters['Method'] = MLRequest::gi()->data('http_method');
        }
        if (MLRequest::gi()->data('response_code')) {
            $aFilters['ResponseCode'] = MLRequest::gi()->data('response_code');
        }
        if (MLRequest::gi()->data('request_type')) {
            $aFilters['RequestType'] = MLRequest::gi()->data('request_type');
        }
        if (MLRequest::gi()->data('body_search')) {
            $aFilters['BodySearch'] = MLRequest::gi()->data('body_search');
        }
        if (MLRequest::gi()->data('errors_only') === 'true') {
            $aFilters['ErrorsOnly'] = true;
        }

        $aLogs = $this->oApiLogTable->getLogs($aFilters, $iPerPage, $iOffset);
        $iTotalCount = $this->oApiLogTable->getLogsCount($aFilters);
        $iTotalPages = ceil($iTotalCount / $iPerPage);

        MLSetting::gi()->add('aAjax', array(
            'data' => $aLogs,
            'pagination' => array(
                'page' => $iPage,
                'per_page' => $iPerPage,
                'total_count' => $iTotalCount,
                'total_pages' => $iTotalPages,
            ),
            'filters' => $aFilters,
        ));
    }

    /**
     * AJAX: Get sync logs data with filters and pagination
     */
    public function callAjaxGetSyncLogs() {
        $iPage = max(1, (int)MLRequest::gi()->data('page', 1));
        $iPerPage = max(10, min(100, (int)MLRequest::gi()->data('perpage', 25)));
        $iOffset = ($iPage - 1) * $iPerPage;

        // Build filters
        $aFilters = array();
        if (MLRequest::gi()->data('date_from')) {
            $aFilters['DateFrom'] = MLRequest::gi()->data('date_from') . ' 00:00:00';
        }
        if (MLRequest::gi()->data('date_to')) {
            $aFilters['DateTo'] = MLRequest::gi()->data('date_to') . ' 23:59:59';
        }
        if (MLRequest::gi()->data('entity_type')) {
            $aFilters['EntityType'] = MLRequest::gi()->data('entity_type');
        }
        if (MLRequest::gi()->data('search')) {
            $aFilters['EntityIdentifier'] = MLRequest::gi()->data('search');
        }
        if (MLRequest::gi()->data('entity_shop_id')) {
            $aFilters['EntityShopID'] = MLRequest::gi()->data('entity_shop_id');
        }
        if (MLRequest::gi()->data('cache_type')) {
            $aFilters['CacheType'] = MLRequest::gi()->data('cache_type');
        }
        if (MLRequest::gi()->data('status')) {
            $aFilters['Status'] = MLRequest::gi()->data('status');
        }
        if (MLRequest::gi()->data('errors_only') === 'true') {
            $aFilters['ErrorsOnly'] = true;
        }

        $aLogs = $this->oSyncLogTable->getLogs($aFilters, $iPerPage, $iOffset);
        $iTotalCount = $this->oSyncLogTable->getLogsCount($aFilters);
        $iTotalPages = ceil($iTotalCount / $iPerPage);

        MLSetting::gi()->add('aAjax', array(
            'data' => $aLogs,
            'pagination' => array(
                'page' => $iPage,
                'per_page' => $iPerPage,
                'total_count' => $iTotalCount,
                'total_pages' => $iTotalPages,
            ),
            'filters' => $aFilters,
        ));
    }

    /**
     * AJAX: Get job status data with filters and pagination
     */
    public function callAjaxGetJobStatus() {
        $iPage = max(1, (int)MLRequest::gi()->data('page', 1));
        $iPerPage = max(10, min(100, (int)MLRequest::gi()->data('perpage', 25)));
        $iOffset = ($iPage - 1) * $iPerPage;

        // Build filters
        $aFilters = array();
        if (MLRequest::gi()->data('job_type')) {
            $aFilters['JobType'] = MLRequest::gi()->data('job_type');
        }
        if (MLRequest::gi()->data('status')) {
            $aFilters['Status'] = MLRequest::gi()->data('status');
        }
        if (MLRequest::gi()->data('date_from')) {
            $aFilters['DateFrom'] = MLRequest::gi()->data('date_from') . ' 00:00:00';
        }
        if (MLRequest::gi()->data('date_to')) {
            $aFilters['DateTo'] = MLRequest::gi()->data('date_to') . ' 23:59:59';
        }

        $aJobs = $this->oJobStatusTable->getJobs($aFilters, $iPerPage, $iOffset);
        $iTotalCount = $this->oJobStatusTable->getJobsCount($aFilters);
        $iTotalPages = ceil($iTotalCount / $iPerPage);

        // Calculate progress for each job
        foreach ($aJobs as &$aJob) {
            $aJob['Progress'] = ML_CloudShop_Model_Table_CloudShop_JobStatus::calculateProgress($aJob);
            $aJob['EstimatedTimeRemaining'] = ML_CloudShop_Model_Table_CloudShop_JobStatus::estimateTimeRemaining($aJob);
        }

        MLSetting::gi()->add('aAjax', array(
            'data' => $aJobs,
            'pagination' => array(
                'page' => $iPage,
                'per_page' => $iPerPage,
                'total_count' => $iTotalCount,
                'total_pages' => $iTotalPages,
            ),
            'filters' => $aFilters,
        ));
    }

    /**
     * AJAX: Get currently running jobs
     */
    public function callAjaxGetRunningJobs() {
        $aJobs = $this->oJobStatusTable->getRunningJobs();

        // Calculate progress for each job
        foreach ($aJobs as &$aJob) {
            $aJob['Progress'] = ML_CloudShop_Model_Table_CloudShop_JobStatus::calculateProgress($aJob);
            $aJob['EstimatedTimeRemaining'] = ML_CloudShop_Model_Table_CloudShop_JobStatus::estimateTimeRemaining($aJob);
        }

        MLSetting::gi()->add('aAjax', array(
            'data' => $aJobs,
        ));
    }

    /**
     * AJAX: Get statistics data
     */
    public function callAjaxGetStatistics() {
        $sToday = date('Y-m-d');
        $sYesterday = date('Y-m-d', strtotime('-1 day'));
        $sLastWeek = date('Y-m-d', strtotime('-7 days'));

        // API Request statistics
        $iTodayRequests = $this->oApiLogTable->getLogsCount(array(
            'DateFrom' => $sToday . ' 00:00:00',
        ));
        $iYesterdayRequests = $this->oApiLogTable->getLogsCount(array(
            'DateFrom' => $sYesterday . ' 00:00:00',
            'DateTo' => $sYesterday . ' 23:59:59',
        ));
        $iLastWeekRequests = $this->oApiLogTable->getLogsCount(array(
            'DateFrom' => $sLastWeek . ' 00:00:00',
        ));

        // Error statistics
        $iTodayErrors = $this->oApiLogTable->getLogsCount(array(
            'DateFrom' => $sToday . ' 00:00:00',
            'ErrorsOnly' => true,
        ));
        $iYesterdayErrors = $this->oApiLogTable->getLogsCount(array(
            'DateFrom' => $sYesterday . ' 00:00:00',
            'DateTo' => $sYesterday . ' 23:59:59',
            'ErrorsOnly' => true,
        ));

        // Sync statistics
        $iTodaySyncs = $this->oSyncLogTable->getLogsCount(array(
            'DateFrom' => $sToday . ' 00:00:00',
        ));
        $iTodaySyncErrors = $this->oSyncLogTable->getLogsCount(array(
            'DateFrom' => $sToday . ' 00:00:00',
            'ErrorsOnly' => true,
        ));

        // Running jobs
        $aRunningJobs = $this->oJobStatusTable->getRunningJobs();

        MLSetting::gi()->add('aAjax', array(
            'data' => array(
                'api_requests' => array(
                    'today' => $iTodayRequests,
                    'yesterday' => $iYesterdayRequests,
                    'last_week' => $iLastWeekRequests,
                ),
                'errors' => array(
                    'today' => $iTodayErrors,
                    'yesterday' => $iYesterdayErrors,
                ),
                'syncs' => array(
                    'today' => $iTodaySyncs,
                    'today_errors' => $iTodaySyncErrors,
                ),
                'running_jobs' => count($aRunningJobs),
            ),
        ));
    }

    /**
     * AJAX: Get detailed API log entry
     */
    public function callAjaxGetApiLogDetail() {
        $iID = (int)MLRequest::gi()->data('id');
        if ($iID <= 0) {
            throw new Exception('Invalid ID');
        }

        $oSelect = MLDatabase::factorySelectClass();
        $oSelect->select(array('*'))
                ->from('magnalister_cloudshop_api_log')
                ->where('ID = ' . (int)$iID);

        $aLog = $oSelect->getRowResult();
        if (!$aLog) {
            throw new Exception('Log entry not found');
        }

        MLSetting::gi()->add('aAjax', array('data' => $aLog));
    }

    /**
     * AJAX: Progress of the chunked product import (Shopware Cloud full import and product update).
     * Reads the chunk table and the ID collection state directly, so it works without job status logging.
     */
    public function callAjaxGetImportProgress() {
        try {
            MLFilesystem::gi()->loadClass('ShopwareCloud_Helper_ChunkManager');
        } catch (Exception $e) {
            // Only Shopware Cloud imports its products in chunks
            MLSetting::gi()->add('aAjax', array('data' => array('available' => false)));
            return;
        }
        $oChunkManager = new ML_ShopwareCloud_Helper_ChunkManager();

        $aImports = array();
        foreach (array('Product' => 'Full import', 'ProductUpdate' => 'Product update') as $sCronType => $sLabel) {
            $aStats = $oChunkManager->getProgressStatistics($sCronType);
            $aCollection = $oChunkManager->getIdCollectionState($sCronType);

            // While IDs are still collected, the chunks only contain part of the products - use the shop count from the start
            $iTotal = $aStats['Items'];
            if ($aCollection !== null && $aCollection['status'] === 'running' && !empty($aCollection['total'])) {
                $iTotal = max($iTotal, (int)$aCollection['total']);
            }
            $iRemaining = max(0, $iTotal - $aStats['ProcessedItems']);

            // A run younger than an hour would understate the hourly rate, extrapolate the last 15 minutes then
            $blRunsLongerThanAnHour = !empty($aStats['FirstStartedAt']) && strtotime($aStats['FirstStartedAt']) < time() - 3600;
            $iItemsPerHour = $blRunsLongerThanAnHour ? $aStats['ItemsLast60Min'] : $aStats['ItemsLast15Min'] * 4;

            $iLastCompletedAt = (int)getDBConfigValue('shopwareCloud' . $sCronType . 'CacheResetTime', '0', 0);
            // The full import starts again 3 days after it was completed (see ShopwareCloudAbstractCache)
            $iNextStartAt = $iLastCompletedAt + 3 * 24 * 60 * 60;

            $aImports[] = array(
                'cronType' => $sCronType,
                'label' => $sLabel,
                'stats' => $aStats,
                'collection' => $aCollection,
                'total' => $iTotal,
                'remaining' => $iRemaining,
                'itemsPerHour' => $iItemsPerHour,
                'etaSeconds' => ($iItemsPerHour > 0 && $iRemaining > 0) ? (int)round($iRemaining / $iItemsPerHour * 3600) : null,
                'lastCompletedAt' => $iLastCompletedAt > 0 ? date('Y-m-d H:i:s', $iLastCompletedAt) : null,
                'nextStartAt' => $sCronType !== 'Product' ? null : ($iNextStartAt > time() ? date('Y-m-d H:i:s', $iNextStartAt) : 'with the next cron run'),
                'updatedAtWindow' => $sCronType === 'ProductUpdate' ? array(
                    'from' => getDBConfigValue('shopwareCloudProductUpdateUpdatedAtMin', '0', null),
                    'to' => getDBConfigValue('shopwareCloudProductUpdateUpdatedAtMax', '0', null),
                ) : null,
            );
        }

        // Price and stock cron (ShopwareCloudProductPriceStockCache): walks the changed products without chunks
        $mWalk = getDBConfigValue('shopwareCloudProductPriceStockWalk', '0', null);
        if (is_string($mWalk)) {
            $mWalk = json_decode($mWalk, true);
        }
        $iPriceStockActiveTime = (int)getDBConfigValue('shopwareCloudProductPriceStockActiveTime', '0', 0);
        $iPriceStockFullWalkTime = (int)getDBConfigValue('shopwareCloudProductPriceStockFullWalkTime', '0', 0);
        $aPriceStock = array(
            'walk' => is_array($mWalk) ? $mWalk : null,
            'cursor' => (string)getDBConfigValue('shopwareCloudProductPriceStockAfter', '0', ''),
            'updatedAtWindow' => array(
                'from' => getDBConfigValue('shopwareCloudProductPriceStockUpdatedAtMin', '0', null),
                'to' => getDBConfigValue('shopwareCloudProductPriceStockUpdatedAtMax', '0', null),
            ),
            'lastActivityAt' => $iPriceStockActiveTime > 0 ? date('Y-m-d H:i:s', $iPriceStockActiveTime) : null,
            'lastFullWalkAt' => $iPriceStockFullWalkTime > 0 ? date('Y-m-d H:i:s', $iPriceStockFullWalkTime) : null,
            // same limit as ShopwareCloudProductUpdateCache::$iPriceStockCronActiveSeconds
            'productUpdateLeavesPriceAndStock' => $iPriceStockActiveTime > time() - 1800,
        );

        $oDb = MLDatabase::getDbInstance();
        MLSetting::gi()->add('aAjax', array(
            'data' => array(
                'available' => true,
                'imports' => $aImports,
                'priceStock' => $aPriceStock,
                'magnalisterProducts' => array(
                    'masters' => (int)$oDb->fetchOne("SELECT COUNT(*) FROM magnalister_products WHERE ParentId = 0"),
                    'total' => (int)$oDb->fetchOne("SELECT COUNT(*) FROM magnalister_products"),
                ),
            ),
        ));
    }

    /**
     * AJAX: Get current logging settings
     */
    public function callAjaxGetLoggingSettings() {
        $blApiLogging = (bool)getDBConfigValue('blCloudShopApiLoggingEnabled', '0', false);
        $iExpiresAt = (int)getDBConfigValue('iCloudShopApiLoggingEnabledUntil', '0', false);
        $iDuration = (int)getDBConfigValue('iCloudShopApiLoggingDuration', '600', false);

        // Auto-disable on read if window expired
        if ($blApiLogging && $iExpiresAt > 0 && $iExpiresAt < time()) {
            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'blCloudShopApiLoggingEnabled')
                ->set('value', '0')
                ->save();
            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'iCloudShopApiLoggingEnabledUntil')
                ->set('value', '0')
                ->save();
            $blApiLogging = false;
            $iExpiresAt = 0;
        }

        $aSettings = array(
            'api_logging' => $blApiLogging,
            'api_logging_duration' => $iDuration,
            'api_logging_expires_at' => $iExpiresAt,
            'api_logging_retention_hours' => 48,
            'sync_logging' => (bool)getDBConfigValue('blCloudShopSyncLoggingEnabled', '0', false),
            'job_status_logging' => (bool)getDBConfigValue('blCloudShopJobStatusLoggingEnabled', '0', false),
        );

        MLSetting::gi()->add('aAjax', array('data' => $aSettings));
    }

    /**
     * AJAX: Save logging settings
     */
    public function callAjaxSaveLoggingSettings() {
        $blApiLogging = MLRequest::gi()->data('api_logging') === 'true';
        $blSyncLogging = MLRequest::gi()->data('sync_logging') === 'true';
        $blJobStatusLogging = MLRequest::gi()->data('job_status_logging') === 'true';

        // API logging duration in seconds, clamped to [5 min, 24 h]
        $iApiLoggingDuration = (int)MLRequest::gi()->data('api_logging_duration', 600);
        $iApiLoggingDuration = max(300, min(86400, $iApiLoggingDuration));

        $iExpiresAt = $blApiLogging ? (time() + $iApiLoggingDuration) : 0;

        try {
            // Save to database using MLDatabase::factory('config')
            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'blCloudShopApiLoggingEnabled')
                ->set('value', $blApiLogging ? '1' : '0')
                ->save();

            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'iCloudShopApiLoggingDuration')
                ->set('value', (string)$iApiLoggingDuration)
                ->save();

            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'iCloudShopApiLoggingEnabledUntil')
                ->set('value', (string)$iExpiresAt)
                ->save();

            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'blCloudShopSyncLoggingEnabled')
                ->set('value', $blSyncLogging ? '1' : '0')
                ->save();

            MLDatabase::factory('config')
                ->set('mpId', '0')
                ->set('mkey', 'blCloudShopJobStatusLoggingEnabled')
                ->set('value', $blJobStatusLogging ? '1' : '0')
                ->save();

            MLSetting::gi()->add('aAjax', array(
                'success' => true,
                'message' => 'Logging settings saved successfully',
                'api_logging_expires_at' => $iExpiresAt,
            ));
        } catch (Exception $e) {
            throw new Exception('Failed to save settings: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Clean up old logs manually
     */
    public function callAjaxCleanupLogs() {
        try {
            $iApiDeleted = 0;
            $iSyncDeleted = 0;
            $iJobDeleted = 0;

            // Clean API logs (48 hours — API log volume is large on busy shops)
            if ($this->oApiLogTable) {
                $iApiDeleted = $this->oApiLogTable->deleteOldLogs(48);
            }

            // Clean Sync logs (30 days)
            if ($this->oSyncLogTable) {
                $iSyncDeleted = $this->oSyncLogTable->deleteOldLogs(30);
            }

            // Clean Job Status logs (30 days)
            if ($this->oJobStatusTable) {
                $iJobDeleted = $this->oJobStatusTable->deleteOldLogs(30);
            }

            $iTotalDeleted = $iApiDeleted + $iSyncDeleted + $iJobDeleted;

            MLSetting::gi()->add('aAjax', array(
                'success' => true,
                'message' => "Cleanup completed: {$iTotalDeleted} log entries deleted",
                'details' => array(
                    'api_logs' => $iApiDeleted,
                    'sync_logs' => $iSyncDeleted,
                    'job_status' => $iJobDeleted,
                    'total' => $iTotalDeleted,
                ),
            ));
        } catch (Exception $e) {
            throw new Exception('Failed to cleanup logs: ' . $e->getMessage());
        }
    }
}
