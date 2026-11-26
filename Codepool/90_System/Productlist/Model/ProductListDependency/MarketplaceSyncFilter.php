<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                            m a g n a l i s t e r
 *                                        boost your Online-Shop
 *
 *   -----------------------------------------------------------------------------
 *   @author magnalister
 *   @copyright 2010-2026 RedGecko GmbH -- http://www.redgecko.de
 *   @license Released under the MIT License (Expat)
 *   -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('ProductList_Model_ProductListDependency_SelectFilter_Abstract');

/**
 * @see select_marketplacesync_snippet.php
 */
class ML_ProductList_Model_ProductListDependency_MarketplaceSyncFilter extends ML_ProductList_Model_ProductListDependency_SelectFilter_Abstract {

    protected $aFilterValues = null;

    /**
     * Allowed filter keys for this marketplace.
     * Override in marketplace-specific subclass to allow more options (e.g. notTransferred, sync, expired).
     * @var string[]
     */
    protected $aAllowedFilterKeys = array('all', 'notActive', 'active');

    /**
     * I18n translation key prefix for filter labels.
     * Base class uses 'Simple' variant (2 options). Override to 'Productlist_Filter_aMarketplaceSync' for full 6-option set.
     * @var string
     */
    protected $sFilterI18nKey = 'Productlist_Filter_aMarketplaceSyncSimple';

    protected $aConfig = array(
        'blPrepareMode' => true,
    );

    /**
     * max count for chunks per request
     * @var int $iLimit
     */
    protected $iLimit = 100;
    
    /**
     * life-time for cache
     * @var int $iCacheLifeTime
     */
    protected $iCacheLifeTime = 1800;
    
    /**
     * delete cache after success
     * @var bool $blDeleteCache  default = false
     */
    protected $blDeleteCache = false;
    
    /**
     * constructor, deletes cache on none-ajax request
     */
    public function __construct() {
        if ($this->blDeleteCache && !MLHttp::gi()->isAjax()) {
            foreach (array('optimize', 'deleted', 'default') as $sStep) {
                MLCache::gi()->delete(strtoupper(get_class($this)).'__'.$sStep.'_'.MLModule::gi()->getMarketPlaceId().'.json');
            }
        }
    }

    /**
     * render current filter form-field
     * @param ML_Core_Controller_Abstract $oController
     * @param string $sFilterName
     * @return string rendered HTML
     */
    public function renderFilter(ML_Core_Controller_Abstract $oController, $sFilterName) {
        if (empty($this->aAllowedFilterKeys)) {
            return '';
        }
        return $oController->includeViewBuffered('widget_productlist_filter_select_marketplacesync_snippet', array(
            'aFilter' => array(
                'name' => $sFilterName,
                'value' => $this->getFilterValue(),
                'values' => $this->getFilterValues()
            )
        ));
    }

    /**
     * calcs filter-sql depended by request
     * @return string
     */
    protected function getFilterSql () {
        $sValue = strtolower($this->getFilterValue());
        switch ($sValue) {
            case 'notactive' : {
                $sSql = "(mpStatus.MagnalisterProductId  IS NULL OR mpStatus.transferred='0' OR mpStatus.deletedBy!='')";
                break;
            }
            case 'nottransferred' : {
                $sSql = "(mpStatus.MagnalisterProductId  IS NULL OR mpStatus.transferred='0')";
                break;
            }
            case 'active': {
                $sSql = "(mpStatus.transferred='1' AND mpStatus.deletedBy='')";
                break;
            }
            case 'sync':
            case 'button':
            case 'expired': {
            $sSql = "mpStatus.deletedBy='".MLDatabase::getDbInstance()->escape($sValue)."'";
                break;
            }
        }
        return $sSql;
    }
    
    /**
     * returns array with in or not in ident-type query-values
     * @return array array('in' => (array||null), 'notIn' => (array||null)) if null, filter-part is not active
     */
    public function getMasterIdents() {
        $sValue = $this->getFilterValue();
        if ($sValue !== 'all' && in_array($sValue, array_keys($this->getFilterValues()))) {
            $sProductTable = MLProduct::factory()->getTableName();
            $sIdentColumn = MLDatabase::factory('config')
                ->set('mpid', 0)->set('mkey', 'general.keytype')
                ->get('value') == 'pID' ? 'master.productsid' : 'master.productssku';
            $sSql = "
                SELECT DISTINCT ".$sIdentColumn."
                FROM `".$sProductTable."` master
                INNER JOIN `".$sProductTable."` variant ON master.id = variant.parentid
                LEFT JOIN `".MLDatabase::getMarketplaceSyncFilterTableInstance()->getTableName()."` mpStatus ON mpStatus.MagnalisterProductId = variant.id
                    AND mpStatus.`MarketplaceId` = '".MLModule::gi()->getMarketPlaceId()."'
                WHERE ".$this->getFilterSql()." AND master.ParentId='0'
            ";
            return array(
                'in'    => MLDatabase::getDbInstance()->fetchArray($sSql, true),
                'notIn' => null,
            );
        } else {
            return array(
                'in' => null,
                'notIn' => null
            );
        }
    }

