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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */



define('ML_LOG_API_REQUESTS', false);

//require_once(DIR_MAGNALISTER_INCLUDES . 'lib/functionLib.php');

# Magnalister class
class ML_Core_Helper_MagnaConnector {
	const DEFAULT_TIMEOUT_RECEIVE = 60;
	const DEFAULT_TIMEOUT_SEND    = 10;

	/** After a timeout: seconds to wait before going on, and how often per PHP process. */
	const TIMEOUT_PAUSE_SECONDS = 2;
	const TIMEOUT_PAUSE_MAX_PER_PROCESS = 5;
	/**
	 * After a timeout: seconds added to short timeouts, and where that stops. Lasts for the PHP process.
	 */
	const TIMEOUT_RAISE_STEP_SECONDS = 2;
	const TIMEOUT_RAISE_LIMIT_SECONDS = 10;
	/** How often in a row HTTPS may fail without plain HTTP being a replacement before a PHP process stops trying it. */
	const HTTPS_FAILURES_PER_PROCESS = 2;

	private static $instance = NULL;
	/** cURL status shared by all connectors of this PHP process; every page load starts fresh. */
	private static $aProcessCURLStatus = null;

	private $passPhrase;
	private $language = 'english';
	private $subsystem = 'Core';
	private $timeoutrc = self::DEFAULT_TIMEOUT_RECEIVE; /* Receive Timeout in Seconds */
	private $timeoutsn = self::DEFAULT_TIMEOUT_SEND;    /* Send Timeout in Seconds    */
	private $lastRequest = array();
	private $requestTime = 0;
	private $addRequestProps = array();
	private $timePerRequest = array();
	private $cURLStatus = array ('use' => true, 'ssl' => true);
	private $iTimeoutPauses = 0;
	private $iHttpsFailures = 0;
	/** Package version of the shop system, read once per PHP process (Shopware 6 reads composer.json). */
	private $sPluginVersion = null;

	protected $aSubmittedRequest = array();

	private function __construct() {
            $this->language = MLI18n::gi()->getLang();
            $this->updatePassPhrase();
            $this->cURLStatusInit();
	}

    protected function getCacheKey($aRequestFields) {
        $aCalcCacheFields = array_change_key_case($aRequestFields, CASE_UPPER);
        unset($aCalcCacheFields['ECHOREQUEST']);
        $sCacheName =
            strtoupper(__class__) . '__' .
            strtolower(
                $aCalcCacheFields['SUBSYSTEM'] . '_' .
                (strtolower($aCalcCacheFields['SUBSYSTEM']) != 'core' ? $aCalcCacheFields['MARKETPLACEID'] . '_' : '') .
                $aCalcCacheFields['ACTION'] . '_' .
                md5(json_encode($aCalcCacheFields))
            ) . '.json';
        return $sCacheName;
    }

    private function __clone() {}
	
	/**
	 *
	 * @return MagnaConnector
	 */
	public static function gi() {
		if (self::$instance == NULL) {
			self::$instance = new self();
		}
		return self::$instance;
	}
	
	public function setLanguage($lang) {
		$this->language = $lang;
	}

	public function setSubsystem($subsystem) {
		$this->subsystem = $subsystem;
	}

	public function getSubsystem() {
		return $this->subsystem;
	}

	public function setAddRequestsProps($addReqProps) {
		if (!is_array($addReqProps)) {
			$this->addRequestProps = array();
		} else {
			$this->addRequestProps = $addReqProps;
		}
	}
    
    public function getAddRequestsProps() {
        return $this->addRequestProps;
    }

    public function updatePassPhrase() {
        $aRequest = MLRequest::gi()->data();
        if (isset($aRequest['controller'])&& $aRequest['controller'] == 'configuration' 
                && isset($aRequest['field']) && isset($aRequest['field']['general.passphrase']) 
                && is_scalar($aRequest['field']['general.passphrase'])
                // an emptied field is not a new PassPhrase, see Configuration::saveAction()
                && trim($aRequest['field']['general.passphrase']) !== '') {
            $this->passPhrase = $aRequest['field']['general.passphrase'];
        } else {
            $this->passPhrase = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.passphrase')->get('value');
        }
    }

