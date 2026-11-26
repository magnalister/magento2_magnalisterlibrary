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
 * Masked input for secrets that must stay readable enough to be identified.
 *
 * Unlike 'string' the raw value never reaches the DOM: only a mask is rendered that
 * keeps the last few characters visible, which is enough to tell one account from
 * another in a support case without exposing the credential in screenshots, screen
 * shares or secondary admin sessions.
 *
 * Unlike 'password' the value is not replaced by a sentinel on submit. The hidden
 * input carries no name attribute until the merchant actually edits the field, so an
 * untouched field is simply absent from the POST and every consumer keeps falling back
 * to the stored value - no sentinel has to be filtered out again further down.
 *
 * Note: 'disabled' cannot be used to keep a field out of the POST. magnalister.serializedform.js
 * strips the disabled attribute off every input before form.serialize() and puts it back
 * afterwards, so a disabled field is submitted anyway.
 *
 * @var array $aField
 */

if (!class_exists('ML', false)) {
    throw new Exception();
}

$sValue = (isset($aField['value']) && is_scalar($aField['value'])) ? (string)$aField['value'] : '';
$sMask = MLHelper::getSecretInstance()->maskValue($sValue);

$data_attributes = '';
if (array_key_exists('html-data', $aField) && is_array($aField['html-data'])) {
    foreach ($aField['html-data'] as $key => $value) {
        $data_attributes .= ' data-'.$key.'="'.$value.'"';
    }
}
if (empty($aField['cssclasses'])) {
    $aField['cssclasses'] = array();
}
if (!empty($aField['cssclass'])) {
    $aField['cssclasses'][] = $aField['cssclass'];
}
if (MLRequest::gi()->has('highlight_fields') && isset($aField['realname'])) {
    $highlightFields = explode(',', MLRequest::gi()->get('highlight_fields'));
    if (in_array($aField['realname'], $highlightFields)) {
        $aField['cssclasses'][] = 'highlight';
    }
}
$sId = $aField['id'];
?>
<input class="fullwidth<?php echo ((isset($aField['required']) && empty($sValue)) ? ' ml-error' : '').(!empty($aField['cssclasses']) ? ' '.implode(' ', $aField['cssclasses']) : '') ?>"
       type="text" autocomplete="off" spellcheck="false" id="<?php echo $sId; ?>"
       placeholder="<?php echo isset($aField['placeholder']) ? $aField['placeholder'] : (!empty($aField['i18n']['placeholder']) ? $aField['i18n']['placeholder'] : ''); ?>"<?php echo $data_attributes; ?>
       value="<?php echo htmlspecialchars($sMask, ENT_COMPAT); ?>"
       data-ml-mask="<?php echo htmlspecialchars($sMask, ENT_COMPAT); ?>"
    <?php echo isset($aField['maxlength']) ? "maxlength='{$aField['maxlength']}'" : ''; ?> />
<input type="hidden" id="<?php echo $sId; ?>_value"
       data-ml-name="<?php echo htmlspecialchars(MLHttp::gi()->parseFormFieldName($aField['name']), ENT_COMPAT); ?>" value="" />
<script type="text/javascript">/*<![CDATA[*/
    jqml(document).ready(function () {
        var $visible = jqml('#<?php echo $sId; ?>');
        var $hidden = jqml('#<?php echo $sId; ?>_value');
        var sMask = $visible.attr('data-ml-mask');
        var blTouched = false;

        function mlSyncPassphrase() {
            blTouched = true;
            $hidden.attr('name', $hidden.attr('data-ml-name')).val($visible.val());
        }

        $visible.on('focus', function () {
            if (!blTouched && jqml(this).val() === sMask) {
                jqml(this).val('');
            }
        });
        // 'input' and 'paste' on top of 'change': a paste followed by an immediate submit
        // never fires 'change'. 'input' already carries the pasted value; 'paste' fires
        // before the browser applies it, so that one syncs again a tick later.
        $visible.on('input change', mlSyncPassphrase);
        $visible.on('paste', function () {
            window.setTimeout(mlSyncPassphrase, 0);
        });
        $visible.on('blur', function () {
            // Leaving the field empty - an accidental click, or typing and deleting again -
            // must not count as an edit. The field shows no value to fall back on, so posting
            // the empty string would silently wipe the stored PassPhrase.
            if (!blTouched || String(jqml(this).val()).trim() === '') {
                blTouched = false;
                jqml(this).val(sMask);
                $hidden.removeAttr('name').val('');
            }
        });
    });
/*]]>*/</script>
