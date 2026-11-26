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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

if (!class_exists('ML', false))
    throw new Exception();

if (isset($aField['postname']) && isset($aField['ajax']['duplicated'])) {
    // this means filed is inside "duplicate" control and this is ajax call.
    // field inside "duplicate" has "[X]" which was deleted in ajax handler function (callAjaxGetField)
    // we need that name because of this suffix in order to generate proper name of child controls
    $aField['name'] = $aField['postname'];
}

// Amazon's shipping method variant delegates here and differs only in these two settings.
$sSrcKey = isset($aField['srcKey']) ? $aField['srcKey'] : 'marketplaceCarrier';
$sSrcType = isset($aField['srcType']) ? $aField['srcType'] : 'select';

// A matching field inside a "duplicate" control carries a two dimensional value, so the row
// index has to be parsed back out of the field name (expected format: field[__name__][x]).
$aRow = isset($aField['value']) ? $aField['value'] : '';
if (is_array($aRow) && is_array(reset($aRow))) {
    $aPostName = explode('][', $aField['name']);
    $iRowKey = (int)rtrim(end($aPostName), ']');
    $aRow = isset($aRow[$iRowKey]) ? $aRow[$iRowKey] : reset($aRow);
}
if (!is_array($aRow)) {
    $aRow = array();
}

// A row stored before match modes existed has no matchMode and is exact.
$sMode = isset($aRow['matchMode']) ? (string)$aRow['matchMode'] : 'exact';
if (!in_array($sMode, array('exact', 'startswith', 'contains', 'any'), true)) {
    $sMode = 'exact';
}
$bIsExact = ($sMode === 'exact');
$bIsPattern = ($sMode === 'startswith' || $sMode === 'contains');

?>
<?php
// Emitted once per page. Inline rather than in a stylesheet so the widget needs no new
// resource file -- a newly added CSS file would be invisible until magnalister's cached
// resource index is rebuilt by an "after update" run.
if (!defined('ML_CARRIERMATCH_STYLE_EMITTED')) {
    define('ML_CARRIERMATCH_STYLE_EMITTED', 1);
    ?>
    <style>
        .ml-carriermatch {
            display: grid;
            grid-template-columns: minmax(0, 34fr) minmax(0, 22fr) minmax(0, 44fr);
            width: 100%;
        }
        .ml-carriermatch > div { min-width: 0; padding: 4px 6px; box-sizing: border-box; }
        .ml-carriermatch-head { font-weight: bold; }
        .ml-carriermatch select,
        .ml-carriermatch input[type="text"] { width: 100%; max-width: 100%; min-width: 0; box-sizing: border-box; }
        /* The framework renders this widget inside a fixed-size ".ml-subfield-field-container"
           (display:flex; flex:0 0 auto; min-width:fit-content), which never grows or shrinks
           and always sizes to the widget's own content width -- overflowing narrow screens and
           leaving a large gap on wide ones. Nothing inside the widget can override an ancestor's
           flex rule, so these rules reach up via :has() and make the container (and the span the
           framework places between the container and the widget) flexible again, but only for
           containers that actually hold this widget. Browsers without :has() support simply
           ignore both rules, leaving today's behaviour unchanged. */
        .ml-subfield-field-container:has(.ml-carriermatch) { flex: 1 1 auto !important; min-width: 0 !important; }
        .ml-subfield-field-container:has(.ml-carriermatch) > span { flex: 1 1 auto !important; min-width: 0 !important; }
    </style>
    <?php
}
?>
<div class="ml-carriermatch<?php echo isset($aField['cssclasses']) ? ' '.implode(' ', $aField['cssclasses']) : '' ?>">
    <?php if (!empty($aField['i18n']['matching']['titlesrc']) || !empty($aField['i18n']['matching']['titledst'])) { ?>
        <div class="ml-carriermatch-head"><?php echo $aField['i18n']['matching']['titlesrc']; ?></div>
        <div class="ml-carriermatch-head"><?php echo MLI18n::gi()->get('form_type_carriermatch_mode_title'); ?></div>
        <div class="ml-carriermatch-head"><?php echo $aField['i18n']['matching']['titledst']; ?></div>
    <?php } ?>
    <div>
        <?php
        $aSrc = array(
            'name' => $aField['name'].'['.$sSrcKey.']',
            'type' => $sSrcType,
            'i18n' => array(),
            'required' => true,
            'value' => isset($aRow[$sSrcKey])
                ? $aRow[$sSrcKey]
                : ($sSrcType === 'select' ? key($aField['valuessrc']) : ''),
        );
        if ($sSrcType === 'select') {
            $aSrc['values'] = $aField['valuessrc'];
        }
        if (isset($aField['error'])) {
            $aSrc['cssclasses'] = array('error');
        }
        $this->includeType($aSrc);
        ?>
    </div>
    <div>
        <?php
        $this->includeType(array(
            'name' => $aField['name'].'[matchMode]',
            'type' => 'select',
            // select.php's tooltip re-render (see its check on $aField['i18n']['tooltip']) targets
            // the field by id via jQuery -- an id is required for the hover handler to bind to
            // anything at all, so one is set here just like sibling ad-hoc fields elsewhere do
            // (e.g. attributematch.php's "$sId . '_field_select'").
            'id' => $aField['id'].'_mode',
            'i18n' => array('tooltip' => MLI18n::gi()->get('form_type_carriermatch_mode_help')),
            'required' => true,
            'cssclasses' => array('ml-carriermatch-mode'),
            'values' => array(
                'exact' => MLI18n::gi()->get('form_type_carriermatch_mode_exact'),
                'startswith' => MLI18n::gi()->get('form_type_carriermatch_mode_startswith'),
                'contains' => MLI18n::gi()->get('form_type_carriermatch_mode_contains'),
                'any' => MLI18n::gi()->get('form_type_carriermatch_mode_any'),
            ),
            'value' => $sMode,
        ));
        ?>
    </div>
    <div>
        <div class="ml-carriermatch-exact"<?php echo $bIsExact ? '' : ' style="display:none;"' ?>>
            <?php
            // Exact mode compares the shop shipping method ID, so this stays the select
            // filled from getShopShippingModuleValues().
            $aShopSelect = array(
                'name' => $aField['name'].'[shopCarrier]',
                'type' => 'select',
                'i18n' => array(),
                'required' => $bIsExact,
                'values' => $aField['valuesdst'],
                'value' => isset($aRow['shopCarrier']) ? $aRow['shopCarrier'] : key($aField['valuesdst']),
            );
            if (isset($aField['error'])) {
                $aShopSelect['cssclasses'] = array('error');
            }
            $this->includeType($aShopSelect);
            ?>
        </div>
        <div class="ml-carriermatch-pattern"<?php echo $bIsPattern ? '' : ' style="display:none;"' ?>>
            <?php
            // Partial modes compare the shipping method NAME, so the merchant types a
            // fragment instead of picking an ID from a list that may not contain it.
            $this->includeType(array(
                'name' => $aField['name'].'[shopPattern]',
                'type' => 'string',
                'i18n' => array(),
                'required' => $bIsPattern,
                'placeholder' => MLI18n::gi()->get('form_type_carriermatch_pattern_placeholder'),
                'value' => isset($aRow['shopPattern']) ? $aRow['shopPattern'] : '',
            ));
            ?>
        </div>
    </div>
</div>
