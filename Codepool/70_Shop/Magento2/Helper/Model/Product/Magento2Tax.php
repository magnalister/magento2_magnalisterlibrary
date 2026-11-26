<?php

class ML_Magento2_Helper_Model_Product_Magento2Tax {

    public static function getTax($oMagentoProduct, $aAddressSets = null) {
        return MLMagento2Alias::ObjectManagerProvider('Magento\Tax\Model\Calculation')
            ->getRate(self::getRateRequest($oMagentoProduct, $aAddressSets));
    }

    private static function getRateRequest($oMagentoProduct, $aAddressSets = null) {

        if ($aAddressSets === null) {
            $aAddresses = array(
                'Shipping' => null,
                'Billing' => null,
            );
        } else {
            $aAddresses = array();
            foreach (array('Shipping', 'Billing') as $sAddressType) {
                $aAddressData = $aAddressSets[$sAddressType];
                $oAddress = MLMagento2Alias::ObjectManagerProvider('Magento\Customer\Api\Data\AddressInterfaceFactory')->create();

                if (isset($aAddressData['Postcode'])) {
                    $oAddress->setCountryId($aAddressData['CountryCode'])
                        ->setPostcode($aAddressData['Postcode']); //some postcode
                } else {
                    $oAddress->setCountryId($aAddressData['CountryCode']);
                }

                if (array_key_exists('Suburb', $aAddressData) && !empty($aAddressData['Suburb'])) {
                    $oRegion = MLMagento2Alias::ObjectManagerProvider('\Magento\Directory\Model\RegionFactory')->create();
                    $regionId = $oRegion
                        ->loadByCode($aAddressData['Suburb'], $aAddressData['CountryCode'])
                        ->getId();
                    if (!isset($regionId)) {
                        $regionId = $oRegion
                            ->loadByName($aAddressData['Suburb'], $aAddressData['CountryCode'])
                            ->getId();
                    }
                    $oAddress->setRegionId($regionId);
                }
                $aAddresses[$sAddressType] = $oAddress;
            }
        }

        $oRateRequest = MLMagento2Alias::ObjectManagerProvider('Magento\Tax\Model\Calculation')->getRateRequest(
            $aAddresses['Shipping'],
            $aAddresses['Billing'],
            null,
            $oMagentoProduct->getStore()
        );
        $oRateRequest->setProductClassId($oMagentoProduct->getTaxClassId());
        return $oRateRequest;
    }

    /** @var array<int,bool|null> instance-memoised per-store tax-inclusive flags (null = unresolved) */
    private $aTaxInclusiveByStore = array();

    /**
     * Whether Magento 2 stores catalog prices INCLUDING tax for the given store view
     * (tax/calculation/price_includes_tax; Magento's default is EXCLUDING tax). Read from the passed
     * store — the one the marketplace uses — not the request's current store. Cached per store id.
     * Returns NULL when the store's tax mode could not be determined (detection error) so callers can
     * fail safe: the recurring price sync skips the price field on null instead of net-of-netting.
     *
     * @param int $iStoreId
     * @return bool|null true/false when resolved, null when the tax mode is unavailable this run
     */
    public function isTaxInclusive($iStoreId)
    {
        $iStoreId = (int) $iStoreId;
        if (!array_key_exists($iStoreId, $this->aTaxInclusiveByStore)) {
            $mInclusive = null;
            try {
                $oObjectManager = \Magento\Framework\App\ObjectManager::getInstance();
                $oStore = $oObjectManager->get('Magento\Store\Model\StoreManagerInterface')->getStore($iStoreId ?: null);
                $oTaxConfig = $oObjectManager->get('Magento\Tax\Model\Config');
                $mInclusive = (bool) $oTaxConfig->priceIncludesTax($oStore);
            } catch (\Exception $e) {
                // leave null -> caller fails safe
            }
            $this->aTaxInclusiveByStore[$iStoreId] = $mInclusive;
        }
        return $this->aTaxInclusiveByStore[$iStoreId];
    }

}
