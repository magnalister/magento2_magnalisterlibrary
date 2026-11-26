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

MLSetting::gi()->add('formfields_walmart', array(
    'oauth.token' => array(
        'i18n' => '{#i18n:formfields_walmart__oauth.token#}',
        'name' => 'oauth.token',
        'type' => 'walmart_token',
    ),
    'lang' => array(
        'i18n' => '{#i18n:formfields_walmart__lang#}',
        'name' => 'lang',
        'type' => 'select',
        'default' => '',
    ),

    // ── Config › Prepare ──
    'countryoforigin' => array(
        'i18n' => '{#i18n:formfields_walmart__countryoforigin#}',
        'name' => 'countryoforigin',
        'type' => 'select',
    ),
    'fulfillmentlagtime' => array(
        'i18n' => '{#i18n:formfields_walmart__fulfillmentlagtime#}',
        'name' => 'fulfillmentlagtime',
        'type' => 'select',
        'default' => '1',
    ),
    'prepare.bulletpointseparator' => array(
        'i18n' => '{#i18n:formfields_walmart__prepare.bulletpointseparator#}',
        'name' => 'prepare.bulletpointseparator',
        'type' => 'separatorinput',
        'default' => ', ',
    ),
    'orderstatus.open' => array(
        'i18n' => '{#i18n:formfields_walmart__orderstatus.open#}',
        'name' => 'orderstatus.open',
        'type' => 'select',
    ),
    // Config › Orders › Order status sync: base keys of
    // SyncOrderStatus_Abstract. The carrier widget is eBay's
    // (select + matching table) with the text subfield of Metro/Cdiscount;
    // ConfigData fills it from GetCarrierList.
    'orderstatus.sync' => array(
        'i18n' => '{#i18n:formfields_walmart__orderstatus.sync#}',
        'name' => 'orderstatus.sync',
        'type' => 'select',
    ),
    'orderstatus.shipped' => array(
        'i18n' => '{#i18n:formfields_walmart__orderstatus.shipped#}',
        'name' => 'orderstatus.shipped',
        'type' => 'select',
    ),
    'orderstatus.carrier.default' => array(
        'i18n' => '{#i18n:formfields_walmart__orderstatus.carrier.default#}',
        'name' => 'orderstatus.carrier.default',
        'type' => 'selectwithtmatchingoption',
        'subfields' => array(
            'select' => array(
                'i18n' => array('label' => ''),
                'name' => 'orderstatus.carrier.default',
                'matching' => 'matchShopShippingOptions', // the option that shows the matching table
                'type' => 'am_attributesselect',
            ),
            'matching' => array(
                'i18n' => array('label' => ''),
                'name' => 'orderstatus.carrier.duplicate',
                'type' => 'duplicate',
                'duplicate' => array(
                    'field' => array('type' => 'subFieldsContainer'),
                ),
                'subfields' => array(
                    array(
                        'i18n' => array('label' => ''),
                        'name' => 'orderstatus.carrier.matching',
                        'breakbefore' => true,
                        'type' => 'matchingcarrier',
                        'cssclasses' => array('tableHeadCarrierMatching'),
                    ),
                ),
            ),
            'freetext' => array(
                'i18n' => array('label' => ''),
                'name' => 'orderstatus.carrier.freetext',
                'type' => 'string',
            ),
        ),
    ),
    'orderstatus.cancelled' => array(
        'i18n' => '{#i18n:formfields_walmart__orderstatus.cancelled#}',
        'name' => 'orderstatus.cancelled',
        'type' => 'select',
    ),
    'orderstatus.cancelreason' => array(
        'i18n' => '{#i18n:formfields_walmart__orderstatus.cancelreason#}',
        'name' => 'orderstatus.cancelreason',
        'type' => 'select',
        'default' => 'SELLER_CANCEL_OUT_OF_STOCK',
    ),
    // Payment and shipping method the imported order gets in the shop. Either an
    // existing shop method or a free-text name (which the shop then creates/uses
    // as-is) — the shared config-data helper fills the select half with the shop's
    // own methods, so no Walmart-side field method is needed.
    'orderimport.paymentmethod' => array(
        'i18n' => '{#i18n:formfields__orderimport.paymentmethod#}',
        'name' => 'orderimport.paymentmethod',
        'type' => 'selectwithtextoption',
        'subfields' => array(
            'select' => array('name' => 'orderimport.paymentmethod', 'type' => 'select'),
            'string' => array('name' => 'orderimport.paymentmethod.name', 'type' => 'string', 'default' => 'Walmart'),
        ),
    ),
    'orderimport.shippingmethod' => array(
        'i18n' => '{#i18n:formfields__orderimport.shippingmethod#}',
        'name' => 'orderimport.shippingmethod',
        'type' => 'selectwithtextoption',
        'subfields' => array(
            'select' => array('name' => 'orderimport.shippingmethod', 'type' => 'select'),
            'string' => array('name' => 'orderimport.shippingmethod.name', 'type' => 'string', 'default' => 'Walmart'),
        ),
    ),
    // The shared field (label, help, validation) with a 0.00 default: a US shop
    // has no VAT and Walmart remits the sales tax (Model_Modul defaults it too).
    'mwst.fallback' => array(
        'i18n' => '{#i18n:formfields__mwst.fallback#}',
        'name' => 'mwst.fallback',
        'type' => 'string',
        'default' => '0.00',
    ),
    // "Walmart Promotion" (as Temu's): the item numbers of the two discount
    // lines, a coupon Walmart pays and a discount the seller pays.
    'orderimport.walmartpromotionsdiscount' => array(
        'name' => 'orderimport.walmartpromotionsdiscount',
        'type' => 'walmart_promotions_settings',
        'subfields' => array(
            'walmart' => array(
                'name' => 'orderimport.walmartpromotionsdiscount.walmart_sku',
                'type' => 'string',
                'default' => '__WALMART_COUPON__',
            ),
            'seller' => array(
                'name' => 'orderimport.walmartpromotionsdiscount.seller_sku',
                'type' => 'string',
                'default' => '__WALMART_DISCOUNT__',
            ),
        ),
    ),

    // ── Prepare / Attributes-Matching fields ─────────────────────────────
    // The productType (category) picker. type 'walmart_categoryselect' has no
    // Walmart-specific view, so it falls back to the shared categoryselect.php
    // (same as Temu). 'cattype' => 'marketplace' points the tree browser at the
    // imported Walmart taxonomy.
    'prepare_category' => array(
        'label' => '{#i18n:formfields_walmart__prepare_variationgroups#}',
        'name' => 'variationgroups',
        'type' => 'walmart_categoryselect',
        'subfields' => array(
            'variationgroups.value' => array(
                'label' => '{#i18n:formfields_walmart__prepare_variationgroups#}',
                'name' => 'variationgroups.value',
                'type' => 'walmart_categoryselect',
                'cattype' => 'marketplace',
            ),
        ),
    ),
    // Same picker, second entry on purpose: the Apply form's 'category' group and
    // the Attributes-Matching tab's 'variations' group point at their own field so
    // either can be tuned without moving the other (Temu keeps the pair for the
    // same reason). formgroups_walmart__prepare_variations references this key.
    'prepare_variationgroups' => array(
        'label' => '{#i18n:formfields_walmart__prepare_variationgroups#}',
        'name' => 'variationgroups',
        'type' => 'walmart_categoryselect',
        'subfields' => array(
            'variationgroups.value' => array(
                'label' => '{#i18n:formfields_walmart__prepare_variationgroups#}',
                'name' => 'variationgroups.value',
                'type' => 'walmart_categoryselect',
                'cattype' => 'marketplace',
                'value' => null,
            ),
        ),
    ),
    // ── Apply form: details (one product, or the variants of one master) ──
    'prepare_description' => array(
        'i18n' => '{#i18n:formfields_walmart__prepare_description#}',
        'name' => 'Description',
        'type' => 'wysiwyg',
        'singleproduct' => true,
    ),
    'prepare_mainimage' => array(
        'i18n' => '{#i18n:formfields_walmart__prepare_mainimage#}',
        'name' => 'MainImage',
        'type' => 'imageselect',
        'singleproduct' => true,
    ),
    'prepare_images' => array(
        'i18n' => '{#i18n:formfields_walmart__prepare_images#}',
        'name' => 'Images',
        'type' => 'imagemultipleselect',
        'singleproduct' => true,
    ),
    // ── Apply form: the product-type-independent matching block (product
    // name, brand, key features, MSRP, barcode + type, country of origin,
    // shipping weight, lag time); its rows come from the API
    // (GetCategoryIndependentAttributes) and render with the React matching.
    'prepare_category_independent_attributes' => array(
        'i18n' => '',
        'name' => 'prepare_category_independent_attributes',
        'type' => 'fieldwalmart',
    ),
    'prepare_saveaction' => array(
        'name' => 'saveaction',
        'type' => 'submit',
        'value' => 'save',
        'position' => 'right',
    ),
    'prepare_resetaction' => array(
        'name' => 'resetaction',
        'type' => 'submit',
        'value' => 'reset',
        'position' => 'left',
    ),
));
