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
 * (c) 2010 - 2014 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
if (ML::isInstalled()) {
    MLSettingRegistry::gi()->addJs(array(
        'debugFunctions.js',
        'jquery-4.0.0.min.js',
        'jquery-ui-1.14.2.custom.min.js',
        'jquery-ui-i18n.js',
        'jquery.timers-1.2.js',
        'jquery.blockUI.js',
        'jquery.ba-throttle-debounce.js',
        'jquery.noconflict.js',
        'magnalister.global.ajax.js',
        'magnalister.modal.js',
        'magnalister.translation.modal.js',
        'magnalister_general.js',
        'misc-old.js',
        'loading-timer.js',
        'close-message.js',
        'magnalister.serializedform.js',
        'magnalister.preparedtimestamp.js',
        'magnalister.prepareform.recursive.ajax.js',
        'magnalister.productoverrides.js'
    ), false); // false to make sure all these items appear at the beginning of the list.
               // All other js files will depend on those loaded here.
} else {
    MLSetting::gi()->add('aInstallJs',array(
        'jquery-4.0.0.min.js',
        'jquery.noconflict.js',
        'magnalister.global.ajax.js',
        'magnalister.modal.js'
    ), true);
}
