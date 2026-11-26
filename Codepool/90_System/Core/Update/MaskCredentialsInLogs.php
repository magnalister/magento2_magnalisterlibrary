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

/**
 * One-time scrub of credentials already written to the log files.
 *
 * MLLog::add() masks from now on, but every entry written before that carries the PassPhrase
 * and marketplace credentials in cleartext, and Tools > Log offers the files for download to
 * any backend admin. They do not age out on their own: Log::add() rotates only above 50 MB,
 * and the 14 day purge of old/*.log.gz runs only inside the next rotation - so without this
 * scrub the credentials stay readable indefinitely.
 *
 * WHICH FILES
 * Every log type that receives whole API requests or traces carrying them:
 *   MagnaConnector.log                   MagnaException::__construct(), every API failure
 *   UploadInvoices_<mpid>_Exception.log  MagnaConnector::getLastRequest()
 *   SyncOrderStatus_<mpid>_*.log         request/response, request-carrying backtraces
 *   OrderImport_<mpid>.log               shop API headers, e.g. X-Shopify-Access-Token
 * Active files are rewritten masked, so their history stays diagnosable. Rotated archives
 * (old/) and Tools > Log zip snapshots of the same types are deleted, since nothing else
 * ever would. Other log types - deleted_magnalister_products holds support backups - are
 * not touched.
 *
 * HOW
 * One file after another, line by line, through the same masking MLLog::add() applies to new
 * entries, followed by the value sweep maskText() for whatever the structural pass cannot
 * decode. Work spreads over several update requests through getParameters(), because one
 * request only gets a short time slice.
 *
 * There is deliberately no getProgress() override. callAjaxAfterUpdate() reads it before
 * execute() and rewinds its class counter while it is below 100 (Update.php:754-757); a
 * failure in a later pass then left the counter rewound with no parameters, and the class
 * ran again forever. Progress is reported through getInfo() only.
 *
 * SAFETY
 * - An exclusive lock keeps two update chains (two admins, two tabs) from interleaving.
 * - A resume is only trusted when work file and source still match the stored state:
 *   work file size, source inode and the md5 of its head.
 * - A read error is not mistaken for EOF: the read position is compared with the size.
 * - Before the swap the path must still point at the file that was read, with nothing
 *   appended. The scrubbed copy takes over the original's mode; a log owned by another
 *   user or group, or not writable, is left alone - replacing it would lock that owner
 *   out of its own log.
 * - Any failure leaves the original untouched and is recorded per file in
 *   general.secretmasking.logscrub.failures.v2; the done flag stays unset and the next
 *   plugin update retries. Re-scrubbing an already masked file changes nothing.
 *
 * ACCEPTED GAPS
 * - A shop whose backend nobody opens after an update is never scrubbed; update hooks have
 *   no other trigger.
 * - A log line of many megabytes is decoded in one piece and can exhaust memory.
 * - An entry appended in the microseconds between the final size check and the rename is
 *   lost. Everything appended earlier is either scrubbed or makes the pass resume.
 *
 * The keys are .v2 because the scope grew after the first version; .v1 never shipped.
 */
class ML_Core_Update_MaskCredentialsInLogs extends ML_Core_Update_Abstract {

    /** @var array glob patterns, relative to the log directory, of the log types to rewrite */
    protected $aLogPatterns = array(
        'MagnaConnector.log',
        'UploadInvoices_*_Exception.log',
        'SyncOrderStatus_*.log',
        'OrderImport_*.log',
    );

    /**
     * glob patterns of archived copies of those types: old/ holds Log::add() rotations,
     * the log root holds Tools > Log zip snapshots (Log::getZip())
     * @var array
     */
    protected $aArchivePatterns = array(
        'MagnaConnector_*.log.gz',
        'UploadInvoices_*_Exception_*.log.gz',
        'SyncOrderStatus_*.log.gz',
        'OrderImport_*.log.gz',
        'old/MagnaConnector_*.log.gz',
        'old/UploadInvoices_*_Exception_*.log.gz',
        'old/SyncOrderStatus_*.log.gz',
        'old/OrderImport_*.log.gz',
    );

