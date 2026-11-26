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
 * React-based Temu Variations Component Integration
 * Renders two React sections: Variation Attributes and Category Attributes
 *
 * @var ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract|ML_Form_Controller_Widget_Form_VariationsAbstract $this
 * @var array $aField
 */

if (!class_exists('ML', false)) throw new Exception();

$marketplaceName = MLModule::gi()->getMarketPlaceName();
$variationGroup = $this->getVariationGroup();
$sCustomIdentifier = $this->getCustomIdentifier();
$i18n = $this->getFormArray('aI18n');

if (empty($variationGroup) || $variationGroup === 'none' || $variationGroup === 'new') {
    return;
}

// Get shop attributes
list($aShopCustomAttributes, $aShopAttributes) = $this->initializeShopAttributeSelections($this->getShopAttributes());

// Get all Temu marketplace attributes and split into variation vs category
$aMPAttributes = $this->getMPVariationAttributes($variationGroup);

$aVariationAttributes = array();
$aCategoryAttributes = array();
foreach ($aMPAttributes as $sKey => $aAttr) {
    if (strpos($sKey, 'variation_dim_') === 0) {
        $aVariationAttributes[$sKey] = $aAttr;
    } else {
        $aCategoryAttributes[$sKey] = $aAttr;
    }
}

// Detect if all variation attributes are optional (none required)
$blAllVariationOptional = true;
foreach ($aVariationAttributes as $aAttr) {
    if (!empty($aAttr['required'])) {
        $blAllVariationOptional = false;
        break;
    }
}

// Get saved attribute values (ensure it's always an array, never null)
$aSavedValues = $this->getAttributeValues($variationGroup, $sCustomIdentifier);
if (!is_array($aSavedValues)) {
    $aSavedValues = array();
}

// Default UseShopValues=true for all Temu attributes (not just text-type)
foreach ($aSavedValues as $sKey => &$aAttr) {
    if (is_array($aAttr) && !isset($aAttr['UseShopValues'])) {
        $aAttr['UseShopValues'] = true;
    }
}
unset($aAttr);

// Split saved values by the same variation_dim_ prefix
$aVariationSavedValues = array();
$aCategorySavedValues = array();
foreach ($aSavedValues as $sKey => $aAttr) {
    if (strpos($sKey, 'variation_dim_') === 0) {
        $aVariationSavedValues[$sKey] = $aAttr;
    } else {
        $aCategorySavedValues[$sKey] = $aAttr;
    }
}

// Build shared i18n (without requiredAttributesTitle — that differs per section)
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
    'autoMatchingTooltip'       => MLI18n::gi()->get('auto_matching_tooltip', 'Automatically matches shop values to marketplace values by name (case-insensitive). If the marketplace allows custom values, unmatched shop values are used as-is. Otherwise, unmatched values are skipped.'),
    'manualMatching'            => MLI18n::gi()->get('manual_matching', 'Manual Matching'),
    'attributesMatchingTitle'   => ' ',
    'optionalAttributesTitle'   => MLI18n::gi()->get('attributes_matching_optional_attributes'),
    'optionalAttributeMatching' => ' ',
    'mandatoryFieldsInfo'       => MLI18n::gi()->get($marketplaceName . '_prepare_variations_mandatory_fields_info'),
    'requiredField'             => MLI18n::gi()->get('required_field'),
    'fixErrors'                 => MLI18n::gi()->get('fix_errors'),
    'additionalOptions'         => MLI18n::gi()->get('additional_options'),
    'freetext'                  => MLI18n::gi()->get('freetext', 'Enter custom value'),
    'submitButton'              => MLI18n::gi()->get('submit', 'Save'),
    'loading'                   => MLI18n::gi()->get('loading', 'Loading...'),
    'saveSuccess'               => MLI18n::gi()->get('attributeSaveSuccess'),
    'saveFailed'                => MLI18n::gi()->get('temu_attribute_save_error'),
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
);

