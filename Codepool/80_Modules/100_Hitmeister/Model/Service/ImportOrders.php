<?php

class ML_Hitmeister_Model_Service_ImportOrders extends ML_Modul_Model_Service_ImportOrders_Abstract {
    protected $sBlackListedMailPrefix = 'blacklisted-';

    public function canDoOrder(ML_Shop_Model_Order_Abstract $oOrder, &$aOrder) {
        $aOrderData = $oOrder->get('data');
        if(//same address
            isset($aOrderData['AddressId'])
            && isset($aOrder['MPSpecific']['AddressId'])
            && $aOrderData['AddressId'] == $aOrder['MPSpecific']['AddressId']
        ) {
            return 'Extend existing order - same customer address';
        } elseif($oOrder->get('orders_id') === null) {
            return 'Create order';
        } else {
            throw MLException::factory('Model_Service_ImportOrders_OrderExist')->setShopOrder($oOrder);
        }
    }

    protected function normalizeOrder($aOrder) {
        // check for "blacklisted-" prefix in email address
        $sBlacklistEmails = MLModule::gi()->getConfig('orderimport.blacklisting');
        if (isset($sBlacklistEmails) && $sBlacklistEmails === '1') { // in case of emails should be blacklisted, add prefix (0 = do not blacklist, 1 = blacklist mail)
            if (array_key_exists('AddressSets', $aOrder)) {
                foreach ($aOrder['AddressSets'] as &$addressSet) {
                    if (!empty($addressSet['EMail'])) {
                        $addressSet['EMail'] = $this->sBlackListedMailPrefix.$addressSet['EMail'];
                    }
                }
            }
        }

        return parent::normalizeOrder($aOrder);
    }

    /**
     * E-Mail to Buyer (Overwrite function because of blacklisted email feature)
     *
     * @param array $aOrder
     * @param null $oOrder
     * @return bool|mixed
     */
    protected function sendPromotionMail($aOrder, $oOrder = null) {
        // check for "blacklisted-" prefix in email address
        $sBlacklistEmails = MLModule::gi()->getConfig('orderimport.blacklisting');
        if (isset($sBlacklistEmails) && $sBlacklistEmails === '1') { // in case of emails are blacklisted, remove prefix (0 = not blacklist, 1 = blacklisted mail)
            if (!empty($aOrder['AddressSets']['Main']['EMail'])
                && (substr($aOrder['AddressSets']['Main']['EMail'], 0, strlen($this->sBlackListedMailPrefix)) == $this->sBlackListedMailPrefix)
            ) {
                $aOrder['AddressSets']['Main']['EMail'] = substr($aOrder['AddressSets']['Main']['EMail'], strlen($this->sBlackListedMailPrefix));
            }
        }
        return parent::sendPromotionMail($aOrder, $oOrder);
    }
}