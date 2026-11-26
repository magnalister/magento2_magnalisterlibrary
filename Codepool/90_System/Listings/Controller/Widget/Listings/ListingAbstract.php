<?php

/**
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
 * $Id$
 *
 * (c) 2010 - 2014 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
MLFilesystem::gi()->loadClass('Core_Controller_Abstract');
/**
 * @todo all classes like errorlogview and deletedview should use this abstract , and this class should have more function and be more abtracted then we can remove amazon and ebay inventoryview 
 */
abstract class ML_Listings_Controller_Widget_Listings_ListingAbstract extends ML_Core_Controller_Abstract {

    /**
     * selectable items per page in the filter (widget_listings_misc_filter, like widget_productlist_filter)
     */
    protected $aItemLimitValues = array(50, 100, 200, 500);
    protected $iDefaultItemLimit = null;
    protected $iItemLimit = null;

    protected function setCurrentState(){
        foreach (array('sorting', 'page') as $sInput) {
            if($this->getRequest($sInput) === null && $this->getRequest('current'.$sInput) !== null){
                MLRequest::gi()->set($sInput, $this->getRequest('current'.$sInput));
            }
        }
    }

    /**
     * Returns the items per page selected in the filter and keeps it in the session (per marketplace and listing),
     * so it stays when switching tabs.
     * If the selection changes, the list starts again at page 1, because the current page may not exist anymore.
     * So call it before the page is read from the request.
     * @param int $iDefault
     * @return int
     */
    protected function initItemLimit($iDefault) {
        $this->iDefaultItemLimit = $this->iItemLimit = (int)$iDefault;
        $aValues = $this->getItemLimitValues();
        $sSessionKey = 'LISTINGS__itemLimit_'.MLModule::gi()->getMarketPlaceId().'_'.$this->getIdent();
        $iSessionLimit = (int)MLSession::gi()->get($sSessionKey);
        if (in_array($iSessionLimit, $aValues)) {
            $this->iItemLimit = $iSessionLimit;
        }
        $iRequestLimit = (int)$this->getRequest('itemLimit');
        if (in_array($iRequestLimit, $aValues) && $iRequestLimit != $this->iItemLimit) {
            $this->iItemLimit = $iRequestLimit;
            MLSession::gi()->set($sSessionKey, $iRequestLimit);
            MLRequest::gi()->set('page', '1', true);
        }
        return $this->iItemLimit;
    }

    /**
     * @return int[] selectable items per page, contains also the default of the listing
     */
    public function getItemLimitValues() {
        $aValues = $this->aItemLimitValues;
        if ($this->iDefaultItemLimit !== null && !in_array($this->iDefaultItemLimit, $aValues)) {
            $aValues[] = $this->iDefaultItemLimit;
            sort($aValues);
        }
        return $aValues;
    }

    public function getItemLimit() {
        return $this->iItemLimit;
    }

}
