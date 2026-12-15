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

MLI18n::gi()->temu_config_account_title = 'Access Data';
MLI18n::gi()->add('temu_config_account', array(
    'legend' => array(
        'account' => 'Access Data',
        'tabident' => 'Tab',
    ),
    'field' => array(
        'tabident' => array(
            'label' => '{#i18n:ML_LABEL_TAB_IDENT#}',
            'help' => '{#i18n:ML_TEXT_TAB_IDENT#}'
        ),
        'oauth.token' => array(
            'label' => 'Temu Access',
            'help' => '
                <p>Click the button to connect your Temu seller account with magnalister.</p>
                <p>You will be redirected to the Temu Seller Central where you can authorize magnalister to access your seller account.</p>
                <strong>Important:</strong>
                <ul>
                    <li>Select your region/country before connecting - this determines the API endpoint and currency</li>
                    <li>You must be registered as a Temu seller before connecting</li>
                    <li>Authorization is valid for one year and will be automatically refreshed</li>
                </ul>
                <p><strong>Connection Status:</strong></p>
                <ul>
                    <li><span style="color: green;">Green</span> = Successfully connected</li>
                    <li><span style="color: orange;">Orange</span> = Token expiring soon - please reconnect</li>
                    <li><span style="color: red;">Red</span> = Token expired - reconnection required</li>
                </ul>
            ',
        ),
    ),
), false);
MLI18n::gi()->add('temu_config_prepare__field__vat', array(
    'label' => 'VAT',
    'help' => 'You must have at least one VAT defined in the shop system',
    'hint' => '',
    'matching' => array(
        'titlesrc' => 'Shop Tax Classes',
        'titledst' => 'Temu Tax Codes',
    )
));
MLI18n::gi()->temu_config_account_prepare = 'Product Preparation';
MLI18n::gi()->add('temu_config_prepare', array(
    'legend' => array(
        'prepare' => 'Product Preparation',
        'pictures' => 'Image Settings',
        'shipping' => 'Shipping',
        'upload' => 'Product Upload',
    ),
    'field' => array(
        'freightforwarding' => array(
            'label' => 'Freight Forwarding Delivery',
            'help' => '',
        ),
        'processingtime' => array(
            'label' => 'Processing time',
            'help' => 'Enter here how many working days it takes from the time of the order by the customer until the package is received',
        ),
        'shippingtype' => array(
            'label' => 'Shipping type',
            'help' => 'Enter the shipping type. Available values PARCEL and FORWARDER',
        ),
    )
), false);

MLI18n::gi()->temu_config_account_sync = 'Price and Stock';
MLI18n::gi()->temu_config_account_orderimport = 'Orders';
MLI18n::gi()->temu_config_account_fulfillment = 'Fulfillment';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_title = 'Return Tracking Key';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group'} = 'Free text fields';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group_value'} = 'Match it to magnalister free text field on specific order';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_info = 'For Standard Shipping Service "Return Tracking Key" is a required field on Temu marketplace. Since shop system does not provide such fields as standard option we need to match it to a custom field.';

MLI18n::gi()->{'temu_config_carrier_option_group_marketplace_carrier'} = 'Select Marketplace Supported Carrier:';
MLI18n::gi()->{'temu_config_carrier_option_group_additional_option'} = 'Additional option:';
MLI18n::gi()->{'temu_config_carrier_option_matching_option'} = 'Match marketplace supported carrier with carriers defined in shop-system';
MLI18n::gi()->{'temu_config_carrier_matching_title_marketplace_carrier'} = 'Marketplace supported carriers';
MLI18n::gi()->{'temu_config_carrier_matching_title_shop_carrier'} = 'Carriers defined in the shop-system (shipping module)';

MLI18n::gi()->{'formgroups_legend_quantity'} = 'Stock';
MLI18n::gi()->{'formfields__price__label'} = 'Price';

// added labels because of warning on WooCommerce
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = '';