    /** @var string global (mpid 0) flag marking the scrub as done */
    protected $sDoneKey = 'general.secretmasking.logscrubbed.v2';

    /** @var string global (mpid 0) state of an unfinished run, see loadRunState() */
    protected $sStateKey = 'general.secretmasking.logscrub.state.v2';

    /**
     * global (mpid 0) failure trace: run count, failed files with their cause, timestamp
     *
     * A failed scrub is otherwise invisible: execute() returns quietly so it does not block
     * the update chain, the chain sets after-update anyway and the backend stops triggering.
     *
     * @var string
     */
    protected $sFailureKey = 'general.secretmasking.logscrub.failures.v2';

    /** @var string lock file in the log directory, see execute() */
    protected $sLockFile = '.logscrub.lock';

    /** @var float seconds of work per request, below the update loop's own slice */
    protected $fTimeBudget = 8.0;

    /** @var array|null state of the current run, kept for getParameters() and getInfo() */
    protected $aRunState = null;

    /** @var bool set by execute() when there is more to do in the next request */
    protected $blMoreToDo = false;

    /**
     * reads a config value as stored
     *
     * The config table decodes JSON on read (Database/Model/Table/Abstract.php get() ->
     * Encoder::decode()), so an array written here comes back as an array and a scalar as a
     * string. Casting the result to string - as the first version did - turned every stored
     * state into the literal 'Array' and made it unreadable.
     *
     * @param string $sKey
     * @return mixed
     */
    protected function getConfigValue($sKey) {
        try {
            return MLDatabase::factory('config')->set('mpid', 0)->set('mkey', $sKey)->get('value');
        } catch (Exception $oEx) {
            // config table not available, e.g. during install
            return null;
        }
    }

    /**
     * @param string $sKey
     * @param mixed $mValue arrays are encoded by the config table itself
     * @return void
     */
    protected function setConfigValue($sKey, $mValue) {
        try {
            MLDatabase::factory('config')->set('mpid', 0)->set('mkey', $sKey)->set('value', $mValue)->save();
        } catch (Exception $oEx) {
            // see getConfigValue()
        }
    }

    /**
     * @return string the log directory, with a trailing separator
     */
    protected function getLogDir() {
        return rtrim(MLFilesystem::getLogPath(), '/\\').DIRECTORY_SEPARATOR;
    }

    /**
     * @return boolean
     */
    public function needExecution() {
        // Deliberately does not look at the files. execute() marks a run without any target
        // as done, so a missing flag always means "did not finish" - otherwise "nothing to
        // do" and "never ran" are indistinguishable when checking a rollout.
        $mDone = $this->getConfigValue($this->sDoneKey);
        return !(is_scalar($mDone) && (string)$mDone === '1');
    }

    /**
     * @return $this
     */
    public function execute() {
        $this->blMoreToDo = false;
        $sLogDir = $this->getLogDir();
        if (!is_dir($sLogDir)) {
            // nothing was ever logged
            return $this->finish(array('failed' => array()));
        }
        $rLock = @fopen($sLogDir.$this->sLockFile, 'c');
        if ($rLock === false) {
            // the directory is not writable, so no work file could be created either
            return $this->finish(array('failed' => array($this->sLockFile => 'lock')));
        }
        if (!flock($rLock, LOCK_EX | LOCK_NB)) {
            // another update chain is scrubbing right now; it finishes the job
            fclose($rLock);
            return $this;
        }

        $aState = $this->loadRunState();
        $fDeadline = microtime(true) + $this->fTimeBudget;
        while ($aState['index'] < count($aState['files'])) {
            $sResult = $this->scrubFile($aState, $fDeadline);
            if ($sResult === 'paused') {
                $this->blMoreToDo = true;
                break;
            }
            if ($sResult !== 'done') {
                $aState['failed'][$aState['files'][$aState['index']]] = $sResult;
            }
            $aState['index']++;
            $aState = array_merge($aState, $this->getEmptyFileState());
            if ($aState['index'] < count($aState['files']) && microtime(true) >= $fDeadline) {
                $this->blMoreToDo = true;
                break;
            }
        }
        $this->aRunState = $aState;
        if ($this->blMoreToDo) {
            $this->setConfigValue($this->sStateKey, $aState);
        } else {
            $this->deleteArchives($aState);
            $this->finish($aState);
        }
        flock($rLock, LOCK_UN);
        fclose($rLock);
        return $this;
    }

