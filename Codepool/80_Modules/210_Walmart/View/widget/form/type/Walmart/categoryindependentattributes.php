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

/**
 * Walmart's product-type-independent matching block (product name, brand, key
 * features, MSRP, barcode + type, country of origin, shipping weight, lag time):
 * the shared React matching under the identifier category_independent_attributes,
 * its rows from the API (GetCategoryIndependentAttributes). A row never matched
 * before starts with the source the field had as a fixed input (prefill()).
 *
 * @var ML_Walmart_Controller_Walmart_Prepare_Apply_Form|ML_Walmart_Controller_Walmart_Prepare_Variations $this
 * @var array $aField
 */

if (!class_exists('ML', false)) {
    throw new Exception();
}

/* @var $oIndependent ML_Walmart_Helper_Model_Service_IndependentAttributes */
$oIndependent = MLHelper::gi('Model_Service_IndependentAttributes');
$marketplaceName = MLModule::gi()->getMarketPlaceName();
$variationGroup = $oIndependent::IDENTIFIER;
$sCustomIdentifier = $this->getCustomIdentifier();

list($aShopCustomAttributes, $aShopAttributes) = $this->initializeShopAttributeSelections($this->getShopAttributes());
$aMPAttributes = $this->getMPCategoryIndependentAttributes($variationGroup);

$aSavedValues = $this->getAttributeValues($variationGroup, $sCustomIdentifier);
if (!is_array($aSavedValues)) {
    $aSavedValues = array();
}

// Codes the shop offers, to preselect only what the dropdown can show.
$aOfferedCodes = array();
foreach ((array)$this->getShopAttributes() as $mGroup) {
    if (is_array($mGroup)) {
        foreach ($mGroup as $sCode => $mAttribute) {
            if ($sCode !== 'optGroupClass' && $sCode !== '') {
                $aOfferedCodes[] = (string)$sCode;
            }
        }
    }
}
$oProduct = MLProduct::factory();
$oModule = MLModule::gi();
$sBrandDefault = (string)$oProduct->getBrandDefaultField();
$aPrefill = $oIndependent->prefill(
    array(
        'Brand' => ($sBrandDefault !== '') ? $sBrandDefault : (string)$oProduct->getManufacturerDefaultField(),
        'KeyFeatures' => (string)$oProduct->getBulletPointDefaultField(),
        'Barcode' => (string)$oProduct->getEanDefaultField(),
        'SuggestedRetailPrice' => (string)$oProduct->getSuggestedRetailPriceDefaultField(),
    ),
    $aOfferedCodes,
    array(
        'countryoforigin' => $oModule->getConfig('countryoforigin'),
        'fulfillmentlagtime' => $oModule->getConfig('fulfillmentlagtime'),
        'globalEan' => (string)MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.ean')->get('value'),
    )
);
foreach ($aPrefill as $sName => $aDefault) {
    if (isset($aMPAttributes[$sName]) && (empty($aSavedValues[$sName]) || empty($aSavedValues[$sName]['Code']))) {
        $aSavedValues[$sName] = array_merge(isset($aSavedValues[$sName]) ? (array)$aSavedValues[$sName] : array(), $aDefault);
    }
}
// A row the upload fills from the shop does not block Save when this shop had nothing to preselect.
$aMPAttributes = $oIndependent->relaxRequired($aMPAttributes, $aSavedValues);
foreach ($aSavedValues as $sKey => &$aAttr) {
    if (is_array($aAttr) && !isset($aAttr['UseShopValues'])) {
        $aAttr['UseShopValues'] = true;
    }
}
unset($aAttr);

