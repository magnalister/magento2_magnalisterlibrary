<?php if (!class_exists('ML', false))
    throw new Exception(); ?>
<?php
MLSetting::gi()->add('aCss', array('magnalister.productlist.css?%s'), true);
/* @var $this   ML_Listings_Controller_Widget_Listings_InventoryAbstract */
$this->includeView('widget_listings_misc_listingbox');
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
                <input type="checkbox" id="selectAll"/><label
                    for="selectAll"><?php echo $this->__('ML_LABEL_CHOICE') ?></label>
            </td>
            <?php foreach ($this->getFields() as $aFiled) { ?>
                <td> <?php
                    echo $aFiled['Label'];
                    if ($aFiled['Sorter'] != null) {
                        ?>
                        <input class="noButton ml-right arrowAsc" type="submit"
                               value="<?php echo $aFiled['Sorter'] ?>-asc"
                               title="<?php echo $this->__('Productlist_Header_sSortAsc') ?>"
                               name="<?php echo MLHttp::gi()->parseFormFieldName('sorting'); ?>"/>
                        <input class="noButton ml-right arrowDesc" type="submit"
                               value="<?php echo $aFiled['Sorter'] ?>-desc"
                               title="<?php echo $this->__('Productlist_Header_sSortDesc') ?>"
                               name="<?php echo MLHttp::gi()->parseFormFieldName('sorting'); ?>"/>
                    <?php } ?>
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
            foreach ($this->aData as $item) {
                $sDetails = htmlspecialchars(str_replace('"', '\\"', serialize(array(
                    'SKU' => $item['ArticleSKU'],
                    'Price' => $item['Price'],
                    'Currency' => isset($item['Currency']) ? $item['Currency'] : '',
                ))));
                $blFound = MLProduct::factory()->getByMarketplaceSKU($item['ArticleSKU'])->exists();
                if(!$blFound){
                    $blFound = MLProduct::factory()->getByMarketplaceSKU($item['ArticleSKU'], true)->exists();
                }
                $addStyle = !$blFound ? 'style="color:#e31e1c;"' : '';
                ?>
                <tr class="<?php echo(($oddEven = !$oddEven) ? 'odd' : 'even') ?>" <?php echo $addStyle ?>>
                    <td>
                        <input type="checkbox" name="<?php echo MLHttp::gi()->parseFormFieldName('SKUs[]') ?>"
                               value="<?php echo $item['ArticleSKU'] ?>">
                        <input type="hidden"
                               name="<?php echo MLHttp::gi()->parseFormFieldName("details[{$item['ArticleSKU']}]") ?>"
                               value="<?php echo $sDetails ?>">
                        <?php if (!$blFound) { ?>
                            <span class="ml-info-tooltip">
                                <img src="<?php echo $sInfoIconUrl ?>" />
                                <span class="ml-info-tooltip-text"><?php echo $sForeignArticleTooltip ?></span>
                            </span>
                        <?php } ?>
                    </td>
                    <?php
                    foreach ($this->getFields() as $aField) {
                        if ($aField['Field'] != null) { ?>
                            <td><?php
                                if (array_key_exists($aField['Field'], $item)) {
                                    echo $item[$aField['Field']];
                                } ?></td>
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
        jqml(document).ready(function () {
            jqml('#selectAll').click(function () {
                var state = jqml(this).prop('checked');
                jqml('.ml-js-plist input[type="checkbox"]:not([disabled])').each(function () {
                    jqml(this).prop('checked', state);
                });
            });
        });
        /*]]>*/</script>
</form>
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function () {
        jqml('form.ml-js-plist').submit(function () {
            jqml.blockUI(blockUILoading);
        });
    });
    /*]]>*/</script>
