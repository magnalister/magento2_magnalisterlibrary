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

/**
 * Central Logger for CloudShop API communication (ShopwareCloud, Shopify)
 */
class ML_CloudShop_Helper_Logger {

    /**
     * Log levels
     */
    const LEVEL_DEBUG = 'debug';
    const LEVEL_INFO = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR = 'error';

    /**
     * @var ML_CloudShop_Helper_Logger|null
     */
    private static $instance = null;

    /**
     * @var string Current log level
     */
    protected $sLogLevel = self::LEVEL_DEBUG;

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
     * @var int|null Current active job ID
     */
    protected $iCurrentJobID = null;

    /**
     * @var bool Enable/Disable logging
     */
    protected $blLoggingEnabled = true;

    /**
     * @var bool Enable/Disable API logging
     */
    protected $blApiLoggingEnabled = false;

    /**
     * @var bool Enable/Disable Sync logging
     */
    protected $blSyncLoggingEnabled = false;

    /**
     * @var bool Enable/Disable Job Status logging
     */
    protected $blJobStatusLoggingEnabled = false;

    /**
     * Constructor
     */
    public function __construct() {
        // Don't instantiate table models here - use lazy loading instead
        // to avoid triggering ALTER TABLE on every request

        // Load log level from config if available
        $this->loadLogLevelFromConfig();
        $this->loadLoggingSettingsFromConfig();
    }

    /**
     * Get API Log Table instance (lazy loading)
     *
     * @return ML_CloudShop_Model_Table_CloudShop_ApiLog
     */
    protected function getApiLogTable() {
        if ($this->oApiLogTable === null) {
            MLFilesystem::gi()->loadClass('CloudShop_Model_Table_CloudShop_ApiLog');
            $this->oApiLogTable = new ML_CloudShop_Model_Table_CloudShop_ApiLog();
        }
        return $this->oApiLogTable;
    }

    /**
     * Get Sync Log Table instance (lazy loading)
     *
     * @return ML_CloudShop_Model_Table_CloudShop_SyncLog
     */
    protected function getSyncLogTable() {
        if ($this->oSyncLogTable === null) {
            MLFilesystem::gi()->loadClass('CloudShop_Model_Table_CloudShop_SyncLog');
            $this->oSyncLogTable = new ML_CloudShop_Model_Table_CloudShop_SyncLog();
        }
        return $this->oSyncLogTable;
    }

    /**
     * Get Job Status Table instance (lazy loading)
     *
     * @return ML_CloudShop_Model_Table_CloudShop_JobStatus
     */
    protected function getJobStatusTable() {
        if ($this->oJobStatusTable === null) {
            MLFilesystem::gi()->loadClass('CloudShop_Model_Table_CloudShop_JobStatus');
            $this->oJobStatusTable = new ML_CloudShop_Model_Table_CloudShop_JobStatus();
        }
        return $this->oJobStatusTable;
    }

    /**
     * Get singleton instance
     *
     * @return ML_CloudShop_Helper_Logger
     */
    public static function gi() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Load log level from configuration
     */
    protected function loadLogLevelFromConfig() {
        try {
            $sConfigLevel = MLSetting::gi()->get('sCloudShopLogLevel');
            if (!empty($sConfigLevel)) {
                $this->sLogLevel = $sConfigLevel;
            }
        } catch (Exception $e) {
            // Config not available, use default
        }
    }

