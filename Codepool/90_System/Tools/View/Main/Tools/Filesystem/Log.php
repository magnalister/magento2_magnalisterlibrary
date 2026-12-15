<?php
if (!class_exists('ML', false)) {
    throw new Exception();
}
MLSettingRegistry::gi()->addJs('magnalister.tools.log.js');
MLSettingRegistry::gi()->addCss('magnalister.tools.log.css');
$aFilters = $this->getFilters();
$aResults = $this->getResults();
$aTerms = empty($aFilters['terms']) ? array('') : $aFilters['terms'];
$aArchives = $this->getOldContents();
$aDisplayDates = array();
foreach (array('datefrom' => false, 'dateto' => true) as $sDateKey => $blEnd) {
    try { $aDisplayDates[$sDateKey] = str_replace(' ', 'T', $this->dateBound($aFilters[$sDateKey], $blEnd)); }
    catch (Exception $oDateException) { $aDisplayDates[$sDateKey] = ''; }
}
$escape = function ($mValue) { return htmlspecialchars((string)$mValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$field = function ($sName) use ($escape) { return $escape(MLHttp::gi()->parseFormFieldName($sName)); };
?>
<section id="ml-log-explorer" class="ml-js-noBlockUi" aria-label="Log explorer"
         data-term-name="<?php echo $field('terms'); ?>[]"
         data-ajax-name="<?php echo $field('ajax'); ?>"
         data-method-name="<?php echo $field('method'); ?>"
         data-before-name="<?php echo $field('before'); ?>"
         data-snapshot-name="<?php echo $field('snapshot'); ?>">
    <header class="ml-log-head">
        <div><h2>Log explorer</h2><p>Search the full log. Inspect the data behind each entry.</p></div>
        <span class="ml-log-badge" data-log-file-label><?php echo $escape($aFilters['logfile'] === '' ? 'No file selected' : $aFilters['logfile'] . '.log'); ?></span>
    </header>
    <form class="ml-js-noBlockUi" action="<?php echo $escape($this->getCurrentUrl()); ?>" method="post" data-log-form>
        <?php foreach (MLHttp::gi()->getNeededFormFields() as $sName => $sValue) { ?>
            <input type="hidden" name="<?php echo $escape($sName); ?>" value="<?php echo $escape($sValue); ?>" />
        <?php } ?>
        <input type="hidden" name="<?php echo $field('timezone'); ?>" value="<?php echo $escape($aFilters['timezone']); ?>" data-log-timezone />

        <div class="ml-log-filter-grid">
            <label class="ml-log-file">Log file
                <select name="<?php echo $field('logfile'); ?>" required data-log-file>
                    <option value="">Select a log file</option>
                    <?php foreach ($this->getFileList() as $sFile) { ?>
                        <option value="<?php echo $escape($sFile); ?>" <?php echo $aFilters['logfile'] === $sFile ? 'selected' : ''; ?>><?php echo $escape($sFile); ?>.log</option>
                    <?php } ?>
                </select>
            </label>
            <label>From date<input type="datetime-local" step="1" name="<?php echo $field('datefrom'); ?>" value="<?php echo $escape($aDisplayDates['datefrom']); ?>" /></label>
            <label>Through date<input type="datetime-local" step="1" name="<?php echo $field('dateto'); ?>" value="<?php echo $escape($aDisplayDates['dateto']); ?>" /></label>
            <label>Search mode<select name="<?php echo $field('mode'); ?>" data-log-mode><option value="text" <?php echo $aFilters['mode'] === 'text' ? 'selected' : ''; ?>>Plain text</option><option value="regex" <?php echo $aFilters['mode'] === 'regex' ? 'selected' : ''; ?>>Regular expression</option></select></label>
            <label>Combine terms<select name="<?php echo $field('match'); ?>"><option value="all" <?php echo $aFilters['match'] === 'all' ? 'selected' : ''; ?>>Match all (AND)</option><option value="any" <?php echo $aFilters['match'] === 'any' ? 'selected' : ''; ?>>Match any (OR)</option></select></label>
        </div>
        <div class="ml-log-search-bar">
            <div class="ml-log-terms" data-log-terms>
                <?php foreach ($aTerms as $iTerm => $sTerm) { ?>
                    <div class="ml-log-term-row"><input type="search" data-log-term name="<?php echo $field('terms'); ?>[]" value="<?php echo $escape($sTerm); ?>" placeholder="Word, order ID or /pattern/i" aria-label="Search term <?php echo $iTerm + 1; ?>" maxlength="1000" /><button type="button" class="ml-log-term-button" data-action="remove-term" title="Remove this term" aria-label="Remove search term <?php echo $iTerm + 1; ?>">−</button></div>
                <?php } ?>
            </div>
            <button type="button" class="ml-log-term-button" data-action="add-term" title="Add search term" aria-label="Add search term">+</button>
            <button type="submit" class="is-primary" data-log-show>Show</button>
        </div>
        <div class="ml-log-filter-foot">
            <label class="ml-log-checkbox"><input type="checkbox" name="<?php echo $field('case'); ?>" value="1" <?php echo $aFilters['case'] ? 'checked' : ''; ?> /> Case sensitive (plain text)</label>
            <span data-log-timezone-hint>Dates use your browser’s timezone (the log file stores <?php echo $escape(MLHelper::gi('LogTimestamp')->getLogTimeZoneName()); ?> time). Empty dates include all days.</span>
            <button type="button" class="ml-log-link" data-action="clear-filters">Clear filters</button>
        </div>
        <p class="ml-log-hint" data-log-regex-hint <?php echo $aFilters['mode'] === 'regex' ? '' : 'hidden'; ?>>Regular expressions need delimiters, for example <code>/error|failed/i</code>. Each field is a separate condition.</p>
    </form>
    <div class="ml-log-errors" role="alert" data-log-errors <?php echo empty($aResults['errors']) ? 'hidden' : ''; ?>><?php echo $escape(implode(' ', $aResults['errors'])); ?></div>
    <div class="ml-log-results-head"><h3>Results <span class="ml-log-count" data-log-count><?php echo (int)$aResults['total']; ?></span></h3><span class="ml-log-muted" role="status" aria-live="polite" data-log-status></span></div>
    <div data-log-results>
        <div class="ml-log-empty"><?php echo $aFilters['logfile'] === '' ? 'Select a log file and choose Show to begin.' : 'Loading entries…'; ?></div>
    </div>
    <div class="ml-log-gap" data-log-gap hidden><span data-log-remaining></span><button type="button" data-action="more">More older results</button></div>
    <details class="ml-log-archives" data-log-archives <?php echo empty($aArchives) ? 'hidden' : ''; ?>><summary>Archived log files <span data-log-archive-count>(<?php echo count($aArchives); ?>)</span></summary><p>Download an archived file. Filters above search the current log.</p><ul data-log-archive-list>
            <?php foreach ($aArchives as $sArchive) { ?><li><a class="ml-js-noBlockUi" href="<?php echo $escape($this->getCurrentUrl(array('dlold' => $sArchive))); ?>"><?php echo $escape($sArchive); ?></a></li><?php } ?>
    </ul></details>
    <div class="ml-log-modal" role="dialog" aria-modal="true" aria-labelledby="ml-log-modal-title" hidden data-log-modal>
        <div class="ml-log-modal-panel"><header><h3 id="ml-log-modal-title">Entry data</h3><button type="button" data-action="close-modal" aria-label="Close data viewer">Close (Esc)</button></header><div data-log-modal-body></div></div>
    </div>
    <textarea data-log-bootstrap hidden aria-hidden="true"><?php
        $iFlags = defined('JSON_PARTIAL_OUTPUT_ON_ERROR') ? JSON_PARTIAL_OUTPUT_ON_ERROR : 0;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) { $iFlags |= JSON_INVALID_UTF8_SUBSTITUTE; }
        echo $escape(json_encode($aResults, $iFlags));
    ?></textarea>
    <noscript><p>Enable JavaScript for the structured log viewer, copying and loading more results.</p></noscript>
</section>
