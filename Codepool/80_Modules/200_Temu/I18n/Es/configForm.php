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

MLI18n::gi()->temu_config_account_title = 'Datos de acceso';
MLI18n::gi()->add('temu_config_account', array(
    'legend' => array(
        'account' => 'Datos de acceso',
        'tabident' => 'Tab',
    ),
    'field' => array(
        'tabident' => array(
            'label' => '{#i18n:ML_LABEL_TAB_IDENT#}',
            'help' => '{#i18n:ML_TEXT_TAB_IDENT#}'
        ),
        'oauth.token' => array(
            'label' => 'Acceso a Temu',
            'help' => '
                <p>Haz clic en el bot&oacute;n para conectar tu cuenta de vendedor de Temu con magnalister.</p>
                <p>Ser&aacute;s redirigido al Seller Central de Temu, donde podr&aacute;s autorizar a magnalister el acceso a tu cuenta de vendedor.</p>
                <strong>Importante:</strong>
                <ul>
                    <li>Selecciona tu regi&oacute;n/pa&iacute;s antes de conectarte: esto determina el endpoint de la API y la moneda</li>
                    <li>Debes estar registrado como vendedor en Temu antes de conectarte</li>
                    <li>La autorizaci&oacute;n es v&aacute;lida durante un a&ntilde;o y se renovar&aacute; autom&aacute;ticamente</li>
                </ul>
                <p><strong>Estado de la conexi&oacute;n:</strong></p>
                <ul>
                    <li><span style="color: green;">Verde</span> = Conectado correctamente</li>
                    <li><span style="color: orange;">Naranja</span> = El token caduca pronto: vuelve a conectarte</li>
                    <li><span style="color: red;">Rojo</span> = El token ha caducado: es necesario volver a conectarse</li>
                </ul>
            ',
        ),
    ),
), false);
MLI18n::gi()->add('temu_config_prepare__field__vat', array(
    'label' => 'Impuestos',
    'help' => 'Debes tener al menos un impuesto definido en el sistema de la tienda',
    'hint' => '',
    'matching' => array(
        'titlesrc' => 'Clases de impuestos de la tienda',
        'titledst' => 'C&oacute;digos de impuestos de Temu',
    )
));
MLI18n::gi()->temu_config_account_prepare = 'Preparaci&oacute;n del art&iacute;culo';
MLI18n::gi()->add('temu_config_prepare', array(
    'legend' => array(
        'prepare' => 'Preparaci&oacute;n del art&iacute;culo',
        'pictures' => 'Ajustes de las im&aacute;genes',
        'shipping' => 'Env&iacute;o',
        'upload' => 'Subir art&iacute;culo',
    ),
    'field' => array(
        'freightforwarding' => array(
            'label' => 'Entrega por transportista',
            'help' => '',
        ),
        'processingtime' => array(
            'label' => 'Tiempo de procesamiento',
            'help' => 'Indica aqu&iacute; cu&aacute;ntos d&iacute;as laborables transcurren desde que el cliente realiza el pedido hasta que recibe el paquete',
        ),
        'shippingtype' => array(
            'label' => 'Tipo de env&iacute;o',
            'help' => 'Introduce el tipo de env&iacute;o. Valores disponibles: PARCEL y FORWARDER',
        ),
    )
), false);

MLI18n::gi()->temu_config_account_sync = 'Precio y existencias';
MLI18n::gi()->temu_config_account_orderimport = 'Pedidos';
MLI18n::gi()->temu_config_account_fulfillment = 'Fulfillment';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_title = 'Clave de seguimiento de devoluci&oacute;n';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group'} = 'Campos adicionales';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group_value'} = 'Vincular al campo de texto libre de magnalister en el pedido espec&iacute;fico';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_info = 'Para el servicio de env&iacute;o est&aacute;ndar, la "Clave de seguimiento de devoluci&oacute;n" es un campo obligatorio en el marketplace de Temu. Como el sistema de la tienda no ofrece estos campos como opci&oacute;n est&aacute;ndar, es necesario vincularlos a un campo personalizado.';

