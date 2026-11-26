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

MLFilesystem::gi()->loadClass('Form_Helper_Controller_Widget_Form_PrepareAMCommon');
MLFilesystem::gi()->loadClass('Walmart_Helper_Model_Service_IndependentAttributes');

class ML_Walmart_Helper_Controller_Widget_Form_PrepareAMCommon extends ML_Form_Helper_Controller_Widget_Form_PrepareAMCommon {

    /**
     * The Walmart API returns DATA.attributes as a plain LIST; the shared
     * matching machinery compares attribute codes against the array keys
     * (strict ===), and stored matchings are keyed by them too. Numeric list
     * indexes would silently shift whenever the spec adds or reorders a field,
     * so re-key every attribute by its stable field id ('brand', 'condition', ...).
     *
     * @param string $sCategoryId
     * @return array
     */
    public function getCategoryDetails($sCategoryId) {
        if ($sCategoryId === ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER) {
            // the independent block is no product type: its rows come from GetCategoryIndependentAttributes
            return array();
        }
        $aCategoryDetails = parent::getCategoryDetails($sCategoryId);
        if (!empty($aCategoryDetails['DATA']['attributes'])) {
            $aKeyed = array();
            foreach ($aCategoryDetails['DATA']['attributes'] as $aAttribute) {
                if (isset($aAttribute['id']) && $aAttribute['id'] !== '') {
                    $sKey = (string)$aAttribute['id'];
                } elseif (isset($aAttribute['name']) && $aAttribute['name'] !== '') {
                    $sKey = (string)$aAttribute['name'];
                } else {
                    continue;
                }
                $aKeyed[$sKey] = $aAttribute;
            }
            $aCategoryDetails['DATA']['attributes'] = $aKeyed;
        }

        return $aCategoryDetails;
    }

    /** @var array|null API rows of the independent block, per request */
    protected $aIndependentRows = null;

    /**
     * The rows of the product-type-independent block (API
     * GetCategoryIndependentAttributes, cached a day) in the shape the React
     * matching reads; the names are the AddItems keys. Used by the prepare form
     * and the Attributes Matching tab.
     *
     * @return array name => row; empty when the API cannot be reached
     */
    public function independentAttributesForReact() {
        $aRows = array();
        foreach ($this->independentRows() as $sName => $aRow) {
            $aRows[$sName] = array(
                'value' => isset($aRow['title']) ? $aRow['title'] : $sName,
                'required' => !empty($aRow['mandatory']),
                'desc' => isset($aRow['desc']) ? $aRow['desc'] : '',
                'values' => !empty($aRow['values']) ? $aRow['values'] : array(),
                'dataType' => !empty($aRow['type']) ? $aRow['type'] : 'text',
            );
        }
        return $aRows;
    }

    /**
     * Values of one row of the independent block: its closed list (barcode
     * type, country, lag time), else the shop values of the matched attribute.
     *
     * @param string      $sMpAttributeCode
     * @param string|bool $sAttributeCode shop attribute code, false when none
     * @return array ['values' => value => label, 'from_mp' => bool]
     */
    public function independentAttributeValues($sMpAttributeCode, $sAttributeCode) {
        $aRows = $this->independentRows();
        if (!empty($aRows[$sMpAttributeCode]['values'])) {
            return array('values' => $aRows[$sMpAttributeCode]['values'], 'from_mp' => true);
        }
        $aValues = array();
        if ($sAttributeCode) {
            foreach ((array)$this->getShopAttributeValues($sAttributeCode) as $sValue) {
                $aValues[$sValue] = $sValue;
            }
        }
        return array('values' => $aValues, 'from_mp' => false);
    }

    /**
     * @return array name => API row
     */
    protected function independentRows() {
        if ($this->aIndependentRows === null) {
            $this->aIndependentRows = array();
            try {
                $aReply = MagnaConnector::gi()->submitRequestCached(array('ACTION' => 'GetCategoryIndependentAttributes'), 86400);
                if (isset($aReply['DATA']['attributes']) && is_array($aReply['DATA']['attributes'])) {
                    $this->aIndependentRows = $aReply['DATA']['attributes'];
                }
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
            }
        }
        return $this->aIndependentRows;
    }

    /** Keys of the Walmart contract the React form needs beyond the shared ones. */
    const REACT_KEYS = array('refPid', 'childAttributes', 'parentRefPid', 'triggerVid', 'groupId', 'group', 'groupTitle');

    /** Prefix of the variation-dimension entries of the matching form. */
    const VARIATION_PREFIX = 'variation_dim_';

