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

MLSetting::gi()->add('formfields_temu', array(
    'oauth.token' => array(
        'i18n' => '{#i18n:temu_config_account__field__oauth.token#}',
        'name' => 'oauth.token',
        'type' => 'temu_token',
    ),
    'vat' => array(
        'name' => 'vat',
        'type' => 'matching',
        'required' => true
    ),
    'lang' => array(
        'i18n' => '{#i18n:formfields_temu__lang#}',
        'name' => 'lang',
        'type' => 'select',
        'default' => '',
    ),
    'mwst' => array(
        'i18n' => '{#i18n:formfields_temu__mwst#}',
        'name' => 'mwst',
        'type' => 'string',
    ),
    'shippingtype' => array(
        'i18n' => '{#i18n:formfields_temu__shippingtype#}',
        'name' => 'shippingtype',
        'type' => 'select',
    ),
    'orderstatus.open' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.open#}',
        'name' => 'orderstatus.open',
        'type' => 'select',
    ),
    'orderimport.blacklisting' => array(
        'i18n' => '{#i18n:formfields_temu__orderimport.blacklisting#}',
        'name' => 'orderimport.blacklisting',
        'type' => 'bool',
        'default' => false,
    ),
    'orderimport.temupromotionsdiscount' => array(
        'name' => 'orderimport.temupromotionsdiscount',
        'type' => 'temu_promotions_settings',
        'subfields' => array(
            'temu' => array(
                'name' => 'orderimport.temupromotionsdiscount.temu_sku',
                'type' => 'string',
                'default' => '__TEMU_DISCOUNT__',
            ),
            'seller' => array(
                'name' => 'orderimport.temupromotionsdiscount.seller_sku',
                'type' => 'string',
                'default' => '__SELLER_DISCOUNT__',
            ),
        ),
    ),
    'orderstatus.temu.usebuyshipping' => array(
        'i18n'    => '{#i18n:formfields_temu__orderstatus.temu.usebuyshipping#}',
        'name'    => 'orderstatus.temu.usebuyshipping',
        'type' => 'bool',
        'default' => false,
    ),
    'orderstatus.temu.buyshipping.weight' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.temu.buyshipping.weight#}',
        'name' => 'orderstatus.temu.buyshipping.weight',
        'type' => 'subFieldsContainer',
        'cssclasses' => array('temu-buyshipping-field'),
        'subfields' => array(
            'value' => array(
                'name' => 'orderstatus.temu.buyshipping.weightamount',
                'type' => 'string',
                'default' => '1',
            ),
            'unit' => array(
                'name' => 'orderstatus.temu.buyshipping.weightunit',
                'type' => 'select',
                'default' => 'KILOGRAM',
            ),
        ),
    ),
    'orderstatus.temu.buyshipping.dimensions' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.temu.buyshipping.dimensions#}',
        'name' => 'orderstatus.temu.buyshipping.dimensions',
        'type' => 'subFieldsContainer',
        'cssclasses' => array('temu-buyshipping-field'),
        'subfields' => array(
            'length' => array(
                'name' => 'orderstatus.temu.buyshipping.length',
                'type' => 'string',
                'default' => '30',
            ),
            'width' => array(
                'name' => 'orderstatus.temu.buyshipping.width',
                'type' => 'string',
                'default' => '20',
            ),
            'height' => array(
                'name' => 'orderstatus.temu.buyshipping.height',
                'type' => 'string',
                'default' => '15',
            ),
            'unit' => array(
                'name' => 'orderstatus.temu.buyshipping.dimensionunit',
                'type' => 'select',
                'default' => 'CENTIMETER',
            ),
        ),
    ),
    'orderstatus.temu.buyshipping.shiplater' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.temu.buyshipping.shiplater#}',
        'name' => 'orderstatus.temu.buyshipping.shiplater',
        'type' => 'bool',
        'default' => false,
        'cssclasses' => array('temu-buyshipping-field'),
    ),
    'orderstatus.temu.buyshipping.logisticstype' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.temu.buyshipping.logisticstype#}',
        'name' => 'orderstatus.temu.buyshipping.logisticstype',
        'type' => 'select',
        'default' => 'Standard',
        'cssclasses' => array('temu-buyshipping-field'),
    ),
    'orderstatus.temu.warehouseid' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.temu.warehouseid#}',
        'name' => 'orderstatus.temu.warehouseid',
        'type' => 'select',
    ),
    'orderstatus.carrier' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.standardshipping#}',
        'name' => 'orderstatus.sendcarrier',
        'type' => 'selectwithtmatchingoption',
        'cssclasses' => array('temu-selffulfilled-field'),
        'subfields' => array(
            'select' => '{#setting:formfields_temu__orderstatus.sendcarrier.select#}',
            'matching' => '{#setting:formfields_temu__orderstatus.sendcarrier.duplicate#}'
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
            'string' => array('name' => 'orderimport.paymentmethod.name', 'type' => 'string', 'default' => 'temu',)
        ),
    ),
    'orderimport.shippingmethod' => array(
        'i18n'      => '{#i18n:formfields__orderimport.shippingmethod#}',
        'name'      => 'orderimport.shippingmethod',
        'type'      => 'selectwithtextoption',
        'subfields' => array(
            'select' => array('name' => 'orderimport.shippingmethod', 'type' => 'select'),
            'string' => array('name' => 'orderimport.shippingmethod.name', 'type' => 'string', 'default' => 'Temu',)
        ),
    ),
    'orderstatus.shipped' => array(
        'i18n' => '{#i18n:formfields__orderstatus.shipped#}',
        'name' => 'orderstatus.shipped',
        'type' => 'select',
    ),
    'orderstatus.canceled' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.canceled#}',
        'name' => 'orderstatus.canceled',
        'type' => 'select',
    ),
    'orderstatus.cancelreason' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.cancelreason#}',
        'name' => 'orderstatus.cancelreason',
        'type' => 'select',
    ),
    'orderstatus.return' => array(
        'i18n' => '{#i18n:formfields_temu__orderstatus.return#}',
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

    // ==================== SHIPPING CONFIG FIELDS ====================

    'upload.costtemplateid' => array(
        'i18n' => '{#i18n:formfields_temu__upload.costtemplateid#}',
        'name' => 'upload.costtemplateid',
        'type' => 'select',
    ),
    'upload.shipmentlimitday' => array(
        'i18n' => '{#i18n:formfields_temu__upload.shipmentlimitday#}',
        'name' => 'upload.shipmentlimitday',
        'type' => 'select',
        'default' => '1',
    ),

    'price.alignvariants' => array(
        'i18n' => '{#i18n:formfields_temu__price.alignvariants#}',
        'name' => 'price.alignvariants',
        'type' => 'select',
        'default' => 'disabled',
    ),

    // ==================== PREPARE FORM FIELDS ====================

    /**
     * Title information field (Temu auto-generates titles from attributes)
     */
    'prepare_title' => array(
        'i18n' => '{#i18n:formfields_temu__prepare_title#}',
        'name' => 'Title',
        'type' => 'string',
        'singleproduct' => true,
    ),

    /**
     * Product description field with WYSIWYG editor
     * Max 10,000 characters for Temu
     */
    'prepare_description' => array(
        'i18n' => '{#i18n:formfields_temu__prepare_description#}',
        'name' => 'Description',
        'type' => 'wysiwyg',
        'singleproduct' => true,
    ),

    /**
     * Multiple image selection for product gallery
     * Temu requires at least 1 image per SKU; the selected images are also sent as detail images (max 49)
     * Image requirements: 1:1 ratio >= 800x800px (non-apparel) or 3:4 ratio >= 1340x1785px (apparel)
     */
    'prepare_image' => array(
        'i18n' => '{#i18n:formfields_temu__prepare_image#}',
        'name' => 'Images',
        'type' => 'imagemultipleselect',
        'singleproduct' => true,
    ),

    /**
     * Main product image selection
     */
    'prepare_mainimage' => array(
        'i18n' => '{#i18n:formfields_temu__prepare_mainimage#}',
        'name' => 'MainImage',
        'type' => 'imageselect',
        'singleproduct' => true,
    ),

    /**
     * Temu category selection widget
     * Only leaf categories can be selected
     */
    'prepare_category' => array(
        'label' => '{#i18n:formfields_temu__prepare_variationgroups#}',
        'name' => 'variationgroups',
        'type' => 'temu_categoryselect',
        'subfields' => array(
            'variationgroups.value' => array(
                'label' => '{#i18n:formfields_temu__prepare_variationgroups#}',
                'name' => 'variationgroups.value',
                'type' => 'temu_categoryselect',
                'cattype' => 'marketplace'
            ),
        ),
    ),

    /**
     * Save action button
     */
    'prepare_saveaction' => array(
        'name' => 'saveaction',
        'type' => 'submit',
        'value' => 'save',
        'position' => 'right',
    ),

    /**
     * Reset action button
     */
    'prepare_resetaction' => array(
        'name' => 'resetaction',
        'type' => 'submit',
        'value' => 'reset',
        'position' => 'left',
    ),

    /**
     * Variation groups category selector
     */
    'prepare_variationgroups' => array(
        'label' => '{#i18n:formfields_temu__prepare_variationgroups#}',
        'name' => 'variationgroups',
        'type' => 'temu_categoryselect',
        'subfields' => array(
            'variationgroups.value' => array(
                'label' => '{#i18n:formfields_temu__prepare_variationgroups#}',
                'name' => 'variationgroups.value',
                'type' => 'temu_categoryselect',
                'cattype' => 'marketplace',
                'value' => null
            ),
        ),
    ),

    /**
     * Category independent attributes field
     */
    'prepare_category_independent_attributes' => array(
        'i18n' => '',
        'name' => 'prepare_category_independent_attributes',
        'type' => 'fieldtemu',
    ),

    /**
     * Image size configuration
     */
    'imagesize' => array(
        'i18n' => '{#i18n:formfields_temu__imagesize#}',
        'name' => 'imagesize',
        'type' => 'select',
        'default' => '2000',
    ),
));
