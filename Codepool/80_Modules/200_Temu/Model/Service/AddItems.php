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

class ML_Temu_Model_Service_AddItems extends ML_Modul_Model_Service_AddItems_Abstract {

    /**
     * Temu accepts at most 49 images in goodsGallery.detailImage
     */
    const MASTER_DETAIL_IMAGE_MAX = 49;

    protected $oCurrentProduct = null;

    protected function handleException($oEx) {
        $mError = $oEx->getErrorArray();
        foreach ($mError['ERRORS'] as $aError) {
            $aActions = MLRequest::gi()->data('action');
            $savePrepare = isset($aActions['prepareaction']) && $aActions['prepareaction'] === '1';
            if ($savePrepare) {
                $errorData = isset($aError['ERRORDATA']) ? $aError['ERRORDATA'] : array();
                $errorMessage = $this->convertAttributeKeysToScrollLinks($aError['ERRORMESSAGE']);
                MLMessage::gi()->addError($errorMessage, $errorData, false);
                MLMessage::gi()->addDebug($aError['ERRORMESSAGE']);
            } else {
                MLMessage::gi()->addError($aError['ERRORMESSAGE'], '', false);
            }
            $this->aError[] = $aError['ERRORMESSAGE'];
        }

        // Show per-SKU errors from DATA.Errors (e.g., "SpecDetails must have at least 1 specification")
        if (!empty($mError['DATA']['Errors']) && is_array($mError['DATA']['Errors'])) {
            foreach ($mError['DATA']['Errors'] as $sSku => $aSkuErrors) {
                foreach ($aSkuErrors as $sErrorMessage) {
                    // $sSku comes from an array key, so a numeric SKU is auto-cast to int.
                    // Passing a non-string needle to strpos() emits a PHP 7.4 "Non-string
                    // needles" deprecation that pollutes the AJAX output and breaks the
                    // client-side JSON parse ("Json Encoding Error"). Cast to string.
                    if (strpos($sErrorMessage, (string)$sSku) === false){
                        $sErrorMessage = "[$sSku] ".$sErrorMessage;
                    }
                    $sErrorMessage = $this->convertAttributeKeysToScrollLinks($sErrorMessage);
                    MLMessage::gi()->addError($sErrorMessage, '', false);
                }
            }
        }
    }

    /**
     * With the "Upload compliance only" button the same product data is sent with the
     * UploadCompliance action, which only transmits the compliance data of products that
     * are already on Temu. Its per-product results are shown like the upload's errors.
     *
     * @return $this
     */
    protected function addItems() {
        // The switch is only set by the "Upload compliance only" button; reading an unset
        // registry key throws, so check for it first. A validation run (VerifyAddItems)
        // is never turned into a compliance upload.
        $blComplianceOnly = $this->sAction !== 'VerifyAddItems'
            && MLSetting::gi()->has('blTemuComplianceOnly')
            && (bool)MLSetting::gi()->get('blTemuComplianceOnly');
        if ($blComplianceOnly) {
            $this->sAction = 'UploadCompliance';
        }
        parent::addItems();
        if ($blComplianceOnly) {
            $this->handleComplianceResults();
        }
        return $this;
    }

