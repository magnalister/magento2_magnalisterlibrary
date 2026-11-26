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
 * Free text input for a separator character, with clickable suggestions.
 *
 * A separator is hard to type and impossible to read: "," and ", " look identical in a text
 * field, yet only the second one keeps German/French/Spanish decimal numbers ("10,5 cm") and
 * English thousands ("1,000 mAh") intact. This widget therefore
 *   - offers the sensible values as chips that fill the field on click,
 *   - renders every whitespace character with a visible marker, and
 *   - previews live how a sample text would be split with the current value.
 *
 * Whitespace is encoded as HTML entities in every attribute so that neither an HTML minifier
 * nor a copy/paste round trip can silently swallow a leading or trailing space.
 *
 * @var array $aField
 */

if (!class_exists('ML', false)) {
    throw new Exception();
}

MLSettingRegistry::gi()->addJs('jquery.magnalister.form.separatorinput.js');
MLSetting::gi()->add('aCss', 'magnalister.form.separatorinput.css', true);

/** @var ML_Modul_Helper_String $oStringHelper */
$oStringHelper = MLHelper::gi('String');

$sSeparator = (isset($aField['value']) && is_scalar($aField['value']) && $aField['value'] !== '')
    ? (string)$aField['value']
    : ML_Modul_Helper_String::DEFAULT_SEPARATOR;

/*
 * The values are characters and therefore language independent — only the labels are translated.
 * ", " is flagged as recommended because a decimal comma (de/fr/es) and a thousands comma (en)
 * are never followed by a space, which makes it the only value that is safe in all four languages.
 * " ;" with a non-breaking space exists because French typography puts U+00A0 before a semicolon.
 */
$aSuggestions = array(
    array('value' => ',', 'i18n' => 'comma'),
    array('value' => ', ', 'i18n' => 'comma_space', 'recommended' => true),
    array('value' => ';', 'i18n' => 'semicolon'),
    array('value' => '; ', 'i18n' => 'semicolon_space'),
    array('value' => ' ; ', 'i18n' => 'spaced_semicolon'),
    array('value' => "\xC2\xA0;", 'i18n' => 'nbsp_semicolon'),
    array('value' => '|', 'i18n' => 'pipe'),
    array('value' => '\n', 'i18n' => 'newline'),
);

$sSample = !empty($aField['i18n']['sample'])
    ? $aField['i18n']['sample']
    : MLI18n::gi()->get('form_type_separatorinput_sample');
$iPreviewLimit = isset($aField['previewlimit']) ? (int)$aField['previewlimit'] : 5;

/**
 * Escapes a value for an HTML attribute and keeps whitespace visible to the browser but
 * invisible to whitespace-collapsing tooling.
 */
$fEncodeAttribute = function ($sRaw) {
    $sEncoded = htmlspecialchars($sRaw, ENT_COMPAT);

    return str_replace(
        array("\xC2\xA0", "\xE2\x80\xAF", ' ', "\t"),
        array('&#160;', '&#8239;', '&#32;', '&#9;'),
        $sEncoded
    );
};

/**
 * Renders a value for the backdrop that sits behind the text field: every whitespace character
 * becomes a coloured block, everything else is plain text. The input itself is transparent, so
 * the blocks show through underneath the real characters — that is the only way to make a
 * trailing space visible inside a text field.
 *
 * Only real spaces can occur here: a newline or tab separator is stored as the escape "\n" / "\t"
 * and therefore shows up as two ordinary characters.
 */
