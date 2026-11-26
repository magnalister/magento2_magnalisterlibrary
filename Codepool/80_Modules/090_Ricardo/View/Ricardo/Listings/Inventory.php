<?php if (!class_exists('ML', false))
    throw new Exception();

MLSetting::gi()->add('aCss', array('magnalister.productlist.css?%s'), true);
/* @var $this   ML_Listings_Controller_Listings_Inventory */
ob_start();
?>
<form action="<?php echo $this->getCurrentUrl() ?>" method="post" class="ml-plist ml-js-plist">
    <div>
        <?php
        foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) {
            ?><input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>" /><?php
        }

        if (isset($this->aPostGet['sorting'])) { ?>
            <input type="hidden" name="ml[sorting]" value="<?php echo $this->aPostGet['sorting'] ?>"/>
            <?php
        }
        ?>
    </div>
    <?php
    $this->initAction();
    $this->prepareData();
    $this->includeView('widget_listings_misc_filter');
    $this->includeView('widget_listings_misc_pagination'); ?>
    <table class="datagrid ml-plist-old-fix">
        <thead>
        <tr>
            <td class="nowrap" style="width: 5px;">
                <input type="checkbox" id="selectAll"/><label for="selectAll"><?php echo $this->__('ML_LABEL_CHOICE') ?></label>
                </td>
                <?php foreach ($this->getFields() as $aFiled) { ?>            
                    <td>
                        <div class="ml-ricardo-inventory-th">
                            <div>
                                <?php
                                echo $aFiled['Label'];
                                if (isset($aFiled['Sorter']) && $aFiled['Sorter'] != null) {
                                ?>
                            </div>
                            <div style="width: 42px;">
                                <input class="noButton ml-right arrowAsc" type="submit" value="<?php echo $aFiled['Sorter'] ?>-asc" title="<?php echo $this->__('Productlist_Header_sSortAsc') ?>"  name="<?php echo MLHttp::gi()->parseFormFieldName('sorting'); ?>" />
                                <input class="noButton ml-right arrowDesc" type="submit" value="<?php echo $aFiled['Sorter'] ?>-desc" title="<?php echo $this->__('Productlist_Header_sSortDesc') ?>"  name="<?php echo MLHttp::gi()->parseFormFieldName('sorting'); ?>" />
                                <?php } ?>
                            </div>

                        </div>

                    </td>
                <?php } ?>
            </tr>
        </thead>
        <tbody>
            <?php
            if (empty($this->aData)) {
                ?>
                <tr>
                    <td colspan="<?php echo count($this->getFields()) + 1; ?>">
                        <?php echo $this->__($this->getEmptyDataLabel()) ?>
                    </td>
                </tr>
                <?php
            } else {
                $oddEven = false;
                $sInfoIconUrl = MLHttp::gi()->getResourceUrl('images/info_tooltip.png');
                $sForeignArticleTooltip = MLI18n::gi()->get('Productlist_Inventory_sForeignArticleTooltip');
                $sForeignArticleTooltip = htmlspecialchars($sForeignArticleTooltip, ENT_QUOTES);
                $blShopDataByAjax = $this->isShopDataLoadedByAjax();
                foreach (array_values($this->aData) as $iRowNumber => $item) {
                    $sDetails = htmlspecialchars(str_replace('"', '\\"', serialize(array(
                        'SKU' => $item['SKU'],
                        'Price' => $item['Price'],
                        'Currency' => isset($item['Currency']) ? $item['Currency'] : '',
                    ))));
                    $aShopDataItem = $blShopDataByAjax ? $this->getCachedShopDataItem($item) : null;
                    if ($blShopDataByAjax) {
                        // from the cache, otherwise set by the ajax response
                        $blFound = $aShopDataItem === null || !empty($aShopDataItem['found']);
                    } else {
                        $blFound = MLProduct::factory()->getByMarketplaceSKU($item['SKU'])->exists();
                        if (!$blFound) {
                            $blFound = MLProduct::factory()->getByMarketplaceSKU($item['SKU'], true)->exists();
                        }
                    }
                    $addStyle = !$blFound
                        || ($item['BidCount'] > 0 && $item['BuyingMode'] === 'auction')
                        ? 'style="color:#e31e1c;"'
                        : '';
                    ?>
                    <tr <?php echo $addStyle ?><?php echo ($blShopDataByAjax && $aShopDataItem === null) ? ' class="ml-js-inventory-shopdata-row" data-ml-row="'.$iRowNumber.'"' : '' ?>>
                        <td>
                            <input type="checkbox" name="<?php echo MLHttp::gi()->parseFormFieldName('SKUs[]') ?>" value="<?php echo $item['SKU'] ?>">
                            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName("details[{$item['SKU']}]") ?>" value="<?php echo $sDetails ?>">
                            <?php if (!$blFound || $blShopDataByAjax) { ?>
                                <span class="ml-info-tooltip ml-js-inventory-foreign"<?php echo $blFound ? ' style="display:none;"' : '' ?>>
                                    <img src="<?php echo $sInfoIconUrl ?>" />
                                    <span class="ml-info-tooltip-text"><?php echo $sForeignArticleTooltip ?></span>
                                </span>
                            <?php } ?>
                        </td>
                        <?php
                        foreach ($this->getFields() as $sFieldKey => $aField) {
                            if ($blShopDataByAjax && !empty($aField['ShopData'])) {
                                echo $this->getShopDataCell($sFieldKey, $aField, $item, $aShopDataItem);
                            } elseif ($aField['Field'] != null) {?>
                                <td><?php
                                if (array_key_exists($aField['Field'], $item)) { 
                                    echo $item[$aField['Field']] ;
                                }?></td>
                                <?php
                            } else {
                                echo call_user_func(array($this, $aField['Getter']), $item);
                            }
                        }
                        ?>
                    </tr>
                    <?php
                }
            }
            ?>
        </tbody>
    </table>
    <?php $this->includeView('widget_listings_misc_action'); ?>

    <script type="text/javascript">/*<![CDATA[*/
        jqml(document).ready(function() {
            jqml('#selectAll').click(function() {
                var state = jqml(this).prop('checked');
                jqml('.ml-js-plist input[type="checkbox"]:not([disabled])').each(function() {
                    jqml(this).prop('checked', state);
                });
            });
        });
        /*]]>*/</script>
        <?php $this->includeView('widget_listings_misc_shopdataajax'); ?>
</form>
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function() {
        jqml('form.ml-js-plist').submit(function() {
            jqml.blockUI(blockUILoading);
        });
    });
    /*]]>*/</script>
<?php
    $html = ob_get_contents();
    ob_end_clean();
    
    $this->includeView('widget_listings_misc_listingbox');
    $this->includeView('widget_listings_misc_lastreport');
    echo $html;
?>