    /**
     * Shows the per-product Results of the UploadCompliance reply: skipped and failed
     * products as errors in the popup error box, queued products as a note in the
     * popup's info box. Sent
     * products need no message.
     *
     * @return void
     */
    protected function handleComplianceResults() {
        if (empty($this->aResponse['DATA']['Results']) || !is_array($this->aResponse['DATA']['Results'])) {
            return;
        }
        $sQueued = '';
        foreach ($this->aResponse['DATA']['Results'] as $sSku => $aResult) {
            $sStatus = isset($aResult['Status']) ? $aResult['Status'] : '';
            $sMessage = isset($aResult['Message']) ? (string)$aResult['Message'] : '';
            // $sSku comes from an array key, so a numeric SKU is auto-cast to int
            $sSku = (string)$sSku;
            if ($sMessage === '' || strpos($sMessage, $sSku) === false) {
                $sMessage = trim("[$sSku] " . $sMessage);
            }
            if ($sStatus === 'skipped' || $sStatus === 'failed') {
                MLMessage::gi()->addError($sMessage, '', false);
                $this->aError[] = $sMessage;
            } elseif ($sStatus === 'queued' && $sMessage !== '') {
                $sQueued .= '<div>' . htmlspecialchars($sMessage, ENT_QUOTES, 'UTF-8') . '</div>';
            }
        }
        if ($sQueued !== '') {
            // A queued product is not a failure, so it must not go to the popup's error box
            // (that would turn the run into an error). The info box of the progress popup is
            // shown after success and after error alike; the global ajax handler appends the
            // content to it when the response arrives.
            MLSetting::gi()->add('aAjaxPlugin', array('dom' => array(
                '#recursiveAjaxDialog .infoBox' => array('action' => 'append', 'content' => $sQueued)
            )));
        }
    }

    protected function getProductArray() {
        $aOut = array();
        /* @var $oPrepareHelper ML_Temu_Helper_Model_Table_Temu_PrepareData */
        $oPrepareHelper = MLHelper::gi('Model_Table_Temu_PrepareData');
        try {
            $aDefineMasterMaster = $this->getFieldDefinition();

            foreach ($this->oList->getList() as $oMaster) {
                $this->oCurrentProduct = $oMaster;
                /* @var $oMaster ML_Shop_Model_Product_Abstract */
                $aListOfVariant = $this->oList->getVariants($oMaster);
                $aVariantProducts = array();
                $blPreparedImagesLoaded = false;
                $aPreparedImages = null;
                $aSharedImages = null;
                foreach ($aListOfVariant as $oVariant) {
                    /* @var $oVariant ML_Shop_Model_Product_Abstract */
                    if ($this->oList->isSelected($oVariant)) {
                        $oPrepareHelper
                            ->setPrepareList(null)
                            ->setProduct($oVariant)
                            ->setMasterProduct($oMaster);
                        if (!$blPreparedImagesLoaded) {//prepared images for all variants in prepare table is same
                            $blPreparedImagesLoaded = true;
                            $aPreparedDataForImages = $oPrepareHelper
                                ->getPrepareData(
                                    array(
                                        'Images' => array('optional' => array('active' => true))
                                    )
                                    , 'value');
                            if (isset($aPreparedDataForImages['Images']) && is_array($aPreparedDataForImages['Images'])) {
                                $aPreparedImages = $aPreparedDataForImages['Images'];
                                $aSharedImages = $aPreparedImages;
                            }
                            $oPrepareHelper->resetFields();
                        }
                        // Catch Exception like price is not set in shop or tax
                        try {
                            $aProductData = $oPrepareHelper
                                ->getPrepareData($aDefineMasterMaster, 'value');
                            if (is_array($aSharedImages)) {
                                $aSharedImages = array_diff($aSharedImages, $aProductData['Images']);
                            }
                            $aProductData['Images'] = $this->replaceImages($aProductData['Images']);

                            $aVariantProducts[] = $aProductData;
                        } catch (Exception $ex) {
                            MLMessage::gi()->addDebug($ex);
                        }
                    }
                }
                if (!empty($aVariantProducts) && is_array($aPreparedImages)) {
                    // Selected images that belong to no selected variant (typically the main
                    // product images) are added to every variant, so a variant without own
                    // images still has SKU images
                    $aSharedImages = $this->replaceImages($aSharedImages);
                    $aMasterDetailImage = $this->getMasterDetailImage($aPreparedImages);
                    foreach ($aVariantProducts as &$aVariantProduct) {
                        $aVariantProduct['Images'] = array_merge($aVariantProduct['Images'], $aSharedImages);
                        if (!empty($aMasterDetailImage)) {
                            $aVariantProduct['MasterDetailImage'] = $aMasterDetailImage;
                        }
                    }
                    unset($aVariantProduct);
                }
                $aVariantProducts = $this->alignVariantPrices($oMaster, $aVariantProducts);
                $aOut += $aVariantProducts;
            }

        } catch (Exception $oEx) {
            echo $oEx->getMessage();
        }

        return $aOut;
    }