    /**
     * the state of an unfinished run, or a fresh run over the current target files
     *
     * Whether the stored position of a file can still be trusted is decided in scrubFile(),
     * against the files as they are on disk in that moment.
     *
     * @return array
     */
    protected function loadRunState() {
        $mState = $this->getConfigValue($this->sStateKey);
        if (is_array($mState) && isset($mState['files'], $mState['index']) && is_array($mState['files'])) {
            return array_merge(
                array('failed' => array()),
                $this->getEmptyFileState(),
                $mState
            );
        }
        return array_merge(
            array('files' => $this->getTargetFiles(), 'index' => 0, 'failed' => array()),
            $this->getEmptyFileState()
        );
    }

    /**
     * @return array the per-file part of the run state, for a file not yet started
     */
    protected function getEmptyFileState() {
        return array('offset' => 0, 'workSize' => 0, 'ino' => 0, 'dev' => 0, 'head' => '');
    }

    /**
     * @return array log file names, relative to the log directory
     */
    protected function getTargetFiles() {
        $sLogDir = $this->getLogDir();
        $aFiles = array();
        foreach ($this->aLogPatterns as $sPattern) {
            $aMatches = glob($sLogDir.$sPattern);
            foreach (is_array($aMatches) ? $aMatches : array() as $sPath) {
                if (is_file($sPath)) {
                    $aFiles[] = basename($sPath);
                }
            }
        }
        $aFiles = array_values(array_unique($aFiles));
        sort($aFiles);
        return $aFiles;
    }

    /**
     * md5 of the first 4 KB of the source, to notice a file that was replaced or rewritten
     * while its size stayed plausible
     *
     * @param resource $rIn
     * @return string
     */
    protected function getHead($rIn) {
        $sHead = (string)@fread($rIn, 4096);
        @rewind($rIn);
        return md5($sHead);
    }

