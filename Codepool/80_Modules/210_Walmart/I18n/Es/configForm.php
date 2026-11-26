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

MLI18n::gi()->walmart_config_account_title = 'Cuenta';
MLI18n::gi()->add('walmart_config_account', array(
    'field' => array(
        'oauth.token' => array('label' => 'Conexión con Walmart'),
        'lang' => array('label' => 'Idioma'),
    ),
), false);
MLI18n::gi()->walmart_config_prepare_title = 'Preparar';
MLI18n::gi()->walmart_config_pricestock_title = 'Precio y stock';
MLI18n::gi()->walmart_config_order_title = 'Pedidos';
// Config-tab field labels resolve from this namespace, not from formfields_walmart
// (a flat formfields key carries no ['label'], so the form falls through to here).
MLI18n::gi()->add('walmart_config_order', array(
    'field' => array(
        'orderstatus.open' => array(
            'label' => 'Estado de pedidos (tienda web)',
            'help' => '<p>El estado que recibe en su tienda un pedido de Walmart importado.</p><p>Walmart ya ha cobrado el pago, así que el pedido se puede enviar.</p><p>WooCommerce: un pedido pagado no puede quedarse en "Pendiente de pago" - un pedido importado con este estado recibe "Procesando".</p>',
        ),
        'orderimport.paymentmethod' => array(
            'label' => 'Forma de pago de los pedidos',
            'help' => '<p>La forma de pago que reciben en su tienda los pedidos de Walmart importados: una forma de pago de su tienda o un nombre propio (predeterminado: "Walmart").</p><p>Walmart ya ha cobrado el pago. La forma de pago aparece en las facturas y al editar el pedido más tarde en la tienda o en un ERP.</p>',
        ),
        'orderimport.shippingmethod' => array(
            'label' => 'Método de envío de los pedidos',
            'help' => '<p>El método de envío que reciben en su tienda los pedidos de Walmart importados: un método de envío de su tienda o un nombre propio (predeterminado: "Walmart").</p><p>Aparece en las facturas y albaranes y al editar el pedido más tarde en la tienda o en un ERP. El transportista que se comunica a Walmart se define en "Transportista" de la sincronización del estado del pedido.</p>',
        ),
        'orderimport.walmartpromotionsdiscount' => array(
            'label' => 'Promoci&oacute;n de Walmart',
            'help' => '<p>Si un producto se vende en Walmart con un descuento - un cup&oacute;n financiado por Walmart o un descuento que usted mismo financia (descuento del vendedor) -, magnalister lo tiene en cuenta durante la importaci&oacute;n del pedido:</p>
                <p>Durante este proceso, el descuento de Walmart y el descuento del vendedor se registran como posiciones de producto independientes en el pedido de la tienda online.</p>
                <p>Para ello, magnalister crea la posici&oacute;n de pedido con el n&uacute;mero de art&iacute;culo (SKU) predefinido que se indica aqu&iacute; en el campo de entrada de la derecha. De forma predeterminada, hemos definido las siguientes SKU:</p>
                <ul>
                    <li>Descuento de Walmart: "__WALMART_COUPON__"</li>
                    <li>Descuento del vendedor: "__WALMART_DISCOUNT__"</li>
                </ul>
                <p>Puede sobrescribir estas SKU en cualquier momento e introducir sus propias denominaciones.</p>
                <p><strong>Nota importante</strong>: Al asignar sus propias SKU, aseg&uacute;rese de que no sean id&eacute;nticas a las SKU de productos existentes de la tienda, ya que de lo contrario se reducir&aacute; involuntariamente el stock de esos productos al importar pedidos con una promoci&oacute;n.</p>',
        ),
        'orderimport.walmartpromotionsdiscount.walmart_sku' => array(
            'label' => 'N&uacute;mero de art&iacute;culo del descuento de Walmart',
        ),
        'orderimport.walmartpromotionsdiscount.seller_sku' => array(
            'label' => 'N&uacute;mero de art&iacute;culo del descuento del vendedor',
        ),
    ),
), false);

// Price & Stock tab: the shared price fields (formgroups__genericprice) read these per-module
// keys - Otto and Temu define their own. Without them the tab showed "MLI18n: missing value"
// for the price row and another marketplace's name in the decimal-amount help.
MLI18n::gi()->{'formfields__price__label'} = 'Precio';
MLI18n::gi()->{'formfields__price__help'} = 'Introduce un porcentaje o una constante definida de adición o reducción al precio. Puedes introducir una reducción añadiendo un menos delante del valor.';
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = 'Lugar decimal';
MLI18n::gi()->{'formfields__price.signal__hint'} = 'Lugar decimal';
MLI18n::gi()->{'formfields__price.signal__help'} = 'Este campo de texto se toma como decimal en su precio cuando envía los datos a Walmart.<br/><br/><strong>Ejemplo:</strong><br/>Valor en el campo de texto: 99<br/>Origen del precio: 5,58<br/>Resultado final: 5,99<br/><br/>Esta función es especialmente útil para aumentos/disminuciones porcentuales de precios.<br/>Deje el campo vacío si no desea calcular un decimal.<br/>El formato de entrada es un número entero con un máximo de 2 dígitos.';
