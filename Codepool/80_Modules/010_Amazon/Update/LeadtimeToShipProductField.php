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

MLFilesystem::gi()->loadClass('Core_Update_Abstract');

/**
 * Moves the handling time of an installation that ran the intermediate 'leadtimetoship.productfield'
 * configuration onto the single 'leadtimetoship' field.
 *
 * That key held the shop product field the handling time was read from, next to the fixed value in
 * 'leadtimetoship'. Both were merged into one field, because a merchant could not tell which of the
 * two was in effect. The old key is not read anywhere any more and is no longer rendered, so
 * without this the setting would stay in magnalister_config, silently stop having an effect and be
 * invisible in the configuration.
 *
 * A field that was matched there is carried over as the handling time source of the merged field,
 * provided the shop system still offers it - the fields that can be selected are declared by the
 * shop now, see ML_Shop_Model_ConfigForm_Shop_Abstract::getHandlingTimeSourceValues(). If it does
 * not (the intermediate state offered every product field of the shop, while a handling time source
 * has to hold a number of days), the fixed value that is already stored in 'leadtimetoship' stays in
 * effect and only the orphaned row is removed. Nobody is moved onto a per item source they never
 * chose, and nobody is moved onto one they cannot see in the configuration.
 */
class ML_Amazon_Update_LeadtimeToShipProductField extends ML_Core_Update_Abstract {

    /**
     * Configuration key of the intermediate state. Rows exist with and without the marketplace
     * prefix, see ML_Modul_Model_Modul_Abstract::getConfig().
     */
    const OBSOLETE_KEY = 'leadtimetoship.productfield';

    /**
     * Prefix of the merged value, spelled out instead of taken from
     * ML_Amazon_Model_Modul::LEADTIMETOSHIP_PRODUCTFIELD_PREFIX: an update script runs without a
     * current marketplace, so the module class is not loadable here, and a migration has to keep
     * writing what it wrote on the day it shipped anyway.
     *
     * No shop field name is spelled out next to it. Which fields exist is the business of the shop
     * system - Shopware 6 has one dedicated delivery time, Shopify has the metafields of the
     * merchant - so the migration carries the matched field over instead of naming a target itself.
     */
    const VALUE_PREFIX = 'productfield:';

    /**
     * @var array|null
     */
    protected $aObsoleteRows = null;

    /**
     * @return bool
     */
    public function needExecution() {
        $aRows = $this->getObsoleteRows();

        return !empty($aRows);
    }

    /**
     * Exceptions are deliberately not caught here: ML_Core_Controller_Do_Update logs the failing
     * class, offers 'Again' and 'Skip current class' and stops the run. Swallowing them would
     * report a successful update while the setting silently stopped having an effect, which is
     * the exact situation this script exists to prevent.
     *
     * @return ML_Core_Update_Abstract
     */
    public function execute() {
        $aShopFields = MLFormHelper::getShopInstance()->getHandlingTimeSourceValues();

        $aDropped = array();
        foreach ($this->getObsoleteRows() as $aRow) {
            // an empty value means the merchant matched no field, so the fixed value applied, and a
            // field the shop does not offer any more cannot be shown in the configuration - both
            // keep the fixed value that is already stored and only lose the orphaned row
            $sField = trim((string)$aRow['value']);
            if ($sField !== '' && array_key_exists($sField, $aShopFields)) {
                MLDatabase::factory('config')
                    ->set('mpid', (int)$aRow['mpID'])
                    ->set('mkey', 'leadtimetoship')
                    ->set('value', self::VALUE_PREFIX.$sField)
                    ->save()
                ;
            } elseif ($sField !== '') {
                $aDropped[] = array('mpID' => (int)$aRow['mpID'], 'field' => $sField);
            }
        }
        if (!empty($aDropped)) {
            // a matched field that is not carried over leaves the marketplace on its fixed value,
            // which is a change the merchant does not see anywhere - the shop can also answer with
            // an empty list for a reason that has nothing to do with the field, a shopify shop
            // whose metafields have not been read yet among them, and support has no way of
            // telling the two apart afterwards without this. MLLog and not MLMessage::addDebug():
            // the debug messages are dropped unless blDebug is set, which no merchant
            // installation has, while this file survives where support looks.
            MLLog::gi()->add(
                'Update_LeadtimeToShipProductField',
                array(
                    'message' => count($aDropped).' matched shop field(s) not carried over,'
                        .' the shop offers '.count($aShopFields).' handling time source(s)'
                        .' - those marketplaces stay on their stored fixed value',
                    'dropped' => $aDropped,
                    'offeredFields' => array_keys($aShopFields),
                )
            );
        }
        $this->getObsoleteRowsQuery()->delete('magnalister_config')->doDelete();
        $this->aObsoleteRows = null;

        return parent::execute();
    }

    /**
     * Rows of the obsolete configuration key, one per marketplace it was saved for.
     *
     * @return array
     */
    protected function getObsoleteRows() {
        if ($this->aObsoleteRows === null) {
            $this->aObsoleteRows = array();
            if (MLDatabase::getDbInstance()->tableExists('magnalister_config')) {
                $this->aObsoleteRows = $this->getObsoleteRowsQuery()
                    ->select('mpID, mkey, `value`')
                    ->getResult()
                ;
            }
        }

        return $this->aObsoleteRows;
    }

    /**
     * Query on the rows of the obsolete key, used for reading them and for removing them.
     *
     * @return ML_Database_Model_Query_Select
     */
    protected function getObsoleteRowsQuery() {
        $sKey = MLDatabase::getDbInstance()->escape(self::OBSOLETE_KEY);

        return MLDatabase::factorySelectClass()
            ->from('magnalister_config')
            ->where("mkey = '".$sKey."' OR mkey = 'amazon.".$sKey."'")
        ;
    }

}