    /**
     * scrubs the current file of the run until it is done or the time budget is used up
     *
     * @param array $aState run state, the per-file part is updated in place
     * @param float $fDeadline
     * @return string 'done', 'paused', or the cause of a failure
     */
    protected function scrubFile(&$aState, $fDeadline) {
        $sLogPath = $this->getLogDir().$aState['files'][$aState['index']];
        $sWorkPath = $sLogPath.'.scrub';
        clearstatcache();
        if (!is_file($sLogPath) || filesize($sLogPath) === 0) {
            @unlink($sWorkPath);
            return 'done';
        }
        $rIn = @fopen($sLogPath, 'rb');
        if ($rIn === false) {
            return 'open-source';
        }
        $aStat = fstat($rIn);
        $sHead = $this->getHead($rIn);

        // Resume only into a work file that still holds exactly what the last pass wrote, from
        // the very same source. Anything else starts this file over: appending to a mismatched
        // work file would drop everything before the offset. fseek() cannot decide this, it
        // reports success even for a position past EOF.
        $iOffset = (int)$aState['offset'];
        if ($iOffset > 0 && !(
            is_file($sWorkPath)
            && filesize($sWorkPath) === (int)$aState['workSize']
            && (int)$aStat['ino'] === (int)$aState['ino']
            && (int)$aStat['dev'] === (int)$aState['dev']
            && $sHead === $aState['head']
            && (int)$aStat['size'] >= $iOffset
        )) {
            $iOffset = 0;
        }
        $rOut = @fopen($sWorkPath, $iOffset > 0 ? 'ab' : 'wb');
        if ($rOut === false) {
            fclose($rIn);
            return 'open-work';
        }
        if ($iOffset > 0 && @fseek($rIn, $iOffset) !== 0) {
            fclose($rIn);
            fclose($rOut);
            @unlink($sWorkPath);
            return 'seek';
        }

        $sFailure = '';
        $blEof = false;
        $iRetries = 0;
        while (true) {
            $sLine = fgets($rIn);
            if ($sLine === false) {
                // fgets() reports a read error exactly like EOF, only the position tells them
                // apart. Taking a failed read for EOF would swap a truncated copy in.
                $aNow = fstat($rIn);
                $iPos = ftell($rIn);
                if (!is_array($aNow) || $iPos === false) {
                    $sFailure = 'read';
                    break;
                }
                if ($iPos >= $aNow['size']) {
                    $blEof = true;
                    break;
                }
                if (++$iRetries > 3) {
                    $sFailure = 'read';
                    break;
                }
                @fseek($rIn, $iPos); // clears the stream's EOF flag before the retry
                continue;
            }
            $iRetries = 0;
            $sOutput = $this->maskLine($sLine);
            $iWritten = @fwrite($rOut, $sOutput);
            // A full disk or an exhausted quota does not have to surface as false - fwrite()
            // may return 0 or fewer bytes than handed to it.
            if ($iWritten === false || $iWritten !== strlen($sOutput)) {
                $sFailure = 'write';
                break;
            }
            if (microtime(true) >= $fDeadline) {
                break;
            }
        }
        $iPos = (int)ftell($rIn);
        if ($sFailure === '' && @fflush($rOut) === false) {
            $sFailure = 'write';
        }
        if (@fclose($rOut) === false && $sFailure === '') {
            $sFailure = 'write';
        }
        if ($sFailure !== '') {
            fclose($rIn);
            @unlink($sWorkPath);
            return $sFailure;
        }

        if ($blEof) {
            clearstatcache();
            $aPath = @stat($sLogPath);
            if (!is_array($aPath)
                || (int)$aPath['ino'] !== (int)$aStat['ino']
                || (int)$aPath['dev'] !== (int)$aStat['dev']
                || (int)$aPath['size'] < $iPos
            ) {
                // Rotated, replaced or truncated while we read. Whatever sits at the path now
                // was written after the masking went live, and a rotated copy lands in old/,
                // which deleteArchives() removes. Our copy would overwrite the newer file.
                fclose($rIn);
                @unlink($sWorkPath);
                return 'done';
            }
            if ((int)$aPath['size'] === $iPos) {
                fclose($rIn);
                return $this->swapIn($sLogPath, $sWorkPath, $aPath);
            }
            // entries were appended after the last read - pick them up in the next pass
        }
        clearstatcache();
        $aState['offset'] = $iPos;
        $aState['workSize'] = (int)filesize($sWorkPath);
        $aState['ino'] = (int)$aStat['ino'];
        $aState['dev'] = (int)$aStat['dev'];
        $aState['head'] = $sHead;
        fclose($rIn);
        return 'paused';
    }

    /**
     * replaces the log with its scrubbed copy, unless that would hurt the log's owner
     *
     * @param string $sLogPath
     * @param string $sWorkPath
     * @param array $aPath stat() of the log
     * @return string 'done' or the cause of a failure
     */
    protected function swapIn($sLogPath, $sWorkPath, $aPath) {
        if (!is_writable($sLogPath)) {
            @unlink($sWorkPath);
            return 'not-writable';
        }
        // rename() hands the log over to whoever wrote the work file. If that is not the
        // log's owner, the owner - e.g. a cron running as another user - could no longer
        // append, and Log::add() would hit fwrite(false).
        $aWork = @stat($sWorkPath);
        if (!is_array($aWork) || (int)$aWork['uid'] !== (int)$aPath['uid'] || (int)$aWork['gid'] !== (int)$aPath['gid']) {
            @unlink($sWorkPath);
            return 'owner';
        }
        @chmod($sWorkPath, $aPath['mode'] & 0777);
        if (@rename($sWorkPath, $sLogPath) === false) {
            @unlink($sWorkPath);
            return 'rename';
        }
        return 'done';
    }