    /**
     * Gives every variant of an apparel colour the colour's aligned price (base and
     * standard price); a payload the alignment leaves alone stays as it is.
     *
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @param array $aVariantProducts payloads of the selected variants of the master
     * @return array the payloads, same order and keys; unchanged when the alignment fails
     *         or the variants are prepared in clothing and other categories (an upload
     *         warns the merchant then)
     */
    protected function alignVariantPrices(ML_Shop_Model_Product_Abstract $oMaster, array $aVariantProducts) {
        if (empty($aVariantProducts)) {
            return $aVariantProducts;
        }
        $aRows = array();
        foreach ($aVariantProducts as $aPayload) {
            $aRows[] = array(
                'SKU' => isset($aPayload['SKU']) ? $aPayload['SKU'] : '',
                'price' => isset($aPayload['BasePrice']) ? $aPayload['BasePrice'] : null,
                'SpecDetails' => isset($aPayload['SpecDetails']) && is_array($aPayload['SpecDetails']) ? $aPayload['SpecDetails'] : array(),
                'CatId' => isset($aPayload['CatId']) ? $aPayload['CatId'] : '',
            );
        }
        try {
            $oAlignment = $this->getPriceAlignment();
            $aAligned = $oAlignment->getAlignedPrices($oMaster, $aRows);
            // only an upload sends prices (not a validation or a compliance upload)
            if (empty($aAligned) && $this->sAction === 'AddItems' && $oAlignment->hasMixedCategories((int)$oMaster->get('id'))) {
                $this->warnMixedCategories($oMaster);
            }
        } catch (Throwable $oEx) {
            // the upload must never break because of the alignment: keep the own prices
            MLMessage::gi()->addDebug($oEx->getMessage());
            return $aVariantProducts;
        }
        if (empty($aAligned)) {
            return $aVariantProducts;
        }
        foreach ($aVariantProducts as $iKey => $aPayload) {
            if (!isset($aPayload['SKU'])) {
                continue;
            }
            // the alignment keys its result by the trimmed SKU, as Temu stores it
            $sSku = trim((string)$aPayload['SKU']);
            if (isset($aAligned[$sSku]) && !empty($aAligned[$sSku]['changesOwnPrice'])) {
                $aVariantProducts[$iKey]['BasePrice'] = $aAligned[$sSku]['aligned'];
                $aVariantProducts[$iKey]['StandardPrice'] = $aAligned[$sSku]['aligned'];
            }
        }
        return $aVariantProducts;
    }

    /** @return ML_Temu_Helper_VariantPriceAlignment */
    protected function getPriceAlignment() {
        return MLHelper::gi('VariantPriceAlignment');
    }

    /**
     * Tells the merchant that the colour prices of the master were not aligned
     * because its variants are prepared in clothing and other categories.
     *
     * @param ML_Shop_Model_Product_Abstract $oMaster
     */
    protected function warnMixedCategories(ML_Shop_Model_Product_Abstract $oMaster) {
        $this->addWarningForNextPage($this->getText('temu_pricealign_upload_mixed_categories', array(
            'product' => $this->getMixedCategoriesProductLabel($oMaster),
        )));
    }

    /**
     * @param string $sKey
     * @param array $aReplace
     * @return string the translated text
     */
    protected function getText($sKey, array $aReplace) {
        return MLI18n::gi()->get($sKey, $aReplace);
    }

    /**
     * A warning that is not shown in the AJAX upload dialog: it is kept for the
     * page that follows it.
     *
     * @param string $sMessage
     */
    protected function addWarningForNextPage($sMessage) {
        MLMessage::gi()->addWarn($sMessage, '', false);
    }

