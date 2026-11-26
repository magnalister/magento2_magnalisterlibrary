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
 * (c) 2010 - 2024 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLSetting::gi()->add('formfields_obi', array(
    'country' => array(
        'i18n' => '{#i18n:formfields_obi__country#}',
        'name' => 'country',
        'type' => 'select',
        'default' => 'de',
        'required' => true,
    ),
    'vat' => array(
        'name' => 'vat',
        'type' => 'matching',
        'required' => true
    ),
    'lang' => array(
        'i18n' => '{#i18n:formfields_obi__lang#}',
        'name' => 'lang',
        'type' => 'select',
        'default' => '',
    ),
    'delivery' => array(
        'i18n' => '{#i18n:formfields_obi__delivery#}',
        'name' => 'delivery',
        'type' => 'subFieldsContainer',
        'subfields' => array(
            'deliverytype' => array(
                'i18n' => '{#i18n:formfields_obi__deliverytype#}',
                'name' => 'deliverytype',
                'type' => 'select'
            ),
            'deliverytime' => array(
                'i18n' => '{#i18n:formfields_obi__deliverytime#}',
                'name' => 'deliverytime',
                'type' => 'select'
            ),
        ),
    ),
    'deliverytime' => array(
        'i18n' => '{#i18n:formfields_obi__deliverytime#}',
        'name' => 'deliverytime',
        'type' => 'subFieldsContainer',
        'subfields' => array(
            'shop' => array(
                'i18n' => array('label' => 'Attributsmatching'),
                'name' => 'deliverytime',
                'type' => 'am_attributesselect',
                'values' => array()
            ),
            'default' => array(
                'i18n' => '{#i18n:formfields_obi__deliverytime_default#}',
                'name' => 'deliverytime_default',
                'type' => 'select',
                'values' => array(),
                'default' => '3'
            ),
        ),
    ),
    'mwst' => array(
        'i18n' => '{#i18n:formfields_obi__mwst#}',
        'name' => 'mwst',
        'type' => 'string',
    ),
    'deliverytype_config' => array(
        'i18n' => '{#i18n:formfields_obi__deliverytype_config#}',
        'name' => 'deliverytype',
        'type' => 'select',
        'required' => true,
    ),
    'deliverytime_config' => array(
        'i18n' => '{#i18n:formfields_obi__deliverytime_config#}',
        'name' => 'deliverytime_preparedefault',
        'type' => 'select',
    ),
    'prepare_deliverytype' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_deliverytype#}',
        'name' => 'deliverytype',
        'type' => 'select',
    ),
    'prepare_deliverytime' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_deliverytime#}',
        'name' => 'deliverytime',
        'type' => 'select',
    ),
    'orderstatus.open' => array(
        'i18n' => '{#i18n:formfields_obi__orderstatus.open#}',
        'name' => 'orderstatus.open',
        'type' => 'select',
    ),
    'orderstatus.carrier' => array(
        'i18n' => '{#i18n:formfields_obi__orderstatus.standardshipping#}',
        'name' => 'orderstatus.sendcarrier',
        'type' => 'selectwithtmatchingoption',
        'subfields' => array(
            'select' => '{#setting:formfields_obi__orderstatus.sendcarrier.select#}',
            'matching' => '{#setting:formfields_obi__orderstatus.sendcarrier.duplicate#}'
        ),
    ),
    'orderstatus.sendcarrier.select' => array(
        'i18n' => array('label' => '',),
        'name' => 'orderstatus.sendcarrier.select',
        'required' => true,
        'matching' => 'sendCarrierMatching', //must be the same as value defined in ConfigData key value for matching
        'type' => 'am_attributesselect'
    ),
    'orderimport.paymentmethod' => array(
        'i18n'      => '{#i18n:formfields__orderimport.paymentmethod#}',
        'name'      => 'orderimport.paymentmethod',
        'type'      => 'selectwithtextoption',
        'subfields' => array(
            'select' => array('name' => 'orderimport.paymentmethod', 'type' => 'select'),
            'string' => array('name' => 'orderimport.paymentmethod.name', 'type' => 'string', 'default' => 'obi',)
        ),
        'expert'    => true,
    ),
    'orderimport.shippingmethod' => array(
        'i18n'      => '{#i18n:formfields__orderimport.shippingmethod#}',
        'name'      => 'orderimport.shippingmethod',
        'type'      => 'selectwithtextoption',
        'subfields' => array(
            'select' => array('name' => 'orderimport.shippingmethod', 'type' => 'select'),
            'string' => array('name' => 'orderimport.shippingmethod.name', 'type' => 'string', 'default' => 'Obi',)
        ),
        'expert'    => true,
    ),
    'orderstatus.shipped' => array(
        'i18n' => '{#i18n:formfields__orderstatus.shipped#}',
        'name' => 'orderstatus.shipped',
        'type' => 'select',
    ),
    'orderstatus.canceled' => array(
        'i18n' => '{#i18n:formfields__orderstatus.canceled#}',
        'name' => 'orderstatus.canceled',
        'type' => 'select',
    ),
    'orderstatus.cancelreason' => array(
        'i18n' => '{#i18n:formfields_obi__orderstatus.cancelreason#}',
        'name' => 'orderstatus.cancelreason',
        'type' => 'select',
    ),
    'orderstatus.return' => array(
        'i18n' => '{#i18n:formfields_obi__orderstatus.return#}',
        'name' => 'orderstatus.return',
        'type' => 'select',
    ),
    'orderstatus.sendcarrier.duplicate' => array(
        'i18n' => array('label' => '', ),
        'name' => 'orderstatus.sendcarrier.duplicate',
        'norepeat_included' => true,
        'type' => 'duplicate',
        'duplicate' => array(
            'field' => array(
                'type' => 'subFieldsContainer'
            )
        ),
        'subfields' => array(
            array(
                'i18n' => array('label' => ''),
                'name' => 'orderstatus.sendcarrier.matching',
                'breakbefore' => true,
                'type' => 'matchingcarrier',
                'cssclasses' => array('tableHeadCarrierMatching')
            ),
        ),
    ),
    // prepare formfields
    'prepare_ean' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_ean#}',
        'name' => 'EAN',
        'type' => 'string',
        'singleproduct' => true,
    ),
    'prepare_brand' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_brand#}',
        'name' => 'Brand',
        'type' => 'obi_brand_select2',
        'singleproduct' => true,
    ),
    'prepare_title' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_title#}',
        'name' => 'Title',
        'type' => 'string',
        'singleproduct' => true,
    ),
    'prepare_description' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_description#}',
        'name' => 'Description',
        'type' => 'wysiwyg',
        'singleproduct' => true,
    ),
    'prepare_image' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_image#}',
        'name' => 'Images',
        'type' => 'imagemultipleselect',
        'singleproduct' => true,
    ),
    'prepare_mainimage' => array(
        'i18n' => '{#i18n:formfields_obi__prepare_mainimage#}',
        'name' => 'MainImage',
        'type' => 'imageselect',
        'singleproduct' => true,
    ),
    'prepare_category' => array(
        'label' => '{#i18n:formfields_obi__prepare_variationgroups#}',
        'name' => 'variationgroups',
        'type' => 'categoryselect',
        'subfields' => array(
            'variationgroups.value' => array(
                'label' => '{#i18n:formfields_obi__prepare_variationgroups#}',
                'name' => 'variationgroups.value',
                'type' => 'categoryselect',
                'cattype' => 'marketplace'
            ),
        ),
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
    'prepare_variationgroups' => array(
        'label' => '{#i18n:formfields_obi__prepare_variationgroups#}',
        'name' => 'variationgroups',
        'type' => 'categoryselect',
        'subfields' => array(
            'variationgroups.value' => array(
                'label' => '{#i18n:formfields_obi__prepare_variationgroups#}',
                'name' => 'variationgroups.value',
                'type' => 'categoryselect',
                'cattype' => 'marketplace',
                'value' => null
            ),
        ),
    ),
    'prepare_category_independent_attributes' => array(
        'i18n' => '',
        'name' => 'prepare_category_independent_attributes',
        'type' => 'fieldobi',
    ),
));
