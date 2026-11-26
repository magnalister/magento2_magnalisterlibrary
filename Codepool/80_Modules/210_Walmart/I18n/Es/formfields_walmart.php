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

MLI18n::gi()->formfields_walmart__lang = 'Idioma';
MLI18n::gi()->{'formfields_walmart__orderstatus.open'} = 'Estado de pedidos (tienda web)';
// Config › Orders › Order status sync
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__label'} = 'Sincronización del estado';
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__help'} = 'Automática: magnalister revisa con regularidad sus pedidos de Walmart en la tienda. Un pedido que recibe el estado "Confirmar el envío con" se confirma como enviado en Walmart, con el transportista y el número de seguimiento del pedido; un pedido que recibe el estado "Cancelar el pedido con" se cancela en Walmart. Confirme los envíos a tiempo: Walmart cancela los pedidos que no se envían a tiempo.';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__label'} = 'Confirmar el envío con';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__help'} = 'El estado de la tienda que confirma en Walmart el envío del pedido completo. Walmart necesita un número de seguimiento: introdúzcalo en el pedido antes de asignar este estado.';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__label'} = 'Transportista';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__help'} = 'Walmart solo acepta los transportistas de su lista. Elija un transportista de Walmart para todos los pedidos, asigne los métodos de envío de su tienda a transportistas de Walmart, tome el transportista de un campo del pedido o introduzca un nombre exactamente como en la lista de Walmart.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__label'} = 'Cancelar el pedido con';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__help'} = 'El estado de la tienda que cancela en Walmart todos los artículos abiertos del pedido. Walmart reembolsa entonces al cliente.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__label'} = 'Motivo de cancelación';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__hint'} = 'Con "Sin existencias", Walmart pone el stock del artículo a 0 hasta la próxima sincronización de stock.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__help'} = 'Walmart necesita un motivo para cada cancelación. Elija "Fraude – detener el envío" solo después de haber contactado con Walmart por el pedido.';

MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__label'} = 'Tipo de producto de Walmart';
MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__help'} = 'Seleccione el tipo de producto de Walmart (categoría final) para este producto. Sus atributos obligatorios se asignan a continuación.';

// Apply form - details (one product, or the variants of one master)
MLI18n::gi()->{'formfields_walmart__prepare_description__label'} = 'Descripción<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_description__hint'} = 'Walmart "Site Description". Se admite HTML básico (párrafos, listas, negrita).';
MLI18n::gi()->{'formfields_walmart__prepare_description__optional__checkbox__labelNegativ'} = 'Utilice siempre la última versión de la tienda web';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__label'} = 'Imagen principal<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__hint'} = '';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__optional__checkbox__labelNegativ'} = 'Utilice siempre la última versión de la tienda web';
MLI18n::gi()->{'formfields_walmart__prepare_images__label'} = 'Imágenes<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_images__hint'} = 'Algunos tipos de producto exigen un mínimo de imágenes adicionales; con menos, la preparación falla. Seleccione suficientes imágenes o solo la imagen principal.';
MLI18n::gi()->{'formfields_walmart__prepare_images__optional__checkbox__labelNegativ'} = 'Utilice siempre la última versión de la tienda web';
// Config › Prepare (country of origin, lag time, key-features separator)
MLI18n::gi()->{'formfields_walmart__countryoforigin__label'} = 'País de origen';
MLI18n::gi()->{'formfields_walmart__countryoforigin__help'} = 'Valor predeterminado del formulario de preparación. Lista de países de Walmart; no se puede cambiar una vez que el artículo existe en Walmart.';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__label'} = 'Tiempo de preparación (días)';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__help'} = 'Valor predeterminado del formulario de preparación. 0–1 día; más requiere la exención de Walmart.';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__label'} = 'Separador de características principales';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__help'} = 'Las características principales se toman de la meta descripción del producto y se dividen en este separador. ", " (coma y espacio) mantiene intactos números como "1,000 mAh" o "10,5 cm".';
