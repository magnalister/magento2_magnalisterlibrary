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

MLFilesystem::gi()->loadClass('Modul_Model_Table_Categories_Abstract');

class ML_Walmart_Model_Table_Walmart_CategoriesMarketplace extends ML_Modul_Model_Table_Categories_Abstract {

    /** Rows the product type search returns at most. */
    const SEARCH_LIMIT = 50;

    protected $sTableName = 'magnalister_walmart_categories_marketplace';

    protected $aFields = array(
        'CategoryID' => array(
            'isKey' => true,
            'Type' => 'varchar(50)', 'Null' => 'NO', 'Default' => 0, 'Extra' => '', 'Comment' => ''
        ),
        'CategoryName' => array(
            'Type' => 'varchar(128)', 'Null' => 'NO', 'Default' => '', 'Extra' => '', 'Comment' => ''
        ),
        'CategoryPath' => array(
            'Type' => 'varchar(500)', 'Null' => self::IS_NULLABLE_YES, 'Default' => '', 'Extra' => '', 'Comment' => ''
        ),
        'CategoryLevel' => array(
            'Type' => 'int(3)', 'Null' => self::IS_NULLABLE_NO, 'Default' => 1, 'Extra' => '', 'Comment' => ''
        ),
        'ParentID' => array(
            'Type' => 'varchar(50)', 'Null' => 'NO', 'Default' => 0, 'Extra' => '', 'Comment' => ''
        ),
        'LeafCategory' => array(
            'Type' => 'tinyint(4)', 'Null' => 'NO', 'Default' => 1, 'Extra' => '', 'Comment' => ''
        ),
        'CatType' => array(
            'Type' => 'int(3)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Category type'
        ),
        'AvailableStatus' => array(
            'Type' => 'int(3)', 'Null' => self::IS_NULLABLE_YES, 'Default' => null, 'Extra' => '', 'Comment' => 'Availability: 0 = available'
        ),
        'ImportOrUpdateTime' => array(
            'Type' => 'datetime', 'Null' => self::IS_NULLABLE_YES, 'Default' => NULL, 'Extra' => '', 'Comment' => ''
        )
    );

    public function setAFields(array $aFields)
    {
        $this->aFields = $aFields;
        return $this;
    }

    protected function setDefaultValues() {
    }

