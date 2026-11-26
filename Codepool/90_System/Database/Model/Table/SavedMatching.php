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

/**
 * Attribute matchings the merchant saved under a name, to take them over in other
 * preparations of the same marketplace. One row per name; Matching holds the chosen
 * attributes in the same shape as a saved attribute matching.
 */
class ML_Database_Model_Table_SavedMatching extends ML_Database_Model_Table_Abstract {

    protected $sTableName = 'magnalister_attributematching_saved';

    protected $aFields = array(
        'Id' => array(
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => null, 'Extra' => 'auto_increment', 'Comment' => ''
        ),
        'Marketplace' => array(
            'isKey' => true,
            'Type' => 'varchar(30)', 'Null' => self::IS_NULLABLE_NO, 'Default' => null, 'Extra' => '', 'Comment' => 'shared by all tabs of the marketplace'
        ),
        'AttributeGroup' => array(
            'isKey' => true,
            'Type' => 'varchar(30)', 'Null' => self::IS_NULLABLE_NO, 'Default' => 'category', 'Extra' => '', 'Comment' => 'category or category_independent'
        ),
        'Name' => array(
            'isKey' => true,
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_NO, 'Default' => null, 'Extra' => '', 'Comment' => ''
        ),
        'mpID' => array(
            'Type' => 'int(11) unsigned', 'Null' => self::IS_NULLABLE_NO, 'Default' => '0', 'Extra' => '', 'Comment' => 'tab it was last saved from'
        ),
        'SourceIdentifier' => array(
            'Type' => 'varchar(100)', 'Null' => self::IS_NULLABLE_NO, 'Default' => '', 'Extra' => '', 'Comment' => 'category it was last saved from'
        ),
        'Matching' => array(
            'Type' => 'longtext', 'Null' => self::IS_NULLABLE_NO, 'Default' => null, 'Extra' => '', 'Comment' => 'attribute key => matching, json'
        ),
        'DefaultFor' => array(
            'Type' => 'text', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'json list of categories it is offered for when opened'
        ),
        'ModificationDate' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_NO, 'Default' => '2000-01-01 00:00:00', 'Extra' => '', 'Comment' => ''
        ),
    );

    protected $aTableKeys = array(
        'PRIMARY' => array('Non_unique' => '0', 'Column_name' => 'Id'),
        'UniqueName' => array('Non_unique' => '0', 'Column_name' => 'Marketplace, AttributeGroup, Name'),
    );

    protected function setDefaultValues() {
        return $this;
    }
}
