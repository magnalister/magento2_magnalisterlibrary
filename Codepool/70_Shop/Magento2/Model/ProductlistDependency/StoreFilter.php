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

MLFilesystem::gi()->loadClass('Shop_Model_ProductListDependency_StoreFilter_Abstract');
class ML_Magento2_Model_ProductListDependency_StoreFilter extends ML_Shop_Model_ProductListDependency_StoreFilter_Abstract {

    /**
     * @var null|array
     */
    protected $aFilterValues = null;

    /**
     * @param ML_Database_Model_Query_Select $mQuery
     * @return void
     */
    public function manipulateQuery($mQuery) {
        $sFilterValue = $this->getFilterValue();

        if (
            !empty($sFilterValue)
            && array_key_exists($sFilterValue, $this->getFilterValues())
        ) {
            $storeManager = MLMagento2Alias::ObjectManagerProvider('Magento\Store\Model\StoreManagerInterface');
            $iWebsiteId = (int)$storeManager->getStore((int)$sFilterValue)->getWebsiteId();

            $mQuery->getSelectSql()->join(
                array('cpw' => MLMagento2Alias::getMagento2Db()->getTableName('catalog_product_website')),
                'e.entity_id = cpw.product_id',
                array()
            )->where('cpw.website_id = \'' . $iWebsiteId . '\'');
        }
    }

    /**
     * @return array
     */
    protected function getFilterValues() {
        if ($this->aFilterValues !== null) {
            return $this->aFilterValues;
        }

        $aOut = array();
        $aOut[''] = array(
            'value' => '',
            'label' => sprintf(
                MLI18n::gi()->get('Productlist_Filter_sEmpty'),
                MLI18n::gi()->get('Magento2_Productlist_Filter_sStore')
            ),
        );

        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $stores = $objectManager->get('\Magento\Store\Api\StoreRepositoryInterface');
        foreach ($stores->getList() as $store) {
            if ($store->getCode() != 'admin') {
                $id = $store->getId();
                $aOut[$id] = array(
                    'value' => $id,
                    'label' => $store->getWebsite()->getName() . ': ' . $store->getGroup()->getName() . ': ' . $store->getName(),
                );
            }
        }

        $this->aFilterValues = $aOut;
        return $this->aFilterValues;
    }
}