    /**
     * @param ML_Shop_Model_Product_Abstract $oMaster
     * @return string HTML: the product name with its SKU in brackets, the SKU alone without a name
     */
    protected function getMixedCategoriesProductLabel(ML_Shop_Model_Product_Abstract $oMaster) {
        $sProduct = trim((string)$oMaster->getName());
        $sSku = trim((string)$oMaster->getMarketPlaceSku());
        return htmlspecialchars($sProduct === '' ? $sSku : $sProduct.($sSku === '' ? '' : ' ('.$sSku.')'), ENT_QUOTES, 'UTF-8');
    }

    /**
     * zero quantity is allowed
     * @return bool
     */
    protected function checkQuantity() {
        return true;
    }

    /**
     * no need to upload
     * @return void
     */
    protected function uploadItems() {
//        die(__CLASS__.'::'.__FUNCTION__.'()');
    }

    protected function getFieldDefinition() {
        return array(
            'SKU' => array('optional' => array('active' => true)),
            'ProductName' => array('optional' => array('active' => true)),
            'MasterProductName' => array('optional' => array('active' => true)),
            'MasterSKU' => array('optional' => array('active' => true)),
            'EAN' => array('optional' => array('active' => true)),
            'StandardPrice' => array('optional' => array('active' => true)),
            'BasePrice' => array('optional' => array('active' => true)),
            'Images' => array('optional' => array('active' => true), 'additemmode' => true),
            'CatId' => array('optional' => array('active' => true)),
            'CatName' => array('optional' => array('active' => true)),
            'VAT' => array('optional' => array('active' => true)),
            'Description' => array('optional' => array('active' => true), 'preparemode' => true),
            'Currency' => array('optional' => array('active' => true)),
            'CostTemplateId' => array('optional' => array('active' => true)),
//            'ShipmentLimitDay' => array('optional' => array('active' => true)),
            'FulfillmentType' => array('optional' => array('active' => true)),
            'BulletPoints' => array('optional' => array('active' => true), 'preparemode' => true),
            'CategoryAttributes' => array('optional' => array('active' => true)),
            'CategoryIndependentAttributes' => array('optional' => array('active' => true)),
            'Variations' => array('optional' => array('active' => true)),
            'Quantity' => array('optional' => array('active' => true)),
            'SpecDetails' => array('optional' => array('active' => true)),
        );
    }

    /**
     * Images for the product-level gallery (goodsGallery.detailImage) on Temu:
     * the images selected in the preparation, in the selected order.
     * Images that no longer exist in the shop are skipped by replaceImages().
     *
     * @param array $aPreparedImages image selection from the preparation
     * @return array resized image URLs, at most the Temu limit for detail images
     */
    protected function getMasterDetailImage($aPreparedImages) {
        $aImages = array_values(array_unique($this->replaceImages(array_unique($aPreparedImages))));
        return array_slice($aImages, 0, self::MASTER_DETAIL_IMAGE_MAX);
    }

    /**
     * @param $aImages
     * @return array
     */
    protected function replaceImages($aImages) {
        $sSize = MLModule::gi()->getConfig('imagesize');
        $iSize = $sSize === null ? 2000 : (int)$sSize;
        $aOut = array();
        foreach ($aImages as $sImage) {
            try {
                $aImage = MLImage::gi()->resizeImage($sImage, 'products', $iSize, $iSize);
                $aOut[] = $aImage['url'];
            } catch (Exception $oEx) {//no image
            }
        }
        return $aOut;
    }

    public function setValidationMode($blValidation) {
        $this->sAction = $blValidation ? 'VerifyAddItems' : 'AddItems';
        return $this;
    }

