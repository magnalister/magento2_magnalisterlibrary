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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/**
 * base controller nearly all concrete controllers extend it
 */
class ML_Core_Controller_Abstract{
    
    protected $aParameters = array();
    protected $oShop = null;
    /**
     * @var ML_Database_Model_Db 
     */
    protected $oDB = null;
    protected $oRequest = null;
    protected $oModul = null;

    /**
     * constructor set default values
     */
    public function __construct() {
        $this->oShop = MLShop::gi();
        $this->oRequest = MLRequest::gi();
        if (ML::isInstalled()) {
            $this->oDB = MLDatabase::getDbInstance();
        }
    }
    
    /**
     * Returns true if this controller is the one requested by the controller
     * request parameter (eg. ml[controller]=marketplace:12345_checkin).
     *
     * @return bool
     */
    protected function isCurrentController() {
        $sIdent = $this->getIdent();
        $sController = $this->getRequest('controller');
        if (preg_match('/:\\d+((_+)|($))/', $sController)) {
            $sController = preg_replace('/:\\d+((_+)|($))/', '$1', $sController);
        }
        return (strlen($sController) < strlen($sIdent)) || ($sIdent == $sController);
    }
    
    /**
     * Overrides of price, title and description the API holds for SKUs of the current marketplace;
     * loaded by magnalister.productoverrides.js on every page that shows them. in: skus[]
     */
    protected function callAjaxProductOverrides() {
        $aSkus = $this->productOverrideSkus(MLRequest::gi()->data('skus'));
        $aOverrides = array();
        if (!empty($aSkus)) {
            $aAnswer = MagnaConnector::gi()->submitRequest(array(
                'SUBSYSTEM' => 'Core', 'ACTION' => 'GetProductOverrides',
                'DATA' => array('MARKETPLACEID' => MLModule::gi()->getMarketPlaceId(), 'SKUS' => $aSkus),
            ));
            $aOverrides = isset($aAnswer['DATA']['overrides']) && is_array($aAnswer['DATA']['overrides']) ? $aAnswer['DATA']['overrides'] : array();
        }
        MLSetting::gi()->add('aAjax', array('success' => true, 'overrides' => (object)$aOverrides));
    }

    /**
     * The merchant sets, keeps or cancels a price override in the inventory, or cancels a title or
     * description override in the prepare form. Title and description are only set by magnaMCP.
     * in: sku or skus[], act (save, keep or cancel; not "do", which names a do-controller), price for save,
     * fields[] for cancel (price, title, description), overridetoken
     */
    protected function callAjaxSaveProductOverride() {
        $aServer = MLHttp::gi()->getServerRequest();
        $mToken = MLRequest::gi()->data('overridetoken');
        if (
            !isset($aServer['REQUEST_METHOD']) || strtoupper((string)$aServer['REQUEST_METHOD']) !== 'POST'
            || !$this->isProductOverrideToken($mToken)
        ) {
            throw new Exception('invalid request');
        }
        $mSkus = MLRequest::gi()->data('skus');
        $aSkus = $this->productOverrideSkus(is_array($mSkus) ? $mSkus : array(MLRequest::gi()->data('sku')));
        if (empty($aSkus)) {
            throw new Exception('sku is required');
        }
        $iMpId = MLModule::gi()->getMarketPlaceId();
        $sDo = (string)MLRequest::gi()->data('act');
        if ($sDo === 'cancel') {
            $mFields = MLRequest::gi()->data('fields');
            $aFields = array_values(array_intersect(array('price', 'title', 'description'), is_array($mFields) ? $mFields : array()));
            if (empty($aFields)) {
                throw new Exception('fields is required');
            }
            $aRequest = array('ACTION' => 'DeleteProductOverrides', 'DATA' => array('MARKETPLACEID' => $iMpId, 'SKUS' => $aSkus, 'FIELDS' => $aFields));
        } else {
            $aRow = array('SKU' => $aSkus[0]);
            if ($sDo === 'keep') {
                $aRow['KEEP'] = true;
            } else {
                $mPrice = MLRequest::gi()->data('price');
                if ($mPrice === null || !is_scalar($mPrice) || trim((string)$mPrice) === '') {
                    throw new Exception('price is required');
                }
                $aRow['PRICE'] = str_replace(',', '.', trim((string)$mPrice));
            }
            $aRequest = array('ACTION' => 'SaveProductOverrides', 'DATA' => array('MARKETPLACEID' => $iMpId, 'ROWS' => array($aRow)));
        }
        $aAnswer = MagnaConnector::gi()->submitRequest(array('SUBSYSTEM' => 'Core') + $aRequest);
        $aResult = isset($aAnswer['DATA']['result'][$aSkus[0]]) ? $aAnswer['DATA']['result'][$aSkus[0]] : array();
        MLSetting::gi()->add('aAjax', array('success' => true, 'result' => (object)$aResult));
    }

