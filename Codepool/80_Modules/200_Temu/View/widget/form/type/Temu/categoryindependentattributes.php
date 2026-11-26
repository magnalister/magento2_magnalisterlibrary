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
 * React-based Temu Category-Independent Attributes Component Integration
 * Renders category-independent attribute matching (Brand, EAN, etc.) via React
 *
 * @var ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract|ML_Form_Controller_Widget_Form_VariationsAbstract $this
 * @var array $aField
 */

if (!class_exists('ML', false)) throw new Exception();

$marketplaceName = MLModule::gi()->getMarketPlaceName();
$variationGroup = 'category_independent_attributes';
$sCustomIdentifier = $this->getCustomIdentifier();
$i18n = $this->getFormArray('aI18n');

// Get shop attributes
list($aShopCustomAttributes, $aShopAttributes) = $this->initializeShopAttributeSelections($this->getShopAttributes());

// Get Temu category-independent marketplace attributes
$aMPAttributes = $this->getMPCategoryIndependentAttributes($variationGroup);

// Keep marketplace attribute values so React can render dropdowns for 'select' type attributes.
// Without values, AmazonValueSelector falls back to a text input instead of a dropdown.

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

// Prepare React component props
$reactProps = array(
    'variationGroup' => $variationGroup,
    'customIdentifier' => $sCustomIdentifier,
    'marketplaceName' => $marketplaceName,
    'shopAttributes' => $aShopAttributes,
    'marketplaceAttributes' => $aMPAttributes,
    'savedValues' => $aSavedValues,
    'conditionalRules' => array(), // Not applicable for category-independent attributes
    'neededFormFields' => MLHttp::gi()->getNeededFormFields(),
    'debugMode' => MLSetting::gi()->blDebug,
    // Temu opt-in (BUG-018): report real save failures (error toast, submit blocked)
    // instead of the unconditional success toast. Amazon/eBay keep the default (false).
    'strictSave' => true,
    'scrollToErrorEventName' => 'temu-ci-attributes-scroll-to-error',
    'i18n' => array(
        'dontUse' => MLI18n::gi()->get('dont_use', "Don't use"),
        'webShopAttribute' => MLI18n::gi()->get('attributes_matching_web_shop_attribute'),
        'pleaseSelect' => MLI18n::gi()->get('form_select_option_firstoption'),
        'enterFreetext' => MLI18n::gi()->get('enterFreetext', 'Enter custom value'),
        'useAttributeValue' => MLI18n::gi()->get('use_attribute_value'),
        'selectAmazonValue' => MLI18n::gi()->get('form_select_option_firstoption'),
        'enterAmazonValue' => MLI18n::gi()->get('enter_marketplace_value', 'Enter marketplace value'),
        'useShopValues' => MLI18n::gi()->get('use_shop_values', 'Use shop values'),
        'shopValue' => MLI18n::gi()->get('shop_value', 'Shop Value'),
        'marketplaceValue' => MLI18n::gi()->get('marketplace_value', 'Marketplace Value'),
        'autoMatching' => MLI18n::gi()->get('auto_matching', 'Auto Matching'),
        'manualMatching' => MLI18n::gi()->get('manual_matching', 'Manual Matching'),
        'requiredAttributesTitle' => MLI18n::gi()->get($marketplaceName . '_prepare_category_independent_title'),
        'attributesMatchingTitle'   => ' ',
        'optionalAttributesTitle'   => MLI18n::gi()->get('attributes_matching_optional_attributes'),
        'optionalAttributeMatching' => ' ',
        'mandatoryFieldsInfo' => MLI18n::gi()->get($marketplaceName . '_prepare_variations_mandatory_fields_info'),
        'requiredField' => MLI18n::gi()->get('required_field'),
        'fixErrors' => MLI18n::gi()->get('fix_errors'),
        'additionalOptions' => MLI18n::gi()->get('additional_options'),
        'freetext' => MLI18n::gi()->get('freetext', 'Enter custom value'),
        'submitButton' => MLI18n::gi()->get('submit', 'Save'),
        'loading' => MLI18n::gi()->get('loading', 'Loading...'),
        'saveSuccess'               => MLI18n::gi()->get('attributeSaveSuccess'),
        'saveFailed' => MLI18n::gi()->get('temu_attribute_save_error'),
        'validationFailed' => MLI18n::gi()->get('validation_failed', 'Validation failed'),
        'clearAllMatchings' => MLI18n::gi()->get('clear_all_matchings'),
        'makeCustomEntry' => MLI18n::gi()->get('make_custom_entry'),
        'enterCustomAmazonValue' => MLI18n::gi()->get('enter_custom_marketplace_value', 'Enter custom value'),
        'useShopValuesCheckbox' => MLI18n::gi()->get('AttributeMatching_AutoMatching_UseShopValue'),
        'useShopValuesDescription' => MLI18n::gi()->get('useShopValuesDescription'),
        'addOptionalAttribute' => MLI18n::gi()->get('addOptionalAttribute'),
        'selectOptionalAttribute' => MLI18n::gi()->get('selectOptionalAttribute'),
        'valueMatchingDescription'  => MLI18n::gi()->get('valueMatchingDescription'),
        'autoMatchResults'          => MLI18n::gi()->get('autoMatchResults'),
        'exactMatches'              => MLI18n::gi()->get('exactMatches'),
        'noMatches'                 => MLI18n::gi()->get('noMatches'),
        'valueMatchingTitle'        => MLI18n::gi()->get('valueMatchingTitle'),
        'shopValueColumn'           => MLI18n::gi()->get('shopValueColumn', 'Shop Value'),
        'amazonValueColumn'         => MLI18n::gi()->get('amazonValueColumn', 'Marketplace Value'),
        'dateFormatLabel'            => MLI18n::gi()->get('form_type_attributematch_date_format_label'),
        'dateFormatIso'              => MLI18n::gi()->get('form_type_attributematch_date_format_iso'),
        'dateFormatDe'               => MLI18n::gi()->get('form_type_attributematch_date_format_de'),
        'dateFormatUs'               => MLI18n::gi()->get('form_type_attributematch_date_format_us'),
        'dateFormatUk'               => MLI18n::gi()->get('form_type_attributematch_date_format_uk'),
    )
);

