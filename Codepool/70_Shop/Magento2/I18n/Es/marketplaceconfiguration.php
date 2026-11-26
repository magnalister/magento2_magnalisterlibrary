<?php

MLI18n::gi()->{'form_config_orderimport_exchangerate_update_help'} = '<strong>Básicamente:</strong>
<p>
Si la moneda predeterminada de la tienda web difiere de la moneda del mercado, magnalister calcula la importación de pedidos y la carga de artículos utilizando el tipo de moneda almacenado en la tienda web.
Al importar los pedidos, magnalister guarda las divisas y los importes 1:1 de la misma forma que lo hace la tienda web al recibir los pedidos.
</p>

<strong>Atención:</strong>
<p>
Al activar esta función aquí, el tipo de cambio almacenado en la tienda web se actualiza con el servicio de importación que está activado en Magento en "Sistema" > "Gestionar divisas".
<u>Así también se mostrarán los precios en su tienda web a la venta con el tipo de cambio actualizado:</u>
</p>
<p>
Las siguientes funciones activan la actualización
<ul>
<li>Importación de pedidos</li>
<li>Preparación de artículos</li>
<li>Carga de artículos</li>
<li>Sincronización de existencias/precios</li>
</ul>
</p>
<p>
Si el tipo de moneda de un marketplace no se ha creado en la configuración de moneda de la tienda web, magnalister emite un mensaje de error.
</p>';
MLI18n::gi()->{'form_config_orderimport_exchangerate_update_alert'} = '<strong>Atención:</strong>
<p>
Al activar, el tipo de cambio almacenado en la tienda web se actualiza con el servicio de importación, que se activa en Magento en "Sistema" > "Gestionar divisas".
<u>Así también se mostrarán los precios en su tienda web con el tipo de cambio actualizado para la venta:</u
</p>
<p>
Las siguientes funciones activan la actualización
<ul>
<li>Importación de pedidos</li>
<li>Preparación de artículos</li>
<li>Carga de artículos</li>
<li>Sincronización de existencias/precios</li>
</ul>
</p>
';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_label'} = 'Clase de impuesto para productos fuera de la tienda';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_help'} = 'Seleccione la clase de impuesto que se utilizará para los productos que no se encuentren en la tienda. Esta configuración funciona con los datos de dirección de envío y facturación del pedido, permitiendo que Magento calcule el impuesto según el país de destino utilizando su funcionalidad de cálculo de impuestos incorporada. Las clases de impuestos de productos en Magento se pueden encontrar y definir aquí: <br/>
Stores > Impuestos > Reglas de impuestos';
MLI18n::gi()->{'formfields__mwst.fallback__label'} = 'IVA de respaldo en artículos fuera de la tienda';
MLI18n::gi()->{'formfields__mwst.fallback__hint'} = 'El tipo de IVA de respaldo (en %) que se aplicará a los artículos fuera de la tienda en las importaciones de pedidos, si el IVA no se puede calcular en función de la dirección de envío, la dirección de facturación y la clase de impuesto del producto.';
MLI18n::gi()->{'formfields__mwst.fallback__help'} = '
        Este tipo de IVA de respaldo se utiliza para artículos fuera de la tienda en las importaciones de pedidos si no se puede determinar el IVA utilizando la dirección de envío, la dirección de facturación y la clase de impuesto del producto.<br />
        <br />
        Si no es posible calcular el IVA porque el artículo no se encuentra en la tienda web o faltan los datos fiscales necesarios, magnalister aplicará la tasa de respaldo especificada aquí.<br />
        <br />
        Esto garantiza que siempre se aplique una tasa de impuesto, incluso cuando los marketplaces no proporcionan suficientes detalles de IVA durante la importación de pedidos.
    ';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_empty_value'} = 'Usar siempre el valor de respaldo';