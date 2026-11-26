<?php
/**
 * Helper class for generic serializazion and deserialization operations.
 */
class ML_Core_Helper_Encoder {

    /**
     * decoding have memory leak seems that every json_encode, serialize stays in memory
     *
     * @var array
     */
    protected static $aDecodeCache = array();

    /** Maximum number of cached decoded values per request. */
    const DECODE_CACHE_MAX_ENTRIES = 200;

    /** Strings larger than this (bytes) are decoded but not cached. */
    const DECODE_CACHE_MAX_SOURCE_BYTES = 65536;

    /** Log a diagnostic line when decoded payload size exceeds this (bytes). */
    const DECODE_LOG_SIZE_THRESHOLD = 262144; // 256KB

    /** Log a diagnostic line when process memory usage exceeds this (bytes) at decode time. */
    const DECODE_LOG_MEMORY_THRESHOLD = 67108864; // 64MB

    /**
     * Hard ceiling: inputs larger than this are refused (returned as empty array/string).
     * Protects against runaway caches that would OOM the request. A legitimate decode
     * payload should never approach this size.
     */
    const DECODE_HARD_SIZE_LIMIT = 8388608; // 8MB

    /**
     * Writes a best-effort diagnostic entry describing a large / memory-heavy decode.
     * Location: magnalister/var/log/encoder-debug.log (silently no-ops on failure).
     */
    private static function logDecodeDiagnostic($iLen, $mData) {
        try {
            // Use the shop-system-aware log path (writable/log/ on legacy shops,
            // var/log/ on Shopify / Shopware Cloud) instead of a hardcoded path.
            $sFile = MLFilesystem::getLogPath('encoder-debug.log');
            $sDir = dirname($sFile);
            if (!is_dir($sDir)) {
                @mkdir($sDir, 0775, true);
            }

            $aBacktrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 10);
            $aFrames = array();
            foreach ($aBacktrace as $aFrame) {
                if (!isset($aFrame['file'])) continue;
                $sClass = isset($aFrame['class']) ? $aFrame['class'] . '::' : '';
                $aFrames[] = $sClass . $aFrame['function']
                    . ' (' . basename($aFrame['file']) . ':' . $aFrame['line'] . ')';
            }

            $sSample = '';
            if (is_string($mData)) {
                $sSample = substr($mData, 0, 200);
                $sSample = preg_replace('/\s+/', ' ', $sSample);
            }

            $sLine = '[' . date('Y-m-d H:i:s') . '] '
                . 'pid=' . getmypid() . ' '
                . 'size=' . $iLen . 'B '
                . 'mem=' . memory_get_usage(true) . 'B '
                . 'peak=' . memory_get_peak_usage(true) . 'B '
                . 'cache_entries=' . count(self::$aDecodeCache) . ' '
                . 'sample="' . $sSample . '" '
                . 'trace=[' . implode(' <- ', $aFrames) . ']'
                . PHP_EOL;

            @file_put_contents($sFile, $sLine, FILE_APPEND | LOCK_EX);
        } catch (\Exception $e) {
            // swallow: diagnostics must never break production
        }
    }

    /**
     * Encodes a data element
     * @param mixed $mValue
     *    The element that has to be encoded.
     *    Arrays will be json encoded
     *    Objects will be serialized
     *    Other values will be converted to string unless they are null.
     * @return ?string
     */
    public function encode($mValue) {
        if (is_array($mValue)) {
            $sValue = json_encode($mValue);
        } elseif (is_object($mValue)) {
            $sValue = serialize($mValue);
        } elseif ($mValue !== null) {
            $sValue = (string) $mValue;
        } else {
            $sValue = null;
        }
        return $sValue;
    }

    /**
     * Decodes a string to an Array or Object.
     * @param ?string $mData
     * @return mixed
     *    The decoded array or object.
     */
    public function decode($mData, $blSerializable = false) {
        if ($mData !== null){
            $sHash = null;
            if (is_string($mData)) {
                $iLen = strlen($mData);
                // Diagnostic: uncomment to log what is being decoded right before it may OOM.
                // Triggers on either a large payload or already-high process memory.
                // if ($iLen >= self::DECODE_LOG_SIZE_THRESHOLD
                //     || memory_get_usage(true) >= self::DECODE_LOG_MEMORY_THRESHOLD) {
                //     self::logDecodeDiagnostic($iLen, $mData);
                // }
                // Hard ceiling: refuse to decode payloads that would OOM the request.
                // Typically caused by a runaway cache file. Return safe empty value
                // so the caller can recover rather than killing the whole request.
                if ($iLen > self::DECODE_HARD_SIZE_LIMIT) {
                    return array();
                }
                // Only hash/cache small-to-medium strings; large blobs bypass the cache
                // to avoid unbounded memory growth (product/webhook payloads).
                if ($iLen <= self::DECODE_CACHE_MAX_SOURCE_BYTES) {
                    $sHash = md5($mData);
                    if (array_key_exists($sHash, self::$aDecodeCache)) {
                        return self::$aDecodeCache[$sHash];
                    }
                }
            }
            $aJson = json_decode($mData, true);
            if (is_array($aJson)) {
                $mData = $aJson;
            } else {
                $oSerialized = null;
                if($blSerializable){
                    if (is_string($mData) && (strpos($mData, 'O:') === false || !preg_match('/(^|;|{|})O:[0-9]+:"/', $mData)) ) {
                        $oSerialized = @unserialize($mData);
                    }
                }
                if (is_object($oSerialized)) {
                    $mData = $oSerialized;
                } else {
                    $mData = (string) $mData;
                }
            }
            if ($sHash !== null && !is_object($mData)) {// dont cache objects, they are references
                // Bounded cache: evict oldest entry when limit is reached (FIFO).
                if (count(self::$aDecodeCache) >= self::DECODE_CACHE_MAX_ENTRIES) {
                    array_shift(self::$aDecodeCache);
                }
                self::$aDecodeCache[$sHash] = $mData;
            }
        }
        return $mData;
    }

}
