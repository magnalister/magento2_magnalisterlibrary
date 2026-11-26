<?php
/*
 * This class will be overwritten by shopify module see (if you change something here consider this)
 *      magnalister/git/v3/magnalister/Codepool/70_Shop/Shopify/View/Main/Debug/bar/time.php
 *      magnalister/git/v3/magnalister/Codepool/70_Shop/ShopwareCloud/View/Main/Debug/bar/time.php
 */

if (!class_exists('ML', false))
    throw new Exception();
global $_updaterTime, $_executionTime;
$_executionTime = microtime(true) - $_executionTime;
$aStats = array(
    'Page' => microtime2human($_executionTime),
    'Updater' => microtime2human($_updaterTime),
    'API requests' => microtime2human(MagnaConnector::gi()->getRequestTime()),
    'Processing' => microtime2human($_executionTime - $_updaterTime - MagnaConnector::gi()->getRequestTime()),
);
if (function_exists('memory_get_peak_usage')) {
    $aStats['Peak memory'] = round(memory_get_peak_usage(true) / 1048576, 1).' MB';
}
$aStats['Queries'] = MLDatabase::getDbInstance()->getQueryCount();
$aStats['Query time'] = microtime2human(MLDatabase::getDbInstance()->getRealQueryTime());
if (MLSetting::gi()->get('blDebug')) {
    // not in the HTML comment of non-debug pages
    $aStats['Lib path'] = htmlspecialchars(MLFilesystem::getLibPath());
}
// one line per value: without blDebug this is printed as HTML comment (bar.php)
?>
<div class="ml-devbar-stats">
<?php foreach ($aStats as $sLabel => $sValue) { ?>
    <div class="ml-devbar-stat<?php echo $sLabel === 'Page' ? ' is-key' : ''; ?>"><span><?php echo $sLabel; ?></span> <b><?php echo $sValue; ?></b></div>
<?php } ?>
</div>
