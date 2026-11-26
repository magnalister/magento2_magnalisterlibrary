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

if (!class_exists('ML', false))
    throw new Exception();

/**
 * Warn when Temu has not granted the price change permission.
 *
 * The settings on this tab stay editable - the stock half of them works
 * regardless, because stock submissions run on a different Temu permission -
 * but every price Temu receives is rejected until the seller grants it, so the
 * price settings here would silently have no effect.
 *
 * The row stays out of the way when the API does not know the granted scopes
 * (null), rather than warning about a permission that may well be in place.
 */
try {
    /** @var ML_Temu_Model_Modul $oTemuModule */
    $oTemuModule = MLModule::gi();
    $aTemuAuthInfo = $oTemuModule->getAuthInfo();
    if (isset($aTemuAuthInfo['priceChangeScopeGranted']) && $aTemuAuthInfo['priceChangeScopeGranted'] === false) {
        ?>
        <div class="ml-message ml-error" style="background-color: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; margin-bottom: 15px; border-radius: 4px;">
            <strong style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_MISSING_HEADLINE'); ?></strong><br>
            <span style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_MISSING_CONSEQUENCE'); ?></span><br>
            <span style="color: #721c24;"><?php echo MLI18n::gi()->get('ML_TEMU_AUTH_SCOPE_MISSING_HINT'); ?></span>
        </div>
        <?php
    }
} catch (Exception $oTemuScopeEx) {
    // The warning is a courtesy; a failed authorization lookup must not keep
    // the seller out of the price and stock settings.
}