    /**
     * rewrites one line with every credential masked
     *
     * A line written by MLLog::add() looks like
     *   2026-09-03 12:34:32 (Build: 12574 ProcessId: 7703) {"display":{ ... }}
     * with a json_encode()d payload. That payload is masked structurally, exactly as
     * MLLog::add() masks a new entry. A line in any other shape - a truncated write, an entry
     * json_encode() once mangled, two entries on one line - is not guessed at; the value sweep
     * afterwards still catches every credential stored in the configuration, in its raw and
     * its escaped forms.
     *
     * @param string $sLine
     * @return string
     */
    protected function maskLine($sLine) {
        $oSecret = MLHelper::getSecretInstance();
        $aMatch = array();
        if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} \(Build:[^)]*\) )(.*)$/s', $sLine, $aMatch)) {
            $sPayload = rtrim($aMatch[2], "\r\n");
            $mDecoded = json_decode($sPayload, true);
            if (is_array($mDecoded)) {
                $mMasked = $oSecret->maskArray($mDecoded);
                if ($mMasked !== $mDecoded) {
                    // only lines that held a credential are re-encoded, the rest keeps its bytes
                    $sLine = $aMatch[1].$oSecret->encodeJson($mMasked).substr($aMatch[2], strlen($sPayload));
                }
            }
        }
        return $oSecret->maskText($sLine);
    }

    /**
     * deletes the archived copies of the scrubbed log types
     *
     * @param array $aState run state, failed deletions are added to it
     * @return void
     */
    protected function deleteArchives(&$aState) {
        $sLogDir = $this->getLogDir();
        foreach ($this->aArchivePatterns as $sPattern) {
            $aMatches = glob($sLogDir.$sPattern);
            foreach (is_array($aMatches) ? $aMatches : array() as $sPath) {
                if (is_file($sPath) && !@unlink($sPath)) {
                    $aState['failed'][substr($sPath, strlen($sLogDir))] = 'delete-archive';
                }
            }
        }
    }

    /**
     * ends the run: done when nothing failed, otherwise a failure trace and a retry with the
     * next plugin update
     *
     * @param array $aState
     * @return $this
     */
    protected function finish($aState) {
        $this->setConfigValue($this->sStateKey, '');
        if (!empty($aState['failed'])) {
            $mPrevious = $this->getConfigValue($this->sFailureKey);
            $this->setConfigValue($this->sFailureKey, array(
                'count'    => (is_array($mPrevious) && isset($mPrevious['count']) ? (int)$mPrevious['count'] : 0) + 1,
                'files'    => $aState['failed'],
                'failedAt' => date('Y-m-d H:i:s'),
            ));
            return $this;
        }
        $this->setConfigValue($this->sFailureKey, '');
        $this->setConfigValue($this->sDoneKey, '1');
        return $this;
    }

    /**
     * @return array parameters for the next request, empty when finished
     */
    public function getParameters() {
        if (!$this->blMoreToDo || !is_array($this->aRunState)) {
            return array();
        }
        return array(
            'maskCredentialsInLogsFile'   => (int)$this->aRunState['index'],
            'maskCredentialsInLogsOffset' => (int)$this->aRunState['offset'],
        );
    }

    /**
     * @return string
     */
    public function getInfo() {
        if ($this->blMoreToDo && is_array($this->aRunState)) {
            $iFiles = count($this->aRunState['files']);
            return 'Masking credentials in log files ('.min($this->aRunState['index'] + 1, $iFiles).'/'.$iFiles.')';
        }
        $mFailures = $this->getConfigValue($this->sFailureKey);
        if (is_array($mFailures) && !empty($mFailures['count'])) {
            return 'Masking credentials in log files - '.(int)$mFailures['count'].' previous run(s) failed';
        }
        return '';
    }
}