    /**
     * Load logging enable/disable settings from configuration
     */
    protected function loadLoggingSettingsFromConfig() {
        try {
            $this->blApiLoggingEnabled = (bool)getDBConfigValue('blCloudShopApiLoggingEnabled', '0', false);

            if ($this->blApiLoggingEnabled) {
                $iExpiresAt = (int)getDBConfigValue('iCloudShopApiLoggingEnabledUntil', '0', false);
                if ($iExpiresAt > 0 && $iExpiresAt < time()) {
                    $this->disableApiLoggingInDb();
                    $this->blApiLoggingEnabled = false;
                }
            }
        } catch (Exception $e) {
            // Config not available, use default (false)
        }

        try {
            $this->blSyncLoggingEnabled = (bool)getDBConfigValue('blCloudShopSyncLoggingEnabled', '0', false);
        } catch (Exception $e) {
            // Config not available, use default (false)
        }

        try {
            $this->blJobStatusLoggingEnabled = (bool)getDBConfigValue('blCloudShopJobStatusLoggingEnabled', '0', false);
        } catch (Exception $e) {
            // Config not available, use default (false)
        }
    }

    /**
     * Persist API logging off after the auto-disable window elapsed.
     */
    protected function disableApiLoggingInDb() {
        try {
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
        } catch (Exception $e) {
            // Silently fail — next request will retry
        }
    }

    /**
     * Set log level
     *
     * @param string $sLevel
     */
    public function setLogLevel($sLevel) {
        $this->sLogLevel = $sLevel;
    }

    /**
     * Get current log level
     *
     * @return string
     */
    public function getLogLevel() {
        return $this->sLogLevel;
    }

    /**
     * Enable logging
     */
    public function enableLogging() {
        $this->blLoggingEnabled = true;
    }

    /**
     * Disable logging
     */
    public function disableLogging() {
        $this->blLoggingEnabled = false;
    }

    /**
     * Check if logging is enabled
     *
     * @return bool
     */
    public function isLoggingEnabled() {
        return $this->blLoggingEnabled;
    }

    /**
     * Check if a log level should be logged
     *
     * @param string $sLevel
     * @return bool
     */
    protected function shouldLog($sLevel) {
        if (!$this->blLoggingEnabled) {
            return false;
        }

        $aLevelHierarchy = array(
            self::LEVEL_DEBUG => 0,
            self::LEVEL_INFO => 1,
            self::LEVEL_WARNING => 2,
            self::LEVEL_ERROR => 3,
        );

        $iCurrentLevel = isset($aLevelHierarchy[$this->sLogLevel]) ? $aLevelHierarchy[$this->sLogLevel] : 0;
        $iRequestedLevel = isset($aLevelHierarchy[$sLevel]) ? $aLevelHierarchy[$sLevel] : 0;

        return $iRequestedLevel >= $iCurrentLevel;
    }

