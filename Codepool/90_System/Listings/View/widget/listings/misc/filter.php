<?php if (!class_exists('ML', false))
    throw new Exception();
/* @var $this ML_Listings_Controller_Widget_Listings_InventoryAbstract|ML_Listings_Controller_Widget_Listings_DeletedAbstract|ML_ErrorLog_Controller_Widget_ErrorLog_Abstract */
/* @var $sMarketplaceFilters string optional, html of marketplace specific filters */
/* @var $sItemLimitLabel string optional, i18n key of the items per page label (%s = number), e.g. for lists without products */
?>
<table class="fullWidth nospacing nopadding valigntop topControls"><tbody><tr>
    <td class="actionLeft">
    </td>
    <td>
        <table class="nospacing nopadding right"><tbody><tr>
            <td class="filterRight">
                <div class="filterWrapper">
                    <?php if ($this->isSearchable()) { ?>
                        <div class="newSearch">
                            <input id="tfSearch" placeholder="<?php echo $this->__('Productlist_Filter_sSearch') ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('tfSearch') ?>" type="text" value="<?php echo fixHTMLUTF8Entities($this->search, ENT_COMPAT) ?>"/>
                            <?php /* first submit button of the form, so enter in the search field also starts at page 1 */ ?>
                            <button type="submit" class="mlbtn mlbtn-search action" name="<?php echo MLHttp::gi()->parseFormFieldName('page') ?>" value="1">
                                <span></span>
                            </button>
                        </div>
                    <?php } ?>
                    <?php echo isset($sMarketplaceFilters) ? $sMarketplaceFilters : '' ?>
                    <?php /* autocomplete off: browsers must not restore an old selection on reload, the shown value has to be the used one */ ?>
                    <select class="js-ml-listings-itemlimit" autocomplete="off" name="<?php echo MLHttp::gi()->parseFormFieldName('itemLimit') ?>">
                        <?php foreach ($this->getItemLimitValues() as $iValue) { ?>
                            <option value="<?php echo $iValue ?>"<?php echo $iValue == $this->getItemLimit() ? ' selected="selected"' : '' ?>><?php echo sprintf(MLI18n::gi()->get(isset($sItemLimitLabel) ? $sItemLimitLabel : 'Productlist_Filter_sLimit'), $iValue) ?></option>
                        <?php } ?>
                    </select>
                </div>
            </td>
        </tr></tbody></table>
    </td>
</tr></tbody></table>
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function() {
        jqml('.js-ml-listings-itemlimit').change(function() {
            jqml(this).closest('form').submit();
        });
        // Each row has a checkbox (SKUs[]) and hidden details[sku]. With 500 rows that are more fields than
        // PHP max_input_vars (default 1000) allows, so the last fields (e.g. the delete action) would get lost.
        // That's why the row fields are sent together as one FullSerializedForm field, which
        // ML_Shop_Model_Http_Abstract::filterRequest() unpacks again (same as mlSerializer for big forms).
        jqml('.js-ml-listings-itemlimit').closest('form').submit(function() {
            var sSkuName = <?php echo json_encode(MLHttp::gi()->parseFormFieldName('SKUs[]')) ?>,
                sDetailsName = <?php echo json_encode(MLHttp::gi()->parseFormFieldName('details')) ?>,
                eRowFields = jqml(this).find('input').filter(function() {
                    return !this.disabled && (this.name === sSkuName || this.name.indexOf(sDetailsName + '[') === 0);
                }),
                sRowFields = eRowFields.serialize();
            if (sRowFields !== '') {
                jqml('<input type="hidden"/>').attr('name', <?php echo json_encode(MLHttp::gi()->parseFormFieldName('FullSerializedForm')) ?>).val(sRowFields).appendTo(this);
                eRowFields.prop('disabled', true);
            }
        });
    });
/*]]>*/</script>
