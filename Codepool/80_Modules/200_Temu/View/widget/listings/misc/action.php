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
    <div class="ml-container-inner ml-container-sm">
        <input type="button" class="mlbtn" value="<?php echo $this->__('ML_BUTTON_LABEL_DELETE') ?>" id="listingDelete" name="<?php echo MLHttp::gi()->parseFormFieldName('listing[delete]'); ?>"/>
    </div>
    <div class="ml-container-inner ml-container-md">
    </div>
    <div class="ml-container-inner ml-container-sm"></div>
</div>
<div class="spacer"></div>
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function() {
        jqml('#listingDelete').click(function() {
            if ((jqml('.ml-js-plist input[type="checkbox"]:checked').length > 0) &&
                confirm(unescape(<?php
                    // The delete acts per SKU, so the selected variants go and their
                    // siblings keep selling. Say so, otherwise a merchant deleting one
                    // variant of a multi-variant product cannot tell what will happen.
                    // The line break is emitted as a JS escape and therefore stays
                    // OUTSIDE addslashes(): a real newline would end the string
                    // literal, and escaping one through addslashes() would only
                    // double the backslash and print it.
                    echo "'"
                        . addslashes(html_entity_decode(sprintf($this->__('ML_GENERIC_DELETE_LISTINGS'), $this->getShopTitle())))
                        . '\n\n'
                        . addslashes(html_entity_decode($this->__('ML_TEMU_DELETE_SELECTED_VARIANTS_HINT')))
                        . "'";
                    ?>))
            ) {
                jqml('#action').val('delete');
                jqml(this).parents('form').submit();
            }
        });
    });
    /*]]>*/</script>