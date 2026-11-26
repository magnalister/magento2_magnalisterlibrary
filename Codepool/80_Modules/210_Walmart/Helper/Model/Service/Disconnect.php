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
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

/**
 * Config › Account "Disconnect": removes the shop's Walmart seller connection
 * through the API's RevokeToken (tokens, seller id, Authorized = 0; the market
 * stays). Walmart has no revoke endpoint - the app access in Seller Center
 * stays until the seller removes the app there. Afterwards the 8-hour
 * isAuthed() cache is refreshed so the account widget shows "Connect" at once.
 *
 * The connector and the module are passed in (tested in 00_Dev/Test).
 */
class ML_Walmart_Helper_Model_Service_Disconnect {

    /**
     * @param object $oConnector MagnaConnector: submitRequest(array)
     * @param object $oModule    ML_Walmart_Model_Modul: isAuthed($blResetCache)
     * @return string '' when disconnected, else the reason
     */
    public function disconnect($oConnector, $oModule) {
        try {
            $oConnector->submitRequest(array('ACTION' => 'RevokeToken'));
        } catch (Exception $oEx) {
            return $oEx->getMessage();
        }
        try {
            // Not connected any more: IsAuthed answers "not authorized", which
            // is the state the widget has to show.
            $oModule->isAuthed(true);
        } catch (Exception $oEx) {
            // the connection is removed either way; the next page asks again
        }
        return '';
    }
}
