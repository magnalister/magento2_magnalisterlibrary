<?php
if (!class_exists('ML', false))
    throw new Exception();
if (MLHttp::gi()->isAjax()) {
    // Debug bar of this ajax request. The response carries it as `mlDebugBar`
    // (see ML_Core_Controller_Abstract::finalizeAjax() and ::addAjaxDebugBar()),
    // magnalister.debugbar.js lists it in the "Ajax" panel of the page's debug bar.
    $sMainController = '';
    if (MLSetting::gi()->sMainController !== null) {
        $sMainController = preg_replace('/^(.*_){3}(.*)$/Uis', '$2', MLSetting::gi()->sMainController);
    } else if (MLRequest::gi()->data('controller') !== null) {
        $sMainController = MLRequest::gi()->data('controller');
    }
    $fnScalar = function ($mValue) {
        return is_scalar($mValue) ? (string)$mValue : '';
    };
    MLSetting::gi()->overwrite('aAjaxDebugBar', array(
        'controller' => strtolower($fnScalar($sMainController)),
        'method'     => $fnScalar(MLRequest::gi()->data('method')),
        'action'     => $fnScalar(MLRequest::gi()->data('action')),
        'html'       => mb_convert_encoding($this->includeViewBuffered('main_debug_bar'), 'UTF-8'),
    ));
} else {
    // filled by magnalister.debugbar.js
    ?><div class="ml-devbar-ajax" data-ml-devbar-ajax></div><?php
}
