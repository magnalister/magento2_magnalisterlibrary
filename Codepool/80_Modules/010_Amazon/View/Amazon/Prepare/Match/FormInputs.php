<?php if (!class_exists('ML', false))
    throw new Exception(); ?>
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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

$aPreparedData = $this->getCurrentProduct();
$oModul = MLModule::gi();
$oModulHelper = MLFormHelper::getModulInstance();
//    $oShop=  MLShop::gi();
$aRequest = $this->getRequest('amazonProperties');
$iShipping = isset($aRequest['shipping']) ? $aRequest['shipping'] : (isset($aPreparedData['WillShipInternationally']) ? $aPreparedData['WillShipInternationally'] : $oModul->getConfig('internationalshipping'));
$sCondition = isset($aRequest['conditiontype']) ? $aRequest['conditiontype'] : (isset($aPreparedData['ConditionType']) ? $aPreparedData['ConditionType'] : $oModul->getConfig('itemcondition'));
$sNote = isset($aRequest['ConditionNote']) ? $aRequest['ConditionNote'] : (isset($aPreparedData['ConditionNote']) ? $aPreparedData['ConditionNote'] : '');
// Id of the item this mask is about. It is only part of the prepared data when the item was
// prepared through matching; an item prepared through 'apply' carries the master fields instead,
// which hold no Id, see ML_Amazon_Helper_Model_Service_Product::getData(). Without a fallback the
// stored handling time would stay unread and the select would name a handling time that is not
// the one being submitted, so the selection this mask is built from answers for the id - the same
// source getCurrentProduct() picks the product from.
$mCurrentProductId = null;
if (!empty($aPreparedData['Id'])) {
    $mCurrentProductId = $aPreparedData['Id'];
} elseif (!empty($aPreparedData)) {// null means several master products, then no single item applies
    $aMatchSelection = MLDatabase::factory('selection')->set('selectionname', 'match')->getList()->getList();
    if (!empty($aMatchSelection)) {
        $mCurrentProductId = current($aMatchSelection)->get('pid');
    }
}
// the handling time the item carries itself, not the one resolved from the configuration: the
// field is left out of the item whenever magnalister knows no handling time for it, see
// ML_Amazon_Helper_Model_Service_Product::unsetUnknownShippingTime(), so reading it from the
// prepared data would show (and on save store) the configuration value instead of the
// 'Default processing time (Amazon)' the merchant selected.
$mShippingTime = !empty($mCurrentProductId)
    ? $this->getPrepareProductHelper()
        ->getTableModel()
        ->init()
        ->set('productsid', $mCurrentProductId)
        ->get('shippingtime')
    : null;
// Same decision and same mechanism as in the bulk preparation, see
// ML_Amazon_Controller_Amazon_Prepare_Apply_Form::shippingTimeField(): the checkbox decides whether
// the item carries a handling time of its own, and the select holds the values it can carry - the
// same values the marketplace configuration offers, so this item can be put on a shop field while
// the configuration keeps a fixed number of days.
// 'config' is the marker installations wrote before the checkbox covered this state and counts as
// 'no own handling time' here, the same way NULL does.
$blShippingTimeFromConfig = $mShippingTime === null || $mShippingTime === '' || $mShippingTime === 'config';
$sShippingTime = (string)($blShippingTimeFromConfig
    // the greyed out select names the configured setting
    ? MLModule::gi()->getLeadtimeToShipPrepareDefault()
    : $mShippingTime);
$aShippingTimeValues = MLModule::gi()->getLeadtimeToShipValues();
$bB2bActive = isset($aRequest['B2BActive']) ? $aRequest['B2BActive'] : (isset($aPreparedData['B2BActive']) ? $aPreparedData['B2BActive'] : MLDatabase::factory('preparedefaults')->getValue('b2bactive'));

// Merchant Shipping Group Support
$aShippingGroups = MLModule::gi()->getMerchantShippingGroups();
$sPreparedTemplate = '';

if (isset($aPreparedData['ShippingTemplate']) && $aPreparedData['ShippingTemplate'] !== '') {
    $sResolvedKey = MLModule::gi()->resolveShippingGroupKey($aPreparedData['ShippingTemplate'], $aShippingGroups);
    if ($sResolvedKey !== null && isset($aShippingGroups[$sResolvedKey])) {
        $sPreparedTemplate = $sResolvedKey;
    }
}

