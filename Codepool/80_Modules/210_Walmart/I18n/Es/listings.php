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

MLI18n::gi()->ML_LABEL_WALMART_ITEM_ID = 'ID del artículo de Walmart';
MLI18n::gi()->ML_STOCK_SHOP_STOCK_WALMART = 'Stock en la tienda / stock transferido a Walmart';

// Walmart publishedStatus / lifecycleStatus, rendered when the service layer
// supplies no ready-made display label.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_PUBLISHED = 'Publicado';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNPUBLISHED = 'No publicado';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_READY_TO_PUBLISH = 'Listo para publicar';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_IN_PROGRESS = 'En curso';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_STAGE = 'Preparado';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_PROBLEM = 'Error del sistema';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_RETIRED = 'Retirado';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_UNKNOWN = 'Desconocido';

// Feed-ingestion failures Walmart reports back per item; these land in the
// same status field as publishedStatus.
MLI18n::gi()->ML_WALMART_ITEM_STATUS_DATA_ERROR = 'Error de datos';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_SYSTEM_ERROR = 'Error del sistema durante el envío';
MLI18n::gi()->ML_WALMART_ITEM_STATUS_TIMEOUT_ERROR = 'Tiempo de espera agotado en el envío';
