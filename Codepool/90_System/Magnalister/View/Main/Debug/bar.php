<?php
if (!class_exists('ML', false))
    throw new Exception();
try {
    if (MLSetting::gi()->get('blDebug')) {
        $blAjax = MLHttp::gi()->isAjax();
        $sShowToolsMenu = MLSetting::gi()->data('sShowToolsMenu');
        $iProblems = 0; // failed queries and api requests - red badge on the closed bar
        $aSummary = array(); // shown on the closed bar on hover
        // count, summed time and failed entries of a query/request log - shown as tab badge
        $fnLogStats = function ($aLog, $fnIsError) {
            $aStats = array('count' => 0, 'time' => 0, 'errors' => 0);
            foreach (is_array($aLog) ? $aLog : array() as $aItem) {
                $aStats['count']++;
                $aStats['time'] += isset($aItem['time']) ? (float)$aItem['time'] : 0;
                if ($fnIsError($aItem)) {
                    $aStats['errors']++;
                }
            }
            return $aStats;
        };
        $fnIsRequestError = function ($aItem) {
            $sStatus = isset($aItem['status']) ? (string)$aItem['status'] : '';
            return (bool)preg_match('/ERROR|UNKNOWN|INVALID|TIMEOUT|^[45]\d\d$/i', $sStatus);
        };
        $fnRequestLogContent = function ($sKey, $sTitle, $sTemplate, $sSelectKey, $aStats) use ($sShowToolsMenu) {
            return array(
                'key'      => $sKey,
                'title'    => $sTitle,
                'template' => $sTemplate,
                'content'  => array(),
                'badge'    => $aStats['count'] > 0 ? $aStats['count'].' &middot; '.microtime2human($aStats['time']) : '',
                'error'    => $aStats['errors'] > 0,
                'selected' => $sShowToolsMenu == $sSelectKey
            );
        };
        // 'key' stays stable: the JS remembers the open panel by it, sShowToolsMenu values are older than it
        $aContents = array();
        if (class_exists('MagnaConnector', false) && class_exists('ML_Database_Model_DB', false)) {
            $aContents[] = array(
                'key'      => 'time',
                'title'    => 'Time',
                'template' => 'time',
                'content'  => array(),
                'selected' => $sShowToolsMenu == 'time'
            );
        }
        if (!$blAjax) {
            $aContents[] = array(
                'key'      => 'dev-settings',
                'title'    => 'Settings',
                'template' => 'setting',
                'content'  => '',
                'selected' => $sShowToolsMenu == 'settings'
            );
        }
        if (class_exists('ML_Database_Model_DB', false)) {
            $aSqlStats = $fnLogStats(MLDatabase::getDbInstance()->getTimePerQuery(), function ($aItem) {
                return !empty($aItem['error']);
            });
            $iProblems += $aSqlStats['errors'];
            $aSummary['queries'] = MLDatabase::getDbInstance()->getQueryCount().' q';
            $aContents[] = array(
                'key'      => 'sql-log',
                'title'    => 'SQL',
                'template' => 'sql-log',
                'content'  => array(),
                'badge'    => MLDatabase::getDbInstance()->getQueryCount().' &middot; '.microtime2human($aSqlStats['time']),
                'error'    => $aSqlStats['errors'] > 0,
                'selected' => $sShowToolsMenu == 'sql'
            );
        }
        if (class_exists('MagnaConnector', false)) {
            $aStats = $fnLogStats(MagnaConnector::gi()->getTimePerRequest(), $fnIsRequestError);
            $iProblems += $aStats['errors'];
            $aSummary['api'] = $aStats['count'].' api';
            $aContents[] = $fnRequestLogContent('api-requests', 'API', 'api-requests', 'api', $aStats);
        }
        if (class_exists('\ML_Shopify_Helper_ShopifyInterfaceRequestHelper', false)) {
            $aStats = $fnLogStats(ML_Shopify_Helper_ShopifyInterfaceRequestHelper::gi()->getLogPerRequest(), $fnIsRequestError);
            $iProblems += $aStats['errors'];
            $aContents[] = $fnRequestLogContent('shopify-api-requests', 'Shopify API', 'shopify-api-requests', 'shopify-api', $aStats);
        }
        if (class_exists('\ML_ShopwareCloud_Helper_ShopwareCloudInterfaceRequestHelper', false)) {
            $aStats = $fnLogStats(ML_ShopwareCloud_Helper_ShopwareCloudInterfaceRequestHelper::gi()->getLogPerRequest(), $fnIsRequestError);
            $iProblems += $aStats['errors'];
            $aContents[] = $fnRequestLogContent('shopware-cloud-api-requests', 'Shopware API', 'shopwarecloud-api-requests', 'shopwarecloud-api', $aStats);
        }
        try {
            MLImage::gi();
            $aContents[] = array(
                'key'      => 'image-processing-time',
                'title'    => 'Images',
                'template' => 'image',
                'content'  => array(),
                'selected' => $sShowToolsMenu == 'image'
            );
        } catch (Exception $ex) {

        }
        if (!$blAjax) {
            try {
                $aContents[] = array(
                    'key'      => 'modul-config',
                    'title'    => 'Config',
                    'template' => 'print_m',
                    'content'  => MLModule::gi()->getConfigAndDefaultConfig(),
                    'selected' => $sShowToolsMenu == 'config'
                );
            } catch (Exception $oEx) {
            }
        }
        try {
            $aData = MLRequest::gi()->data();
            $aContents[] = array(
                'key'      => 'http-request',
                'title'    => 'Request',
                'template' => 'dbug',
                'content'  => array(
                    'Controller' => MLSetting::gi()->sMainController.(isset($aData['method']) ? '::callAjax'.ucfirst($aData['method']).'()' : ''),
                    'Request'    => $aData
                ),
                'selected' => $sShowToolsMenu == 'request'
            );
        } catch (Exception $oEx) {
        }
        if (!$blAjax) {
            $aContents[] = array(
                'key'      => 'ajax',
                'title'    => 'Ajax',
                'template' => 'ajax',
                'content'  => array(),
                'selected' => $sShowToolsMenu == 'ajax'
            );
        }
        $aContents[] = array(
            'key'      => 'messages',
            'title'    => 'Messages',
            'template' => 'Messages',
            'content'  => array(),
            'selected' => $sShowToolsMenu == 'messages'
        );
        if (!$blAjax) {
            $aContents[] = array(
                'key'      => 'session',
                'title'    => 'Session',
                'template' => 'print_m',
                'content'  => MLSession::gi()->data(),
                'selected' => $sShowToolsMenu == 'session'
            );
        }
        try {
            $aContents[] = array(
                'key'      => 'class-tree',
                'title'    => 'Classes',
                'template' => 'class-tree',
                'content'  => MLSetting::gi()->get('aDevBar-ClassTree'),
                'selected' => $sShowToolsMenu == 'tree'
            );
        } catch (Exception $oEx) {
        }
        $sPinned = '';
        foreach ($aContents as $iContent => $aContent) {
            // defence in depth: sweep every panel's markup for known credential
            // values, so a panel added later is covered by default
            $aContents[$iContent]['rendered'] = trim(MLHelper::getSecretInstance()->maskText($this->includeViewBuffered('main_debug_bar_'.strtolower($aContent['template']), array('aContent' => $aContent['content']))));
            if ($aContent['template'] === 'time') {
                // time.php turned the global start timestamp into the page duration
                global $_executionTime;
                $aSummary = array('time' => microtime2human($_executionTime)) + $aSummary;
                $aContents[$iContent]['badge'] = microtime2human($_executionTime)
                    .(function_exists('memory_get_peak_usage') ? ' &middot; '.round(memory_get_peak_usage(true) / 1048576, 1).' MB' : '');
            }
            if (!empty($aContents[$iContent]['rendered']) && $sPinned === '' && $sShowToolsMenu != '' && !empty($aContent['selected'])) {
                $sPinned = $aContent['key'];
            }
        }
        if (!empty($aContents)) {
            ?>
                <div<?php echo $blAjax ? '' : ' id="devBar"'; ?> class="ml-js-noBlockUi ml-devbar<?php echo $blAjax ? ' ml-devbar-sub' : ''; ?><?php echo $iProblems > 0 ? ' ml-devbar-has-errors' : ''; ?>" data-ml-devbar-problems="<?php echo $iProblems; ?>"<?php echo $sPinned === '' ? '' : ' data-ml-devbar-pinned="'.$sPinned.'"'; ?>>
                    <?php if (!$blAjax) { ?>
                        <button type="button" class="ml-devbar-fab" data-ml-devbar-action="open" title="magnalister debug bar (Alt+Shift+D)" aria-label="Open the debug bar">
                            <span class="ml-devbar-fab-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 7l-5 5 5 5"/><path d="M16 7l5 5-5 5"/><path d="M14 4l-4 16"/></svg></span>
                            <span class="ml-devbar-fab-summary">
                                <?php foreach ($aSummary as $sSummaryKey => $sSummary) { ?>
                                    <span<?php echo $sSummaryKey === 'time' ? '' : ' class="is-muted"'; ?>><?php echo $sSummary; ?></span>
                                <?php } ?>
                                <span class="ml-devbar-fab-failed"<?php echo $iProblems > 0 ? '' : ' hidden'; ?>><?php echo $iProblems; ?> failed</span>
                            </span>
                            <span class="ml-devbar-fab-badge"<?php echo $iProblems > 0 ? '' : ' hidden'; ?>><?php echo $iProblems; ?></span>
                        </button>
                    <?php } ?>
                    <div class="ml-devbar-head">
                        <?php if (!$blAjax) { ?>
                            <button type="button" class="ml-devbar-mark" data-ml-devbar-action="close" title="Close (Esc / Alt+Shift+D)" aria-label="Close the debug bar"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 7l-5 5 5 5"/><path d="M16 7l5 5-5 5"/><path d="M14 4l-4 16"/></svg></button>
                        <?php } ?>
                        <div class="ml-devbar-tabbar" role="tablist" aria-label="Debug panels">
                            <?php foreach ($aContents as $aContent) {
                                if (!empty($aContent['rendered'])) {
                                    ?><button type="button" role="tab" class="ml-devbar-tab<?php echo empty($aContent['error']) ? '' : ' ml-devbar-error'; ?>" data-ml-devbar-key="<?php echo $aContent['key']; ?>"><?php
                                        ?><span class="ml-devbar-tab-label"><?php echo htmlspecialchars($aContent['title']); ?></span><?php
                                        ?><span class="ml-devbar-badge"><?php echo empty($aContent['badge']) ? '' : $aContent['badge']; /* html, built from numbers above */ ?></span><?php
                                    ?></button><?php
                                }
                            } ?>
                        </div>
                        <?php if (!$blAjax) { ?>
                            <div class="ml-devbar-tools">
                                <button type="button" class="ml-devbar-tool" data-ml-devbar-action="maximize" title="Maximize / restore (Alt+Shift+M)" aria-label="Maximize"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg></button>
                                <button type="button" class="ml-devbar-tool" data-ml-devbar-action="close" title="Close (Esc / Alt+Shift+D) - Alt+Shift+A opens the latest ajax request" aria-label="Close"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg></button>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="ml-devbar-body">
                        <?php foreach ($aContents as $aContent) {
                            if (!empty($aContent['rendered'])) {
                                ?><section class="ml-devbar-panel" role="tabpanel" data-ml-devbar-key="<?php echo $aContent['key']; ?>"><?php
                                    echo $aContent['rendered'];
                                ?></section><?php
                            }
                        } ?>
                    </div>
                </div>
            <?php
            if (!$blAjax) {
                // only in debug mode: the script also hooks fetch() for the Ajax panel
                MLSettingRegistry::gi()->addJs('magnalister.debugbar.js');
                MLSetting::gi()->add('aCss', 'magnalister.debugbar.css?%s', true);
                // feedback points (magnalister.feedback.js): where to send them and which page this is.
                // Not without a shop id: such a shop cannot send, and its points would share one storage with others.
                $iFeedbackShopId = (int)MLShop::gi()->getShopId();
                if ($iFeedbackShopId > 0) {
                    $aFeedbackPost = MLHttp::gi()->getNeededFormFields();
                    $aFeedbackPost[MLHttp::gi()->parseFormFieldName('ajax')] = 'true';
                    // blDebug is set per request when it comes from the URL, so the ajax request carries it too
                    $aFeedbackPost[MLHttp::gi()->parseFormFieldName('MLDEBUG')] = 'true';
                    // the start page has no controller in the request; the API requires one for every point
                    $sFeedbackController = (string)MLRequest::gi()->data('controller');
                    $sFeedbackController = ($sFeedbackController === '') ? 'main' : $sFeedbackController;
                    ?>
                    <div id="ml-feedback-config" style="display:none"
                         data-url="<?php echo htmlspecialchars(MLHttp::gi()->getUrl(array('controller' => 'do_feedback', 'kind' => 'ajax')), ENT_QUOTES) ?>"
                         data-post="<?php echo htmlspecialchars(json_encode($aFeedbackPost), ENT_QUOTES) ?>"
                         data-field="<?php echo htmlspecialchars(MLHttp::gi()->parseFormFieldName('__'), ENT_QUOTES) ?>"
                         data-shop="<?php echo $iFeedbackShopId ?>"
                         data-controller="<?php echo htmlspecialchars($sFeedbackController, ENT_QUOTES) ?>"
                         data-mp="<?php echo htmlspecialchars((string)MLRequest::gi()->data('mp'), ENT_QUOTES) ?>"></div>
                    <?php
                    MLSettingRegistry::gi()->addJs('magnalister.feedback.js');
                    MLSetting::gi()->add('aCss', 'magnalister.feedback.css?%s', true);
                }
            }
        }
    } else {
        ?><!--<?php echo "\n".strip_tags(str_replace('&nbsp;', ' ', $this->includeViewBuffered('main_debug_bar_time', array('aContent' => array()))))."\n"; ?>--><?php
    }
} catch (Exception $oEx) {
    echo $oEx->getMessage();
}
?>