// If no prepared value, use config default
if (empty($sPreparedTemplate)) {
    $mConfigDefault = MLModule::gi()->getConfig('shipping.template.name');
    if (is_array($mConfigDefault)) {
        $aDefaultSettings = MLModule::gi()->getConfig('shipping.template');
        $sConfigDefault = '';
        if (is_array($aDefaultSettings)) {
            foreach ($aDefaultSettings as $iKey => $aTemplate) {
                if (isset($aTemplate['default']) && $aTemplate['default'] == '1' && isset($mConfigDefault[$iKey])) {
                    $sConfigDefault = $mConfigDefault[$iKey];
                    break;
                }
            }
        }
        if (empty($sConfigDefault)) {
            foreach ($mConfigDefault as $sVal) {
                if (!empty($sVal)) {
                    $sConfigDefault = $sVal;
                    break;
                }
            }
        }
        $mConfigDefault = $sConfigDefault;
    }
    if (!empty($mConfigDefault) && is_string($mConfigDefault)) {
        $sResolvedDefault = MLModule::gi()->resolveShippingGroupKey($mConfigDefault, $aShippingGroups);
        if ($sResolvedDefault !== null && isset($aShippingGroups[$sResolvedDefault])) {
            $sPreparedTemplate = $sResolvedDefault;
        }
    }
}

$aMSGValues = $aShippingGroups;

$shopData = MLShop::gi()->getShopInfo();

