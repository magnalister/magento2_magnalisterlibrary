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

if (!class_exists('ML', false)) {
    throw new Exception();
}

MLSetting::gi()->add('aCss', array('magnalister.productlist.css?%s'), true);
/* @var $this ML_Listings_Controller_Widget_Listings_InventoryAbstract */
// This tab reads its rows from the service layer (the controller requests ONLY_DELETED),
// so it renders getFields() like the Inventory tab. The shared widget_listings_deleted
// view cannot be reused: it is built for the shop-side listings-deleted table and
// hardcodes that table's columns instead of reading getFields().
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
    $this->includeView('widget_listings_misc_pagination'); ?>
    <table class="datagrid ml-plist-old-fix">
        <thead>
        <tr>
            <?php foreach ($this->getFields() as $aField) { ?>
                <td>
                    <div class="ml-inventory-th">
                        <div><?php echo $aField['Label']; ?></div>
                        <?php if (!empty($aField['Sorter'])) { ?>
                            <div style="min-width: 42px;">
                                <input class="noButton ml-right arrowAsc" type="submit"
                                       value="<?php echo $aField['Sorter'] ?>-asc"
                                       title="<?php echo $this->__('Productlist_Header_sSortAsc') ?>"
                                       name="<?php echo MLHttp::gi()->parseFormFieldName('sorting'); ?>"/>
                                <input class="noButton ml-right arrowDesc" type="submit"
                                       value="<?php echo $aField['Sorter'] ?>-desc"
                                       title="<?php echo $this->__('Productlist_Header_sSortDesc') ?>"
                                       name="<?php echo MLHttp::gi()->parseFormFieldName('sorting'); ?>"/>
                            </div>
                        <?php } ?>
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
                <td colspan="<?php echo count($this->getFields()); ?>">
                    <?php echo $this->__($this->getEmptyDataLabel()) ?>
                </td>
            </tr>
            <?php
        } else {
            $blOddEven = false;
            foreach ($this->aData as $aItem) {
                ?>
                <tr class="<?php echo(($blOddEven = !$blOddEven) ? 'odd' : 'even') ?>">
                    <?php
                    foreach ($this->getFields() as $aField) {
                        if ($aField['Field'] !== null) { ?>
                            <td><?php
                                echo array_key_exists($aField['Field'], $aItem) ? $aItem[$aField['Field']] : '';
                            ?></td>
                            <?php
                        } else {
                            echo call_user_func(array($this, $aField['Getter']), $aItem);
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
</form>
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function () {
        jqml('form.ml-js-plist').submit(function () {
            jqml.blockUI(blockUILoading);
        });
    });
    /*]]>*/</script>
