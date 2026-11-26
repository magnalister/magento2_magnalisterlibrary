<?php
/**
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
 * $Id$
 *
 * (c) 2010 - 2014 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('ProductList_Model_ProductListDependency_SelectFilter_Abstract');
class ML_ProductList_Model_ProductListDependency_LastPreparedFilter extends ML_ProductList_Model_ProductListDependency_SelectFilter_Abstract {
    
    protected $aFilterValues = null;

    /**
     * render current filter form-field
     * @param ML_Core_Controller_Abstract $oController
     * @param string $sFilterName
     * @return string rendered HTML
     */
    public function renderFilter(ML_Core_Controller_Abstract $oController, $sFilterName) {
        return $oController->includeViewBuffered('widget_productlist_filter_select_snippet', array('aFilter' => array(
            'name' => $sFilterName,
            'value' => $this->getFilterValue(),
            'values' => $this->getFilterValues()
        )));
    }
    
    /**
     * Return possible values for filtering
     * @return array array('filter-value' => 'translated-filter-value')
     */
    protected function getFilterValues() {
        if ($this->aFilterValues === null) {
            $aValues = array(
                'all' => array('value' => 'all', 'label' => MLI18n::gi()->get('Productlist_Filter_aLastPrepared_all')),
            );
            $oPrepare = MLDatabase::getPrepareTableInstance();
            $sField = $oPrepare->getPreparedTimestampFieldName();
            $aField = $oPrepare->getTableInfo($sField);
            $sSql = "
                SELECT DATE_FORMAT(".$sField.", '%Y-%m-%d %H:%i') AS preparedts, PreparedTSIsUTC AS isutc
                FROM ".$oPrepare->getTableName()."
                WHERE ".$oPrepare->getMarketplaceIdFieldName()."='".MLModule::gi()->getMarketPlaceId()."'
                ".($aField['Default'] !== null ? "AND ".$sField." != '".$aField['Default']."'" : '')."
                GROUP BY DATE_FORMAT(".$sField.", '%Y-%m-%d %H:%i'), PreparedTSIsUTC
                ORDER BY PreparedTSIsUTC DESC, MAX(".$sField.") DESC
                LIMIT 100
            ";
            $oLegacyTimeZone = $this->getLegacyDisplayTimeZone();
            $sFormat = MLI18n::gi()->get('Productlist_Filter_aLastPrepared_dateFormat');
            $aRows = MLDatabase::getDbInstance()->fetchArray($sSql);
            foreach (is_array($aRows) ? $aRows : array() as $aRow) {
                $sDateTime = $aRow['preparedts'];
                if (empty($sDateTime)) {
                    continue;
                }
                $blUtc = (bool)$aRow['isutc'];
                // New UTC rows are localized in the browser. Legacy labels retain their previous conversion.
                $oDate = new DateTime($sDateTime, $blUtc ? new DateTimeZone('UTC') : null);
                if (!$blUtc && $oLegacyTimeZone !== null) {
                    $oDate->setTimezone($oLegacyTimeZone);
                }
                $sValue = ($blUtc ? 'utc:' : '').$sDateTime;
                $aValues[$sValue] = array(
                    'value' => $sValue,
                    'label' => $oDate->format($sFormat)
                );
                if ($blUtc) {
                    $aValues[$sValue]['utc'] = $oDate->format('Y-m-d\\TH:i:s\\Z');
                    $aValues[$sValue]['dateformat'] = $sFormat;
                }
            }

            $this->aFilterValues = $aValues;
        }
        return $this->aFilterValues;
    }
    
    /** @return DateTimeZone|null The display setting used before UTC preparation timestamps. */
    protected function getLegacyDisplayTimeZone() {
        $sTimeZone = MLShop::gi()->getTimeZoneOnlyForShow();
        if (is_string($sTimeZone) && $sTimeZone !== '') {
            try {
                return new DateTimeZone($sTimeZone);
            } catch (Exception $e) {
                // Keep the legacy wall-clock label when the old display setting is invalid.
            }
        }
        return null;
    }

    /** Keep legacy and UTC rows separate even when their stored clock values coincide. */
    protected function getTimestampCondition($sPrefix = '') {
        $sValue = $this->getFilterValue();
        $blUtc = strpos($sValue, 'utc:') === 0;
        $sTimestamp = $blUtc ? substr($sValue, 4) : $sValue;
        return "DATE_FORMAT(".$sPrefix.MLDatabase::getPrepareTableInstance()->getPreparedTimestampFieldName().
            ", '%Y-%m-%d %H:%i') = '".MLDatabase::getDbInstance()->escape($sTimestamp)."'".
            " AND ".$sPrefix."PreparedTSIsUTC = ".($blUtc ? 1 : 0);
    }

    /**
     * returns array with in or not in ident-type query-values
     * @return array array('in' => (array||null), 'notIn' => (array||null)) if null, filter-part is not active
     */
    public function getMasterIdents() {
        $sValue = $this->getFilterValue();
        if ($sValue !== 'all' && in_array($sValue, array_keys($this->getFilterValues()))) {
            $sProductTable = MLProduct::factory()->getTableName();
            // get masterarticles which have prepared variants
            $sSql = "
                SELECT master.".(
                MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.keytype')->get('value') == 'pID'
                    ? 'productsid'
                    : 'productssku'
                )."
                FROM ".MLDatabase::getPrepareTableInstance()->getTableName()." prepare
                INNER JOIN ".$sProductTable." variant ON prepare.".MLDatabase::getPrepareTableInstance()->getProductIdFieldName()." = variant.id
                INNER JOIN ".$sProductTable." master ON variant.parentid = master.id
                WHERE ".$this->getTimestampCondition('prepare.')."
                AND prepare.".MLDatabase::getPrepareTableInstance()->getMarketplaceIdFieldName()." = '".MLModule::gi()->getMarketPlaceId()."'
                GROUP BY master.id
            ";
            return array(
                'in' => MLDatabase::getDbInstance()->fetchArray($sSql, true),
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
        $sValue = $this->getFilterValue();
        if ($sValue !== 'all' && in_array($sValue, array_keys($this->getFilterValues()))) {
            return MLDatabase::getDbInstance()->fetchOne("
                SELECT COUNT(*)
                  FROM ".MLDatabase::getPrepareTableInstance()->getTableName()."
                 WHERE     " . MLDatabase::getPrepareTableInstance()->getMarketplaceIdFieldName() . " = '" . MLModule::gi()->getMarketPlaceId() . "'
                       AND ".$this->getTimestampCondition()."
                       AND ".MLDatabase::getPrepareTableInstance()->getProductIdFieldName()." = '".(int)$oProduct->get('id')."'
            ") > 0 ? true : false;
        }
        return true;
    }

}
