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

MLSetting::gi()->add('temu_config_account', array(
    'tabident' => '{#setting:formgroups__tabident#}',
    'account' => '{#setting:formgroups_temu__account#}',
), false);

MLSetting::gi()->add('temu_config_prepare', array(
    'prepare' => '{#setting:formgroups_temu__prepare#}',
    'upload' => '{#setting:formgroups_temu__upload#}',
    'shipping' => '{#setting:formgroups_temu__shipping#}',
), false);

MLSetting::gi()->add('temu_config_priceandstock', array(
    'price' => '{#setting:formgroups__genericprice#}',
    'pricealign' => '{#setting:formgroups_temu__pricealign#}',
    'quantity' => '{#setting:formgroups_temu__quantity#}',
    'sync' => '{#setting:formgroups__sync#}',
), false);

MLSetting::gi()->add('temu_config_order', array(
    'orderimport' => '{#setting:formgroups_temu__orderimport#}',
    'mwst' => '{#setting:formgroups__mwst#}',
    'orderstatusimport' => '{#setting:formgroups_temu__orderstatusimport#}',
    'paymentandshipping' => '{#setting:formgroups_temu_paymentandshipping#}',
    'orderstatus' => '{#setting:formgroups_temu__orderstatus#}',
    'fulfillment' => '{#setting:formgroups_temu__fulfillment#}',
    'buyshipping_defaults' => '{#setting:formgroups_temu__buyshipping_defaults#}',
    'shipment_general' => '{#setting:formgroups_temu__shipment_general#}',
    'selffulfilled_settings' => '{#setting:formgroups_temu__selffulfilled_settings#}',
), false);
