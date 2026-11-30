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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

/**
 * Sends the net purchase prices of all items of the product analysis to the API, in batches,
 * like the price and stock synchronization. A SKU without a purchase price is sent empty, so that a
 * price removed in the shop is removed in the API too. Called by the API callback queue
 * (do=SyncPurchasePrices) and from the report page.
 */
class ML_ProductAnalysis_Controller_Frontend_Do_SyncPurchasePrices extends ML_Core_Controller_Abstract {

    /**
     * Rows per ProductAnalysis_SaveFloors request, the most the API accepts
     */
    const BATCH_SIZE = 1000;

    /**
     * The callback request of the API arrives in plain text mode, which renders through here
     */
    public function renderAjax() {
        $this->render();
    }

    public function render() {
        $iStart = microtime(true);
        try {
            $aResult = $this->sync();
            echo 'SyncPurchasePrices: '.$aResult['sent'].' SKUs sent, '.$aResult['priced'].' of them with a purchase price';
        } catch (MagnaException $oEx) {
            echo 'SyncPurchasePrices failed: '.$oEx->getMessage();
        }
        echo "\n\nComplete (".microtime2human(microtime(true) - $iStart).").\n";
    }

    /**
     * @return array sent: SKUs sent, priced: how many of them carry a purchase price
     * @throws MagnaException
     */
    public function sync() {
        $aResult = array('sent' => 0, 'priced' => 0);
        $aAnswer = $this->request('ProductAnalysis_GetSkus');
        $aSkus = isset($aAnswer['skus']) && is_array($aAnswer['skus'])
            ? array_values(array_unique(array_map('strval', array_filter($aAnswer['skus'], 'is_scalar'))))
            : array();
        $aCosts = MLShop::gi()->getPurchasePrices($aSkus);
        // a shop system or key type without purchase prices names no currency: it sends nothing, so nothing is cleared
        if (empty($aCosts['currency'])) {
            return $aResult;
        }
        $this->request('ProductAnalysis_SaveSettings', array('floor_currency' => $aCosts['currency']));
        foreach (array_chunk($aSkus, self::BATCH_SIZE) as $aChunk) {
            $aProducts = array();
            foreach ($aChunk as $sSku) {
                $blPriced = isset($aCosts['prices'][$sSku]);
                $aProducts[] = array('sku' => $sSku, 'mpId' => 0, 'purchasePrice' => $blPriced ? $aCosts['prices'][$sSku] : '');
                $aResult['priced'] += $blPriced ? 1 : 0;
            }
            $this->request('ProductAnalysis_SaveFloors', array('products' => $aProducts));
            $aResult['sent'] += count($aProducts);
        }
        return $aResult;
    }

    /**
     * @param string $sAction
     * @param array $aData
     * @return array DATA of the answer
     * @throws MagnaException
     */
    protected function request($sAction, array $aData = array()) {
        $aResult = MagnaConnector::gi()->submitRequest(array('SUBSYSTEM' => 'Core', 'ACTION' => $sAction, 'DATA' => $aData));
        return isset($aResult['DATA']) && is_array($aResult['DATA']) ? $aResult['DATA'] : array();
    }
}