    /**
     * Request token of callAjaxSaveProductOverride(), handed to magnalister.productoverrides.js by the page.
     * Not every shop system checks a token of its own on the plugin's backend requests, so an override
     * is only changed by a request that comes from a page of the plugin.
     *
     * @return string
     */
    protected function productOverrideToken() {
        // one token per shop, not per backend session, because the session id is not the same in every
        // request on every shop system (apps in an iframe); bind it to the session once it is
        $sPassPhrase = (string)MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.passphrase')->get('value');
        return hash_hmac('sha256', 'productoverride', $sPassPhrase);
    }

    /**
     * Whether $mToken is the request token of this shop. Both sides are hashed with a key the sender
     * does not know before they are compared, which is timing-safe without hash_equals() (PHP 5.6).
     *
     * @param mixed $mToken as sent with the request
     * @return bool
     */
    protected function isProductOverrideToken($mToken) {
        if (!is_string($mToken)) {
            return false;
        }
        $sToken = $this->productOverrideToken();
        return hash_hmac('sha256', $mToken, $sToken) === hash_hmac('sha256', $sToken, $sToken);
    }

    /**
     * @param mixed $mSkus
     * @return string[] trimmed SKUs, at most 500
     */
    protected function productOverrideSkus($mSkus) {
        $aSkus = array();
        foreach (is_array($mSkus) ? $mSkus : array() as $mSku) {
            if (is_scalar($mSku) && trim((string)$mSku) !== '') {
                $aSkus[] = trim((string)$mSku);
            }
        }
        return array_slice(array_values(array_unique($aSkus)), 0, 500);
    }

    /**
     * Call method self::{'callAjax'.MLRequest::gi()->get('method')};
     */
    public function renderAjax() {
        try {
            $sAction =  MLRequest::gi()->get('method');
            if (method_exists($this, 'callAjax'.$sAction)) {
                $this->{'callAjax'.$sAction}();
            } else {
                throw new Exception('unknown command');
            }
        } catch( MLRequest_Exception $oEx){// no method
            MLSetting::gi()->add('aAjax', array('success' => true));
        } catch (\Throwable $oEx) {
              MLSetting::gi()->add('aAjax', array('success' => false));
              MLSetting::gi()->add('aAjax', array('error' => $oEx->getMessage()));
              MLMessage::gi()->addDebug($oEx);
        }
        $this->finalizeAjax();
    }
    
    /**
     * adding messages, debug to ajaxJson
     */
    protected function finalizeAjax() {
        $aAjax = MLSetting::gi()->get('aAjax');
        if (!isset($aAjax['Redirect'])) {//message after redirect
            ob_start();
            MLController::gi('widget_message')
                ->renderSuccess()
                ->renderInfo()
                ->renderWarn()
                ->renderNotice()
                ->renderError()
                ->renderFatal()
            ;
            if (!ML::isInstalled()) {
                MLController::gi('widget_message')->renderDebug();
            }
            $sMainMessages = ob_get_contents();
            ob_end_clean();
            if(!empty($sMainMessages)){
                MLSetting::gi()->add('aAjaxPlugin', array('dom' => array('#ml-js-pushMessages' => array('content' => $sMainMessages, 'action' => 'appendifnotexists'))));
            }
        }
        if (MLSetting::gi()->get('blDebug') && ML::isInstalled()) {
            $this->includeViewBuffered('main_debug_bar_ajax');//add ajax-debug info to aAjax
            if (is_array($this->getRequest('setting'))) {
                $this->includeViewBuffered('main_debug_bar_setting');//update setting
            }
        }
        $array = array_merge($aAjax, array('plugin'=>  MLSetting::gi()->get('aAjaxPlugin')));
        $aDebugBar = MLSetting::gi()->data('aAjaxDebugBar');// set by main_debug_bar_ajax
        if (is_array($aDebugBar)) {
            $array['mlDebugBar'] = $aDebugBar;
        }
        $iJsonFlags = 0;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $iJsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        if (defined('JSON_PARTIAL_OUTPUT_ON_ERROR')) {
            $iJsonFlags |= JSON_PARTIAL_OUTPUT_ON_ERROR;
        }
        $sJson = json_encode($array, $iJsonFlags);
        if ($sJson === false || $sJson === null || $sJson === '') {
            $sEncodeError = json_last_error_msg();
            if (MLSetting::gi()->get('blDebug')) {
                echo $sEncodeError;
                try {
                    throw new \Exception($sEncodeError);
                } catch (\Exception $ex) {
                    echo '<pre>'.$ex->getTraceAsString().'</pre>';
                }
            }
            // Fallback: minimal but valid JSON so the JS side can decode the
            // {#<base64>#} marker and surface a real error instead of the
            // generic "Json Encoding Error".
            $sJson = json_encode(array(
                'success' => false,
                'error'   => 'Response payload could not be JSON-encoded: '.$sEncodeError,
            ));
            if ($sJson === false || $sJson === null || $sJson === '') {
                $sJson = '{"success":false,"error":"Response payload could not be JSON-encoded."}';
            }
        }
        if(!MLSetting::gi()->get('blJsonBase64')){
            echo $sJson;
        }else{
            echo "\n{#".base64_encode($sJson)."#}\n";
        }
        MagnalisterFunctions::stop();
    }

