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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/**
 * A checkbox that can only be ticked while every field named in 'enabledby' is ticked.
 *
 * While one of them is off, the checkbox is cleared as well as disabled: the bool type posts its
 * hidden "0" either way, so saving stores the option as off, and a ticked box would claim otherwise.
 *
 * ponytail: Amazon only for now; if it proves itself, move 'enabledby' into the core bool type.
 *
 * @var ML_Form_Controller_Widget_Form_Abstract $this
 */
$aParentIds = array();
foreach ($aField['enabledby'] as $sParent) {
    $aParentIds[] = '#' . $this->getField($sParent, 'id');
}
$aField['type'] = 'bool';
$this->includeType($aField);
?>
<script type="text/javascript">/*<![CDATA[*/
    (function ($) {
        $(document).ready(function () {
            var field = $('#<?php echo $aField['id'] ?>');
            var parents = $('<?php echo implode(', ', $aParentIds) ?>');
            function update() {
                var blEnabled = parents.filter(':checked').length === parents.length;
                if (!blEnabled && field.prop('checked')) {
                    field.prop('checked', false).trigger('change');
                }
                field.prop('disabled', !blEnabled);
            }
            parents.on('change', update);
            update();
        });
    })(jqml);
    /*]]>*/</script>
