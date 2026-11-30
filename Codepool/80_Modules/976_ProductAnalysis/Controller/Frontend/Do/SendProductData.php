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

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

/**
 * Sends the data of the SKUs the API asks for (do=SendProductData, mpid, skus[]) back to the API
 * with SaveProductData. The answer of this do-URL is a status line only: do-URLs need no login,
 * so product data must never be printed here.
 */
class ML_ProductAnalysis_Controller_Frontend_Do_SendProductData extends ML_Core_Controller_Abstract {

    /** most SKUs one call handles, as the API asks for */
    const MAX_SKUS = 50;

    /** products per SaveProductData request */
    const BATCH_SIZE = 10;

    // ponytail: a master with more variants is cut here; page the variants if magnaMCP needs them all
    const MAX_VARIANTS = 100;

    /**
     * Fields of the prepare helpers that hold what the marketplace gets; the first one a module has wins.
     */
    protected static $aPrepareFields = array(
        'title' => array('Title', 'ItemTitle'),
        'description' => array('Description'),
        'price' => array('StartPrice', 'Price', 'StandardPrice'),
    );

    public function renderAjax() {
        $this->render();
    }

    public function render() {
        $iStart = microtime(true);
        try {
            $aResult = $this->send();
            echo 'SendProductData: '.$aResult['sent'].' of '.$aResult['asked'].' SKUs sent';
        } catch (Exception $oEx) {
            echo 'SendProductData failed: '.$oEx->getMessage();
        }
        echo "\n\nComplete (".microtime2human(microtime(true) - $iStart).").\n";
    }

    /**
     * @return array asked: SKUs asked for, sent: SKUs whose data went to the API
     * @throws Exception when the marketplace is not one of this shop's
     */
    public function send() {
        $iMpId = (int)MLRequest::gi()->data('mpid');
        // a JSON list from the API; a plain list for a call by hand
        $mSkus = MLRequest::gi()->data('skus');
        $aSkus = is_string($mSkus) ? json_decode($mSkus, true) : $mSkus;
        $aSkus = array_slice(array_values(array_unique(array_filter(array_map('trim', array_map('strval', is_array($aSkus) ? $aSkus : array()))))), 0, self::MAX_SKUS);
        $this->initMarketplace($iMpId);

        $aProducts = array();
        foreach ($aSkus as $sSku) {
            // one product the shop cannot describe must not cost the others
            try {
                $aData = $this->describeSku($sSku);
            } catch (Exception $oEx) {
                $aData = null;
            } catch (Throwable $oEx) {
                $aData = null;
            }
            if ($aData !== null) {
                $aProducts[$sSku] = $aData;
            }
        }
        foreach (array_chunk($aProducts, self::BATCH_SIZE, true) as $aBatch) {
            MagnaConnector::gi()->submitRequest(array(
                'SUBSYSTEM' => 'Core', 'ACTION' => 'SaveProductData', 'DATA' => array('MARKETPLACEID' => $iMpId, 'PRODUCTS' => $aBatch),
            ));
        }
        return array('asked' => count($aSkus), 'sent' => count($aProducts));
    }

    /**
     * The marketplace sets the language of names and descriptions and the prepare values.
     *
     * @param int $iMpId
     * @throws Exception
     */
    protected function initMarketplace($iMpId) {
        require_once MLFilesystem::getOldLibPath('php/callback/callbackFunctions.php');
        foreach (magnaGetInvolvedMarketplaces() as $sMarketplace) {
            if (in_array($iMpId, array_map('intval', magnaGetInvolvedMPIDs($sMarketplace)), true)) {
                ML::gi()->init(array('mp' => $iMpId));
                return;
            }
        }
        throw new Exception('Unknown marketplace '.$iMpId);
    }

