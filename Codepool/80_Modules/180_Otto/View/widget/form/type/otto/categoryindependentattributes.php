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
 * React-based Otto Category-Independent Attributes Component
 * Renders GPSR, Brand, EAN, BulletPoints, etc. via React instead of jQuery/PHP.
 *
 * @var ML_Form_Controller_Widget_Form_VariationsAbstract $this
 * @var array $aField
 */

if (!class_exists('ML', false)) throw new Exception();

$marketplaceName = MLModule::gi()->getMarketPlaceName();
$sVariationGroup = 'category_independent_attributes';
$sCustomIdentifier = $this->getCustomIdentifier();

// Get shop attributes
list($aShopCustomAttributes, $aShopAttributes) = $this->initializeShopAttributeSelections($this->getShopAttributes());

// Get Otto category-independent marketplace attributes (GPSR, Brand, EAN, etc.)
$aMPAttributes = $this->getMPCategoryIndependentAttributes($sVariationGroup);

// Get saved attribute values (ensure it's always an array, never null)
$aSavedValues = $this->getAttributeValues($sVariationGroup, $sCustomIdentifier);
if (!is_array($aSavedValues)) {
    $aSavedValues = array();
}

// Apply default shop attribute selections for attributes with no saved value.
// This replicates the old jQuery/PHP UI behavior where certain attributes
// (BulletPoints, EAN, Manufacturer, Brand, etc.) are pre-selected.
foreach ($aMPAttributes as $key => $attr) {
    $hasCode = !empty($aSavedValues[$key]) && !empty($aSavedValues[$key]['Code']);
    if (!$hasCode) {
        $defaultCode = '';
        if ($key === current(unpack('H*', 'BulletPoints'))) {
            $defaultCode = MLProduct::factory()->getBulletPointDefaultField();
        } elseif ($key === current(unpack('H*', 'EAN'))) {
            $defaultCode = MLProduct::factory()->getEanDefaultField();
        } elseif ($key === current(unpack('H*', 'Manufacturer'))) {
            $defaultCode = MLProduct::factory()->getManufacturerDefaultField();
        } elseif ($key === current(unpack('H*', 'ManufacturerPartNumber'))) {
            $defaultCode = MLProduct::factory()->getManufacturerPartNumberDefaultField();
        } elseif ($key === current(unpack('H*', 'Brand'))) {
            $defaultCode = MLProduct::factory()->getBrandDefaultField();
        } elseif ($key === current(unpack('H*', 'SuggestedRetailPrice'))) {
            $defaultCode = MLProduct::factory()->getSuggestedRetailPriceDefaultField();
        }

        if (!empty($defaultCode)) {
            if (!isset($aSavedValues[$key])) {
                $aSavedValues[$key] = array();
            }
            $aSavedValues[$key]['Code'] = $defaultCode;
        }
    }
}

// Prepare React component props
$reactProps = array(
    'variationGroup' => $sVariationGroup,
    'customIdentifier' => $sCustomIdentifier,
    'marketplaceName' => $marketplaceName,
    'shopAttributes' => $aShopAttributes,
    'marketplaceAttributes' => $aMPAttributes,
    'savedValues' => $aSavedValues,
    'conditionalRules' => array(),
    'neededFormFields' => MLHttp::gi()->getNeededFormFields(),
    'debugMode' => MLSetting::gi()->blDebug,
    'strictSave' => true,
    'apiNamespace' => 'otto-catindep',
    'scrollToErrorEventName' => 'otto-catindep-scroll-to-error',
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
        'customAttributesTitle' => MLI18n::gi()->get('attributes_matching_custom_attributes'),
        'customAttributeMatching' => MLI18n::gi()->get('attributes_matching_title'),
        'multiselectHint' => MLI18n::gi()->get($marketplaceName . '_prepare_variations_multiselect_hint', 'This attribute supports multiple values. You can select multiple marketplace values for each shop value.'),
        'dateFormatLabel'            => MLI18n::gi()->get('form_type_attributematch_date_format_label'),
        'dateFormatIso'              => MLI18n::gi()->get('form_type_attributematch_date_format_iso'),
        'dateFormatDe'               => MLI18n::gi()->get('form_type_attributematch_date_format_de'),
        'dateFormatUs'               => MLI18n::gi()->get('form_type_attributematch_date_format_us'),
        'dateFormatUk'               => MLI18n::gi()->get('form_type_attributematch_date_format_uk'),
    )
);

// Generate unique component ID (different from category-dependent to avoid conflicts)
$componentId = 'otto-catindep-' . md5($sVariationGroup . $sCustomIdentifier);
?>

<!-- React Component Container for Category-Independent Attributes -->
<?php if ($this instanceof ML_Form_Controller_Widget_Form_VariationsAbstract) { ?>
<input type="hidden" name="ml[reactMatching]" value="1" />
<?php } ?>
<div id="<?php echo $componentId; ?>" class="otto-variations-react-container">
    <div class="loading-placeholder">
        <p><?php echo MLI18n::gi()->get('loading', 'Loading...'); ?></p>
    </div>
</div>

<!-- Initialize React Component -->
<script>
    (function bootstrapOttoCategoryIndependentHost() {
        window.MagnalisterVariationsHost.bootstrap({
            hostKey: 'otto-catindep',
            configKey: 'ottoCatIndep',
            validationErrorsKey: 'ottoCatIndepValidationErrors',
            eventPrefix: 'otto-catindep',
            displayName: 'Otto Category-Independent Attributes',
            componentId: '<?php echo $componentId; ?>',
            props: <?php echo json_encode($reactProps + array('matchingView' => MLHelper::gi('AttributeMatchingView')->getProps($this)), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
            apiEndpoint: '<?php echo MLHttp::gi()->getCurrentUrl(); ?>',
            formSelector: '.magnalisterForm'
        });
    })();
</script>