    public function setPassPhrase($pp) {
        $this->passPhrase = $pp;
    }

    public function setTimeOutInSeconds($timeout) {
		$this->timeoutrc = $timeout;
	}

	public function resetTimeOut() {
		$this->timeoutrc = self::DEFAULT_TIMEOUT_RECEIVE;
	}

	public function getLastRequest() {
		return $this->lastRequest;
	}
	
	/**
	 * The status lives for the current PHP process only, never in the session: a failed request must
	 * not switch the following page loads to plain http or to fsockopen.
	 */
	protected function cURLStatusSave() {
		self::$aProcessCURLStatus = $this->cURLStatus;
		MLHelper::gi('remote')->setCURLStatus($this->cURLStatus['use']);
	}

	protected function cURLStatusInit() {
		if (is_array(self::$aProcessCURLStatus)) {
			$this->cURLStatus = self::$aProcessCURLStatus;
			return;
		}

		$this->cURLStatus['use'] = MLHelper::gi('remote')->getCURLStatus();
		
		if ($this->cURLStatus['use']) {
			$cURLVersion = curl_version();
			if (!is_array($cURLVersion) || !array_key_exists('protocols', $cURLVersion) || !array_key_exists('version', $cURLVersion)) {
				$this->cURLStatus['use'] = false;
			} else {
				$this->cURLStatus['ssl'] = in_array('https', $cURLVersion['protocols']);
			}
		}
		$this->cURLStatusSave();
	}
	
	private function fwrite_stream($fp, $string) {
	    for ($written = 0, $len = strlen($string); $written < $len; $written += $fwrite) {
	        $fwrite = fwrite($fp, substr($string, $written));
	        if ($fwrite === false) {
	            return $written;
	        }
	    }
	    return $written;
	}

	private function file_post_contents($url, $request, $stripHeaders = true) {
		$eol = "\r\n";
        $sUrlSting = $url;
		$url = parse_url($url);

		if (!isset($url['port'])) {
			if ($url['scheme'] == 'http') {
				$url['port'] = 80;
			} else if ($url['scheme'] == 'https') {
				$url['port'] = 443;
			}
		}
		$url['query'] = isset($url['query']) ? $url['query'] : '';
		$url['protocol'] = $url['scheme'].'://';

		$login = isset($url['user']) ? $url['user'].(isset($url['pass']) ? ':'.$url['pass'] : '') : '';
		$headers =
			"POST ".$url['path']." HTTP/1.0".$eol.
			"Host: ".$url['host'].$eol.
			"Referer: ".  MLHttp::gi()->getBaseUrl().$eol.
			"User-Agent: MagnaConnect NativeVersion".$eol.
			(($login != '') ? "Authorization: Basic ".base64_encode($login).$eol : '').
			"Content-Type: text/plain".$eol.
			"Content-Length: ".strlen($request).$eol.$eol.
			$request;
		
		//echo print_m($headers."\n\n");
		
		$result = '';
		
		$requestTime = microtime(true);
		
		$fp = false;
		$errno = $errstr = null;
		try {
			// This fallback is used when a cURL request failed before (cURL is then disabled for the rest of the PHP process).
			// For https URLs the ssl:// transport is needed, otherwise plain HTTP is sent to port 443, the response
			// is empty and every request fails with "Service layer response invalid" (MagnaException::INVALID_RESPONSE).
			// ssl:// is supported by fsockopen() in all PHP versions (needs the openssl extension, same as cURL with https).
			$sHost = ($url['scheme'] == 'https') ? 'ssl://'.$url['host'] : $url['host'];
			$fp = @fsockopen($sHost, $url['port'], $errno, $errstr, $this->timeoutsn);
		} catch (Exception $e) { }
			
		if (!is_resource($fp)) {
			$curRequestTime = microtime(true) - $requestTime;
            $e = new MagnaException(MLI18n::gi()->ML_INTERNAL_API_TIMEOUT, MagnaException::TIMEOUT, $this->lastRequest, $result, $curRequestTime);
            $this->setTimePerRequest(array (
				'request' => $this->lastRequest,
				'time' => $curRequestTime,
                'response' => $result,
				'status' => 'TIMEOUT (Send)',
                'url' => $sUrlSting,
			));
			throw $e;
			return;
		}
		#echo print_m($headers."\n\n", trim(var_dump_pre($fp, true)));
		$this->fwrite_stream($fp, $headers);

		stream_set_timeout($fp, $this->timeoutrc);
		stream_set_blocking($fp, false);

		$info = stream_get_meta_data($fp);
		while ((!feof($fp)) && (!$info['timed_out'])) { 
			$result .= fgets($fp, 4096);
			$info = stream_get_meta_data($fp);
		}
		fclose($fp);

		#echo print_m($result, '$result');
		$curRequestTime = microtime(true) - $requestTime;
		
		if ($info['timed_out']) {
            $e = new MagnaException(MLI18n::gi()->ML_INTERNAL_API_TIMEOUT, MagnaException::TIMEOUT, $this->lastRequest, $result, $curRequestTime);
			$this->setTimePerRequest(array (
				'request' => $this->lastRequest,
                'response' => $result,
				'time' => $curRequestTime,
				'status' => 'TIMEOUT (Receive)',
                'url' => $sUrlSting,
			));
			throw $e;
		}

		if ($stripHeaders && (($nlpos = strpos($result, "\r\n\r\n")) !== false)) { // removes headers
			$result = substr($result, $nlpos + 4);
		}

		$this->requestTime += microtime(true) - $requestTime;

		return $result;
	}
	
