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

MLFilesystem::gi()->loadClass('Amazon_Helper_Model_Service_OrderData_Normalize');

/**
 * Magento 2 part of the opt-in reverse-charge tax deduction for Amazon orders.
 *
 * The order writer books an article the shop does not know, and every total it turns into an
 * item, at a rate of its own. The treated lines are therefore marked with 'ReverseCharge', so the
 * writer keeps their 0 %. Same marker as in the Shopify module; it may move into the Amazon
 * normalizer once more writers read it.
 */
class ML_Magento2Amazon_Helper_Model_Service_OrderData_Normalize extends ML_Amazon_Helper_Model_Service_OrderData_Normalize {

    /**
     * The Magento 2 order writer books a known article at its forced rate, keeps the 0 % of a
     * marked line it has no article for, and takes the shipping rate from the booked lines.
     */
    protected function isTaxDeductionCheckedForShop() {
        return true;
    }

    /**
     * The writer books an article the shop does not know at the rate of the configured non-shop
     * tax class, and only without one at the fallback rate; the deduction does the same.
     */
    protected function getDeductibleTaxRate($mReportedTax, $sSku = null) {
        if (!is_numeric($mReportedTax) && (empty($sSku) || $this->getShopProductTaxRate($sSku) === null)) {
            $fRate = $this->getNonShopTaxClassRate();
            if ($fRate > 0) {
                return array($fRate, 'tax class');
            }
        }
        return parent::getDeductibleTaxRate($mReportedTax, $sSku);
    }

    /**
     * The rate of the configured non-shop tax class for this order's addresses, resolved like
     * the writer resolves it in getProductArray().
     *
     * ponytail: asked again for every unknown article and total; cache it per order if the tax
     * lookup shows up in import timings.
     *
     * @return float 0 when no tax class is configured or it yields no rate
     */
    protected function getNonShopTaxClassRate() {
        $mTaxClassId = $this->getModul()->getConfig('nonshopproducttaxclassid');
        if (empty($mTaxClassId)) {
            return 0.0;
        }
        try {
            $oProduct = MLMagento2Alias::CreateObjectManagerProvider('\Magento\Catalog\Model\Product');
            $oProduct->setStoreId($this->getModul()->getConfig('orderimport.shop'));
            $oProduct->setTaxClassId($mTaxClassId);
            return (float)MLHelper::gi('Model_Product_Magento2Tax')->getTax($oProduct, $this->aOrder['AddressSets']);
        } catch (Exception $oExc) {
            MLMessage::gi()->addDebug($oExc);
        } catch (Throwable $oExc) {
            MLMessage::gi()->addDebug($oExc);
        }
        return 0.0;
    }

    protected function normalizeProduct(&$aProduct, $fDefaultTax) {
        parent::normalizeProduct($aProduct, $fDefaultTax);
        if ($this->isTaxDeductionActive()) {
            $aProduct['ReverseCharge'] = true;
        }
        return $this;
    }

    protected function applyReverseChargeToTotal(&$aTotal, $blDeduct) {
        parent::applyReverseChargeToTotal($aTotal, $blDeduct);
        $aTotal['ReverseCharge'] = true;
    }
}
