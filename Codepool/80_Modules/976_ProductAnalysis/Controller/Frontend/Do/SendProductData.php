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

    // a master with more variants is cut here; page the variants if magnaMCP needs them all
    const MAX_VARIANTS = 100;

    /**
     * Fields of the prepare helpers that hold what the marketplace gets; the first one a module has wins.
     */
    protected static $aPrepareFields = array(
        'title' => array('Title', 'ItemTitle'),
        'description' => array('Description'),
        'price' => array('StartPrice', 'Price', 'StandardPrice'),
    );

    /**
     * Prefixes of the attribute codes a merchant creates, per shop system. Magento 1 is not listed:
     * it gives a merchant's code no prefix, so nothing says who created an attribute there.
     */
    protected static $aCustomCodePrefixes = array(
        'magento2' => array('p_'),
        'prestashop' => array('a_', 'f_'),
        'woocommerce' => array('pa_'),
        'shopware' => array('c_', 'a_', 'pp_'),
        'shopware6' => array('c_', 'cm_', 'a_', 'p_'),
        'shopwarecloud' => array('c_', 'cm_', 'a_', 'p_'),
        'shopify' => array('c_', 'm_'),
    );

    /**
     * Attribute codes of the shop systems' own purchase price fields, lower case. Both lists live here
     * as long as this controller is their only reader; a second reader moves them into the shop models.
     */
    protected static $aPurchasePriceCodesOfShop = array(
        'magento' => array('cost'),
        'magento2' => array('cost'),
        'prestashop' => array('wholesale_price'),
    );

    /**
     * Spellings of a weight unit, lower case => the one the model uses.
     */
    protected static $aWeightUnits = array(
        'kg' => 'kg', 'kgs' => 'kg', 'kilogram' => 'kg', 'kilograms' => 'kg',
        'g' => 'g', 'gram' => 'g', 'grams' => 'g',
        'lb' => 'lb', 'lbs' => 'lb', 'pound' => 'lb', 'pounds' => 'lb',
        'oz' => 'oz', 'ounce' => 'oz', 'ounces' => 'oz',
    );

    /** @var string[]|null see purchasePriceCodes() */
    protected $aPurchasePriceCodes = null;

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
                // the SKU as the API asked for it: the shop finds a SKU whatever its case, and may spell it differently
                $aData['sku'] = $sSku;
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
            return $this->describe($oProduct, $oProduct->getParent());
        }
        $oMaster = MLProduct::factory()->getByMarketplaceSKU($sSku, true);
        if (!$oMaster->exists()) {
            return null;
        }
        $aVariants = array_slice($oMaster->getVariants(), 0, self::MAX_VARIANTS);
        $aData = $this->describe($oMaster, null, empty($aVariants) ? null : reset($aVariants));
        $aData['variants'] = array();
        foreach ($aVariants as $oVariant) {
            $aData['variants'][] = $this->describe($oVariant, $oMaster);
        }
        return $aData;
    }

    /**
     * One product in the model every shop system sends: sku, masterSku, shop, attributes, prepare.
     *
     * @param ML_Shop_Model_Product_Abstract $oProduct
     * @param ML_Shop_Model_Product_Abstract|null $oMaster the master of a variant
     * @param ML_Shop_Model_Product_Abstract|null $oFirstVariant for a master: the variant its prepare values come from
     * @return array
     */
    protected function describe($oProduct, $oMaster = null, $oFirstVariant = null) {
        $aData = array(
            'sku' => (string)$oProduct->getMarketPlaceSku(),
            'masterSku' => $oMaster !== null && $oMaster->exists() ? (string)$oMaster->getMarketPlaceSku() : null,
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
     * The shop's own values. Every key is always there and has one type on every shop system;
     * a value the shop system cannot give is null (lists: empty).
     */
    protected function shopValues($oProduct) {
        $aValues = array();
        $aTexts = array(
            'name' => 'getName', 'description' => 'getDescription', 'shortDescription' => 'getShortDescription',
            'metaDescription' => 'getMetaDescription', 'metaKeywords' => 'getMetaKeywords', 'ean' => 'getEAN',
            'manufacturer' => 'getManufacturer', 'manufacturerPartNumber' => 'getManufacturerPartNumber',
        );
        foreach ($aTexts as $sKey => $sGetter) {
            $mValue = $this->read($oProduct, $sGetter);
            $aValues[$sKey] = $this->text($mValue);
        }
        $mImages = $this->read($oProduct, 'getImages');
        $aValues['images'] = $this->imageUrls(is_array($mImages) ? $mImages : array());
        $mStock = $this->read($oProduct, 'getStock');
        $aValues['stock'] = is_numeric($mStock) ? (int)$mStock : null;
        $aValues['tax'] = $this->number($this->read($oProduct, 'getTax'));
        $aValues['weight'] = $this->weight($this->read($oProduct, 'getWeight'));
        $aValues['basePrice'] = $this->measure($this->read($oProduct, 'getBasePrice'));
        $aValues['categoryPaths'] = $this->categoryPaths($this->read($oProduct, 'getCategoryPath'));
        $aValues['variation'] = array();
        $mVariation = $this->read($oProduct, 'getVariatonData');
        foreach (is_array($mVariation) ? $mVariation : array() as $mEntry) {
            if (is_array($mEntry) && isset($mEntry['name'], $mEntry['value']) && is_scalar($mEntry['name']) && is_scalar($mEntry['value'])) {
                $aValues['variation'][] = array('name' => (string)$mEntry['name'], 'value' => (string)$mEntry['value']);
            }
        }
        $aValues['shopPrice'] = $aValues['suggestedMarketplacePrice'] = null;
        try {
            $aValues['shopPrice'] = $this->number($oProduct->getShopPrice(true, false));
            $aValues['suggestedMarketplacePrice'] = $this->number($oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject(), true, false));
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
        }
        return $aValues;
    }

    /**
     * @return mixed what the getter gives, null when the shop system cannot answer it
     */
    protected function read($oProduct, $sGetter) {
        try {
            return $this->plain($oProduct->$sGetter());
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
        } catch (Throwable $oEx) {
            // a getter that breaks (PHP 7 Error) costs its field, not the product
            MLMessage::gi()->addDebug($oEx->getMessage());
        }
        return null;
    }

    /**
     * @return string|null
     */
    protected function text($mValue) {
        return is_scalar($mValue) && (string)$mValue !== '' ? (string)$mValue : null;
    }

    /**
     * @return float|null
     */
    protected function number($mValue) {
        return is_numeric($mValue) ? (float)$mValue : null;
    }

    /**
     * Weight and base price: the getters answer array('Unit' => , 'Value' => ) or an empty array.
     *
     * @return array|null value (float) and unit (string)
     */
    protected function measure($mValue) {
        if (!is_array($mValue) || !isset($mValue['Value']) || !is_numeric($mValue['Value'])) {
            return null;
        }
        return array('value' => (float)$mValue['Value'], 'unit' => isset($mValue['Unit']) && is_scalar($mValue['Unit']) ? (string)$mValue['Unit'] : '');
    }

    /**
     * The weight as measure() gives it, its unit in one spelling: the shop systems say "KG", "kgs" or "kilograms".
     * A unit that is not listed stays as the shop spells it.
     *
     * @return array|null value (float) and unit (string)
     */
    protected function weight($mValue) {
        $aWeight = $this->measure($mValue);
        if ($aWeight !== null) {
            $sUnit = trim($aWeight['unit']);
            $sKey = strtolower($sUnit);
            $aWeight['unit'] = isset(self::$aWeightUnits[$sKey]) ? self::$aWeightUnits[$sKey] : $sUnit;
        }
        return $aWeight;
    }

    /**
     * Some shop systems give image files on the shop's server (or relative to its root); those become
     * web addresses under the shop's image URL. Any other file path is left out: it is useless to the
     * API and tells where the shop is installed.
     *
     * @param array $aImages
     * @return string[] list of web addresses
     */
    protected function imageUrls(array $aImages) {
        $sPath = $sUrl = '';
        try {
            $sPath = (string)MLHttp::gi()->getShopImagePath();
            $sUrl = (string)MLHttp::gi()->getShopImageUrl();
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
        } catch (Throwable $oEx) {
            // without the image folder only the images that are web addresses already are sent
            MLMessage::gi()->addDebug($oEx->getMessage());
        }
        $blHasShopUrl = $sPath !== '' && preg_match('#^https?://#i', $sUrl);
        $aUrls = array();
        foreach ($aImages as $mImage) {
            if (!is_string($mImage)) {
                continue;
            }
            if (preg_match('#^https?://#i', $mImage)) {
                $aUrls[] = $mImage;
            } elseif ($blHasShopUrl && strpos($mImage, $sPath) === 0) {
                $aParts = array();
                foreach (explode('/', substr($mImage, strlen($sPath))) as $sPart) {
                    // decoded first, so a name that is already encoded is not encoded twice
                    $aParts[] = rawurlencode(rawurldecode($sPart));
                }
                $aUrls[] = $sUrl.implode('/', $aParts);
            }
        }
        return $aUrls;
    }

    /**
     * getCategoryPath() answers a list of titles (Shopify) or one HTML text: a path per <br>,
     * the names of a path parted by ">". A category name that contains ">" is cut in two.
     *
     * @return array list of paths, each a list of category names
     */
    protected function categoryPaths($mValue) {
        $aPaths = array();
        if (is_array($mValue)) {
            foreach ($mValue as $mTitle) {
                if (is_scalar($mTitle) && (string)$mTitle !== '') {
                    $aPaths[] = array((string)$mTitle);
                }
            }
            return $aPaths;
        }
        foreach (preg_split('/<br\s*\/?>/i', is_scalar($mValue) ? (string)$mValue : '') as $sPath) {
            $aNames = array();
            foreach (explode('>', html_entity_decode($sPath, ENT_QUOTES, 'UTF-8')) as $sName) {
                // the no-break space of "&nbsp;&gt;&nbsp;" is not white space for trim()
                $sName = trim(str_replace("\xC2\xA0", ' ', $sName));
                if ($sName !== '') {
                    $aNames[] = $sName;
                }
            }
            if (!empty($aNames)) {
                $aPaths[] = $aNames;
            }
        }
        return $aPaths;
    }

    /**
     * Every attribute the attribute matching offers that has a value, except purchase prices.
     * The value is whatever the shop system holds: a number, a text, HTML, a list. A field with
     * several values (a property with three options) is a list of all of them.
     *
     * @return array list of code, label, origin, type, value
     */
    protected function attributes($oProduct) {
        $aAttributes = array();
        try {
            $aList = MLFormHelper::getShopInstance()->getPrefixedAttributeList();
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx->getMessage());
            return $aAttributes;
        }
        $aPurchasePriceCodes = $this->purchasePriceCodes();
        foreach ($this->flatAttributeList(is_array($aList) ? $aList : array()) as $sCode => $sLabel) {
            if (in_array(strtolower((string)$sCode), $aPurchasePriceCodes, true)) {
                continue;
            }
            try {
                $mValue = $this->values($this->plain($oProduct->getAttributeMultiValue($sCode)));
            } catch (Exception $oEx) {
                continue;
            } catch (Throwable $oEx) {
                // an attribute that breaks (PHP 7 Error) costs itself, not the product
                continue;
            }
            if ($mValue !== null && $mValue !== '' && $mValue !== array()) {
                $aAttributes[] = array(
                    'code' => $sCode, 'label' => $sLabel, 'origin' => $this->origin($sCode), 'type' => $this->type($mValue), 'value' => $mValue,
                );
            }
        }
        return $aAttributes;
    }

    /**
     * getAttributeMultiValue() joins the values of a multi value field with ',,' into one text; the
     * model wants them as a list. A text that holds ',,' for another reason is split as well.
     *
     * @param mixed $mValue
     * @return mixed
     */
    protected function values($mValue) {
        if (!is_string($mValue) || strpos($mValue, ',,') === false) {
            return $mValue;
        }
        return array_values(array_filter(array_map('trim', explode(',,', $mValue)), 'strlen'));
    }

    /**
     * @return string the name the shop model gives its shop system, e.g. "shopware6"
     */
    protected function shopSystem() {
        return (string)MLShop::gi()->getShopSystemName();
    }

    /**
     * @param string $sCode
     * @return string|null "custom" for an attribute the merchant created, "system" for one of the shop
     *     system or the plugin, null where the code does not say
     */
    protected function origin($sCode) {
        $sShopSystem = $this->shopSystem();
        if (!isset(self::$aCustomCodePrefixes[$sShopSystem])) {
            return null;
        }
        foreach (self::$aCustomCodePrefixes[$sShopSystem] as $sPrefix) {
            if (strpos($sCode, $sPrefix) === 0) {
                return 'custom';
            }
        }
        return 'system';
    }

    /**
     * @param mixed $mValue a value that is not empty
     * @return string bool, number, list, html or text; a number the shop holds as text stays text
     */
    protected function type($mValue) {
        if (is_bool($mValue)) {
            return 'bool';
        }
        if (is_int($mValue) || is_float($mValue)) {
            return 'number';
        }
        if (is_array($mValue)) {
            return 'list';
        }
        return $mValue !== strip_tags($mValue) ? 'html' : 'text';
    }

    /**
     * Attribute codes that hold a purchase price. Purchase prices leave the shop with SyncPurchasePrices only.
     *
     * @return string[] lower case
     */
    protected function purchasePriceCodes() {
        // resolved once per request: the config model does not remember a setting that is not there,
        // so asking per product would be one query per product
        if ($this->aPurchasePriceCodes === null) {
            $sShopSystem = $this->shopSystem();
            $aCodes = isset(self::$aPurchasePriceCodesOfShop[$sShopSystem]) ? self::$aPurchasePriceCodesOfShop[$sShopSystem] : array();
            // the custom field the merchant picked for the purchase price sync (Shopware 6)
            $sField = (string)MLDatabase::factory('config')->set('mpid', 0)->set('mkey', ML_Shop_Model_Shop_Abstract::PURCHASE_FIELD_KEY)->get('value');
            if ($sField !== '') {
                $aCodes[] = strtolower('c_'.$sField);
            }
            $this->aPurchasePriceCodes = $aCodes;
        }
        return $this->aPurchasePriceCodes;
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
     * Title and description (text or null) and price (number or null) as the marketplace module would
     * send them; null when the product is not prepared for this marketplace or the module has no prepare helper.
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
            $aValues = array_fill_keys(array_keys(self::$aPrepareFields), null);
            foreach (self::$aPrepareFields as $sKey => $aFields) {
                foreach ($aFields as $sField) {
                    if (!method_exists($oHelper, lcfirst($sField).'Field')) {
                        continue;
                    }
                    // a field that fails (e.g. price settings missing) leaves the others
                    try {
                        $aOut = $oHelper->getPrepareData(array($sField => array()), 'value');
                        $mValue = $this->plain(isset($aOut[$sField]) ? $aOut[$sField] : null);
                        $aValues[$sKey] = $sKey === 'price' ? $this->number($mValue) : $this->text($mValue);
                    } catch (Exception $oEx) {
                        MLMessage::gi()->addDebug($oEx->getMessage());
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
