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

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

class ML_Tools_Controller_Main_Tools_Filesystem_Log extends ML_Core_Controller_Abstract {
    protected $aParameters = array('controller');
    protected $aFileList = null;
    protected $aResults = null;
    protected $aFilters = null;

    public function __construct() {
        parent::__construct();
        $this->download();
    }

    /** Archived logs stay private and are streamed through the authenticated controller. */
    protected function download() {
        $sName = MLRequest::gi()->data('dlold');
        if (!is_string($sName) || $sName === '' || basename($sName) !== $sName || !preg_match('/\.log\.gz$/D', $sName)) {
            return false;
        }
        $sDirectory = realpath(MLFilesystem::getLogPath('old'));
        $sPath = realpath(MLFilesystem::getLogPath('old/' . $sName));
        if ($sDirectory === false || $sPath === false || dirname($sPath) !== $sDirectory || !is_file($sPath)) {
            return false;
        }
        $this->streamFile($sPath, $sName);
        return true;
    }

    protected function streamFile($sPath, $sName) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $sName . '"');
        header('Content-Length: ' . filesize($sPath));
        header('Cache-Control: private, no-store');
        readfile($sPath);
        exit;
    }

    protected function getFileList() {
        if ($this->aFileList === null) {
            $this->aFileList = array();
            foreach (MLFilesystem::glob(MLFilesystem::getLogPath('*.log')) as $sFile) {
                if (is_file($sFile) && !is_link($sFile)) {
                    $this->aFileList[] = basename($sFile, '.log');
                }
            }
            sort($this->aFileList, SORT_NATURAL | SORT_FLAG_CASE);
        }
        return $this->aFileList;
    }

    protected function getOldContents() {
        $sName = MLRequest::gi()->data('logfile');
        if (!is_string($sName) || !in_array($sName, $this->getFileList(), true)) {
            return array();
        }
        $aFiles = array();
        foreach (MLFilesystem::glob(MLFilesystem::getLogPath('old/*.log.gz')) as $sFile) {
            if (strpos(basename($sFile), $sName . '_') === 0) {
                $aFiles[] = basename($sFile);
            }
        }
        rsort($aFiles, SORT_STRING);
        return $aFiles;
    }

    /** Read scalar form values without converting arrays into strings. */
    protected function input($sKey, $sDefault = '') {
        $mValue = MLRequest::gi()->data($sKey);
        return is_string($mValue) || is_numeric($mValue) ? trim((string)$mValue) : $sDefault;
    }

    protected function getFilters() {
        if ($this->aFilters !== null) {
            return $this->aFilters;
        }
        $aTerms = MLRequest::gi()->data('terms');
        if (!is_array($aTerms)) {
            $aTerms = array($this->input('pattern1'), $this->input('pattern2'), $this->input('pattern3'));
        }
        $aClean = array();
        foreach ($aTerms as $mTerm) {
            if (is_string($mTerm) && trim($mTerm) !== '') {
                $aClean[] = trim($mTerm);
            }
        }
        $this->aFilters = array(
            'logfile' => $this->input('logfile'), 'terms' => $aClean,
            'mode' => $this->input('mode') === 'regex' ? 'regex' : 'text',
            'match' => $this->input('match') === 'any' ? 'any' : 'all',
            'case' => $this->input('case') === '1',
            'datefrom' => $this->input('datefrom'), 'dateto' => $this->input('dateto'),
            // Browser timezone of the date bounds; empty = bounds are log time.
            'timezone' => $this->input('timezone')
        );
        return $this->aFilters;
    }

    /** Normalize calendar bounds lexically; getResults() converts them from the browser timezone into log time. */
    protected function dateBound($sValue, $blEnd) {
        if ($sValue === '') {
            return '';
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?$/D', $sValue, $aParts)
            || !checkdate((int)$aParts[2], (int)$aParts[3], (int)$aParts[1])
            || (isset($aParts[4]) && ((int)$aParts[4] > 23 || (int)$aParts[5] > 59 || (isset($aParts[6]) && (int)$aParts[6] > 59)))) {
            throw new InvalidArgumentException('Use a valid date (YYYY-MM-DD), optionally followed by a time.');
        }
        if (!isset($aParts[4])) {
            return substr($sValue, 0, 10) . ($blEnd ? ' 23:59:59' : ' 00:00:00');
        }
        return substr($sValue, 0, 10) . ' ' . $aParts[4] . ':' . $aParts[5] . ':' . (isset($aParts[6]) ? $aParts[6] : ($blEnd ? '59' : '00'));
    }

    /** Validate regexes without leaking warnings or disturbing the application's error handler. */
    protected function regexMatches($sPattern, $sLine) {
        set_error_handler(function () { return true; }, E_WARNING);
        $mMatch = preg_match($sPattern, $sLine);
        restore_error_handler();
        if ($mMatch === false) {
            throw new InvalidArgumentException('Invalid or overly complex regular expression: ' . $sPattern);
        }
        return $mMatch === 1;
    }

    protected function matchesTerms($sLine, $aFilters) {
        foreach ($aFilters['terms'] as $sTerm) {
            $blMatch = $aFilters['mode'] === 'regex'
                ? $this->regexMatches($sTerm, $sLine)
                : (($aFilters['case'] ? strpos($sLine, $sTerm) : stripos($sLine, $sTerm)) !== false);
            if ($blMatch && $aFilters['match'] === 'any') {
                return true;
            }
            if (!$blMatch && $aFilters['match'] === 'all') {
                return false;
            }
        }
        return empty($aFilters['terms']) || $aFilters['match'] === 'all';
    }

    /** Preserve the payload verbatim; object, array, scalar and malformed data are all valid log content. */
    protected function parseLine($sLine, $iLine, $iOffset) {
        $sLine = rtrim($sLine, "\r\n");
        $aEntry = array('line' => $iLine, 'offset' => $iOffset, 'date' => '', 'build' => '', 'process' => '', 'data' => $sLine);
        if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\s+\(([^)]*)\)\s*(.*)$/sD', $sLine, $aParts)) {
            $aEntry['date'] = $aParts[1];
            $aEntry['data'] = $aParts[3];
            if (preg_match('/\bBuild:\s*(.*?)(?=\s+ProcessId:|$)/', $aParts[2], $aBuild)) {
                $aEntry['build'] = trim($aBuild[1]);
            }
            if (preg_match('/\bProcessId:\s*(\S+)/', $aParts[2], $aProcess)) {
                $aEntry['process'] = $aProcess[1];
            }
        }
        return $aEntry;
    }

    /**
     * Scan a size-bounded snapshot, retaining only the two previews or a page of 50 older matches.
     * Byte offsets keep More stable when writers append new lines. Rotation/truncation requires Show again.
     * Memory is bounded by retained entries, rather than the total file size.
     */
    protected function getResults() {
        if ($this->aResults !== null) {
            return $this->aResults;
        }
        $aResult = array('entries' => array(), 'oldest' => array(), 'total' => 0, 'remaining' => 0, 'before' => null, 'snapshot' => '', 'archives' => array(), 'errors' => array());
        $aFilters = $this->getFilters();
        if ($aFilters['logfile'] === '') {
            return $this->aResults = $aResult;
        }
        $rFile = false;
        try {
            if (!in_array($aFilters['logfile'], $this->getFileList(), true)) {
                throw new InvalidArgumentException('Select an available log file.');
            }
            if (count($aFilters['terms']) > 20) {
                throw new InvalidArgumentException('Use at most 20 search terms.');
            }
            foreach ($aFilters['terms'] as $sTerm) {
                if (strlen($sTerm) > 1000) {
                    throw new InvalidArgumentException('Each search term can contain at most 1000 bytes.');
                }
                if ($aFilters['mode'] === 'regex') {
                    $this->regexMatches($sTerm, '');
                }
            }
            $sFrom = $this->dateBound($aFilters['datefrom'], false);
            $sTo = $this->dateBound($aFilters['dateto'], true);
            if ($sFrom !== '' && $sTo !== '' && strcmp($sFrom, $sTo) > 0) {
                throw new InvalidArgumentException('The end date must be on or after the start date.');
            }
            $oLogTime = MLHelper::gi('LogTimestamp');
            if ($sFrom !== '') {
                $sFrom = $oLogTime->fromTimeZone($sFrom, $aFilters['timezone']);
            }
            if ($sTo !== '') {
                $sTo = $oLogTime->fromTimeZone($sTo, $aFilters['timezone']);
            }
            $rFile = fopen(MLFilesystem::getLogPath($aFilters['logfile'] . '.log'), 'rb');
            if ($rFile === false) {
                throw new RuntimeException('The log file could not be opened.');
            }
            $aStat = fstat($rFile);
            $iSize = $aStat['size'];
            $sIdentity = $aStat['dev'] . ':' . $aStat['ino'] . ':';
            $sSnapshot = $this->input('snapshot');
            if ($sSnapshot !== '') {
                if (strpos($sSnapshot, $sIdentity) !== 0 || !ctype_digit(substr($sSnapshot, strlen($sIdentity))) || (float)substr($sSnapshot, strlen($sIdentity)) > $iSize) {
                    throw new RuntimeException('The log changed or rotated. Run Show again.');
                }
                $iSize = (int)substr($sSnapshot, strlen($sIdentity));
            }
            $sBefore = $this->input('before');
            $blMore = $sBefore !== '';
            if ($blMore && ($sSnapshot === '' || !ctype_digit($sBefore) || (float)$sBefore > $iSize)) {
                throw new InvalidArgumentException('The result page expired. Run Show again.');
            }
            $iBefore = (int)$sBefore;
            $aFirst = array();
            $aTail = array();
            $iEligible = 0;
            $iLine = 0;
            while (($iOffset = ftell($rFile)) < $iSize && ($sLine = fgets($rFile)) !== false) {
                $iLine++;
                if (ftell($rFile) > $iSize) {
                    break;
                }
                $aEntry = $this->parseLine($sLine, $iLine, $iOffset);
                if (($sFrom !== '' || $sTo !== '') && ($aEntry['date'] === '' || ($sFrom !== '' && strcmp($aEntry['date'], $sFrom) < 0) || ($sTo !== '' && strcmp($aEntry['date'], $sTo) > 0))) {
                    continue;
                }
                if (!$this->matchesTerms($sLine, $aFilters)) {
                    continue;
                }
                $aResult['total']++;
                if (count($aFirst) < 5) {
                    $aFirst[] = $aEntry;
                }
                if (!$blMore || ($aResult['total'] > 5 && $iOffset < $iBefore)) {
                    $iEligible++;
                    $aTail[] = $aEntry;
                    if (count($aTail) > ($blMore ? 50 : 10)) {
                        array_shift($aTail);
                    }
                }
            }
            if (!feof($rFile) && ftell($rFile) < $iSize) {
                throw new RuntimeException('The log could not be read completely. Run Show again.');
            }
            if ($blMore) {
                $aResult['entries'] = array_reverse($aTail);
                $aResult['remaining'] = max(0, $iEligible - count($aTail));
            } elseif ($aResult['total'] <= 10) {
                $aResult['entries'] = array_reverse($aTail);
            } else {
                $aTail = array_slice($aTail, -5);
                $aResult['entries'] = array_reverse($aTail);
                $aResult['oldest'] = array_reverse($aFirst);
                $aResult['remaining'] = $aResult['total'] - 10;
            }
            if (!empty($aResult['entries'])) {
                $aLast = end($aResult['entries']);
                $aResult['before'] = $aLast['offset'];
            }
            // Only the returned rows get an absolute time; the browser shows it in the viewer's timezone.
            foreach (array('entries', 'oldest') as $sList) {
                foreach ($aResult[$sList] as $iKey => $aEntry) {
                    $aResult[$sList][$iKey]['isodate'] = $oLogTime->toIso($aEntry['date']);
                }
            }
            $aResult['logtimezone'] = $oLogTime->getLogTimeZoneName();
            $aResult['snapshot'] = $sIdentity . $iSize;
            foreach ($this->getOldContents() as $sArchive) {
                $aResult['archives'][] = array('name' => $sArchive, 'url' => $this->getCurrentUrl(array('dlold' => $sArchive)));
            }
        } catch (Exception $oException) {
            $aResult = array('entries' => array(), 'oldest' => array(), 'total' => 0, 'remaining' => 0, 'before' => null, 'snapshot' => '', 'archives' => array(), 'errors' => array($oException->getMessage()));
        }
        if (is_resource($rFile)) {
            fclose($rFile);
        }
        return $this->aResults = $aResult;
    }

    public function callAjaxLogs() {
        $aResult = $this->getResults();
        MLSetting::gi()->add('aAjax', array('success' => empty($aResult['errors']), 'log' => $aResult));
    }
}