	/**
	 * The receive timeout of the next request. Short timeouts grow after earlier timeouts of the process,
	 * long ones are left alone.
	 */
	private function effectiveTimeout() {
		$iRaise = empty($this->cURLStatus['timeoutRaise']) ? 0 : (int)$this->cURLStatus['timeoutRaise'];
		// 0 means "no limit" to cURL and has to stay that.
		if ($this->timeoutrc <= 0 || $this->timeoutrc >= self::TIMEOUT_RAISE_LIMIT_SECONDS) {
			return $this->timeoutrc;
		}
		return min(self::TIMEOUT_RAISE_LIMIT_SECONDS, $this->timeoutrc + $iRaise);
	}

	/**
	 * Gives a busy server a moment and lets the following requests of the process wait a little longer.
	 */
	private function slowDownAfterTimeout() {
		$iWaited = $this->effectiveTimeout();
		$iRaise = empty($this->cURLStatus['timeoutRaise']) ? 0 : (int)$this->cURLStatus['timeoutRaise'];
		$this->cURLStatus['timeoutRaise'] = min(self::TIMEOUT_RAISE_LIMIT_SECONDS, $iRaise + self::TIMEOUT_RAISE_STEP_SECONDS);
		$this->cURLStatusSave();
		// Only after a short wait: a server that already had the limit or longer gains nothing from a pause.
		$blShortWait = $iWaited > 0 && $iWaited < self::TIMEOUT_RAISE_LIMIT_SECONDS;
		// Limited per process: a sync run sends many requests and has to stay inside its time limit.
		// Some hosts disable sleep(); calling it there is a fatal error since PHP 8.
		if ($blShortWait && $this->iTimeoutPauses < self::TIMEOUT_PAUSE_MAX_PER_PROCESS && function_exists('sleep')) {
			$this->iTimeoutPauses++;
			sleep(self::TIMEOUT_PAUSE_SECONDS);
		}
	}

	/**
	 * Whether a response body carries an answer of the API, which is always wrapped in {# ... #}.
	 */
	private function isApiAnswer($response) {
		return is_string($response) && (strpos($response, '{#') !== false) && (strpos($response, '#}') !== false);
	}

