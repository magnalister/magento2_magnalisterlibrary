<?php
/**
 * Helper class for keeping credentials out of debug output and log files.
 *
 * The plugin dumps whole request/response arrays into the developer debug bar and,
 * ungated by blDebug, into the log files under var/log. Those dumps carry the
 * PassPhrase and every marketplace credential in cleartext. This helper masks them
 * without making the output useless: the key stays visible, the length is preserved
 * and the last few characters remain readable, so a developer can still tell that a
 * credential was sent, how long it is and whether two requests used the same one.
 *
 * The masking rule is shared with the PassPhrase form field
 * (Form/View/widget/form/type/passphrase.php) so the two cannot drift apart.
 *
 * WHY THE LISTS BELOW ARE SHORT AND STAY SHORT
 * The classification is name based, so it cannot see a credential that was given a new
 * name. Instead of growing the lists, the plugin's own declarations are the source of
 * truth and a guard script compares them against this class:
 *
 *   Setting/*.php    'type' => 'password' | 'passphrase' | '<mp>_token', or
 *                    'savevalue' => '__saved__'   -> this field IS a credential
 *   Include/modules.php 'authKeys' and Model/Modul.php getConfigApiKeysTranslation()
 *                    -> the API payload name the same value appears under in the dumps
 *
 * Codepool/00_Dev/Test/check-secret-classification.php reads those declarations and
 * fails when a declared credential is not classified here (a leak) or when an entry in
 * $aKeyAllowList is dead (a list nobody needs). It is not part of CI - run it after
 * touching a credential field, an API name mapping or the lists below.
 * Convention and rationale: knowledge/core-secret-masking.md.
 *
 * Must stay PHP 7.3 compatible - see the lint stage in .gitlab-ci.yml.
 */
class ML_Core_Helper_Secret {

    /**
     * number of trailing characters that stay readable
     * @var int
     */
    protected $iVisibleChars = 5;

    /**
     * values up to this length are masked completely - showing the tail of a short
     * secret would give away most of it
     * @var int
     */
    protected $iFullMaskUpTo = 8;

    /**
     * values shorter than this are never used as a search needle by maskText(),
     * a short or dictionary-word secret would corrupt unrelated output
     * @var int
     */
    protected $iMinNeedleLength = 8;

    /**
     * keys that the deny rules below would classify as a credential but that are not,
     * checked first (normalized: lowercase, alphanumeric only)
     *
     * INVARIANT: every entry here must actually be caught by $aKeyDenySubstrings or
     * $aKeyDenyExact. An entry that no deny rule would match does nothing and only makes
     * this list look like a curated inventory of harmless keys - it is not one, harmless
     * is the default. check-secret-classification.php fails on a dead entry.
     * @var array
     */
    protected $aKeyAllowList = array(
        // timestamps next to an OAuth token, not the token itself
        'tokenexpires', 'oauthtokenexpires',
    );

    /**
     * a normalized key containing one of these is treated as a secret
     * @var array
     */
    protected $aKeyDenySubstrings = array(
        'passphrase', 'password', 'passwd', 'secret', 'token', 'apikey',
        'accesskey', 'authorization', 'credential', 'privatekey', 'signature'
    );

    /**
     * short or ambiguous key names that must match exactly, not as a substring
     * @var array
     */
    protected $aKeyDenyExact = array(
        'key',   // Hood sends its API key under the payload name 'KEY' (150_Hood/Include/modules.php)
        'auth',  // cron URL auth hash - grants cron execution; the readable tail still
                 // lets support compare it against the configured URL
        'pass', 'pp',
    );

    /**
     * guards against a pathological nesting depth, since a masked string can itself decode
     * into a structure that is masked again
     * @var int
     */
    protected $iMaxDepth = 20;

    /**
     * @var array|null
     */
    protected $aKnownSecretValues = null;