    /**
     * Adds the debug bar of this request to a JSON response that is echoed directly
     * instead of going through finalizeAjax() - the React attribute-matching endpoints.
     * magnalister.debugbar.js reads `mlDebugBar` from the fetch() response and lists the
     * request in the "Ajax" panel; the React code ignores the key.
     * Debug mode only - the panels are masked by main_debug_bar like every other panel.
     *
     * @param mixed $mResponse
     * @return mixed
     */
    protected function addAjaxDebugBar($mResponse) {
        if (!is_array($mResponse) || !MLSetting::gi()->get('blDebug') || !ML::isInstalled()) {
            return $mResponse;
        }
        try {
            $this->includeViewBuffered('main_debug_bar_ajax');
            $aDebugBar = MLSetting::gi()->data('aAjaxDebugBar');
            // the caller encodes without flags - an unencodable debug bar must not empty its response
            if (is_array($aDebugBar) && json_encode($aDebugBar) !== false) {
                $mResponse['mlDebugBar'] = $aDebugBar;
            }
        } catch (\Throwable $oEx) {
            // the debug bar never breaks the response it is attached to
        }
        return $mResponse;
    }

    /**
     * finds a controller who is in filesystem deeper (a child) than current controller
     * @param string $sChild
     * @return ML_Core_Controller_Abstract
     */
    protected function getChildController($sChild){
        return MLController::gi($this->getIdent().'_'.$sChild);
    }
    
    /**
     * finds a controller who is in filesystem deeper (a child) than current controller and return its name
     * @param bool $blFullIdent
     * @return string
     */
    protected function getChildControllersNames($blFullIdent=false){
        return ML::gi()->getChildClassesNames('controller_'.$this->getIdent(), $blFullIdent);
    }
    
    /**
     * calculate ident of controller
     * @return string
     */
    protected function getIdent(){
        return substr(MLFilesystem::getIdent($this),11);
    }
    
    /**
     * alias method for http-class 
     * @param string $sFile
     * @param bool $blAbsolute
     * @return string
     */
    public function getResourceUrl($sFile='',$blAbsolute=true){
        return MLHttp::gi()->getResourceUrl($sFile,$blAbsolute);
    }
    
    /**
     * return url from magnalister-plugin
     * @param array $aParams
     * @return string
     */
    public function getUrl($aParams=array()){
        return MLHttp::gi()->getUrl($aParams);
    }
    
    /**
     * return frontend-do-url 
     * @param array $aParams
     * @return string
     */
    public function getFrontendDoUrl($aParams=array()){
        return MLHttp::gi()->getFrontendDoUrl($aParams);
    }
    
    /**
     * return url of parent controller
     * @param array $aParams
     * @return string
     */
    public function getParentUrl( $aParams = array()) {
        if ($this->aParameters == array('controller')) {
            $aParams = array_merge(array('controller' => substr($this->getRequest('controller'),0 , strrpos($this->getRequest('controller'), '_'))), $aParams);
        } else { //old urls deprecated
            $aDefault = array();
            $sMyKey = end($this->aParameters);
            foreach ($this->aParameters as $sKey) {
                $sRequest = $this->oRequest->data($sKey);
                if ($sRequest !== null && $sKey != $sMyKey) {
                    $aDefault[$sKey]=$sRequest;
                }
            }
            $aParams = array_merge($aDefault,$aParams);
        }
        return $this->getUrl($aParams);
    }
    
    /**
     * return current url
     * @param array $aParams
     * @return string
     */
    public function getCurrentUrl($aParams=array()){
        $aDefault=array();
        foreach($this->aParameters as $sKey){
            $sRequest=$this->oRequest->data($sKey);
            if($sRequest!==null){
                $aDefault[$sKey]=$sRequest;
            }
        }
        $aParams = array_merge($aDefault,$aParams);
        return $this->getUrl($aParams);
    }
    
    /**
     * returns current request-parameters
     * @param string $sName
     * @return string|array
     */
    public function getRequest($sName=null){
        return $this->oRequest->data($sName);
    }
    
