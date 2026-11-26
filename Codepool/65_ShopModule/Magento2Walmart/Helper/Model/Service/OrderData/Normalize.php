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

MLFilesystem::gi()->loadClass('Walmart_Helper_Model_Service_OrderData_Normalize');

/**
 * Magento 2 finds the region of an address by its name only
 * (ML_Magento2_Helper_Model_ShopOrder::getRegionId(), addRegionNameFilter()) and otherwise leaves the region empty and appends Suburb to the city
 * ("Bentonville - AR").
 * Walmart sends the state code, so Suburb becomes the default name of the
 * region with that code.
 */
class ML_Magento2Walmart_Helper_Model_Service_OrderData_Normalize extends ML_Walmart_Helper_Model_Service_OrderData_Normalize {

    /** @var string[] short code => region name ('' = the shop has no such region) */
    protected $aStateNames = array();

    /**
     * @return $this
     */
    protected function normalizeAddressSets() {
        parent::normalizeAddressSets();
        foreach ($this->aOrder['AddressSets'] as $sType => $aAddress) {
            $sShortCode = $this->rules()->stateShortCode($aAddress);
            $sName = ($sShortCode === '') ? '' : $this->shopStateName($sShortCode);
            if ($sName !== '') {
                $this->aOrder['AddressSets'][$sType]['Suburb'] = $sName;
            }
        }
        return $this;
    }

    /**
     * The default name, the one the region lookup matches.
     *
     * @param string $sShortCode e.g. "US-AR"
     * @return string the shop's name of the region, '' when the shop has none
     */
    protected function shopStateName($sShortCode) {
        if (!array_key_exists($sShortCode, $this->aStateNames)) {
            $sName = '';
            $aCode = explode('-', $sShortCode, 2);
            try {
                $sName = trim((string)MLMagento2Alias::ObjectManagerProvider('\Magento\Directory\Model\RegionFactory')->create()
                    ->loadByCode($aCode[1], $aCode[0])->getData('default_name'));
            } catch (Exception $oEx) {
                MLMessage::gi()->addDebug($oEx);
            }
            $this->aStateNames[$sShortCode] = $sName;
        }
        return $this->aStateNames[$sShortCode];
    }
}
