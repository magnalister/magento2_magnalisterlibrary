<?php
/**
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
 * $Id$
 *
 * (c) 2010 - 2014 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
if (!class_exists('ML', false))
    throw new Exception();
ob_start();
/** @var $this ML_Tools_Controller_Main_Tools_Products_Image */
?>
<table style="width:100%;" class="attributesTable">
    <tr>
        <td style="width:50%" id="ajax_register_products_button">
            <form class="global-ajax ml-js-noBlockUi" method="POST" action="<?php echo $this->getCurrentUrl(array('method' => 'createImage')); ?>">
                <table> 
                    <tr>
                        <td>SKU</td>
                        <td><input type="text" value="<?php echo $this->getSku(); ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('sku') ?>"></td>
                        <td>if sku is set, it will create image for only this Product, otherwise it create image for all products</td>
                    </tr>
                    <tr>
                        <td>
                            Start Page</td>
                        <td><input type="text" value="<?php echo $this->getPage(); ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('page') ?>"> </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Marketplace</td>
                        <td>
                            <select name="<?php echo MLHttp::gi()->parseFormFieldName('marketplaceId') ?>">

                                <?php
                                $aTabIdents = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.tabident')->get('value');
                                foreach (MLHelper::gi('Marketplace')->magnaGetInvolvedMarketplaces() as $sMarketPlace) {
                                    foreach (MLHelper::gi('Marketplace')->magnaGetInvolvedMPIDs($sMarketPlace) as $iMarketPlace) {
                                        ?>
                                        <option value="<?php echo $iMarketPlace ?>" <?php echo $this->getRequestedMpid() == $iMarketPlace ? ' selected=selected ' : '' ?>>
                                            <?php echo $sMarketPlace . ' (' . (isset($aTabIdents[$iMarketPlace]) && $aTabIdents[$iMarketPlace] != '' ? $aTabIdents[$iMarketPlace] . ' - ' : '') . $iMarketPlace . ')'; ?>
                                        </option>
                                        <?php
                                    }
                                }
                                ?>
                            </select>
                        </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Product per request</td>
                        <td><select name="<?php echo MLHttp::gi()->parseFormFieldName('chunksize') ?>" class="ml-js-noBlockUi" >
                                <?php foreach (array(1, 2, 5, 10, 25, 50, 75, 100) as $i) { ?>
                                    <option<?php echo $i == $this->getChunksPerPage() ? ' selected="selected"' : ''; ?> value="<?php echo $i ?>"><?php echo $i ?> per page</option>
                                <?php } ?>
                            </select></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>
                            Type of Image</td>
                        <td><input type="text" value="products" name="<?php echo MLHttp::gi()->parseFormFieldName('imagetype') ?>"> </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Size of Image</td>
                        <td><input type="text" value="<?php echo $this->getSizeValue() ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('imagesizes') ?>"></td>
                        <td> <div>separate sizes by "," and separate width and height by "_" (e.g. 420_800,500)</div></td>
                    </tr>
                    <tr>
                        <td>Force Regenerate</td>
                        <td><input type="checkbox" value="true" name="<?php echo MLHttp::gi()->parseFormFieldName('forceregenerate') ?>" <?php echo $this->getForceRegenerate() ? 'checked="checked"' : ''; ?>></td>
                        <td><div>Delete existing images from database and regenerate all images (even if they already exist)</div></td>
                    </tr>
                    <tr>
                        <td></td>
                        <td><button type="submit" class="mlbtn ml-js-noBlockUi">Create all product images path.</button></td>
                        <td></td>
                    </tr>
                </table>
            </form>
        </td>
        <td>
            <div id="ajax_register_products" class="progressBarContainer">
                <div class="progressBar" style="width: <?php echo $this->getPercent(); ?>%;">
                    <span class="progressDebug">
                        <?php echo $this->getInfo(); ?>
                    </span>
                </div>
                <div class="progressPercent">
                    <?php echo $this->getPercent(); ?>%
                </div>
            </div> 
            <div id="ajax_register_products_image_list" style="max-height: 400px; overflow-y: auto;">
                <?php
                $aInfo = $this->getCreatedImage();
                if (!empty($aInfo) && is_array($aInfo)) {
                    foreach ($aInfo as $sSku => $aImages) {
                        echo '<div style="margin-bottom: 15px; border: 1px solid #ddd; padding: 10px;">';
                        echo '<h4 style="margin: 0 0 10px 0; color: #333; border-bottom: 1px solid #eee; padding-bottom: 5px;">SKU: <strong>' . htmlspecialchars($sSku) . '</strong></h4>';
                        echo '<table style="width: 100%; border-collapse: collapse; font-size: 12px;">';
                        echo '<tr style="background: #f5f5f5;"><th style="padding: 5px; text-align: left; border: 1px solid #ddd;">Size</th><th style="padding: 5px; text-align: left; border: 1px solid #ddd;">URL</th><th style="padding: 5px; text-align: center; border: 1px solid #ddd;">Time</th><th style="padding: 5px; text-align: center; border: 1px solid #ddd;">Preview</th><th>URL only</th></tr>';
                        foreach ($aImages as $aImage) {
                            if (is_array($aImage) && isset($aImage['url'])) {
                                $sSize = (isset($aImage['width']) ? $aImage['width'] : '?') . 'x' . (isset($aImage['height']) ? $aImage['height'] : '?');
                                $sTime = isset($aImage['execution_time_ms']) ? $aImage['execution_time_ms'] : '-';
                                echo '<tr>';
                                echo '<td style="padding: 5px; border: 1px solid #ddd; white-space: nowrap;">' . htmlspecialchars($sSize) . '</td>';
                                echo '<td style="padding: 5px; border: 1px solid #ddd; word-break: break-all; max-width: 300px;"><a href="' . htmlspecialchars($aImage['url']) . '" target="_blank" style="color: #0066cc;">' . htmlspecialchars(basename($aImage['url'])) . '</a></td>';
                                echo '<td style="padding: 5px; border: 1px solid #ddd; text-align: center; white-space: nowrap;">' . htmlspecialchars($sTime) . '</td>';
                                echo '<td style="padding: 5px; border: 1px solid #ddd; text-align: center;"><img src="' . htmlspecialchars($aImage['url']) . '" style="max-width: 50px; max-height: 50px;" /></td>';
                                echo '<td style="padding: 5px; border: 1px solid #ddd; text-align: center;">' . htmlspecialchars($aImage['onlyurl']) . '</td>';
                                echo '</tr>';
                            } elseif (is_string($aImage)) {
                                echo '<tr><td colspan="4" style="padding: 5px; border: 1px solid #ddd; color: #c00;">' . htmlspecialchars($aImage) . '</td></tr>';
                            }
                        }
                        echo '</table>';
                        echo '</div>';
                    }
                } elseif (!empty($aInfo)) {
                    echo '<pre>' . print_r($aInfo, true) . '</pre>';
                }
                ?>
            </div>
        </td>
    </tr>
</table>
<?php
$sOut = ob_get_contents();
ob_end_clean();
if (MLHttp::gi()->isAjax()) {
    MLSetting::gi()->add('aAjaxPlugin', array('dom' => array('#ml-createImage' => $sOut)));
} else {
    ?>
    <div id="ml-createImage">
    <?php echo $sOut; ?>
    </div>
    <?php
}