	/**
	 * Tells whether the request left over the connection. Over HTTPS that means the secure connection was up.
	 */
	private function requestWasSent($connection) {
		return curl_getinfo($connection, CURLINFO_REQUEST_SIZE) > 0;
	}

	/**
	 * Tells whether a plain HTTP answer only redirects to HTTPS, which makes plain HTTP no transport for the API there.
	 */
	private function isRedirectToHttps($connection, $cURLVersion) {
		if (!is_array($cURLVersion) || !isset($cURLVersion['protocols']) || !in_array('https', $cURLVersion['protocols'])) {
			return false;
		}
		$aInfo = curl_getinfo($connection);
		// "redirect_url" exists since PHP 5.3.7. Without it the answer is handled as before.
		if (!is_array($aInfo) || !isset($aInfo['http_code']) || !isset($aInfo['redirect_url'])) {
			return false;
		}
		return in_array((int)$aInfo['http_code'], array(301, 302, 307, 308))
			&& (stripos($aInfo['redirect_url'], 'https://') === 0);
	}

	private function curlRequest($url, $request, $useSSL = true) {
		if (!$this->cURLStatus['use']) {
			return $this->file_post_contents($url, $request);
		}
		
		$connection = curl_init();
		$cURLVersion = curl_version();
		
		// The process can be on plain HTTP from an earlier failure. Read here, because the status changes below.
		$blProcessOnHttp = !$this->cURLStatus['ssl'];
		// When neither HTTPS nor plain HTTP reaches the API, the rest of this process stops waiting for HTTPS.
		$hasSSL = $this->cURLStatus['ssl'] && $useSSL && $this->iHttpsFailures < self::HTTPS_FAILURES_PER_PROCESS;
		if ($hasSSL) {
			$url = str_replace('http://', 'https://', $url);
		} else {
			$url = str_replace('https://', 'http://', $url);
		}
		curl_setopt($connection, CURLOPT_URL, $url);
		if ($hasSSL) {
			MLHelper::gi('remote')->setSslVerifyOptions($connection);
			if (defined('MAGNA_CURLOPT_SSLVERSION')) {
				curl_setopt($connection, CURLOPT_SSLVERSION, MAGNA_CURLOPT_SSLVERSION);
			}
		}
		curl_setopt($connection, CURLOPT_USERAGENT, "MagnaConnect cURLVersion".($hasSSL ? ' (SSL)' : ''));
		curl_setopt($connection, CURLOPT_FRESH_CONNECT, true);
		curl_setopt($connection, CURLOPT_REFERER, MLHttp::gi()->getBaseUrl());
		curl_setopt($connection, CURLOPT_POST, true);
		curl_setopt($connection, CURLOPT_POSTFIELDS, $request);
		curl_setopt($connection, CURLOPT_TIMEOUT, $this->effectiveTimeout());
		curl_setopt($connection, CURLOPT_CONNECTTIMEOUT, $this->timeoutsn);
		curl_setopt($connection, CURLOPT_RETURNTRANSFER, 1);

		$requestTime = microtime(true);
		$response = curl_exec($connection);
		#echo var_dump_pre($response, 'response');
		$curRequestTime = microtime(true) - $requestTime;
		$this->requestTime += $curRequestTime;
		#echo var_dump_pre(curl_error($connection), 'curl_error');
		
		if (curl_errno($connection) == CURLE_OPERATION_TIMEOUTED) {
			
			/* This detects a very seldom cURL bug, where cURL doesn't close the connection,
			 * even though it received everything in time. The connection is closed just because of
			 * of a timeout. If the respone is complete we can assume that this cURL version
			 * has a bug and we can switch to the fsocket version.
			 */
			if ($this->isApiAnswer($response)) {
                // Since PHP 8.0, curl_close() does nothing: the cURL handle is an object and gets freed automatically
                // once it is no longer used. So on PHP 8 and newer the call is skipped (it is deprecated since PHP 8.5),
                // and on PHP 7.x and older it still runs. PHP_VERSION_ID exists since PHP 5.2.7.
                if (PHP_VERSION_ID < 80000) {
                    curl_close($connection);
                }
				$this->cURLStatus['use'] = false;
				$this->cURLStatusSave();
				
				return $response;
			}
			
			// HTTPS has already answered in this process, or the request went out over the secure connection just
			// now. Either way HTTPS works from this shop and the timeout means the server is busy: keep the
			// transport, slow down, and report the timeout.
			if ($hasSSL && (!empty($this->cURLStatus['httpsAnswered']) || $this->requestWasSent($connection))) {
				$this->slowDownAfterTimeout();
				$sResponse = is_string($response) ? $response : '';
				$this->setTimePerRequest(array (
					'request' => $this->lastRequest,
					'response' => $sResponse,
					'time' => $curRequestTime,
					'status' => 'TIMEOUT (Receive)',
					'url' => $url,
				));
				throw new MagnaException(MLI18n::gi()->ML_INTERNAL_API_TIMEOUT, MagnaException::TIMEOUT, $this->lastRequest, $sResponse, $curRequestTime);
			}

			// A shop that never got an answer over HTTPS and whose secure connection did not come up may not be
			// able to use it at all (old or special servers): no exception here, the fallbacks below retry over
			// plain HTTP and then over the socket.
		}
		
		if (
			$hasSSL
			&& MLHelper::gi('remote')->isSslVerifyEnabled()
			&& MLHelper::gi('remote')->isCertificateError(curl_errno($connection))
		) {
			// keep https, only without certificate check, so the shop keeps working
			MLHelper::gi('remote')->disableSslVerify($url, curl_error($connection));
			return $this->curlRequest($url, $request, true);
		}

		if (curl_error($connection) != '') {
			if ($hasSSL) {
				$this->cURLStatus['ssl'] = false;
				$this->cURLStatusSave();

				// Plain HTTP replaces HTTPS for the rest of the process only if it gives an API answer. A redirect or an
				// error page shows that it is no replacement here, so the next request tries HTTPS again.
				$sHttpResponse = $this->curlRequest($url, $request, false);
				if (!$this->isApiAnswer($sHttpResponse)) {
					$this->cURLStatus['ssl'] = true;
					$this->cURLStatusSave();
					$this->iHttpsFailures++;
				}

				return $sHttpResponse;
			} else {
				$this->cURLStatus['use'] = false;
				$this->cURLStatusSave();
				
				return $this->file_post_contents($url, $request);
			}
		}

		if ($useSSL && $blProcessOnHttp && $this->isRedirectToHttps($connection, $cURLVersion)) {
			// The process was on plain HTTP from an earlier failure, and this server only points to HTTPS. So
			// plain HTTP is no transport here: the process goes back to HTTPS and the request is sent once more.
			if (PHP_VERSION_ID < 80000) {
				curl_close($connection);
			}
			$this->cURLStatus['ssl'] = true;
			$this->cURLStatusSave();

			return $this->curlRequest($url, $request);
		}

		if ($hasSSL) {
			$this->iHttpsFailures = 0;
		}
		if ($hasSSL && empty($this->cURLStatus['httpsAnswered'])) {
			// Remembered for the process, so that a later timeout is not taken for "HTTPS does not work here".
			$this->cURLStatus['httpsAnswered'] = true;
			$this->cURLStatusSave();
		}

		// Since PHP 8.0, curl_close() does nothing: the cURL handle is an object and gets freed automatically
		// once it is no longer used. So on PHP 8 and newer the call is skipped (it is deprecated since PHP 8.5),
		// and on PHP 7.x and older it still runs. PHP_VERSION_ID exists since PHP 5.2.7.
		if (PHP_VERSION_ID < 80000) {
		    curl_close($connection);
		}

		return $response;
	}
    protected function buildRequestFields($requestFields){
        if (!is_array($requestFields) || empty($requestFields)) {
			return false;
		}
			
		if (!empty($this->addRequestProps)) {
			$requestFields = array_merge(
				$this->addRequestProps,
				$requestFields
			);
		}

		$requestFields['PASSPHRASE'] = $this->passPhrase;
		if (MLSetting::gi()->get('blDebug')) {
			$requestFields['ECHOREQUEST'] = true;
		}
		if (!isset($requestFields['SUBSYSTEM'])) {
			$requestFields['SUBSYSTEM'] = $this->subsystem;
		}
		$requestFields['LANGUAGE'] = $this->language;
        $requestFields['CLIENTVERSION'] = MLSetting::gi()->get('sClientVersion');
        $requestFields['CLIENTBUILDVERSION'] = MLSetting::gi()->get('sClientBuild');
        $requestFields['SHOPSYSTEM'] = MLShop::gi()->getShopSystemName();
        $requestFields['PLUGINVERSION'] = $this->getPluginVersion();
        return $requestFields;
    }

