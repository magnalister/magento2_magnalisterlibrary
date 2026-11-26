<?php if (!class_exists('ML', false))
    throw new Exception(); ?>
<input type="hidden" id="action" name="<?php echo MLHttp::gi()->parseFormFieldName('action') ?>" value="">
<input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('timestamp') ?>" value="<?php echo time() ?>">
<div class="ml-container-action-head">
    <h4>
        <?php echo $this->__('ML_LABEL_ACTIONS') ?>
    </h4>
</div>
<div class="ml-container-action">
    <div class="ml-container-inner ml-container-sm" id="ml-delete-btn-wrap">
        <input type="button" class="mlbtn" value="<?php echo $this->__('ML_BUTTON_LABEL_DELETE') ?>" id="listingDelete" name="<?php echo MLHttp::gi()->parseFormFieldName('listing[delete]'); ?>" disabled="disabled"/>
        <div class="mltooltip" id="mltooltip"><?php echo $this->__('ML_OBI_DElETE_BUTTON_PROUCT_TOOLTIP') ?></div>
    </div>
    <div class="ml-container-inner ml-container-md">
    </div>
    <div class="ml-container-inner ml-container-sm">
        <input type="button" class="mlbtn" value="<?php echo $this->__('ML_OBI_BUTTON_SYNC_SHIPPING') ?>" id="listingSyncShipping" name="<?php echo MLHttp::gi()->parseFormFieldName('listing[syncshipping]'); ?>" />
    </div>
</div>
<div class="spacer"></div>
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function() {
        let tooltip = jqml('#mltooltip');
        jqml('#listingDelete').click(function() {
            if ((jqml('.ml-js-plist input[type="checkbox"]:checked').length > 0) &&
                confirm(unescape(<?php
                    echo "'".addslashes(html_entity_decode(sprintf($this->__('ML_GENERIC_DELETE_LISTINGS'), $this->getShopTitle())))."'";
                    ?>))
            ) {
                jqml('#action').val('delete');
                jqml(this).parents('form').submit();
            }
        });
        jqml('#listingSyncShipping').click(function() {
            var $form = jqml(this).parents('form');
            jqml('<div class="ml-modal dialog2" title="<?php echo addslashes($this->__('ML_OBI_BUTTON_SYNC_SHIPPING')) ?>"></div>')
                .html('<?php echo addslashes(html_entity_decode($this->__('ML_OBI_CONFIRM_SYNC_SHIPPING'))) ?>')
                .jDialog({
                    width: '520px',
                    buttons: [
                        {
                            text: '<?php echo addslashes($this->__('ML_BUTTON_LABEL_ABORT')) ?>',
                            click: function() { jqml(this).dialog('close'); }
                        },
                        {
                            text: '<?php echo addslashes($this->__('ML_BUTTON_LABEL_OK')) ?>',
                            class: 'mlbtn action',
                            click: function() {
                                jqml(this).dialog('close');
                                jqml('#action').val('sync_shipping');
                                $form.submit();
                            }
                        }
                    ]
                });
        });
        jqml('#ml-delete-btn-wrap').mouseover(function(event) {
            tooltip.css({ 'display': 'block' });
        });
        jqml('#ml-delete-btn-wrap').mouseleave(function(event) {
            tooltip.css({ 'display': 'none' });
        });
    });
    /*]]>*/</script>