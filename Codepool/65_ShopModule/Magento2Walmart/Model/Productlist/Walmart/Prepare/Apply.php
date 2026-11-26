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

MLFilesystem::gi()->loadClass('Magento2_Model_ProductList_Abstract');

/**
 * Product list backing the prepare selection tab. Without this class
 * MLProductList::gi('walmart_prepare_apply') has nothing to resolve and the tab
 * renders empty (BUG-027).
 */
class ML_Magento2Walmart_Model_ProductList_Walmart_Prepare_Apply extends ML_Magento2_Model_ProductList_Abstract {

    protected function executeFilter() {
        $this->oFilter
            ->registerDependency('searchfilter')
            ->limit()
            ->registerDependency('categoryfilter')
            ->registerDependency('preparestatusfilter')
            ->registerDependency('marketplacesyncfilter')
            ->registerDependency('productstatusfilter')
            ->registerDependency('manufacturerfilter')
            ->registerDependency('storefilter')
            ->registerDependency('producttypefilter');

        return $this;
    }

    public function getSelectionName() {
        return 'apply';
    }

    /**
     * FEAT-114 §7.5: the status tooltip also lists the product's verify errors.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @return array
     */
    public function getPreparedFieldData($oProduct) {
        return MLHelper::gi('Model_ProductList_PrepareErrorTooltip')->decorate($oProduct, parent::getPreparedFieldData($oProduct));
    }
}