    private function getPluginVersion() {
        if ($this->sPluginVersion === null) {
            try {
                $this->sPluginVersion = (string)MLShop::gi()->getInstalledPluginVersion();
            } catch (Exception $oEx) { // PHP 5.6 exceptions do not implement Throwable.
                $this->sPluginVersion = '';
            } catch (Throwable $oEx) {
                $this->sPluginVersion = '';
            }
        }
        return $this->sPluginVersion;
    }

    /**
     * Handles the submission of a request with caching support. If a cached version
     * of the request exists and is valid, it is returned instead of making a new request.
     * Optionally, the cache can be purged beforehand.
     *
     * Note: it doesn't cache responses with status 'ERROR'.
     *
     * A purge returns a fresh response and refreshes the copy kept for this request: the
     * in-request copies of the same request are dropped, the API is asked again and a later
     * non-purge call of the same request in the same PHP request gets the fresh response.
     *
     * @param array $aRequestFields The fields to include in the request.
     * @param int $iLifeTime The cache lifetime in seconds. Defaults to 3600 seconds (1 hour).
     * @param bool $blPurge Whether to purge the cache before making the request. Defaults to false.
     * @return array The response data from the submitted request, either from cache or a direct submission.
     */
    public function submitRequestCached($aRequestFields, $iLifeTime = 3600, $blPurge = false) {
        $aRequestFields = $this->buildRequestFields($aRequestFields);
        $sCacheName = $this->getCacheKey($aRequestFields);

        $oCache = MLCache::gi();
        if ($blPurge) {
            $oCache->delete($sCacheName);
            $aMemoFields = $aRequestFields;
            $this->arrayEntitiesToUTF8($aMemoFields);
            unset($this->aSubmittedRequest[md5(base64_encode(json_encode($aMemoFields)))]);
        }
        if (!$oCache->exists($sCacheName)) {
            $aResult= $this->submitRequest($aRequestFields, $blPurge);
            if ($aResult['STATUS'] == 'SUCCESS') { //only cache successful requests
                $oCache->set($sCacheName, $aResult, $iLifeTime);
                if ($blPurge) {
                    $this->aSubmittedRequest[md5(base64_encode(json_encode($aMemoFields)))] = $aResult;
                }
            }
        } else{
            $this->arrayEntitiesToUTF8($aRequestFields);
            $sRequestString=base64_encode(json_encode($aRequestFields));
            $sMd5= md5($sRequestString);
            if(!isset($this->aSubmittedRequest[$sMd5])){
                $aResult = $oCache->get($sCacheName);
                $this->aSubmittedRequest[$sMd5] = $aResult;
            }else{
                $aResult = $this->aSubmittedRequest[$sMd5];
            }
            $this->setTimePerRequest(array (
                'request' => $aRequestFields,
                'response' => $this->aSubmittedRequest[$sMd5],
                'time' => 0,
                'status' => 'SUCCESS_CACHED',
                'url' => '',
            ));
        }
        return $aResult;
    }

