<?php

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

/**
 * Feedback points of the debug mode (magnalister.feedback.js): colored points set on a spot of the plugin
 * with a comment. "Feedback senden" passes them to the API, which keeps them for whoever implements them.
 */
class ML_Magnalister_Controller_Do_Feedback extends ML_Core_Controller_Abstract {

    /** The API accepts no more per request. */
    const MAX_PINS = 50;

    /** in: pins[] (see filterPins()), sender */
    public function callAjaxSend() {
        if (!MLSetting::gi()->get('blDebug')) {
            throw new Exception('The debug mode is off.');
        }
        $aPins = self::filterPins(MLRequest::gi()->data('pins'));
        if (empty($aPins)) {
            throw new Exception('No points to send.');
        }
        if (count($aPins) > self::MAX_PINS) {
            throw new Exception('At most '.self::MAX_PINS.' points at once.');
        }
        $mSender = MLRequest::gi()->data('sender');
        // the API validates the values; an error (also: an API that does not know the action yet) reaches the browser, which keeps the points
        MagnaConnector::gi()->submitRequest(array(
            'SUBSYSTEM' => 'Core',
            'ACTION' => 'SaveFeedbackPins',
            'DATA' => array('Sender' => is_scalar($mSender) ? (string)$mSender : '', 'Pins' => $aPins),
        ));
        MLSetting::gi()->add('aAjax', array('success' => true, 'sent' => count($aPins)));
    }

    /**
     * Only the fields of a point go to the API, whatever the browser sent.
     *
     * @param mixed $mPins
     * @return array[]
     */
    public static function filterPins($mPins) {
        $aKeys = array('Color', 'Text', 'Controller', 'MarketplaceId', 'CssPath', 'X', 'Y', 'RootTitle', 'Element',
            'ViewportWidth', 'ViewportHeight', 'CreatedAt', 'Path', 'Params', 'ElementId', 'ElementName');
        $aPins = array();
        foreach (is_array($mPins) ? $mPins : array() as $mPin) {
            $aPin = array();
            foreach ($aKeys as $sKey) {
                if (is_array($mPin) && isset($mPin[$sKey]) && is_scalar($mPin[$sKey])) {
                    $aPin[$sKey] = (string)$mPin[$sKey];
                }
            }
            if (!empty($aPin)) {
                $aPins[] = $aPin;
            }
        }
        return $aPins;
    }
}
