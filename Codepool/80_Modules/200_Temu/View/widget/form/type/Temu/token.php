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

if (!class_exists('ML', false)) {
    throw new Exception();
}
/**
 * @var array $aField
 */

/** @var ML_Temu_Model_Modul $module */
$module = MLModule::gi();

$isAuthed = false;
$authInfo = array(
    'authorized' => false,
    'mallId' => '',
    'expiresAt' => '',
    'region' => '',
    'priceChangeScopeGranted' => null,
    'lastError' => array(),
);

try {
    $isAuthed = $module->isAuthed();
    // Read the details even when the shop is not connected: the reply then
    // carries why the last attempt failed - a region mismatch, or a permission
    // the seller did not grant - which is exactly what this tab has to show.
    $authInfo = $module->getAuthInfo();
    $isAuthed = $authInfo['authorized'];
} catch (Exception $e) {
    // Not authed yet, ignore
}

// Check if token is expiring soon
$blExpiringSoon = false;
$blExpired = false;
$sTimeRemaining = '';

// Why the last connection attempt failed, as reported by the API. Read from the
// authorization reply rather than from plugin config: nothing on this side ever
// wrote an 'access.lasterror' setting, so the notices below never appeared.
$sLastErrorCode = isset($authInfo['lastError']['error_code'])
    ? $authInfo['lastError']['error_code']
    : '';
$sLastErrorMessage = isset($authInfo['lastError']['error_message'])
    ? $authInfo['lastError']['error_message']
    : '';

$blRegionMismatch = ($sLastErrorCode === 'REGION_MISMATCH');
// The authorization was refused because a required permission was not granted.
// The API drops the token in that case, so the shop is disconnected and the
// seller has to authorize again with the permission ticked.
$blMissingScope = ($sLastErrorCode === 'MISSING_API_SCOPE');

if ($isAuthed && !empty($authInfo['expiresAt'])) {
    $iExpiresTimestamp = strtotime($authInfo['expiresAt']);
    $iSecondsRemaining = $iExpiresTimestamp - time();

    if ($iSecondsRemaining <= 0) {
        $blExpired = true;
    } elseif ($module->isTokenExpiringSoon($authInfo['expiresAt'])) {
        $blExpiringSoon = true;
        // Calculate days/hours remaining
        $iDaysRemaining = floor($iSecondsRemaining / (24 * 60 * 60));
        if ($iDaysRemaining > 0) {
            $sTimeRemaining = sprintf(MLI18n::gi()->get('ML_TEMU_AUTH_DAYS_REMAINING'), $iDaysRemaining);
        } else {
            $iHoursRemaining = floor($iSecondsRemaining / (60 * 60));
            $sTimeRemaining = sprintf(MLI18n::gi()->get('ML_TEMU_AUTH_HOURS_REMAINING'), $iHoursRemaining);
        }
    }
}

// Get regions and their centrally configured default (empty if the API is unreachable)
$aRegionConfiguration = $module->getTemuRegionsConfiguration();
$aRegions = $aRegionConfiguration['regions'];
$sDefaultRegion = $aRegionConfiguration['default'];
$blRegionsUnavailable = empty($aRegions);

// Get currently selected region (falling back to the API-provided default)
$sSelectedRegion = $module->getConfig('region');
if (empty($sSelectedRegion) || !isset($aRegions[$sSelectedRegion])) {
    // Check if stored region is from auth info
    if (!empty($authInfo['region']) && isset($aRegions[$authInfo['region']])) {
        $sSelectedRegion = $authInfo['region'];
    } else {
        $sSelectedRegion = $sDefaultRegion;
    }
}

// Build dropdown options grouped by data area
$aRegionGroups = array(
    'EU' => array(),
    'US' => array(),
    'GLOBAL' => array(),
);

foreach ($aRegions as $sRegionCode => $aRegionData) {
    $sDataArea = isset($aRegionData['dataArea']) ? $aRegionData['dataArea'] : '';
    if (!isset($aRegionGroups[$sDataArea])) {
        continue; // unknown data area, nothing to group it under
    }
    // Fall back to the region code so an incomplete entry stays selectable and sortable
    $sName = isset($aRegionData['name']) ? $aRegionData['name'] : $sRegionCode;
    $sCurrency = isset($aRegionData['currency']) ? $aRegionData['currency'] : '';
    $aRegionGroups[$sDataArea][$sRegionCode] = array(
        'name' => $sName,
        'currency' => $sCurrency,
        'label' => $sCurrency === '' ? $sName : $sName . ' (' . $sCurrency . ')',
    );
}