    public function submitRequest($requestFields, $blForce = false) {
        $requestFields = $this->buildRequestFields($requestFields);
        if ($requestFields === false) {
            return false;
        }
		/* Requests is complete, save it. */
		$this->lastRequest = $requestFields;
		#echo print_m($this->lastRequest, (strpos(DIR_WS_CATALOG, HTTP_SERVER) === 0) ? DIR_WS_CATALOG : HTTP_SERVER.DIR_WS_CATALOG);
		if (ML_LOG_API_REQUESTS) file_put_contents(DIR_MAGNALISTER.'debug.log', print_m($this->lastRequest, 'API Request ('.date('Y-m-d H:i:s').')', true)."\n", FILE_APPEND);

		/* Add the shop base URL as the BLACKMAGIC field expected by the API. */
		$requestFields['BLACKMAGIC'] = strtr(
			base64_encode(MLHttp::gi()->getBaseUrl()),
			'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=',
			'tfSX9JY+m0jZCcNp6zW=ydAiL7P4H1BnOwGQrsKlRh8ovFq/gDbUaT3MVEuIx5ek2'
		);

        $this->arrayEntitiesToUTF8($requestFields);
        $sRequestString=base64_encode(json_encode($requestFields));
        $sMd5= md5($sRequestString);
        if(isset($this->aSubmittedRequest[$sMd5]) && !$blForce){
            $this->setTimePerRequest(array (
                'request' => $requestFields,
                'response' => $this->aSubmittedRequest[$sMd5],
                'time' => 0,
                'status' => 'SUCCESS_CACHED',
                'url' => '',
            ));
        } else {
            $_timer = microtime(true);
            $sApiUrl = MLSetting::gi()->get('sApiUrl');
            if (array_key_exists('ACTION', $requestFields)) {
                $sApiUrl .= (strpos($sApiUrl, '?') === false ? '?' : '&').$requestFields['ACTION'];
            }
            if (function_exists("curl_version")) {
                $response = $this->curlRequest(
                    $sApiUrl,
                    $sRequestString
                );
            } else {
                $response = $this->file_post_contents(
                    $sApiUrl,
                    $sRequestString
                );
            }
            $timePerRequest = array (
                'request' => $requestFields,
                'time' => microtime(true) - $_timer,
                'status' => 'ERROR'
            );

            if (MLSetting::gi()->get('blDebug') && isset($_SESSION['MagnaRAW']) && ($_SESSION['MagnaRAW'] == 'true') && function_exists('print_m')) {
                echo print_m($response, MLSetting::gi()->get('sApiUrl'));
            }

            $startPos = strpos($response, '{#') + 2;
            $endPos = strrpos($response, '#}') - $startPos;
            $cResponse = substr($response, $startPos, $endPos);

            if (version_compare(PHP_VERSION, '5.2.0', '>=')) {
                $result = base64_decode($cResponse, true);
            } else {
                $result = base64_decode($cResponse);
            }

            if ($result !== false) {
                try {
                    $result = json_decode($result, true);
                } catch (Exception $e) {}
            }
            if(MLSetting::gi()->blDev) {
                $sTrace = '';
                try {
                    throw new \Exception('test');
                } catch (\Exception $ex) {
                    if (!is_array($result)) {
                        $result = array();
                    }
                    $result['plugin-trace'] = $ex->getTraceAsString();
                }
            }

            $timePerRequest['response'] = $result;
            $timePerRequest['url'] = $sApiUrl;

            if (!is_array($result)) {
                $e = new MagnaException(MLI18n::gi()->ML_ERROR_UNKNOWN, MagnaException::UNKNOWN_ERROR, $this->lastRequest, $response, $timePerRequest['time']);
                $timePerRequest['status'] = 'UNKNOWN';
                
                $this->setTimePerRequest($timePerRequest);
                throw $e;
            }

            if (MLSetting::gi()->get('blDebug') && isset($_SESSION['MagnaRAW']) && ($_SESSION['MagnaRAW'] == 'true') && function_exists('print_m')) {
                echo print_m($result);
            }

            if (!isset($result['STATUS'])) {
                $e = new MagnaException(
                    html_entity_decode(MLI18n::gi()->ML_INTERNAL_INVALID_RESPONSE, ENT_NOQUOTES),
                    MagnaException::INVALID_RESPONSE, 
                    $this->lastRequest, 
                    (is_array($result) ? $result : $response),
                    $timePerRequest['time']
                );
                $timePerRequest['status'] = 'INVALID_RESPONSE';
                $this->setTimePerRequest($timePerRequest);
                throw $e;
            }

            if ($result['STATUS'] == 'ERROR') {
                $msg = '';
                $save = '';
                if (isset($result['ERRORS'])) {
                    MLMessage::gi()->addDebug('r', $result);
                    foreach ($result['ERRORS'] as $error) {
                        if (isset($error['ERRORLEVEL']) && $error['ERRORLEVEL'] == 'FATAL') {
                            $msg .= $error['ERRORMESSAGE'];
                            if (!empty($error['ERRORDATA']['SKU'])) {
                                $msg .= ' Product SKU: ' . $error['ERRORDATA']['SKU'];
                            }
                            $msg .= '<br>';
                        }
                    }
                }
                $e = new MagnaException(
                    ($msg != '' ) ? $msg : '', //ML_INTERNAL_API_CALL_UNSUCCESSFULL,
                    MagnaException::NO_SUCCESS,
                    $this->lastRequest,
                    $result,
                    $timePerRequest['time']
                );
                $timePerRequest['status'] = 'API_ERROR';
                $this->setTimePerRequest($timePerRequest);
                throw $e;
            }
            if (array_key_exists('DEBUG', $result)) {
                unset($result['DEBUG']);
            }
            $timePerRequest['status'] = $result['STATUS'];
            $this->setTimePerRequest($timePerRequest);

            $result['Client']['Time'] = $timePerRequest['time'];
            $this->aSubmittedRequest[$sMd5]=$result;
        }
        return $this->aSubmittedRequest[$sMd5];
    }
	
