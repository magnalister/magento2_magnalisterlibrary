<?php
if (!class_exists('ML', false))
    throw new Exception();
$tpR = MagnaConnector::gi()->getTimePerRequest();
if (!empty($tpR)) {
    $totaltime = 0;
    ob_start();
    ?>
    <table class="ml-css-apirequests" data-ml-devbar-filterable>
        <tr class="ml-css-head">
            <th class="ml-css-time">Time</th>
            <th class="ml-css-action">Action</th>
            <th class="ml-css-status">Status</th>
            <th class="ml-css-request">Request</th>
            <th class="ml-css-response">Response</th>
        </tr>
        <?php foreach ($tpR as $item) {
            $sTrace = '';
            if (isset($item['response']['plugin-trace'])) {
                $sTrace = $item['response']['plugin-trace'];
                unset($item['response']['plugin-trace']);
            }
            $sAction = isset($item['request']['ACTION']) ? $item['request']['ACTION'] : '';
            $blError = (bool)preg_match('/ERROR|UNKNOWN|INVALID|TIMEOUT/i', $item['status']);
            ?>
            <tr class="ml-css-row ml-css-<?php echo strtolower($item['status']); ?><?php echo $blError ? ' ml-devbar-error' : ''; ?>" data-ml-devbar-time="<?php echo (float)$item['time']; ?>">
                <td class="ml-css-time"><?php echo microtime2human($item['time']) ?></td>
                <td class="ml-css-action"><?php echo htmlspecialchars($sAction); ?></td>
                <td class="ml-css-status"><?php echo htmlspecialchars($item['status']); ?></td>
                <td class="ml-css-request">
                    <?php if (isset($item['url'])) { ?>
                        <div class="ml-devbar-url" data-ml-devbar-copy><?php echo htmlspecialchars($item['url']); ?></div>
                    <?php } ?>
                    <textarea class="ml-devbar-json" readonly data-ml-devbar-title="<?php echo htmlspecialchars($sAction.' - Request'); ?>"><?php echo htmlspecialchars(json_indent($item['request'])); ?></textarea>
                    <?php if ($sTrace !== '' && MLSetting::gi()->get('blShowBackTrace')) { ?>
                        <details class="ml-devbar-trace"><summary>Plugin-Trace</summary><pre data-ml-devbar-copy><?php echo htmlspecialchars(is_scalar($sTrace) ? $sTrace : print_r($sTrace, true)); ?></pre></details>
                    <?php } ?>
                </td>
                <td class="ml-css-response">
                    <textarea class="ml-devbar-json" readonly data-ml-devbar-title="<?php echo htmlspecialchars($sAction.' - Response'); ?>"><?php echo htmlspecialchars(isset($item['response']) ? json_indent($item['response']) : '--'); ?></textarea>
                </td>
            </tr>
            <?php $totaltime += $item['time']; ?>
        <?php } ?>
    </table>
        <?php
        $sContent=  ob_get_contents();
        ob_end_clean();
        echo 'Total request time :<b> '.microtime2human($totaltime).'</b><br /><br />'.$sContent;
    }
?>