    /**
     * check if variant is in filter or not
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return boolean
     */
    public function variantIsActive(ML_Shop_Model_Product_Abstract $oProduct) {
        //magnalister cannot prepare or upload only part of variations of one product,
        // it makes the process very complex, and also in synchronisation we don't support it
        //Because of that here it is not needed to exclude part of variants from product with marketplace status filter
        //        $sValue = $this->getFilterValue();
        //        if ($sValue !== 'all' && in_array($sValue, array_keys($this->getFilterValues()))) {
        //            $sSql = "
        //                SELECT COUNT(*)
        //                FROM  `".MLDatabase::getMarketplaceSyncFilterTableInstance()->getTableName()."` mpStatus
        //                WHERE  mpStatus.`MarketplaceId` = '".MLModule::gi()->getMarketPlaceId()."'
        //                       AND ".$this->getFilterSql()."
        //                       AND mpStatus.MagnalisterProductId = '".(int)$oProduct->get('id')."'
        //            ";
        //            $iCount = MLDatabase::getDbInstance()->fetchOne($sSql);
        //            if ($iCount == 0 && substr($sValue, 0, 3) == 'not' && $this->getConfig('blPrepareMode')) {
        //                $sSql = "
        //                    SELECT COUNT(*)
        //                    FROM  `".MLDatabase::getMarketplaceSyncFilterTableInstance()->getTableName()."` mpStatus
        //                    WHERE  mpStatus.`MarketplaceId` = '".MLModule::gi()->getMarketPlaceId()."'
        //                       AND mpStatus.MagnalisterProductId = '".(int)$oProduct->get('id')."'
        //                ";
        //                $iCount = MLDatabase::getDbInstance()->fetchOne($sSql);
        //                $iCount = $iCount > 0 ? 0 : 1;
        //            }
        //            return $iCount > 0 ? true : false;
        //        }
        return true;
    }
    
    /**
     * optimize table
     * @param ML_Core_Controller_Widget_ProgressBar $oProgress
     * @param string $sCacheName
     * @return boolean success
     */
    protected function stepOptimize (ML_Core_Controller_Widget_ProgressBar $oProgress, $sCacheName) {
        $sSql = "OPTIMIZE TABLE ".MLDatabase::getMarketplaceSyncFilterTableInstance()->getTableName().';';
        MLDatabase::getDbInstance()->query($sSql);
        $oProgress->addLog('sql: '.$sSql)->setTotal(100)->setDone(100);
        MLCache::gi()->set($sCacheName, '', $this->iCacheLifeTime);
        return true;
    }    
    
    
    protected function stepDefault(ML_Core_Controller_Widget_ProgressBar $oProgress, $sCacheName) {
        if (!MLCache::gi()->exists($sCacheName)) {
            return $this->stepDefaultNoCache($oProgress, $sCacheName);
        } else {
            return $this->stepDefaultCache($oProgress, $sCacheName);
        }
    }
    
    protected function getInventoryOnlySkusRequest () {
        return array(
            'ACTION'        => 'GetInventoryOnlySKUs',
            'SUBSYSTEM'     => MLModule::gi()->getMarketPlaceName(),
            'MARKETPLACEID' => MLModule::gi()->getMarketPlaceId(),
        );
    }
    
    /**
     * intialize table, get api items and save to cache
     * @param ML_Core_Controller_Widget_ProgressBar $oProgress
     * @param string $sCacheName
     * @return boolean success
     */
    protected function stepDefaultNoCache(ML_Core_Controller_Widget_ProgressBar $oProgress, $sCacheName) {
        // API call first — if it fails, DB state stays clean
        $aRequest = $this->getInventoryOnlySkusRequest();
        $oProgress->addLog('api: ' . $aRequest['ACTION'] . '(' . $aRequest['SUBSYSTEM'] . ': ' . $aRequest['MARKETPLACEID'] . ')');
        $aResponse = MagnaConnector::gi()->submitRequest($aRequest);
        $aItems = empty($aResponse['DATA']) ? array() : $aResponse['DATA'];
        // API succeeded — now safe to mark all as deleted; stepDefaultCache will restore active ones
        $sSql = "
            UPDATE ".MLDatabase::getMarketplaceSyncFilterTableInstance()->getTableName()."
            SET deletedBy = 'notML'
            WHERE deletedBy = ''
            AND MarketplaceId = '".MLModule::gi()->getMarketPlaceId()."';
        ";
        $oProgress->addLog('sql: ' . $sSql);
        MLDatabase::getDbInstance()->query($sSql);
        MLCache::gi()->set($sCacheName, array('done' => array(), 'items' => $aItems), $this->iCacheLifeTime);
        $oProgress->setTotal(count($aItems))->setDone(0);
        return false;// ever false
    }
    
