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
 * Bulk import of the Walmart productType taxonomy (Categories > Product Type
 * Groups > Product Types) into the local categories table. The tree browser
 * and the Attributes-Matching category picker read ONLY from this table —
 * the CategoriesMarketplace model never calls the API per tree level.
 */
class ML_Walmart_Model_Service_ImportCategories extends ML_Modul_Model_Service_ImportCategories_Abstract {

    protected $sTableName = 'magnalister_walmart_categories_marketplace';

    // 'Level' and 'Path' are API response keys (not table columns); they are
    // remapped/dropped in extendCategoryData() before the batch insert.
    protected $aTableColumns = array(
        'CategoryID',
        'CategoryName',
        'ParentID',
        'LeafCategory',
        'Level',
        'Path',
    );

    protected function extendCategoryData(&$dCategories, $timestamp) {
        foreach ($dCategories as &$dCategory) {
            $dCategory['CategoryLevel'] = isset($dCategory['Level']) ? (int)$dCategory['Level'] : 1;
            // API 'Path' is the human-readable name path; the plugin's
            // CategoryPath column holds the underscore-joined parent-ID path
            // (see getCategoryPathHtml), computed in createCategoriesPath().
            unset($dCategory['Level'], $dCategory['Path']);
            // The category pickers filter on AvailableStatus = 0 (available);
            // Walmart's taxonomy has no availability flag, so everything is available.
            $dCategory['AvailableStatus'] = 0;
            $dCategory['ImportOrUpdateTime'] = $timestamp;
        }
    }

    protected function createCategoriesPath() {
        $this->log('set parent'."\n\n", self::LOG_LEVEL_LOW);
        $oDB = MLDatabase::getDbInstance();
        $categories = $oDB->fetchArray("SELECT `CategoryID` FROM `".$this->sTableName.'`');

        $this->log('category number:'.count($categories)."\n\n", self::LOG_LEVEL_LOW);
        if (is_array($categories)) {
            foreach ($categories as $category) {
                $categoryId = $category['CategoryID'];
                $parentIds = $this->fetchParentIds($categoryId);
                $oDB->update($this->sTableName, [
                    'CategoryPath' => $parentIds
                ], [
                    'CategoryID' => $categoryId
                ]);
            }
        }
    }

    protected function fetchParentIds($categoryId) {
        $parentIdString = '';
        while ($categoryId != 0) {
            if ($row = MLDatabase::getDbInstance()->fetchRow("SELECT `CategoryID`, `ParentID` FROM ".$this->sTableName." WHERE CategoryID = '".MLDatabase::getDbInstance()->escape($categoryId)."'")) {
                $parentId = $row['ParentID'];
                $parentIdString = $parentId.($parentIdString ? '_'.$parentIdString : '');
                $categoryId = $parentId;
            } else {
                break;
            }
        }
        return $parentIdString;
    }

}
