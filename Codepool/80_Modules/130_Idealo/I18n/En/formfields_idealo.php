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

// example for overwriting global element
MLI18n::gi()->add('formfields__quantity', array('help' => 'As stock {#setting:currentMarketplaceName#} supports only "available" or "not available".<br />Here you can define how the threshold for available items.'));
MLI18n::gi()->stocksync_tomarketplace_marketplace_additional_li = '
    <li>{#setting:currentMarketplaceName#} supports only "available" and "not available" for your offers.<br><br>Stock shop &gt; 0 = available on {#setting:currentMarketplaceName#}<br>Stock shop &lt; 1 = not available on {#setting:currentMarketplaceName#}</li>
';

MLI18n::gi()->add('formfields_idealo', array(
    'shippingcountry' => array(
        'label' => 'Shipping to',
    ),
    'shippingmethodandcost' => array(
        'label' => 'Shipping Cost',
        'help' => 'Please specify the default shipping costs here.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'use from configuration',
            ),
        ),
    ),
    'shippingmethodandcostprepare' => array(
        'label' => 'Shipping Cost',
        'help' => 'Please specify the default shipping costs here. You can then adjust the values for the chosen items in the item preparation form.',
    ),
    'shippingcostmethod' => array(
        'values' => array(
            '__ml_lump' => MLI18n::gi()->ML_COMPARISON_SHOPPING_LABEL_LUMP,
            '__ml_weight' => 'Shipping cost = Product weight',
        ),
    ),
    'paymentmethod' => array(
        'label' => 'Payment Methods <span class="bull">•</span>',
        'help' => '
            Select here the default payment methods for comparison shopping portal and direct-buy (multi selection is possible).<br />
            You can change these payment methods during item preparation.<br />
            <br />
            <strong>Caution:</strong> {#setting:currentMarketplaceName#} exclusively accepts PayPal, Sofortüberweisung and credit card as payment methods for direct-buy.',
        'values' => array(
            'PAYPAL' => 'PayPal',
            'CREDITCARD' => 'Credit Card',
            'SOFORT' => 'Sofort&uuml;berweisung',
            'PRE' => 'payment in advance',
            'COD' => 'cash on delivery',
            'BANKENTER' => 'bank enter',
            'BILL' => 'bill',
            'GIROPAY' => 'Giropay',
            'CLICKBUY' => 'Click&Buy',
            'SKRILL' => 'Skrill',
        ),
    ),
    'access.inventorypath' => array(
        'label' => 'Direction to your CSV table',
        'help'  => '
            <strong>CSV Feed Information</strong><br /><br />
            The CSV link shown here is the data feed that must be provided to idealo.<br />
            Please enter this URL in your idealo merchant account under &ldquo;Data Feed&rdquo; or &ldquo;Product Data&rdquo;.<br /><br />
            <strong>Formatting Requirements</strong>
            <ul>
                <li>Separator: |</li>
                <li>Encoding: UTF-8</li>
                <li>Prices must use a dot as decimal separator (e.g. 199.99)</li>
                <li>The feed must be publicly accessible and will be retrieved regularly by idealo</li>
            </ul>
        ',
    ),
    'shippingmethod' => array(
        'label' => 'Direct-buy Shipping Methods',
        'help' => 'Select which shipping method should be used for direct-buy offers.',
        'values' => array(
            'Paketdienst' => 'Parcel Service',
            'Spedition' => 'Haulage',
            'Download' => 'Download',
        ),
    ),
    'shippingtime' => array(
        'label' => 'Shipping Time',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'use from configuration',
            ),
        )
    ),
    'shippingtimetype' => array(
        'values' => array(
            '__ml_lump' => array('title' => 'General (taken from right field)',),
            'immediately' => array('title' => 'immediately',),
            '4-6days' => array('title' => '4-6 days',),
            '1-2days' => array('title' => '1-2 days',),
            '2-3days' => array('title' => '2-3 days',),
            '4weeks' => array('title' => '4 weeks',),
            '24h' => array('title' => '24 houers',),
            '1-3days' => array('title' => '1-3 days',),
            '3days' => array('title' => '3 days',),
            '3-5days' => array('title' => '3-5 days',),
        ),
    ),
    'shippingtimeproductfield' => array(
        'label' => 'Shipping Time (matching)',
    ),
    'depositmethod' => array(
        'label' => 'Deposit',
        'help'  => '
            If your products include a legally required deposit amount (e.g. battery deposit per &sect;19 BattG-DG), you can configure the deposit here.<br />
            Select &ldquo;Fixed deposit from text field&rdquo; and enter the amount in the right field, or select a shop attribute from which the value will be read automatically.
        ',
    ),
    'deposittype' => array(
        'firstoption' => 'do not apply',
        'group_attributes' => 'Read deposit from a shop attribute',
        'group_additional' => 'Additional options',
        'option_freetext' => 'Fixed deposit from text field',
    ),
    'depositmethod_freetext' => array(
        'label' => 'Deposit:',
    ),
    'prepare_deposit' => array(
        'label' => 'Deposit',
        'help'  => 'Deposit amount in Euro (e.g. 7.50). Leave empty if no deposit applies.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'use from configuration',
            ),
        ),
    ),
    'campaignlink' => array(
        'label' => 'Campaign link',
        'help' => 'To create a campaign link that can be specifically tracked, please enter a string without special characters (e.g., umlauts, punctuation marks, and spaces), such as "everythingmustgoout.".',
    ),
    'campaignparametername' => array(
        'label' => 'Campaign parameter name',
        'help' => 'Here you can define the parameter name used for the campaign link in the URL. If no custom value is specified, "mlcampaign" will be used by default. Please enter a string without special characters (e.g. no umlauts, punctuation marks or spaces), such as "campaign1".',
    ),
    'prepare_title' => array(
        'label' => 'Title',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}',
            ),
        )
    ),
    'prepare_description' => array(
        'label' => 'Description',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Product Images',
        'hint' => 'Maximum 3 images',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}',
            ),
        )
    ),
    'currency' => array(
        'label' => 'Currency',
        'hint' => '',
    ),
    'itemconditiontype' => array(
        'label' => 'Item Condition',
        'help'  => 'Select the condition of your items. This value is transmitted to idealo as "conditionType" (default: New). You can override it for the selected items during item preparation.',
        'values' => array(
            'NEW' => 'New',
            'AS_NEW' => 'As good as new',
            'REFURBISHED' => 'Refurbished',
            'USED' => 'Used',
        ),
    ),
    'itemcondition' => array(
        'label' => 'Specific Condition',
        'help'  => 'Specify a more detailed condition grade. This value is transmitted to idealo as "condition" (default: Excellent) and is typically relevant for used or refurbished items.',
        'values' => array(
            'EXCELLENT' => 'Excellent',
            'VERY_GOOD' => 'Very good',
            'GOOD' => 'Good',
            'ACCEPTABLE' => 'Acceptable',
        ),
    ),
    'freereturndays' => array(
        'label' => 'Free Returns (days)',
        'help'  => 'Number of days within which returns are free of charge. Transmitted to idealo as "freeReturnDays" (e.g. 14). Pre-filled here and adjustable per item during preparation.',
    ),
    'eecspectrum' => array(
        'label' => 'Energy Efficiency Spectrum',
        'help'  => 'The energy label scale. Transmitted to idealo as "eec_spectrum" (e.g. A-G). Pre-filled here and adjustable per item during preparation.',
    ),
    'eecefficiencyclass' => array(
        'label' => 'Energy Efficiency Class',
        'help'  => 'The product\'s energy efficiency class. Transmitted to idealo as "eec_efficiencyClass" (e.g. A).',
    ),
    'eeclabelurl' => array(
        'label' => 'Energy Label URL',
        'help'  => 'Link to the energy label image. Transmitted to idealo as "eec_labelUrl".',
    ),
    'eecdatasheeturl' => array(
        'label' => 'Product Data Sheet URL',
        'help'  => 'Link to the product data sheet. Transmitted to idealo as "eec_dataSheetUrl".',
    ),
    'eecversion' => array(
        'label' => 'EEC Version',
        'help'  => 'The energy efficiency label version. Transmitted to idealo as "eec_version" (e.g. 0).',
    ),
    'freereturndaysprepare' => array(
        'label' => 'Free Returns (days)',
        'help'  => 'Number of days within which returns are free of charge. Transmitted to idealo as "freeReturnDays" (e.g. 14).',
    ),
    'eecspectrumprepare' => array(
        'label' => 'Energy Efficiency Spectrum',
        'help'  => 'The energy label scale. Transmitted to idealo as "eec_spectrum" (e.g. A-G).',
    ),
));