    /**
     * Override: Query local DB instead of calling magnalister API.
     * Walmart product types are bulk-imported by ImportCategories service, so no API call is needed.
     * @param bool $blForce
     * @return mixed
     */
    public function getChildCategories($blForce = false) {
        $oChildModel = new $this;
        $oChildModel->set('parentid', $this->get('categoryid'));
        $oChildList = $oChildModel->getList();
        $oChildList->getQueryObject()->orderBy('CategoryName');

        if ($blForce || $oChildList->getCountTotal() == 0) {
            $aCategories = MLDatabase::getDbInstance()->fetchArray("
                SELECT *
                  FROM `" . $this->sTableName . "`
                 WHERE ParentID = '" . MLDatabase::getDbInstance()->escape($this->get('categoryid')) . "'
            ");

            if (is_array($aCategories) && count($aCategories) > 0) {
                foreach ($aCategories as $iChildCat => $aChildCat) {
                    if (isset($aChildCat['CategoryID']) && $this->compareCategoryIds($aChildCat['CategoryID'], $this->get('categoryid'))) {
                        foreach ($aChildCat as $sKey => $sValue) {
                            $this->set($sKey, $sValue);
                        }
                        unset($aCategories[$iChildCat]);
                    }
                }
                if (count($aCategories) > 0) {
                    foreach ($aCategories as $aChildCat) {
                        $oChildList->add($aChildCat);
                    }
                }
            }
        }

        return $oChildList;
    }

    /**
     * Override: Use pre-computed CategoryPath column instead of recursive parent traversal.
     * This avoids the bug where traversing to root (categoryid=0) triggers an API call with ParentID=0.
     * @param bool $blHtml
     * @return string
     */
    public function getCategoryPathHtml($blHtml = true) {
        $sSeparator = $blHtml ? '&nbsp;<span class="cp_next">&gt;</span>&nbsp;' : ' > ';
        $sPath = '';
        $categoryPath = $this->get('CategoryPath');
        if (!empty($categoryPath)) {
            $categoryPath = MLDatabase::getDbInstance()->escape(
                (!empty($categoryPath) ? $categoryPath . '_' : '') . $this->get('CategoryID')
            );
            $aIds = explode('_', $categoryPath);
            // Remove '0' root entries
            $aIds = array_filter($aIds, function($id) { return $id !== '0' && $id !== ''; });
            if (is_array($aIds) && count($aIds) > 0) {
                $escapedIds = array_map(function($id) {
                    return "'" . MLDatabase::getDbInstance()->escape($id) . "'";
                }, $aIds);
                $aCategoryNames = MLDatabase::getDbInstance()->fetchArray('
                    SELECT `CategoryName` FROM `' . $this->sTableName . '`
                    WHERE `CategoryID` IN (' . implode(',', $escapedIds) . ')
                    ORDER BY FIELD(`CategoryID`,' . implode(',', $escapedIds) . ')', true);
                $sPath = implode($sSeparator, $aCategoryNames);
            }
        }
        return $sPath;
    }

    /**
     * Override: Call parent::getCategoryPath() (abstract version returning model objects)
     * since our getCategoryPath() now returns a string.
     * @param string $separator
     * @return string
     */
    public function getClickPath($separator = ' > ') {
        foreach (parent::getCategoryPath() as $oParentCat) {
            $aTitles[] = $oParentCat->get('categoryname');
        }

        if (isset($aTitles)) {
            $aTitles = array_reverse($aTitles);
            return implode($separator, $aTitles) . (count($aTitles) == 0 ? '' : $separator);
        }

        return '';
    }

    /**
     * Product types (the selectable leaves) whose own name or whose group's name
     * contains the term: own-name matches first, then names starting with the
     * term, then shorter names.
     *
     * @param string $sTerm
     * @return array[] array('id' => ..., 'name' => ..., 'path' => 'Category > Group')
     */
    public function searchProductTypes($sTerm) {
        $sTerm = trim((string)$sTerm);
        if (strlen($sTerm) < 2) {
            return array();
        }
        $sLike = $this->escapeSql(addcslashes($sTerm, '%_\\'));
        $sTable = '`' . $this->sTableName . '`';
        $aRows = $this->fetchSearchRows("
            SELECT pt.CategoryID, pt.CategoryName, ptg.CategoryName AS GroupName, cat.CategoryName AS TopName
              FROM " . $sTable . " pt
         LEFT JOIN " . $sTable . " ptg ON ptg.CategoryID = pt.ParentID
         LEFT JOIN " . $sTable . " cat ON cat.CategoryID = ptg.ParentID
             WHERE pt.LeafCategory = 1
               AND (pt.CategoryName LIKE '%" . $sLike . "%' OR ptg.CategoryName LIKE '%" . $sLike . "%')
          ORDER BY pt.CategoryName LIKE '%" . $sLike . "%' DESC,
                   pt.CategoryName LIKE '" . $sLike . "%' DESC,
                   CHAR_LENGTH(pt.CategoryName), pt.CategoryName
             LIMIT " . self::SEARCH_LIMIT
        );

        $aResults = array();
        foreach ((array)$aRows as $aRow) {
            $aResults[] = array(
                'id' => $aRow['CategoryID'],
                'name' => $aRow['CategoryName'],
                'path' => implode(' > ', array_filter(array($aRow['TopName'], $aRow['GroupName']))),
            );
        }
        return $aResults;
    }

    protected function escapeSql($sValue) {
        return MLDatabase::getDbInstance()->escape($sValue);
    }

    protected function fetchSearchRows($sSql) {
        return MLDatabase::getDbInstance()->fetchArray($sSql);
    }

}
