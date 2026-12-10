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

MLFilesystem::gi()->loadClass('Form_Helper_Model_Table_PrepareData_Abstract');

class ML_Ebay_Helper_Model_Table_Ebay_PrepareData extends ML_Form_Helper_Model_Table_PrepareData_Abstract{

    /**
     * checks if a field is active, or not
     * force some fields to get full value because after its optional active
     *
     * @param array $aField
     * @param bool $blDefault defaultvalue, if  no request or dont find in prepared
     * @return bool
     */
    public function optionalIsActive($aField) {
        if (is_string($aField)) {
            $sField = $aField;
        } else {
            if (isset($aField['optional']['name'])) {
                $sField = $aField['optional']['name'];
            } else {
                $sField = isset($aField['realname']) ? $aField['realname'] : $aField['name'];
            }
        }
        if (in_array(strtolower($sField), array('secondarycategory', 'storecategory', 'storecategory2'))) {
            $aFieldBackup = $aField;
            $aField = $this->getField($aField);
            if (empty($aField)) {
                $aField = $aFieldBackup;
            }
        }
        return parent::optionalIsActive($aField);
    }

    /**
     * @var ML_Shop_Model_Product_Abstract $oMasterProduct
     */
    protected $oMasterProduct = null;

    protected function variationGroups_ValueField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        $aField['optional'] = array('active' => true);

