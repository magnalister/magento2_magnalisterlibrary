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
 * Marketplace sync filter for Cdiscount.
 * Uses the generic base options (like Amazon). Cdiscount requests route to the
 * Octopia subsystem (see API .config.php MarketplaceToSubsystem), which must
 * support the GetInventoryOnlySKUs API action.
 */
MLFilesystem::gi()->loadClass('ProductList_Model_ProductListDependency_MarketplaceSyncFilter');

class ML_Cdiscount_Model_ProductListDependency_MarketplaceSyncFilter extends ML_ProductList_Model_ProductListDependency_MarketplaceSyncFilter {

    /** @var string[] Simple option set, same as Amazon */
    protected $aAllowedFilterKeys = array('all', 'notActive', 'active');

    /**
     * Cdiscount is served by the Octopia subsystem (see API .config.php
     * MarketplaceToSubsystem: cdiscount => Octopia). The base implementation
     * would set SUBSYSTEM to getMarketPlaceName() ('cdiscount'), which the API
     * router cannot resolve (it matches against subsystem values, not marketplace
     * keys). So address the API via SUBSYSTEM=Octopia explicitly.
     * @return array
     */
    protected function getInventoryOnlySkusRequest() {
        return array(
            'ACTION'        => 'GetInventoryOnlySKUs',
            'SUBSYSTEM'     => 'Octopia',
            'MARKETPLACEID' => MLModule::gi()->getMarketPlaceId(),
        );
    }
}