MLI18n::gi()->{'temu_config_carrier_option_group_marketplace_carrier'} = 'Seleccionar proveedor de servicios de env&iacute;o admitido por el marketplace:';
MLI18n::gi()->{'temu_config_carrier_option_group_additional_option'} = 'Opci&oacute;n adicional:';
MLI18n::gi()->{'temu_config_carrier_option_matching_option'} = 'Vincular proveedor de servicios de env&iacute;o admitido por el marketplace con los proveedores definidos en el sistema de la tienda';
MLI18n::gi()->{'temu_config_carrier_matching_title_marketplace_carrier'} = 'Proveedores de servicios de env&iacute;o admitidos por el marketplace';
MLI18n::gi()->{'temu_config_carrier_matching_title_shop_carrier'} = 'Proveedores de servicios de env&iacute;o definidos en el sistema de la tienda (m&oacute;dulo de env&iacute;o)';

MLI18n::gi()->{'formgroups_legend_quantity'} = 'Almac&eacute;n';
MLI18n::gi()->{'formfields__price__label'} = 'Precio';

// added labels because of warning on WooCommerce
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = '';

MLI18n::gi()->{'formfields__price__hint'} = '<span style="color: red">El recargo de env&iacute;o seleccionado en "Preparaci&oacute;n del art&iacute;culo" se a&ntilde;ade al precio definido aqu&iacute;</span>';
MLI18n::gi()->{'formfields__price__help'} = 'Introduce un recargo o descuento porcentual o de precio fijo. El descuento se indica con un signo menos delante.<br><br><span style="color: red">El recargo de env&iacute;o seleccionado en "Preparaci&oacute;n del art&iacute;culo" se a&ntilde;ade al precio definido aqu&iacute;</span>';
MLI18n::gi()->{'formfields__stocksync.tomarketplace__help'} = '
            Nota: Temu solo admite "disponible" y "no disponible" para tus ofertas.<br />
            <br />
            Stock tienda &gt; 0 = disponible en {#i18n:sModuleNameTemu#}<br />
            Stock tienda &lt; 1 = no disponible en {#i18n:sModuleNameTemu#}<br />
            <br />
            <br />
            Funci&oacute;n:<br />
            Sincronizaci&oacute;n autom&aacute;tica mediante CronJob (recomendado)<br />
            <br />
            <br />
            La funci&oacute;n "Sincronizaci&oacute;n autom&aacute;tica mediante CronJob" comprueba el stock de la tienda cada 4 horas*<br />
            <br />
            <br />
            Con este procedimiento se comprueban los cambios en los valores de la base de datos. Los nuevos datos se env&iacute;an aunque los cambios hayan sido realizados por un sistema de gesti&oacute;n de inventario.<br />
            <br />
            Puedes sincronizar manualmente los cambios de stock haciendo clic en el bot&oacute;n correspondiente en la cabecera de magnalister, junto al logo de la hormiga.<br />
            <br />
            Adem&aacute;s, puedes sincronizar los cambios de stock configurando tu propio cronjob con el siguiente enlace de la tienda:<br />
            <i>{#setting:sSyncInventoryUrl#}</i><br />
            <br />
            Las llamadas de cronjob propias que superen un cuarto de hora ser&aacute;n bloqueadas.<br />
            <br />
            <br />
            Nota: El valor de configuraci&oacute;n "Configuraci&oacute;n" &rarr; "Ajustes predeterminados" ...<br />
            <br />
            &rarr; "L&iacute;mite de pedidos por d&iacute;a" y<br />
            &rarr; "Stock de la tienda"<br />
            ser&aacute;n tenidos en cuenta.
';

MLI18n::gi()->add('temu_config_order', array(
    'legend' => array(
        'orderimport' => 'Configuraci&oacute;n b&aacute;sica de pedidos',
        'mwst' => 'Impuestos',
        'orderstatusimport' => 'Estado del pedido: importaci&oacute;n (del marketplace a la tienda)',
        'orderstatus' => 'Estado del pedido: sincronizaci&oacute;n (de la tienda al marketplace)',
        'paymentandshipping' => 'Servicio de pago y env&iacute;o de pedidos',
    ),
    'field' => array(
        'importactive' => array(
            'label' => 'Activar importaci&oacute;n',
        ),
        'orderimport.blacklisting' => array(
            'label' => 'Suprimir correos electr&oacute;nicos de clientes',
            'help' => 'Activa esta opci&oacute;n para evitar que tu tienda env&iacute;e correos de confirmaci&oacute;n de pedido y notificaciones de env&iacute;o a los clientes de Temu. Se recomienda para evitar notificaciones duplicadas, ya que Temu gestiona toda la comunicaci&oacute;n con el cliente.',
        ),
        'orderimport.temupromotionsdiscount' => array(
            'label' => 'Promoci&oacute;n de Temu',
            'help' => '<p>En Temu Seller Center tienes la posibilidad de crear promociones en forma de descuentos de Temu o descuentos del vendedor. Si un producto se vende en Temu con el descuento correspondiente, magnalister lo tiene en cuenta durante la importaci&oacute;n del pedido:</p>
                <p>Durante este proceso, el descuento de Temu y el descuento del vendedor se registran como posiciones de producto independientes en el pedido de la tienda online como parte de la importaci&oacute;n del pedido.</p>
                <p>Para ello, magnalister crea la posici&oacute;n de pedido con el n&uacute;mero de art&iacute;culo (SKU) predefinido que se indica aqu&iacute; en el campo de entrada de la derecha. De forma predeterminada, hemos definido las siguientes SKU:</p>
                <ul>
                    <li>Descuento de Temu: "__TEMU_DISCOUNT__"</li>
                    <li>Descuento del vendedor: "__SELLER_DISCOUNT__"</li>
                </ul>
                <p>Puedes sobrescribir estas SKU en cualquier momento e introducir tus propias denominaciones.</p>
                <p><strong>Nota importante</strong>: Al asignar tus propias SKU, aseg&uacute;rate de que no sean id&eacute;nticas a las SKU de productos existentes de la tienda, ya que de lo contrario se reducir&aacute; involuntariamente el stock de esos productos al importar pedidos con una promoci&oacute;n.</p>',
        ),
        'orderimport.temupromotionsdiscount.temu_sku' => array(
            'label' => 'N&uacute;mero de art&iacute;culo del descuento de Temu',
        ),
        'orderimport.temupromotionsdiscount.seller_sku' => array(
            'label' => 'N&uacute;mero de art&iacute;culo del descuento del vendedor',
        ),
        'orderstatus.temu.usebuyshipping' => array(
            'label' => 'Usar Buy Shipping cuando Temu lo asigne',
            'help'  => 'Temu asigna autom&aacute;ticamente un tipo de fulfillment a cada pedido: <b>Buy Shipping</b> o <b>Self-Fulfilled</b>.<br><br>Si esta opci&oacute;n <b>est&aacute; marcada</b>, magnalister procesa cada pedido seg&uacute;n el tipo de fulfillment asignado por Temu. Para los pedidos con Buy Shipping, Temu genera la etiqueta de env&iacute;o utilizando sus <b>tarifas de transporte negociadas, normalmente m&aacute;s baratas que comprar la etiqueta por tu cuenta</b>. Puedes comprar la etiqueta dentro de magnalister desde la pesta&ntilde;a <b>{#i18n:ML_Temu_Shippinglabel#}</b> o directamente en el Temu Seller Center. El coste de la etiqueta se carga a la cuenta Temu del vendedor.<br><br>Si esta opci&oacute;n <b>no est&aacute; marcada</b> (predeterminado), magnalister forzar&aacute; todos los pedidos a Self-Fulfillment, independientemente de la asignaci&oacute;n de Temu. Debes proporcionar tu propio n&uacute;mero de seguimiento y transportista para cada pedido, y organizar (y pagar) el env&iacute;o fuera de Temu.',
        ),
        'orderstatus.temu.buyshipping.weight' => array(
            'label' => 'Peso predeterminado del paquete',
            'help' => 'Peso predeterminado para la compra de la etiqueta de env&iacute;o (Buy Shipping). Introduce el valor del peso y selecciona la unidad.',
        ),
        'orderstatus.temu.buyshipping.weightunit' => array(
            'label' => 'Unidad',
        ),
        'orderstatus.temu.buyshipping.weightamount' => array(
            'label' => 'Peso',
        ),
        'orderstatus.temu.buyshipping.dimensions' => array(
            'label' => 'Dimensiones predeterminadas del paquete (L &times; An &times; Al)',
            'help' => 'Dimensiones predeterminadas del paquete (Largo &times; Ancho &times; Alto) para la compra de la etiqueta de env&iacute;o (Buy Shipping).',
        ),
        'orderstatus.temu.buyshipping.length' => array(
            'label' => 'Largo',
        ),
        'orderstatus.temu.buyshipping.width' => array(
            'label' => 'Ancho',
        ),
        'orderstatus.temu.buyshipping.height' => array(
            'label' => 'Alto',
        ),
        'orderstatus.temu.buyshipping.dimensionunit' => array(
            'label' => 'Unidad',
        ),
        'orderstatus.temu.buyshipping.shiplater' => array(
            'label' => 'Enviar m&aacute;s tarde',
            'help' => 'Cuando est&aacute; activado, se compra la etiqueta de env&iacute;o pero el paquete no se marca inmediatamente como enviado. Debes confirmar el env&iacute;o por separado. Si no se confirma, Temu lo confirma autom&aacute;ticamente despu&eacute;s de 48 horas.',
        ),
        'orderstatus.temu.buyshipping.logisticstype' => array(
            'label' => 'Tipo de log&iacute;stica preferido',
            'help' => 'Selecciona el tipo de servicio log&iacute;stico preferido para los pedidos con Buy Shipping.',
        ),
        'orderstatus.temu.warehouseid' => array(
            'label' => 'ID del almac&eacute;n',
            'help' => 'Selecciona el almac&eacute;n de Temu que se utilizar&aacute; para las confirmaciones de env&iacute;o. Este ID de almac&eacute;n se enviar&aacute; con cada confirmaci&oacute;n de env&iacute;o a Temu.',
        ),
    )
));

MLI18n::gi()->{'temu_config_order__legend__orderstatusimport'} = 'Estado del pedido: importaci&oacute;n (del marketplace a la tienda)';
MLI18n::gi()->{'temu_config_order__legend__paymentandshipping'} = 'Servicio de pago y env&iacute;o de pedidos';
MLI18n::gi()->{'temu_config_order__legend__orderstatus'} = 'Estado del pedido: sincronizaci&oacute;n (de la tienda al marketplace)';

MLI18n::gi()->{'formgroups_temu__orderstatusimport'} = 'Estado del pedido: importaci&oacute;n (del marketplace a la tienda)';
MLI18n::gi()->{'formgroups_temu__paymentandshipping'} = 'Servicio de pago y env&iacute;o de pedidos';
MLI18n::gi()->{'formgroups_temu__orderstatus'} = 'Estado del pedido: sincronizaci&oacute;n (de la tienda al marketplace)';
MLI18n::gi()->{'formgroups_temu__fulfillment'} = 'Usar Buy Shipping';
MLI18n::gi()->{'formgroups_temu__shipment_general'} = 'Configuraci&oacute;n general de env&iacute;o';
MLI18n::gi()->{'formgroups_temu__selffulfilled_settings'} = 'Ajustes de Self-Fulfillment';
MLI18n::gi()->{'formgroups_temu__buyshipping_defaults'} = 'Valores predeterminados de Buy Shipping';
MLI18n::gi()->{'sTemu_automatically'} = '-- Asignar de forma autom&aacute;tica --';

MLI18n::gi()->{'temu_config_matching_options'} = 'Opciones de vinculaci&oacute;n';
MLI18n::gi()->{'temu_config_matching_shop_values'} = 'Valores de la tienda';
MLI18n::gi()->{'temu_config_matching_temu_values'} = 'Valores de Temu';

/*----- Remove below -------*/
MLI18n::gi()->temu_config_general_autosync = 'Sincronizaci&oacute;n autom&aacute;tica mediante CronJob (recomendado)';
MLI18n::gi()->temu_config_general_nosync = 'sin sincronizaci&oacute;n';
MLI18n::gi()->temu_config_account_price = 'C&aacute;lculo del precio';
MLI18n::gi()->temu_config_account_emailtemplate = 'Plantilla de correo electr&oacute;nico de promoci&oacute;n';
MLI18n::gi()->temu_config_account_producttemplate = 'Plantilla de producto';
MLI18n::gi()->temu_configform_orderstatus_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_stocksync_values = array(
    'rel' => 'El pedido reduce el stock de la tienda (recomendado)',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricesync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricaandstock_deliverytime = 'Sin coincidencia';
MLI18n::gi()->temu_configform_orderstatus_cancelreason = array(
    '1' => 'Sin existencias',
    '2' => 'Posible devoluci&oacute;n masiva sospechosa',
    '3' => 'Direcci&oacute;n incorrecta',
);
MLI18n::gi()->temu_configform_orderimport_payment_values = array(
    'textfield' => array(
        'title' => 'Desde el campo de texto',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Usar m&eacute;todo de pago de {#setting:currentMarketplaceName#}',
    ),
);

MLI18n::gi()->temu_configform_orderimport_shipping_values = array(
    'textfield' => array(
        'title' => 'Desde el campo de texto',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Usar m&eacute;todo de env&iacute;o de {#setting:currentMarketplaceName#}',
    ),
);

MLI18n::gi()->temu_config_sync_inventory_import = array(
    'true' => 'S&iacute;',
    'false' => 'No'
);

MLI18n::gi()->temu_config_account_emailtemplate_sender = 'Tienda de ejemplo';
MLI18n::gi()->temu_config_account_emailtemplate_sender_email = 'example@onlineshop.com';
MLI18n::gi()->temu_config_account_emailtemplate_subject = 'Tu pedido en #SHOPURL#';
MLI18n::gi()->temu_config_producttemplate_content = '<p>#TITLE#</p>'.
    '<p>#ARTNR#</p>'.
    '<p>#SHORTDESCRIPTION#</p>'.
    '<p>#PICTURE1#</p>'.
    '<p>#PICTURE2#</p>'.
    '<p>#PICTURE3#</p>'.
    '<p>#DESCRIPTION#</p>';
MLI18n::gi()->temu_config_emailtemplate_content = '
 <style><!--
body {
    font: 12px sans-serif;
}
table.ordersummary {
	width: 100%;
	border: 1px solid #e8e8e8;
}
table.ordersummary td {
	padding: 3px 5px;
}
table.ordersummary thead td {
	background: #cfcfcf;
	color: #000;
	font-weight: bold;
	text-align: center;
}
table.ordersummary thead td.name {
	text-align: left;
}
table.ordersummary tbody tr.even td {
	background: #e8e8e8;
	color: #000;
}
table.ordersummary tbody tr.odd td {
	background: #f8f8f8;
	color: #000;
}
table.ordersummary td.price,
table.ordersummary td.fprice {
	text-align: right;
	white-space: nowrap;
}
table.ordersummary tbody td.qty {
	text-align: center;
}
--></style>
<p>Hola #FIRSTNAME# #LASTNAME#,</p>
<p>Muchas gracias por tu pedido. Has realizado el siguiente pedido en nuestra tienda a trav&eacute;s de #MARKETPLACE#:</p>
#ORDERSUMMARY#
<p>Adem&aacute;s de los gastos de env&iacute;o aplicables.</p>
<p>&nbsp;</p>
<p>Saludos,</p>
<p>El equipo de la tienda online</p>';

// ==================== P11: Shipping Settings ====================

MLI18n::gi()->{'formgroups_temu__shipping'} = 'Ajustes de env&iacute;o';

MLI18n::gi()->add('temu_config_prepare__field__upload.costtemplateid', array(
    'label' => 'Plantilla de gastos de env&iacute;o',
    'help' => 'Selecciona la plantilla de gastos de env&iacute;o que se utilizar&aacute; para las subidas de productos. Las plantillas se gestionan en tu Seller Center de Temu.',
));

MLI18n::gi()->add('temu_config_prepare__field__upload.shipmentlimitday', array(
    'label' => 'Plazo de env&iacute;o (d&iacute;as)',
    'help' => 'N&uacute;mero m&aacute;ximo de d&iacute;as entre la realizaci&oacute;n del pedido y el env&iacute;o. 0 = mismo d&iacute;a, 1 = d&iacute;a siguiente, 2 = dentro de 2 d&iacute;as.',
));

MLI18n::gi()->{'temu_config_upload_shipmentlimitday_0'} = 'Mismo d&iacute;a (0 d&iacute;as)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_1'} = 'D&iacute;a siguiente (1 d&iacute;a)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_2'} = 'Dentro de 2 d&iacute;as';

MLI18n::gi()->add('temu_config_priceandstock__field__price.alignvariants', array(
    'label' => 'Igualar los precios de las variantes de un color',
    'help' => 'En ropa, Temu exige que todas las tallas de un color tengan el mismo precio; de lo contrario, Temu rechaza la subida (error 150010086). Este ajuste da un &uacute;nico precio en Temu a todas las tallas de un color. Los precios de su tienda no cambian.<br><br><b>Desactivado</b>: cada talla mantiene su propio precio.<br><b>Precio m&aacute;s alto del color</b>: todas las tallas reciben el precio m&aacute;s alto de su color. Las tallas m&aacute;s baratas se encarecen, posiblemente por encima de un PVP asignado o del precio sugerido por Temu.<br><b>Precio m&aacute;s bajo del color</b>: todas las tallas reciben el precio m&aacute;s bajo de su color. Las tallas m&aacute;s caras se abaratan, lo que reduce su margen.<br>Ejemplo: rojo S 80 &euro;, M 85 &euro;, L 95 &euro; &rarr; m&aacute;s alto: 95 &euro; para las tres; m&aacute;s bajo: 80 &euro; para las tres.<br><br>Solo se ven afectados los productos preparados en una categor&iacute;a de ropa; prepare todas las variantes de un producto en la misma categor&iacute;a. El precio m&aacute;s alto o m&aacute;s bajo se toma de las tallas del color que est&aacute;n en Temu o se est&aacute;n subiendo.<br><br>Los precios se igualan en la subida y en la sincronizaci&oacute;n de precios, por lo que activar o cambiar este ajuste actualiza sus ofertas en Temu en la pr&oacute;xima sincronizaci&oacute;n de precios.',
));

MLI18n::gi()->{'temu_config_price_alignvariants_disabled'} = 'Desactivado';
MLI18n::gi()->{'temu_config_price_alignvariants_highest'} = 'Precio m&aacute;s alto del color';
MLI18n::gi()->{'temu_config_price_alignvariants_lowest'} = 'Precio m&aacute;s bajo del color';

MLI18n::gi()->{'temu_pricealign_badge'} = 'Precio del color {#price#} ({#mode#})';
MLI18n::gi()->{'temu_pricealign_mode_highest'} = 'el m&aacute;s alto del color';
MLI18n::gi()->{'temu_pricealign_mode_lowest'} = 'el m&aacute;s bajo del color';
MLI18n::gi()->{'temu_pricealign_checkin_marker'} = 'Precio del color ({#mode#}): esta talla se sube con el mismo precio que las dem&aacute;s tallas de su color.';
MLI18n::gi()->{'temu_pricealign_upload_mixed_categories'} = 'Los precios por color del producto {#product#} no se han igualado: sus variantes est&aacute;n preparadas en parte en categor&iacute;as de ropa y en parte en otras categor&iacute;as. Prepare todo el producto en una sola categor&iacute;a.';

MLI18n::gi()->{'formfields__importactive__hint'} = '';

// Shipping Label Status (Order Details) — FEAT-019-P05
MLI18n::gi()->{'ShippingLabel'} = 'Etiqueta de env&iacute;o';
MLI18n::gi()->{'temu_order_label_pending'} = 'Esperando a Temu...';
MLI18n::gi()->{'temu_order_label_creating'} = 'Generando...';
MLI18n::gi()->{'temu_order_label_ready'} = 'Preparando descarga...';
MLI18n::gi()->{'temu_order_label_cached'} = 'Descargar etiqueta de env&iacute;o';
MLI18n::gi()->{'temu_order_label_error'} = 'Error';

// Mandatory fulfillment configuration for order status sync
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_CARRIER_REQUIRED = 'La sincronización del estado de los pedidos está activa: seleccione un transportista (obligatorio en todos los modos de envío). Sin transportista no se pueden transmitir confirmaciones de envío a Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_REQUIRED = 'La sincronización del estado de los pedidos está activa: seleccione un almacén. Sin almacén no se pueden transmitir confirmaciones de envío a Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_UNAVAILABLE = 'No se ha podido cargar la lista de almacenes de Temu, por lo que no hay nada que seleccionar. Compruebe la conexión con su cuenta de Temu y vuelva a cargar la página. Mientras no haya un almacén seleccionado, no se transmiten confirmaciones de envío a Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_NONE_IN_ACCOUNT = 'Esta cuenta de Temu no tiene ningún almacén. Cree uno primero en el Temu Seller Center; después podrá seleccionarlo aquí. Mientras no haya un almacén seleccionado, no se transmiten confirmaciones de envío a Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_LOGISTICSTYPE_REQUIRED = 'La sincronización del estado de los pedidos está activa con Buy Shipping: seleccione un tipo de logística. Sin él no se pueden transmitir confirmaciones de envío a Temu.';