    /**
     * masks a single value, keeping its length and its last characters readable
     *
     * a value short enough that the visible tail would give most of it away
     * ($iFullMaskUpTo characters or fewer) is masked completely
     *
     * Works on characters, not bytes. A byte cut through a multibyte character leaves
     * invalid UTF-8 behind, and every json_encode() over the result fails - which in the
     * log writer meant an entry without content, and in the message store a lost session.
     *
     * @param mixed $mValue
     * @return mixed masked string, or $mValue unchanged when it is not scalar
     */
    public function maskValue($mValue) {
        if (!is_scalar($mValue)) {
            return $mValue;
        }
        $aChars = $this->splitChars((string)$mValue);
        $iLength = count($aChars);
        if ($iLength > $this->iFullMaskUpTo) {
            return str_repeat('*', $iLength - $this->iVisibleChars)
                .implode('', array_slice($aChars, -$this->iVisibleChars));
        }
        return str_repeat('*', $iLength);
    }

    /**
     * splits a string into characters
     *
     * Input that is not valid UTF-8 falls back to bytes. The readable tail of such a value
     * still must not start in the middle of a character, so leading UTF-8 continuation
     * bytes are masked as well.
     *
     * @param string $sValue
     * @return array
     */
    protected function splitChars($sValue) {
        if ($sValue === '') {
            return array();
        }
        $aChars = @preg_split('//u', $sValue, -1, PREG_SPLIT_NO_EMPTY);
        // before PHP 7.3 invalid UTF-8 does not make preg_split() return false, it returns
        // the whole string as one element and reports the error only in preg_last_error()
        if (is_array($aChars) && preg_last_error() === PREG_NO_ERROR) {
            return $aChars;
        }
        $aBytes = str_split($sValue);
        $iTailStart = max(0, count($aBytes) - $this->iVisibleChars);
        for ($i = $iTailStart; $i < count($aBytes) && (ord($aBytes[$i]) & 0xC0) === 0x80; $i++) {
            $aBytes[$i] = '*';
        }
        return $aBytes;
    }