// Label of the region the shop is connected with, for the status row below.
// Read from $aRegions (the full API list) rather than the grouped dropdown data: a
// region with an unknown data area is still the one this shop is connected to and
// has to stay visible, even though it cannot be grouped into the dropdown above.
$sConnectedRegionLabel = '';
if (!empty($authInfo['region']) && isset($aRegions[$authInfo['region']])) {
    $aConnectedRegion = $aRegions[$authInfo['region']];
    $sConnectedName = !empty($aConnectedRegion['name'])
        ? $aConnectedRegion['name']
        : $authInfo['region'];
    $sConnectedCurrency = isset($aConnectedRegion['currency']) ? $aConnectedRegion['currency'] : '';
    $sConnectedRegionLabel = $sConnectedCurrency === ''
        ? $sConnectedName
        : $sConnectedName . ' (' . $sConnectedCurrency . ')';
}

// Sort each group alphabetically by name
foreach ($aRegionGroups as $sDataArea => &$aOptions) {
    uasort($aOptions, function($a, $b) {
        return strcmp($a['name'], $b['name']);
    });
}
unset($aOptions);
?>

<div class="temu-token-widget">
    <?php if ($blRegionMismatch): ?>
    <div class="temu-auth-error region-mismatch" style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
        <strong style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_ERROR_REGION_MISMATCH_HEADLINE'); ?></strong><br>
        <span style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_ERROR_REGION_MISMATCH_TEXT'); ?></span>
    </div>
    <?php endif; ?>

    <?php if ($blMissingScope): ?>
    <div class="temu-auth-error missing-scope" style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
        <strong style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_ERROR_MISSING_SCOPE_HEADLINE'); ?></strong><br>
        <span style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_ERROR_MISSING_SCOPE_TEXT'); ?></span>
        <?php if (!empty($sLastErrorMessage)): ?>
        <br><small style="color: #721c24;"><?php echo htmlspecialchars($sLastErrorMessage); ?></small>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($blExpired): ?>
    <div class="temu-auth-warning expired" style="background-color: #fee; border: 1px solid #c00; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
        <strong style="color: #c00;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_EXPIRED'); ?></strong>
    </div>
    <?php elseif ($blExpiringSoon): ?>
    <div class="temu-auth-warning expiring-soon" style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
        <strong style="color: #856404;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_WARNING_EXPIRING_SOON'); ?></strong>
        <?php if (!empty($sTimeRemaining)): ?>
        <br><small>(<?php echo $sTimeRemaining; ?>)</small>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!$isAuthed || $blExpired || $blExpiringSoon || $blRegionMismatch): ?>
    <div class="region-select-container" style="margin-bottom: 10px;">
        <?php if ($blRegionsUnavailable): ?>
        <div class="temu-auth-error regions-unavailable" style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px;">
            <span style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_ERROR_REGIONS_UNAVAILABLE'); ?></span>
        </div>
        <?php else: ?>
        <label for="temuRegionSelect<?php echo $aField['id'] ?>"><?php echo MLI18n::gi()->get('ML_TEMU_LABEL_SELECT_REGION'); ?>:</label>
        <select id="temuRegionSelect<?php echo $aField['id'] ?>" class="ml-select" style="min-width: 200px;">
            <?php foreach ($aRegionGroups as $sDataArea => $aOptions): ?>
                <?php if (!empty($aOptions)): ?>
                <optgroup label="<?php echo MLI18n::gi()->get('ML_TEMU_REGION_GROUP_' . $sDataArea); ?>">
                    <?php foreach ($aOptions as $sRegionCode => $aOption): ?>
                    <option value="<?php echo $sRegionCode; ?>" <?php echo ($sRegionCode === $sSelectedRegion) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($aOption['label']); ?>
                    </option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <p class="hint" style="font-size: 11px; color: #666; margin-top: 5px;"><?php echo MLI18n::gi()->get('ML_TEMU_LABEL_SELECT_REGION_HINT'); ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    // Determine button label and state
    if ($blRegionsUnavailable) {
        // No region list, so neither connect nor reconnect is possible - the OAuth call
        // needs SiteId/RegionId, and without the list no region code passes validation.
        // Mirrors the condition that replaces the dropdown with the notice above.
        $sButtonLabel = $isAuthed
            ? MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_RECONNECT')
            : MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_NEW');
        $sButtonClass = 'mlbtn action text disabled';
        $blDisabled = true;
    } elseif ($blRegionMismatch) {
        // Region mismatch - user needs to reconnect with correct region
        $sButtonLabel = MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_RECONNECT');
        $sButtonClass = 'mlbtn action text warning';
        $blDisabled = false;
    } elseif ($blExpired) {
        $sButtonLabel = MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_RECONNECT');
        $sButtonClass = 'mlbtn action text warning';
        $blDisabled = false;
    } elseif ($blExpiringSoon) {
        $sButtonLabel = MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_RECONNECT');
        $sButtonClass = 'mlbtn action text';
        $blDisabled = false;
    } elseif ($isAuthed) {
        $sButtonLabel = MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_CONNECTED');
        $sButtonClass = 'mlbtn action text disabled';
        $blDisabled = true;
    } else {
        $sButtonLabel = MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_NEW');
        $sButtonClass = 'mlbtn action text';
        $blDisabled = false;
    }
    ?>

    <input class="<?php echo $sButtonClass; ?>"
           type="button"
           value="<?php echo $sButtonLabel; ?>"
           id="requestToken<?php echo $aField['id'] ?>"
           <?php echo $blDisabled ? 'disabled="disabled"' : ''; ?>/>

    <?php if ($isAuthed): ?>
    <input class="mlbtn action text"
           type="button"
           value="<?php echo MLI18n::gi()->get('ML_TEMU_BUTTON_TOKEN_REVOKE'); ?>"
           id="revokeToken<?php echo $aField['id'] ?>"/>

    <div id="revokeTokenConfirm<?php echo $aField['id'] ?>"
         style="display: none;"
         title="<?php echo htmlspecialchars(MLI18n::gi()->get('ML_TEMU_REVOKE_CONFIRM_HEADLINE'), ENT_QUOTES); ?>">
        <p><?php echo MLI18n::gi()->get('ML_TEMU_REVOKE_CONFIRM_TEXT'); ?></p>
        <p><strong><?php echo MLI18n::gi()->get('ML_TEMU_REVOKE_CONFIRM_IRREVERSIBLE'); ?></strong></p>
    </div>
    <?php endif; ?>

    <?php if ($isAuthed && !$blExpired): ?>
        <div class="temu-auth-status-details" style="margin-top: 15px; padding: 10px; background-color: #f8f9fa; border-radius: 4px;">
        <div style="color: green; margin-bottom: 8px;">
            <strong><?php echo MLI18n::gi()->get('ML_TEMU_STATUS_CONNECTED'); ?></strong>
        </div>
        <table style="font-size: 12px;">
            <?php if (!empty($authInfo['mallId'])): ?>
            <tr>
                <td style="padding-right: 15px; color: #666;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_MALL_ID'); ?>:</td>
                <td><strong><?php echo htmlspecialchars($authInfo['mallId']); ?></strong></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($sConnectedRegionLabel)): ?>
            <tr>
                <td style="padding-right: 15px; color: #666;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_REGION'); ?>:</td>
                <td><?php echo htmlspecialchars($sConnectedRegionLabel); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($authInfo['expiresAt'])): ?>
            <tr>
                <td style="padding-right: 15px; color: #666;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_EXPIRES_AT'); ?>:</td>
                <td<?php echo $blExpiringSoon ? ' style="color: #856404;"' : ''; ?>>
                    <?php echo date('Y-m-d H:i', strtotime($authInfo['expiresAt'])); ?>
                    <?php if (!empty($sTimeRemaining)): ?>
                    <small>(<?php echo $sTimeRemaining; ?>)</small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
            <?php if ($authInfo['priceChangeScopeGranted'] !== null): ?>
            <tr>
                <td style="padding-right: 15px; color: #666;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_PRICE_SCOPE'); ?>:</td>
                <?php if ($authInfo['priceChangeScopeGranted']): ?>
                <td style="color: green;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_GRANTED'); ?></td>
                <?php else: ?>
                <td style="color: #c00;">
                    <strong><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_MISSING'); ?></strong>
                    <br><small><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_MISSING_CONSEQUENCE'); ?></small>
                    <br><small><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_MISSING_HINT'); ?></small>
                </td>
                <?php endif; ?>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    <?php endif; ?>