    /**
     * walk api-items which are in cache
     * @param ML_Core_Controller_Widget_ProgressBar $oProgress
     * @param string $sCacheName
     * @return boolean success
     */
    protected function stepDefaultCache (ML_Core_Controller_Widget_ProgressBar $oProgress, $sCacheName) {
        $aItems = MLCache::gi()->get($sCacheName);
        $oProgress->setTotal(count($aItems['items']) + count($aItems['done']));
        $aUpdateLog = array();
        $aNotFoundLog = array();
        $iCount = 0;
        while (!empty($aItems['items']) && $iCount+1 <= $this->iLimit) {
            $iCount++;
            $sSku = array_shift($aItems['items']);
            $oProduct = MLProduct::factory()->getByMarketplaceSKU($sSku);
            if ($oProduct->exists()) {
                $aUpdateLog[] = $sSku;
                try {
                    MLDatabase::getMarketplaceSyncFilterTableInstance()->init(true)
                        ->set('MagnalisterProductId', $oProduct->get('id'))
                        ->set('ProductsSku', $sSku)
                        ->set('transferred', 1)
                        ->set('deletedBy', '')->save();
                } catch (Exception $ex) {
                    MLMessage::gi()->addDebug($ex);
                }
            } else {
                $aNotFoundLog[] = $sSku;
            }
            $aItems['done'][] = $sSku;
        }
        if (!empty($aUpdateLog)) {
            $oProgress->addLog('update as available: '.implode(', ',$aUpdateLog));
        }
        if (!empty($aNotFoundLog)) {
            $oProgress->addLog('products not found: '.implode(', ',$aNotFoundLog));
        }
        $oProgress->setDone(count($aItems['done']));
        MLCache::gi()->set($sCacheName, $aItems, $this->iCacheLifeTime);
        return empty($aItems['items']);
    }
    
    /**
     * sync. deleted items
     * @param ML_Core_Controller_Widget_ProgressBar $oProgress
     * @param string $sCacheName
     * @return boolean success
     */
    protected function stepDeleted (ML_Core_Controller_Widget_ProgressBar $oProgress, $sCacheName) {
        if (!MLCache::gi()->exists($sCacheName)) {
            $iOffset = 0;
        } else {
            $iOffset = MLCache::gi()->get($sCacheName);
        }
        $aRequest = array(
            'ACTION'        => 'GetInventory',
            'SUBSYSTEM'     => MLModule::gi()->getMarketPlaceName(),
            'MARKETPLACEID' => MLModule::gi()->getMarketPlaceId(),
            'LIMIT'         => $this->iLimit,
            'OFFSET'        => $iOffset,
            'ORDERBY'       => 'DateAdded',
            'SORTORDER'     => 'DESC',
            'FILTER'        => 'DELETED',
        );
        $oProgress->addLog('api: ' . $aRequest['ACTION'] . '(' . $aRequest['SUBSYSTEM'].'('.$aRequest['FILTER'].'): ' . $aRequest['MARKETPLACEID'] . ')');
        $aResponse = MagnaConnector::gi()->submitRequest($aRequest);
        //$aResponse = json_decode(file_get_contents(__DIR__.'/getInventory.json'), true);
        $oProgress->setTotal($aResponse['NUMBEROFLISTINGS']);
        $aItems = isset($aResponse['DATA']) && is_array($aResponse['DATA']) ? $aResponse['DATA'] : array();
        $aUpdateLog = array();
        $aNotFoundLog = array();
        foreach ($aItems as $aItem) {
            $oProduct = MLProduct::factory()->getByMarketplaceSKU($aItem['SKU']);
            if ($oProduct->exists()) {
                $aUpdateLog[] = $aItem['SKU'];
                try {
                    MLDatabase::getMarketplaceSyncFilterTableInstance()->init(true)
                        ->set('MagnalisterProductId', $oProduct->get('id'))
                        ->set('ProductsSku', $aItem['SKU'])
                        ->set('transferred', 1)
                        ->set('deletedBy', $aItem['deletedBy'])->save();
                } catch (Exception $ex) {
                    MLMessage::gi()->addDebug($ex);
                }
            } else {
                $aNotFoundLog[] = $aItem['SKU'];
            }
        }
        if (!empty($aUpdateLog)) {
            $oProgress->addLog('update as deleted: '.implode(', ',$aUpdateLog));
        }
        if (!empty($aNotFoundLog)) {
            $oProgress->addLog('products not found: '.implode(', ',$aNotFoundLog));
        }
        MLCache::gi()->set($sCacheName, $iOffset + count($aItems), $this->iCacheLifeTime);
        return $aResponse['NUMBEROFLISTINGS'] <= $iOffset + count($aItems);
    }
    