        if (!isset($aField['value']) || $aField['value'] === '') {
            $this->aErrors[] = 'ml_ebay_prepare_form_category_notvalid';
        }
    }

    public function getPrepareTableProductsIdField() {
        return 'products_id';
    }

    public function setMasterProduct(ML_Shop_Model_Product_Abstract $oMasterProduct) {
        $this->oMasterProduct = $oMasterProduct;

        return $this;
    }

    protected function dispatchTimeMaxField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }
    
    protected function payPalEmailAddressField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('paypal.address');
    }
    
    protected function taxField(&$aField) {
        $aField['value'] = $this->getField('mwst', 'value');
    }

    protected function mwstField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        $sConfigValue = (int)MLModule::gi()->getConfig('mwst');
        if($aField['value'] === null && $aField['value'] !== $sConfigValue){
            $aField['value'] = $sConfigValue;
        }
        if($aField['value'] !== '' && $aField['value'] !== null) {
            $aField['value'] = (int)$aField['value'];
        }
    }
    
    protected function postalCodeField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('postalcode');
    }
    
    protected function locationField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('location');
    }
    
    protected function countryField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('country');
    }
    
    protected function skuField(&$aField) {
        $aField['value'] = $this->oProduct->getMarketPlaceSku();
    }
    
    protected function quantityField(&$aField) {
        $aConf = MLModule::gi()->getStockConfig($this->getField('ListingType', 'value'));
        $aField['value'] = $this->oProduct->getSuggestedMarketplaceStock($aConf['type'], $aConf['value'],$aConf['max']);
    }
    
    protected function products_idField(&$aField) {
        $aField['value'] = $this->oProduct->get('id');
    }
    
    protected function startTimeField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }

    protected function titleField(&$aField) {
        $sValue = $this->getFirstValue($aField, MLModule::gi()->getConfig('template.name'));
        $aMyField = $aField;
        unset($aMyField['value']);
        $oParentProduct = $this->oProduct;
        if ($this->oProduct->get('ParentId') !== '0') {
            $oParentProduct = $this->oProduct->getParent();
        }
        $sPreparedTitle = $this->getFirstValue($aMyField);
        $sParentProductName = $oParentProduct->getName();
        if (
            $sPreparedTitle !== null && //if any title is prepared
            strpos($sValue, $sPreparedTitle) === false &&//prepared title doesn't exist in current product title(it happens by single product)
            $sPreparedTitle !== $sParentProductName && //if prepared title is different from product title
            strpos($sValue, $sParentProductName) === 0//if current product title contain product title(e.g. The variation title contains product title)
        ) {
            $sValue = str_replace($sParentProductName, $sPreparedTitle, $sValue);
        }
        $aField['value'] = $this->replaceTitle($sValue);
    }
    
    public function replaceTitle($sTitle) {
        if ($this->oProduct !== null) {
            $this->hookEbayTitle($sTitle);
            $sTitle = $this->replacePlaceholder($sTitle);
        }
        // Replace &nbsp; (if any) by single spaces
        $sTitle = str_replace('&nbsp;', ' ', $sTitle);
        return trim($sTitle) == '' ? str_replace('&nbsp;', ' ', $this->oProduct->getName()) : $sTitle;
    }
    
    protected function basePriceStringField(&$aField) {
        $fPrice = $this->getField('StartPrice', 'value');
        $aField['value'] = $this->oProduct->getBasePriceString($fPrice);
    }
    
    protected function shortBasePriceStringField(&$aField) {
        $fPrice = $this->getField('StartPrice', 'value');
        $aField['value'] = $this->oProduct->getBasePriceString($fPrice, false);
    }
    
    protected function subtitleField(&$aField) {
        // Helper for php8 compatibility - can't pass null to strip_tags 
        $sShortDescription = MLHelper::gi('php8compatibility')->checkNull($this->oProduct->getShortDescription());
        $aField['value'] = strip_tags($this->getFirstValue($aField, $sShortDescription));
    }
    
    protected function getImageSize() {
        $sSize = MLModule::gi()->getConfig('imagesize');
        $iSize = $sSize == null ? 500 : (int)$sSize;
        return $iSize;
    }
    
    protected function hookEbayDescription(&$sDescription) {
        /* {Hook} "ebaydescription": Enables you to extend or modify the product description (e.g. add substitution) that will be submitted to the marketplace.<br>
            Note: The hook only works when preparing single products or while uploading products to the marketplace.<br>
            Variables that can be used:
            <ul>
                <li>$iMagnalisterProductsId (int): Id of the product in the database table `magnalister_product`.</li>
                <li>$aProductData (array): Data row of `magnalister_product` for the corresponding $iMagnalisterProductsId. The field "productsid" is the product id from the shop.</li>
                <li>$iMarketplaceId (int): Id of marketplace</li>
                <li>$sMarketplaceName (string): Name of marketplace</li>
                <li>&$sDescription (string): description for ebay.</li>
            </ul>
        */
        if (($sHook = MLFilesystem::gi()->findhook('ebaydescription', 1)) !== false) {
            $iMagnalisterProductsId = $this->oProduct->get('id');
            $aProductData = $this->oProduct->data();
            $iMarketplaceId = MLModule::gi()->getMarketPlaceId();
            $sMarketplaceName = MLModule::gi()->getMarketPlaceName();
            require $sHook;
        }
    }

     protected function hookEbayTitle(&$sTitle) {
        /* {Hook} "ebaytitle": Enables you to extend or modify the product title (e.g. add substitution) that will be submitted to the marketplace.<br>
            Note: The hook only works when preparing single products or while uploading products to the marketplace.<br>
            Variables that can be used:
            <ul>
                <li>$iMagnalisterProductsId (int): Id of the product in the database table `magnalister_product`.</li>
                <li>$aProductData (array): Data row of `magnalister_product` for the corresponding $iMagnalisterProductsId. The field "productsid" is the product id from the shop.</li>
                <li>$iMarketplaceId (int): Id of marketplace</li>
                <li>$sMarketplaceName (string): Name of marketplace</li>
                <li>&$sTitle (string): title for ebay.</li>
            </ul>
        */
        if (($sHook = MLFilesystem::gi()->findhook('ebaytitle', 1)) !== false) {
            
            $iMagnalisterProductsId = $this->oProduct->get('id');
            $aProductData = $this->oProduct->data();
            $iMarketplaceId = MLModule::gi()->getMarketPlaceId();
            $sMarketplaceName = MLModule::gi()->getMarketPlaceName();
            require $sHook;
        }
    }
    
    public function replaceDescription($sDescription) {
        if (version_compare(PHP_VERSION, '5.2.0', '>=') && version_compare(PHP_VERSION, '7.0.0', '<')) {
            if (!@ini_set('pcre.backtrack_limit', '10000000') || !ini_set('pcre.recursion_limit', '10000000')) {
                MLMessage::gi()->addDebug('cannot set pcre limits (ini_set)');
            }
        }
        $this->hookEbayDescription($sDescription);
        $sDescription = $this->replacePlaceholder($sDescription);
        return $sDescription;
    }
    
    public function replaceDescriptionMobile($sDescription) {
        $sDescription = $this->replaceDescription($sDescription);
        $sDescription = trim(strip_tags($sDescription, '<ol></ol><ul></ul><li></li><br><br/><br />'));
        return $sDescription;
    }
    
    public function replaceDescriptionMain($sDescription) {
        $sMobileTemplateText = '';
        if (
            strpos($sDescription, '#MOBILEDESCRIPTION#') !== false && MLModule::gi()->getConfig('template.mobile.active') == 'true'
        ) {
            $sDescriptionMobile = $this->getField('descriptionmobile', 'value');
            $sMobileTemplateText = empty($sDescriptionMobile) ? '' : 
                    '<div vocab="http://schema.org/" typeof="Product">'
                    . '<span property="description">'.$sDescriptionMobile.'</span>'
                    . '</div>';

            $sMobileDesc = MLModule::gi()->getConfig('template.mobile.content');

            $aPlaceholders = array(
                '#TITLE#',
                '#ARTNR#',
                '#PID#',
                '#PRICE#',
                '#VPE#',
                '#BASEPRICE#',
                '#SHORTDESCRIPTION#',
                '#DESCRIPTION#',
                '#WEIGHT#');
            foreach ($aPlaceholders as $sPlaceholder) {
                if ((strpos($sDescription, $sPlaceholder) !== false) && (strpos($sMobileDesc, $sPlaceholder) !== false)) {
                    $sDescription = str_replace($sPlaceholder, '', $sDescription);
                }
            }
        }
        $sDescription = str_replace('#MOBILEDESCRIPTION#', $sMobileTemplateText, $sDescription);
        return $this->replaceDescription($sDescription);
    }

    public function descriptionField(&$aField) {
        $sDescription = $this->getFirstValue($aField, MLModule::gi()->getConfig('template.content'));
        $aField['value'] =$this->replaceDescriptionMain($sDescription);
    }
    
    public function descriptionMobileField(&$aField) {
        $sValue = $this->getFirstValue($aField, MLModule::gi()->getConfig('template.mobile.content'));
        $aField['value'] = $this->replaceDescriptionMobile($sValue);
    }
    
    protected function asynchronousField(&$aField) {
        $aField['value'] = true;
    }
    
    /**
     * Has the "listing without pictures" error already been reported in this request?
     *
     * The preparation calls pictureUrlField() for every selected product and MLMessage
     * keeps a backtrace per entry, so one message per product would let the message
     * cache grow unbounded (see the note on MLMessage::addDebug()).
     *
     * @var bool
     */
    protected static $blImageErrorReported = false;

    /**
     * One image could not be processed - log the reason.
     *
     * An explicit text is used when the exception carries no message of its own,
     * because MLMessage::add() discards entries with an empty message and the picture
     * would disappear without any trace in the log.
     *
     * @param Exception $oEx
     * @param string $sImage
     * @return void
     */
    protected function addSkippedImageDebug($oEx, $sImage) {
        MLMessage::gi()->addDebug(
            $oEx->getMessage() === '' ? 'Image cannot be processed: '.$sImage : $oEx,
            array('image' => $sImage)
        );
    }

    public function pictureUrlField(&$aField) {
        $aImages = $this->oProduct->getImages();
        if ($this->oProduct->get('parentid') != 0) {
            $aImages = array_merge($aImages, $this->oProduct->getParent()->getImages());
        }
        $aImageErrors = array();
        foreach ($aImages as $sImage) {
            try {
                $aField['values'][$sImage] = MLImage::gi()->resizeImage($sImage, 'products', 80, 80);
            } catch(Exception $oEx) {
                // The image cannot be processed (file missing, unsupported format, ...).
                // Log the reason: without it the picture just disappears from the prepare
                // form, nothing is stored and the listing is sent without any image.
                $aImageErrors[$sImage] = $oEx->getMessage();
                $this->addSkippedImageDebug($oEx, $sImage);
            }
        }
        if (!empty($aImages) && empty($aField['values']) && !self::$blImageErrorReported) {
            self::$blImageErrorReported = true;
            MLMessage::gi()->addError(
                'At least one product could not be prepared with its images, '
                .'such a listing is sent without any picture.',
                array('md5' => 'ml-prepare-image-failed', 'images' => $aImageErrors)
            );
        }
        if (isset($aField['values'])) {
            reset($aImages);
            $aField['value'] = $this->getFirstValue($aField, array_keys($aField['values']));
            //Remove the false value from pictureUrl and prevent to submite false value.
            if (is_array($aField['value'])) {
                foreach ($aField['value'] as $key => $value) {
                    if ($value === 'false') {
                        unset($aField['value'][$key]);
                    }
                }
                $aField['value'] = empty($aField['value']) ? array_keys($aField['values']) : $aField['value'];
            }
            $aField['value'] = (array) $aField['value'];
        }else{
            $aField['value'] = (array)$this->getFirstValue($aField, $aImages);
        }
    }
    
    protected function galleryTypeField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, 'Gallery');
    }
     
    protected function picturePackField(&$aField) {
        $aField['value'] =
            MLModule::gi()->getConfig('picturepack') && MLShop::gi()->addonBooked('EbayPicturePack')
            ? true
            : false
        ;
    }
    
    protected static $aCachedVariationDimensionForPictures = array();
    protected function variationDimensionForPicturesField (&$aField) {
        if (
            MLModule::gi()->getConfig('picturepack')
            && MLShop::gi()->addonBooked('EbayPicturePack')
            && (
                !$this->oProduct instanceof ML_Shop_Model_Product_Abstract
                ||
                $this->oProduct->getVariantCount() > 1
            )
        ) {
            if ($this->oProduct instanceof ML_Shop_Model_Product_Abstract) { // only from product
                $iProductId = $this->oProduct->get('parentid');
                $oMaster = $this->oProduct;
                $this->oProduct = $iProductId == 0 ? $this->oProduct : $this->oProduct->getParent();// getVariants should be always called by master product object
                if(!isset(self::$aCachedVariationDimensionForPictures[$iProductId])){
                    foreach ($this->oProduct->getVariants() as $oVariant) {
                        self::$aCachedVariationDimensionForPictures[$iProductId] = array('' => MLI18n::gi()->get('ConfigFormEmptySelect'));
                        foreach ($oVariant->getVariatonDataOptinalField(array('name', 'code')) as $aVariationData) {
                            self::$aCachedVariationDimensionForPictures[$iProductId][$aVariationData['code']] = $aVariationData['name'];
                        }
                    }
                }
                $aField['values'] = self::$aCachedVariationDimensionForPictures[$iProductId];
                $this->oProduct = $oMaster;
            } else {
                $aField['values'] = array();
                foreach (MLFormHelper::getShopInstance()->getPossibleVariationGroupNames() as $iKey => $sValue) {
                    $aField['values'][$iKey] = $sValue;
                }
            }
            reset ($aField['values']);
            $aField['value'] = $this->getFirstValue($aField, MLModule::gi()->getConfig('variationdimensionforpictures'), key($aField['values']));
        }
    }

    protected static $aCachedVariationPictures = array();
    protected function variationPicturesField(&$aField) {
        if (
            MLModule::gi()->getConfig('picturepack')
            && MLShop::gi()->addonBooked('EbayPicturePack')
            && $this->oProduct instanceof ML_Shop_Model_Product_Abstract
            && $this->oProduct->getVariantCount() > 1
        ) {
            $iProductId = $this->oProduct->get('parentid');
            if(!isset(self::$aCachedVariationPictures[$iProductId])) {
                self::$aCachedVariationPictures[$iProductId] = $aField;
                $sControlValue = $this->getField('VariationDimensionForPictures', 'value');
                if (!empty($sControlValue)) {
                    $aValue = $this->getFirstValue(self::$aCachedVariationPictures[$iProductId], array());
                    foreach ($aValue as $iImageGroup => $aImageGroups) {
                        if ((string)$iImageGroup !== (string)$sControlValue) {
                            unset($aValue[$iImageGroup]);
                        } else {
                            foreach ($aImageGroups as $iImageGroupKey => $aImageGroup) {
                                foreach ($aImageGroup as $iImage => $sImage) {
                                    if ($sImage === 'false') {
                                        unset($aValue[$iImageGroup][$iImageGroupKey][$iImage]);
                                    }
                                }
                            }
                        }
                    }
                    $oMaster = $this->oProduct;
                    $this->oProduct = $iProductId == 0 ? $this->oProduct : $this->oProduct->getParent();// getVariants should be always called by master product object
                    foreach ($this->oProduct->getVariants() as $oVariant) {
                        foreach ($oVariant->getVariatonDataOptinalField(array('code', 'value')) as $aVariationData) {
                            if ($aVariationData['code'] == $sControlValue) {
                                foreach (array_unique($oVariant->getImages()) as $sImage) {
                                    try {
                                        self::$aCachedVariationPictures[$iProductId]['variationpictures'][$aVariationData['code']][$aVariationData['value']]['values'][$sImage] = MLImage::gi()->resizeImage($sImage, 'products', 80, 80);
                                        self::$aCachedVariationPictures[$iProductId]['variationpictures'][$aVariationData['code']][$aVariationData['value']]['title'] = $aVariationData['value'];
                                        self::$aCachedVariationPictures[$iProductId]['default'][$aVariationData['code']][$aVariationData['value']][] = $sImage;
                                    } catch (Exception $oEx) {
                                        // see pictureUrlField(): log why the image is skipped
                                        $this->addSkippedImageDebug($oEx, $sImage);
                                    }
                                }
                                if(isset(self::$aCachedVariationPictures[$iProductId]['default'][$aVariationData['code']][$aVariationData['value']])) {
                                    self::$aCachedVariationPictures[$iProductId]['default'][$aVariationData['code']][$aVariationData['value']] = array_unique(self::$aCachedVariationPictures[$iProductId]['default'][$aVariationData['code']][$aVariationData['value']]);
                                    self::$aCachedVariationPictures[$iProductId]['value'][$aVariationData['code']][$aVariationData['value']] = array_unique(
                                        array_key_exists($aVariationData['code'], $aValue) && array_key_exists($aVariationData['value'], $aValue[$aVariationData['code']]) ? $aValue[$aVariationData['code']][$aVariationData['value']] // saved
                                            : self::$aCachedVariationPictures[$iProductId]['default'][$aVariationData['code']][$aVariationData['value']] // default = all
                                    );
                                }
                                break;
                            }
                        }
                    }
                    $this->oProduct = $oMaster;
                }
            }
            $aField = self::$aCachedVariationPictures[$iProductId];
        }
    }

    protected function purgePicturesField(&$aField) {
        $aField['value'] =
            MLModule::gi()->getConfig('picturepack')
            && MLShop::gi()->addonBooked('EbayPicturePack')
        ;
    }

    protected function conditionIdField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, MLModule::gi()->getConfig('acondition'));
    }

    protected function conditionDescriptionField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }

    protected function conditionDescriptorsField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }

    protected function startPriceField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, $this->oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject($this->getField('ListingType', 'value')), true));
    }

    protected function strikePriceField(&$aField) {
        // auctions have no strike prices
        if ($this->getField('ListingType', 'value') == 'Chinese') {
            $aField['value'] = 'false';
            return;
        }
        $aField['value'] = $this->getFirstValue($aField, MLModule::gi()->getConfig('strikeprice.active'));
        if ($aField['value'] === '1') $aField['value'] = 'true';
    }

    protected function strikePriceForUploadField(&$aField) {
        if($this->getField('StrikePrice', 'value') == 'true' && $this->getField('ListingType', 'value') != 'Chinese') {
            //MLMessage::gi()->addDebug(__LINE__.':'.microtime(true), array());
            $aField['value'] = $this->oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject('strikeprice'));
        }else{
            $aField['value'] = null;
        }
    }

    protected function buyItNowPriceField(&$aField) {
        if($this->getField('ListingType', 'value') == 'Chinese'){
            $sPrice = $this->oProduct->getSuggestedMarketplacePrice(MLModule::gi()->getPriceObject('buyitnow'));
            $aField['value'] = $this->getFirstValue($aField, $sPrice);
        }else{
            $aField['value'] = null;
        }
    }
    
    protected function currencyIdField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('currency');
    }
    
    protected function siteField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('site');
    }
    
    protected function primaryCategoryField(&$aField) {
        $this->_categoryField($aField);
    }
    
    protected function secondaryCategoryField(&$aField){
        $this->_categoryField($aField);
    }
    protected function storeCategoryField(&$aField){
        $this->_categoryField($aField,true);
    }
    protected function storeCategory2Field(&$aField){
        $this->_categoryField($aField,true);
    }
    protected function _categoryField(&$aField, $blStore = false) {
        $aField['value'] = $this->getFirstValue($aField, '0');
        $aTableInfo = $this->oPrepareList->getModel()->getTableInfo($aField['realname']);
        if (isset($aTableInfo['Null']) && $aTableInfo['Null'] == 'YES') {
            $aField['autooptional'] = false;
            $aField['optional']['active'] = $aField['value'] != '0';
        }
    }
    
    protected function primaryCategoryAttributesField(&$aField) {
        $this->_attributesField($aField);
    }
    
    protected function secondaryCategoryAttributesField(&$aField) {
        $this->_attributesField($aField);
    }
    
    protected function _attributesField(&$aField) {
        $aList = $this->getPrepareList()->get($aField['name'], true);
        if (count($aList) != 1 ) {
            $aList = '[]';
        }
        $aField['value'] = $this->getFirstValue($aField, $aList, '[]');
    }

    protected function shopVariationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
    }

    protected function variationThemeBlacklistField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, array());
        if (!empty($aField['value']) && is_string($aField['value'])) {
            $aField['value'] = json_decode(htmlspecialchars_decode($aField['value']), true);
        }
    }

    protected function rawShopVariationField(&$aField) {
        $aField['value'] = $this->oProduct->getPrefixedVariationData();
    }

    /**
     * The matching the upload works with: the stored ShopVariation of the product, healed by
     * healMissingItemSpecifics(). Item specifics and variation specifics both read it, so an
     * aspect the heal restores (e.g. a required "Schrittlänge" matched to the size option) also
     * reaches the variations. Before, only the item specifics saw the healed matching and the
     * variations were built without the restored aspect.
     */
    /**
     * The self-heal in rawAttributesMatchingField() reads and may write the prepare data per variant.
     * The inventory sync turns it off: it doesn't upload item specifics and must not change prepare data.
     *
     * @var bool
     */
    protected $blHealMissingItemSpecifics = true;

    /**
     * @param bool $blHeal false = RawAttributesMatching returns the stored matching without the self-heal
     * @return $this
     */
    public function setHealMissingItemSpecifics($blHeal) {
        $this->blHealMissingItemSpecifics = (bool)$blHeal;
        return $this;
    }

    protected function rawAttributesMatchingField(&$aField) {
        // Self-heal (#608085/#611906): if a REQUIRED item specific, or a GPSR item specific
        // (EU General Product Safety Regulation aspects - eBay marks these non-Required but
        // merchants still expect them uploaded once matched), is missing from the stored
        // per-product ShopVariation (wiped by the pre-fix batch-replace race), restore it from
        // the category's global match BEFORE the upload builds the NameValueList, so the article
        // is no longer listed without it. Deliberately NOT widened to every optional aspect: an
        // optional, non-GPSR aspect left blank on one product may be a genuine per-product
        // difference, not the race, so it is left to the merchant's own matching as before. Only
        // affects the products that actually have the gap, exactly when they are uploaded.
        // IMPORTANT: this reads the global match table directly
        // (MLDatabase::getVariantMatchingTableInstance) - it must NOT instantiate the prepare
        // controller, whose constructor runs construct() -> redirect()/stop() when no product is
        // selected (always the case mid-upload) and would abort the whole upload.
        $aShopVariation = $this->getField('shopVariation', 'value');
        $aField['value'] = $this->blHealMissingItemSpecifics ? $this->healMissingItemSpecifics($aShopVariation) : $aShopVariation;
    }

    protected function rawVariationThemeBlacklistField(&$aField) {
        $aField['value'] = $this->getField('VariationThemeBlacklist', 'value');
    }

    protected function itemSpecificsField(&$aField) {
        // Healed matching (see rawAttributesMatchingField), the same the variations are built from
        $shopVariations = $this->getField('RawAttributesMatching', 'value');

        if (empty($shopVariations)) {
            $this->oldItemSpecificsField($aField);
            return;
        }

        $aField['value'] = array('ShopVariation' => $this->fixShopVariationValues($shopVariations));
    }

    /**
     * Whether a global-match entry belongs to a category other than the one being healed.
     *
     * The global match row only ever grows, and it collects entries stamped with the id of
     * whatever category they were matched in - each keeping THAT category's Required flag. An
     * entry carrying no CategoryId at all (custom attributes) is never treated as foreign.
     *
     * @param mixed $aEntry single entry of the global match
     * @param string $sCategoryId the category currently being healed
     * @return bool
     */
    protected function isForeignCategoryEntry($aEntry, $sCategoryId) {
        return is_array($aEntry)
            && isset($aEntry['CategoryId'])
            && (string)$aEntry['CategoryId'] !== (string)$sCategoryId;
    }

    /**
     * Restores REQUIRED item specifics, and GPSR item specifics regardless of Required, that are
     * missing (or have an empty Code) in the stored per-product ShopVariation from the category's
     * GLOBAL match (magnalister_ebay_variantmatching - the same row getAttributesFromDB reads),
     * and persists the merged matching once. GPSR aspects are included even when eBay marks them
     * non-Required because they are effectively mandatory compliance data (EU General Product
     * Safety Regulation) that merchants expect uploaded once matched; every OTHER optional aspect
     * keeps the pre-existing, more conservative behaviour (left to the merchant's own per-product
     * matching) so no attribute is ever auto-filled with a category-wide value the merchant hasn't
     * confirmed for that specific aspect. Reads the global match via the table instance only, so
     * it never instantiates the prepare controller (no construct()/redirect/stop, no API call) and
     * can never break the upload. Never overwrites an existing real Code, never writes an empty
     * Code. No-op (and no write) when nothing is missing or the global match has no usable entry.
     * See ticket #608085 / #611906.
     *
     * @param mixed $shopVariations decoded ShopVariation matching (array) or empty
     * @return array the (possibly healed) ShopVariation matching
     */
    protected function healMissingItemSpecifics($shopVariations) {
        try {
            if (!is_array($shopVariations)) {
                $shopVariations = array();
            }
            if (!($this->oProduct instanceof ML_Shop_Model_Product_Abstract)) {
                return $shopVariations;
            }
            $oDb = MLDatabase::getDbInstance();
            $sProductId = $this->oProduct->get('id');
            $sIdField = $this->getPrepareTableProductsIdField();
            // A product can have one row per eBay marketplace config (mpID, products_id is the
            // table's unique key) - always scope by mpID too, otherwise a shop with 2+ eBay
            // accounts could read/heal the wrong account's row.
            $iMpId = MLModule::gi()->getMarketPlaceId();
            $aRow = $oDb->fetchRow("
                SELECT PrimaryCategory, ShopVariationId
                FROM magnalister_ebay_prepare
                WHERE mpID = '" . $oDb->escape($iMpId) . "'
                  AND {$sIdField} = '" . $oDb->escape($sProductId) . "'
            ");
            if (empty($aRow) || empty($aRow['PrimaryCategory'])) {
                return $shopVariations;
            }

            // Global match for the category - pure DB read, no controller.
            $aGlobal = MLDatabase::getVariantMatchingTableInstance()->getMatchedVariations($aRow['PrimaryCategory']);
            if (!is_array($aGlobal) || empty($aGlobal)) {
                return $shopVariations;
            }

            $blChanged = false;
            foreach ($aGlobal as $sKey => $aEntry) {
                // An empty Code is dropped at upload anyway
                // (AttributesMatching::convertSingleProductMatchingToNameValue).
                if (!is_array($aEntry) || !isset($aEntry['Code']) || $aEntry['Code'] === '') {
                    continue;
                }
                // An entry stamped with another category carries THAT category's Required flag,
                // which is never re-checked here: trusting it restores an aspect this category
                // does not offer - uploaded on every listing, yet never shown in the preparation
                // form the merchant edits.
                if ($this->isForeignCategoryEntry($aEntry, $aRow['PrimaryCategory'])) {
                    continue;
                }
                // Restore if REQUIRED (original #608085 behaviour), or if this is a GPSR aspect
                // even though it is not Required. Every other optional aspect is left alone -
                // it may genuinely differ per product, not just be a race casualty.
                $blIsGpsr = (stripos($sKey, 'GPSR') === 0)
                    || (isset($aEntry['Code']) && stripos($aEntry['Code'], 'gpsr') !== false);
                if (empty($aEntry['Required']) && !$blIsGpsr) {
                    continue;
                }
                $blExistingHasCode = isset($shopVariations[$sKey]) && is_array($shopVariations[$sKey])
                    && isset($shopVariations[$sKey]['Code']) && $shopVariations[$sKey]['Code'] !== '';
                if (!$blExistingHasCode) {
                    $shopVariations[$sKey] = $aEntry;
                    $blChanged = true;
                }
            }

            if ($blChanged && !empty($aRow['ShopVariationId'])) {
                // magnalister_ebay_prepare_longtext is content-addressed: TextId is a sha256 of
                // its own JSON Value (see ML_Database_Model_Table_Prepare_Abstract::
                // saveLongTextFields()), and the SAME TextId is deliberately shared by many
                // unrelated products (batch edit assigns one TextId to a whole selection). Never
                // overwrite that shared row's Value in place - that would silently rewrite the
                // stored matching for every OTHER product still pointing at the old TextId, and
                // break the TextId==sha256(Value) invariant relied on elsewhere. Instead, give
                // the healed content its own TextId and repoint only THIS product's row at it.
                $sJsonValue = json_encode($shopVariations);
                $sNewTextId = hash('sha256', $sJsonValue);
                if ($sNewTextId !== $aRow['ShopVariationId']) {
                    $oLongText = MLDatabase::factory(MLModule::gi()->getMarketPlaceName() . '_preparelongtext');
                    $oLongText->set('TextId', $sNewTextId);
                    $oLongText->set('ReferenceFieldName', 'shopvariation');
                    if (!$oLongText->exists()) {
                        $oLongText->set('Value', $sJsonValue);
                        $oLongText->save();
                    }
                    $oDb->query("
                        UPDATE magnalister_ebay_prepare
                        SET ShopVariationId = '" . $oDb->escape($sNewTextId) . "'
                        WHERE mpID = '" . $oDb->escape($iMpId) . "'
                          AND {$sIdField} = '" . $oDb->escape($sProductId) . "'
                    ");
                }
                MLMessage::gi()->addDebug('eBay item specifics self-heal (#608085): product ' . $sProductId, json_encode(array_keys($shopVariations)));
            }
        } catch (Exception $oEx) {
            // never break the upload because of the heal attempt
            MLMessage::gi()->addDebug('eBay item specifics self-heal failed (#608085)', $oEx->getMessage());
        }
        return $shopVariations;
    }

    protected function fixShopVariationValues($shopVariations) {
        /* @var $attributesMatchingService ML_Modul_Helper_Model_Service_AttributesMatching */
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
        return $attributesMatchingService->mergeConvertedMatchingToNameValue(
                        $shopVariations, $this->oProduct, $this->oMasterProduct
        );
    }

    protected function oldItemSpecificsField(&$aField) {
        foreach (array(1 => 'primaryCategoryAttributes', 2 => 'secondaryCategoryAttributes') as $iKey => $sField) {
            $aCatField = $this->getField($sField, 'value');
            if (is_array($aCatField) && count($aCatField) > 0) {
                $aCatField = current($aCatField);
                if (isset($aCatField['specifics'])) {
                    $aField['value'][$iKey] = $aCatField['specifics'];
                }
            }
        }
    }
    
    protected function attributesField(&$aField) {
        foreach (array(1 => 'primaryCategoryAttributes', 2 => 'secondaryCategoryAttributes') as $iKey => $sField) {
            $aCatField = $this->getField($sField, 'value');
            if (is_array($aCatField) && count($aCatField) > 0){
                $aCatField = current($aCatField);
                if (isset($aCatField['attributes'])) {
                    $aField['value'][$iKey] = $aCatField['specifics'];
                }
            }
        }
    }
    
    protected function listingTypeField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, key(MLModule::gi()->getListingTypeValues()));
    }
    
    protected function listingDurationField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }
    
    protected function privateListingField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, false);
    }

    protected function autoPayField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, MLModule::gi()->getConfig('autopay'));
    }

    protected function bestOfferEnabledField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField, false);
    }
    
    protected function paymentMethodsField(&$aField) {
        if (!MLHelper::gi('model_form_type_sellerprofiles')->manipulateFieldForSellerProfile($aField, $this->getField('paymentSellerProfile'), 'Payment')) {
            $aField['value'] = $this->getFirstValue($aField, array());
        }
    }
    
    /**
     * compatibility between old config and new prepare
     * @param array $aField
     */
    protected function _shippingField (&$aField) {
        if (!MLHelper::gi('model_form_type_sellerprofiles')->manipulateShippingFieldForSellerProfile($aField, $this->getField('shippingSellerProfile'))) {
            $mValue = $this->getFirstValue($aField, array());
            $aField['value'] = is_array($mValue) ? array_values($mValue) : array();
        }
    }
    
    protected function shippingLocalField(&$aField) {
        $this->_shippingField($aField);
    }
    
    protected function shippingInternationalField(&$aField) {
        $this->_shippingField($aField);
    }
    
    protected function shippingLocalDiscountField(&$aField){
        $this->_shippingDiscountField($aField);
    }
    
    protected function shippingInternationalDiscountField(&$aField) {
        $this->_shippingDiscountField($aField);
    }
    
    protected function shippingLocalProfileField(&$aField) {
        $this->_shippingProfileField($aField, MLModule::gi()->getConfig('default.shippingprofile.international'));
    }
    
    protected function shippingInternationalProfileField(&$aField) {
        $this->_shippingProfileField($aField, MLModule::gi()->getConfig('default.shippingprofile.local'));
    }
    
    protected function _shippingProfileField(&$aField, $iDefault) {
        $aField['value'] = $this->getFirstValue($aField,$iDefault);
        MLHelper::gi('model_form_type_sellerprofiles')->manipulateShippingProfileFieldForSellerProfile($aField, $this->getField('shippingSellerProfile'));
    }
    
    protected function topPrimaryCategoryField(&$aField) {
        $this->_topCategoryField($aField);
    }
    
    protected function topSecondaryCategoryField(&$aField) {
        $this->_topCategoryField($aField);
    }
    
    protected function topStoreCategoryField(&$aField) {
        $this->_topCategoryField($aField);
    }
    
    protected function topStoreCategory2Field(&$aField) {
        $this->_topCategoryField($aField);
    }
    
    protected function _topCategoryField(&$aField) {
        $aField['value'] = $this->getField(substr($aField['name'], 3), 'value');
    }

    public $aAttributeMatchingMapping = array();
    protected function variationField(&$aField) {
        /* @var $attributesMatchingService ML_Modul_Helper_Model_Service_AttributesMatching */
        $attributesMatchingService = MLHelper::gi('Model_Service_AttributesMatching');
        $aRawShopVariation = $this->getField('RawShopVariation', 'value');
        $aConverted = array();
        foreach ($aRawShopVariation as $iKey => $variationDefinition) {
            $aConverted[$iKey] = $attributesMatchingService->convertSingleProductMatchingToNameValue(
                $this->getField('RawAttributesMatching', 'value'),
                $this->oProduct,
                array($variationDefinition['code'])
            );
        }
        $aField['value'] = $this->buildVariationSpecifics($aRawShopVariation, $aConverted, $this->getCurrentProductMasterId());
    }

    /**
     * Builds the eBay variation specifics from the shop variation options and their matched values.
     *
     * One shop option can be matched to several eBay aspects, e.g. a size "32/36" to "Width" = 32
     * and "Length" = 36. Every matched aspect becomes a variation specific. The first one takes the
     * option's own position; the others are appended after all options, because
     * AddItems::replaceVariationDimensionForPictures() reads Variation[$i] as the counterpart of
     * RawShopVariation[$i] and that pairing must not shift.
     *
     * The picture mapping (aAttributeMatchingMapping) holds one eBay name per shop option, so it
     * keeps the first matched aspect, as before.
     *
     * @param array $aRawShopVariation Shop variation options (name, code, value) of the variant
     * @param array $aConverted Per option: matched eBay aspect name => value, same keys as $aRawShopVariation
     * @param int|string $iProductId Master product id for the picture mapping
     * @return array List of array('name' => ..., 'value' => ...)
     */
    protected function buildVariationSpecifics($aRawShopVariation, $aConverted, $iProductId) {
        $aVariations = array();
        $aAdditional = array();
        foreach ($aRawShopVariation as $iKey => $variationDefinition) {
            $aMatched = (isset($aConverted[$iKey]) && is_array($aConverted[$iKey])) ? $aConverted[$iKey] : array();
            $aNames = array_keys($aMatched);
            $sName = current($aNames);
            if (empty($sName)) {
                $aVariations[] = array(
                    'name' => $variationDefinition['name'],
                    'value' => $variationDefinition['value'],
                );
                continue;
            }
            $sValue = $aMatched[$sName];
            $this->aAttributeMatchingMapping[$iProductId]['names'][$variationDefinition['name']] = $sName;
            $this->aAttributeMatchingMapping[$iProductId]['values'][$variationDefinition['value']] = $sValue;
            $aVariations[] = array(
                'name' => $sName,
                'value' => $sValue,
            );
            foreach (array_slice($aNames, 1) as $sAdditionalName) {
                $aAdditional[] = array(
                    'name' => $sAdditionalName,
                    'value' => $aMatched[$sAdditionalName],
                );
            }
        }

        // eBay rejects a variation with the same aspect twice: an aspect already set keeps its value
        $aUsedNames = array();
        foreach ($aVariations as $aVariation) {
            $aUsedNames[(string)$aVariation['name']] = true;
        }
        foreach ($aAdditional as $aVariation) {
            if (!isset($aUsedNames[(string)$aVariation['name']])) {
                $aUsedNames[(string)$aVariation['name']] = true;
                $aVariations[] = $aVariation;
            }
        }

        return $aVariations;
    }

    /**
     * eBay allows at most this many variation specific names per listing.
     */
    const MAX_VARIATION_SPECIFICS = 5;

    /**
     * Makes the additional aspects from buildVariationSpecifics() the same on all variants of one item.
     *
     * buildVariationSpecifics() runs per variant. An additional aspect is only there when that variant's
     * option value is matched for it: "32/36" can give Width + Length, while "M" gives only Width.
     * eBay needs the same variation specific names on every variant and rejects the whole item otherwise,
     * so an additional aspect is kept only when every variant has it.
     * eBay also allows at most MAX_VARIATION_SPECIFICS names, so additional aspects beyond that are dropped.
     *
     * The first aspect per shop option (Variation[$i] for RawShopVariation[$i]) is never touched, so the
     * result for items without additional aspects stays as before.
     * Variants with a 'notmatch' value are removed before aligning, so dropping an additional
     * aspect cannot erase their exclusion marker and let them reach the upload.
     *
     * @param array $aVariations Prepared variants, each with 'Variation' and 'RawShopVariation'
     * @return array Remaining variants, reindexed and with aligned additional aspects
     */
    public function alignAdditionalVariationSpecifics(array $aVariations) {
        $aCommonNames = null;
        $iMaxOptions = 0;
        foreach ($aVariations as $iVariant => $aVariant) {
            if (!isset($aVariant['Variation']) || !is_array($aVariant['Variation'])) {
                continue;
            }
            foreach ($aVariant['Variation'] as $aSpecific) {
                if (isset($aSpecific['value']) && $aSpecific['value'] === 'notmatch') {
                    unset($aVariations[$iVariant]);
                    continue 2;
                }
            }
            $iOptions = $this->countVariationOptions($aVariant);
            $iMaxOptions = max($iMaxOptions, $iOptions);
            $aNames = array();
            foreach (array_slice($aVariant['Variation'], $iOptions) as $aSpecific) {
                $aNames[] = (string)$aSpecific['name'];
            }
            $aCommonNames = $aCommonNames === null ? $aNames : array_values(array_intersect($aCommonNames, $aNames));
        }
        $aVariations = array_values($aVariations);
        if ($aCommonNames === null) {
            return $aVariations;
        }
        $aKeepNames = array_flip(array_slice($aCommonNames, 0, max(0, self::MAX_VARIATION_SPECIFICS - $iMaxOptions)));

        foreach ($aVariations as &$aVariant) {
            if (!isset($aVariant['Variation']) || !is_array($aVariant['Variation'])) {
                continue;
            }
            $iOptions = $this->countVariationOptions($aVariant);
            $aSpecifics = array_slice($aVariant['Variation'], 0, $iOptions);
            foreach (array_slice($aVariant['Variation'], $iOptions) as $aSpecific) {
                if (isset($aKeepNames[(string)$aSpecific['name']])) {
                    $aSpecifics[] = $aSpecific;
                }
            }
            $aVariant['Variation'] = $aSpecifics;
        }
        unset($aVariant);

        return $aVariations;
    }

    /**
     * Number of shop options of a prepared variant = number of first aspects in its 'Variation'.
     */
    protected function countVariationOptions(array $aVariant) {
        if (isset($aVariant['RawShopVariation']) && is_array($aVariant['RawShopVariation'])) {
            return count($aVariant['RawShopVariation']);
        }
        // without the shop options, all specifics count as first aspects and nothing is dropped
        return count($aVariant['Variation']);
    }

    protected function getCurrentProductMasterId(){
        $iProductId = 0;
        if(is_object($this->oProduct)){
            $iProductId = $this->oProduct->get('parentid');
            if((int)$iProductId === 0){
                $iProductId = $this->oProduct->get('id');
            }
        } else if(is_object($this->oMasterProduct)){
            $iProductId = $this->oMasterProduct->get('id');
        }
        return $iProductId;
    }
    
    protected function paymentInstructionsField(&$aField) {
        $aField['value'] = MLModule::gi()->getConfig('paymentinstructions');
    }
    
    protected function returnPolicyField(&$aField) {
        $aReturnPolicy = array();
        $aReturnPolicy['ReturnsAcceptedOption'] = MLModule::gi()->getConfig('returnpolicy.returnsaccepted');
        if (!isset($aReturnPolicy['ReturnsAcceptedOption']) || empty($aReturnPolicy['ReturnsAcceptedOption'])) {
            $aReturnPolicy['ReturnsAcceptedOption'] = 'ReturnsAccepted';
        }
        $aReturnPolicy['ReturnsWithinOption'] = MLModule::gi()->getConfig('returnpolicy.returnswithin');
        if (empty($aReturnPolicy['ReturnsWithinOption'])) {
            unset($aReturnPolicy['ReturnsWithinOption']);
        }
        $aReturnPolicy['ShippingCostPaidByOption'] = MLModule::gi()->getConfig('returnpolicy.shippingcostpaidby');
        if (empty($aReturnPolicy['ShippingCostPaidByOption'])){
            unset($aReturnPolicy['ShippingCostPaidByOption']);
        }
        $aReturnPolicy['WarrantyDurationOption'] = MLModule::gi()->getConfig('returnpolicy.warrantyduration');
        if (empty($aReturnPolicy['WarrantyDurationOption'])) {
            $aReturnPolicy['WarrantyDurationOption'] = 'none';
        }
        $aReturnPolicy['Description'] = MLModule::gi()->getConfig('returnpolicy.description');
        if (empty($aReturnPolicy['Description'])) {
            unset($aReturnPolicy['Description']);
        }
        $aField['value'] = $aReturnPolicy ;
    }
    
    /**
     *
     * @todo make config, table etc like $sKey... after improve config-form
     */
    protected function shippingDetailsField(&$aField) {
        foreach(array(
            'ShippingServiceOptions'                    => 'shippingLocal',
            'InternationalShippingServiceOption'        => 'shippingInternational',
            'ShippingDiscountProfileID'                 => 'shippingLocalProfile',
            'PromotionalShippingDiscount'               => 'shippingLocalDiscount',
            'InternationalShippingDiscountProfileID'    => 'shippingInternationalProfile',
            'InternationalPromotionalShippingDiscount'  => 'shippingInternationalDiscount',
        ) as $sKey => $sField) {
            if ($this->optionalIsActive($sField) && $this->getField($sField,'value') !== null) {
                $mValue = $this->getField($sField, 'value');
                $aField['value'][$sKey] = $mValue;
            }
        }
        if (isset($aField['value']['ShippingDiscountProfileID']) && isset($aField['value']['ShippingServiceOptions'])) {
            foreach ($aField['value']['ShippingServiceOptions'] as &$aService) {
                $aService['ShippingServiceAdditionalCost'] = MLModule::gi()->getShippingDiscountProfiles($aField['value']['ShippingDiscountProfileID']);
            }
        }
        if (isset($aField['value']['InternationalShippingDiscountProfileID'])) {
            foreach ($aField['value']['InternationalShippingServiceOption'] as &$aService) {
                $aService['ShippingServiceAdditionalCost'] = MLModule::gi()->getShippingDiscountProfiles($aField['value']['InternationalShippingDiscountProfileID']);
            }
        }
        // RateTableDetails: possibly switchable-off by config in the future
        $aField['value']['UseRateTables'] = 'true';
    }
    public function basePriceField(&$aField) {
        $aField['value'] = $this->oProduct->getBasePrice();
    }
    
    public function mpnField(&$aField) {
        $aField['value'] = $this->oProduct->getManufacturerPartNumber();
    }
    
    public function eanField(&$aField) {
        $aField['value'] = $this->oProduct->getEAN();
    }
    
    public function brandField(&$aField) {
        $aField['value'] = $this->oProduct->getModulField('productfield.brand');
    }
    public function tecDocKTypeField(&$aField) {
        $aField['value'] = $this->oProduct->getModulField('productfield.tecdocktype', false, true);
    }
    public function tecDocKTypeConstraintsField(&$aField) {
        $aField['value'] = $this->oProduct->getModulField('productfield.tecdocktypeconstraints', false, true);
    }
    /**
     * in version 3 we always calculate baseprice in Plugin , because each shopsystem(e.g. Shopware and Prestashop) has different style to show baseprice
     * @param array $aField
     */
    public function doCalculateBasePriceForVariantsField(&$aField) {
        $aField['value'] = 'false';
    }


    protected function restrictedToBusinessField(&$aField) {
        if (MLModule::gi()->getConfig('restrictedtobusiness')) {
            $aField['value'] = true;
        }
    }
    
    public function isVariationBasePriceDifferent($aVariations){
        $aVariationBasePrice = array();
        foreach ($aVariations as $aVariation) {
            $aVariationBasePrice[$aVariation['ShortBasePriceString']] = true;
            
        }                                
        return count($aVariationBasePrice) > 1; //not all have same baseprice
    }
    
    public function haveVariationBasePrice($aVariations){
        $iVariationMaxCount = 0;
        $aVariationBasePrice = array();
        foreach ($aVariations as $aVariation) {
            if (!in_array($aVariation['ShortBasePriceString'], $aVariationBasePrice)) {
                $aVariationBasePrice[] = $aVariation['ShortBasePriceString'];
            }
            // count shop options, not specifics: additional aspects of one option are no extra dimension
            $iVariationMaxCount = max($iVariationMaxCount, $this->countVariationOptions($aVariation));
        }
        return (
            $iVariationMaxCount < 2 //one-dimension
            && count($aVariationBasePrice) > 1 //not all have same baseprice
        ) ;
    }

    public function manageVariationBasePrice(&$aVariation , $sIsMasterBasePrice){
        // the base price belongs to the shop option values, not to additional aspects (e.g. Length "36")
        $iOptions = $this->countVariationOptions($aVariation);
        $iIndex = 0;
        foreach ($aVariation['Variation'] as &$aVariationData) {
            if ($sIsMasterBasePrice || $iIndex++ >= $iOptions) { // no Baseprice, just cut end of string
                $aVariationData['value'] = $this->basePriceReplace($aVariationData['value'], $aVariation, 65);
            } else {
                $aVariationData['value'] = $this->basePriceReplace($aVariationData['value'].' #BASEPRICE#', $aVariation, 65);
            }
            unset($aVariation['ShortBasePriceString']);
        }
    }

    /**
     * Whether a variation value already names the base price quantity. Spaces and the decimal
     * separator are ignored ("500g Klar" names "500 g", "0,5 kg" names "0.5 kg"), and a number
     * must not continue a longer one ("2500g" does not name "500 g").
     *
     * @param string $sValue variation value
     * @param string $sQuantity quantity part of the base price string, e.g. "500 g"
     * @return bool
     */
    public function valueContainsBasePriceQuantity($sValue, $sQuantity) {
        $aSearch = array(' ', "\xC2\xA0", ',');
        $aReplace = array('', '', '.');
        $sValue = strtolower(str_replace($aSearch, $aReplace, (string)$sValue));
        $sQuantity = strtolower(str_replace($aSearch, $aReplace, (string)$sQuantity));
        if ($sQuantity === '') {
            return false;
        }
        return preg_match('/(?<![0-9.])'.preg_quote($sQuantity, '/').'/', $sValue) === 1;
    }

    /**
     * cuts title, but rescue #BASPRICE#
     * @param string $mValue
     * @param array $aData
     * @return string
     */
    public function basePriceReplace($mValue, $aData, $iMaxChars = 80) {
        if (isset($aData['ShortBasePriceString'])) {
            $sBasePriceString = $aData['ShortBasePriceString'];
        } elseif (isset($aData['BasePriceString'])) {
            $sBasePriceString = $aData['BasePriceString'];
        } else {
            $sBasePriceString = '';
        }
        if(!is_array($mValue)) {//ebay multiple value attribute don't need to be checked
            $iBasePriceLength = strlen($sBasePriceString);
            $iBasePricePos = strpos($mValue, '#BASEPRICE#');
            // omit double strings (like '5 kg 5 kg (1 EUR / kg)' or '500g Klar 500 g (...)')
            if (!empty($sBasePriceString)) {
                $iBracketPos = strpos($sBasePriceString, '(');
                $sBasePriceQuantity = $iBracketPos === false ? '' : trim(substr($sBasePriceString, 0, $iBracketPos));
                if (!empty($sBasePriceQuantity)
                    && $this->valueContainsBasePriceQuantity($mValue, $sBasePriceQuantity)) {
                    $sBasePriceString = trim(substr($sBasePriceString, $iBracketPos));
                }
            }
            if (
                $iBasePricePos !== false //have #BASEPRICE#
                && strlen($sBasePriceString) != 0 // Baseprice exists
                && $iBasePricePos + 1 + $iBasePriceLength > $iMaxChars // baseprice is out of string
            ) {
                $mValue = str_replace('#BASEPRICE#', '', $mValue);//remove #BASEPRICE#
                if (function_exists('mb_substr')) {
                    $mValue = mb_substr($mValue, 0, $iMaxChars - $iBasePriceLength, 'UTF-8') . '#BASEPRICE#';// short string and add #BASEPRICE# to the end
                } else {
                    $mValue = substr($mValue, 0, $iMaxChars - $iBasePriceLength) . '#BASEPRICE#';// short string and add #BASEPRICE# to the end
                }
            }
            $mValue = str_replace('#BASEPRICE#', $sBasePriceString, $mValue);
            if (function_exists('mb_substr')) {
                $mValue = mb_substr($mValue, 0, $iMaxChars, 'UTF-8');
            } else {
                $mValue = substr($mValue, 0, $iMaxChars);
            }
        }
        return $mValue;
    }
    
    public function sellerProfilesField(&$aField) {
        $aField['value'] = array(
            'Payment' => $this->getField('paymentSellerProfile', 'value'),
            'Shipping' => $this->getField('shippingSellerProfile', 'value'),
            'Return' => $this->getField('returnSellerProfile', 'value'),
        );
    }
    
    public function paymentSellerProfileField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        MLHelper::gi('model_form_type_sellerprofiles')->sellerProfileField($aField, 'payment');
    }
    
    public function returnSellerProfileField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        MLHelper::gi('model_form_type_sellerprofiles')->sellerProfileField($aField, 'return');
    }

    public function shippingSellerProfileField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
        MLHelper::gi('model_form_type_sellerprofiles')->sellerProfileField($aField, 'shipping');
    }
    
    public function shippingLocalContainerField(&$aField) {
        MLHelper::gi('model_form_type_sellerprofiles')->manipulateFieldForSellerProfile($aField, $this->getField('shippingSellerProfile'), 'Shipping');
    }
    
    public function shippingInternationalContainerField(&$aField) {
        MLHelper::gi('model_form_type_sellerprofiles')->manipulateFieldForSellerProfile($aField, $this->getField('shippingSellerProfile'), 'Shipping');
    }

    protected function _shippingDiscountField(&$aField) {
        if (!MLHelper::gi('model_form_type_sellerprofiles')->manipulateFieldForSellerProfile($aField, $this->getField('shippingSellerProfile'), 'Shipping')) {
            $aField['value'] = $this->getFirstValue($aField);
        }
        MLHelper::gi('model_form_type_sellerprofiles')->manipulateFieldForSellerProfile($aField, $this->getField('shippingSellerProfile'), 'Shipping');
    }

    protected function ePIDField(&$aField) {
        $aField['value'] = $this->getFirstValue($aField);
    }

    protected function weightField(&$aField) {
        $aField['value'] = $this->oProduct->getWeight();
    }

    protected function replacePlaceholder($sText) {
        $aReplace = $this->oProduct->getReplaceProperty();
        $aReplace['#PRICE#'] = html_entity_decode(MLPrice::factory()->format($this->getField('StartPrice', 'value'), MLModule::gi()->getConfig('currency')), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');

        // The description editor stores special characters as HTML entities
        // (e.g. #PROPERTY_Größe# becomes #PROPERTY_Gr&ouml;&szlig;e# in the template),
        // while the replace keys come from the shop as raw UTF-8. Add an entity-encoded
        // alias for every key so both spellings are replaced.
        foreach ($aReplace as $sKey => $sVal) {
            $sEncodedKey = htmlentities($sKey, ENT_QUOTES, 'UTF-8');
            if ($sEncodedKey !== $sKey && !isset($aReplace[$sEncodedKey])) {
                $aReplace[$sEncodedKey] = $sVal;
            }
        }

        $this->replacePlaceholderWithModifier($sText, $aReplace);
        $sText = str_replace(array_keys($aReplace), array_values($aReplace), $sText);

        $iSize = $this->getImageSize();
        //images
        $aImages = $this->oProduct->getImages();
        $iImageIndex = 1;
        foreach ($aImages as $sPath){

            try {
                $aImage = MLImage::gi()->resizeImage($sPath, 'products', $iSize, $iSize);
                $sText = preg_replace( '/(url|URL)(\s*)(\()([\'"]{0,1})#PICTURE'.$iImageIndex.'#([\'"]{0,1})(\))/', '\1\2\3\4'.$aImage['url'].'\5\6', $sText);
                $sText = preg_replace( '/(src|SRC|href|HREF|rev|REV)(\s*=\s*)(\'|")(#PICTURE'.$iImageIndex.'#)/', '\1\2\3'.$aImage['url'], $sText);
                $sText = str_replace('#PICTURE'.$iImageIndex.'#', "<img src=\"".$aImage['url']."\" style=\"border:0;\" alt=\"\" title=\"\" />", $sText);
                $iImageIndex ++;
            }catch(Exception $oEx){
                // see pictureUrlField(): log why the image is skipped
                $this->addSkippedImageDebug($oEx, $sPath);
            }
        }
        // delete not replaced #PICTUREx#
        $sText = preg_replace('/<[^<]*(src|SRC|href|HREF|rev|REV)\s*=\s*(\'|")#PICTURE\d+#(\'|")[^>]*\/*>/', '', $sText);
        $sText = preg_replace('/#PICTURE\d+#/','', $sText);
        // delete empty images
        $sText = preg_replace('/<img[^>]*src=(""|\'\')[^>]*>/i', '', $sText);
        foreach ($this->oProduct->getReplacePropertyKeys() as $key) {
            $pattern = '/#'.$key.'[^#]*?#/';
            $sText = preg_replace($pattern, '', $sText);
        }
        return $sText;

    }
}
