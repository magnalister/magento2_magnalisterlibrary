<?php

class ML_Core_Helper_PreparedTimestamp {

    protected $sTimestamp = null;

    /**
     * One timestamp per preparation run, or per request without recursive AJAX.
     * The UTC marker keeps new preparations separate from legacy local timestamps.
     *
     * @return array
     */
    public function getData() {
        if ($this->sTimestamp === null) {
            $sTimestamp = MLRequest::gi()->data('preparedts');
            $oDate = is_string($sTimestamp) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $sTimestamp)
                ? DateTime::createFromFormat('!Y-m-d H:i:s', $sTimestamp, new DateTimeZone('UTC'))
                : false;
            $this->sTimestamp = $oDate && $oDate->format('Y-m-d H:i:s') === $sTimestamp
                ? $sTimestamp : gmdate('Y-m-d H:i:s');
        }
        return array('PreparedTS' => $this->sTimestamp, 'PreparedTSIsUTC' => 1);
    }

    /** @return ML_Database_Model_Table_Prepare_Abstract|ML_Database_Model_List */
    public function applyTo($oPrepare) {
        foreach ($this->getData() as $sField => $mValue) {
            $oPrepare->set($sField, $mValue);
        }
        return $oPrepare;
    }
}