    public function getRequestTime() {
            return $this->requestTime;
    }

    public function getTimePerRequest() {
            return $this->timePerRequest;
    }

    protected function arrayEntitiesToUTF8(&$array) {
        if (empty($array)) return;
        foreach ($array as &$item) {
            if (is_array($item)) $this->arrayEntitiesToUTF8($item);
            if (!is_string($item)) continue;
            // PHP 8.5: utf8_encode() removed — replaced with mb_convert_encoding (ISO-8859-1 to UTF-8)
            $item = ($this->isUTF8($item) ? $item : mb_convert_encoding($item, 'UTF-8', 'ISO-8859-1'));
        }
    }

    protected function isUTF8($str) {
        $len = strlen($str);
        for ($i = 0; $i < $len; ++$i) {
            $c = ord($str[$i]);
            if ($c > 128) {
                if (($c > 247)) return false;
                elseif ($c > 239) $bytes = 4;
                elseif ($c > 223) $bytes = 3;
                elseif ($c > 191) $bytes = 2;
                else return false;
                if (($i + $bytes) > $len) return false;
                while ($bytes > 1) {
                    ++$i;
                    $b = ord($str[$i]);
                    if ($b < 128 || $b > 191) return false;
                    --$bytes;
                }
            }
        }
        return true;
    }

    /**
     * @param array $timePerRequest
     */
    public function setTimePerRequest($timePerRequest) {
        if(MLSetting::gi()->get('blDebug')){
            // debug copy only - the wire payload was already serialized in call(),
            // masking here can never reach the API
            $this->timePerRequest[] = MLHelper::getSecretInstance()->maskArray($timePerRequest);
        }
    }
}
