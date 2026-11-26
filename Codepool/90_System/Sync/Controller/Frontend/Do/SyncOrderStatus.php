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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLFilesystem::gi()->loadClass('Core_Controller_Abstract');

class ML_Sync_Controller_Frontend_Do_SyncOrderStatus extends ML_Core_Controller_Abstract {

    public function renderAjax() {//@todo in future renderAjax could be more clear
        try {
            $this->execute();
            $aAjax = MLSetting::gi()->get('aAjax');
            if (empty($aAjax)) {
                throw new Exception;
            }
        } catch (Exception $oEx) {//if there is no data to be sync or if there is an error
            MLSetting::gi()->add('aAjax', array('success' => true));
        }
        if (MLHttp::gi()->isAjax()) {
            $this->finalizeAjax();
        }
    }

    public function render() {
        $this->execute();
    }

    public function execute() {
        $iStartTime = microtime(true);

        if (!MLHttp::gi()->isAjax()) {
            MLHelper::gi('stream')->activateOutput();
        }

        MLHelper::gi('stream')->deeper('Start: '.$this->getIdent().($this->oRequest->data('continue') !== null ? " -> continue mode" : ''));
        try {
            require_once MLFilesystem::getOldLibPath('php/callback/callbackFunctions.php');
            $sMessage = '';
            $iRequestMp = MLRequest::gi()->data('mpid');
            $aTabIdents = MLDatabase::factory('config')->set('mpid', 0)->set('mkey', 'general.tabident')->get('value');
            foreach (magnaGetInvolvedMarketplaces() as $sMarketPlace) {
                foreach (magnaGetInvolvedMPIDs($sMarketPlace) as $iMarketPlace) {
                    if ($iRequestMp === null || $iRequestMp == $iMarketPlace) {
                        ML::gi()->init(array('mp' => $iMarketPlace));
                        $sMarketPlaceText = 'Marketplace: '.$sMarketPlace.' ('.(isset($aTabIdents[$iMarketPlace]) && $aTabIdents[$iMarketPlace] != '' ? $aTabIdents[$iMarketPlace].' - ' : '').$iMarketPlace.')';
                        MLHelper::gi('stream')->deeper($sMarketPlaceText.' -> start sync');
                        // Looking the service up and running it are caught separately: a failure
                        // of the lookup means this marketplace has no implementation, which is a
                        // normal state, while a failure of execute() is a broken sync and must be
                        // reported. Sharing one catch labelled every breakage "not implemented".
                        $oService = null;
                        try {
                            $oService = MLService::getSyncOrderStatusInstance();
                        } catch (Exception $oEx) {//module doesn't exist
                        } catch (Throwable $oEx) {//PHP 7+ Error, e.g. a fatal in the module
                        }

                        if ($oService === null) {
                            MLHelper::gi('stream')->higher($sMarketPlaceText.' -> end sync, not implemented');
                            continue;
                        }

                        // Reported here rather than in the service, because five marketplace
                        // modules (Otto, Metro, GoogleShopping, PriceMinister, Hitmeister) copy
                        // execute() instead of extending it and each repeats this same guard. The
                        // controller is the only place all of them pass through.
                        $sOrderStatusSync = MLModule::gi()->getConfig('orderstatus.sync');
                        if ($sOrderStatusSync != 'auto') {
                            MLHelper::gi('stream')->stream(
                                MLHelper::gi('Model_Service_SyncOrderStatusMessage')
                                    ->syncDisabled($sOrderStatusSync)
                            );
                        }

                        try {
                            $oService->execute();
                            $sMessage .= $sMarketPlace.' ('.$iMarketPlace.'), ';
                            MLHelper::gi('stream')->higher($sMarketPlaceText.' -> end sync');
                        } catch (Exception $oEx) {
                            $this->streamSyncException($oEx, $sMarketPlaceText);
                        } catch (Throwable $oEx) {
                            $this->streamSyncException($oEx, $sMarketPlaceText);
                        }
                    }
                }
            }
        } catch (Exception $oEx) {
            $this->streamRunException($oEx);
        } catch (Throwable $oEx) {
            $this->streamRunException($oEx);
        }

        if (MLHttp::gi()->isAjax()) {
            $iStep = MLService::getSyncOrderStatusInstance()->getOrderPerRequest();
            $iOffset = (int)MLModule::gi()->getConfig('orderstatussyncoffset');
            $iTotal = MLOrder::factory()->getOutOfSyncOrdersArray(0, true);
            if ($iTotal <= $iOffset + $iStep) {
                $blFinished = true;
                $iOffset = 0;
            } else {
                $blFinished = false;
                $iOffset = $iOffset + $iStep;
            }
            MLModule::gi()->setConfig('orderstatussyncoffset', $iOffset);
            MLSetting::gi()->add(
                'aAjax',
                array(
                    'success' => $blFinished,
                    'error' => '',
                    'offset' => $iOffset,
                    'info' => array(
                        'total' => $iTotal,
                        'current' => $iOffset,
                        'purge' => false,
                    ),
                )
            );
        } else {
            MLModule::gi()->setConfig('orderstatussyncoffset', 0);
            MLHelper::gi('stream')->streamCommand(array('Complete' => 'true'));
            MLHelper::gi('stream')->higher("Complete (".microtime2human(microtime(true) - $iStartTime).")");
            if(MLDatabase::getDbInstance()->getLastError() !== '') {
                MLHelper::gi('stream')->stream('Last SQL error: "'.MLDatabase::getDbInstance()->getLastError().'"');
            }
        }
    }

    /**
     * Reports an exception that aborted one marketplace's sync and closes its block.
     *
     * The one-line summary is always streamed. Without it a customer's debug output showed a
     * clean "end sync" for a run that in fact synchronised nothing. File, line and backtrace stay
     * behind blDebug, as they are only useful to a developer.
     *
     * @param Exception|Throwable $oEx
     * @param string              $sMarketPlaceText
     * @return void
     */
    protected function streamSyncException($oEx, $sMarketPlaceText) {
        $oStream = MLHelper::gi('stream');
        $oStream->stream(
            MLHelper::gi('Model_Service_SyncOrderStatusMessage')
                ->exceptionLine($oEx->getMessage(), $oEx->getFile(), $oEx->getLine())
        );
        if (MLSetting::gi()->blDebug) {
            $oStream->stream('Exception File: "'.$oEx->getFile().'"');
            $oStream->stream('Exception Line: "'.$oEx->getLine().'"');
            $oStream->stream('Exception Backtrace: "'.$oEx->getTraceAsString().'"');
        }
        $oStream->higher($sMarketPlaceText.' -> end sync, aborted with error');
    }

    /**
     * Reports an exception that aborted the whole run, before or between marketplaces.
     *
     * @param Exception|Throwable $oEx
     * @return void
     */
    protected function streamRunException($oEx) {
        MLHelper::gi('stream')->stream(
            MLHelper::gi('Model_Service_SyncOrderStatusMessage')
                ->exceptionLine($oEx->getMessage(), $oEx->getFile(), $oEx->getLine())
        );
    }
}