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
 * Marketplace sync filter for Metro.
 * Uses the generic base options (all/notActive/active). Metro's marketplace
 * name ('metro') maps to the Metro subsystem (API .config.php
 * MarketplaceToSubsystem: metro => Metro), which the API router resolves
 * directly, so no SUBSYSTEM override is needed. Requires the API-side
 * GetInventoryOnlySKUs action for Metro.
 */
MLFilesystem::gi()->loadClass('ProductList_Model_ProductListDependency_MarketplaceSyncFilter');

class ML_Metro_Model_ProductListDependency_MarketplaceSyncFilter extends ML_ProductList_Model_ProductListDependency_MarketplaceSyncFilter {

    /** @var string[] Simple option set, same as Amazon */
    protected $aAllowedFilterKeys = array('all', 'notActive', 'active');
}