$fHighlight = function ($sRaw) {
    $aWhitespace = array(
        ' ' => 'ml-separatorinput__ws',
        "\xC2\xA0" => 'ml-separatorinput__ws ml-separatorinput__ws--nbsp',
        "\xE2\x80\xAF" => 'ml-separatorinput__ws ml-separatorinput__ws--nbsp',
    );

    $sOut = '';
    $aChars = preg_split('//u', $sRaw, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($aChars as $sChar) {
        $sOut .= isset($aWhitespace[$sChar])
            ? '<span class="'.$aWhitespace[$sChar].'">'.$sChar.'</span>'
            : htmlspecialchars($sChar, ENT_COMPAT);
    }

    return $sOut;
};

/**
 * Renders a separator so a human can see what it actually consists of.
 */
$fVisualise = function ($sRaw) {
    $sVisible = str_replace(
        array("\xC2\xA0", "\xE2\x80\xAF", ' ', '\n', '\t'),
        array("\xE2\x8D\xBD", "\xE2\x8D\xBD", "\xE2\x90\xA3", "\xE2\x86\xB5", "\xE2\x87\xA5"),
        $sRaw
    );

    return htmlspecialchars($sVisible, ENT_COMPAT);
};

$aPreview = array_slice($oStringHelper->splitBySeparator($sSample, $sSeparator), 0, $iPreviewLimit);

$aCssClasses = array('fullwidth', 'ml-separatorinput__input');
if (!empty($aField['cssclasses']) && is_array($aField['cssclasses'])) {
    $aCssClasses = array_merge($aCssClasses, $aField['cssclasses']);
}
if (!empty($aField['cssclass'])) {
    $aCssClasses[] = $aField['cssclass'];
}
?>
<div class="ml-separatorinput" data-ml-separatorinput
     data-sample="<?php echo $fEncodeAttribute($sSample); ?>"
     data-preview-limit="<?php echo $iPreviewLimit; ?>">

    <div class="ml-separatorinput__field">
        <div class="ml-separatorinput__backdrop" aria-hidden="true"><span
                class="ml-separatorinput__backdrop-text"><?php echo $fHighlight($sSeparator); ?></span></div>
        <input class="<?php echo implode(' ', $aCssClasses); ?>"
               type="text"
            <?php echo isset($aField['id']) ? 'id="'.$aField['id'].'"' : ''; ?>
               name="<?php echo MLHttp::gi()->parseFormFieldName($aField['name']); ?>"
               value="<?php echo $fEncodeAttribute($sSeparator); ?>"
               maxlength="<?php echo isset($aField['maxlength']) ? (int)$aField['maxlength'] : 10; ?>"
               spellcheck="false"
               autocomplete="off"
            <?php echo (array_key_exists('disabled', $aField) && $aField['disabled']) ? 'disabled="disabled"' : ''; ?> />
    </div>

    <div class="ml-separatorinput__chips">
        <span class="ml-separatorinput__chips-label"><?php
            echo MLI18n::gi()->get('form_type_separatorinput_suggestions');
        ?></span>
        <?php foreach ($aSuggestions as $aSuggestion) {
            $sLabel = MLI18n::gi()->get('form_type_separatorinput_chip_'.$aSuggestion['i18n']);
            $blRecommended = !empty($aSuggestion['recommended']);
            ?>
            <button type="button"
                    class="ml-separatorinput__chip<?php echo $blRecommended ? ' ml-separatorinput__chip--recommended' : ''; ?>"
                    data-value="<?php echo $fEncodeAttribute($aSuggestion['value']); ?>"
                    title="<?php echo htmlspecialchars($sLabel, ENT_COMPAT); ?>">
                <code class="ml-separatorinput__chip-marker"><?php echo $fVisualise($aSuggestion['value']); ?></code>
                <span class="ml-separatorinput__chip-label"><?php echo htmlspecialchars($sLabel, ENT_COMPAT); ?></span>
            </button>
        <?php } ?>
    </div>

    <div class="ml-separatorinput__preview">
        <span class="ml-separatorinput__preview-label"><?php
            echo MLI18n::gi()->get('form_type_separatorinput_preview');
        ?></span>
        <ol class="ml-separatorinput__preview-list">
            <?php foreach ($aPreview as $sPart) { ?>
                <li<?php echo $sPart === '' ? ' class="ml-separatorinput__preview-empty"' : ''; ?>><?php
                    echo $sPart === '' ? '&mdash;' : htmlspecialchars($sPart, ENT_COMPAT);
                ?></li>
            <?php } ?>
        </ol>
    </div>
</div>
<?php
if (array_key_exists('i18n', $aField) && is_array($aField['i18n'])
    && array_key_exists('tooltip', $aField['i18n']) && $aField['i18n']['tooltip']
) {
    $tooltipField = $aField;
    $tooltipField['type'] = 'tooltip';
    $this->includeType($tooltipField);
}
