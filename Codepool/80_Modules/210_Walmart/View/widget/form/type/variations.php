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

/**
 * Walmart attribute matching — the shared React component, mounted
 * like Temu mounts it: one instance for the productType's variation dimensions
 * (variation_dim_*), one for its other attributes. The API delivers groups as
 * flat parent__child attributes and conditionally required attributes as
 * parent-child links, so nothing here is Walmart-specific beyond the labels.
 *
 * @var ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract|ML_Form_Controller_Widget_Form_VariationsAbstract $this
 * @var array $aField
 */

if (!class_exists('ML', false)) {
    throw new Exception();
}

$marketplaceName = MLModule::gi()->getMarketPlaceName();
$variationGroup = $this->getVariationGroup();
$sCustomIdentifier = $this->getCustomIdentifier();

if (empty($variationGroup) || $variationGroup === 'none' || $variationGroup === 'new') {
    return;
}

list($aShopCustomAttributes, $aShopAttributes) = $this->initializeShopAttributeSelections($this->getShopAttributes());

$aVariationAttributes = array();
$aCategoryAttributes = array();
foreach ($this->getMPVariationAttributes($variationGroup) as $sKey => $aAttr) {
    if (strpos($sKey, 'variation_dim_') === 0) {
        $aVariationAttributes[$sKey] = $aAttr;
    } else {
        $aCategoryAttributes[$sKey] = $aAttr;
    }
}

$aSavedValues = $this->getAttributeValues($variationGroup, $sCustomIdentifier);
$aVariationSavedValues = array();
$aCategorySavedValues = array();
foreach (is_array($aSavedValues) ? $aSavedValues : array() as $sKey => $aAttr) {
    if (strpos($sKey, 'variation_dim_') === 0) {
        $aVariationSavedValues[$sKey] = $aAttr;
    } else {
        $aCategorySavedValues[$sKey] = $aAttr;
    }
}

