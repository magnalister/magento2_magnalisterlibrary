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

MLI18n::gi()->ML_LABEL_WALMART_PRODUCT_TYPE = 'Tipo de producto de Walmart';

// Status badge on each product row of the selection list.
MLI18n::gi()->Walmart_Productlist_Cell_aPreparedStatus__OK__title = 'Preparado correctamente';
MLI18n::gi()->Walmart_Productlist_Cell_aPreparedStatus__ERROR__title = 'Preparación fallida';
MLI18n::gi()->Walmart_Productlist_Cell_aPreparedStatus__OPEN__title = 'Preparado sin revisar';

// Options of the prepare-status filter above the list.
MLI18n::gi()->Walmart_Productlist_Filter_aPreparedStatus__OK = 'Preparado correctamente';
MLI18n::gi()->Walmart_Productlist_Filter_aPreparedStatus__ERROR = 'Preparación fallida';
// Price columns of the prepare and upload lists: both prices are net (Walmart US adds sales tax at checkout).
MLI18n::gi()->{'Productlist_Header_sPriceShop'} = 'Precio de la tienda (neto)';
MLI18n::gi()->{'Productlist_Header_sPriceMarketplace'} = 'Precio %s (neto)';
