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

MLSetting::gi()->add('formgroups_walmart__account', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__account#}',),
    'fields' => array(
        'oauth.token' => '{#setting:formfields_walmart__oauth.token#}',
        'lang' => '{#setting:formfields_walmart__lang#}',
    ),
));

MLSetting::gi()->add('formgroups_walmart__prepare', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__prepare#}'),
    'fields' => array(
        // prepare defaults (walmart_prepareDefaultsFields) - preselected in the prepare form
        'countryoforigin' => '{#setting:formfields_walmart__countryoforigin#}',
        'fulfillmentlagtime' => '{#setting:formfields_walmart__fulfillmentlagtime#}',
        // ordinary config key, read when key features come from the meta description
        'prepare.bulletpointseparator' => '{#setting:formfields_walmart__prepare.bulletpointseparator#}',
    ),
));

MLSetting::gi()->add('formgroups_walmart__quantity', array(
    // Own legend key: 'formgroups_legend_quantity' is only translated by the Otto and Metro
    // modules, so the Walmart tab showed the raw key.
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__quantity#}'),
    'fields' => array(
        'quantity' => '{#setting:formfields__quantity#}',
        'maxquantity' => '{#setting:formfields__maxquantity#}',
    )
));

MLSetting::gi()->add('formgroups_walmart__orderimport', array(
    // Own legend key on purpose: the generic 'formgroups__orderimport' is only
    // translated in Es and Fr, so an English shop renders a French legend.
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__orderimport#}'),
    'fields' => array(
        // 'importactive' is a container: the import on/off radio plus the
        // import-since date. Both are reported to the API as Orders.Import /
        // Orders.Import.Start, where they also gate the pending-order stock
        // reservation of the inventory sync.
        'importactive' => '{#setting:formfields__importactive#}',
        'customergroup' => '{#setting:formfields__customergroup#}',
        'orderimport.shop' => '{#setting:formfields__orderimport.shop#}',
        'orderimport.walmartpromotionsdiscount' => '{#setting:formfields_walmart__orderimport.walmartpromotionsdiscount#}',
    ),
));

// "VAT on Non-Shop Items" (as Temu, Otto) under its own "Sales Tax" legend (as
// METRO): the API sends the products with Tax false, so the base Normalize gives
// them this rate.
MLSetting::gi()->add('formgroups_walmart__tax', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__tax#}'),
    'fields' => array(
        'mwst.fallback' => '{#setting:formfields_walmart__mwst.fallback#}',
    ),
));

MLSetting::gi()->add('formgroups_walmart__orderstatusimport', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__orderstatusimport#}'),
    'fields' => array(
        'orderstatus.open' => '{#setting:formfields_walmart__orderstatus.open#}',
    ),
));

// Own section, always visible: the payment and shipping method an imported
// order gets in the shop (as on the Temu order tab).
MLSetting::gi()->add('formgroups_walmart__paymentandshipping', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__paymentandshipping#}'),
    'fields' => array(
        'orderimport.paymentmethod' => '{#setting:formfields_walmart__orderimport.paymentmethod#}',
        'orderimport.shippingmethod' => '{#setting:formfields_walmart__orderimport.shippingmethod#}',
    ),
));

// Shop status -> Walmart (base SyncOrderStatus); the keys are the
// base keys the base service reads
MLSetting::gi()->add('formgroups_walmart__orderstatus', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__orderstatus#}'),
    'fields' => array(
        'orderstatus.sync' => '{#setting:formfields_walmart__orderstatus.sync#}',
        'orderstatus.shipped' => '{#setting:formfields_walmart__orderstatus.shipped#}',
        'orderstatus.carrier.default' => '{#setting:formfields_walmart__orderstatus.carrier.default#}',
        'orderstatus.cancelled' => '{#setting:formfields_walmart__orderstatus.cancelled#}',
        'orderstatus.cancelreason' => '{#setting:formfields_walmart__orderstatus.cancelreason#}',
    ),
));

MLSetting::gi()->add('formgroups_walmart__prepare_details', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__prepare_details#}'),
    'fields' => array(
        'description' => '{#setting:formfields_walmart__prepare_description#}',
        'mainimage' => '{#setting:formfields_walmart__prepare_mainimage#}',
        'images' => '{#setting:formfields_walmart__prepare_images#}',
    ),
));

// The fields every item needs whatever its product type, as an attribute
// matching block (rendered by View/widget/form/fieldwalmart.php).
MLSetting::gi()->add('formgroups_walmart__prepare_category_independent_attributes', array(
    'type' => 'fieldwalmart',
    'field' => array(
        'name' => 'prepare_category_independent_attributes',
    ),
));

MLSetting::gi()->add('formgroups_walmart__prepare_category', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__prepare_category#}'),
    'fields' => array(
        'category' => '{#setting:formfields_walmart__prepare_category#}',
    ),
));

MLSetting::gi()->add('formgroups_walmart__prepare_variationmatching', array(
    'type' => 'ajaxfieldset',
    'field' => array(
        'name' => 'variationmatching',
        'type' => 'ajax',
    ),
));

MLSetting::gi()->add('formgroups_walmart__prepare_variations', array(
    'legend' => array('i18n' => '{#i18n:formgroups_walmart__prepare_variations#}'),
    'fields' => array(
        'variationgroups' => '{#setting:formfields_walmart__prepare_variationgroups#}',
    ),
));

MLSetting::gi()->add('formgroups_walmart__prepare_action', array(
    'legend' => array(
        'classes' => array(),
    ),
    'row' => array(
        'template' => 'action-row-row-row',
    ),
    'fields' => array(
        'saveaction' => '{#setting:formfields_walmart__prepare_saveaction#}',
        'resetaction' => '{#setting:formfields_walmart__prepare_resetaction#}',
    ),
));