    /**
     * @param string $sKey
     * @return bool true if a value stored under this key must not be readable
     */
    public function isSecretKey($sKey) {
        if (!is_scalar($sKey)) {
            return false;
        }
        $sNormalized = preg_replace('/[^a-z0-9]/', '', strtolower((string)$sKey));
        if ($sNormalized === '') {
            return false;
        }
        if (in_array($sNormalized, $this->aKeyAllowList, true)) {
            return false;
        }
        if (in_array($sNormalized, $this->aKeyDenyExact, true)) {
            return true;
        }
        foreach ($this->aKeyDenySubstrings as $sNeedle) {
            if (strpos($sNormalized, $sNeedle) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * returns a masked copy of an arbitrary structure
     *
     * IMPORTANT: takes its argument by value and returns a NEW structure. It must
     * never mask by reference and must never run on a payload that has not been
     * serialized for the wire yet - masking the outgoing request array itself would
     * send '***' as the credential and break every API call.
     *
     * @param mixed $mData
     * @param int $iDepth
     * @return mixed
     */
    public function maskArray($mData, $iDepth = 0) {
        if ($iDepth > $this->iMaxDepth) {
            return $mData;
        }
        if (is_array($mData)) {
            $aOut = array();
            foreach ($mData as $mKey => $mValue) {
                if (is_array($mValue)) {
                    $aOut[$mKey] = $this->maskArray($mValue, $iDepth + 1);
                } elseif ($this->isSecretKey($mKey)) {
                    $aOut[$mKey] = $this->maskValue($mValue);
                } elseif (is_string($mValue)) {
                    $aOut[$mKey] = $this->maskSecretInString($mValue, $iDepth + 1);
                } else {
                    $aOut[$mKey] = $mValue;
                }
            }
            return $aOut;
        }
        if (is_string($mData)) {
            return $this->maskSecretInString($mData, $iDepth + 1);
        }
        return $mData;
    }

    /**
     * masks credentials that sit inside a string instead of behind a key
     *
     * Needed because some API clients log a raw curl option array in which the
     * credential is one numerically indexed entry like 'Authorization: Bearer x',
     * so there is no key to match on.
     *
     * @param string $sValue
     * @param int $iDepth
     * @return string
     */
    public function maskSecretInString($sValue, $iDepth = 0) {
        if (!is_string($sValue) || $sValue === '') {
            return $sValue;
        }
        // a serialized structure carries its keys INSIDE the string, where the anchored
        // rules below cannot see them - decode it, mask by key, re-encode. Both cloud
        // request helpers hand us request/response in exactly this shape.
        $sFromJson = $this->maskSecretInJsonString($sValue, $iDepth);
        if ($sFromJson !== null) {
            return $sFromJson;
        }
        // 'Header-Name: <credential>'
        $aMatch = array();
        if (preg_match('/^(\s*(?:authorization|proxy-authorization|x-[a-z0-9-]*(?:token|key|secret)|x-shopify-access-token)\s*:\s*)(.+)$/is', $sValue, $aMatch)) {
            $sPrefix = $aMatch[1];
            $sCredential = $aMatch[2];
            // keep a scheme like 'Bearer' or 'Basic' readable
            $aScheme = array();
            if (preg_match('/^(bearer|basic|token)\s+(.+)$/is', $sCredential, $aScheme)) {
                return $sPrefix.$aScheme[1].' '.$this->maskValue($aScheme[2]);
            }
            return $sPrefix.$this->maskValue($sCredential);
        }
        // scheme://user:password@host
        return preg_replace_callback(
            '#([a-z][a-z0-9+.-]*://[^/@\s:]+):([^/@\s]+)@#i',
            array($this, 'maskUrlUserInfoCallback'),
            $sValue
        );
    }

    /**
     * masks a JSON encoded structure by key and returns it re-encoded
     *
     * @param string $sValue
     * @param int $iDepth
     * @return string|null null when $sValue is not a JSON structure or held no credential,
     *                     so the caller keeps the untouched original
     */
    protected function maskSecretInJsonString($sValue, $iDepth = 0) {
        if ($iDepth > $this->iMaxDepth) {
            return null;
        }
        // cheap pre-check, json_decode() on every logged string would be expensive
        $sTrimmed = ltrim($sValue);
        if ($sTrimmed === '' || ($sTrimmed[0] !== '{' && $sTrimmed[0] !== '[')) {
            return null;
        }
        $mDecoded = json_decode($sValue, true);
        if (!is_array($mDecoded) || json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }
        $mMasked = $this->maskArray($mDecoded, $iDepth + 1);
        if ($mMasked === $mDecoded) {
            return null; // nothing masked, do not reformat the original
        }
        // Fail closed: the caller would otherwise fall back to the unmasked original,
        // credentials included.
        return $this->encodeJson($mMasked);
    }

    /**
     * json_encode() that never hands back false for a structure it was given
     *
     * Invalid UTF-8 is substituted and unencodable parts (INF, resources) are replaced
     * instead of failing the whole document - the same flags Core/Controller/Abstract.php
     * uses for ajax output. Only when even that fails a fixed placeholder is returned, never
     * the input, because the input may carry the credentials that were just masked.
     *
     * @param mixed $mData
     * @return string
     */
    public function encodeJson($mData) {
        $iFlags = 0;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $iFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        if (defined('JSON_PARTIAL_OUTPUT_ON_ERROR')) {
            $iFlags |= JSON_PARTIAL_OUTPUT_ON_ERROR;
        }
        $sJson = json_encode($mData, $iFlags);
        return $sJson === false ? '"[unencodable, masked]"' : $sJson;
    }

    /**
     * masks a structure and encodes it as JSON in one step
     *
     * The single place for "mask, then serialize". Log line rewriting, array messages and
     * the CloudShop logger all need it, and each of them used to call json_encode() on its
     * own - so every encoding fix had to be made in four places.
     *
     * @param mixed $mData
     * @return string
     */
    public function maskAndEncode($mData) {
        return $this->encodeJson($this->maskArray($mData));
    }

    /**
     * @param string $sA
     * @param string $sB
     * @return int
     */
    public function compareByLengthDesc($sA, $sB) {
        $iA = strlen($sA);
        $iB = strlen($sB);
        if ($iA === $iB) {
            return 0;
        }
        return $iA < $iB ? 1 : -1;
    }

    /**
     * @param array $aMatch
     * @return string
     */
    public function maskUrlUserInfoCallback($aMatch) {
        return $aMatch[1].':'.$this->maskValue($aMatch[2]).'@';
    }

    /**
     * replaces every known stored credential inside an arbitrary text (rendered
     * HTML, a concatenated SQL statement) with its mask
     *
     * Value based, so it also catches secrets that reach the output without a key -
     * for example inside an INSERT statement. Values shorter than
     * $iMinNeedleLength are skipped: a short secret used as a search needle would
     * corrupt unrelated text.
     *
     * @param string $sText
     * @return string
     */
    public function maskText($sText) {
        if (!is_string($sText) || $sText === '') {
            return $sText;
        }
        foreach ($this->getKnownSecretValues() as $sSecret) {
            if (strpos($sText, $sSecret) !== false) {
                $sText = str_replace($sSecret, $this->maskValue($sSecret), $sText);
            }
        }
        return $sText;
    }

    /**
     * the forms a secret takes in the output maskText() sweeps
     *
     * A secret rarely appears raw everywhere: a JSON log line carries it with escaped
     * slashes and \uXXXX for non-ASCII characters, the SQL log after Db::escape(), the
     * rendered debug bar HTML-escaped. Searching for the raw value alone misses all of them.
     *
     * @param string $sSecret
     * @return array
     */
    protected function getNeedleVariants($sSecret) {
        $aVariants = array($sSecret, addslashes($sSecret), htmlspecialchars($sSecret, ENT_QUOTES));
        $sJson = json_encode($sSecret);
        if (is_string($sJson) && strlen($sJson) >= 2) {
            $aVariants[] = substr($sJson, 1, -1);
        }
        return array_values(array_unique($aVariants));
    }

    /**
     * every credential currently stored in the configuration, plus the one that may
     * be in flight in the current request
     *
     * @return array list of distinct values, all at least $iMinNeedleLength long
     */
    public function getKnownSecretValues() {
        if ($this->aKnownSecretValues !== null) {
            return $this->aKnownSecretValues;
        }
        $aValues = array();
        try {
            foreach (MLDatabase::getDbInstance()->fetchArray('SELECT mkey, value FROM magnalister_config') as $aRow) {
                if (!isset($aRow['mkey'], $aRow['value']) || !$this->isSecretKey($aRow['mkey'])) {
                    continue;
                }
                $mDecoded = MLHelper::getEncoderInstance()->decode($aRow['value']);
                foreach (array($aRow['value'], $mDecoded) as $mCandidate) {
                    if (is_scalar($mCandidate) && strlen((string)$mCandidate) >= $this->iMinNeedleLength) {
                        $aValues = array_merge($aValues, $this->getNeedleVariants((string)$mCandidate));
                    }
                }
            }
        } catch (Exception $oEx) {
            // this helper runs inside debug views and log writers, it must never throw
        }
        try {
            $mRequestPassPhrase = MLRequest::gi()->data('field');
            if (is_array($mRequestPassPhrase)
                && isset($mRequestPassPhrase['general.passphrase'])
                && is_scalar($mRequestPassPhrase['general.passphrase'])
                && strlen((string)$mRequestPassPhrase['general.passphrase']) >= $this->iMinNeedleLength
            ) {
                $aValues = array_merge($aValues, $this->getNeedleVariants((string)$mRequestPassPhrase['general.passphrase']));
            }
        } catch (Exception $oEx) {
            // see above
        }
        $aValues = array_unique($aValues);
        // longest first: if one credential is a prefix of another, replacing the shorter
        // one first would break the longer match and expose more of its tail than intended
        usort($aValues, array($this, 'compareByLengthDesc'));
        $this->aKnownSecretValues = $aValues;
        return $this->aKnownSecretValues;
    }
}
