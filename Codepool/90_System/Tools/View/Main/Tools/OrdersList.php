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
 * @var $this ML_Tools_Controller_Main_Tools_OrdersList
 */

$this->handle();

$aOrders        = $this->getOrders();
$aMarketplaces  = $this->getMarketplaces();
$sFilterMpId    = $this->getRequestedMpId();
$sFilterSpecial = $this->getRequestedSpecial();
$sSort          = $this->getRequestedSort();
$iPage          = $this->getRequestedPage();
$iTotal         = $this->getTotal();
$iPerPage       = $this->getPerPage();
$iTotalPages    = $this->getTotalPages();
$sActionMessage = $this->getActionMessage();
$sFormUrl       = $this->getCurrentUrl();
$sNextSort      = $sSort === 'asc' ? 'desc' : 'asc';

$fnHidden = function () {
    foreach (MLHttp::gi()->getNeededFormFields() as $sKey => $sValue) {
        echo '<input type="hidden" name="'.htmlspecialchars($sKey).'" value="'.htmlspecialchars($sValue).'"/>';
    }
};

$fnPageUrl = function ($iTargetPage) use ($sFormUrl, $sFilterMpId, $sFilterSpecial, $sSort) {
    $aQuery = array(
        MLHttp::gi()->parseFormFieldName('filter_mpid')    => $sFilterMpId,
        MLHttp::gi()->parseFormFieldName('filter_special') => $sFilterSpecial,
        MLHttp::gi()->parseFormFieldName('sort')           => $sSort,
        MLHttp::gi()->parseFormFieldName('page')           => $iTargetPage,
    );
    foreach (MLHttp::gi()->getNeededFormFields() as $sKey => $sValue) {
        $aQuery[$sKey] = $sValue;
    }
    return $sFormUrl.(strpos($sFormUrl, '?') !== false ? '&' : '?').http_build_query($aQuery);
};
?>
<style>
    .ml-orders-list { margin-top: 10px; }
    .ml-orders-list .ml-filter-bar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 10px; padding: 10px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 4px; }
    .ml-orders-list .ml-filter-bar label { font-weight: bold; margin-right: 4px; }
    .ml-orders-list table.ml-orders-table { width: 100%; border-collapse: collapse; }
    .ml-orders-list table.ml-orders-table th,
    .ml-orders-list table.ml-orders-table td { border: 1px solid #ddd; padding: 5px 8px; text-align: left; vertical-align: top; }
    .ml-orders-list table.ml-orders-table th { background: #eee; }
    .ml-orders-list table.ml-orders-table tr:nth-child(even) td { background: #fafafa; }
    .ml-orders-list .ml-pagination { margin-top: 10px; display: flex; gap: 4px; align-items: center; flex-wrap: wrap; }
    .ml-orders-list .ml-pagination a,
    .ml-orders-list .ml-pagination span { padding: 4px 8px; border: 1px solid #ccc; background: #fff; color: #333; text-decoration: none; border-radius: 3px; }
    .ml-orders-list .ml-pagination span.current { background: #3a87ad; color: #fff; border-color: #3a87ad; }
    .ml-orders-list .ml-pagination span.disabled { color: #aaa; background: #f5f5f5; }
    .ml-orders-list .ml-action-bar { margin-top: 10px; padding: 8px; background: #fff8e1; border: 1px solid #ffe082; border-radius: 4px; }
    .ml-orders-list .ml-message { margin: 10px 0; padding: 10px; background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 4px; }
    .ml-orders-list a.sort-link { color: #3a87ad; text-decoration: none; }
    .ml-orders-list a.sort-link:hover { text-decoration: underline; }
</style>

<div class="ml-orders-list">
    <h2>Orders Browser (magnalister_orders)</h2>

    <?php if ($sActionMessage !== null) { ?>
        <div class="ml-message"><?php echo htmlspecialchars($sActionMessage); ?></div>
    <?php } ?>

    <form method="post" action="<?php echo $sFormUrl; ?>">
        <div style="display:none"><?php $fnHidden(); ?></div>
        <div class="ml-filter-bar">
            <label for="ml-filter-mpid">Marketplace:</label>
            <select id="ml-filter-mpid" name="<?php echo MLHttp::gi()->parseFormFieldName('filter_mpid'); ?>">
                <option value="">-- all --</option>
                <?php foreach ($aMarketplaces as $sMpId => $sMpName) { ?>
                    <option value="<?php echo htmlspecialchars($sMpId); ?>" <?php echo ($sMpId == $sFilterMpId ? 'selected' : ''); ?>>
                        <?php echo htmlspecialchars($sMpName); ?>
                    </option>
                <?php } ?>
            </select>

            <label for="ml-filter-special">Marketplace Order No(s):</label>
            <textarea id="ml-filter-special"
                      name="<?php echo MLHttp::gi()->parseFormFieldName('filter_special'); ?>"
                      placeholder="one per line, or comma/semicolon separated"
                      rows="2"
                      style="min-width:240px;"><?php echo htmlspecialchars($sFilterSpecial); ?></textarea>

            <label for="ml-sort">Sort by date:</label>
            <select id="ml-sort" name="<?php echo MLHttp::gi()->parseFormFieldName('sort'); ?>">
                <option value="desc" <?php echo ($sSort === 'desc' ? 'selected' : ''); ?>>Newest first</option>
                <option value="asc"  <?php echo ($sSort === 'asc'  ? 'selected' : ''); ?>>Oldest first</option>
            </select>

            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('page'); ?>" value="1"/>
            <button type="submit" class="mlbtn">Apply Filter</button>
        </div>
    </form>

    <form method="post" action="<?php echo $sFormUrl; ?>" onsubmit="return confirm('Reset order_status to 0 for selected orders?');">
        <div style="display:none">
            <?php $fnHidden(); ?>
            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('filter_mpid'); ?>" value="<?php echo htmlspecialchars($sFilterMpId); ?>"/>
            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('filter_special'); ?>" value="<?php echo htmlspecialchars($sFilterSpecial); ?>"/>
            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('sort'); ?>" value="<?php echo htmlspecialchars($sSort); ?>"/>
            <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('page'); ?>" value="<?php echo (int)$iPage; ?>"/>
        </div>

        <p style="margin: 8px 0;">
            <strong>Total:</strong> <?php echo (int)$iTotal; ?> order(s) &middot;
            <strong>Page:</strong> <?php echo (int)$iPage; ?> / <?php echo (int)$iTotalPages; ?>
        </p>

        <table class="ml-orders-table">
            <thead>
                <tr>
                    <th style="width:30px;"><input type="checkbox" id="ml-check-all"/></th>
                    <th>current_orders_id</th>
                    <th>orders_id</th>
                    <th>special (Marketplace Order)</th>
                    <th>platform</th>
                    <th>mpID</th>
                    <th>status</th>
                    <th>order_status<br>last sync</th>
                    <th>
                        <a class="sort-link" href="<?php
                            echo htmlspecialchars($sFormUrl
                                .(strpos($sFormUrl, '?') !== false ? '&' : '?')
                                .http_build_query(array_merge(
                                    array(
                                        MLHttp::gi()->parseFormFieldName('filter_mpid')    => $sFilterMpId,
                                        MLHttp::gi()->parseFormFieldName('filter_special') => $sFilterSpecial,
                                        MLHttp::gi()->parseFormFieldName('sort')           => $sNextSort,
                                        MLHttp::gi()->parseFormFieldName('page')           => 1,
                                    ),
                                    MLHttp::gi()->getNeededFormFields()
                                ))
                            );
                        ?>">
                            insertTime <?php echo $sSort === 'asc' ? '&#x25B2;' : '&#x25BC;'; ?>
                        </a>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($aOrders)) { ?>
                    <tr><td colspan="9"><em>No orders found.</em></td></tr>
                <?php } else { ?>
                    <?php foreach ($aOrders as $aRow) { ?>
                        <tr>
                            <td>
                                <input type="checkbox"
                                       class="ml-row-check"
                                       name="<?php echo MLHttp::gi()->parseFormFieldName('selectedids'); ?>[]"
                                       value="<?php echo htmlspecialchars($aRow['current_orders_id']); ?>"/>
                            </td>
                            <td><?php echo htmlspecialchars($aRow['current_orders_id']); ?></td>
                            <td><?php echo htmlspecialchars($aRow['orders_id']); ?></td>
                            <td><?php echo htmlspecialchars((string)$aRow['special']); ?></td>
                            <td><?php echo htmlspecialchars($aRow['platform']); ?></td>
                            <td><?php echo htmlspecialchars($aRow['mpID']); ?></td>
                            <td><?php echo htmlspecialchars($aRow['status']); ?></td>
                            <td><?php echo htmlspecialchars((string)$aRow['order_status_sync_last_check_date']); ?></td>
                            <td><?php echo htmlspecialchars((string)$aRow['insertTime']); ?></td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>

        <?php if (!empty($aOrders)) { ?>
            <div class="ml-action-bar">
                <label for="ml-bulk-action"><strong>Bulk action:</strong></label>
                <select id="ml-bulk-action" name="<?php echo MLHttp::gi()->parseFormFieldName('action'); ?>">
                    <option value="">-- select action --</option>
                    <option value="resetStatus">Reset order_status to 0</option>
                </select>
                <button type="submit" class="mlbtn">Apply to selected</button>
            </div>
        <?php } ?>
    </form>

    <?php if ($iTotalPages > 1) { ?>
        <div class="ml-pagination">
            <?php if ($iPage > 1) { ?>
                <a href="<?php echo htmlspecialchars($fnPageUrl(1)); ?>" class="ml-js-noBlockUi">&laquo; First</a>
                <a href="<?php echo htmlspecialchars($fnPageUrl($iPage - 1)); ?>" class="ml-js-noBlockUi">&lsaquo; Prev</a>
            <?php } else { ?>
                <span class="disabled">&laquo; First</span>
                <span class="disabled">&lsaquo; Prev</span>
            <?php } ?>

            <?php
            $iWindow = 5;
            $iStart = max(1, $iPage - $iWindow);
            $iEnd = min($iTotalPages, $iPage + $iWindow);
            for ($i = $iStart; $i <= $iEnd; $i++) {
                if ($i === $iPage) {
                    echo '<span class="current">'.(int)$i.'</span>';
                } else {
                    echo '<a class="ml-js-noBlockUi" href="'.htmlspecialchars($fnPageUrl($i)).'">'.(int)$i.'</a>';
                }
            }
            ?>

            <?php if ($iPage < $iTotalPages) { ?>
                <a href="<?php echo htmlspecialchars($fnPageUrl($iPage + 1)); ?>" class="ml-js-noBlockUi">Next &rsaquo;</a>
                <a href="<?php echo htmlspecialchars($fnPageUrl($iTotalPages)); ?>" class="ml-js-noBlockUi">Last &raquo;</a>
            <?php } else { ?>
                <span class="disabled">Next &rsaquo;</span>
                <span class="disabled">Last &raquo;</span>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<script>
jqml(document).ready(function () {
    var allCheckbox = document.getElementById('ml-check-all');
    if (!allCheckbox) return;
    allCheckbox.addEventListener('change', function() {
        var rowChecks = document.querySelectorAll('.ml-row-check');
        for (var i = 0; i < rowChecks.length; i++) {
            rowChecks[i].checked = allCheckbox.checked;
        }
    });
});
</script>
