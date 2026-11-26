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
if (!class_exists('ML', false))
    throw new Exception();

/**
 * auction start price kind:
 * if "lump" (pre-defined price from the right field) is chosen, "decimal amount" is hidden and price is pre-set to 1.00
 * @var ML_Form_Controller_Widget_Form_Abstract $this
 */
$this->includeView('widget_form_type_subField', array('aField' => $aField, 'iValue' => isset($iValue) ? $iValue : null));
$sIdPrefix = substr($aField['id'], 0, -strlen('addkind'));
?>
<script type="text/javascript">/*<![CDATA[*/
    (function ($) {
        $(document).ready(function () {
            var kind = $('#<?php echo $aField['id']; ?>');
            var factor = $('#<?php echo $sIdPrefix; ?>factor');
            var signal = $('#<?php echo $sIdPrefix; ?>signal').closest('.ml-subfield-field-container');
            // values of the right field for markup/markdown and for "lump", restored when switching (only until saving)
            var markupFactor = null;
            var lumpFactor = null;
            var wasLump = kind.val() === 'lump';
            var toggle = function (blInit) {
                var isLump = kind.val() === 'lump';
                if (isLump) {
                    signal.hide();
                } else {
                    signal.show();
                }
                if (blInit || isLump === wasLump) {
                    return;
                }
                wasLump = isLump;
                // german format (comma) is accepted, shown with dot
                factor.val(factor.val().replace(',', '.'));
                if (isLump) {
                    markupFactor = factor.val();
                    if (lumpFactor !== null) {
                        factor.val(lumpFactor);
                    } else if (!(parseFloat(factor.val()) >= 1)) {
                        // keep a value eBay accepts (>= 1), otherwise pre-set 1.00
                        factor.val('1.00');
                    }
                } else {
                    lumpFactor = factor.val();
                    // without a markup/markdown value from before, start with no markup (not the pre-defined price)
                    factor.val(markupFactor !== null ? markupFactor : '0.00');
                }
            };
            kind.on('change', function () {
                toggle(false);
            });
            toggle(true);
        });
    })(jqml);
/*]]>*/</script>
