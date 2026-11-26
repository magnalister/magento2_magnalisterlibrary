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

MLFilesystem::gi()->loadClass('Walmart_Helper_Model_Service_IndependentAttributes');

/**
 * Walmart AddItems / VerifyAddItems payload: one
 * flat item per selected variant (Otto's loop), built from the prepare row by
 * the PrepareData resolvers - the prepare-form verify (validation mode) and the
 * upload send the same items. The per-SKU results stay readable after an API
 * error: getResponse() holds the full reply, getSkuProductIds() maps it back.
 */
class ML_Walmart_Model_Service_AddItems extends ML_Modul_Model_Service_AddItems_Abstract {

    /** Walmart's recommended image size; upload only. */
    const IMAGE_SIZE = 2200;

    /** @var array sku (trimmed, as the API keys its reply) => magnalister product ids of the rows carrying it */
    protected $aSkuProductIds = array();

    /** @var array sku => productType name */
    protected $aSkuProductTypes = array();

    /** @var array sku => lines of the variants that could not be built */
    protected $aBuildErrors = array();

    /** @var array per-request cache: category id => productType name */
    protected static $aProductTypeNames = array();

    /** @var array per-request cache: category id => GetCategoryDetails reply */
    protected static $aCategoryDetails = array();

    /**
     * @param bool $blValidation true = VerifyAddItems (nothing is queued)
     * @return $this
     */
    public function setValidationMode($blValidation) {
        $this->sAction = $blValidation ? 'VerifyAddItems' : 'AddItems';
        return $this;
    }

    /** @return array sku => product ids */
    public function getSkuProductIds() {
        return $this->aSkuProductIds;
    }

    /** @return array sku => productType name */
    public function getSkuProductTypes() {
        return $this->aSkuProductTypes;
    }

    /** @return array sku => "build: ..." lines */
    public function getBuildErrors() {
        return $this->aBuildErrors;
    }

