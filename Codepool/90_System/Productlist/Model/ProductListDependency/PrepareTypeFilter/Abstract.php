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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('Productlist_Model_ProductListDependency_Abstract');
/**
 * Prepare-type filter shared by the marketplaces with an 'apply' and a 'match' tab
 * (Amazon, Cdiscount, Kaufland, PriceMinister). The marketplace classes only give it
 * the name the product list loads it by.
 */
abstract class ML_Productlist_Model_ProductListDependency_PrepareTypeFilter_Abstract extends ML_Productlist_Model_ProductListDependency_Abstract {
    
    /**
     * Return possible values for filtering
     * @return array array('filter-value' => 'translated-filter-value')
     */
    protected function getFilterValues () {
        $aValues = array();
        foreach (
            array( 'apply' => 'apply',
            'match' => 'match'
        ) as $sFilterKey => $sFilterValue){
            $aValues[$sFilterKey] = array('value' => $sFilterKey, 'label' => $sFilterValue);
        }
        return $aValues;
    }
        
    /**
     * render current filter form-field
     * @param ML_Core_Controller_Abstract $oController
     * @param string $sFilterName
     * @return string rendered HTML
     */
    public function renderFilter(ML_Core_Controller_Abstract $oController, $sFilterName) {
        return '';
    }
    
    public function setFilterValue($sValue) {
        if (in_array($sValue, array_keys($this->getFilterValues()))) {
            parent::setFilterValue($sValue);
        }
        return $this;
    }


    /**
     * check if variant is in filter or not
     * Cross-prepared variants are not excluded but marked for display purposes.
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return boolean
     */
    public function variantIsActive(ML_Shop_Model_Product_Abstract $oProduct) {
        self::$sCurrentPrepareType = $this->getConfig('PrepareType');
        return true;
    }

    /**
     * returns array with in or not in ident-type query-values
     * Cross-prepared masters are not excluded but marked for display purposes.
     * One query marks each master that has a variant prepared in the other tab,
     * together with all of that master's variants, so no id list has to travel
     * back to MySQL. The masters are made distinct first, so the sibling join
     * runs once per master and not once per prepared variant.
     * @return array array('in' => (array||null), 'notIn' => (array||null)) if null, filter-part is not active
     */
    public function getMasterIdents() {
        $sValue = $this->getConfig('PrepareType');
        self::$sCurrentPrepareType = $sValue;
        $sCompare = $sValue === 'match' ? "'apply'" : "'manual' , 'auto'";
        $sProductTable = MLProduct::factory()->getTableName();
        $oPrepareTable = MLDatabase::getPrepareTableInstance();

        $sSql = "
                SELECT prepared.masterid, sibling.id AS variantid
                  FROM (
                            SELECT DISTINCT master.id AS masterid
                              FROM ".$oPrepareTable->getTableName()." prepare
                        INNER JOIN ".$sProductTable." variant ON prepare.".$oPrepareTable->getProductIdFieldName()." = variant.id
                        INNER JOIN ".$sProductTable." master ON variant.parentid = master.id
                             WHERE     prepare.PrepareType IN(".$sCompare.")
                                   AND prepare.".$oPrepareTable->getMarketplaceIdFieldName()." = '".MLModule::gi()->getMarketPlaceId()."'
                       ) prepared
            INNER JOIN ".$sProductTable." sibling ON sibling.parentid = prepared.masterid
        ";

        $aResults = MLDatabase::getDbInstance()->fetchArray($sSql);
        if (is_array($aResults)) {
            foreach ($aResults as $aRow) {
                self::markProductCrossPrepared($aRow['masterid']);
                self::markProductCrossPrepared($aRow['variantid']);
            }
        }

        return array(
            'in' => null,
            'notIn' => null,
        );
    }

}