    /**
     * Log an API request
     *
     * @param array $aRequestData
     * @return int|false API Log ID or false on failure
     */
    public function logApiRequest($aRequestData) {
        if (!$this->blApiLoggingEnabled || !$this->shouldLog(self::LEVEL_DEBUG)) {
            return false;
        }

        // Run cleanup with 2% probability
        if (rand(1, 100) <= 2) {
            try {
                $this->getApiLogTable()->deleteOldLogs();
            } catch (Exception $e) {
                // Silently fail if cleanup fails
            }
        }

        try {
            $aLogData = array(
                'RequestTime' => isset($aRequestData['RequestTime']) ? $aRequestData['RequestTime'] : date('Y-m-d H:i:s'),
                'URL' => $aRequestData['URL'],
                'Method' => $aRequestData['Method'],
                'RequestType' => isset($aRequestData['RequestType']) ? $aRequestData['RequestType'] : null,
                'RequestBody' => isset($aRequestData['RequestBody']) ? $this->sanitizeData($aRequestData['RequestBody']) : null,
                'ResponseCode' => isset($aRequestData['ResponseCode']) ? $aRequestData['ResponseCode'] : null,
                'ResponseTime' => isset($aRequestData['ResponseTime']) ? $aRequestData['ResponseTime'] : null,
                'ResponseBody' => isset($aRequestData['ResponseBody']) ? $this->sanitizeData($aRequestData['ResponseBody']) : null,
                'ErrorMessage' => isset($aRequestData['ErrorMessage']) ? $aRequestData['ErrorMessage'] : null,
                'StackTrace' => isset($aRequestData['StackTrace']) ? $aRequestData['StackTrace'] : null,
                'CachedResponse' => isset($aRequestData['CachedResponse']) ? $aRequestData['CachedResponse'] : 0,
            );

            return $this->getApiLogTable()->logRequest($aLogData);
        } catch (Exception $e) {
            $this->logError('Failed to log API request: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log a sync event
     *
     * @param array $aSyncData
     * @return int|false Sync Log ID or false on failure
     */
    public function logSyncEvent($aSyncData) {
        if (!$this->blSyncLoggingEnabled || !$this->shouldLog(self::LEVEL_INFO)) {
            return false;
        }

        // Run cleanup with 2% probability
        if (rand(1, 100) <= 2) {
            try {
                $this->getSyncLogTable()->deleteOldLogs();
            } catch (Exception $e) {
                // Silently fail if cleanup fails
            }
        }

        try {
            $aLogData = array(
                'StartTime' => isset($aSyncData['StartTime']) ? $aSyncData['StartTime'] : date('Y-m-d H:i:s'),
                'EndTime' => isset($aSyncData['EndTime']) ? $aSyncData['EndTime'] : null,
                'EntityType' => $aSyncData['EntityType'],
                'EntityIdentifier' => isset($aSyncData['EntityIdentifier']) ? $aSyncData['EntityIdentifier'] : null,
                'EntityShopID' => isset($aSyncData['EntityShopID']) ? $aSyncData['EntityShopID'] : null,
                'CacheType' => isset($aSyncData['CacheType']) ? $aSyncData['CacheType'] : null,
                'ChunkNumber' => isset($aSyncData['ChunkNumber']) ? $aSyncData['ChunkNumber'] : null,
                'PageNumber' => isset($aSyncData['PageNumber']) ? $aSyncData['PageNumber'] : null,
                'Status' => isset($aSyncData['Status']) ? $aSyncData['Status'] : 'success',
                'ErrorMessage' => isset($aSyncData['ErrorMessage']) ? $aSyncData['ErrorMessage'] : null,
                'ProcessedCount' => isset($aSyncData['ProcessedCount']) ? $aSyncData['ProcessedCount'] : 0,
                'ErrorCount' => isset($aSyncData['ErrorCount']) ? $aSyncData['ErrorCount'] : 0,
                'Details' => isset($aSyncData['Details']) ? $aSyncData['Details'] : null,
                'ApiLogID' => isset($aSyncData['ApiLogID']) ? $aSyncData['ApiLogID'] : null,
            );

            return $this->getSyncLogTable()->logSyncEvent($aLogData);
        } catch (Exception $e) {
            $this->logError('Failed to log sync event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update an existing sync event
     *
     * @param int $iSyncLogID
     * @param array $aSyncData
     * @return bool
     */
    public function updateSyncEvent($iSyncLogID, $aSyncData) {
        try {
            return $this->getSyncLogTable()->updateSyncEvent($iSyncLogID, $aSyncData);
        } catch (Exception $e) {
            $this->logError('Failed to update sync event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Start a new job and return Job ID
     *
     * @param array $aJobData
     * @return int|false Job ID or false on failure
     */
    public function startJob($aJobData) {
        if (!$this->blJobStatusLoggingEnabled) {
            return false;
        }

        // Run cleanup with 2% probability
        if (rand(1, 100) <= 2) {
            try {
                $this->getJobStatusTable()->deleteOldLogs();
            } catch (Exception $e) {
                // Silently fail if cleanup fails
            }
        }

        try {
            $aData = array(
                'JobType' => $aJobData['JobType'],
                'JobIdentifier' => isset($aJobData['JobIdentifier']) ? $aJobData['JobIdentifier'] : null,
                'Status' => 'running',
                'StartTime' => date('Y-m-d H:i:s'),
                'LastHeartbeat' => date('Y-m-d H:i:s'),
                'ProcessID' => getmypid(),
                'TotalItems' => isset($aJobData['TotalItems']) ? $aJobData['TotalItems'] : 0,
                'ProcessedItems' => 0,
                'ErrorItems' => 0,
                'CurrentPage' => isset($aJobData['CurrentPage']) ? $aJobData['CurrentPage'] : 0,
                'CurrentChunk' => isset($aJobData['CurrentChunk']) ? $aJobData['CurrentChunk'] : 0,
                'Details' => isset($aJobData['Details']) ? $aJobData['Details'] : null,
            );

            $iJobID = $this->getJobStatusTable()->createJob($aData);
            $this->iCurrentJobID = $iJobID;
            return $iJobID;
        } catch (Exception $e) {
            $this->logError('Failed to start job: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update job progress
     *
     * @param int|null $iJobID Job ID (uses current job if null)
     * @param array $aData Update data
     * @return bool
     */
    public function updateJob($iJobID = null, $aData = array()) {
        if (!$this->blJobStatusLoggingEnabled) {
            return true;
        }

        $iJobID = $iJobID !== null ? $iJobID : $this->iCurrentJobID;

        if ($iJobID === null) {
            return false;
        }

        try {
            // Always update heartbeat
            $aData['LastHeartbeat'] = date('Y-m-d H:i:s');
            return $this->getJobStatusTable()->updateJob($iJobID, $aData);
        } catch (Exception $e) {
            $this->logError('Failed to update job: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Complete a job
     *
     * @param int|null $iJobID Job ID (uses current job if null)
     * @param bool $blSuccess True if successful, false if failed
     * @param string|null $sErrorMessage Optional error message
     * @return bool
     */
    public function completeJob($iJobID = null, $blSuccess = true, $sErrorMessage = null) {
        if (!$this->blJobStatusLoggingEnabled) {
            return true;
        }

        $iJobID = $iJobID !== null ? $iJobID : $this->iCurrentJobID;

        if ($iJobID === null) {
            return false;
        }

        try {
            $aData = array(
                'Status' => $blSuccess ? 'completed' : 'failed',
                'EndTime' => date('Y-m-d H:i:s'),
                'ErrorMessage' => $sErrorMessage,
            );

            $result = $this->getJobStatusTable()->updateJob($iJobID, $aData);

            if ($iJobID === $this->iCurrentJobID) {
                $this->iCurrentJobID = null;
            }

            return $result;
        } catch (Exception $e) {
            $this->logError('Failed to complete job: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Send heartbeat for current job
     *
     * @param int|null $iJobID Job ID (uses current job if null)
     * @return bool
     */
    public function heartbeat($iJobID = null) {
        if (!$this->blJobStatusLoggingEnabled) {
            return true;
        }

        $iJobID = $iJobID !== null ? $iJobID : $this->iCurrentJobID;

        if ($iJobID === null) {
            return false;
        }

        try {
            return $this->getJobStatusTable()->updateHeartbeat($iJobID);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Mark running jobs without heartbeat for the given minutes as stalled - their process ended without
     * completing them (killed, caller abort), otherwise they stay 'running' forever
     *
     * @param int $iMinutes
     * @return int Number of marked jobs
     */
    public function markStalledJobs($iMinutes) {
        if (!$this->blJobStatusLoggingEnabled) {
            return 0;
        }

        try {
            return $this->getJobStatusTable()->markStalledJobs($iMinutes);
        } catch (Throwable $e) {
            // runs at the start of every cron run, must never stop it
            return 0;
        }
    }

    /**
     * Find a running job by JobType
     *
     * @param string $sJobType The job type to search for
     * @return array|null The running job data or null if not found
     */
    public function findRunningJob($sJobType) {
        if (!$this->blJobStatusLoggingEnabled) {
            return null;
        }

        try {
            $aJobs = $this->getJobStatusTable()->getJobs(
                array('JobType' => $sJobType, 'Status' => 'running'),
                1,
                0
            );
            return !empty($aJobs) ? $aJobs[0] : null;
        } catch (Exception $e) {
            $this->logError('Failed to find running job: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get a job by its ID
     *
     * @param int $iJobID The job ID
     * @return array|null The job data or null if not found
     */
    public function getJobByID($iJobID) {
        if (!$this->blJobStatusLoggingEnabled) {
            return null;
        }

        try {
            return $this->getJobStatusTable()->getJobByID($iJobID);
        } catch (Exception $e) {
            $this->logError('Failed to get job by ID: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get current job ID
     *
     * @return int|null
     */
    public function getCurrentJobID() {
        return $this->iCurrentJobID;
    }

    /**
     * Set current job ID
     *
     * @param int $iJobID
     */
    public function setCurrentJobID($iJobID) {
        $this->iCurrentJobID = $iJobID;
    }

    /**
     * Log debug message
     *
     * @param string $sMessage
     * @param array $aContext
     */
    public function logDebug($sMessage, $aContext = array()) {
        if ($this->shouldLog(self::LEVEL_DEBUG)) {
            $this->writeToErrorLog('DEBUG', $sMessage, $aContext);
        }
    }

    /**
     * Log info message
     *
     * @param string $sMessage
     * @param array $aContext
     */
    public function logInfo($sMessage, $aContext = array()) {
        if ($this->shouldLog(self::LEVEL_INFO)) {
            $this->writeToErrorLog('INFO', $sMessage, $aContext);
        }
    }

    /**
     * Log warning message
     *
     * @param string $sMessage
     * @param array $aContext
     */
    public function logWarning($sMessage, $aContext = array()) {
        if ($this->shouldLog(self::LEVEL_WARNING)) {
            $this->writeToErrorLog('WARNING', $sMessage, $aContext);
        }
    }

    /**
     * Log error message
     *
     * @param string $sMessage
     * @param array $aContext
     */
    public function logError($sMessage, $aContext = array()) {
        if ($this->shouldLog(self::LEVEL_ERROR)) {
            $this->writeToErrorLog('ERROR', $sMessage, $aContext);
        }
    }

    /**
     * Write to error log
     *
     * @param string $sLevel
     * @param string $sMessage
     * @param array $aContext
     */
    protected function writeToErrorLog($sLevel, $sMessage, $aContext = array()) {
        try {
            $sContextString = !empty($aContext) ? ' | Context: ' . json_encode($aContext) : '';
            MLErrorLog::gi()->addError(
                0,
                'CloudShop_Logger',
                $sLevel,
                0,
                $sMessage . $sContextString
            );
        } catch (Exception $e) {
            // Silently fail if error logging fails
        }
    }

    /**
     * Sanitize sensitive data from request/response bodies
     *
     * @param mixed $mData
     * @return string|null
     */
    protected function sanitizeData($mData) {
        if ($mData === null) {
            return null;
        }

        if (is_string($mData)) {
            // Try to decode JSON
            $aDecoded = json_decode($mData, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($aDecoded)) {
                $mData = $aDecoded;
            } else {
                // not JSON - mask credentials that sit inside the string
                // ('Authorization: Bearer x', 'scheme://user:pass@host')
                return MLHelper::getSecretInstance()->maskSecretInString($mData);
            }
        }

        if (is_array($mData)) {
            // One classification for the whole plugin. Do not reintroduce a local key list
            // here: the one that used to stand at this spot matched only 7 exact names and
            // missed general.passphrase, mppassword, secretkey, clientsecret, spapitoken,
            // sw-access-key and Authorization. ML_Core_Helper_Secret is guarded by
            // Codepool/00_Dev/Test/check-secret-classification.php.
            return MLHelper::getSecretInstance()->maskAndEncode($mData);
        }

        return (string)$mData;
    }

}
