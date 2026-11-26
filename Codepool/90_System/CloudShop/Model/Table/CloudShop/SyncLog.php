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
 * Table Model for Cloud Shop Sync Event Logging
 */
class ML_CloudShop_Model_Table_CloudShop_SyncLog extends ML_Database_Model_Table_Abstract {

    protected $sTableName = 'magnalister_cloudshop_sync_log';

    protected $aFields = array(
        'ID' => array(
            'isKey' => true,
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => 'auto_increment', 'Comment' => 'Primary Key'
        ),
        'StartTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Start des Sync-Events'
        ),
        'EndTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Ende des Sync-Events'
        ),
        'EntityType' => array(
            'Type' => 'varchar(50)', 'Null' => self::IS_NULLABLE_NO, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Product, Category, Manufacturer, Property, Translation, etc.'
        ),
        'EntityIdentifier' => array(
            'Type' => 'varchar(255)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Flexibel: SKU, ProductID, CategoryID, Text wie "Größe"'
        ),
        'EntityShopID' => array(
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Shop-interne ID (z.B. Shopware Product UUID)'
        ),
        'CacheType' => array(
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'z.B. ProductCache, ProductUpdateCache, CategoryCache'
        ),
        'ChunkNumber' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Chunk Nummer falls chunked processing'
        ),
        'PageNumber' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'API Pagination Page Nummer'
        ),
        'Status' => array(
            'Type' => "enum('success','error','partial','skipped')", 'Null' => self::IS_NULLABLE_NO, 'Default' => 'success', 'Extra' => '', 'Comment' => ''
        ),
        'ErrorMessage' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'Fehler-Details'
        ),
        'ProcessedCount' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Anzahl verarbeiteter Items'
        ),
        'ErrorCount' => array(
            'Type' => 'int(11)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '0', 'Extra' => '', 'Comment' => 'Anzahl Fehler'
        ),
        'Details' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'JSON mit zusätzlichen Details'
        ),
        'ApiLogID' => array(
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => 'FK zu magnalister_cloudshop_api_log'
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
        'idx_start_time' => array(
            'Non_unique' => '1',
            'Column_name' => 'StartTime',
        ),
        'idx_entity_type' => array(
            'Non_unique' => '1',
            'Column_name' => 'EntityType',
        ),
        'idx_entity_identifier' => array(
            'Non_unique' => '1',
            'Column_name' => 'EntityIdentifier',
        ),
        'idx_entity_shop_id' => array(
            'Non_unique' => '1',
            'Column_name' => 'EntityShopID',
        ),
        'idx_status' => array(
            'Non_unique' => '1',
            'Column_name' => 'Status',
        ),
        'idx_cache_type' => array(
            'Non_unique' => '1',
            'Column_name' => 'CacheType',
        ),
        'ft_entity_identifier' => array(
            'Non_unique' => '1',
            'Index_type' => 'FULLTEXT',
            'Column_name' => 'EntityIdentifier',
        ),
    );

    protected $sTableEngine = 'InnoDB';
    protected $sTableCharset = 'utf8mb4';
    protected $sTableComment = 'Sync Event Logging für Cloud-Shops';

    /**
     * Set default values for the model
     *
     * @return void
     */
    protected function setDefaultValues() {
        // No default values needed for this table
    }

    /**
     * Log a sync event
     *
     * @param array $aData
     * @return int|false Insert ID or false on failure
     */
    public function logSyncEvent($aData) {
        $aInsertData = array(
            'StartTime' => isset($aData['StartTime']) ? $aData['StartTime'] : date('Y-m-d H:i:s'),
            'EndTime' => isset($aData['EndTime']) ? $aData['EndTime'] : null,
            'EntityType' => $aData['EntityType'],
            'EntityIdentifier' => isset($aData['EntityIdentifier']) ? $aData['EntityIdentifier'] : null,
            'EntityShopID' => isset($aData['EntityShopID']) ? $aData['EntityShopID'] : null,
            'CacheType' => isset($aData['CacheType']) ? $aData['CacheType'] : null,
            'ChunkNumber' => isset($aData['ChunkNumber']) ? $aData['ChunkNumber'] : null,
            'PageNumber' => isset($aData['PageNumber']) ? $aData['PageNumber'] : null,
            'Status' => isset($aData['Status']) ? $aData['Status'] : 'success',
            'ErrorMessage' => isset($aData['ErrorMessage']) ? $aData['ErrorMessage'] : null,
            'ProcessedCount' => isset($aData['ProcessedCount']) ? $aData['ProcessedCount'] : 0,
            'ErrorCount' => isset($aData['ErrorCount']) ? $aData['ErrorCount'] : 0,
            'Details' => isset($aData['Details']) ? $aData['Details'] : null,
            'ApiLogID' => isset($aData['ApiLogID']) ? $aData['ApiLogID'] : null,
        );

        try {
            // Direct insert instead of using save() to avoid ID increment issues
            MLDatabase::getDbInstance()->insert($this->sTableName, $aInsertData);
            return MLDatabase::getDbInstance()->getLastInsertId();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to log sync event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Update an existing sync event
     *
     * @param int $iID
     * @param array $aData
     * @return bool
     */
    public function updateSyncEvent($iID, $aData) {
        try {
            // Use direct UPDATE query instead of save()
            $oUpdate = MLDatabase::factorySelectClass()
                ->update($this->sTableName, $aData)
                ->where('ID = ' . (int)$iID);

            $oUpdate->doUpdate();
            return true;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to update sync event: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get sync logs with filters and pagination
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
        if (isset($aFilters['DateFrom']) && !empty($aFilters['DateFrom'])) {
            $oSelect->where("StartTime >= '" . MLDatabase::getDbInstance()->escape($aFilters['DateFrom']) . "'");
        }
        if (isset($aFilters['DateTo']) && !empty($aFilters['DateTo'])) {
            $oSelect->where("StartTime <= '" . MLDatabase::getDbInstance()->escape($aFilters['DateTo']) . "'");
        }
        if (isset($aFilters['EntityType']) && !empty($aFilters['EntityType'])) {
            $oSelect->where("EntityType = '" . MLDatabase::getDbInstance()->escape($aFilters['EntityType']) . "'");
        }
        if (isset($aFilters['EntityIdentifier']) && !empty($aFilters['EntityIdentifier'])) {
            $oSelect->where("MATCH(EntityIdentifier) AGAINST('" . MLDatabase::getDbInstance()->escape($aFilters['EntityIdentifier']) . "' IN BOOLEAN MODE)");
        }
        if (isset($aFilters['EntityShopID']) && !empty($aFilters['EntityShopID'])) {
            $oSelect->where("EntityShopID = '" . MLDatabase::getDbInstance()->escape($aFilters['EntityShopID']) . "'");
        }
        if (isset($aFilters['CacheType']) && !empty($aFilters['CacheType'])) {
            $oSelect->where("CacheType = '" . MLDatabase::getDbInstance()->escape($aFilters['CacheType']) . "'");
        }
        if (isset($aFilters['Status']) && !empty($aFilters['Status'])) {
            $oSelect->where("Status = '" . MLDatabase::getDbInstance()->escape($aFilters['Status']) . "'");
        }
        if (isset($aFilters['ErrorsOnly']) && $aFilters['ErrorsOnly']) {
            $oSelect->where("Status = 'error'");
        }

        // Order and pagination
        $oSelect->orderBy('StartTime DESC')
                ->limit($iOffset, $iLimit);

        try {
            $result = $oSelect->getResult();
            return is_array($result) ? $result : array();
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to fetch sync logs: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Get total count of sync logs matching filters
     *
     * @param array $aFilters
     * @return int
     */
    public function getLogsCount($aFilters = array()) {
        $oSelect = MLDatabase::factorySelectClass();
        $oSelect->select(array('COUNT(*) as total'))
                ->from($this->sTableName);

        // Apply same filters as getLogs
        if (isset($aFilters['DateFrom']) && !empty($aFilters['DateFrom'])) {
            $oSelect->where("StartTime >= '" . MLDatabase::getDbInstance()->escape($aFilters['DateFrom']) . "'");
        }
        if (isset($aFilters['DateTo']) && !empty($aFilters['DateTo'])) {
            $oSelect->where("StartTime <= '" . MLDatabase::getDbInstance()->escape($aFilters['DateTo']) . "'");
        }
        if (isset($aFilters['EntityType']) && !empty($aFilters['EntityType'])) {
            $oSelect->where("EntityType = '" . MLDatabase::getDbInstance()->escape($aFilters['EntityType']) . "'");
        }
        if (isset($aFilters['EntityIdentifier']) && !empty($aFilters['EntityIdentifier'])) {
            $oSelect->where("MATCH(EntityIdentifier) AGAINST('" . MLDatabase::getDbInstance()->escape($aFilters['EntityIdentifier']) . "' IN BOOLEAN MODE)");
        }
        if (isset($aFilters['EntityShopID']) && !empty($aFilters['EntityShopID'])) {
            $oSelect->where("EntityShopID = '" . MLDatabase::getDbInstance()->escape($aFilters['EntityShopID']) . "'");
        }
        if (isset($aFilters['CacheType']) && !empty($aFilters['CacheType'])) {
            $oSelect->where("CacheType = '" . MLDatabase::getDbInstance()->escape($aFilters['CacheType']) . "'");
        }
        if (isset($aFilters['Status']) && !empty($aFilters['Status'])) {
            $oSelect->where("Status = '" . MLDatabase::getDbInstance()->escape($aFilters['Status']) . "'");
        }
        if (isset($aFilters['ErrorsOnly']) && $aFilters['ErrorsOnly']) {
            $oSelect->where("Status = 'error'");
        }

        try {
            $result = $oSelect->getRowResult();
            return $result ? (int)$result['total'] : 0;
        } catch (Exception $e) {
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to count sync logs: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Delete old log entries
     *
     * @param int $iDaysToKeep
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
            MLErrorLog::gi()->addError(0, __CLASS__, __METHOD__, __LINE__, 'Failed to delete old sync logs: ' . $e->getMessage());
            return 0;
        }
    }
}