    /**
     * translate a ident
     * @param string $sName
     * @return string
     */
    public function i18n($sName){
        return $this->__($sName);
    }
    
    /**
     * translate a ident
     * @param string $sName
     * @return string
     */
    public function __($sName){
        return MLI18n::gi()->{$sName};
    }
    
    /**
     * translate a ident and skip charectors if needed
     * @param string $sName
     * @param array $aSkip
     * @return string
     */
    public function __s($sName, $aSkip = array()){
        $sTranslation = MLI18n::gi()->{$sName};
        foreach ($aSkip as $sSkip) {
            $sTranslation = str_replace($sSkip, '\\'.$sSkip, $sTranslation);
        }
        return $sTranslation;
    }
    /**
     * render (html) output
     * @return \ML_Core_Controller_Abstract
     */
    public function render(){
//        include MLFilesystem::gi()->getViewPath($this->getIdent());
        $this->includeView();
        return $this;
    }
    
    /**
     * no variables in scope
     * @return \ML_Core_Controller_Abstract
     */
    protected function includeViewScoped(){
        extract(func_get_arg(1));
        include func_get_arg(0);
        return $this;
    }

    
    /**
     * if starts with "widget_" use (explode) $this->getIdent() to find template
     * if ends witch "_snippet" dont use debug
     * 
     * widget = complex global structure (productlist)
     * snippet = small stuff (formfield)
     * 
     * @param array $aViewNames array of view idents
     * @param string $aViewNames string of view ident
     * @param array $aVars vars for assign
     * @param bool $blAddFileErrorToMessage 
     * @return \ML_Core_Controller_Abstract
     */
    public function includeView( $aViewNames=array(), $aVars=array(), $blAddFileErrorToMessage=true){
        $aViewNames=is_string($aViewNames)?array($aViewNames):$aViewNames;
        $aViewNames=count($aViewNames)==0?array($this->getIdent()):$aViewNames;
        $aPossibleViewNames=array();
        foreach($aViewNames as $sViewName){
            $sViewName=  strtolower($sViewName);
            if(substr($sViewName,0,strpos($sViewName,'_'))=='widget'){//starts with widget_
                $sIdent=  strtolower($this->getIdent()).'_';
                while($sIdent=substr($sIdent,0, strrpos($sIdent, '_'))){
                    $aPossibleViewNames[]=$sViewName.'_'.$sIdent;
                }
            }
            $aPossibleViewNames[]=$sViewName;
        }
        $aExtract=array();
        foreach($aVars as $sKey=>$sValue){
            if($sKey!='this'){
                $aExtract[$sKey]=$sValue;
            }
        }
        foreach ($aPossibleViewNames as $sView) {
            unset($oFileEx);//dont rethrow
            try {
                $blDebug = MLSetting::gi()->get('blTemplateDebug') && substr($sView, strrpos($sView, '_')) != '_snippet';
                $sFile = MLFilesystem::gi()->getViewPath($sView);
                //                new dBug(array($sView=>$aPossibleViewNames));
                if ($blDebug) {
                    echo '<div data-content="controller: '.strtolower($this->getIdent()).' | view: '.$sView.'">';
                    $time = microtime(true);
                }

                $this->includeViewScoped($sFile, $aExtract);


                if ($blDebug) {
                    $executed_time = microtime(true) - $time;
                    echo '<div style="display: inline;">'.$sFile.': '.microtime2human($executed_time).'</div>';
                    echo '</div>';
                }
                break;
            } catch (ML_Filesystem_Exception $oFileEx) {

            } catch (Exception $oEx) {
                MLMessage::gi()->addNotice($oEx);
            }
        }
        if(isset($oFileEx)&&$blAddFileErrorToMessage){
            MLMessage::gi()->addNotice($oFileEx);
        }
        return $this;
    }
    
    /**
     * calls self::includeView(), but returns output instead echo
     * @param array $aViewNames
     * @param array $aVars
     * @param bool $blAddFileErrorToMessage
     * @return string
     */
    public function includeViewBuffered($aViewNames = array(), $aVars = array(), $blAddFileErrorToMessage = true) {
        ob_start();
        $this->includeView($aViewNames, $aVars, $blAddFileErrorToMessage);
        $sOut = ob_get_contents();
        ob_end_clean();
        return $sOut;
    }


    /**
     * It is useful when we are show a progress bar with magnalisterRecursiveAjax and we want to show error message in pop up dialog box
     * @param $sMessage
     * @return void
     */
    protected function showErrorInPopupProgressBar($sMessage) {
        MLSetting::gi()->add('aAjaxPlugin', array('dom' => array('#recursiveAjaxDialog .errorBox' => array('action' => 'append', 'content' => $sMessage))));
    }
}