?>
<div class="clear"></div>
<table class="amazon_properties amazon_properties2">
    <thead><tr><th colspan="2"><?php echo $this->__('ML_GENERIC_PRODUCTDETAILS'); ?></th></tr></thead>
    <tbody>
    <tr>
        <td class="label">
            <?php echo $this->__('ML_AMAZON_CONDITION_DESCRIPTION') ?><br>
            <span class="normal"><?php echo sprintf($this->__('ML_AMAZON_X_CHARS_LEFT'), '<span id="charsLeft">0</span>') ?></span>
        </td>
        <td class="options">
            <textarea id="item_note" name="<?php echo MLHttp::gi()->parseFormFieldName('amazonProperties[ConditionNote]') ?>" wrap="soft" cols="100" rows="10" class="fullwidth"><?php echo $sNote ?></textarea>
        </td>
    </tr>
    <tr>
        <td class="label"><?php echo $this->__('ML_GENERIC_CONDITION'); ?></td>
        <td class="options">
            <select id="item_condition" name="<?php echo MLHttp::gi()->parseFormFieldName('amazonProperties[conditiontype]') ?>">
                <?php foreach ($oModulHelper->getConditionValues() as $sKey => $sValue) { ?>
                    <option <?php echo ($sCondition == $sKey ? 'selected="selected" ' : '') ?>value="<?php echo $sKey ?>"><?php echo $sValue; ?></option>
                <?php } ?>
            </select>
        </td>
    </tr>
    <tr>
        <td class="label"><?php echo $this->__('ML_AMAZON_SHIPPING_TIME'); ?></td>
        <td class="options">
            <div class="optional">
                <div class="ml-field-flex-align-center">
                    <input id="shippingtime_useconfig" type="checkbox" class="optional" <?php echo $blShippingTimeFromConfig ? 'checked="checked"' : '' ?>>
                    <label style="color:black;" for="shippingtime_useconfig"><?php echo $this->__('amazon_prepare_apply_form__field__shippingtime__optional__checkbox__labelNegativ'); ?></label>
                </div>
                <?php /* the select stays visible and is only greyed out and disabled while the
                         configuration applies, the way the optional widget of every other form
                         shows it (magnalister.form.optional.css: opacity .2, display inherit).
                         That widget is bound to .magnalisterForm, which this mask is not part of,
                         so the same look is spelled out here. */ ?>
                <span class="optional <?php echo $blShippingTimeFromConfig ? 'hidden' : 'visible' ?>" id="shippingtime_field">
                    <select id="shippingtime_select"<?php echo $blShippingTimeFromConfig ? ' disabled="disabled"' : '' ?>>
                        <?php foreach ($aShippingTimeValues as $sValue => $sLabel) { ?>
                            <option <?php echo($sShippingTime === (string)$sValue ? 'selected="selected" ' : '') ?>value="<?php echo htmlspecialchars((string)$sValue, ENT_QUOTES, 'UTF-8') ?>"><?php echo htmlspecialchars((string)$sLabel, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php } ?>
                    </select>
                </span>
            </div>
            <?php /* an empty value means 'take it from the configuration' and is stored as NULL,
                     the same state the checkbox of the bulk preparation writes */ ?>
            <input type="hidden" id="shippingtime" name="<?php echo MLHttp::gi()->parseFormFieldName('amazonProperties[ShippingTime]') ?>" value="<?php echo htmlspecialchars($blShippingTimeFromConfig ? '' : $sShippingTime, ENT_QUOTES, 'UTF-8'); ?>">
            <style type="text/css">
                #shippingtime_field.hidden { opacity: .2; display: inherit; }
                #shippingtime_field.visible { opacity: 1; }
            </style>
            <script type="text/javascript">
                (function ($) {
                    $(document).ready(function () {
                        var $useConfig = $('#shippingtime_useconfig'),
                            $field = $('#shippingtime_field'),
                            $select = $('#shippingtime_select'),
                            $value = $('#shippingtime');

                        function syncShippingTime() {
                            var blFromConfig = $useConfig.is(':checked');
                            // greyed out and unusable instead of hidden, so the merchant always
                            // sees which handling time is going to be submitted
                            $field.toggleClass('hidden', blFromConfig).toggleClass('visible', !blFromConfig);
                            $select.prop('disabled', blFromConfig);
                            $value.val(blFromConfig ? '' : $select.val());
                        }

                        $useConfig.on('change', syncShippingTime);
                        $select.on('change', syncShippingTime);
                    });
                })(jqml);
            </script>
        </td>
    </tr>
    <tr>
        <td class="label">
            <?php echo  $this->__('amazon_prepare_apply_form__field__b2bactive__label'); ?><br>
            <span class="normal"><?php echo sprintf($this->__('amazon_prepare_apply_form__field__b2bactive__help_matching')) ?></span>
        </td>
        <td class="radio">
            <input type="radio" id="b2bactive_true" value="true" name="b2bactive" <?php echo ($bB2bActive) ? 'checked="checked"': '' ?>>
            <label for="b2bactive_true"><?php echo  $this->__('amazon_config_price__field__b2bactive__values__true'); ?></label>
            <input type="radio" id="b2bactive_false" value="false" name="b2bactive" <?php echo (!$bB2bActive) ? 'checked="checked"': '' ?>>
            <label for="b2bactive_false"><?php echo  $this->__('amazon_config_price__field__b2bactive__values__false'); ?></label>
            <script type="text/javascript">
                (function ($) {
                    jqml(document).ready(function() {
                        jqml('input[name="b2bactive"]').on('change', function () {
                            jqml('#b2bactive').val(jqml(this).val());
                        });
                    });
                })(jqml);
            </script>
            <input type="hidden" id="b2bactive" name="<?php echo MLHttp::gi()->parseFormFieldName('amazonProperties[B2BActive]') ?>" value="<?php echo $bB2bActive ? 'true' : 'false'; ?>">
        </td>
    </tr>
    <?php if (!empty($aMSGValues)) { ?>
        <tr>
            <td class="label"><?php echo $this->__('ML_AMAZON_MERCHANT_SHIPPING_GROUP'); ?></td>
            <td class="options">
                <select name="<?php echo MLHttp::gi()->parseFormFieldName('amazonProperties[ShippingTemplate]') ?>">
                    <?php foreach($aMSGValues as $iKey => $MSGValue) { ?>
                        <option <?php echo($iKey == $sPreparedTemplate ? 'selected="selected" ' : '') ?>value="<?php echo $iKey ?>"><?php echo $MSGValue ?></option>
                    <?php } ?>
                </select>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>
<div class="clear"></div>
<?php MLSettingRegistry::gi()->addJs('magnalister.amazon.countChars.js'); ?>