$aBaseI18n = array(
    'dontUse'                   => MLI18n::gi()->get('dont_use', "Don't use"),
    'webShopAttribute'          => MLI18n::gi()->get('attributes_matching_web_shop_attribute'),
    'pleaseSelect'              => MLI18n::gi()->get('form_select_option_firstoption'),
    'enterFreetext'             => MLI18n::gi()->get('enterFreetext', 'Enter custom value'),
    'useAttributeValue'         => MLI18n::gi()->get('use_attribute_value'),
    'selectAmazonValue'         => MLI18n::gi()->get('form_select_option_firstoption'),
    'enterAmazonValue'          => MLI18n::gi()->get('enter_marketplace_value', 'Enter marketplace value'),
    'useShopValues'             => MLI18n::gi()->get('use_shop_values', 'Use shop values'),
    'shopValue'                 => MLI18n::gi()->get('shop_value', 'Shop Value'),
    'marketplaceValue'          => MLI18n::gi()->get('marketplace_value', 'Marketplace Value'),
    'autoMatching'              => MLI18n::gi()->get('auto_matching', 'Auto Matching'),
    'autoMatchingTooltip'       => MLI18n::gi()->get('auto_matching_tooltip'),
    'manualMatching'            => MLI18n::gi()->get('manual_matching', 'Manual Matching'),
    'attributesMatchingTitle'   => ' ',
    'optionalAttributesTitle'   => MLI18n::gi()->get('attributes_matching_optional_attributes'),
    'optionalAttributeMatching' => ' ',
    'mandatoryFieldsInfo'       => MLI18n::gi()->get($marketplaceName.'_prepare_variations_mandatory_fields_info'),
    'requiredField'             => MLI18n::gi()->get('required_field'),
    'fixErrors'                 => MLI18n::gi()->get('fix_errors'),
    'additionalOptions'         => MLI18n::gi()->get('additional_options'),
    'freetext'                  => MLI18n::gi()->get('freetext', 'Enter custom value'),
    'submitButton'              => MLI18n::gi()->get('submit', 'Save'),
    'loading'                   => MLI18n::gi()->get('loading', 'Loading...'),
    'saveSuccess'               => MLI18n::gi()->get('attributeSaveSuccess'),
    'saveFailed'                => MLI18n::gi()->get($marketplaceName.'_attribute_save_error'),
    'validationFailed'          => MLI18n::gi()->get('validation_failed', 'Validation failed'),
    'clearAllMatchings'         => MLI18n::gi()->get('clear_all_matchings'),
    'makeCustomEntry'           => MLI18n::gi()->get('make_custom_entry'),
    'useShopValuesCheckbox'     => MLI18n::gi()->get('AttributeMatching_AutoMatching_UseShopValue'),
    'useShopValuesDescription'  => MLI18n::gi()->get('useShopValuesDescription'),
    'addOptionalAttribute'      => MLI18n::gi()->get('addOptionalAttribute'),
    'selectOptionalAttribute'   => MLI18n::gi()->get('selectOptionalAttribute'),
    'valueMatchingDescription'  => MLI18n::gi()->get('valueMatchingDescription'),
    'autoMatchResults'          => MLI18n::gi()->get('autoMatchResults'),
    'exactMatches'              => MLI18n::gi()->get('exactMatches'),
    'noMatches'                 => MLI18n::gi()->get('noMatches'),
    'valueMatchingTitle'        => MLI18n::gi()->get('valueMatchingTitle'),
    'shopValueColumn'           => MLI18n::gi()->get('shopValueColumn', 'Shop Value'),
    'amazonValueColumn'         => MLI18n::gi()->get('amazonValueColumn', 'Marketplace Value'),
    'conditionalRulesAffectedBy' => MLI18n::gi()->get('conditionalRulesAffectedBy'),
    'conditionalRulesAffects'   => MLI18n::gi()->get('conditionalRulesAffects'),
);
array_walk_recursive($aBaseI18n, function (&$value) {
    if (is_string($value)) {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
});

$aSharedProps = array(
    'variationGroup'   => $variationGroup,
    'customIdentifier' => $sCustomIdentifier,
    'marketplaceName'  => $marketplaceName,
    'shopAttributes'   => $aShopAttributes,
    'conditionalRules' => array(), // Walmart dependencies travel as parent-child links
    'neededFormFields' => MLHttp::gi()->getNeededFormFields(),
    'debugMode'        => MLSetting::gi()->blDebug,
    'strictSave'       => true,
);

$aVariationProps = array_merge($aSharedProps, array(
    'marketplaceAttributes' => $aVariationAttributes,
    'savedValues'           => $aVariationSavedValues,
    'i18n'                  => array_merge($aBaseI18n, array(
        'requiredAttributesTitle' => html_entity_decode(MLI18n::gi()->get($marketplaceName.'_prepare_variation_title'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    )),
    'apiNamespace'          => 'walmartVariation',
));
$aCategoryProps = array_merge($aSharedProps, array(
    'marketplaceAttributes' => $aCategoryAttributes,
    'savedValues'           => $aCategorySavedValues,
    'i18n'                  => array_merge($aBaseI18n, array(
        'requiredAttributesTitle' => html_entity_decode(MLI18n::gi()->get($marketplaceName.'_prepare_producttype_attributes_title'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    )),
    'apiNamespace'          => 'walmartCatAttr',
));

$sHashSuffix = md5($variationGroup.$sCustomIdentifier);
$sVariationId = 'walmart-variation-'.$sHashSuffix;
$sCategoryAttrId = 'walmart-catattr-'.$sHashSuffix;
$iJsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
?>

<?php if (!empty($aVariationAttributes)): ?>
<div id="<?php echo $sVariationId; ?>" class="walmart-variations-react-container walmart-variation-section">
    <div class="loading-placeholder"><p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p></div>
</div>
<?php endif; ?>

<?php if (!empty($aCategoryAttributes)): ?>
<div id="<?php echo $sCategoryAttrId; ?>" class="walmart-variations-react-container walmart-catattr-section">
    <div class="loading-placeholder"><p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p></div>
</div>
<?php endif; ?>
<br />
<script>
    window.magnalisterReactConfig = window.magnalisterReactConfig || {};

    <?php if (!empty($aVariationAttributes)): ?>
    window.magnalisterReactConfig.walmartVariation = {
        componentId: '<?php echo $sVariationId; ?>',
        props: <?php echo json_encode($aVariationProps, $iJsonFlags); ?>,
        apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>'
    };
    <?php endif; ?>

    <?php if (!empty($aCategoryAttributes)): ?>
    window.magnalisterReactConfig.walmartCatAttr = {
        componentId: '<?php echo $sCategoryAttrId; ?>',
        props: <?php echo json_encode($aCategoryProps, $iJsonFlags); ?>,
        apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>'
    };
    <?php endif; ?>

    (function () {
        var MAX_RETRIES = 50; // 50 x 100 ms
        var loadError = '<div class="error-message" style="padding: 20px; border: 1px solid #f5c6cb; background-color: #f8d7da; color: #721c24; border-radius: 4px;">'
            + '<strong>Error:</strong> Failed to load the attribute matching. Please refresh the page or contact support if the problem persists.</div>';

        function mount(configKey, errorVarName, retryCount) {
            var config = window.magnalisterReactConfig[configKey];
            var container = config ? document.getElementById(config.componentId) : null;
            if (!container) {
                return;
            }

            var lib = window.MagnalisterVariations || window.MagnalisterAmazonVariations;
            if (typeof lib === 'undefined' || typeof window.React === 'undefined' || typeof window.ReactDOM === 'undefined') {
                if (retryCount >= MAX_RETRIES) {
                    console.error('[Walmart ' + configKey + '] React bundle not loaded after ' + MAX_RETRIES + ' retries');
                    container.innerHTML = loadError;
                    return;
                }
                setTimeout(function () { mount(configKey, errorVarName, retryCount + 1); }, 100);
                return;
            }

            try {
                var props = Object.assign({}, config.props, {
                    apiEndpoint: config.apiEndpoint,
                    onValuesChange: function (values) {
                        document.dispatchEvent(new CustomEvent('walmart-variations-changed', { detail: { section: configKey, values: values } }));
                    },
                    onValidationError: function (errors) {
                        window[errorVarName] = errors;
                    }
                });
                var element = window.React.createElement(lib.AmazonVariations, props);
                if (window.ReactDOM.createRoot) {
                    window.ReactDOM.createRoot(container).render(element);
                } else {
                    window.ReactDOM.render(element, container);
                }
            } catch (error) {
                console.error('[Walmart ' + configKey + '] React mount failed:', error);
                container.innerHTML = loadError;
            }
        }

        function mountAll() {
            mount('walmartVariation', 'walmartVariationValidationErrors', 0);
            mount('walmartCatAttr', 'walmartCatAttrValidationErrors', 0);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', mountAll);
        } else {
            mountAll();
        }

        // Block the prepare submit while either instance reports validation
        // errors, and let the component scroll to the first one.
        if (typeof mlSerializer !== 'undefined' && mlSerializer.submitSerializedForm && !mlSerializer._walmartValidationWrapped) {
            mlSerializer._walmartValidationWrapped = true;
            var originalSubmit = mlSerializer.submitSerializedForm;
            mlSerializer.submitSerializedForm = function (form, aExtraData, $btn) {
                var errors = (window.walmartVariationValidationErrors || []).concat(window.walmartCatAttrValidationErrors || []);
                if (errors.length > 0) {
                    document.dispatchEvent(new CustomEvent('amazon-variations-scroll-to-error'));
                    return false;
                }
                return originalSubmit.call(this, form, aExtraData, $btn);
            };
        }
    })();
</script>
