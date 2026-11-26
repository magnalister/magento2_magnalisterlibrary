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

/** @var ML_Walmart_Model_Modul $module */
$module = MLModule::gi();

$isAuthed = false;
$authInfo = array(
    'authorized' => false,
    'mode' => '',
    'grantType' => '',
    'sellerId' => '',
    'expiresAt' => '',
);

try {
    $isAuthed = $module->isAuthed();
    if ($isAuthed) {
        $authInfo = $module->getAuthInfo();
        $isAuthed = $authInfo['authorized'];
    }
} catch (Exception $e) {
    // Not authed yet, ignore
}

// Expiry states (empty expiresAt until the seller-OAuth ACTION exposes it — widget degrades to connected/not-connected)
$blExpiringSoon = false;
$blExpired = false;
$sTimeRemaining = '';

if ($isAuthed && !empty($authInfo['expiresAt'])) {
    $iExpiresTimestamp = strtotime($authInfo['expiresAt']);
    $iSecondsRemaining = $iExpiresTimestamp - time();

    if ($iSecondsRemaining <= 0) {
        $blExpired = true;
    } elseif ($module->isTokenExpiringSoon($authInfo['expiresAt'])) {
        $blExpiringSoon = true;
        $iDaysRemaining = floor($iSecondsRemaining / (24 * 60 * 60));
        if ($iDaysRemaining > 0) {
            $sTimeRemaining = sprintf(MLI18n::gi()->get('ML_WALMART_AUTH_DAYS_REMAINING'), $iDaysRemaining);
        } else {
            $iHoursRemaining = floor($iSecondsRemaining / (60 * 60));
            $sTimeRemaining = sprintf(MLI18n::gi()->get('ML_WALMART_AUTH_HOURS_REMAINING'), $iHoursRemaining);
        }
    }
}
?>

<div class="walmart-token-widget">
    <?php if ($blExpired): ?>
    <div class="walmart-auth-warning expired" style="background-color: #fee; border: 1px solid #c00; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
        <strong style="color: #c00;"><?php echo MLI18n::gi()->get('ML_WALMART_AUTH_EXPIRED'); ?></strong>
    </div>
    <?php elseif ($blExpiringSoon): ?>
    <div class="walmart-auth-warning expiring-soon" style="background-color: #fff3cd; border: 1px solid #ffc107; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
        <strong style="color: #856404;"><?php echo MLI18n::gi()->get('ML_WALMART_AUTH_WARNING_EXPIRING_SOON'); ?></strong>
        <?php if (!empty($sTimeRemaining)): ?>
        <br><small>(<?php echo $sTimeRemaining; ?>)</small>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    // Determine button label and state
    if ($blExpired) {
        $sButtonLabel = MLI18n::gi()->get('ML_WALMART_BUTTON_TOKEN_RECONNECT');
        $sButtonClass = 'mlbtn action text warning';
        $blDisabled = false;
    } elseif ($blExpiringSoon) {
        $sButtonLabel = MLI18n::gi()->get('ML_WALMART_BUTTON_TOKEN_RECONNECT');
        $sButtonClass = 'mlbtn action text';
        $blDisabled = false;
    } elseif ($isAuthed) {
        $sButtonLabel = MLI18n::gi()->get('ML_WALMART_BUTTON_TOKEN_CONNECTED');
        $sButtonClass = 'mlbtn action text disabled';
        $blDisabled = true;
    } else {
        $sButtonLabel = MLI18n::gi()->get('ML_WALMART_BUTTON_TOKEN_NEW');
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
           value="<?php echo MLI18n::gi()->get('ML_WALMART_BUTTON_TOKEN_DISCONNECT'); ?>"
           id="revokeToken<?php echo $aField['id'] ?>"
           style="margin-left: 8px;"/>
    <?php endif; ?>

    <?php if ($isAuthed && !$blExpired): ?>
    <div class="walmart-auth-status-details" style="margin-top: 15px; padding: 10px; background-color: #f8f9fa; border-radius: 4px;">
        <div style="color: green; margin-bottom: 8px;">
            <strong><?php echo MLI18n::gi()->get('ML_WALMART_STATUS_CONNECTED'); ?></strong>
            <?php if ($authInfo['mode'] === 'sandbox'): ?>
            <span style="background-color: #ffc107; color: #333; font-size: 11px; padding: 1px 6px; border-radius: 3px; margin-left: 8px;"><?php echo MLI18n::gi()->get('ML_WALMART_MODE_SANDBOX'); ?></span>
            <?php elseif ($authInfo['mode'] === 'production'): ?>
            <span style="background-color: #28a745; color: #fff; font-size: 11px; padding: 1px 6px; border-radius: 3px; margin-left: 8px;"><?php echo MLI18n::gi()->get('ML_WALMART_MODE_PRODUCTION'); ?></span>
            <?php endif; ?>
        </div>
        <table style="font-size: 12px;">
            <?php if (!empty($authInfo['sellerId'])): ?>
            <tr>
                <td style="padding-right: 15px; color: #666;"><?php echo MLI18n::gi()->get('ML_WALMART_AUTH_SELLER_ID'); ?>:</td>
                <td><strong><?php echo htmlspecialchars($authInfo['sellerId']); ?></strong></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($authInfo['expiresAt'])): ?>
            <tr>
                <td style="padding-right: 15px; color: #666;"><?php echo MLI18n::gi()->get('ML_WALMART_AUTH_EXPIRES_AT'); ?>:</td>
                <td<?php echo $blExpiringSoon ? ' style="color: #856404;"' : ''; ?>>
                    <?php echo date('Y-m-d H:i', strtotime($authInfo['expiresAt'])); ?>
                    <?php if (!empty($sTimeRemaining)): ?>
                    <small>(<?php echo $sTimeRemaining; ?>)</small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
    <?php endif; ?>
