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

MLFilesystem::gi()->loadClass('Database_Model_Table_Abstract');

/**
 * Table Model for Cloud Shop Job Status Tracking
 */
class ML_CloudShop_Model_Table_CloudShop_JobStatus extends ML_Database_Model_Table_Abstract {

    protected $sTableName = 'magnalister_cloudshop_job_status';

    protected $aFields = array(
        'ID' => array(
            'isKey' => true,
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => 'auto_increment', 'Comment' => 'Primary Key'
        ),
        'JobType' => array(
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment' => 'ProductCache, ProductUpdateCache, CategoryCache, etc.'
        ),
        'JobIdentifier' => array(
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Eindeutige Job-ID (z.B. CronType + Timestamp)'
        ),
        'Status' => array(
            'Type' => "enum('queued','running','completed','failed','stalled')", 'Null' => self::IS_NULLABLE_NO, 'Default' => 'queued', 'Extra' => '', 'Comment' => ''
        ),
        'StartTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Job Start'
        ),
        'EndTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Job Ende'
        ),
        'LastUpdate' => array(
            'Type' => 'timestamp', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'CURRENT_TIMESTAMP', 'Extra' => 'on update CURRENT_TIMESTAMP', 'Comment' => ''
        ),
        'LastHeartbeat' => array(
            'Type' => 'timestamp', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Letztes Lebenszeichen für Stall-Detection'
        ),
        'ProcessID' => array(
            'Type' => 'varchar(50)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'System Process ID'
        ),
        'TotalItems' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Gesamt zu verarbeitende Items'
        ),
        'ProcessedItems' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Bereits verarbeitete Items'
        ),
        'ErrorItems' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Items mit Fehler'
        ),
        'CurrentPage' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Aktuelle API Pagination Page'
        ),
        'CurrentChunk' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Aktueller Chunk'
        ),
        'Details' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'JSON mit zusätzlichen Details'
        ),
        'ErrorMessage' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Fehler-Details bei Status=failed'
        ),
        'CreatedAt' => array(
            'Type' => 'timestamp', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'CURRENT_TIMESTAMP', 'Extra' => '', 'Comment' => ''
        ),
    );

    protected $aTableKeys = array(
        'PRIMARY' => array(
            'Non_unique' => '0',
            'Column_name' => 'ID',
        ),
        'idx_job_type' => array(
            'Non_unique' => '1',
            'Column_name' => 'JobType',
        ),
        'idx_status' => array(
            'Non_unique' => '1',
            'Column_name' => 'Status',
        ),
        'idx_start_time' => array(
            'Non_unique' => '1',
            'Column_name' => 'StartTime',
        ),
        'idx_job_identifier' => array(
            'Non_unique' => '1',
            'Column_name' => 'JobIdentifier',
        ),
        'idx_last_update' => array(
            'Non_unique' => '1',
            'Column_name' => 'LastUpdate',
        ),
        'idx_last_heartbeat' => array(
            'Non_unique' => '1',
            'Column_name' => 'LastHeartbeat',
        ),
    );

    protected $sTableEngine = 'InnoDB';
    protected $sTableCharset = 'utf8mb4';
    protected $sTableComment = 'Job Status Tracking für Cloud-Shop Synchronisation';

    /**
     * Set default values for the model
     *
     * @return void
     */
    protected function setDefaultValues() {
        // No default values needed for this table
    }

    /**
     * Create a new job
     *
     * @param array $aData
     * @return int|false Insert ID or false on failure
     */
    public function createJob($aData) {
        $aInsertData = array(
            'JobType' => $aData['JobType'],
            'JobIdentifier' => isset($aData['JobIdentifier']) ? $aData['JobIdentifier'] : null,
            'Status' => isset($aData['Status']) ? $aData['Status'] : 'queued',
            'StartTime' => isset($aData['StartTime']) ? $aData['StartTime'] : null,
            'ProcessID' => isset($aData['ProcessID']) ? $aData['ProcessID'] : getmypid(),
            'TotalItems' => isset($aData['TotalItems']) ? $aData['TotalItems'] : 0,
            'ProcessedItems' => isset($aData['ProcessedItems']) ? $aData['ProcessedItems'] : 0,
            'ErrorItems' => isset($aData['ErrorItems']) ? $aData['ErrorItems'] : 0,
            'CurrentPage' => isset($aData['CurrentPage']) ? $aData['CurrentPage'] : 0,
            'CurrentChunk' => isset($aData['CurrentChunk']) ? $aData['CurrentChunk'] : 0,
            'Details' => isset($aData['Details']) ? $aData['Details'] : null,
        );

        try {
            // Direct insert instead of using save() to avoid ID increment issues
            MLDatabase::getDbInstance()->insert($this->sTableName, $aInsertData);
            return MLDatabase::getDbInstance()->getLastInsertId();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to create job: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update job status and progress
     *
     * @param int $iJobID
     * @param array $aData
     * @return bool
     */
    public function updateJob($iJobID, $aData) {
        try {
            // Use direct UPDATE query instead of save()
            $oUpdate = MLDatabase::factorySelectClass()
                ->update($this->sTableName, $aData)
                ->where('ID = ' . (int)$iJobID);

            $oUpdate->doUpdate();
            return true;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to update job: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update job heartbeat
     *
     * @param int $iJobID
     * @return bool
     */
    public function updateHeartbeat($iJobID) {
        try {
            $oUpdate = MLDatabase::factorySelectClass()
                ->update($this->sTableName, array(
                    'LastHeartbeat' => date('Y-m-d H:i:s')
                ))
                ->where('ID = ' . (int)$iJobID);

            $oUpdate->doUpdate();
            return true;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to update heartbeat: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get running jobs
     *
     * @return array
     */
    public function getRunningJobs() {
        try {
            $oSelect = MLDatabase::factorySelectClass()
                ->select(array('*'))
                ->from($this->sTableName)
                ->where("Status = 'running'")
                ->orderBy('StartTime DESC');

            $result = $oSelect->getResult();
            return is_array($result) ? $result : array();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to fetch running jobs: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Get job by ID
     *
     * @param int $iJobID
     * @return array|null
     */
    public function getJobByID($iJobID) {
        try {
            $oSelect = MLDatabase::factorySelectClass()
                ->select(array('*'))
                ->from($this->sTableName)
                ->where('ID = ' . (int)$iJobID);

            $result = $oSelect->getRowResult();
            return $result ? $result : null;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to fetch job: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get jobs with filters and pagination
     *
     * @param array $aFilters
     * @param int $iLimit
     * @param int $iOffset
     * @return array
     */
    public function getJobs($aFilters = array(), $iLimit = 50, $iOffset = 0) {
        $oSelect = MLDatabase::factorySelectClass();
        $oSelect->select(array('*'))
                ->from($this->sTableName);

        // Apply filters
        if (isset($aFilters['JobType']) && !empty($aFilters['JobType'])) {
            $oSelect->where("JobType = '" . MLDatabase::getDbInstance()->escape($aFilters['JobType']) . "'");
        }
        if (isset($aFilters['Status']) && !empty($aFilters['Status'])) {
            $oSelect->where("Status = '" . MLDatabase::getDbInstance()->escape($aFilters['Status']) . "'");
        }
        if (isset($aFilters['DateFrom']) && !empty($aFilters['DateFrom'])) {
            $oSelect->where("StartTime >= '" . MLDatabase::getDbInstance()->escape($aFilters['DateFrom']) . "'");
        }
        if (isset($aFilters['DateTo']) && !empty($aFilters['DateTo'])) {
            $oSelect->where("StartTime <= '" . MLDatabase::getDbInstance()->escape($aFilters['DateTo']) . "'");
        }

        // Order and pagination
        $oSelect->orderBy('StartTime DESC')
                ->limit($iOffset, $iLimit);

        try {
            $result = $oSelect->getResult();
            return is_array($result) ? $result : array();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to fetch jobs: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Get total count of jobs matching filters
     *
     * @param array $aFilters
     * @return int
     */
    public function getJobsCount($aFilters = array()) {
        $oSelect = MLDatabase::factorySelectClass();
        $oSelect->select(array('COUNT(*) as total'))
                ->from($this->sTableName);

        // Apply same filters as getJobs
        if (isset($aFilters['JobType']) && !empty($aFilters['JobType'])) {
            $oSelect->where("JobType = '" . MLDatabase::getDbInstance()->escape($aFilters['JobType']) . "'");
        }
        if (isset($aFilters['Status']) && !empty($aFilters['Status'])) {
            $oSelect->where("Status = '" . MLDatabase::getDbInstance()->escape($aFilters['Status']) . "'");
        }
        if (isset($aFilters['DateFrom']) && !empty($aFilters['DateFrom'])) {
            $oSelect->where("StartTime >= '" . MLDatabase::getDbInstance()->escape($aFilters['DateFrom']) . "'");
        }
        if (isset($aFilters['DateTo']) && !empty($aFilters['DateTo'])) {
            $oSelect->where("StartTime <= '" . MLDatabase::getDbInstance()->escape($aFilters['DateTo']) . "'");
        }

        try {
            $result = $oSelect->getRowResult();
            return $result ? (int)$result['total'] : 0;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to count jobs: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Mark stalled jobs (no heartbeat for more than X minutes)
     *
     * @param int $iMinutes
     * @return int Number of marked jobs
     */
    public function markStalledJobs($iMinutes = 5) {
        $sStallTime = date('Y-m-d H:i:s', strtotime("-{$iMinutes} minutes"));

        try {
            $oUpdate = MLDatabase::factorySelectClass()
                ->update($this->sTableName, array(
                    'Status' => 'stalled'
                ))
                ->where("Status = 'running'")
                ->where("LastHeartbeat < '" . MLDatabase::getDbInstance()->escape($sStallTime) . "'");

            return $oUpdate->doUpdate();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to mark stalled jobs: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Delete old completed jobs
     *
     * @param int $iDaysToKeep
     * @return int Number of deleted rows
     */
    public function deleteOldJobs($iDaysToKeep = 30) {
        $sDeleteDate = date('Y-m-d H:i:s', strtotime("-{$iDaysToKeep} days"));

        try {
            $oDelete = MLDatabase::factorySelectClass()
                ->delete($this->sTableName)
                ->from($this->sTableName)
                ->where("Status IN ('completed', 'failed', 'stalled')")
                ->where("EndTime < '" . MLDatabase::getDbInstance()->escape($sDeleteDate) . "'");

            return $oDelete->doDelete();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to delete old jobs: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Calculate progress percentage for a job
     *
     * @param array $aJob Job data array
     * @return float Progress percentage (0-100)
     */
    public static function calculateProgress($aJob) {
        if (empty($aJob['TotalItems']) || $aJob['TotalItems'] <= 0) {
            return 0.0;
        }

        $iProcessed = isset($aJob['ProcessedItems']) ? (int)$aJob['ProcessedItems'] : 0;
        $iTotal = (int)$aJob['TotalItems'];

        return round(($iProcessed / $iTotal) * 100, 2);
    }

    /**
     * Estimate time remaining for a job
     *
     * @param array $aJob Job data array
     * @return int|null Estimated seconds remaining, or null if cannot estimate
     */
    public static function estimateTimeRemaining($aJob) {
        if (empty($aJob['StartTime']) || empty($aJob['TotalItems']) || empty($aJob['ProcessedItems'])) {
            return null;
        }

        $iProcessed = (int)$aJob['ProcessedItems'];
        $iTotal = (int)$aJob['TotalItems'];

        if ($iProcessed <= 0 || $iTotal <= 0 || $iProcessed >= $iTotal) {
            return null;
        }

        $iStartTimestamp = strtotime($aJob['StartTime']);
        $iElapsedSeconds = time() - $iStartTimestamp;

        if ($iElapsedSeconds <= 0) {
            return null;
        }

        // Calculate items per second
        $fItemsPerSecond = $iProcessed / $iElapsedSeconds;

        // Calculate remaining items and time
        $iRemainingItems = $iTotal - $iProcessed;
        $iEstimatedSeconds = (int)($iRemainingItems / $fItemsPerSecond);

        return $iEstimatedSeconds;
    }

    /**
     * Delete old job status logs
     *
     * @param int $iDaysToKeep Number of days to keep (default: 30)
     * @return int Number of deleted rows
     */
    public function deleteOldLogs($iDaysToKeep = 30) {
        $sDeleteDate = date('Y-m-d H:i:s', strtotime("-{$iDaysToKeep} days"));

        try {
            $oDelete = MLDatabase::factorySelectClass()
                ->delete('')
                ->from($this->sTableName)
                ->where("StartTime < '" . MLDatabase::getDbInstance()->escape($sDeleteDate) . "'");

            return $oDelete->doDelete();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to delete old job status logs: ' . $e->getMessage());
            return 0;
        }
    }
}
