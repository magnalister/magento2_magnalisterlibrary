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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */


if (!class_exists('ML', false))
    throw new Exception();

// Amazon's shipping method matching is the generic carrier matching with two differences: the
// marketplace side is free text rather than a select, and its value is stored under
// 'marketplaceValue'. Everything else -- the match mode column and the exact/pattern swap in the
// shop column -- is identical, so it is delegated rather than duplicated.
$aField['srcKey'] = 'marketplaceValue';
$aField['srcType'] = 'string';
$aField['type'] = 'matchingcarrier';

$this->includeType($aField);
