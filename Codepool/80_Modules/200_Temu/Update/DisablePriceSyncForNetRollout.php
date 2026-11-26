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

MLFilesystem::gi()->loadClass('Core_Update_Abstract');
// The plugin-update flow runs with no marketplace context, so the Temu module is deactivated and
// MLFilesystem::loadClass() cannot resolve a deactivated module's class ("File ... not found").
// Require the helper (a sibling file in this same module) directly by path, so the rollout also
// works from the update migration and not only from the (marketplace-active) inventory sync.
if (!class_exists('ML_Temu_Helper_NetPriceRollout', false)) {
    require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'Helper' . DIRECTORY_SEPARATOR . 'NetPriceRollout.php';
}

/**
 * OTRS 613249 / MR !1312 net-price rollout.
 *
 * The net-price change alters what magnalister transmits to Temu (net instead of gross).
 * On update we therefore switch OFF the automatic Temu PRICE sync (`inventorysync.price`)
 * for every Temu marketplace and raise a one-time review notice, so the merchant checks
 * the net-price configuration and consciously re-enables the price sync afterwards.
 *
 * Stock sync (`stocksync.*`) is left untouched. Runs once, guarded by a global done flag,
 * so a later update never re-disables a sync the merchant deliberately re-enabled.
 *
 * NOTE on the trigger: Update/* migrations run from callAjaxAfterUpdate(), which the backend header
 * only fires while the global `after-update` flag is unset — i.e. on a plugin update, NOT on every
 * backend-open. A shop that never performs an update through the backend is therefore covered by the
 * inventory sync instead (ML_Temu_Model_Service_SyncInventory::priceSyncIsEnabled), which applies the
 * same gate from cron. Both paths share ML_Temu_Helper_NetPriceRollout::apply() and are idempotent.
 */
class ML_Temu_Update_DisablePriceSyncForNetRollout extends ML_Core_Update_Abstract {

    /** @var string global (mpid 0) flag marking this one-time rollout as done */
    protected $sDoneKey = 'general.temu.netpricerollout.disablepricesync.v1';

    public function needExecution() {
        try {
            $sDone = MLDatabase::factory('config')
                ->set('mpid', 0)->set('mkey', $this->sDoneKey)->get('value');
            return (string)$sDone !== '1';
        } catch (Exception $oEx) {
            // config table not available (e.g. during install) -> nothing to do
            return false;
        }
    }

    public function execute() {
        try {
            $aMarketplaces = MLShop::gi()->getMarketplaces(); // array(mpId => marketplaceName)
        } catch (Exception $oEx) {
            $aMarketplaces = array();
        }

        foreach ($aMarketplaces as $iMpId => $sName) {
            if (strtolower($sName) !== 'temu') {
                continue;
            }
            // Apply the rollout gate (disable price sync + raise the review notice), once per
            // marketplace. Shared with the sync path so both fire at most once — see
            // ML_Temu_Helper_NetPriceRollout.
            ML_Temu_Helper_NetPriceRollout::apply((int)$iMpId);
        }

        // Mark the rollout done ONLY when the marketplace list was actually retrieved.
        // getMarketplaces() returns an empty array when the shop info could not be fetched
        // from the API (e.g. the API is briefly unreachable while the update runs, or the
        // getShopInfo cache was just flushed by CleanCache). Persisting the done flag then
        // would permanently skip the rollout for this merchant — price sync would stay on and
        // the review notice would never show. Leaving it unset lets a later update run it.
        if (!empty($aMarketplaces)) {
            MLDatabase::factory('config')
                ->set('mpid', 0)->set('mkey', $this->sDoneKey)->set('value', '1')->save();
        }

        return parent::execute();
    }

}