$aI18n = array(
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
    'manualMatching'            => MLI18n::gi()->get('manual_matching', 'Manual Matching'),
    'requiredAttributesTitle'   => MLI18n::gi()->get($marketplaceName.'_prepare_category_independent_title'),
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
    'enterCustomAmazonValue'    => MLI18n::gi()->get('enter_custom_marketplace_value', 'Enter custom value'),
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
);
array_walk_recursive($aI18n, function (&$value) {
    if (is_string($value)) {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
});

$aProps = array(
    'variationGroup'        => $variationGroup,
    'customIdentifier'      => $sCustomIdentifier,
    'marketplaceName'       => $marketplaceName,
    'shopAttributes'        => $aShopAttributes,
    'marketplaceAttributes' => $aMPAttributes,
    'savedValues'           => $aSavedValues,
    'conditionalRules'      => array(),
    'neededFormFields'      => MLHttp::gi()->getNeededFormFields(),
    'debugMode'             => MLSetting::gi()->blDebug,
    'strictSave'            => true,
    'apiNamespace'          => 'walmartCIAttr',
    'i18n'                  => $aI18n,
);
$sComponentId = 'walmart-ci-attributes-'.md5($variationGroup.$sCustomIdentifier);
?>

<div id="<?php echo $sComponentId; ?>" class="walmart-variations-react-container walmart-ci-attributes-section">
    <div class="loading-placeholder"><p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p></div>
</div>
<?php
// The GTIN exemption state of the product type + brand, as under the old Product ID type select.
if (method_exists($this, 'gtinExemptionHint')) {
    echo $this->gtinExemptionHint();
}
?>
<br />
<script>
    window.magnalisterReactConfig = window.magnalisterReactConfig || {};
    window.magnalisterReactConfig.walmartCIAttr = {
        componentId: '<?php echo $sComponentId; ?>',
        props: <?php echo json_encode($aProps, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>'
    };

    (function () {
        var MAX_RETRIES = 50; // 50 x 100 ms
        var loadError = '<div class="error-message" style="padding: 20px; border: 1px solid #f5c6cb; background-color: #f8d7da; color: #721c24; border-radius: 4px;">'
            + '<strong>Error:</strong> Failed to load the attribute matching. Please refresh the page or contact support if the problem persists.</div>';

        function mount(retryCount) {
            var config = window.magnalisterReactConfig.walmartCIAttr;
            var container = config ? document.getElementById(config.componentId) : null;
            if (!container) {
                return;
            }
            var lib = window.MagnalisterVariations || window.MagnalisterAmazonVariations;
            if (typeof lib === 'undefined' || typeof window.React === 'undefined' || typeof window.ReactDOM === 'undefined') {
                if (retryCount >= MAX_RETRIES) {
                    console.error('[Walmart walmartCIAttr] React bundle not loaded after ' + MAX_RETRIES + ' retries');
                    container.innerHTML = loadError;
                    return;
                }
                setTimeout(function () { mount(retryCount + 1); }, 100);
                return;
            }
            try {
                var props = Object.assign({}, config.props, {
                    apiEndpoint: config.apiEndpoint,
                    onValuesChange: function (values) {
                        document.dispatchEvent(new CustomEvent('walmart-variations-changed', { detail: { section: 'walmartCIAttr', values: values } }));
                    },
                    onValidationError: function (errors) {
                        window.walmartCIAttrValidationErrors = errors;
                    }
                });
                var element = window.React.createElement(lib.AmazonVariations, props);
                if (window.ReactDOM.createRoot) {
                    window.ReactDOM.createRoot(container).render(element);
                } else {
                    window.ReactDOM.render(element, container);
                }
            } catch (error) {
                console.error('[Walmart walmartCIAttr] React mount failed:', error);
                container.innerHTML = loadError;
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { mount(0); });
        } else {
            mount(0);
        }

        // Block the prepare submit while this block reports validation errors
        // (the product-type block wraps the submit for its own two instances).
        if (typeof mlSerializer !== 'undefined' && mlSerializer.submitSerializedForm && !mlSerializer._walmartCIValidationWrapped) {
            mlSerializer._walmartCIValidationWrapped = true;
            var originalSubmit = mlSerializer.submitSerializedForm;
            mlSerializer.submitSerializedForm = function (form, aExtraData, $btn) {
                if ((window.walmartCIAttrValidationErrors || []).length > 0) {
                    document.dispatchEvent(new CustomEvent('amazon-variations-scroll-to-error'));
                    return false;
                }
                return originalSubmit.call(this, form, aExtraData, $btn);
            };
        }
    })();
</script>
