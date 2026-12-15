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

MLSetting::gi()->add('formgroups_temu__account', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__account#}',),
    'fields' => array(
        'oauth.token' => '{#setting:formfields_temu__oauth.token#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__prepare', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__prepare#}'),
    'fields' => array(
//        'prepare.status' => '{#setting:formfields__prepare.status#}',
//        'vat' => '{#setting:formfields_temu__vat#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__upload', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__upload#}'),
    'fields' => array(
//        'checkin.status' => '{#setting:formfields__checkin.status#}',
        'lang' => '{#setting:formfields_temu__lang#}',
//        'imagesize' => '{#setting:formfields_temu__imagesize#}',
    ),
));

//MLSetting::gi()->add('formgroups_temu__additionalsettings', array(
//   'legend' => array('i18n' => '{#i18n:formgroups_temu__additionalsettings#}',),
//   'fields' => array(
//       'warehouseid' => array(
//           'i18n' => '{#i18n:formfields_temu__warehouseid#}',
//           'name' => 'warehouseid',
//           'type' => 'string',
//           'default' => '1'
//       ),
//   )
//));

MLSetting::gi()->add('formgroups_temu__shipping', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__shipping#}'),
    'fields' => array(
        'upload.costtemplateid' => '{#setting:formfields_temu__upload.costtemplateid#}',
        'upload.shipmentlimitday' => '{#setting:formfields_temu__upload.shipmentlimitday#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__pricealign', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__pricealign#}'),
    'fields' => array(
        'price.alignvariants' => '{#setting:formfields_temu__price.alignvariants#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__quantity', array(
    'legend' => array('i18n' => '{#i18n:formgroups_legend_quantity#}'),
    'fields' => array(
        'quantity' => '{#setting:formfields__quantity#}',
        'maxquantity' => '{#setting:formfields__maxquantity#}',
    )
));

MLSetting::gi()->add('formgroups_temu__orderimport', array(
    'legend' => array('i18n' => '{#i18n:formgroups__orderimport#}'),
    'fields' => array(
        'importactive' => '{#setting:formfields__importactive#}',
        'customergroup' => '{#setting:formfields__customergroup#}',
        'orderimport.shop' => '{#setting:formfields__orderimport.shop#}',
        'orderimport.blacklisting' => '{#setting:formfields_temu__orderimport.blacklisting#}',
        'orderimport.temupromotionsdiscount' => '{#setting:formfields_temu__orderimport.temupromotionsdiscount#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__orderstatusimport', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__orderstatusimport#}'),
    'fields' => array(
        'orderstatus.open' => '{#setting:formfields_temu__orderstatus.open#}',
    ),
));

MLSetting::gi()->add('formgroups_temu_paymentandshipping', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__paymentandshipping#}'),
    'fields' => array(
        'orderimport.paymentmethod' => '{#setting:formfields_temu__orderimport.paymentmethod#}',
        'orderimport.shippingmethod' => '{#setting:formfields_temu__orderimport.shippingmethod#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__orderstatus', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__orderstatus#}'),
    'fields' => array(
        'orderstatus.sync' => '{#setting:formfields__orderstatus.sync#}',
        'orderstatus.shipped' => '{#setting:formfields_temu__orderstatus.shipped#}',
        'orderstatus.canceled' => '{#setting:formfields_temu__orderstatus.canceled#}',
        // 'orderstatus.cancelreason' => '{#setting:formfields_temu__orderstatus.cancelreason#}', // FEAT-017: disabled, currently only "Out of Stock" supported
    ),
));

// FEAT-019-P09: Split shipment config into separate fieldsets for clarity
MLSetting::gi()->add('formgroups_temu__fulfillment', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__fulfillment#}'),
    'fields' => array(
        'orderstatus.temu.usebuyshipping' => '{#setting:formfields_temu__orderstatus.temu.usebuyshipping#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__shipment_general', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__shipment_general#}'),
    'fields' => array(
        'orderstatus.temu.warehouseid' => '{#setting:formfields_temu__orderstatus.temu.warehouseid#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__selffulfilled_settings', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__selffulfilled_settings#}'),
    'fields' => array(
        'orderstatus.standardshipping' => '{#setting:formfields_temu__orderstatus.carrier#}',
    ),
));

MLSetting::gi()->add('formgroups_temu__buyshipping_defaults', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__buyshipping_defaults#}'),
    'cssclasses' => array('temu-buyshipping-fieldset'),
    'fields' => array(
        'orderstatus.temu.buyshipping.weight' => '{#setting:formfields_temu__orderstatus.temu.buyshipping.weight#}',
        'orderstatus.temu.buyshipping.dimensions' => '{#setting:formfields_temu__orderstatus.temu.buyshipping.dimensions#}',
        'orderstatus.temu.buyshipping.shiplater' => '{#setting:formfields_temu__orderstatus.temu.buyshipping.shiplater#}',
        'orderstatus.temu.buyshipping.logisticstype' => '{#setting:formfields_temu__orderstatus.temu.buyshipping.logisticstype#}',
    ),
));

// ==================== PREPARE FORM FIELDGROUPS ====================

/**
 * Prepare Details Group
 * Contains title info, description, and image selection fields
 */
MLSetting::gi()->add('formgroups_temu__prepare_details', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__prepare_details#}'),
    'fields' => array(
        'Title' => '{#setting:formfields_temu__prepare_title#}',
        'Description' => '{#setting:formfields_temu__prepare_description#}',
        'Image' => '{#setting:formfields_temu__prepare_image#}',
    ),
));

/**
 * Prepare General Settings Group
 */
MLSetting::gi()->add('formgroups_temu__prepare_general', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__prepare_general#}'),
    'fields' => array(
    ),
));

/**
 * Prepare Category Selection Group
 * Contains Temu marketplace category selector
 */
MLSetting::gi()->add('formgroups_temu__prepare_category', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__prepare_category#}'),
    'fields' => array(
        'category' => '{#setting:formfields_temu__prepare_category#}',
    ),
));

/**
 * Prepare Action Buttons Group
 * Save and Reset buttons for the prepare form
 */
MLSetting::gi()->add('formgroups_temu__prepare_action', array(
    'legend' => array(
        'classes' => array(),
    ),
    'row' => array(
        'template' => 'action-row-row-row',
    ),
    'fields' => array(
        'saveaction' => '{#setting:formfields_temu__prepare_saveaction#}',
        'resetaction' => '{#setting:formfields_temu__prepare_resetaction#}',
    ),
));

/**
 * Variation Matching Group (AJAX)
 * Loads variation matching form via AJAX based on selected category
 */
MLSetting::gi()->add('formgroups_temu__prepare_variationmatching', array(
    'type' => 'ajaxfieldset',
    'field' => array(
        'name' => 'variationmatching',
        'type' => 'ajax',
    ),
));

/**
 * Category Independent Attributes Group
 * Attributes that apply regardless of category selection
 */
MLSetting::gi()->add('formgroups_temu__prepare_category_independent_attributes', array(
    'type' => 'fieldtemu',
    'field' => array(
        'name' => 'prepare_category_independent_attributes',
    ),
));

/**
 * Prepare Variations Group
 * Category selector for variation groups
 */
MLSetting::gi()->add('formgroups_temu__prepare_variations', array(
    'legend' => array('i18n' => '{#i18n:formgroups_temu__prepare_variations#}'),
    'fields' => array(
        'variationgroups' => '{#setting:formfields_temu__prepare_variationgroups#}',
    ),
));

