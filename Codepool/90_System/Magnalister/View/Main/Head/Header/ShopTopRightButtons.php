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
 *
 * Extension point for shop-specific buttons in the top-right debug area of
 * the main header (right next to "After update" and "Delete All Cache").
 *
 * This file is intentionally empty in 90_System — it is a fallback stub so
 * `includeView('main_head_header_shoptoprightbuttons')` does not fail for
 * shop systems that do not override it.
 *
 * Shop-specific implementations live under:
 *   Codepool/70_Shop/<ShopSystem>/View/Main/Head/Header/ShopTopRightButtons.php
 *
 * Rendered only when `MLSetting::gi()->get('blDebug')` is truthy, so
 * overrides do not need to re-check debug mode.
 * -----------------------------------------------------------------------------
 */
if (!class_exists('ML', false)) {
    throw new Exception();
}
