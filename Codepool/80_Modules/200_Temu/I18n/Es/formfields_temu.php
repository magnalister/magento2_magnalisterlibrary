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

MLI18n::gi()->add('formfields_temu', array(
    'vat' => array(
        'label' => 'Impuestos',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Idioma',
        'hint' => ''
    ),
    'imagesize' => array(
        'label' => 'Tama&ntilde;o de la imagen',
        'hint' => ''
    ),
    'provider' => array(
        'label' => 'Proveedor'
    ),
    'prepare_title' => array(
        'label' => 'T&iacute;tulo',
        'hint' => '',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Utilice siempre la &uacute;ltima versi&oacute;n de la tienda web',
            ),
        )
    ),
    'prepare_description' => array(
        'label' => 'Descripci&oacute;n<span class="bull">•</span>',
        'hint' => 'Descripci&oacute;n detallada e informativa del producto con sus especificaciones y propiedades. No se permiten detalles de la oferta, informaci&oacute;n de env&iacute;o o de la tienda como precios, condiciones de entrega, etc. Tenga en cuenta que solo hay una p&aacute;gina de detalles del producto por producto, compartida por todos los vendedores que ofrecen este producto. No a&ntilde;ada hiperv&iacute;nculos, im&aacute;genes ni v&iacute;deos.<br><br>Puede contener elementos HTML<br><br>M&aacute;ximo 2.000 caracteres',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Utilice siempre la &uacute;ltima versi&oacute;n de la tienda web',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Im&aacute;genes de productos<span class="bull">•</span>',
        'hint' => 'Se requiere un m&iacute;nimo de 1 imagen de producto',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Utilice siempre la &uacute;ltima versi&oacute;n de la tienda web',
            ),
        )
    ),
    'processingtime' => array(
        'label' => 'Tiempo de procesamiento en d&iacute;as laborables',
        'hint' => 'Indique aqu&iacute; cu&aacute;ntos d&iacute;as laborables necesita para procesar el pedido (desde la recepci&oacute;n del pedido hasta el env&iacute;o de la mercanc&iacute;a).',
    ),
    'shippingtype' => array(
        'label' => 'Tipo de env&iacute;o',
        'help' => 'Indique el tipo de env&iacute;o. Valores disponibles: PARCEL y FORWARDER',
    ),
    'freightforwarding' => array(
        'label' => 'Entrega por transportista',
        'hint' => 'Especifique si su producto se env&iacute;a a trav&eacute;s de un transportista de carga.',
    ),
    'orderstatus.open' => array(
        'label' => 'Estado de pedidos (tienda web)',
        'help' => '
            <p>El estado que un pedido de Temu importado debe recibir autom&aacute;ticamente en su tienda.</p>
            <p>magnalister solo importa pedidos de Temu pagados y listos para enviar, que pueden expedirse sin riesgo.</p>
        ',
    ),
    'orderimport.blacklisting' => array(
        'label' => 'Suprimir correos electr&oacute;nicos de clientes',
        'help' => 'Active esta opci&oacute;n para evitar que su tienda env&iacute;e correos electr&oacute;nicos de confirmaci&oacute;n de pedido y notificaci&oacute;n de env&iacute;o a los clientes de Temu. Se recomienda para evitar notificaciones duplicadas, ya que Temu gestiona toda la comunicaci&oacute;n con el cliente.',
    ),
    'orderstatus.temu.warehouseid' => array(
        'label' => 'ID del almac&eacute;n',
        'help' => 'Seleccione el almac&eacute;n de Temu que se utilizar&aacute; para las confirmaciones de env&iacute;o. Este ID de almac&eacute;n se enviar&aacute; con cada confirmaci&oacute;n de env&iacute;o a Temu.',
    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Estado del pago (tienda web)',
        'help' => '<p>Temu no transmite ning&uacute;n estado de pago para los pedidos importados.</p>
            <p>Seleccione aqu&iacute; el estado de pago de la tienda web que se debe almacenar en los detalles del pedido para los pedidos de Temu importados.</p>
            <p>Esta configuraci&oacute;n es importante para las facturas y los albaranes, el procesamiento posterior del pedido dentro de la tienda y para algunos ERP.</p>'
    ),
    'orderstatus.canceled' => array(
        'label' => 'Pedido cancelado por falta de stock con',
        'help' => '
                <h3>&#9888;&#65039; Notas importantes sobre las cancelaciones en Temu: </h3>
                <p><strong>Motivos admitidos:</strong> Magnalister actualmente solo admite cancelaciones por &laquo;Falta de stock&raquo;. Para cancelar un pedido por fraude o direcci&oacute;n incorrecta, proc&eacute;selo directamente en su Temu Seller Center, ya que Temu requiere que cargue evidencias.</p>
                <p><strong>Requisito previo para &laquo;Falta de stock&raquo;:</strong> Antes de cancelar aqu&iacute; un pedido por &laquo;Falta de stock&raquo;, Temu exige que el art&iacute;culo sea retirado de su lista de ventas activa. Tenemos previsto automatizar esto en una actualizaci&oacute;n futura, pero por ahora retire manualmente el producto de su lista de ventas de Temu antes de hacer clic en cancelar.</p>      '
    ),
    'orderstatus.cancelreason' => array(
        'label' => 'Cancelar pedido - Motivo',
        'help' => 'Para cancelar un pedido en Temu es necesario indicar un motivo',
    ),
    'orderstatus.shipping' => array(
        'label' => 'Confirmar env&iacute;o con',
        'help' => 'Aqu&iacute; se establece el estado de la tienda que cambiar&aacute; el estado del pedido de {#setting:currentMarketplaceName#} a &laquo;pedido enviado&raquo;.'
    ),
    'orderstatus.standardshipping' => array(
        'label' => 'Proveedor de servicios de env&iacute;o',
        'hint' => 'Temu solo permite determinados proveedores de env&iacute;o. Aseg&uacute;rese de proporcionar &uacute;nicamente datos v&aacute;lidos.'
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Opci&oacute;n de transportista de env&iacute;o',
        'hint' => 'Temu solo permite determinados proveedores de env&iacute;o. Aseg&uacute;rese de proporcionar &uacute;nicamente datos v&aacute;lidos.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress' => array(
        'label' => 'Confirmar env&iacute;o y direcci&oacute;n de origen',
        'help' => 'Confirme el estado del env&iacute;o y el almac&eacute;n o la ubicaci&oacute;n desde la que se recoger&aacute; el env&iacute;o para su entrega final.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.city' => array(
        'label' => 'Ciudad'
    ),
    'orderstatus.shippedaddress.code' => array(
        'label' => 'Pa&iacute;s'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.zip' => array(
        'label' => 'C&oacute;digo postal'
    ),
    'orderstatus.shippedaddress.status' => array(
        'label' => 'Estado del pedido'
    ),
    'orderstatus.carrier' => array(
        'label' => 'Proveedor de servicios de env&iacute;o',
        'help' => 'Transportista preseleccionado para confirmar el env&iacute;o a Temu.',
    ),
    'customfield.carrier' => array(
        'label' => 'Proveedor de servicios de env&iacute;o'
    ),
    'return.carrier' => array(
        'label' => 'Opci&oacute;n de transportista de devoluciones',
        'hint' => 'Temu solo permite determinados proveedores de env&iacute;o. Aseg&uacute;rese de proporcionar &uacute;nicamente datos v&aacute;lidos.'
    ),
    'return.trackingkey' => array(
        'label' => 'Opci&oacute;n de clave de seguimiento de devoluciones',
    ),
    'trackingkey' => array(
        'label' => 'Opci&oacute;n de enviar clave de seguimiento',
    ),
    'customfield.trackingnumber' => array(
        'label' => 'N&uacute;mero de seguimiento'
    ),
    'orderstatus.return' => array(
        'label' => 'Confirmar devoluci&oacute;n con',
    ),
));

MLI18n::gi()->add('temu_prepare_form', array(
    'field' => array(
        'variationgroups' => array(
            'label' => 'Categor&iacute;a del marketplace<span class="bull">•</span>',
            'hint' => '',
        ),
        'variationgroups.value' => array(
            'label' => 'Categor&iacute;a del marketplace:',
        ),
    ),
), false);