// Decode HTML entities in base i18n strings (DE translations use HTML entities)
array_walk_recursive($aBaseI18n, function (&$value) {
    if (is_string($value)) {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
});

// Shared props (same for both sections)
$aSharedProps = array(
    'variationGroup'     => $variationGroup,
    'customIdentifier'   => $sCustomIdentifier,
    'marketplaceName'    => $marketplaceName,
    'shopAttributes'     => $aShopAttributes,
    'conditionalRules'   => array(), // Temu doesn't use conditional rules
    'neededFormFields'   => MLHttp::gi()->getNeededFormFields(),
    'debugMode'          => MLSetting::gi()->blDebug,
    // Temu opt-in (BUG-018): report real save failures (error toast, submit blocked)
    // instead of the unconditional success toast. Amazon/eBay keep the default (false).
    'strictSave'         => true,
);

// Variation section props
// Hide "Optional Attributes" sub-header for Variation section — the "Variation" title is sufficient
$aVariationI18n = array_merge($aBaseI18n, array(
    'requiredAttributesTitle' => html_entity_decode(
        MLI18n::gi()->get('temu_prepare_variation_title'),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    ),
    'optionalAttributesTitle' => ' ',
));
$aVariationProps = array_merge($aSharedProps, array(
    'marketplaceAttributes' => $aVariationAttributes,
    'savedValues'           => $aVariationSavedValues,
    'i18n'                  => $aVariationI18n,
    'apiNamespace'          => 'temuVariation', // expose instance-scoped helper → no global race
    'scrollToErrorEventName' => 'temu-variations-scroll-to-error',
));

// When all variation attributes are optional, PHP renders the title + note instead of React
if ($blAllVariationOptional && !empty($aVariationAttributes)) {
    $aVariationI18n['requiredAttributesTitle'] = ' ';
    $aVariationProps['i18n'] = $aVariationI18n;
}

// Category attributes section props
$aCategoryI18n = array_merge($aBaseI18n, array(
    'requiredAttributesTitle' => html_entity_decode(
        MLI18n::gi()->get($marketplaceName . '_prepare_category_dependent_title'),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    ),
));
$aCategoryProps = array_merge($aSharedProps, array(
    'marketplaceAttributes' => $aCategoryAttributes,
    'savedValues'           => $aCategorySavedValues,
    'i18n'                  => $aCategoryI18n,
    'scrollToErrorEventName' => 'temu-cat-attributes-scroll-to-error',
));

// Generate unique component IDs
$sHashSuffix        = md5($variationGroup . $sCustomIdentifier);
$sVariationId       = 'temu-variation-' . $sHashSuffix;
$sCategoryAttrId    = 'temu-catattr-' . $sHashSuffix;
?>

<!-- Variation section: selected optional attributes show as required (red bullet) + hide React dropdown -->
<style>
    #<?php echo $sVariationId; ?> .optional-attribute .attribute-label::after {
        content: ' \2022';
        color: #e31a1c;
        font-size: 18px;
        margin-left: 5px;
    }
    <?php if ($blAllVariationOptional): ?>
    #<?php echo $sVariationId; ?> .optional-attribute-selector-section {
        display: none;
    }
    #<?php echo $sVariationId; ?> .optional-attribute .remove-matching-row {
        display: none;
    }
    /* Hide React's empty headline row — PHP provides the unified section header */
    #<?php echo $sVariationId; ?> .optional-attributes-section > .headline {
        display: none;
    }
    /* Remove top margin/border from React table so it flows seamlessly below checkboxes */
    #<?php echo $sVariationId; ?> > .attributesTable {
        margin-top: 0;
    }
    <?php endif; ?>
</style>

<?php if (!empty($aVariationAttributes)): ?>
<?php if ($blAllVariationOptional): ?>
<?php
    // Build checkbox data for all-optional variation attributes
    $aVariationCheckboxes = array();
    foreach ($aVariationAttributes as $sKey => $aAttr) {
        $aVariationCheckboxes[] = array(
            'key'   => $sKey,
            'label' => isset($aAttr['value']) ? $aAttr['value'] : $sKey,
            'saved' => isset($aVariationSavedValues[$sKey]) && !empty($aVariationSavedValues[$sKey]['Code']),
        );
    }
?>
<!-- Unified Variation section: title + note + checkboxes + attribute rows in one visual block -->
<table class="attributesTable" style="width: 100%; border-collapse: collapse;">
    <tbody>
        <tr class="headline">
            <td colspan="4" class="section-header marketplace-header">
                <h4><?php echo html_entity_decode(MLI18n::gi()->get('temu_prepare_variation_title'), ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?></h4>
            </td>
        </tr>
        <tr>
            <td colspan="4" style="padding: 10px 15px;">
                <p style="margin: 0; color: #666; font-style: italic;">
                    <?php echo html_entity_decode(MLI18n::gi()->get('temu_prepare_variation_all_optional_note'), ENT_QUOTES | ENT_HTML5, 'UTF-8'); ?>
                </p>
            </td>
        </tr>
        <tr>
            <td colspan="4">
                <div id="temu-variation-checkboxes-<?php echo $sHashSuffix; ?>" class="temu-variation-checkboxes" style="padding: 10px 15px; display: flex; flex-wrap: wrap; gap: 8px 20px;">
                    <?php foreach ($aVariationCheckboxes as $aCheckbox): ?>
                    <label style="display: inline-flex; align-items: center; gap: 4px; cursor: pointer; font-size: 13px;">
                        <input type="checkbox"
                               class="temu-variation-checkbox"
                               data-variation-key="<?php echo htmlspecialchars($aCheckbox['key']); ?>"
                               <?php echo $aCheckbox['saved'] ? 'checked' : ''; ?>
                        />
                        <?php echo htmlspecialchars(html_entity_decode($aCheckbox['label'], ENT_QUOTES | ENT_HTML5, 'UTF-8')); ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </td>
        </tr>
    </tbody>
</table>
<?php endif; ?>

<!-- Variation Attributes React Container -->
<div id="<?php echo $sVariationId; ?>" class="temu-variations-react-container temu-variation-section">
    <div class="loading-placeholder">
        <p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($aCategoryAttributes)): ?>
