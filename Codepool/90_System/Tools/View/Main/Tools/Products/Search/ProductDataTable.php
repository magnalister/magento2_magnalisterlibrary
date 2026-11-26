<?php
/**
 * ProductDataTable.php - Product data display table using $renderArrayAsSection.
 *
 * Expected from parent scope:
 *   $this                  - ML_Shopify_Controller_Main_Tools_Products_Search
 *   $renderArrayAsSection  - Closure from ArraySection.php
 */
?>

    <table class="attributesTable">
        <thead>
        <tr>
            <th>Product data to send to Marketplace<sup>from <?php echo get_class(MLProduct::factory()) ?></sup></th>
            <th><span>Master Product functions</span><sup>from <?php echo get_class(MLProduct::factory()) ?></sup></th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <?php
                if (($oProduct = $this->getProduct(false)) !== null) {
                    $aDataToSendToMarketplace = array();
                    if ($oProduct->exists()) {
                        /* @var  $oProduct ML_Shop_Model_Product_Abstract */
                        $aDataToSendToMarketplace = $this->getVariantProductFieldAndMethods($oProduct);
                        $aDataToSendToMarketplace = $this->getVariantProductModuleDependentFieldAndMethods($oProduct, $aDataToSendToMarketplace);
                        if (method_exists(MLFormHelper::getShopInstance(), 'getProductFreeTextFieldsAttributes') && method_exists($oProduct, 'getAttributeValue')) {
                            $aDataToSendToMarketplace['Attributes'] = array();
                            foreach (MLFormHelper::getShopInstance()->getProductFreeTextFieldsAttributes() as $sKey => $sLabel) {
                                $aDataToSendToMarketplace['Attributes'][$sLabel] = $oProduct->getProductField($sKey);
                            }
                        }
                    }
                    $renderArrayAsSection('Variant Product Data for Marketplace', $aDataToSendToMarketplace, false);
                }
                ?>
            </td>
            <td>
                <?php
                try {
                    if (($oProduct = $this->getProduct(true)) !== null) {
                        $aDataToSendToMarketplace = array();
                        if ($oProduct->exists()) {
                            /* @var  $oProduct ML_Shop_Model_Product_Abstract */
                            try {
                                $aDataToSendToMarketplace = $this->getMasterProductModuleDependentFieldAndMethods($oProduct, $aDataToSendToMarketplace);
                            } catch (Exception $oExc) {
                                // ignore
                            }
                            $aDataToSendToMarketplace += $this->getMasterProductFieldAndMethods($oProduct);
                        }
                        $renderArrayAsSection('Master Product Data for Marketplace', $aDataToSendToMarketplace, false);
                    }
                } catch (\Exception $ex) {
                    MLMessage::gi()->addDebug($ex);
                }
                ?>
            </td>
        </tr>
        </tbody>
        <thead>
        <tr>
            <th>Found master product (From "magnalister_products" table)</th>
            <th><sup>Variants of found master product (From "magnalister_products" table)</sup></th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <?php
                if (($oProduct = $this->getProduct(true)) !== null) {
                    $aData = $oProduct->getAllData();
                    if ($oProduct->exists()) {
                        if (count($aData) > 1) {
                            $aData['methods'][get_class($oProduct) . '::getTax(4)'] = $oProduct->getTax();
                        }
                        $aData['methods'][get_class($oProduct) . '::getBasePriceString(20)'] = $oProduct->getBasePriceString(20);
                        $aData['methods'][get_class($oProduct) . '::getImages()'] = $oProduct->getImages();
                    }
                    $renderArrayAsSection('Master Product from DB', $aData, false);
                }
                ?>
            </td>
            <td>
                <?php
                if ($oProduct instanceof ML_Shop_Model_Product_Abstract) {
                    try {
                        foreach ($oProduct->getVariants() as $oVariant) {
                            $aVarData = $oVariant->data();
                            $sVarSku = isset($aVarData['ProductsSku']) ? $aVarData['ProductsSku'] : 'Variant';
                            $renderArrayAsSection('Variant: ' . $sVarSku, $aVarData, false);
                        }
                    } catch (Exception $oEx) {
                        echo '<div class="ml-diff-nodata">' . htmlspecialchars($oEx->getMessage()) . '</div>';
                    }
                }
                ?>
            </td>
        </tr>
        </tbody>
        <thead>
        <tr>
            <th>Found variant (From "magnalister_products" table)</th>
            <th><sup>Master product of found variant (From "magnalister_products" table)</sup></th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <?php
                if (($oProduct = $this->getProduct(false)) !== null) {
                    $aData = $oProduct->data();
                    $renderArrayAsSection('Found Variant from DB', $aData, false);
                }
                ?>
            </td>
            <td>
                <?php
                if ($oProduct instanceof ML_Shop_Model_Product_Abstract) {
                    try {
                        $aParentData = $oProduct->getParent()->getAllData();
                        $renderArrayAsSection('Parent of Found Variant', $aParentData, false);
                    } catch (Exception $oEx) {
                        echo '<div class="ml-diff-nodata">' . htmlspecialchars($oEx->getMessage()) . '</div>';
                    }
                }
                ?>
            </td>
        </tr>
        </tbody>
    </table>
