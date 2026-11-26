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

MLI18n::gi()->ML_LABEL_WALMART_ITEM_ID = 'Walmart item ID';
MLI18n::gi()->ML_STOCK_SHOP_STOCK_WALMART = 'Shop Stock / Stock transferred to Walmart';

// Walmart publishedStatus / lifecycleStatus, rendered when the service layer
// supplies no ready-made display label.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_PUBLISHED = 'Published';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNPUBLISHED = 'Unpublished';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_READY_TO_PUBLISH = 'Ready to publish';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_IN_PROGRESS = 'In progress';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_STAGE = 'Staged';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_PROBLEM = 'System problem';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_RETIRED = 'Retired';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNKNOWN = 'Unknown';

// Feed-ingestion failures Walmart reports back per item; these land in the
// same status field as publishedStatus.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_DATA_ERROR = 'Data error';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_ERROR = 'System error during submission';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_TIMEOUT_ERROR = 'Submission timed out';
