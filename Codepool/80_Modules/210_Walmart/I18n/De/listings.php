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

MLI18n::gi()->ML_LABEL_WALMART_ITEM_ID = 'Walmart-Artikelnummer';
MLI18n::gi()->ML_STOCK_SHOP_STOCK_WALMART = 'Bestand: Shop / an Walmart übertragen';

// Walmart publishedStatus / lifecycleStatus, rendered when the service layer
// supplies no ready-made display label.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_PUBLISHED = 'Veröffentlicht';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNPUBLISHED = 'Nicht veröffentlicht';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_READY_TO_PUBLISH = 'Bereit zur Veröffentlichung';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_IN_PROGRESS = 'In Bearbeitung';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_STAGE = 'Vorbereitet';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_PROBLEM = 'Systemfehler';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_RETIRED = 'Zurückgezogen';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNKNOWN = 'Unbekannt';

// Feed-ingestion failures Walmart reports back per item; these land in the
// same status field as publishedStatus.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_DATA_ERROR = 'Datenfehler';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_ERROR = 'Systemfehler bei der Übertragung';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_TIMEOUT_ERROR = 'Zeitüberschreitung bei der Übertragung';
