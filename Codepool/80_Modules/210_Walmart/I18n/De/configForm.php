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

MLI18n::gi()->walmart_config_account_title = 'Konto';
MLI18n::gi()->add('walmart_config_account', array(
    'field' => array(
        'oauth.token' => array('label' => 'Walmart-Verbindung'),
        'lang' => array('label' => 'Sprache'),
    ),
), false);
MLI18n::gi()->walmart_config_prepare_title = 'Vorbereiten';
MLI18n::gi()->walmart_config_pricestock_title = 'Preis & Bestand';
MLI18n::gi()->walmart_config_order_title = 'Bestellungen';
// Config-tab field labels resolve from this namespace, not from formfields_walmart
// (a flat formfields key carries no ['label'], so the form falls through to here).
MLI18n::gi()->add('walmart_config_order', array(
    'field' => array(
        'orderstatus.open' => array(
            'label' => 'Bestellstatus (Webshop)',
            'help' => '<p>Der Status, den eine importierte Walmart-Bestellung in Ihrem Shop bekommt.</p><p>Walmart hat die Zahlung bereits eingezogen, die Bestellung kann also versendet werden.</p><p>WooCommerce: Eine bezahlte Bestellung kann nicht im Status "Zahlung ausstehend" bleiben - eine mit diesem Status importierte Bestellung bekommt "In Bearbeitung".</p>',
        ),
        'orderimport.paymentmethod' => array(
            'label' => 'Zahlart der Bestellungen',
            'help' => '<p>Die Zahlungsart, die importierte Walmart-Bestellungen in Ihrem Shop bekommen: eine Zahlungsart Ihres Shops oder ein eigener Name (Standard: "Walmart").</p><p>Walmart hat die Zahlung bereits eingezogen. Die Zahlungsart steht auf Rechnungen und erscheint, wenn die Bestellung später im Shop oder in einer Warenwirtschaft bearbeitet wird.</p>',
        ),
        'orderimport.shippingmethod' => array(
            'label' => 'Versandart der Bestellungen',
            'help' => '<p>Die Versandart, die importierte Walmart-Bestellungen in Ihrem Shop bekommen: eine Versandart Ihres Shops oder ein eigener Name (Standard: "Walmart").</p><p>Sie steht auf Rechnungen und Lieferscheinen und erscheint, wenn die Bestellung später im Shop oder in einer Warenwirtschaft bearbeitet wird. Den Versanddienstleister, den Walmart erfährt, legt "Versanddienstleister" in der Bestellstatus-Synchronisation fest.</p>',
        ),
        'orderimport.walmartpromotionsdiscount' => array(
            'label' => 'Walmart Werbeaktion',
            'help' => '<p>Wird ein Produkt auf Walmart mit einem Rabatt verkauft - einem von Walmart finanzierten Coupon oder einem Rabatt, den Sie selbst tragen (Verk&auml;ufer-Rabatt) -, ber&uuml;cksichtigt magnalister dies beim Bestellimport:</p>
                <p>Dabei werden Walmart-Rabatt und Verk&auml;ufer-Rabatt jeweils als eigene Produktpositionen an der Bestellung im Webshop hinterlegt.</p>
                <p>Hierzu legt magnalister die Bestellposition mit der vordefinierten Artikelnummer (SKU) an, die hier im rechten Eingabefeld hinterlegt ist. Standardm&auml;&szlig;ig haben wir folgende SKUs vordefiniert:</p>
                <ul>
                    <li>Walmart-Rabatt: "__WALMART_COUPON__"</li>
                    <li>Verk&auml;ufer-Rabatt: "__WALMART_DISCOUNT__"</li>
                </ul>
                <p>Sie k&ouml;nnen diese SKUs jederzeit &uuml;berschreiben und eigene Bezeichnungen hinterlegen.</p>
                <p><strong>Wichtiger Hinweis:</strong> Stellen Sie bei der Vergabe eigener SKUs sicher, dass diese nicht identisch zu SKUs bestehender Shop-Produkte sind, da sonst an diesen Produkten ungewollt der Bestand beim Bestellimport einer Werbeaktion reduziert wird.</p>',
        ),
        'orderimport.walmartpromotionsdiscount.walmart_sku' => array(
            'label' => 'Walmart-Rabatt Artikelnummer',
        ),
        'orderimport.walmartpromotionsdiscount.seller_sku' => array(
            'label' => 'Verk&auml;ufer-Rabatt Artikelnummer',
        ),
    ),
), false);

// Price & Stock tab: the shared price fields (formgroups__genericprice) read these per-module
// keys - Otto and Temu define their own. Without them the tab showed "MLI18n: missing value"
// for the price row and another marketplace's name in the decimal-amount help.
MLI18n::gi()->{'formfields__price__label'} = 'Preis';
MLI18n::gi()->{'formfields__price__help'} = 'Geben Sie einen prozentualen oder fest definierten Preis-Auf- oder -Abschlag an. Abschlag mit vorgesetztem Minus-Zeichen.';
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = 'Nachkommastelle';
MLI18n::gi()->{'formfields__price.signal__hint'} = 'Nachkommastelle';
MLI18n::gi()->{'formfields__price.signal__help'} = 'Dieses Textfeld wird beim Übermitteln der Daten zu Walmart als Nachkommastelle an Ihrem Preis übernommen.<br/><br/><strong>Beispiel:</strong><br/>Wert im Textfeld: 99<br/>Preis-Ursprung: 5.58<br/>Finales Ergebnis: 5.99<br/><br/>Die Funktion hilft insbesondere bei prozentualen Preis-Auf-/Abschlägen.<br/>Lassen Sie das Feld leer, wenn Sie keine Nachkommastelle übermitteln wollen.<br/>Das Eingabe-Format ist eine ganzstellige Zahl mit max. 2 Ziffern.';