    /**
     * Return possible values for filtering
     * @return array array('filter-value' => 'translated-filter-value')
     */
    protected function getFilterValues() {
        if ($this->aFilterValues === null) {
            $aFilter = array();
            $valueList = $this->sortArrayBySuffix(MLI18n::gi()->get($this->sFilterI18nKey, array('marketplace' => MLModule::gi()->getMarketPlaceName(false))));
            foreach ($valueList as $sFilter => $sLabel) {
                if (!in_array($sFilter, $this->aAllowedFilterKeys)) {
                    continue;
                }
                $aSteps = array();
                if (in_array($sFilter, array('sync', 'expired'))) {
                    $aSteps = array('optimize', 'deleted', 'default');
                } elseif (in_array($sFilter, array('notTransferred', 'active', 'notActive'))) {
                    $aSteps = array('optimize', 'default');
                }
                foreach ($aSteps as $iStep => $sStep) {
                    $sCacheName = strtoupper(get_class($this)).'__'.$sStep.'_'.MLModule::gi()->getMarketPlaceId().'.json';
                    //$aInfo = MLCache::gi()->getInfo($sCacheName);
                    //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true).'---'.$aInfo['sKey'], $aInfo);
                    if (MLCache::gi()->exists($sCacheName)) {
                        $aData = MLCache::gi()->get($sCacheName);
                        //It could be "default" step is disrupted, then it should continue to the "default" step
                        if ($sStep !== 'default' || !isset($aData['items']) || count($aData['items']) === 0) {
                            unset($aSteps[$iStep]);
                        }
                    }
                }
                $aFilter[$sFilter] = array('value' => $sFilter, 'label'=> $sLabel, 'steps' => implode(',', $aSteps));
            }
            $this->aFilterValues = $aFilter;
        }
        return $this->aFilterValues;
    }

    private function sortArrayBySuffix(array $data) {
        $order = [
            'all' => 1,
            'notActive' => 2,
            'notTransferred' => 3,
            'active' => 4,
            'sync' => 5,
            'expired' => 6
        ];

        // Sort keys
        uksort($data, function ($a, $b) use ($order) {
            // Compare the order of the keys based on the $order list
            // The value 999 ensures that if undefined values occur, they are placed at the end
            $valueA = isset($order[$a]) ? $order[$a] : 999;
            $valueB = isset($order[$b]) ? $order[$b] : 999;

            return $valueA - $valueB;
        });

        return $data;
    }

    /**
     * executes sync for marketplace status table
     * @return $this
     */
    public function callAjax() {
        if (empty($this->aAllowedFilterKeys)) {
            return parent::callAjax();
        }
        $aSteps = explode(',', MLRequest::gi()->get('marketplacesyncfilter'));
        $aSteps = is_array($aSteps) ? $aSteps : array();
        /* @var $oProgress ML_Core_Controller_Widget_ProgressBar */
        $oProgress = MLController::gi('widget_progressbar')->setId('marketplacesyncfilter');
        if (count($aSteps) > 0) {
            $sStep = current($aSteps);
            $sCacheName = strtoupper(get_class($this)).'__'.$sStep.'_'.MLModule::gi()->getMarketPlaceId().'.json';
            if (method_exists($this, 'step'.$sStep)) {
                try {
                    if ($this->{'step'.$sStep}($oProgress, $sCacheName)) {
                        array_shift($aSteps);
                    }
                } catch (\Throwable $ex) {
                    MLMessage::gi()->addError($ex);
                    $aSteps = array();
                }
            } else {
                array_shift($aSteps);
            }
        }
        if (count($aSteps) == 0) {
            MLSetting::gi()->add('aAjax', array('success'=> true ));
            $oProgress->addLog('ready.');
        } else {
            $aParams = MLRequest::gi()->data();
            $aParams['marketplacesyncfilter'] = implode(',', $aSteps);
            MLSetting::gi()->add('aAjax', array('Next' => MLHttp::gi()->getUrl($aParams)));
        }
        $oProgress->render();
        return parent::callAjax();
    }
    
}