</div>

<script type="text/javascript">/*<![CDATA[*/
/**
 * Reloads this page once the authorization window is gone.
 *
 * The popup cannot refresh us itself: it is served from the API host while this
 * page belongs to the shop, so it is cross-origin to us and reading our
 * location from there throws. Watching its `closed` flag is allowed across
 * origins, so the waiting happens on this side - which also covers a seller
 * who closes the window with its own close control.
 */
function watchAuthWindow<?php echo $aField['id']?>(hwin) {
    if (!hwin) {
        return;
    }
    let interval = setInterval(function () {
        if (hwin.closed) {
            clearInterval(interval);
            window.location.reload();
        }
    }, 500);
}

jqml(document).ready(function () {
    jqml('#requestToken<?php echo $aField['id']?>').click(function (e) {
        // Check if button is disabled (either by class or attribute)
        if (jqml(this).hasClass('disabled') || jqml(this).prop('disabled')) {
            e.preventDefault();
            return;
        }

        // Get selected region code (e.g., 'DE', 'FR', 'US')
        var $regionSelect = jqml('#temuRegionSelect<?php echo $aField['id']?>');
        var selectedRegion = $regionSelect.length ? $regionSelect.val() : '<?php echo $sSelectedRegion; ?>';

        jqml.blockUI(blockUILoading);
        jqml.ajax({
            'method': 'get',
            'url': '<?php echo MLHttp::gi()->getCurrentUrl(array(
                    'method' => 'GetTokenCreationLink',
                    'what'   => $aField['realname'],
                    'kind'   => 'ajax'
            )) ?>',
            'data': {
                "<?php echo MLHttp::gi()->parseFormFieldName('region'); ?>": selectedRegion,
            },
            'success': function (data) {
                jqml.unblockUI();
                let error = false;
                try {
                    data = JSON.parse(data);
                    console.log(data);
                } catch (e) {
                    console.log(e);
                    error = true;
                }
                if (error || data.error + '' !== '') {
                    jqml('<div></div>')
                        .attr('title', '<?php echo $this->__s('ML_TEMU_ERROR_CREATE_TOKEN_LINK_HEADLINE', array('\'', "\n", "\r")) ?>')
                        .html(error ? '<?php echo $this->__s('ML_TEMU_ERROR_CREATE_TOKEN_LINK_TEXT', array('\'', "\n", "\r")); ?>' : data.error)
                        .jDialog();
                } else {
                    let hwin = window.open(data.iframeUrl, "popup", "resizable=yes,scrollbars=yes,width=800,height=700");
                    if (hwin.focus) {
                        hwin.focus();
                    }
                    watchAuthWindow<?php echo $aField['id']?>(hwin);
                }
            }
        });
    });

    jqml('#revokeToken<?php echo $aField['id']?>').click(function () {
        // Deleting the token cannot be undone, so it is confirmed first.
        jqml('#revokeTokenConfirm<?php echo $aField['id']?>').jDialog({
            buttons: {
                '<?php echo $this->__s('ML_BUTTON_LABEL_ABORT', array('\'', "\n", "\r")) ?>': function () {
                    jqml(this).dialog('close');
                },
                '<?php echo $this->__s('ML_TEMU_BUTTON_TOKEN_REVOKE', array('\'', "\n", "\r")) ?>': function () {
                    jqml(this).dialog('close');
                    revokeTemuToken<?php echo $aField['id']?>();
                }
            }
        });
    });

    function revokeTemuToken<?php echo $aField['id']?>() {
        jqml.blockUI(blockUILoading);
        jqml.ajax({
            'method': 'post',
            'url': '<?php echo MLHttp::gi()->getCurrentUrl(array(
                    'method' => 'RevokeToken',
                    'kind'   => 'ajax'
            )) ?>',
            'success': function (data) {
                let error = '';
                try {
                    error = JSON.parse(data).error + '';
                } catch (e) {
                    error = '<?php echo $this->__s('ML_TEMU_ERROR_REVOKE_TOKEN_TEXT', array('\'', "\n", "\r")); ?>';
                }
                if (error !== '') {
                    jqml.unblockUI();
                    jqml('<div></div>')
                        .attr('title', '<?php echo $this->__s('ML_TEMU_ERROR_REVOKE_TOKEN_HEADLINE', array('\'', "\n", "\r")) ?>')
                        .html(error)
                        .jDialog();
                } else {
                    // Reload so the tab comes back in its disconnected state,
                    // with the region dropdown and the connect button enabled.
                    window.location.reload();
                }
            },
            'error': function () {
                jqml.unblockUI();
                jqml('<div></div>')
                    .attr('title', '<?php echo $this->__s('ML_TEMU_ERROR_REVOKE_TOKEN_HEADLINE', array('\'', "\n", "\r")) ?>')
                    .html('<?php echo $this->__s('ML_TEMU_ERROR_REVOKE_TOKEN_TEXT', array('\'', "\n", "\r")); ?>')
                    .jDialog();
            }
        });
    }
});
/*]]>*/</script>