<!-- Category Attributes React Container -->
<div id="<?php echo $sCategoryAttrId; ?>" class="temu-variations-react-container temu-catattr-section">
    <div class="loading-placeholder">
        <p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p>
    </div>
</div>
<?php endif; ?>
<br />
<!-- Initialize React Components -->
<script>
    <?php if (!empty($aVariationAttributes)): ?>
    window.MagnalisterVariationsHost.bootstrap({
        hostKey: 'temu-variation',
        configKey: 'temuVariation',
        validationErrorsKey: 'temuVariationValidationErrors',
        eventPrefix: 'temu-variations',
        displayName: 'Temu Variations',
        componentId: '<?php echo $sVariationId; ?>',
        props: <?php echo json_encode($aVariationProps + array('matchingView' => MLHelper::gi('AttributeMatchingView')->getProps($this)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>',
        formSelector: '.magnalisterForm',
        libraryNames: ['MagnalisterVariations', 'MagnalisterAmazonVariations'],
        componentNames: ['AmazonVariations'],
        validationPolicy: 'external',
        valuesKey: 'temuVariationCurrentValues'
    });

    var temuVariationValidationOptions = {
        componentId: '<?php echo $sVariationId; ?>',
        validationErrorsKey: 'temuVariationValidationErrors',
        scrollEventName: 'temu-variations-scroll-to-error',
        currentValuesKey: 'temuVariationCurrentValues'
    };
    <?php if ($blAllVariationOptional && !empty($aVariationAttributes)): ?>
    temuVariationValidationOptions.checkboxContainerId = 'temu-variation-checkboxes-<?php echo $sHashSuffix; ?>';
    temuVariationValidationOptions.checkboxRequiredMessage = <?php echo json_encode(
        html_entity_decode(MLI18n::gi()->get('temu_prepare_variation_specdetails_required'), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ); ?>;
    <?php endif; ?>
    window.MagnalisterTemuVariationsValidation.registerSection(
        'variations',
        temuVariationValidationOptions
    );
    <?php endif; ?>

    <?php if (!empty($aCategoryAttributes)): ?>
    window.MagnalisterVariationsHost.bootstrap({
        hostKey: 'temu-category-attributes',
        configKey: 'temuCatAttr',
        validationErrorsKey: 'temuCatAttrValidationErrors',
        eventPrefix: 'temu-cat-attributes',
        displayName: 'Temu Category Attributes',
        componentId: '<?php echo $sCategoryAttrId; ?>',
        props: <?php echo json_encode($aCategoryProps + array('matchingView' => MLHelper::gi('AttributeMatchingView')->getProps($this)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>',
        formSelector: '.magnalisterForm',
        libraryNames: ['MagnalisterVariations', 'MagnalisterAmazonVariations'],
        componentNames: ['AmazonVariations'],
        validationPolicy: 'external'
    });
    window.MagnalisterTemuVariationsValidation.registerSection('category-attributes', {
        componentId: '<?php echo $sCategoryAttrId; ?>',
        validationErrorsKey: 'temuCatAttrValidationErrors',
        scrollEventName: 'temu-cat-attributes-scroll-to-error'
    });
    <?php endif; ?>

    // Backward compatibility: expose a unified temuVariations config referencing either section
    window.magnalisterReactConfig.temuVariations = window.magnalisterReactConfig.temuVariation
        || window.magnalisterReactConfig.temuCatAttr
        || {};

    <?php if ($blAllVariationOptional && !empty($aVariationAttributes)): ?>
    // Variation checkbox selector: max 2 selections, add/remove via React API
    (function () {
        var VARIATION_MAX = 2;
        var containerId = '<?php echo $sVariationId; ?>';
        var checkboxContainerId = 'temu-variation-checkboxes-<?php echo $sHashSuffix; ?>';
        window.temuVariationCheckboxContainerId = checkboxContainerId;

        function getCheckboxes() {
            var container = document.getElementById(checkboxContainerId);
            return container ? container.querySelectorAll('.temu-variation-checkbox') : [];
        }

        function getCheckedCount() {
            var count = 0;
            var boxes = getCheckboxes();
            for (var i = 0; i < boxes.length; i++) {
                if (boxes[i].checked) count++;
            }
            return count;
        }

        function updateDisabledState() {
            var checkedCount = getCheckedCount();
            var boxes = getCheckboxes();
            for (var i = 0; i < boxes.length; i++) {
                // Disable unchecked checkboxes when max reached
                if (!boxes[i].checked) {
                    boxes[i].disabled = checkedCount >= VARIATION_MAX;
                }
            }
        }

        // Add a variation attribute by invoking the React selector's own onChange —
        // the exact handler a user click on "Select optional attribute" triggers.
        // The instance-scoped window helper (magnalisterAddOptionalAttribute_temuVariation)
        // is never reliably present: the bundle forwards apiNamespace to an outer
        // component but not to the inner one that registers the global, so it writes
        // the shared generic name (which the Category-Attributes section clobbers) and
        // never the namespaced one. So we reach the variation component's add path
        // directly and robustly via the React fiber instead of a global.
        function findVariationSelectProps() {
            var container = document.getElementById(containerId);
            if (!container) { return null; }
            function fiberOf(el) {
                for (var k in el) {
                    if (k.indexOf('__reactFiber$') === 0 || k.indexOf('__reactInternalInstance$') === 0) { return el[k]; }
                }
                return null;
            }
            var scope = container.querySelector('.optional-attribute-selector-container')
                     || container.querySelector('.optional-attribute-selector-section')
                     || container;
            var deeps = scope.querySelectorAll('input, div, span');
            for (var i = 0; i < deeps.length && i < 40; i++) {
                var f = fiberOf(deeps[i]), n = 0;
                while (f && n < 80) {
                    var p = f.memoizedProps;
                    if (p && typeof p === 'object'
                        && typeof p.onChange === 'function'
                        && Object.prototype.toString.call(p.options) === '[object Array]'
                        && p.options.length) {
                        for (var j = 0; j < p.options.length; j++) {
                            if (String(p.options[j].value).indexOf('variation_dim_') === 0) { return p; }
                        }
                    }
                    f = f.return; n++;
                }
            }
            return null;
        }

        // OptionalAttributeSelector renders a plain <select> below its react-select
        // threshold (10 options). Temu categories expose only a few variation
        // dimensions, so the NATIVE <select> is the branch that actually renders —
        // and the fiber walk above never matches it (its scope has only label/select/
        // option children, and a native <select> fiber carries no options array).
        // Drive the native <select> directly: set the value through the prototype's
        // native setter (so React's value tracker registers the change) and dispatch
        // a bubbling 'change', which is exactly what React's onChange listens for.
        function addVariationViaNativeSelect(key) {
            var container = document.getElementById(containerId);
            if (!container) { return false; }
            var scope = container.querySelector('.optional-attribute-selector-container')
                     || container.querySelector('.optional-attribute-selector-section')
                     || container;
            var sel = scope.querySelector('select.optional-attribute-selector');
            if (!sel) { return false; }
            var match = false;
            for (var o = 0; o < sel.options.length; o++) {
                if (String(sel.options[o].value) === String(key)) { match = true; break; }
            }
            if (!match) { return false; }
            var proto = window.HTMLSelectElement && window.HTMLSelectElement.prototype;
            var desc = proto && Object.getOwnPropertyDescriptor(proto, 'value');
            if (desc && desc.set) { desc.set.call(sel, String(key)); } else { sel.value = String(key); }
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            return true;
        }

        function addVariation(key, retries) {
            retries = retries || 0;
            // Native <select> branch (the one Temu actually renders) first...
            if (addVariationViaNativeSelect(key)) { return; }
            // ...then the react-select branch (>= 10 options) via the React fiber.
            var props = findVariationSelectProps();
            if (props) {
                for (var i = 0; i < props.options.length; i++) {
                    if (String(props.options[i].value) === String(key)) {
                        try { props.onChange(props.options[i], { action: 'select-option', option: props.options[i] }); } catch (e) {}
                        return;
                    }
                }
            }
            // React may still be mounting the selector — retry briefly.
            if (retries < 50) { setTimeout(function () { addVariation(key, retries + 1); }, 100); }
        }

        function removeVariation(key) {
            // Click React's remove button for this attribute
            var row = document.querySelector('#' + containerId + ' tr[data-attribute-key="' + key + '"] .remove-matching-row');
            if (row) {
                row.click();
            }
        }

        function handleCheckboxChange(e) {
            var checkbox = e.target;
            var key = checkbox.getAttribute('data-variation-key');

            if (checkbox.checked) {
                addVariation(key);
            } else {
                removeVariation(key);
            }

            updateDisabledState();
        }

        // Bind event listeners
        function init() {
            var boxes = getCheckboxes();
            for (var i = 0; i < boxes.length; i++) {
                boxes[i].addEventListener('change', handleCheckboxChange);
            }
            updateDisabledState();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
    <?php endif; ?>
</script>
