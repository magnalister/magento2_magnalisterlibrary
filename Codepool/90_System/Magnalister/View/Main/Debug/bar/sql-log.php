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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

if (!class_exists('ML', false))
    throw new Exception();
ob_start();
$totaltime = 0;
$tpR = MLDatabase::getDbInstance()->getTimePerQuery();
$tpR = is_array($tpR) ? $tpR : array();
// 0 = no limit; a request with thousands of queries makes the debug bar tens of MB large
$iLimit = (int)MLSetting::gi()->get('iSqlLogLimit');
$iShown = 0;
$iHidden = 0;
$blShowBackTrace = (bool)MLSetting::gi()->get('blShowBackTrace');

if (!empty($tpR)) {
    ?>
    <table class="ml-devbar-sqllog" style="width:100%" data-ml-devbar-filterable>
        <tr>
            <th>Time</th>
            <th>Query</th>
            <?php if ($blShowBackTrace) { ?>
                <th>Backtrace</th>
            <?php } ?>
        </tr>
        <?php foreach ($tpR as $item) { ?>
            <?php $totaltime += $item['time']; ?>
            <?php
            // failed queries are always listed
            if ($iLimit > 0 && $iShown >= $iLimit && !$item['error']) {
                $iHidden++;
                continue;
            }
            $iShown++;
            ?>
            <tr<?php echo $item['error'] ? ' class="ml-devbar-error"' : '' ?> data-ml-devbar-time="<?php echo (float)$item['time']; ?>">
                <td style="width: 10%"<?php echo $item['error'] ? ' class="error"' : '' ?>><?php echo microtime2human($item['time']) ?></td>
                <td style="width:50%;">
                    <pre style="width:100%;" data-ml-devbar-copy><?php echo trim(htmlentities(MLHelper::getSecretInstance()->maskText($item['query']), ENT_COMPAT, 'UTF-8')); ?></pre>
                    <?php echo $item['error'] ?: ''; ?>
                </td>
                <?php if ($blShowBackTrace) { ?>
                <td style="width:40%;">
                    <textarea style="width:100%;" readonly data-ml-devbar-copy><?php echo trim(htmlentities(MLHelper::getSecretInstance()->maskText($item['back-trace']), ENT_COMPAT, 'UTF-8')); ?></textarea>
                </td>
                <?php } ?>
            </tr>
        <?php } ?>
    </table>
    <?php
}
$sContent = ob_get_contents();
ob_end_clean();
echo "Total query execution time :<b> ".microtime2human($totaltime).'</b><br />';
if ($iHidden > 0) {
    echo '<b>Limited: showing the first '.$iLimit.' of '.count($tpR).' queries and every failed one, '.$iHidden.' hidden.</b><br />';
}
echo '<br />'.$sContent;
