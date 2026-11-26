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

MLI18n::gi()->ML_LABEL_WALMART_ITEM_ID = 'ID d\'article Walmart';
MLI18n::gi()->ML_STOCK_SHOP_STOCK_WALMART = 'Stock boutique / stock transféré à Walmart';

// Walmart publishedStatus / lifecycleStatus, rendered when the service layer
// supplies no ready-made display label.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_PUBLISHED = 'Publié';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNPUBLISHED = 'Non publié';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_READY_TO_PUBLISH = 'Prêt à publier';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_IN_PROGRESS = 'En cours';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_STAGE = 'Préparé';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_PROBLEM = 'Erreur système';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_RETIRED = 'Retiré';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNKNOWN = 'Inconnu';

// Feed-ingestion failures Walmart reports back per item; these land in the
// same status field as publishedStatus.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_DATA_ERROR = 'Erreur de données';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_ERROR = 'Erreur système lors de l\'envoi';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_TIMEOUT_ERROR = 'Délai d\'envoi dépassé';