    /**
     * One item per selected variant, keyed by its product id (the additem
     * hook reads the key) - never "+=" like Otto/Temu: that numeric-key union
     * drops the second master's variants.
     *
     * @return array productId => item
     */
    protected function getProductArray() {
        $this->aSkuProductIds = array();
        $this->aSkuProductTypes = array();
        $this->aBuildErrors = array();
        $aOut = array();
        // Own instance (MLHelper::factory(), not the controller's shared gi() one):
        // Task 11's verify runs inside the save request, and the base
        // prepareAction() still calls saveToConfig() on that shared helper
        // afterwards - reconfiguring it here would corrupt its request state.
        /* @var $oHelper ML_Walmart_Helper_Model_Table_Walmart_PrepareData */
        $oHelper = MLHelper::factory('Model_Table_Walmart_PrepareData');
        foreach ($this->oList->getList() as $oMaster) {
            $aShopVariantIds = $this->shopVariantIds($oMaster);
            foreach ($this->oList->getVariants($oMaster) as $oVariant) {
                if (!$this->oList->isSelected($oVariant)) {
                    continue;
                }
                $aItem = $this->buildItem($oVariant, $oMaster, $aShopVariantIds, $oHelper);
                if ($aItem !== null) {
                    $aOut[$oVariant->get('id')] = $aItem;
                }
            }
        }
        return $aOut;
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @param array $aShopVariantIds all the master's variant ids, shop order
     * @param ML_Walmart_Helper_Model_Table_Walmart_PrepareData $oHelper this builder's own instance (getProductArray())
     * @return array|null the item; null when it could not be built (getBuildErrors())
     */
    protected function buildItem($oVariant, $oMaster, array $aShopVariantIds, $oHelper) {
        // The API keys its reply (Errors, Warnings, SpecUnchecked) by the trimmed
        // SKU (validateItems(), normalizeItems()); the item keeps the shop value.
        $sSku = trim((string)$oVariant->getMarketPlaceSku());
        $this->aSkuProductIds[$sSku][] = $oVariant->get('id');
        try {
            // Only stored values: the verify runs inside the save request, whose
            // POSTed form values must not override the rows (verify == upload).
            $aData = $oHelper
                ->setRequestFields(array())
                ->setRequestOptional(array())
                ->setPrepareList(null)
                ->setProduct($oVariant)
                ->setMasterProduct($oMaster)
                ->getPrepareData($this->getFieldDefinition(), 'value');
            $aItem = $this->toItem($aData, $oVariant, $oMaster, $aShopVariantIds);
            $this->aSkuProductTypes[$sSku] = $aItem['PrimaryCategoryName'];
            return $aItem;
        } catch (Exception $oEx) {
            $this->addBuildError($sSku, $oEx);
        } catch (Throwable $oEx) { // PHP 7+ (shop code fails with Error/TypeError), never reached on PHP 5.6
            $this->addBuildError($sSku, $oEx);
        }
        return null;
    }

    /**
     * A variant that could not be built is not sent. The verify maps the line
     * onto its row (getBuildErrors()); the Upload tab shows only the service
     * errors, as raw HTML - without an escaped one there it would report a
     * success for an item that was never sent.
     *
     * @param string              $sSku mapping key (trimmed)
     * @param Exception|Throwable $oEx
     * @return void
     */
    protected function addBuildError($sSku, $oEx) {
        MLMessage::gi()->addDebug($oEx);
        $this->aBuildErrors[$sSku] = array('build: '.$oEx->getMessage());
        if ($this->sAction !== 'VerifyAddItems') {
            $this->aError[] = htmlspecialchars($sSku.': build: '.$oEx->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }

    /**
     * The item in the API contract (flat: no nested groups).
     *
     * @param array $aData resolved prepare values (getFieldDefinition() keys)
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @param array $aShopVariantIds
     * @return array
     */
    protected function toItem(array $aData, $oVariant, $oMaster, array $aShopVariantIds) {
        /* @var $oShape ML_Walmart_Helper_Model_Service_ItemShape */
        $oShape = MLHelper::gi('Model_Service_ItemShape');
        /* @var $oPriceAndStock ML_Walmart_Helper_Model_Service_PriceAndStock */
        $oPriceAndStock = MLHelper::gi('Model_Service_PriceAndStock');
        $aMatching = $oShape->splitAxes($this->resolveMatching(
            is_array($aData['ShopVariation'])
                ? $oShape->forProductType($aData['ShopVariation'], $this->categoryDetails($aData['PrimaryCategory']))
                : $aData['ShopVariation'],
            $oVariant,
            $oMaster
        ));
        $aItem = array_merge(array(
            'SKU' => (string)$aData['SKU'],
            'StandardPrice' => $oPriceAndStock->price($oVariant),
            'Currency' => MLModule::gi()->getConfig('currency'),
            'Quantity' => $oPriceAndStock->stock($oVariant),
            'Description' => (string)$aData['Description'],
            'Images' => $this->images($aData, $oVariant, $oMaster),
            'PrimaryCategoryName' => $this->productTypeName($aData['PrimaryCategory']),
        ), $this->independentItemFields($aData, $oVariant, $oMaster, count($aShopVariantIds)), array(
            'MarketplaceAttributes' => $aMatching['attributes'],
            'OrderableAttributes' => array(),
        ));
        return array_merge($aItem, $oShape->variantKeys(
            $oVariant->get('id'),
            $oMaster->getMarketPlaceSku(),
            $aShopVariantIds,
            $aMatching['axes']
        ));
    }

    /**
     * The fields of the product-type-independent matching block (product
     * name, brand, key features, MSRP, barcode + type, country of origin,
     * shipping weight, lag time) for one variant: the product's own matching,
     * else the global one of the Attributes Matching tab; the variant's matched
     * value wins over the master's, an unmatched row falls back to the shop
     * value or Config › Prepare. The barcode goes out as Barcode / BarcodeType.
     *
     * @param array $aData resolved prepare values (getFieldDefinition() keys)
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @param int $iVariants the master's number of variants
     * @return array item fields
     * @throws Exception a matched value that cannot be read (e.g. a weight that is no number),
     *                   or one typed barcode for several variants
     */
    protected function independentItemFields(array $aData, $oVariant, $oMaster, $iVariants = 1) {
        list($oIndependent, $oValues, $oString, $oConvertor) = $this->independentHelpers();
        $mStored = isset($aData['CategoryIndependentShopVariation']) ? $aData['CategoryIndependentShopVariation'] : null;
        if (empty($mStored)) {
            $mStored = $this->globalIndependentMatching();
        }
        $aMatched = $this->resolveMatching($mStored, $oVariant, $oMaster);
        if (is_array($mStored) && isset($mStored['Barcode']) && is_array($mStored['Barcode'])) {
            // every variant needs its own barcode: no master fallback, no shared typed value
            if ($iVariants > 1 && $oIndependent->isLiteral($mStored['Barcode'])) {
                throw new Exception('Barcode: '.$this->translate('ML_WALMART_ERROR_BARCODE_PER_VARIANT'));
            }
            $aOwn = $this->resolveMatching(array('Barcode' => $mStored['Barcode']), $oVariant, $oVariant);
            $aMatched['Barcode'] = isset($aOwn['Barcode']) ? $aOwn['Barcode'] : '';
        }
        $aResult = $oIndependent->resolve(
            $aMatched,
            $this->independentShopValues($oVariant),
            $this->independentConfig(),
            $oValues,
            $oString,
            $oConvertor
        );
        if (!empty($aResult['errors'])) {
            $aLines = array();
            foreach ($aResult['errors'] as $sField => $sKey) {
                $aLines[] = $sField.': '.$this->translate($sKey);
            }
            throw new Exception(implode('; ', $aLines));
        }
        $aItem = $aResult['item'];
        $aItem['ShippingWeight'] = ($aItem['ShippingWeight'] === null) ? '' : (string)$aItem['ShippingWeight'];
        return $aItem;
    }

    /**
     * @return array the global independent matching (Attributes Matching tab), array() when none
     */
    protected function globalIndependentMatching() {
        $mMatching = MLDatabase::getVariantMatchingTableInstance()
            ->getMatchedVariations(ML_Walmart_Helper_Model_Service_IndependentAttributes::IDENTIFIER, '');
        return is_array($mMatching) ? $mMatching : array();
    }

    /**
     * @return array IndependentAttributes, FieldValues, String and UnitConvertor helpers
     */
    protected function independentHelpers() {
        return array(
            MLHelper::gi('Model_Service_IndependentAttributes'),
            MLHelper::gi('Model_Service_FieldValues'),
            MLHelper::gi('String'),
            MLHelper::gi('unitconvertor'),
        );
    }

    /**
     * The shop values an unmatched row falls back to.
     *
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @return array name, manufacturer, metaDescription, weightLb, barcode (the
     *               Global configuration EAN - the old default Product ID source)
     */
    protected function independentShopValues($oVariant) {
        return array(
            'name' => $oVariant->getName(),
            'manufacturer' => $oVariant->getManufacturer(),
            'metaDescription' => $oVariant->getMetaDescription(),
            'weightLb' => $this->shopWeightInPounds($oVariant),
            'barcode' => (string)$oVariant->getModulField('general.ean', true),
        );
    }

    /**
     * @return array countryoforigin, fulfillmentlagtime, separator (Config › Prepare)
     */
    protected function independentConfig() {
        $oModule = MLModule::gi();
        return array(
            'countryoforigin' => $oModule->getConfig('countryoforigin'),
            'fulfillmentlagtime' => $oModule->getConfig('fulfillmentlagtime'),
            'separator' => $oModule->getConfig('prepare.bulletpointseparator'),
        );
    }

    /**
     * The variant's own weight, else its master's: a Shopware 6 variant
     * without a weight inherits it, but the shop model returns only its own.
     *
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @return float|null pounds
     */
    protected function shopWeightInPounds($oVariant) {
        /* @var $oValues ML_Walmart_Helper_Model_Service_FieldValues */
        $oValues = MLHelper::gi('Model_Service_FieldValues');
        $oConvertor = MLHelper::gi('unitconvertor');
        $fWeight = $oValues->weightInPounds($oVariant->getWeight(), $oConvertor);
        if ($fWeight === null && (string)$oVariant->get('parentid') !== '0') {
            $fWeight = $oValues->weightInPounds($oVariant->getParent()->getWeight(), $oConvertor);
        }
        return $fWeight;
    }

    /**
     * @param string $sKey i18n key
     * @return string
     */
    protected function translate($sKey) {
        return MLI18n::gi()->get($sKey);
    }

    /**
     * Every value active (a NULL column falls back to the shop) and resolved in
     * additemmode (an empty typed value falls back too; no select values).
     *
     * @return array
     */
    protected function getFieldDefinition() {
        $aDefinition = array();
        foreach (array('SKU', 'Description', 'Images', 'MainImage', 'PrimaryCategory', 'ShopVariation', 'CategoryIndependentShopVariation') as $sField) {
            $aDefinition[$sField] = array('optional' => array('active' => true), 'additemmode' => true);
        }
        return $aDefinition;
    }

    /**
     * The variant's value wins, the master's is the fallback; keys are the
     * contract ids (Walmart does not hex-pack names, unlike Otto and Temu).
     *
     * @param mixed $mShopVariation stored matching
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @return array id => value
     */
    protected function resolveMatching($mShopVariation, $oVariant, $oMaster) {
        if (empty($mShopVariation) || !is_array($mShopVariation)) {
            return array();
        }
        /* @var $oMatching ML_Modul_Helper_Model_Service_AttributesMatching */
        $oMatching = MLHelper::gi('Model_Service_AttributesMatching');
        return $oMatching->mergeConvertedMatchingToNameValue($mShopVariation, $oVariant, $oMaster);
    }

    /**
     * @param array $aData
     * @param ML_Shop_Model_Product_Abstract $oVariant
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @return string[] raw in validation mode, resized to 2200 px on upload
     */
    protected function images(array $aData, $oVariant, $oMaster) {
        $aImages = MLHelper::gi('Model_Service_ItemShape')->orderImages(
            $oVariant->getImages(),
            $oMaster->getImages(),
            $aData['Images'],
            $aData['MainImage']
        );
        return ($this->sAction === 'VerifyAddItems') ? $this->verifyImages($aImages) : $this->resizeImages($aImages);
    }

    /**
     * Verify sends the shop's images unresized, but Walmart takes web
     * addresses only, and Magento, Prestashop and Shopware 5 list image files: a file gets the URL the upload sends, its resized copy.
     *
     * @param string[] $aImages
     * @return string[]
     */
    protected function verifyImages(array $aImages) {
        $aOut = array();
        foreach ($aImages as $sImage) {
            if (preg_match('#^https?://#i', (string)$sImage)) {
                $aOut[] = $sImage;
            } else {
                $aOut = array_merge($aOut, $this->resizeImages(array($sImage)));
            }
        }
        return $aOut;
    }

    /**
     * @param string[] $aImages
     * @return string[] resized URLs; an image that throws is dropped
     */
    protected function resizeImages(array $aImages) {
        $aOut = array();
        foreach ($aImages as $sImage) {
            try {
                $aImage = MLImage::gi()->resizeImage($sImage, 'products', self::IMAGE_SIZE, self::IMAGE_SIZE);
                if (is_array($aImage) && !empty($aImage['url'])) {
                    $aOut[] = $aImage['url'];
                }
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
            }
        }
        return $aOut;
    }

    /**
     * The attributes of the prepared product type (cached API reply), so a
     * matching left from an earlier product type is not sent.
     *
     * @param string|null $sCategoryId
     * @return array GetCategoryDetails reply, array() when unknown
     */
    protected function categoryDetails($sCategoryId) {
        $sCategoryId = (string)$sCategoryId;
        if ($sCategoryId === '') {
            return array();
        }
        if (!array_key_exists($sCategoryId, self::$aCategoryDetails)) {
            try {
                self::$aCategoryDetails[$sCategoryId] = (array)MLFormHelper::getPrepareAMCommonInstance()->getCategoryDetails($sCategoryId);
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
                self::$aCategoryDetails[$sCategoryId] = array();
            }
        }
        return self::$aCategoryDetails[$sCategoryId];
    }

    /**
     * productType name = leaf CategoryName of the prepared PrimaryCategory.
     *
     * @param string|null $sCategoryId
     * @return string '' when unknown (the API then reports PrimaryCategoryName: required)
     */
    protected function productTypeName($sCategoryId) {
        $sCategoryId = (string)$sCategoryId;
        if ($sCategoryId === '') {
            return '';
        }
        if (!array_key_exists($sCategoryId, self::$aProductTypeNames)) {
            $oCategory = MLDatabase::factory('walmart_categoriesmarketplace');
            $oCategory->init(true)->set('categoryid', $sCategoryId);
            self::$aProductTypeNames[$sCategoryId] = (string)$oCategory->get('categoryname');
        }
        return self::$aProductTypeNames[$sCategoryId];
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @return array ids of all the master's variants, shop order
     */
    protected function shopVariantIds($oMaster) {
        $aIds = array();
        foreach ($oMaster->getVariants() as $oVariant) {
            $aIds[] = $oVariant->get('id');
        }
        return $aIds;
    }

    /**
     * Zero stock is allowed (the API parks it until the item is live); an empty
     * batch (no variant could be built) is not sent.
     *
     * @return bool
     */
    protected function checkQuantity() {
        return !empty($this->aData);
    }

    /**
     * No second phase: the API's HandlePendingItems cron submits the feed.
     *
     * @return void
     */
    protected function uploadItems() {
    }

    /**
     * The API does not queue an item that fails its checks and lists it only in
     * DATA.Errors, never in the top-level ERRORS the base reads: the
     * upload popup shows each line (escaped - it is rendered as HTML); the API
     * writes the same lines to the Error Log. The verify maps
     * DATA.Errors per SKU itself, a service error would read as OPEN there.
     *
     * @param array $aResponse the AddItems reply
     * @return void
     */
    protected function additionalErrorManagement($aResponse) {
        if ($this->sAction === 'VerifyAddItems' || !isset($aResponse['DATA']['Errors'])) {
            return;
        }
        foreach ((array)$aResponse['DATA']['Errors'] as $sSku => $aLines) {
            foreach ((array)$aLines as $sLine) {
                $this->aError[] = htmlspecialchars($sSku.': '.$sLine, ENT_QUOTES, 'UTF-8');
            }
        }
    }

    /**
     * Keeps the text for the verify (a transport failure = OPEN); the upload
     * still flashes it.
     *
     * @param MagnaException $oEx
     * @return void
     */
    protected function handleException($oEx) {
        $this->aError[] = $oEx->getMessage();
        if ($this->sAction !== 'VerifyAddItems') {
            MLMessage::gi()->addError($oEx, '', false);
        }
    }
}
