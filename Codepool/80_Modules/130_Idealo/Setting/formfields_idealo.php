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

/**
 * all fields include i18n directly
 * @see ../Codepool/90_System/Form/Setting/formfields.php
 */
MLSetting::gi()->add('formfields_idealo', array(
    'shippingcountry' => array(
        'i18n' => '{#i18n:formfields_idealo__shippingcountry#}',
        'name' => 'shippingcountry',
        'type' => 'select',
    ),
    'shippingmethodandcost' => array(
        // Used in the item-preparation form. Wrapped in an "optional" type so it gets a
        // "use from configuration" checkbox (like Shipping Time). The checkbox is keyed on the
        // 'shippingcost' column (optional.name); when unchecked the ShippingCost/ShippingCostMethod
        // columns are stored as null and the upload falls back to the configuration values.
        'i18n' => '{#i18n:formfields_idealo__shippingmethodandcost#}',
        'name' => 'shippingmethodandcost',
        'type' => 'optional',
        'optional' => array(
            'name' => 'shippingcost',
            'defaultvalue' => true,
            'field' => array(
                'type' => 'selectwithtextoption',
            ),
        ),
        'cssClasses' => array('autoWidth'),
        'subfields' => array(
            'select' => '{#setting:formfields_idealo__shippingcostmethod#}',
            'string' => '{#setting:formfields_idealo__shippingcost#}',
        ),
    ),
    'shippingmethodandcostprepare' => array(
        'i18n' => '{#i18n:formfields_idealo__shippingmethodandcostprepare#}',
        'name' => 'shippingmethodandcost',
        'type' => 'selectwithtextoption',
        'cssClasses' => array('autoWidth'),
        'subfields' => array(
            'select' => '{#setting:formfields_idealo__shippingcostmethod#}',
            'string' => '{#setting:formfields_idealo__shippingcost#}',
        ),
    ),
    'shippingcostmethod' => array(
        'i18n' => array('label' => ''),
        'name' => 'shippingcostmethod',
        'type' => 'select',
        // Only used as a subfield of the combined "shippingmethodandcost" field. The ShippingCostMethod
        // prepare column is nullable (for "use from configuration"), which would otherwise make this
        // subfield auto-wrap into its own optional control; the parent field provides the single checkbox.
        'autooptional' => false,
        'values' => array(
            '__ml_lump' => array(
                'textoption' => true,
                'title' => '{#i18n:formfields_idealo__shippingcostmethod__values____ml_lump#}'
            ),
            '__ml_weight' => array(
                'textoption' => false,
                'title' => '{#i18n:formfields_idealo__shippingcostmethod__values____ml_weight#}'
            ),
        ),
    ),
    'shippingcost' => array(
        'i18n' => array('label' => ''),
        'name' => 'shippingcost',
        'type' => 'string',
        'default' => '0.00',
        // Only used as a subfield of the combined "shippingmethodandcost" field. The ShippingCost prepare
        // column is nullable (for "use from configuration"); without this it would auto-wrap into its own
        // optional control inside the combined field. The parent field provides the single checkbox.
        'autooptional' => false,
    ),
    'paymentmethod' => array(
        'i18n' => '{#i18n:formfields_idealo__paymentmethod#}',
        'name' => 'paymentmethod',
        'type' => 'multipleselect',
        'values' => '{#i18n:formfields_idealo__paymentmethod__values#}',
    ),
    'access.inventorypath' => array(
        'i18n' => '{#i18n:formfields_idealo__access.inventorypath#}',
        'name' => 'access.inventorypath',
        'type' => 'information',
    ),
    'shippingtime' => array(
        'i18n' => '{#i18n:formfields_idealo__shippingtime#}',
        'name' => 'shippingtime',
        'type' => 'shippingtime',
        //        'type' => 'selectwithtextoption',
        'subfields' => array(
            'select' => '{#setting:formfields_idealo__shippingtimetype#}',
            'string' => '{#setting:formfields_idealo__shippingtimevalue#}',
        ),
    ),
    'shippingtimetype' => array(
        'i18n' => array(
            'label' => '',
            'values' => '{#i18n:formfields_idealo__shippingtimetype__values#}'
        ),
        'name' => 'shippingtimetype',
        'type' => 'select',
    ),
    'shippingtimevalue' => array(
        'i18n' => array('label' => '',),
        'name' => 'shippingtimevalue',
        'type' => 'string',
    ),
    'shippingtimeproductfield' => array(
        'i18n'   => '{#i18n:formfields_idealo__shippingtimeproductfield#}',
        'name'   => 'shippingtimeproductfield',
        'type'   => 'am_attributesselect',
        'expert' => true,
    ),
    'deposittype' => array(
        'i18n' => array('label' => ''),
        'name' => 'deposittype',
        'matching' => 'noMatching',
        'type' => 'am_attributesselect',
    ),
    'depositmatching' => array(
        'i18n' => array('label' => ''),
        'name' => 'depositmatching',
        'type' => 'duplicate',
    ),
    'depositvalue' => array(
        'i18n' => '{#i18n:formfields_idealo__depositmethod_freetext#}',
        'name' => 'depositvalue',
        'type' => 'string',
        'placeholder' => '7.50',
    ),
    'depositmethod' => array(
        'i18n' => '{#i18n:formfields_idealo__depositmethod#}',
        'name' => 'depositmethod',
        'type' => 'selectwithtmatchingoption',
        'subfields' => array(
            'select' => '{#setting:formfields_idealo__deposittype#}',
            'matching' => '{#setting:formfields_idealo__depositmatching#}',
            'freetext' => '{#setting:formfields_idealo__depositvalue#}',
        ),
    ),
    'prepare_deposit' => array(
        'i18n' => '{#i18n:formfields_idealo__prepare_deposit#}',
        'name' => 'deposit',
        'type' => 'deposit',
        'subfields' => array(
            'select' => '{#setting:formfields_idealo__deposittype#}',
            'matching' => '{#setting:formfields_idealo__depositmatching#}',
            'freetext' => '{#setting:formfields_idealo__depositvalue#}',
        ),
    ),
    'campaignlink' => array(
        'i18n' => '{#i18n:formfields_idealo__campaignlink#}',
        'name' => 'campaignlink',
        'type' => 'string',
    ),
    'campaignparametername' => array(
        'i18n' => '{#i18n:formfields_idealo__campaignparametername#}',
        'name' => 'campaignparametername',
        'type' => 'string',
        'default' => 'mlcampaign',
        'expert' => true,
    ),
    'prepare_title' => array(
        'i18n' => '{#i18n:formfields_idealo__prepare_title#}',
        'name' => 'Title',
        'type' => 'string',
        'singleproduct' => true,
    ),
    'prepare_description' => array(
        'i18n' => '{#i18n:formfields_idealo__prepare_description#}',
        'name' => 'Description',
        'type' => 'wysiwyg',
        'singleproduct' => true,
    ),
    'prepare_image' => array(
        'i18n' => '{#i18n:formfields_idealo__prepare_image#}',
        'name' => 'Image',
        'type' => 'imagemultipleselect',
        'singleproduct' => true,
    ),
    'currency' => [
        'i18n' => '{#i18n:formfields_idealo__currency#}',
        'name' => 'currency',
        'type' => 'select',
    ],
    // idealo item condition -> uploaded as "conditionType" (always submitted, defaults to NEW)
    // autooptional=false: the prepare column is nullable, but this field is never "use from configuration" /
    // "don't apply" - it always shows a value (per-item -> configuration default -> NEW), so suppress the
    // auto-generated optional checkbox that a nullable column would otherwise add in the prepare form.
    'itemconditiontype' => array(
        'i18n' => '{#i18n:formfields_idealo__itemconditiontype#}',
        'name' => 'itemConditionType',
        'type' => 'select',
        'default' => 'NEW',
        'autooptional' => false,
        'values' => '{#i18n:formfields_idealo__itemconditiontype__values#}',
    ),
    // idealo specific condition -> uploaded as "condition" (always submitted, defaults to EXCELLENT)
    'itemcondition' => array(
        'i18n' => '{#i18n:formfields_idealo__itemcondition#}',
        'name' => 'itemCondition',
        'type' => 'select',
        'default' => 'EXCELLENT',
        'autooptional' => false,
        'values' => '{#i18n:formfields_idealo__itemcondition__values#}',
    ),
    // idealo "freeReturnDays" -> submitted on top level. Pre-filled in configuration/preparation
    // (default 14). autooptional=false: nullable column, but never a "use from configuration" control.
    'freereturndays' => array(
        'i18n' => '{#i18n:formfields_idealo__freereturndays#}',
        'name' => 'freeReturnDays',
        'type' => 'string',
        'default' => '14',
        'autooptional' => false,
        'placeholder' => '14',
    ),
    // idealo "eec_spectrum" -> submitted on top level. Pre-filled in configuration/preparation (default A-G).
    'eecspectrum' => array(
        'i18n' => '{#i18n:formfields_idealo__eecspectrum#}',
        'name' => 'eecSpectrum',
        'type' => 'string',
        'default' => 'A-G',
        'autooptional' => false,
        'placeholder' => 'A-G',
    ),
    // idealo "eec_efficiencyClass" -> submitted on top level. Per-item only (no configuration default).
    'eecefficiencyclass' => array(
        'i18n' => '{#i18n:formfields_idealo__eecefficiencyclass#}',
        'name' => 'eecEfficiencyClass',
        'type' => 'string',
        'placeholder' => 'A',
    ),
    // idealo "eec_labelUrl" -> submitted on top level. Per-item only.
    'eeclabelurl' => array(
        'i18n' => '{#i18n:formfields_idealo__eeclabelurl#}',
        'name' => 'eecLabelUrl',
        'type' => 'string',
        'placeholder' => 'https://example.com/label.jpg',
    ),
    // idealo "eec_dataSheetUrl" -> submitted on top level. Per-item only.
    'eecdatasheeturl' => array(
        'i18n' => '{#i18n:formfields_idealo__eecdatasheeturl#}',
        'name' => 'eecDataSheetUrl',
        'type' => 'string',
        'placeholder' => 'https://example.com/datasheet.pdf',
    ),
    // idealo "eec_version" -> submitted on top level. Per-item only.
    'eecversion' => array(
        'i18n' => '{#i18n:formfields_idealo__eecversion#}',
        'name' => 'eecVersion',
        'type' => 'string',
        'placeholder' => '0',
    ),
    // Preparation-form variants of the two pre-filled fields: identical field, but the help text omits
    // the "pre-filled in configuration / adjustable per item" note, which is only relevant in the config.
    'freereturndaysprepare' => array(
        'i18n' => '{#i18n:formfields_idealo__freereturndaysprepare#}',
        'name' => 'freeReturnDays',
        'type' => 'string',
        'default' => '14',
        'autooptional' => false,
        'placeholder' => '14',
    ),
    'eecspectrumprepare' => array(
        'i18n' => '{#i18n:formfields_idealo__eecspectrumprepare#}',
        'name' => 'eecSpectrum',
        'type' => 'string',
        'default' => 'A-G',
        'autooptional' => false,
        'placeholder' => 'A-G',
    ),
));
