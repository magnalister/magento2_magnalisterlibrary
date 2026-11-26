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
 * OTRS 613249 / MR !1312 net-price rollout gate.
 *
 * The net-price change alters what magnalister transmits to Temu (net instead of gross).
 * Before those recalculated prices are pushed automatically, the merchant must review the
 * net-price configuration and consciously re-enable the price sync. This helper applies that
 * gate once for a Temu marketplace that has the automatic price sync ON: it switches it
 * OFF (`inventorysync.price` -> `no`) and raises the one-time review notice. A marketplace whose
 * price sync is off is left configured as-is, with no notice.
 *
 * The stored `inventorysync.price` config IS the new/existing discriminator, and it is an exact
 * one rather than a heuristic: magnalister only ever transmits prices automatically when that
 * config says `auto`, so a marketplace without it has provably never had a price synced by us and
 * has nothing to review. There is deliberately no additional "was this marketplace already
 * selling?" test — the shop plugin holds no reliable local evidence of a past sync (Temu listings
 * live on the API side; `magnalister_temu_prepare` rows are deleted on unprepare and are absent
 * entirely for merchants who never used the prepare form), so any such test would silently miss
 * existing merchants — the one failure direction that costs real money.
 *
 * It is triggered from BOTH the update migration (ML_Temu_Update_DisablePriceSyncForNetRollout,
 * which runs when the merchant performs a plugin update) AND the inventory sync (which runs from
 * cron regardless) — whichever happens first. The per-marketplace `inventorysync.price.netrolloutapplied`
 * flag makes it idempotent, so it fires once and never re-disables a sync the merchant re-enabled.
 */
class ML_Temu_Helper_NetPriceRollout {

    /** config key marking the rollout as applied for a marketplace (so it runs once) */
    const APPLIED_KEY = 'inventorysync.price.netrolloutapplied';

    /**
     * Apply the rollout gate for the given Temu marketplace once.
     *
     * @param int $iMpId
     * @return bool true if it applied on this call, false if already applied / not applicable
     */
    public static function apply($iMpId) {
        $iMpId = (int)$iMpId;
        if ($iMpId <= 0) {
            return false;
        }
        try {
            $sApplied = MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', self::APPLIED_KEY)->get('value');
            if ((string)$sApplied === '1') {
                return false;
            }
            // Self-heal a partial write: if the review notice was already raised for this marketplace,
            // apply() has already run (its 'applied' flag write may have failed mid-way). Do NOT disable
            // again — that could override a merchant who re-enabled the sync after reviewing. Just
            // (re)mark it applied and move on.
            $sNotice = MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', 'inventorysync.price.netrolloutnotice')->get('value');
            if ($sNotice !== null) {
                MLDatabase::factory('config')
                    ->set('mpid', $iMpId)->set('mkey', self::APPLIED_KEY)->set('value', '1')->save();
                return false;
            }
            // The rollout only concerns marketplaces whose AUTOMATIC price sync is currently ON —
            // those are the ones whose transmitted prices would auto-drop from gross to net. This is
            // also the complete new-vs-existing test: no stored `auto` means magnalister has never
            // automatically transmitted a price for this marketplace, so there is nothing to review
            // and nothing to hold back. Mark it evaluated (so this runs once and a later conscious
            // enable by the merchant is not gated).
            $sPriceSync = MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', 'inventorysync.price')->get('value');
            if ((string)$sPriceSync !== 'auto') {
                MLDatabase::factory('config')
                    ->set('mpid', $iMpId)->set('mkey', self::APPLIED_KEY)->set('value', '1')->save();
                return false;
            }
            // disable the automatic price sync ('no' = "No synchronization"; 'auto' = on) ...
            MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', 'inventorysync.price')->set('value', 'no')->save();
            // ... raise the one-time "review your net prices, then re-enable" notice ...
            MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', 'inventorysync.price.netrolloutnotice')->set('value', '1')->save();
            // ... and mark this marketplace done so neither the migration nor the sync re-applies it.
            MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', self::APPLIED_KEY)->set('value', '1')->save();
            return true;
        } catch (Exception $oEx) {
            // never let the rollout gate break an update or a sync run
            return false;
        }
    }

    /**
     * Whether the rollout is CONFIRMED applied for a marketplace, read directly from the DB (not
     * the per-request config cache). The sync gate uses this to fail CLOSED: apply() catches DB
     * errors and returns false, so if its disable/notice writes did not persist, this stays false
     * and the caller skips the price sync for the run instead of trusting a possibly-stale 'auto'.
     *
     * @param int $iMpId
     * @return bool
     */
    public static function isApplied($iMpId) {
        $iMpId = (int)$iMpId;
        if ($iMpId <= 0) {
            return false;
        }
        try {
            $sApplied = MLDatabase::factory('config')
                ->set('mpid', $iMpId)->set('mkey', self::APPLIED_KEY)->get('value');
            return (string)$sApplied === '1';
        } catch (Exception $oEx) {
            // cannot confirm -> treat as NOT applied so the caller fails closed
            return false;
        }
    }

    /**
     * Show the one-time net-price rollout review notice on ANY Temu backend page (not only the Config
     * tab), so a merchant who goes straight to Products/Listings after the update still sees why the
     * automatic price sync was disabled and where to review it. No-op unless the notice flag is raised.
     */
    public static function renderReviewNotice() {
        try {
            if ((string)MLModule::gi()->getConfig('inventorysync.price.netrolloutnotice') !== '1') {
                return;
            }
            $oI18n = MLI18n::gi();
            $sMp = strtolower(MLModule::gi()->getMarketPlaceName()) . ':' . MLModule::gi()->getMarketPlaceId();
            $sPriceTabUrl = MLHttp::gi()->getUrl(array('controller' => $sMp . '_config_priceandstock'));
            $sDismissUrl = MLHttp::gi()->getUrl(array('controller' => $sMp . '_config', 'method' => 'DismissPriceSyncNotice'));
            $sDismissLink = ' <a class="global-ajax ml-js-noBlockUi"'
                . ' data-ml-global-ajax=\'{"triggerAfterSuccess":"currentUrl"}\''
                . ' href="' . $sDismissUrl . '">'
                . $oI18n->get('temu_netprice_rollout_notice_dismiss') . '</a>';
            MLMessage::gi()->addWarn(
                $oI18n->get('temu_netprice_rollout_notice', array('priceurl' => $sPriceTabUrl)) . $sDismissLink
            );
        } catch (Exception $oEx) {
            MLMessage::gi()->addDebug($oEx);
        }
    }

}
