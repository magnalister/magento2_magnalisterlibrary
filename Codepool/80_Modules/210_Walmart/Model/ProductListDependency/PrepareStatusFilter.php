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

MLFilesystem::gi()->loadClass('ProductList_Model_ProductListDependency_PrepareStatusFilter');

/**
 * Prepare-status filter for the product selection list.
 *
 * A product that was prepared but never verified sits at OPEN, which for the
 * merchant is the same actionable state as ERROR — something still has to be
 * fixed before upload. Filtering for ERROR therefore matches OPEN as well, so
 * the "needs attention" filter does not hide half the affected products.
 */
class ML_Walmart_Model_ProductListDependency_PrepareStatusFilter extends ML_ProductList_Model_ProductListDependency_PrepareStatusFilter {

    protected function getWhereConditionForVariantIsActive($sValue) {
        if ($sValue !== 'ERROR') {
            return parent::getWhereConditionForVariantIsActive($sValue);
        }

        return MLDatabase::getPrepareTableInstance()->getPreparedStatusFieldName()
            ." IN ('".MLDatabase::getDbInstance()->escape($sValue)."', 'OPEN')";
    }

    protected function getWhereConditionForGetMasterIdents($sValue) {
        if ($sValue !== 'ERROR') {
            return parent::getWhereConditionForGetMasterIdents($sValue);
        }

        return "prepare.".MLDatabase::getPrepareTableInstance()->getPreparedStatusFieldName()
            ." IN ('".MLDatabase::getDbInstance()->escape($sValue)."', 'OPEN')";
    }
}