</div>

<script type="text/javascript">/*<![CDATA[*/
jqml(document).ready(function () {
    jqml('#requestToken<?php echo $aField['id']?>').click(function (e) {
        if (jqml(this).hasClass('disabled') || jqml(this).prop('disabled')) {
            e.preventDefault();
            return;
        }
        jqml.blockUI(blockUILoading);
        jqml.ajax({
            'method': 'get',
            'url': '<?php echo MLHttp::gi()->getCurrentUrl(array(
                    'method' => 'GetTokenCreationLink',
                    'what'   => $aField['realname'],
                    'kind'   => 'ajax'
            )) ?>',
            'success': function (data) {
                jqml.unblockUI();
                let error = false;
                try {
                    data = JSON.parse(data);
                } catch (e) {
                    error = true;
                }
                if (error || data.error + '' !== '') {
                    jqml('<div></div>')
                        .attr('title', '<?php echo $this->__s('ML_ERROR_CREATE_TOKEN_LINK_HEADLINE', array('\'', "\n", "\r")) ?>')
                        .text(error ? '' : data.error)
                        .prepend('<?php echo $this->__s('ML_ERROR_CREATE_TOKEN_LINK_TEXT', array('\'', "\n", "\r")); ?><br/>')
                        .jDialog();
                } else {
                    let hwin = window.open(data.iframeUrl, "popup", "resizable=yes,scrollbars=yes");
                    if (hwin && hwin.focus) {
                        hwin.focus();
                    }
                }
            }
        });
    });

    // Disconnect: confirm, revoke through the API, reload to show "Connect".
    jqml('#revokeToken<?php echo $aField['id']?>').click(function (e) {
        e.preventDefault();
        jqml('<div class="ml-modal dialog2"></div>')
            .attr('title', '<?php echo $this->__s('ML_WALMART_DISCONNECT_CONFIRM_TITLE', array('\'', "\n", "\r")) ?>')
            .html('<?php echo $this->__s('ML_WALMART_DISCONNECT_CONFIRM_TEXT', array('\'', "\n", "\r")) ?>')
            .jDialog({
                width: '500px',
                buttons: {
                    Cancel: {
                        'text': '<?php echo $this->__s('ML_BUTTON_LABEL_ABORT', array('\'', "\n", "\r")) ?>',
                        click: function () {
                            jqml(this).dialog('close');
                        }
                    },
                    Ok: {
                        'text': '<?php echo $this->__s('ML_WALMART_BUTTON_TOKEN_DISCONNECT', array('\'', "\n", "\r")) ?>',
                        click: function () {
                            jqml(this).dialog('close');
                            jqml.blockUI(blockUILoading);
                            jqml.ajax({
                                'method': 'post',
                                'url': '<?php echo MLHttp::gi()->getCurrentUrl(array(
                                        'method' => 'RevokeToken',
                                        'kind'   => 'ajax'
                                )) ?>',
                                'success': function (data) {
                                    let error = false;
                                    try {
                                        data = JSON.parse(data);
                                    } catch (e) {
                                        error = true;
                                    }
                                    if (!error && data.success) {
                                        window.location.reload();
                                        return;
                                    }
                                    jqml.unblockUI();
                                    jqml('<div></div>')
                                        .attr('title', '<?php echo $this->__s('ML_WALMART_DISCONNECT_CONFIRM_TITLE', array('\'', "\n", "\r")) ?>')
                                        .text(error ? '' : data.error)
                                        .prepend('<?php echo $this->__s('ML_WALMART_DISCONNECT_ERROR', array('\'', "\n", "\r")) ?><br/>')
                                        .jDialog();
                                },
                                'error': function () {
                                    jqml.unblockUI();
                                    jqml('<div></div>')
                                        .attr('title', '<?php echo $this->__s('ML_WALMART_DISCONNECT_CONFIRM_TITLE', array('\'', "\n", "\r")) ?>')
                                        .text('<?php echo $this->__s('ML_WALMART_DISCONNECT_ERROR', array('\'', "\n", "\r")) ?>')
                                        .jDialog();
                                }
                            });
                        }
                    }
                }
            });
    });
});
/*]]>*/</script>
