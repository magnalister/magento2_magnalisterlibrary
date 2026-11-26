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
/* @var $this  ML_Productlist_Controller_Widget_ProductList_Abstract */
/* @var $aFilter array array('name'=>'', 'value'=>'', 'values'=>array('value'=>'','label'=>'translatedText')) */
if (!class_exists('ML', false)) {
    throw new Exception();
}
?>
<?php if ($this instanceof ML_Productlist_Controller_Widget_ProductList_Abstract) {
    $selectid = str_replace(array(']', '['), '', MLHttp::gi()->parseFormFieldName('filter['.$aFilter['name'].']'));
    ?>
    <div class='ml-searchable-select' lang="<?php echo strtolower(MLLanguage::gi()->getCurrentIsoCode()); ?>">
        <select id="<?php echo $selectid ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('filter['.$aFilter['name'].']') ?>">
            <?php foreach ($aFilter['values'] as $aValue) { ?>
                <option value="<?php echo $aValue['value'] ?>"<?php echo $aFilter['value'] == $aValue['value'] ? ' selected="selected"' : '' ?>><?php echo $aValue['label'] ?></option>
            <?php } ?>
        </select>
    </div>
    <?php
    MLSettingRegistry::gi()->addJs('select2/select2.min.js');
    MLSettingRegistry::gi()->addJs('select2/i18n/'.strtolower(MLLanguage::gi()->getCurrentIsoCode()).'.js');
    MLSetting::gi()->add('aCss', array('select2/select2.min.css'), true);
    MLSetting::gi()->add('aCss', array('fix-select2.css?%s'), true);
    ?>
<script type="text/javascript">
/*<![CDATA[*/
    (function($) {
        $(document).ready(function() {
            $("#<?php echo $selectid ?>").select2({
                width: '100%',
                allowClear: false
            });
        });
    })(jqml);
/*]]>*/
</script>
<?php } ?>
