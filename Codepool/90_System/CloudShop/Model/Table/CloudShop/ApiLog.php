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
 * Table Model for Cloud Shop API Request Logging
 */
class ML_CloudShop_Model_Table_CloudShop_ApiLog extends ML_Database_Model_Table_Abstract {

    protected $sTableName = 'magnalister_cloudshop_api_log';

    protected $aFields = array(
        'ID' => array(
            'isKey' => true,
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => 'auto_increment', 'Comment' => 'Primary Key'
        ),
        'RequestTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Zeitpunkt des Requests'
        ),
        'URL' => array(
            'Type' => 'varchar(500)', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment' => 'API Endpoint URL'
        ),
        'Method' => array(
            'Type' => 'varchar(10)', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment' => 'GET, POST, PUT, DELETE, PATCH'
        ),
        'RequestType' => array(
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'z.B. getProducts, updateProduct, getCategories'
        ),
        'RequestBody' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'JSON Request Body'
        ),
        'ResponseCode' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'HTTP Status Code'
        ),
        'ResponseTime' => array(
            'Type' => 'decimal(10,3)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Response Zeit in Sekunden'
        ),
        'ResponseBody' => array(
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'JSON Response Body'
        ),
        'ErrorMessage' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Fehler-Nachricht falls vorhanden'
        ),
        'StackTrace' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Stack Trace für Debugging'
        ),
        'CachedResponse' => array(
            'Type' => 'tinyint(1)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment' => 'War Response gecached?'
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
        'idx_request_time' => array(
            'Non_unique' => '1',
            'Column_name' => 'RequestTime',
        ),
        'idx_response_code' => array(
            'Non_unique' => '1',
            'Column_name' => 'ResponseCode',
        ),
        'idx_url' => array(
            'Non_unique' => '1',
            'Column_name' => 'URL',
        ),
        'idx_request_type' => array(
            'Non_unique' => '1',
            'Column_name' => 'RequestType',
        ),
    );

    /**
     * Set default values for the model
     *
     * @return void
     */
    protected function setDefaultValues() {
        // No default values needed for this table
    }

    /**
     * Log an API request
     *
     * @param array $aData
     * @return int|false Insert ID or false on failure
     */
    public function logRequest($aData) {
        $aInsertData = array(
            'RequestTime' => isset($aData['RequestTime']) ? $aData['RequestTime'] : date('Y-m-d H:i:s'),
            'URL' => $aData['URL'],
            'Method' => $aData['Method'],
            'RequestType' => isset($aData['RequestType']) ? $aData['RequestType'] : null,
            'RequestBody' => isset($aData['RequestBody']) ? $aData['RequestBody'] : null,
            'ResponseCode' => isset($aData['ResponseCode']) ? $aData['ResponseCode'] : null,
            'ResponseTime' => isset($aData['ResponseTime']) ? $aData['ResponseTime'] : null,
            'ResponseBody' => isset($aData['ResponseBody']) ? $aData['ResponseBody'] : null,
            'ErrorMessage' => isset($aData['ErrorMessage']) ? $aData['ErrorMessage'] : null,
            'StackTrace' => isset($aData['StackTrace']) ? $aData['StackTrace'] : null,
            'CachedResponse' => isset($aData['CachedResponse']) ? (int)$aData['CachedResponse'] : 0,
        );

        try {
            // Direct insert instead of using save() to avoid ID increment issues
            MLDatabase::getDbInstance()->insert($this->sTableName, $aInsertData);
            return MLDatabase::getDbInstance()->getLastInsertId();
        } catch (Exception $e) {
            MLMessage::gi()->addDebug('InsertError?', $e->getMessage());

            //MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to log API request: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get logs with filters and pagination
     *
     * @param array $aFilters
     * @param int $iLimit
     * @param int $iOffset
     * @return array
     */
    public function getLogs($aFilters = array(), $iLimit = 50, $iOffset = 0) {
        $oSelect = MLDatabase::factorySelectClass();
        $oSelect->select(array('*'))
                ->from($this->sTableName);

        // Apply filters
        if (!empty($aFilters['DateFrom'])) {
            $oSelect->where("RequestTime >= '" . MLDatabase::getDbInstance()->escape($aFilters['DateFrom']) . "'");
        }
        if (!empty($aFilters['DateTo'])) {
            $oSelect->where("RequestTime <= '" . MLDatabase::getDbInstance()->escape($aFilters['DateTo']) . "'");
        }
        if (!empty($aFilters['URL'])) {
            $oSelect->where("URL LIKE '%" . MLDatabase::getDbInstance()->escape($aFilters['URL']) . "%'");
        }
        if (!empty($aFilters['Method'])) {
            $oSelect->where("Method = '" . MLDatabase::getDbInstance()->escape($aFilters['Method']) . "'");
        }
        if (!empty($aFilters['ResponseCode'])) {
            $oSelect->where("ResponseCode = " . (int)$aFilters['ResponseCode']);
        }
        if (!empty($aFilters['RequestType'])) {
            $oSelect->where("RequestType = '" . MLDatabase::getDbInstance()->escape($aFilters['RequestType']) . "'");
        }
        if (!empty($aFilters['BodySearch'])) {
            $searchTerm = MLDatabase::getDbInstance()->escape($aFilters['BodySearch']);
            $oSelect->where("(RequestBody LIKE '%" . $searchTerm . "%' OR ResponseBody LIKE '%" . $searchTerm . "%')");
        }
        if (isset($aFilters['ErrorsOnly']) && $aFilters['ErrorsOnly']) {
            $oSelect->where('ErrorMessage IS NOT NULL OR ResponseCode >= 400');
        }

        // Order and pagination
        $oSelect->orderBy('RequestTime DESC')
                ->limit($iOffset, $iLimit);

        try {
            $result = $oSelect->getResult();
            return is_array($result) ? $result : array();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to fetch logs: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Get total count of logs matching filters
     *
     * @param array $aFilters
     * @return int
     */
    public function getLogsCount($aFilters = array()) {
        $oSelect = MLDatabase::factorySelectClass();
        $oSelect->select(array('COUNT(*) as total'))
                ->from($this->sTableName);

        // Apply same filters as getLogs
        if (!empty($aFilters['DateFrom'])) {
            $oSelect->where("RequestTime >= '" . MLDatabase::getDbInstance()->escape($aFilters['DateFrom']) . "'");
        }
        if (!empty($aFilters['DateTo'])) {
            $oSelect->where("RequestTime <= '" . MLDatabase::getDbInstance()->escape($aFilters['DateTo']) . "'");
        }
        if (!empty($aFilters['URL'])) {
            $oSelect->where("URL LIKE '%" . MLDatabase::getDbInstance()->escape($aFilters['URL']) . "%'");
        }
        if (!empty($aFilters['Method'])) {
            $oSelect->where("Method = '" . MLDatabase::getDbInstance()->escape($aFilters['Method']) . "'");
        }
        if (!empty($aFilters['ResponseCode'])) {
            $oSelect->where("ResponseCode = " . (int)$aFilters['ResponseCode']);
        }
        if (!empty($aFilters['RequestType'])) {
            $oSelect->where("RequestType = '" . MLDatabase::getDbInstance()->escape($aFilters['RequestType']) . "'");
        }
        if (!empty($aFilters['BodySearch'])) {
            $searchTerm = MLDatabase::getDbInstance()->escape($aFilters['BodySearch']);
            $oSelect->where("(RequestBody LIKE '%" . $searchTerm . "%' OR ResponseBody LIKE '%" . $searchTerm . "%')");
        }
        if (isset($aFilters['ErrorsOnly']) && $aFilters['ErrorsOnly']) {
            $oSelect->where('ErrorMessage IS NOT NULL OR ResponseCode >= 400');
        }

        try {
            $result = $oSelect->getRowResult();
            return $result ? (int)$result['total'] : 0;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to count logs: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Delete old log entries. API log retention is 48 hours by default
     * because volume can be extreme on busy shops.
     *
     * @param int $iHoursToKeep
     * @return int Number of deleted rows
     */
    public function deleteOldLogs($iHoursToKeep = 48) {
        $iHoursToKeep = max(1, (int)$iHoursToKeep);
        $sDeleteDate = date('Y-m-d H:i:s', strtotime("-{$iHoursToKeep} hours"));

        try {
            $oDelete = MLDatabase::factorySelectClass()
                ->delete('')
                ->from($this->sTableName)
                ->where("RequestTime < '" . MLDatabase::getDbInstance()->escape($sDeleteDate) . "'");

            return $oDelete->doDelete();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to delete old logs: ' . $e->getMessage());
            return 0;
        }
    }
}
