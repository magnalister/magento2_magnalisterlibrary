<?php
if (!class_exists('ML', false))
    throw new Exception();
if (MLHttp::gi()->isAjax()) {
    ob_start();
} else {
    ?><div id="debug-setting-all"><?php
}

// Group settings by category — most-used groups first
$aGroups = array(
    'Debug & Logging' => array('blDebug', 'blShowInfos', 'blShowWarnings', 'blShowFatal', 'blShowBackTrace', 'iSqlLogLimit'),
    'Prepare / Upload Test' => array('blDryAddItems', 'blPreventRedirect'),
    'UI Test' => array('sTranslationLanguage', 'blShowTranslationKeys', 'blTemplateDebug'),
    'API & Update' => array('sUpdateUrl', 'sApiUrl'),
    'Tools Menu' => array('sShowToolsMenu'),
    'Cron & Sync' => array('blCronDryRun', 'blCleanRunOncePerSession'),
    'Cache & Performance' => array('blUseCache'),
    'Data Encoding' => array('blJsonBase64'),
    'Orders' => array('iOrderPastInterval'),
);

$sInfoIconUrl = MLHttp::gi()->getResourceUrl('images_information.png');

// Descriptions for each setting
$aDescriptions = array(
    'blDebug'                  => 'Enable debug mode — shows the debug bar and disables progress bar animation',
    'blShowInfos'              => 'Show info-level messages in the debug bar (Dev)',
    'blShowWarnings'           => 'Show PHP warnings and notices in the debug bar (Dev)',
    'blShowFatal'              => 'Show fatal errors in the debug bar (Dev)',
    'blShowBackTrace'          => 'Show the back-trace of every SQL query and API request in the debug bar — makes the debug bar much larger',
    'iSqlLogLimit'             => 'Maximum number of SQL queries listed in the debug bar, failed queries are always listed (default: 0 = no limit)',
    'blDryAddItems'            => 'Simulate product upload without sending data to the marketplace',
    'blPreventRedirect'        => 'Prevent page redirects after form submission — useful for inspecting responses',
    'sTranslationLanguage'     => 'Switch the plugin UI language for testing translations',
    'blShowTranslationKeys'    => 'Show translation keys instead of translated text — helps find missing translations',
    'blTemplateDebug'          => 'Show template file paths in the HTML output (Dev)',
    'sUpdateUrl'               => 'URL of the magnalister update server',
    'sApiUrl'                  => 'URL of the magnalister API server',
    'sShowToolsMenu'           => 'Select which debug bar panel opens by default',
    'blCronDryRun'             => 'Run cron jobs without executing the actual sync — logs what would happen',
    'blCleanRunOncePerSession' => 'Limit cleanup routines to once per session to speed up page loads',
    'blUseCache'               => 'Enable file-based caching for API responses and config data',
    'blJsonBase64'             => 'Base64-encode JSON payloads sent to the API — use when server has WAF issues',
    'iOrderPastInterval'       => 'How far back (in seconds) to look for orders during import (default: 604800 = 7 days)',
);

$aData = $this->getData();
$sCssUrl = MLHttp::gi()->getResourceUrl('css_magnalister.tools.setting.css');

// Collect any settings not in a group
$aGroupedKeys = array();
foreach ($aGroups as $aKeys) {
    $aGroupedKeys = array_merge($aGroupedKeys, $aKeys);
}
$aUngrouped = array();
foreach ($aData as $sName => $mValue) {
    if (!in_array($sName, $aGroupedKeys)) {
        $aUngrouped[$sName] = $mValue;
    }
}
if (!empty($aUngrouped)) {
    $aGroups['Other'] = array_keys($aUngrouped);
}
?>
<link rel="stylesheet" href="<?php echo $sCssUrl ?>" />
<form action="<?php echo $this->getCurrentUrl() ?>" method="post">
    <div>
        <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
            <input type="hidden" name="<?php echo $sName ?>" value="<?php echo $sValue ?>"/>
        <?php } ?>

        <?php foreach ($aGroups as $sGroupLabel => $aKeys) { ?>
            <div class="dev-settings-group">
                <div class="dev-settings-group-header"><?php echo $sGroupLabel ?></div>
                <div class="dev-settings-group-body">
                    <?php foreach ($aKeys as $sName) {
                        if (!array_key_exists($sName, $aData)) continue;
                        $mValue = $aData[$sName];
                    ?>
                        <div class="dev-settings-row">
                            <label class="dev-settings-label" for="<?php echo $sName ?>">
                                <?php echo $sName ?>
                            </label>
                            <?php if (isset($aDescriptions[$sName])) { ?>
                                <div class="mlhelp ml-js-noBlockUi dev-settings-info">
                                    <a data-ml-modal="#modal-dev-<?php echo $sName ?>" style="background: url('<?php echo $sInfoIconUrl ?>') no-repeat center center"> </a>
                                    <div class="ml-modal dialog2" id="modal-dev-<?php echo $sName ?>" title="<?php echo $sName ?>">
                                        <?php echo $aDescriptions[$sName] ?>
                                    </div>
                                </div>
                            <?php } else { ?>
                                <div class="dev-settings-info-spacer"></div>
                            <?php } ?>
                            <div class="dev-settings-value">
                                <?php if (substr($sName, 0, 2) == 'bl') { ?>
                                    <input type="hidden" name="<?php echo MLHttp::gi()->parseFormFieldName('setting['.$sName.']') ?>" value="0"/>
                                    <input id="<?php echo $sName ?>" type="checkbox" name="<?php echo MLHttp::gi()->parseFormFieldName('setting['.$sName.']') ?>"<?php echo($mValue ? ' checked="checked"' : '') ?> value="1"/>
                                <?php } elseif (substr($sName, 0, 1) == 's' || substr($sName, 0, 1) == 'i') { ?>
                                    <?php if ($sName === 'sShowToolsMenu' || $sName === 'sTranslationLanguage') {
                                        $aValues = $sName === 'sTranslationLanguage' ? MLI18n::gi()->getPossibleLanguages() :
                                            array('', 'time', 'settings', 'sql', 'api', 'config', 'request', 'messages', 'session', 'tree');
                                    ?>
                                        <select onchange="jqml(this).closest('form').submit()" id="<?php echo $sName ?>" name="<?php echo MLHttp::gi()->parseFormFieldName('setting['.$sName.']') ?>">
                                            <?php foreach ($aValues as $sOptionValue) { ?>
                                                <option <?php echo $sOptionValue == $mValue ? 'selected="selected" ' : '';?>value="<?php echo $sOptionValue ?>"><?php echo $sOptionValue ?></option>
                                            <?php } ?>
                                        </select>
                                    <?php } else { ?>
                                        <input id="<?php echo $sName ?>" type="text" name="<?php echo MLHttp::gi()->parseFormFieldName('setting['.$sName.']') ?>" value="<?php echo $mValue ?>" />
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <div class="dev-settings-actions">
            <input class="mlbtn mlbtn-action" type="submit" value="Save Settings" />
            <?php if($this->isChanged()){?>
                <input class="mlbtn" type="submit" name="<?php echo MLHttp::gi()->parseFormFieldName('resetSetting') ?>" value="Reset to Defaults"/>
            <?php } ?>
        </div>
    </div>
</form>
<?php
    if (MLHttp::gi()->isAjax()) {
        MLSetting::gi()->add('aAjaxPlugin', array('dom' => array('#debug-setting-all' => ob_get_contents())));
        ob_end_clean();
    } else {
        ?></div><?php
    }
?>