    /**
     * A variant or single SKU gives that product; a master SKU gives the master with its variants.
     *
     * @param string $sSku
     * @return array|null null when the shop does not know the SKU
     */
    protected function describeSku($sSku) {
        $oProduct = MLProduct::factory()->getByMarketplaceSKU($sSku);
        if ($oProduct->exists()) {
            $oParent = $oProduct->getParent();
            $aData = $this->describe($oProduct, $oParent);
            $aData['masterSku'] = $oParent !== null && $oParent->exists() ? (string)$oParent->getMarketPlaceSku() : null;
            return $aData;
        }
        $oMaster = MLProduct::factory()->getByMarketplaceSKU($sSku, true);
        if (!$oMaster->exists()) {
            return null;
        }
        $aVariants = array_slice($oMaster->getVariants(), 0, self::MAX_VARIANTS);
        $aData = $this->describe($oMaster, null, empty($aVariants) ? null : reset($aVariants));
        $aData['masterSku'] = null;
        $aData['variants'] = array();
        foreach ($aVariants as $oVariant) {
            $aData['variants'][] = $this->describe($oVariant, $oMaster);
        }
        return $aData;
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param ML_Shop_Model_Product_Abstract|null $oMaster the master of a variant
     * @param ML_Shop_Model_Product_Abstract|null $oFirstVariant for a master: the variant its prepare values come from
     * @return array
     */
    protected function describe($oProduct, $oMaster = null, $oFirstVariant = null) {
        $aData = array(
            'sku' => (string)$oProduct->getMarketPlaceSku(),
            'shop' => $this->shopValues($oProduct),
            'attributes' => $this->attributes($oProduct),
        );
        $aPrepare = $this->prepareValues($oFirstVariant === null ? $oProduct : $oFirstVariant, $oFirstVariant === null ? $oMaster : $oProduct);
        if ($aPrepare !== null) {
            $aData['prepare'] = $aPrepare;
        }
        return $aData;
    }

    /**
     * The shop's own values; a getter a shop system cannot answer is left out.
     */
    protected function shopValues($oProduct) {
        $aGetters = array(
            'name' => 'getName', 'description' => 'getDescription', 'shortDescription' => 'getShortDescription',
            'metaDescription' => 'getMetaDescription', 'metaKeywords' => 'getMetaKeywords', 'ean' => 'getEAN',
            'manufacturer' => 'getManufacturer', 'manufacturerPartNumber' => 'getManufacturerPartNumber',
            'weight' => 'getWeight', 'images' => 'getImages', 'categoryPath' => 'getCategoryPath',
            'stock' => 'getStock', 'tax' => 'getTax', 'basePrice' => 'getBasePrice', 'variationData' => 'getVariatonData',
        );
        $aValues = array();
        foreach ($aGetters as $sKey => $sGetter) {
            try {
                $aValues[$sKey] = $this->plain($oProduct->$sGetter());
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx->getMessage());
            }
        }
        try {
            $aValues['shopPrice'] = (float)$oProduct->getShopPrice(true, false);
            $aValues['suggestedMarketplacePrice'] = (float)$oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), true, false);
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
        }
        return $aValues;
    }

    /**
     * Every attribute the attribute matching offers: code => label and value.
     */
    protected function attributes($oProduct) {
        $aAttributes = array();
        try {
            $aList = MLFormHelper::getShopInstance()->getPrefixedAttributeList();
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
            return $aAttributes;
        }
        foreach ($this->flatAttributeList(is_array($aList) ? $aList : array()) as $sCode => $sLabel) {
            try {
                $mValue = $this->plain($oProduct->getAttributeValue($sCode));
            } catch (Exception $oEx) {
                continue;
            }
            if ($mValue !== null && $mValue !== '' && $mValue !== array()) {
                $aAttributes[$sCode] = array('label' => $sLabel, 'value' => $mValue);
            }
        }
        return $aAttributes;
    }

    /**
     * Groups of the list (select optgroups) are opened; an entry may carry its label under "name".
     *
     * @return array code => label
     */
    protected function flatAttributeList(array $aList) {
        $aFlat = array();
        foreach ($aList as $sCode => $mEntry) {
            if (is_array($mEntry) && !isset($mEntry['name'])) {
                $aFlat += $this->flatAttributeList($mEntry);
            } elseif ((string)$sCode !== '') {
                $aFlat[(string)$sCode] = is_array($mEntry) ? (string)$mEntry['name'] : (string)$mEntry;
            }
        }
        return $aFlat;
    }

    /**
     * Title, description and price as the marketplace module would send them; null when the product
     * is not prepared for this marketplace or the module has no prepare helper.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param ML_Shop_Model_Product_Abstract|null $oMaster
     * @return array|null
     */
    protected function prepareValues($oProduct, $oMaster = null) {
        try {
            $oHelper = MLHelper::gi('Model_Table_'.ucfirst(MLModule::gi()->getMarketPlaceName()).'_PrepareData');
            $oHelper->setPrepareList(null)->setProduct($oProduct);
            if ($oMaster !== null && method_exists($oHelper, 'setMasterProduct')) {
                $oHelper->setMasterProduct($oMaster);
            }
            if (count($oHelper->getPrepareList()->getList()) === 0) {
                return null;
            }
            $aValues = array();
            foreach (self::$aPrepareFields as $sKey => $aFields) {
                foreach ($aFields as $sField) {
                    if (!method_exists($oHelper, lcfirst($sField).'Field')) {
                        continue;
                    }
                    // a field that fails (e.g. price settings missing) leaves the others
                    try {
                        $aOut = $oHelper->getPrepareData(array($sField => array()), 'value');
                        $aValues[$sKey] = $this->plain(isset($aOut[$sField]) ? $aOut[$sField] : null);
                    } catch (Exception $oEx) {
                        MLMessage::gi()->addDebug($oEx->getMessage());
                        $aValues[$sKey] = null;
                    }
                    break;
                }
            }
            return $aValues;
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
            return null;
        }
    }

    /**
     * Something json_encode keeps: scalars, arrays of them, objects that turn into text.
     */
    protected function plain($mValue) {
        if ($mValue === null || is_scalar($mValue)) {
            return is_string($mValue) ? stringToUTF8($mValue) : $mValue;
        }
        if (is_array($mValue)) {
            $aOut = array();
            foreach ($mValue as $sKey => $mItem) {
                $aOut[$sKey] = $this->plain($mItem);
            }
            return $aOut;
        }
        return is_object($mValue) && method_exists($mValue, '__toString') ? (string)$mValue : null;
    }
}
