<?php
/**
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
 * $Id$
 *
* (c) 2010 - 2018 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
// example for overwriting global element
MLI18n::gi()->add('formfields__stocksync.tomarketplace', array('help' => '
<p>Here you can set up if or how magnalister transfers inventory changes in your online shop to Etsy:</p>
<p>1. No synchronization</p>
<p>Your online shop&rsquo;s inventory will not be synchronized with Etsy.</p>
<p>2. Automatic synchronization <strong>with</strong> zero stock (recommended)</p>
<p>Your online shop&rsquo;s inventory is automatically synchronized with Etsy. Products with &lt; 1 item in stock will be inactivated, but automatically reactivated as soon as inventory increases to &gt; 0.</p>
<p><strong>Important note:</strong> Etsy charges fees when reactivating items.</p>
<p>3. Automatic synchronization <strong>without</strong> zero stock</p>
<p>Your online shop&rsquo;s inventory is automatically synchronized with Etsy. Products with &lt; 1 item in stock will be inactivated, but <strong>not automatically reactivated</strong> - even when you have them in stock in your online shop again. This prevents non-transparent fees.</p>
<p><strong>General Hints:</strong></p>
<ul>
<li>Automatic inventory synchronization takes place every 4 hours via CronJob. The cycle starts daily at midnight.<br /><br /></li>
<li>Item variants: Automatic inventory synchronization of item variants (even if stock is &lt;1) is free of charge on Etsy, as long as one variant of the product stock &gt; 0.<br /><br /></li>
<li>You can reactivate single inactive products by setting your online shop&rsquo;s inventory to &gt; 0 and initiate your product upload via the magnalister plugin again.<br /><br /></li>
<li>The automatic inventory synchronization takes place every 4 hours via CronJob. The cycle starts daily at 0:00 am. The values from the database are checked and transferred, even if the changes were only made in the database by - for example - stock management applications.<br /><br /></li>
<li>In addition, in our "Enterprise" plan, you can trigger the stock synchronization with your own CronJob in an interval of no more than 15 minutes by calling the following link of your webshop:<br />{#setting:sSyncInventoryUrl#}<br /><br /></li>
<li>CronJobs calls from customers, who are not in the "Enterprise" plan or who run the calls more frequently than every 15 minutes, are blocked.<br /><br /></li>
<li>You can manually trigger a synchronization by clicking on the corresponding button in the top right-hand corner of the header.<br /><br /></li>
<li>Find more information about Etsy&rsquo;s fees via <a href="https://help.etsy.com/hc/en-us/articles/360000344908">Etsy&rsquo;s Help Center</a></li>
</ul>{#i18n:stocksync_tomarketplace_additional_context#}
'));

MLI18n::gi()->add('formfields_etsy', array(
    'shippingprofiletitle'             => array(
        'label' => 'Delivery profile title',
    ),
    'shippingprofileorigincountry'           => array(
        'label' => 'Origin country',
        'help'  => 'Country from which the listing ships',
    ),
    'shippingprofiledestinationcountry'           => array(
        'label' => 'Destination country',
        'help'  => 'Country where the listing is shipped',
    ),
    'shippingprofiledestinationregion'           => array(
        'label' => 'Destination region',
        'help'  => 'Region where the listing is shipped available values (inside EU, Outside EU and none)',
    ),
    'shippingprofileprimarycost'       => array(
        'label' => 'Primary cost',
        'help'  => 'The shipping fee for this item, if shipped alone',
    ),
    'shippingprofilesecondarycost'     => array(
        'label' => 'Secondary cost',
        'help'  => 'The shipping fee for this item, if shipped with another item',
    ),
    'shippingprofileminprocessingtime' => array(
        'label' => 'Minimum days for processing',
        'help'  => 'The minimum number of days for processing the listing.',
    ),
    'shippingprofilemaxprocessingtime' => array(
        'label' => 'Maximum days for processing',
        'help'  => 'The maximum number of days for processing the listing.',
    ),
    'shippingprofilemindeliverydays'   => array(
        'label' => 'Minimum days for delivery',
        'help'  => 'The minimum number of days for delivery the listing.',
    ),
    'shippingprofilemaxdeliverydays'   => array(
        'label' => 'Maximum days of delivery',
        'help'  => 'The minimum delivery time that a shipment will take, in days.',
    ),
    'shippingprofileoriginpostalcode'  => array(
        'label' => 'Postal code of the location',
        'help'  => 'The postal code string (not necessarily a number) for the location from which the listing ships.',
    ),
    'shippingprofilesend'              => array(
        'label' => 'Save delivery profile',
    ),
    'processingprofile' => array(
        'label' => 'Default Processing Profile',
        'hint' => '',
        'help'  => 'A Processing Profile defines how and when your order and its product will be prepared and shipped to the customer. In Etsy this includes options like:
                    <ul>
                    <li>"<strong>Ready to Ship</strong>" - the product is already made and can be shipped immediately</li>
                    <li>"<strong>Made to Order</strong>" - the product is created after purchase</li>
                    </ul>
                    <strong>Creating Processing Profiles:</strong><br>
                    New Processing Profiles must be created directly on Etsy:<br>
                    → <a href="https://www.etsy.com/your/shops/me/tools/shipping-profiles" target="_blank">https://www.etsy.com/your/shops/me/tools/shipping-profiles</a><br>
                    or in the Etsy portal under <strong>Settings → Shipping Settings</strong>.<br>
                    After creating them on Etsy, wait a few minutes and refresh this page so the profiles appear here.<br><br>
                    The Processing Profile helps buyers understand the expected shipping time for each product.',
    ),
    'processingprofiletitle'             => array(
        'label' => 'Processing profile',
    ),
    'processingprofilereadinessstate'             => array(
        'label' => 'Readiness State',
        'help'  => 'Set readiness state to show buyers when products ship: 
                    <ul>
                    <li><strong>Ready to Ship</strong> - The item is already made and in stock. It can be packaged and shipped immediately once purchased.</li>
                    <li><strong>Made to Order</strong> - The item is not pre-made. It will be created or customized after the buyer places an order, so shipping will take longer.</li>
                    </ul>',
    ),
    'processingprofileminprocessingtime' => array(
        'label' => 'Minimum Days for Processing',
        'help'  => 'The minimum number of days for processing the order.',
    ),
    'processingprofilemaxprocessingtime' => array(
        'label' => 'Maximum Days for Processing',
        'help'  => 'The maximum number of days for processing the order.',
    ),
    'processingprofilesend'              => array(
        'label' => '',
    ),
    'paymentmethod'                     => array(
        'label'  => 'Payment Methods',
        'help'   => '
            Select here the default payment methods for comparison shopping portal and direct-buy (multi selection is possible).<br />
            You can change these payment methods during item preparation.<br />
            <br />
            <strong>Caution:</strong> {#setting:currentMarketplaceName#} exclusively accepts PayPal, Sofortüberweisung and credit card as payment methods for direct-buy.',
        'values' => array(
            'Direktkauf & Suchmaschine:' => array(
                'PAYPAL' => 'PayPal',
                'CREDITCARD' => 'Credit Card',
                'SOFORT' => 'Sofort&uuml;berweisung'
            ),
            'Nur Suchmaschine:' => array(
                'PRE' => 'payment in advance',
                'COD' => 'cash on delivery',
                'BANKENTER' => 'bank enter',
                'BILL' => 'bill',
                'GIROPAY' => 'Giropay',
                'CLICKBUY' => 'Click&Buy',
                'SKRILL' => 'Skrill'
            ),
        ),
    ),
    'whomade' => array(
        'values' => array(
            'i_did' => 'I did',
            'collective' => 'A member of my shop',
            'someone_else' => 'Another company or person',
        ),
    ),
    'whenmade' => array(
        'values' => array(
            'made_to_order' => 'Made to order',
            '2020_'.date('Y') => '2020-'.date('Y'),
            '2010_2019' => '2010-2019',
            '2004_2009' => '2004-2009',
            'before_2004' => 'Before 2004',
            '2000_2003' => '2000-2003',
            '1990s' => '1990s',
            '1980s' => '1980s',
            '1970s' => '1970s',
            '1960s' => '1960s',
            '1950s' => '1950s',
            '1940s' => '1940s',
            '1930s' => '1930s',
            '1920s' => '1920s',
            '1910s' => '1910s',
            '1900s' => '1900s',
            '1800s' => '1800s',
            '1700s' => '1700s',
            'before_1700' => 'Before 1700'
        ),
    ),
    'issupply' => array(
        'values' => array(
            'false' => 'A finished product',
            'true' => 'A supply or tool to make things',
        ),
    ),
    'access.token' => array(
        'label' => 'Etsy Token',
    ),
    'shop.language' => array(
        'label' => 'Etsy Language',
        'values' => array(
            'de' => 'Deutsch',
            'en' => 'English',
            'es' => 'Español',
            'fr' => 'Français',
            'it' => 'Italiano',
            'ja' => '日本語',
            'nl' => 'Nederlands',
            'pl' => 'Polski',
            'pt' => 'Português',
            'ru' => 'Русский',
        ),
    ),
    'shop.currency' => array(
        'label' => 'Etsy Currency',
        'values' => array(
            'EUR' => '€ Euro',
            'USD' => '$ United States Dollar',
            'CAD' => '$ Canadian Dollar',
            'GBP' => '£ British Pound',
            'AUD' => '$ Australian Dollar',
            'DDK' => 'kr Danish Krone',
            'HKD' => '$ Hong Kong Dollar',
            'NZD' => '$ New Zealand Dollar',
            'NOK' => 'kr Norwegian Krone',
            'SGD' => '$ Singapore Dollar',
            'SEK' => 'kr Swedish Krona',
            'CHF' => 'Swiss Franc',
            'TWD' => 'NT$ Taiwan New Dollar',
        ),
    ),
    'prepare.imagesize' => array(
        'label' => 'Image size',
    ),
    'prepare.whomade' => array(
        'label' => 'Who made it?',
    ),
    'prepare.whenmade' => array(
        'label' => 'When did you make it?',
    ),
    'prepare.issupply' => array(
        'label' => 'What is it?',
    ),
    'fixed.price' => array(
        'label' => 'Price',
        'help' => 'Please enter a price markup or markdown, either in percentage or fixed amount. Use a minus sign (-) before the amount to denote markdown.'
    ),
    'fixed.price.addkind' => array(
        'label' => '',
    ),
    'fixed.price.factor' => array(
        'label' => '',
    ),
    'fixed.price.signal' => array(
        'label' => 'Decimal Amount',
        'hint' => 'Decimal Amount',
        'help' => 'This textfield shows the decimal value that will appear in the item price on Etsy.'
    ),
    'prepare.language' => array(
        'label' => 'Language',
    ),
    'shippingprofile' => array(
        'label' => 'Default delivery profile',
        'hint' => '<button id="shippingprofileajax" class="mlbtn action add-matching" value="Secondary_color" style="display: inline-block; width: 45px;">+</button>',
    ),
    'productionpartner' => array(
        'label' => 'Production partner',
        'help'  => 'Etsy requires a production partner when <strong>Who made it?</strong> is set to &quot;Another company or person&quot; (e.g. you design the item and a partner makes it). Several partners are possible (Ctrl/Cmd + click).<br>
                    <strong>The partner is only sent to Etsy when &quot;Who made it?&quot; is set to &quot;Another company or person&quot;.</strong> It is not sent for supplies or vintage items (Etsy does not allow that).<br>
                    Production partners must be created directly on Etsy: in the Etsy seller portal while editing a listing, under <strong>How it\'s made → Production partners</strong>.<br>
                    After creating them on Etsy, wait a few minutes and refresh this page so the partners appear here.',
    ),
    'gpsr' => array(
        'values' => array(
            'none'   => 'Do not submit',
            'seller' => 'Myself (seller)',
            'default' => 'Default from the configuration',
            'unknown' => 'Economic operator %s (currently not in the list from Etsy)',
        ),
    ),
    'gpsrmanufacturer' => array(
        'label' => 'GPSR: Manufacturer',
        'help'  => 'Information for the EU General Product Safety Regulation (GPSR): who is the manufacturer of the item? Yourself or an economic operator stored on Etsy.<br>
                    If <strong>Who made it?</strong> is set to &quot;Another company or person&quot;, Etsy does not accept &quot;Myself&quot; as manufacturer. The manufacturer is then not submitted; choose an economic operator in that case.<br>
                    In the prepare form, &quot;Default from the configuration&quot; takes the value from the configuration. This also applies to items that are already prepared.<br>
                    With &quot;Do not submit&quot; magnalister sends nothing and the information stored on Etsy is kept.<br>
                    Economic operators must be created directly on Etsy. After creating them on Etsy, wait a few minutes and refresh this page so they appear here.<br>
                    Serial number and safety warnings are matched in the attribute matching of the preparation (&quot;GPSR: serial number&quot;, &quot;GPSR: safety warnings&quot;).',
    ),
    'gpsrresponsibleperson' => array(
        'label' => 'GPSR: Responsible person in the EU',
        'help'  => 'Information for the EU General Product Safety Regulation (GPSR): who is the responsible person in the EU?<br>
                    &quot;Myself&quot; is only possible if your Etsy shop is based in the EU. An economic operator must have an address in the EU. If the selection does not fit, Etsy rejects the listing.<br>
                    In the prepare form, &quot;Default from the configuration&quot; takes the value from the configuration. This also applies to items that are already prepared.<br>
                    With &quot;Do not submit&quot; magnalister sends nothing and the information stored on Etsy is kept.<br>
                    Economic operators must be created directly on Etsy. After creating them on Etsy, wait a few minutes and refresh this page so they appear here.',
    ),
    'returnpolicy' => array(
        'label' => 'Default return policy',
        'help'  => 'The Etsy return policy that will be submitted with each upload to Etsy. Return policies must be created directly on Etsy — in the Etsy seller portal under <strong>Shop Manager → Settings → Policies</strong>.<br>
                    After creating them on Etsy, wait a few minutes and refresh this page so the policies appear here.',
    ),
    'prepare_title' => array(
        'label' => 'Title',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use product title from web-shop',
            )
        ),
    ),
    'prepare_description' => array(
        'label' => 'Description',
        'help' => 'Maximum number of characters is 63000.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use product description from web-shop',
            )
        ),
    ),
    'prepare_image' => array(
        'label' => 'Product Images',
        'hint' => 'Maximum 10 images',
        'help' => 'A maximum of 10 images can be set.<br/>The maximum allowed image size is 3000 x 3000 px.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Always use product description from web-shop',
            )
        ),
    ),
    'category' => array(
        'label' => 'Category',
    ),
    'prepare_price' => array(
        'label' => 'Price',
        'help' => 'Minimum item price on Etsy is 0.17£',
    ),
    'prepare_quantity' => array(
        'label' => 'Quantity',
        'help' => 'Maximum item on Etsy is 999',
    ),
    'orderstatus.shipping' => array(
        'label' => 'Shipping provider'
    ),
    'orderimport.usedummydata' => array(
        'label' => 'Use Dummy Addresses',
        'valuehint' => 'If Etsy doesn\'t provide a customer address, import a placeholder address.',
        'help' => 'Etsy doesn\'t provide buyer addresses to new merchants (after February 2024) via API. If you activate this checkbox, we will use placeholder data, so that the order can be imported to your shop.<br /><br /><strong>WARNING:</strong> If you use this function, set the status of imported Etsy orders so that no automatic processing happens until you correct the address manually.',
        'alert' => 'Etsy doesn\'t provide buyer addresses to new merchants (after February 2024) via API. If you activate this checkbox, we will use placeholder data, so that the order can be imported to your shop.<br /><br /><strong>WARNING:</strong> If you use this function, set the status of imported Etsy orders so that no automatic processing happens until you correct the address manually.',
    ),
));

MLI18n::gi()->{'etsy_prepare_empty_list_return_policies'} = 'Please create a return policy first in your Etsy account';
