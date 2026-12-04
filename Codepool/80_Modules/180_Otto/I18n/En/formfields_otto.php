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
 * (c) 2010 - 2020 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLI18n::gi()->add('formfields_otto', array(
    'vat' => array(
        'label' => 'VAT',
        'hint' => ''
    ),
    'vat.taxclass' => array(
        'label' => 'Shop Tax Class',
        'hint' => ''
    ),
    'vat.ottocode' => array(
        'label' => 'Otto VAT Code',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Language',
        'hint' => ''
    ),
    'prepare.descriptionsource' => array(
        'label' => 'Description from field',
        'help' => 'Select a field of your shop (e.g. a metafield, a property or a custom field) whose value is transferred to OTTO as the item description. For variants the variant is read first, then the main item. If the field is empty or nothing is selected, the shop\'s item description is used.<br /><br />The description is sent when items are uploaded, not with the price and stock synchronisation. Upload items that are already listed again.<br /><br />A description you saved yourself in the preparation takes precedence. In that case select the items in the prepare list and run "Reset Item description".',
    ),
    'imagesize' => array(
        'label' => 'Image Size',
        'hint' => ''
    ),
    'shippingprofile' => array(
        'label' => 'Shipping Profile',
    ),
    'delivery' => array(
        'label' => 'Delivery',
        'hint' =>'If "Adopt from shipping profile" is selected, the default processing time from the shipping profile is used. Otherwise, it is overridden and remains unchanged even if the shipping profile is modified. The processing time indicates how long the merchant needs to prepare an order for shipment.<br><br>
                    Note: The processing time is specified in "business days." It describes the time from order approval to handover to the shipping provider. A "1" counts as same-day shipping (0 days) if processed before the cut-off time.'
    ),
//    'deliverytype' => array(
//        'label' => 'Delivery type'
//    ),
//    'deliverytime' => array(
//        'label' => 'Delivery time in days'
//    ),
    'provider' => array(
        'label' => 'Provider'
    ),
    'prepare_title' => array(
        'label' => 'Title',
        'hint' => '',
    ),
    'prepare_description' => array(
        'label' => 'Description<span class="bull">•</span>',
        'hint' => 'Detailed and informative description of the product with its specifications and properties. Offer details, shipping or shop information such as prices, delivery conditions, etc. are not allowed. Please note that there is only one product detail page per product that is shared by all sellers who offer this product. Do not add hyperlinks, images, or videos.<br><br>May contain HTML elements<br><br>A maximum of 2000 characters',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use the latest from the web shop',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Product images<span class="bull">•</span>',
        'hint' => 'A minimum of 1 product images',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use the latest from the web shop',
            ),
        )
    ),
    'prepare_mainimage' => array(
        'label' => 'Product Main Image<span class="bull">•</span>',
        'help' => '<p>Select the image associated with your shop product to be used as the primary image for OTTO.</p>
<p>Providing a main product image is mandatory for OTTO and must be submitted with a white background and no surrounding elements.</p>
<p>If you choose the "Always use the latest from the web shop" option, the first image linked to your shop product will automatically be sent to OTTO.</p>
<p>Please note, for any products already uploaded to OTTO, you\'ll need to re-upload them through magnalister to apply changes to the main product image.</p>',
        'hint' => '',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use the latest from the web shop',
            ),
        )
    ),
    'processingtime' => array(
        'label' => 'Processing time in working days',
        'hint' => 'Enter here how many working days you need to process the order (from the receipt of the order to the dispatch of the goods).',
    ),
    'freightforwarding' => array(
        'label' => 'Lieferung per Spedition',
        'hint' => 'Geben Sie an, ob Ihr Produkt per Spedition versendet wird.',
    ),
    'orderstatus.open' => array(
        'label' => 'Processable Order Status (Webshop)',
        'help' => '
            <p>The OTTO Market order status „processable" means that the Buyer has already paid for the items. It can therefore be shipped without risk.</p>
            <p>Select the corresponding shop order status that an imported OTTO Market order with the status „processable" should receive.</p>
        ',
    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Payment Status (Webshop)',
        'help' => '<p>OTTO Market does not assign any shipping method to imported orders.</p>
            <p>Please choose here the available Web Shop shipping methods. The contents of the drop-down menu can be assigned in Shopware > Settings > Shipping Costs.</p>
            <p>This setting is important for bills and shipping notes, the subsequent processing of the order inside the shop, and for some ERPs.</p>'
    ),
    'orderstatus.canceled' => array(
        'label' => 'Confirm Canceled with',
        'help' => '
            Here you set the shop status which will set the {#setting:currentMarketplaceName#} order status to „cancel order“. <br/><br/>
            Note: partial cancellation is not possible in this setting. The whole order will be cancelled with this function und credited tot he customer
        '
    ),
    'orderstatus.shipping' => array(
        'label' => 'Confirm Shipping with',
        'help' => 'Here you set the shop status which will set the {#setting:currentMarketplaceName#} order status to „shipped order“.'
    ),
    'paymentmethods' => array(
        'label' => 'Payment Methods',
        'help' => 'Payment method that will apply to all orders imported from OTTO Market. Standard: "OTTO Market"<br><br>
            This setting is necessary for the invoice and shipping notice, and for editing orders later in the Shop or via ERP.'
    ),
    'shippingservice' => array(
        'label' => 'Shipping Service',
        'help' => 'Shipping methods that will be assigned to all OTTO Market orders. Standard: "Marketplace"<br><br>
            This setting is necessary for the invoice and shipping notice, and for editing orders later in the Shop or via ERP.'
    ),
    'orderstatus.standardshipping' => array(
        'label' => 'Send Carrier Option',
        'hint' => 'OTTO Market only allows certain carriers. Please make sure to provide valid data only.'
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Forwarding Carrier Option',
        'hint' => 'OTTO Market only allows certain carriers. Please make sure to provide valid data only.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress' => array(
        'label' => 'Confirm Shipping and \'From\' Address',
        'help' => 'Confirm Shipping status and the warehouse or location from which the shipment will be picked up for final delivery.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.city' => array(
        'label' => 'City'
    ),
    'orderstatus.shippedaddress.code' => array(
        'label' => 'Country Code'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.zip' => array(
        'label' => 'ZIP Code'
    ),
    'orderstatus.shippedaddress.status' => array(
        'label' => 'Order Status'
    ),
    'orderstatus.shippedaddress.returnwarehouse' => array(
        'label' => 'Return warehouse',
        'firstoption' => 'As in the "Return warehouse" field'
    ),
    'orderstatus.carrier' => array(
        'label' => 'Carrier',
        'help' => 'Pre-selected freight forwarder confirming shipment to OTTO.',
    ),
    'customfield.carrier' => array(
        'label' => 'Carrier'
    ),
    'return.carrier' => array(
        'label' => 'Return Carrier Option',
        'hint' => 'OTTO Market only allows certain carriers. Please make sure to provide valid data only.'
    ),
    'return.trackingkey' => array(
        'label' => 'Return Tracking Key Option',
    ),
    'trackingkey' => array(
        'label' => 'Send Tracking Key Option',
    ),
    'customfield.trackingnumber' => array(
        'label' => 'Tracking number'
    ),
));

MLI18n::gi()->add('otto_prepare_form', array(
    'field' => array(
        'variationgroups' => array(
            'label' => 'Marketplace-Category<span class="bull">•</span>',
            'hint' => '',
        ),
        'variationgroups.value' => array(
            'label' => 'Marketplace-Category:',
        ),
    ),
), false);

MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__firstoption'} = 'OTTO default return warehouse is used';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__pleaseselect'} = 'Please select a return warehouse';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__label'} = 'Return warehouse';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__notloaded'} = 'Return warehouses could not be loaded';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__savedvalue'} = 'Saved return warehouse (list could not be loaded)';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__unknown'} = 'Selected return warehouse no longer exists at OTTO – please choose again';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__multiplewarning'} = 'OTTO: You have more than one return warehouse or return carrier. Please choose in the "Return warehouse" field which one magnalister sends when confirming a shipment. Without a choice, OTTO rejects shipment confirmations.';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__unknownwarning'} = 'OTTO: The selected return warehouse no longer exists at OTTO. Please choose a new one in the "Return warehouse" field, otherwise OTTO may reject shipment confirmations.';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__help'} = '<p>The OTTO return warehouse magnalister sends when a shipment is confirmed. Return warehouses are created and managed in the OTTO partner portal (portal.otto.market). OTTO requires this once you have more than one return warehouse or more than one return carrier. You can choose a different return warehouse per ship-from location under "Confirm Shipping and \'From\' Address"; this field applies to all others.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetextfield_shopware'} = 'OTTO return warehouse';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetextfield_shopware6'} = 'Return warehouse (tab "magnalister" of the order)';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetexthelp'} = '<p><b>magnalister adds a field:</b> magnalister adds the field <b>"{#FieldName#}"</b> to the order details.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetexthelp_neworders'} = '<p>With Shopify and WooCommerce only orders imported from now on get the field.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__shopfieldhelp'} = '<p><b>Additional fields:</b> magnalister reads the return warehouse per order from the selected field of the order in your shop.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__orderfieldhelp'} = '<p>Enter in the field of the order which return warehouse is sent to OTTO – before the order is set to "Shipped":</p><ul><li>the name of the return carrier, e.g. <b>DHL</b> or <b>GLS</b> (only works if exactly one return warehouse at OTTO uses this carrier), or</li><li>the OTTO id of the return warehouse (returnAddressCarrierId).</li></ul><p>If the field is empty, OTTO uses its default return warehouse. A value magnalister cannot match to a return warehouse shows up in the error log; the shipping confirmation is then sent without a return warehouse.</p><p>If a ship-from location under "Confirm Shipping and \'From\' Address" has its own return warehouse, that warehouse is used for this location. The field in the order is then not read.</p>';
MLI18n::gi()->{'otto_syncorderstatus_errorlog_returnwarehouse_unknown'} = 'OTTO shipping confirmation: The return warehouse "{#Value#}" from the field of the order does not exist at OTTO. Please enter the OTTO id or the name of the return carrier (e.g. DHL). The shipping confirmation was sent without a return warehouse (OTTO default return warehouse).';
MLI18n::gi()->{'otto_syncorderstatus_errorlog_returnwarehouse_ambiguous'} = 'OTTO shipping confirmation: OTTO has more than one return warehouse for the carrier "{#Value#}" from the field of the order. Please enter the OTTO id of the return warehouse. The shipping confirmation was sent without a return warehouse (OTTO default return warehouse).';
MLI18n::gi()->{'otto_syncorderstatus_errorlog_returnwarehouse_notloaded'} = 'OTTO shipping confirmation: The return warehouses could not be loaded from OTTO. The value "{#Value#}" from the field of the order could therefore not be matched to a return warehouse. The shipping confirmation was sent without a return warehouse (OTTO default return warehouse).';