    /**
     * The shared abstract keeps only value/required/desc/values/dataType of each
     * attribute. The React form also needs the parent-child keys of the Walmart
     * contract (conditionally required attributes) and the variation dimensions,
     * which live in DATA.variation_details — both are added here, for the Apply
     * and the Variations tab alike.
     *
     * @param array $aResult          getMPVariationAttributes() of the shared abstract, keyed by attribute id
     * @param array $aCategoryDetails getCategoryDetails() reply
     * @return array
     */
    public function enrichForReact(array $aResult, array $aCategoryDetails) {
        $aAttributes = isset($aCategoryDetails['DATA']['attributes']) ? $aCategoryDetails['DATA']['attributes'] : array();
        foreach ($aAttributes as $sKey => $aApiAttr) {
            if (!isset($aResult[$sKey])) {
                continue;
            }
            foreach (self::REACT_KEYS as $sField) {
                if (isset($aApiAttr[$sField])) {
                    $aResult[$sKey][$sField] = $aApiAttr[$sField];
                }
            }
        }

        $aDimensions = isset($aCategoryDetails['DATA']['variation_details']) ? $aCategoryDetails['DATA']['variation_details'] : array();
        foreach ($aDimensions as $aDimension) {
            $aResult[self::VARIATION_PREFIX.$aDimension['id']] = array(
                'value'    => $aDimension['name'],
                'required' => !empty($aDimension['required']),
                'dataType' => !empty($aDimension['type']) ? $aDimension['type'] : 'text',
                'values'   => self::specListValues($aDimension),
                'section'  => 'variation',
            );
        }

        return $aResult;
    }

    /**
     * The shared lists with the group "Additional Options" (own value, Walmart
     * value) first instead of after all shop attributes.
     *
     * @param array $aShopAttributes
     * @return array array($aShopCustomAttributes, $aShopAttributes)
     */
    public function initializeShopAttributeSelections($aShopAttributes) {
        /* @var $oOptions ML_Walmart_Helper_Model_Service_MatchingOptions */
        $oOptions = MLHelper::gi('Model_Service_MatchingOptions');
        list($aShopCustomAttributes, $aShopAttributes) = parent::initializeShopAttributeSelections($aShopAttributes);
        return array($oOptions->additionalOptionsFirst($aShopCustomAttributes), $oOptions->additionalOptionsFirst($aShopAttributes));
    }

    /**
     * Value source of a variation dimension (key variation_dim_<id>): its options
     * live in variation_details[].specList, not in DATA.attributes, so the shared
     * lookup cannot find them. A free-text dimension offers the shop's values.
     *
     * @param array       $aCategoryDetails getCategoryDetails() reply
     * @param string      $sMpAttributeCode variation_dim_<id>
     * @param string|bool $sAttributeCode   shop attribute code, false when none
     * @return array ['values' => value => label, 'from_mp' => bool]
     */
    public function variationDimensionValues(array $aCategoryDetails, $sMpAttributeCode, $sAttributeCode) {
        $sDimensionId = substr($sMpAttributeCode, strlen(self::VARIATION_PREFIX));
        $aDimensions = isset($aCategoryDetails['DATA']['variation_details']) ? $aCategoryDetails['DATA']['variation_details'] : array();

        foreach ($aDimensions as $aDimension) {
            if ((string)$aDimension['id'] === $sDimensionId && !empty($aDimension['specList'])) {
                return array('values' => self::specListValues($aDimension), 'from_mp' => true);
            }
        }

        $aValues = array();
        if ($sAttributeCode) {
            foreach ($this->getShopAttributeValues($sAttributeCode) as $sValue) {
                $aValues[$sValue] = $sValue;
            }
        }

        return array('values' => $aValues, 'from_mp' => false);
    }

    /**
     * Serializes the React saves into one record: the form's two instances flush
     * in parallel and each save is a read-modify-write. The lock is
     * also released at shutdown, because the save actions end the request inside
     * renderAjax().
     *
     * @param string $sScope the record being saved ('product_<id>' / 'category_<id>'), '' for none
     * @return string|null lock name, null when no lock was taken (the save then proceeds without)
     */
    public function acquireSaveLock($sScope) {
        if ($sScope === '') {
            return null;
        }
        try {
            $sLockName = 'mlwsv_'.md5(MLModule::gi()->getMarketPlaceId().'_'.$sScope);
            $oDb = MLDatabase::getDbInstance();
            $aRow = $oDb->fetchRow("SELECT GET_LOCK('".$oDb->escape($sLockName)."', 5) AS l");
            if ($aRow && isset($aRow['l']) && (string)$aRow['l'] === '1') {
                $oSelf = $this;
                register_shutdown_function(function () use ($oSelf, $sLockName) {
                    $oSelf->releaseSaveLock($sLockName);
                });
                return $sLockName;
            }
        } catch (Exception $oEx) {
            // save without the lock rather than not at all
        }
        return null;
    }

    /**
     * @param string|null $sLockName from acquireSaveLock()
     * @return void
     */
    public function releaseSaveLock($sLockName) {
        if (empty($sLockName)) {
            return;
        }
        try {
            $oDb = MLDatabase::getDbInstance();
            $oDb->fetchRow("SELECT RELEASE_LOCK('".$oDb->escape($sLockName)."') AS r");
        } catch (Exception $oEx) {
            // released anyway when the DB session ends
        }
    }

    /**
     * @param array $aDimension variation_details entry
     * @return array specId => specName
     */
    private static function specListValues(array $aDimension) {
        $aValues = array();
        if (!empty($aDimension['specList'])) {
            foreach ($aDimension['specList'] as $aSpec) {
                $aValues[(string)$aSpec['specId']] = $aSpec['specName'];
            }
        }
        return $aValues;
    }

}
