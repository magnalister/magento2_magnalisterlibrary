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
/*
 * Multi select for Etsy production partners.
 * A browser does not submit a multi select with nothing selected, so the old
 * partners would stay saved. The empty hidden value makes "no partner" arrive;
 * empty entries are dropped when the value is read and before it goes to Etsy.
 * Select2 shows the chosen partners as tags with an "x" - a plain multi select
 * can only be deselected with Ctrl/Cmd + click, which nobody finds.
 */
MLSettingRegistry::gi()->addJs('select2/select2.min.js');
MLSettingRegistry::gi()->addJs('select2/i18n/'.strtolower(MLLanguage::gi()->getCurrentIsoCode()).'.js');
MLSetting::gi()->add('aCss', array('select2/select2.min.css'), true);
$sSelectName = MLHttp::gi()->parseFormFieldName($aField['name']).'[]';
?>
<input type="hidden" name="<?php echo $sSelectName; ?>" value="" />
<?php $this->includeView('widget_form_type_multipleselect', get_defined_vars()); ?>
<script type="text/javascript">
    (function ($) {
        $(document).ready(function () {
            if (typeof $.fn.select2 !== 'function') {
                return;
            }
            $('select[name="<?php echo $sSelectName; ?>"]').css('height', '').select2({
                width: '100%',
                placeholder: <?php echo json_encode(MLI18n::gi()->get('form_type_matching_select_optional')); ?>,
                closeOnSelect: false
            });
        });
    })(jqml);
</script>