    /**
     * Converts attribute keys in error messages to clickable scroll links.
     * Parses patterns like "(Attribute: key1, key2, key3)" and wraps each key
     * in an anchor tag that scrolls to the corresponding attribute row in React component.
     *
     * @param string $message The error message containing attribute keys
     * @return string The message with attribute keys converted to clickable links
     */
    protected function convertAttributeKeysToScrollLinks($message, $prefix = null) {
        $pattern = '/\(Attribute:\s*([^)]+)\)/';
        $message = MLI18n::gi()->get($message);

        return preg_replace_callback($pattern, function($matches) {
            $attributesPart = $matches[1];
            $keys = array_map('trim', explode(',', $attributesPart));
            $keys = array_values(array_filter($keys, function($k) { return !empty($k); }));
            $linkedKeys = array();

            $allKeysJson = htmlspecialchars(json_encode($keys), ENT_QUOTES, 'UTF-8');

            foreach ($keys as $key) {
                if (!empty($key)) {
                    $escapedKey = htmlspecialchars($key);

                    $onclick = "(function(e){"
                        . "e.preventDefault();"
                        . "function scrollHL(el){"
                        . "el.scrollIntoView({behavior:'smooth',block:'center'});"
                        . "el.style.animation='ml-attr-highlight 0.4s ease-in-out 6';"
                        . "setTimeout(function(){el.style.animation='';},2500);"
                        . "}"
                        . "var siblings=" . $allKeysJson . ";"
                        . "if(typeof window.magnalisterAddOptionalAttributes==='function'){"
                        . "window.magnalisterAddOptionalAttributes(siblings,function(){"
                        . "setTimeout(function(){"
                        . "var el=document.getElementById('attr-row-" . $escapedKey . "');"
                        . "if(el){scrollHL(el);}"
                        . "},150);"
                        . "});"
                        . "}else{"
                        . "var el=document.getElementById('attr-row-" . $escapedKey . "');"
                        . "if(el){scrollHL(el);}"
                        . "else if(typeof window.magnalisterAddOptionalAttribute==='function'){"
                        . "window.magnalisterAddOptionalAttribute('" . $escapedKey . "',function(){"
                        . "setTimeout(function(){"
                        . "var newEl=document.getElementById('attr-row-" . $escapedKey . "');"
                        . "if(newEl){scrollHL(newEl);}"
                        . "},150);"
                        . "});"
                        . "}"
                        . "}"
                        . "})(event);return false;";

                    $linkedKeys[] = '<a href="#attr-row-' . $escapedKey . '" '
                        . 'class="ml-js-noBlockUi ml-attribute-scroll-link" '
                        . 'data-attribute-key="' . $escapedKey . '" '
                        . 'onclick="' . $onclick . '"'
                        . 'style="text-decoration:underline;">'
                        . $escapedKey . '</a>';
                }
            }

            return '(Attribute: ' . implode(', ', $linkedKeys) . ')';
        }, $message);
    }

    private function convertWeight($value, $from, $to)
    {
        $from = strtolower($from);
        $to = strtolower($to);
        // Convert everything to kilograms first
        $units = array(
            'kg' => 1,
            'g'  => 0.001,
            'mg' => 0.000001,
            'lb' => 0.45359237,
            'oz' => 0.0283495231,
            't'  => 1000 // metric ton
        );

        // Validate units
        if (!isset($units[$from]) || !isset($units[$to])) {
            return false; // invalid unit
        }

        // Convert to kg
        $valueInKg = $value * $units[$from];

        // Convert to target unit
        return $valueInKg / $units[$to];
    }

    /**
     * Convert dimension value between units using centimeters as base.
     *
     * @param float  $value  The dimension value to convert
     * @param string $from   Source unit (cm, in, mm, m)
     * @param string $to     Target unit (cm, in, mm, m)
     * @return float|false   Converted value, or false if unit is invalid
     */
    private function convertDimension($value, $from, $to)
    {
        $from = strtolower($from);
        $to = strtolower($to);

        // Convert everything to centimeters first
        $units = array(
            'cm' => 1,
            'in' => 2.54,
            'mm' => 0.1,
            'm'  => 100,
        );

        if (!isset($units[$from]) || !isset($units[$to])) {
            return false;
        }

        $valueInCm = $value * $units[$from];
        return $valueInCm / $units[$to];
    }
}
