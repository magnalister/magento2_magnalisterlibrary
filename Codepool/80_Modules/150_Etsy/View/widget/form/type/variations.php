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
 * React-based Etsy Variations Component Integration
 * Supports custom attributes (user-defined attribute names from shop attributes)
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

// Get Etsy marketplace attributes
$aMPAttributes = $this->getMPVariationAttributes($variationGroup);

// Get saved attribute values (ensure it's always an array, never null)
$aSavedValues = $this->getAttributeValues($variationGroup, $sCustomIdentifier);
if (!is_array($aSavedValues)) {
    $aSavedValues = array();
}

// Get category details (for any additional metadata)
$aCategoryDetails = $this->callGetCategoryDetails($variationGroup);

// Prepare React component props
$reactProps = array(
    'variationGroup' => $variationGroup,
    'customIdentifier' => $sCustomIdentifier,
    'marketplaceName' => $marketplaceName,
    'shopAttributes' => $aShopAttributes,
    'marketplaceAttributes' => $aMPAttributes,
    'savedValues' => $aSavedValues,
    'conditionalRules' => array(), // Etsy doesn't use conditional rules
    'neededFormFields' => MLHttp::gi()->getNeededFormFields(),
    'debugMode' => MLSetting::gi()->blDebug,
    // Etsy: Enable custom attributes section
    'enableCustomAttributes' => MLFormHelper::getPrepareAMCommonInstance()->hasCustomAttributeDefinitions($aMPAttributes),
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
        'requiredAttributesTitle'   => MLI18n::gi()->get('attributes_matching_required_attributes'),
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
        'saveFailed' => MLI18n::gi()->get('save_failed', 'Save failed'),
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
        // Custom attributes i18n
        'customAttributesTitle' => MLI18n::gi()->get('attributes_matching_custom_attributes'),
        'customAttributeMatching' => MLI18n::gi()->get('attributes_matching_title'),
        // Multiselect support
        'multiselectHint' => MLI18n::gi()->get($marketplaceName . '_prepare_variations_multiselect_hint', 'This attribute supports multiple values. You can select multiple marketplace values for each shop value.'),
        // Date format selector
        'dateFormatLabel'            => MLI18n::gi()->get('form_type_attributematch_date_format_label'),
        'dateFormatIso'              => MLI18n::gi()->get('form_type_attributematch_date_format_iso'),
        'dateFormatDe'               => MLI18n::gi()->get('form_type_attributematch_date_format_de'),
        'dateFormatUs'               => MLI18n::gi()->get('form_type_attributematch_date_format_us'),
        'dateFormatUk'               => MLI18n::gi()->get('form_type_attributematch_date_format_uk'),
    )
);

// Titles for Etsy's separate variation and "Extra_" product-attribute groups.
// Each legacy legend is an array [0 => title, 1 => attributes-matching-title].
$variationLegend = isset($i18n['legend']['variationmatchingoptional']) ? $i18n['legend']['variationmatchingoptional'] : '';
$optionalVariationAttributesTitle = is_array($variationLegend)
    ? (isset($variationLegend[0]) ? $variationLegend[0] : '')
    : $variationLegend;
$extraLegend = isset($i18n['legend']['variationmatchingoptionalextra']) ? $i18n['legend']['variationmatchingoptionalextra'] : '';
$optionalExtraAttributesTitle = is_array($extraLegend)
    ? (isset($extraLegend[0]) ? $extraLegend[0] : '')
    : $extraLegend;
$reactProps['enableExtraAttributes'] = true;
$reactProps['i18n']['optionalAttributesTitle'] = $optionalVariationAttributesTitle;
$reactProps['i18n']['optionalExtraAttributesTitle'] = $optionalExtraAttributesTitle;
$reactProps['i18n']['optionalExtraAttributeMatching'] = ' ';

// Distinct titles for the two "add optional attribute" selectors: one for variation
// attributes, one for the "Extra_" product attributes (mirrors the legacy two-selectbox UI).
$reactProps['i18n']['addOptionalVariationAttribute'] = $optionalVariationAttributesTitle;
$reactProps['i18n']['addOptionalProductAttribute'] = $optionalExtraAttributesTitle;

// Generate unique component ID
$componentId = 'etsy-variations-' . md5($variationGroup . $sCustomIdentifier);
?>

<!-- React Component Container -->
<div id="<?php echo $componentId; ?>" class="etsy-variations-react-container">
    <!-- Fallback content while React loads -->
    <div class="loading-placeholder">
        <p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p>
    </div>
</div>

<!-- Initialize React Component -->
<script>
    window.MagnalisterVariationsHost.bootstrap({
        hostKey: 'etsy-variations',
        configKey: 'etsyVariations',
        validationErrorsKey: 'etsyVariationsValidationErrors',
        eventPrefix: 'etsy-variations',
        displayName: 'Etsy Variations',
        componentId: '<?php echo $componentId; ?>',
        props: <?php echo json_encode($reactProps + array('matchingView' => MLHelper::gi('AttributeMatchingView')->getProps($this)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>',
        formSelector: '.magnalisterForm',
        libraryNames: ['MagnalisterVariations', 'MagnalisterAmazonVariations'],
        componentNames: ['AmazonVariations'],
        validationPolicy: 'errors-only'
    });
</script>