// Decode HTML entities in i18n strings recursively.
// magnalister DE translations use HTML entities (e.g. &uuml;, &auml;) intended for HTML rendering.
// React auto-escapes `{string}` interpolations, so entities would otherwise render literally.
if (isset($reactProps['i18n']) && is_array($reactProps['i18n'])) {
    array_walk_recursive($reactProps['i18n'], function (&$value) {
        if (is_string($value)) {
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    });
}

// Generate unique component ID
$componentId = 'temu-ci-attributes-' . md5($variationGroup . $sCustomIdentifier);
?>

<!-- React Component Container -->
<div id="<?php echo $componentId; ?>" class="temu-ci-attributes-react-container">
    <!-- Fallback content while React loads -->
    <div class="loading-placeholder">
        <p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p>
    </div>
</div>

<!-- Initialize React Component -->
<script>
    (function bootstrapTemuCategoryIndependentHost() {
        window.MagnalisterVariationsHost.bootstrap({
            hostKey: 'temu-category-independent-attributes',
            configKey: 'temuCIAttributes',
            validationErrorsKey: 'temuCIAttributesValidationErrors',
            eventPrefix: 'temu-ci-attributes',
            displayName: 'Temu Category-Independent Attributes',
            componentId: '<?php echo $componentId; ?>',
            props: <?php echo json_encode($reactProps + array('matchingView' => MLHelper::gi('AttributeMatchingView')->getProps($this)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>',
            formSelector: '.magnalisterForm',
            libraryNames: ['MagnalisterVariations', 'MagnalisterAmazonVariations'],
            componentNames: ['AmazonVariations'],
            validationPolicy: 'external'
        });

        window.MagnalisterTemuVariationsValidation.registerSection('category-independent', {
            componentId: '<?php echo $componentId; ?>',
            validationErrorsKey: 'temuCIAttributesValidationErrors',
            scrollEventName: 'temu-ci-attributes-scroll-to-error'
        });
    })();
</script>
