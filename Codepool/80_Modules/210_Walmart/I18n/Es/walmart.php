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

MLI18n::gi()->sModuleNameWalmart = 'Walmart';
MLI18n::gi()->walmart_prepare_apply = 'Crear nuevos productos';

// Authentication / token widget
MLI18n::gi()->{'formfields_walmart__oauth.token'} = 'Conexión con Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_NEW = 'Conectar con Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_CONNECTED = 'Conectado con Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_RECONNECT = 'Reconectar con Walmart';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_DISCONNECT = 'Desconectar de Walmart';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TITLE = 'Desconectar de Walmart';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TEXT = '<p>magnalister elimina la conexión con esta cuenta de vendedor de Walmart. La subida de productos, la actualización de precios y stock y la importación de pedidos se detienen hasta que vuelva a conectar.</p><p><strong>Sus artículos siguen activos en Walmart, pero su stock y precio ya no se actualizan.</strong></p><p>Walmart conserva el acceso de la app de magnalister hasta que elimine la app en Walmart Seller Center (Apps). Sus productos preparados y la configuración en magnalister se conservan.</p>';
MLI18n::gi()->ML_WALMART_DISCONNECT_ERROR = 'No se pudo eliminar la conexión con Walmart. Inténtelo de nuevo.';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRED = 'Su autorización de Walmart ha caducado. Vuelva a conectarse.';
MLI18n::gi()->ML_WALMART_ORDERS_SANDBOX_ACTIVE = 'Esta tienda utiliza el sandbox de pedidos de Walmart: los pedidos se importan desde el entorno de pruebas y se envían a él. Los pedidos reales de Walmart no se importan. Los artículos, los precios y el inventario no se ven afectados.';
MLI18n::gi()->ML_WALMART_AUTH_WARNING_EXPIRING_SOON = 'Su autorización de Walmart caducará pronto. Vuelva a conectarse a tiempo.';
MLI18n::gi()->ML_WALMART_AUTH_DAYS_REMAINING = '%d días restantes';
MLI18n::gi()->ML_WALMART_AUTH_HOURS_REMAINING = '%d horas restantes';
MLI18n::gi()->ML_WALMART_STATUS_CONNECTED = 'Conectado';
MLI18n::gi()->ML_WALMART_MODE_SANDBOX = 'Sandbox';
MLI18n::gi()->ML_WALMART_MODE_PRODUCTION = 'Producción';
MLI18n::gi()->ML_WALMART_AUTH_SELLER_ID = 'ID del vendedor';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRES_AT = 'Autorización válida hasta';
MLI18n::gi()->ML_WALMART_ERROR_CODE = 'Código de error';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES = 'Importación de tipos de producto de Walmart';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES_SUCCESS = 'Importación de tipos de producto finalizada';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_LABEL = 'Tipo de producto de Walmart';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_PLACEHOLDER = 'Buscar, p. ej. sábanas';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_HINT = 'Escriba al menos 2 letras.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_COUNT = '{#count#} resultados';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_MORE = 'Se muestran los primeros {#count#} resultados - escriba más para acotar la lista.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_NONE = 'No se encontró ningún tipo de producto. Pruebe otra palabra o explore todas las categorías.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE = 'Explorar todas las categorías';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE_HIDE = 'Ocultar todas las categorías';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_CHOOSE_OTHER = 'Elegir otro tipo de producto …';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_USE = 'Usar {#name#}';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_RECENT = 'Usados recientemente';

// Apply form - field errors and prepare-form texts
MLI18n::gi()->ML_WALMART_ERROR_WRONG_MSRP = 'El PVP recomendado debe ser un número a partir de 0, p. ej. 19.99.';
MLI18n::gi()->ML_WALMART_ERROR_WRONG_SHIPPINGWEIGHT = 'El peso de envío debe ser un número mayor que 0 (libras), p. ej. 1.5, o un número con su unidad, p. ej. 0.5 kg.';
MLI18n::gi()->ML_WALMART_ERROR_BARCODE_PER_VARIANT = 'Cada variante necesita su propio código de barras: asigne un campo de la tienda con el código de cada variante en lugar de un valor fijo.';
MLI18n::gi()->ML_WALMART_ERROR_COUNTRY_LIST_UNAVAILABLE = 'No se pudo cargar la lista de países de Walmart. Inténtelo de nuevo más tarde.';
MLI18n::gi()->ML_WALMART_ERROR_NOT_CONNECTED = 'Primero conéctese con Walmart.';
MLI18n::gi()->walmart_prepareform_category = 'Seleccione un tipo de producto de Walmart.';
MLI18n::gi()->walmart_prepare_please_select = '- seleccione -';
MLI18n::gi()->walmart_upload_explanation = 'Tenga en cuenta que la carga se realiza en segundo plano: magnalister envía sus artículos a Walmart en un feed, y pueden pasar hasta una hora hasta que sean visibles en el inventario de magnalister.<br>Si hay un problema con un producto, encontrará más información en el registro de errores.<br><br>A continuación, los artículos nuevos pasan por la revisión de Walmart, que puede tardar hasta 48 horas antes de que se publiquen.';
MLI18n::gi()->walmart_gtinexemption_title = 'Exenciones de GTIN';
MLI18n::gi()->walmart_gtinexemption_producttype = 'Tipo de producto';
MLI18n::gi()->walmart_gtinexemption_brand = 'Marca';
MLI18n::gi()->walmart_gtinexemption_status = 'Estado';
MLI18n::gi()->walmart_gtinexemption_reason = 'Motivo';
MLI18n::gi()->walmart_gtinexemption_submitted = 'Enviada (UTC)';
MLI18n::gi()->walmart_gtinexemption_none = 'magnalister aún no ha registrado ninguna decisión sobre la exención de GTIN para este tipo de producto y marca.';
MLI18n::gi()->walmart_gtinexemption_status_approved = 'Aprobada';
MLI18n::gi()->walmart_gtinexemption_status_denied = 'Denegada';
MLI18n::gi()->walmart_gtinexemption_status_processing = 'En revisión';
MLI18n::gi()->walmart_gtinexemption_status_needs_info = 'Faltan datos';
MLI18n::gi()->walmart_gtinexemption_status_closed = 'Cerrada';

// Order details (walmart.php is loaded on every page, also the shop's order details)
MLI18n::gi()->ML_WALMART_TAX_BY_WALMART = 'Impuesto sobre las ventas gestionado por Walmart';
MLI18n::gi()->ML_WALMART_ORDER_STATUS = 'Último estado conocido en Walmart';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CREATED = 'Creado';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_ACKNOWLEDGED = 'Confirmado';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_SHIPPED = 'Enviado';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_DELIVERED = 'Entregado';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CANCELLED = 'Cancelado';

// Cancellation reasons (Config › Orders › Order status sync)
MLI18n::gi()->walmart_cancelreason_out_of_stock = 'Sin existencias';
MLI18n::gi()->walmart_cancelreason_pricing_error = 'Error de precio';
MLI18n::gi()->walmart_cancelreason_address_not_serviceable = 'Dirección sin servicio de entrega';
MLI18n::gi()->walmart_cancelreason_fraud_stop_shipment = 'Fraude – detener el envío';
MLI18n::gi()->walmart_config_carrier_matching_incomplete = 'Asignación de transportistas: cada fila necesita un transportista de Walmart y un método de envío de la tienda.';
// Title of the prepare form's block for the fields every item needs whatever its product type.
MLI18n::gi()->walmart_prepare_category_independent_title = 'Atributos para todos los tipos de producto';
