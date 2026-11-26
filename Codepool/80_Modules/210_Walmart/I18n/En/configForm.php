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

MLI18n::gi()->walmart_config_account_title = 'Account';
MLI18n::gi()->add('walmart_config_account', array(
    'field' => array(
        'oauth.token' => array('label' => 'Walmart connection'),
        'lang' => array('label' => 'Language'),
    ),
), false);
MLI18n::gi()->walmart_config_prepare_title = 'Prepare';
MLI18n::gi()->walmart_config_pricestock_title = 'Price & Stock';
MLI18n::gi()->walmart_config_order_title = 'Orders';
// Config-tab field labels resolve from this namespace, not from formfields_walmart
// (a flat formfields key carries no ['label'], so the form falls through to here).
MLI18n::gi()->add('walmart_config_order', array(
    'field' => array(
        'orderstatus.open' => array(
            'label' => 'Order Status (Webshop)',
            'help' => '<p>The status an imported Walmart order gets in your shop.</p><p>Walmart has already collected the payment, so the order can be shipped.</p><p>WooCommerce: a paid order cannot stay in "Pending payment" - an order imported with this status gets "Processing".</p>',
        ),
        'orderimport.paymentmethod' => array(
            'label' => 'Payment Methods',
            'help' => '<p>The payment method imported Walmart orders get in your shop: one of your shop\'s payment methods, or a name of your own (default: "Walmart").</p><p>Walmart has already collected the payment. The method is shown on invoices and when the order is edited later in the shop or an ERP.</p>',
        ),
        'orderimport.shippingmethod' => array(
            'label' => 'Shipping Service of the Orders',
            'help' => '<p>The shipping method imported Walmart orders get in your shop: one of your shop\'s shipping methods, or a name of your own (default: "Walmart").</p><p>It is shown on invoices and delivery notes and when the order is edited later in the shop or an ERP. The carrier Walmart is told about comes from "Carrier" under order status synchronization.</p>',
        ),
        'orderimport.walmartpromotionsdiscount' => array(
            'label' => 'Walmart Promotion',
            'help' => '<p>If a product is sold on Walmart with a discount - a coupon funded by Walmart or a discount you fund yourself (seller discount) - magnalister takes it into account during the order import:</p>
                <p>The Walmart discount and the seller discount are each stored as a separate item on the order in your shop.</p>
                <p>For this purpose, magnalister creates the order item with the item number (SKU) in the right input field. By default we have predefined the following SKUs:</p>
                <ul>
                    <li>Walmart discount: "__WALMART_COUPON__"</li>
                    <li>Seller discount: "__WALMART_DISCOUNT__"</li>
                </ul>
                <p>You can overwrite these SKUs at any time and define your own labels.</p>
                <p><strong>Important note</strong>: When you enter your own SKUs, make sure they are not the SKUs of existing shop products, otherwise the stock of these products is unintentionally reduced when an order with a promotion is imported.</p>',
        ),
        'orderimport.walmartpromotionsdiscount.walmart_sku' => array(
            'label' => 'Walmart Discount Item number',
        ),
        'orderimport.walmartpromotionsdiscount.seller_sku' => array(
            'label' => 'Seller Discount Item number',
        ),
    ),
), false);

// Price & Stock tab: the shared price fields (formgroups__genericprice) read these per-module
// keys - Otto and Temu define their own. Without them the tab showed "MLI18n: missing value"
// for the price row and another marketplace's name in the decimal-amount help.
MLI18n::gi()->{'formfields__price__label'} = 'Price';
MLI18n::gi()->{'formfields__price__help'} = 'Enter a percentage or fixed price surcharge or discount. Discount with a minus sign in front.';
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = 'Decimal Amount';
MLI18n::gi()->{'formfields__price.signal__hint'} = 'Decimal Amount';
MLI18n::gi()->{'formfields__price.signal__help'} = 'This textfield shows the decimal value that will appear in the item price on Walmart.<br/><br/><strong>Example:</strong><br/>Value in textfield: 99<br/>Original price: 5.58<br/>Final amount: 5.99<br/><br/>This function is useful when marking the price up or down.<br/>Leave this field empty if you do not wish to set any decimal amount.<br/>The format requires a maximum of 2 numbers.';