MLI18n::gi()->{'formfields__price__hint'} = '<span style="color: red">The shipping surcharge selected under "Product Preparation" is added to the price defined here</span>';
MLI18n::gi()->{'formfields__price__help'} = 'Enter a percentage or fixed price surcharge or discount. Discount with a minus sign in front.<br><br><span style="color: red">The shipping surcharge selected under "Product Preparation" is added to the price defined here</span>';
MLI18n::gi()->{'formfields__stocksync.tomarketplace__help'} = '
            Hint: Temu supports only "available" and "not available" for your offers.<br />
            <br />
            Stock shop > 0 = available on {#i18n:sModuleNameTemu#}<br />
            Stock shop < 1 = not available on {#i18n:sModuleNameTemu#}<br />
            <br />
            <br />
            Function:<br />
            Automatic synchronisation by CronJob (recommended)<br />
            <br />
            <br />
            The function "Automatic Synchronisation by CronJob" checks the shop stock every 4 hours*<br />
            <br />
            <br />
            By this procedure, the database values are checked for changes. The new data will be submitted, also when the changes had been set by an inventory management system.<br />
            <br />
            You can manually synchronise stock changes by clicking the assigned button in the magnalister header, next to the ant logo.<br />
            <br />
            Additionally, you can synchronise stock changes by setting up your own cronjob to the following shop link:<br />
            <i>{#setting:sSyncInventoryUrl#}</i><br />
            <br />
            Own cronjob calls exceeding a quarter of an hour will be blocked.<br />
            <br />
            <br />
            Hint: The config value "Configuration" → "Presets" ...<br />
            <br />
            → "Order limit for one day" and<br />
            → "Shop stock"<br />
            will be considered.
';

MLI18n::gi()->add('temu_config_order', array(
    'legend' => array(
        'orderimport' => 'Basic Order Settings',
        'mwst' => 'VAT',
        'orderstatusimport' => 'Order Status: Import (Marketplace to Shop)',
        'orderstatus' => 'Order Status: Synchronisation (Shop to Marketplace)',
        'paymentandshipping' => 'Payment and Shipping Service of the Orders',
    ),
    'field' => array(
        'importactive' => array(
            'label' => 'Activate Import',
        ),
        'orderimport.blacklisting' => array(
            'label' => 'Suppress Customer Emails',
            'help' => 'Enable to prevent your shop from sending order confirmation and shipping notification emails to Temu customers. Recommended to avoid duplicate notifications since Temu handles all customer communication.',
        ),
        'orderimport.temupromotionsdiscount' => array(
            'label' => 'Temu Promotion',
            'help' => '<p>In Temu Seller Center, you have the option to create promotions as Temu or seller discounts. If a product is sold on Temu with a corresponding discount, magnalister takes this into account during the order import:</p>
                <p>In the process, the Temu discount and seller discount are each stored as separate product items on the order in the online store as part of the order import.</p>
                <p>For this purpose, magnalister creates the order item with a predefined article number (SKU), which you can find in the right input field. By default we have predefined the following SKUs:</p>
                <ul>
                    <li>Temu discount: "__TEMU_DISCOUNT__"</li>
                    <li>Seller discount: "__SELLER_DISCOUNT__"</li>
                </ul>
                <p>You can overwrite these SKUs at any time and define your own labels.</p>
                <p><strong>Important note</strong>: When assigning your own SKUs, make sure that they are not identical to SKUs of existing store products, otherwise the stock on these products will be unintentionally reduced when importing orders for a promotion.</p>',
        ),
        'orderimport.temupromotionsdiscount.temu_sku' => array(
            'label' => 'Temu Discount Item number',
        ),
        'orderimport.temupromotionsdiscount.seller_sku' => array(
            'label' => 'Seller Discount Item number',
        ),
        'orderstatus.temu.usebuyshipping' => array(
            'label' => 'Use Buy Shipping when assigned by Temu',
            'help'  => 'Temu automatically assigns a fulfillment type to each order: <b>Buy Shipping</b> or <b>Self-Fulfilled</b>.<br><br>If this option is <b>checked</b>, magnalister processes each order according to the fulfillment type assigned by Temu. For Buy Shipping orders, Temu generates the shipping label using its negotiated carrier rates, which are usually <b>cheaper than purchasing the label yourself</b>. You can buy the label either inside magnalister via the <b>{#i18n:ML_Temu_Shippinglabel#}</b> tab, or directly in the Temu Seller Center. The label fee is billed to the seller\'s Temu account.<br><br>If this option is <b>not checked</b> (default), magnalister forces all orders to Self-Fulfillment, regardless of Temu\'s assignment. You must provide your own tracking number and carrier for every order, and you arrange (and pay for) shipping outside of Temu.',
        ),
        'orderstatus.temu.buyshipping.weight' => array(
            'label' => 'Default Package Weight',
            'help' => 'Default weight for Buy Shipping label purchase. Enter the weight value and select the unit.',
        ),
        'orderstatus.temu.buyshipping.weightunit' => array(
            'label' => 'Unit',
        ),
        'orderstatus.temu.buyshipping.weightamount' => array(
            'label' => 'Weight',
        ),
        'orderstatus.temu.buyshipping.dimensions' => array(
            'label' => 'Default Package Dimensions (L &times; W &times; H)',
            'help' => 'Default package dimensions (Length &times; Width &times; Height) for Buy Shipping label purchase.',
        ),
        'orderstatus.temu.buyshipping.length' => array(
            'label' => 'Length',
        ),
        'orderstatus.temu.buyshipping.width' => array(
            'label' => 'Width',
        ),
        'orderstatus.temu.buyshipping.height' => array(
            'label' => 'Height',
        ),
        'orderstatus.temu.buyshipping.dimensionunit' => array(
            'label' => 'Unit',
        ),
        'orderstatus.temu.buyshipping.shiplater' => array(
            'label' => 'Ship Later',
            'help' => 'When enabled, the shipping label is purchased but the package is not immediately marked as shipped. You must confirm the shipment separately. If not confirmed, Temu auto-confirms after 48 hours.',
        ),
        'orderstatus.temu.buyshipping.logisticstype' => array(
            'label' => 'Preferred Logistics Type',
            'help' => 'Select the preferred logistics service type for Buy Shipping orders.',
        ),
        'orderstatus.temu.warehouseid' => array(
            'label' => 'Warehouse ID',
            'help' => 'Select the Temu warehouse to use for shipment confirmations. This warehouse ID will be sent with every shipment confirmation to Temu.',
        ),
    )
));

MLI18n::gi()->{'temu_config_order__legend__orderstatusimport'} = 'Order Status: Import (Marketplace to Shop)';
MLI18n::gi()->{'temu_config_order__legend__paymentandshipping'} = 'Payment and Shipping Service of the Orders';
MLI18n::gi()->{'temu_config_order__legend__orderstatus'} = 'Order Status: Synchronisation (Shop to Marketplace)';

MLI18n::gi()->{'formgroups_temu__orderstatusimport'} = 'Order Status: Import (Marketplace to Shop)';
MLI18n::gi()->{'formgroups_temu__paymentandshipping'} = 'Payment and Shipping Service of the Orders';
MLI18n::gi()->{'formgroups_temu__orderstatus'} = 'Order Status: Synchronisation (Shop to Marketplace)';
MLI18n::gi()->{'formgroups_temu__fulfillment'} = 'Use Buy Shipping';
MLI18n::gi()->{'formgroups_temu__shipment_general'} = 'General Shipment Settings';
MLI18n::gi()->{'formgroups_temu__selffulfilled_settings'} = 'Self-Fulfillment Settings';
MLI18n::gi()->{'formgroups_temu__buyshipping_defaults'} = 'Buy Shipping Defaults';
MLI18n::gi()->{'sTemu_automatically'} = '-- allocate automatically --';

MLI18n::gi()->{'temu_config_matching_options'} = 'Matching Options';
MLI18n::gi()->{'temu_config_matching_shop_values'} = 'Shop Values';
MLI18n::gi()->{'temu_config_matching_temu_values'} = 'Temu Values';

/*----- Remove below -------*/
MLI18n::gi()->temu_config_general_autosync = 'Automatic synchronisation by CronJob (recommended)';
MLI18n::gi()->temu_config_general_nosync = 'No synchronisation';
MLI18n::gi()->temu_config_account_price = 'Price Calculation';
MLI18n::gi()->temu_config_account_emailtemplate = 'Promotion E-Mail Template';
MLI18n::gi()->temu_config_account_producttemplate = 'Product Template';
MLI18n::gi()->temu_configform_orderstatus_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_stocksync_values = array(
    'rel' => 'Order reduces shop stock (recommended)',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricesync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricaandstock_deliverytime = 'No matching';
MLI18n::gi()->temu_configform_orderstatus_cancelreason = array(
    '1' => 'Out of Stock',
    '2' => 'Suspected batch refund',
    '3' => 'Incorrect address',
);
MLI18n::gi()->temu_configform_orderimport_payment_values = array(
    'textfield' => array(
        'title' => 'From text field',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Use payment method from {#setting:currentMarketplaceName#}',
    ),
);

MLI18n::gi()->temu_configform_orderimport_shipping_values = array(
    'textfield' => array(
        'title' => 'From text field',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Use shipping method from {#setting:currentMarketplaceName#}',
    ),
);

MLI18n::gi()->temu_config_sync_inventory_import = array(
    'true' => 'Yes',
    'false' => 'No'
);

MLI18n::gi()->temu_config_account_emailtemplate_sender = 'Example Shop';
MLI18n::gi()->temu_config_account_emailtemplate_sender_email = 'example@onlineshop.com';
MLI18n::gi()->temu_config_account_emailtemplate_subject = 'Your order at #SHOPURL#';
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
<p>Hello #FIRSTNAME# #LASTNAME#,</p>
<p>Thank you for your order! You have ordered the following from our shop via #MARKETPLACE#:</p>
#ORDERSUMMARY#
<p>Plus any applicable shipping costs.</p>
<p>&nbsp;</p>
<p>Kind regards,</p>
<p>Your Online Shop Team</p>';

// ==================== P11: Shipping Settings ====================

MLI18n::gi()->{'formgroups_temu__shipping'} = 'Shipping Settings';

MLI18n::gi()->add('temu_config_prepare__field__upload.costtemplateid', array(
    'label' => 'Shipping Cost Template',
    'help' => 'Select the shipping cost template to use for product uploads. Templates are managed in your Temu Seller Center.',
));

MLI18n::gi()->add('temu_config_prepare__field__upload.shipmentlimitday', array(
    'label' => 'Shipment Limit Days',
    'help' => 'Maximum number of days between order placement and shipment. 0 = same day, 1 = next day, 2 = within 2 days.',
));

MLI18n::gi()->{'temu_config_upload_shipmentlimitday_0'} = 'Same day (0 days)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_1'} = 'Next day (1 day)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_2'} = 'Within 2 days';

MLI18n::gi()->add('temu_config_priceandstock__field__price.alignvariants', array(
    'label' => 'Align variant prices of a colour',
    'help' => 'For clothing, Temu requires all sizes of one colour to have the same price; otherwise it rejects the upload (error 150010086). This setting gives all sizes of a colour one price on Temu. Your shop prices do not change.<br><br><b>Disabled</b>: every size keeps its own price.<br><b>Highest price of the colour</b>: all sizes get the highest price of their colour. Cheaper sizes become more expensive, possibly above a matched RRP or Temu\'s suggested price.<br><b>Lowest price of the colour</b>: all sizes get the lowest price of their colour. More expensive sizes become cheaper, which lowers your margin.<br>Example: red S 80 &euro;, M 85 &euro;, L 95 &euro; &rarr; Highest: 95 &euro; for all three; Lowest: 80 &euro; for all three.<br><br>Only products prepared in a clothing category are affected; prepare all variants of a product in the same category. The highest or lowest price is taken from the sizes of the colour that are on Temu or are being uploaded.<br><br>Prices are aligned on upload and in the price sync, so turning the setting on or changing it updates your Temu listings at the next price sync.',
));

MLI18n::gi()->{'temu_config_price_alignvariants_disabled'} = 'Disabled';
MLI18n::gi()->{'temu_config_price_alignvariants_highest'} = 'Highest price of the colour';
MLI18n::gi()->{'temu_config_price_alignvariants_lowest'} = 'Lowest price of the colour';

MLI18n::gi()->{'temu_pricealign_badge'} = 'Colour price {#price#} ({#mode#})';
MLI18n::gi()->{'temu_pricealign_mode_highest'} = 'highest of the colour';
MLI18n::gi()->{'temu_pricealign_mode_lowest'} = 'lowest of the colour';
MLI18n::gi()->{'temu_pricealign_checkin_marker'} = 'Colour price ({#mode#}): this size is uploaded with the same price as the other sizes of its colour.';
MLI18n::gi()->{'temu_pricealign_upload_mixed_categories'} = 'The colour prices of product {#product#} were not aligned: its variants are prepared partly in clothing and partly in other categories. Prepare the whole product in one category.';

MLI18n::gi()->{'formfields__importactive__hint'} = '';

// Shipping Label Status (Order Details) — FEAT-019-P05
MLI18n::gi()->{'ShippingLabel'} = 'Shipping Label';
MLI18n::gi()->{'temu_order_label_pending'} = 'Waiting for Temu...';
MLI18n::gi()->{'temu_order_label_creating'} = 'Being generated...';
MLI18n::gi()->{'temu_order_label_ready'} = 'Preparing download...';
MLI18n::gi()->{'temu_order_label_cached'} = 'Download Shipping Label';
MLI18n::gi()->{'temu_order_label_error'} = 'Error';

// Mandatory fulfillment configuration for order status sync
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_CARRIER_REQUIRED = 'Order status sync is active: please select a shipping carrier (required in every fulfillment mode). Without a carrier, shipping confirmations cannot be transmitted to Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_REQUIRED = 'Order status sync is active: please select a warehouse. Without a warehouse, shipping confirmations cannot be transmitted to Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_UNAVAILABLE = 'The list of Temu warehouses could not be loaded, so there is nothing to select. Please check the connection to your Temu account and reload the page. While no warehouse is selected, no shipping confirmations are transmitted to Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_NONE_IN_ACCOUNT = 'This Temu account has no warehouse. Please create one in the Temu Seller Center first; you can then select it here. While no warehouse is selected, no shipping confirmations are transmitted to Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_LOGISTICSTYPE_REQUIRED = 'Order status sync is active with Buy Shipping: please select a logistics type. Without it, shipping confirmations cannot be transmitted to Temu.';
