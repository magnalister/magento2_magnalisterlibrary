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
        'label' => 'VAT',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Language',
        'hint' => ''
    ),
    'imagesize' => array(
        'label' => 'Image Size',
        'hint' => ''
    ),
    'provider' => array(
        'label' => 'Provider'
    ),
    'prepare_title' => array(
        'label' => 'Title',
        'hint' => '',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use the latest from the web shop',
            ),
        )
    ),
    'prepare_description' => array(
        'label' => 'Description<span class="bull">•</span>',
        'hint' => 'Detailed and informative description of the product with its specifications and properties. Offer details, shipping or shop information such as prices, delivery conditions, etc. are not allowed. Please note that there is only one product detail page per product that is shared by all sellers who offer this product. Do not add hyperlinks, images, or videos.<br><br>May contain HTML elements<br><br>A maximum of 2,000 characters',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use the latest from the web shop',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Product images<span class="bull">•</span>',
        'hint' => 'A minimum of 1 product image',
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
    'shippingtype' => array(
        'label' => 'Shipping type',
        'help' => 'Enter which shipping type. Available values PARCEL and FORWARDER',
    ),
    'freightforwarding' => array(
        'label' => 'Freight forwarding delivery',
        'hint' => 'Specify whether your product is shipped via freight forwarding.',
    ),
    'orderstatus.open' => array(
        'label' => 'Order Status (Webshop)',
        'help' => '
            <p>The status that an imported Temu order should automatically receive in your shop.</p>
            <p>magnalister only imports paid Temu orders that are ready to ship and can be dispatched without risk.</p>
        ',
    ),
    'orderimport.blacklisting' => array(
        'label' => 'Suppress Customer Emails',
        'help' => 'Enable to prevent your shop from sending order confirmation and shipping notification emails to Temu customers. Recommended to avoid duplicate notifications since Temu handles all customer communication.',
    ),
    'orderstatus.temu.warehouseid' => array(
        'label' => 'Warehouse ID',
        'help' => 'Select the Temu warehouse to use for shipment confirmations. This warehouse ID will be sent with every shipment confirmation to Temu.',
    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Payment Status (Webshop)',
        'help' => '<p>Temu does not provide a payment status for imported orders.</p>
            <p>Please choose here the Web Shop payment status to be stored in the order details for imported Temu orders.</p>
            <p>This setting is important for bills and shipping notes, the subsequent processing of the order inside the shop, and for some ERPs.</p>'
    ),
    'orderstatus.canceled' => array(
        'label' => 'Order cancelled due to out of stock with',
        'help' => '
                <h3>⚠️ Important Notes on Temu Cancellations: </h3>
                <p><strong>Supported Reasons:</strong> Magnalister currently only supports "Out of Stock" cancellations. To cancel an order due to Fraud or Wrong Address, please process it directly in your Temu Seller Center, as Temu requires you to upload evidence.</p>
                <p><strong>"Out of Stock" Prerequisite:</strong> Before canceling an "Out of Stock" order here, Temu requires that the item be removed from your active sales list. We plan to automate this in a future update, but for now, please manually remove the product from your Temu sales list first before clicking cancel. </p>      '
    ),
    'orderstatus.cancelreason' => array(
        'label' => 'Cancel order - Reason',
        'help' => 'To cancel an order on Temu a reason must be given',
    ),
    'orderstatus.shipping' => array(
        'label' => 'Confirm Shipping with',
        'help' => 'Here you set the shop status which will set the {#setting:currentMarketplaceName#} order status to "shipped order".'
    ),
    'orderstatus.standardshipping' => array(
        'label' => 'Carrier',
        'hint' => 'Temu only allows certain carriers. Please make sure to provide valid data only.'
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Forwarding Carrier Option',
        'hint' => 'Temu only allows certain carriers. Please make sure to provide valid data only.'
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
    'orderstatus.carrier' => array(
        'label' => 'Carrier',
        'help' => 'Pre-selected freight forwarder confirming shipment to Temu.',
    ),
    'customfield.carrier' => array(
        'label' => 'Carrier'
    ),
    'return.carrier' => array(
        'label' => 'Return Carrier Option',
        'hint' => 'Temu only allows certain carriers. Please make sure to provide valid data only.'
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
    'orderstatus.return' => array(
        'label' => 'Confirm return with',
    ),
));

MLI18n::gi()->add('temu_prepare_form', array(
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
