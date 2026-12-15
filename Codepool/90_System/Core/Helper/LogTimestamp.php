<?php

/**
 * Plugin log lines start with date('Y-m-d H:i:s') (ML_Core_Model_Log::add()), i.e. the wall clock of the
 * PHP default timezone. On several shop systems (Shopify, Magento 2, WooCommerce) that is UTC.
 * Log viewers convert the value into an absolute ISO 8601 time, the browser shows it in the viewer's timezone.
 */
class ML_Core_Helper_LogTimestamp {

    /** @return string */
    public function getLogTimeZoneName() {
        return date_default_timezone_get();
    }

    /**
     * @param string $sDate log wall clock, e.g. "2026-11-25 17:16:34"
     * @return string|null e.g. "2026-11-25T17:16:34+00:00", null if the value is not a log timestamp
     */
    public function toIso($sDate) {
        $oDate = $this->parse($sDate, new DateTimeZone($this->getLogTimeZoneName()));
        return $oDate === null ? null : $oDate->format('c');
    }

    /**
     * Convert a wall-clock value entered in $sTimeZone (the viewer's browser) into the log's wall clock.
     * Unknown or empty timezones keep the value unchanged (= interpreted as log time).
     *
     * @param string $sDate "Y-m-d H:i:s"
     * @param string $sTimeZone IANA name, e.g. "Europe/Berlin"
     * @return string
     */
    public function fromTimeZone($sDate, $sTimeZone) {
        if (!is_string($sTimeZone) || $sTimeZone === '') {
            return $sDate;
        }
        try {
            $oZone = new DateTimeZone($sTimeZone);
        } catch (Exception $oEx) {
            return $sDate;
        }
        // No round-trip check here: a wall clock skipped by the DST change (e.g. 02:30 on the last Sunday
        // in March in Europe/Berlin) does not exist, PHP moves it forward (03:30), which is what the user means.
        // The calendar itself is already validated by the caller.
        if (!is_string($sDate) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $sDate)) {
            return $sDate;
        }
        $oDate = DateTime::createFromFormat('!Y-m-d H:i:s', $sDate, $oZone);
        if (!$oDate) {
            return $sDate;
        }
        $oDate->setTimezone(new DateTimeZone($this->getLogTimeZoneName()));
        return $oDate->format('Y-m-d H:i:s');
    }

    /** @return DateTime|null */
    protected function parse($sDate, DateTimeZone $oZone) {
        if (!is_string($sDate) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $sDate)) {
            return null;
        }
        $oDate = DateTime::createFromFormat('!Y-m-d H:i:s', $sDate, $oZone);
        return $oDate && $oDate->format('Y-m-d H:i:s') === $sDate ? $oDate : null;
    }
}
