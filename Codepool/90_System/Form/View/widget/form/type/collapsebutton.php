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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
if (!class_exists('ML', false))
    throw new Exception();
$marketplaceName = MLModule::gi()->getMarketPlaceName();
$sName = str_replace('field', '', $aField['name']);

// Getting type of tab (is it variation tab or apply form)
$selectorArray = explode('_button', $aField['id']);
$selector = $selectorArray[0];
$selector = $this->aFields[strtolower($selector)]['id'];

$sChangedSelector = ' ' . $selector;
$ini = strpos($sChangedSelector, $marketplaceName . '_prepare_');
if ($ini == 0) return '';
$ini += strlen($marketplaceName . '_prepare_');
$len = strpos($sChangedSelector, '_field', $ini) - $ini;
$tabType = substr($sChangedSelector, $ini, $len);

if ($tabType === 'variations') {
    $id = $marketplaceName . '_prepare_variations_field_saveaction';
} else {
    $id = $marketplaceName . '_prepare_apply_form_field_prepareaction';
}

?>
<button type="button" class="mlCollapse ml-js-collapse-matching" id="<?php echo $aField['id']?>"
    name="<?php echo MLHTTP::gi()->parseFormFieldName($aField['name']);?>"
    data-ml-collapse-target="attributeMatchedTable_<?php echo $selector ?>_sub">
    <span class="mlCollapse" name="<?php echo $aField['id']?>"></span>
</button>
<script>
    (function($) {
        /*
         * Initial collapse state for THIS server-rendered button (runs once at
         * render time, syncing the chevron icon to the table visibility).
         */
        $(document).ready(function() {
            var matchedTable = $('div#attributeMatchedTable_<?php echo $selector ?>_sub');
            if (matchedTable.css('display') == 'none') {
                $('span.mlCollapse[name="<?php echo $aField['id']?>"]').css('background-position', '0 0px');
                matchedTable.hide();
            } else {
                $('span.mlCollapse[name="<?php echo $aField['id']?>"]').css('background-position', '0 -23px');
                matchedTable.show();
            }
        });

        /*
         * Toggle the value-matching panel via ONE delegated handler instead of a
         * per-button inline .click(). The optional-attributes table can be
         * rendered more than once in the prepare form; under jQuery 3.x the
         * inline binding script of a duplicated/AJAX-injected button does not run
         * again, leaving that chevron without a handler (dead). A delegated
         * handler on document covers server-rendered and later-injected buttons
         * alike, so the per-button target is read from a data-* attribute and the
         * chevron icon from the button's own child span at click time.
         */
        if (window.mlCollapseMatchingDelegated) {
            return;
        }
        window.mlCollapseMatchingDelegated = true;

        $(document).on('click', 'button.mlCollapse.ml-js-collapse-matching', function() {
            var eButton = $(this),
                matchedTable = $('div#' + eButton.attr('data-ml-collapse-target')),
                eIcon = eButton.find('span.mlCollapse');
            if (matchedTable.css('display') == 'none') {
                eIcon.css('background-position', '0 -23px');
                matchedTable.show();
            } else {
                eIcon.css('background-position', '0 0px');
                matchedTable.hide();
            }
        });
    })(jqml);
</script>