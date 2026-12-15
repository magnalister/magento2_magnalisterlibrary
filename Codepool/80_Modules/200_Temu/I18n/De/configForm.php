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

MLI18n::gi()->temu_config_account_title = 'Zugangsdaten';
MLI18n::gi()->add('temu_config_account', array(
    'legend' => array(
        'account' => 'Zugangsdaten',
        'tabident' => 'Tab',
    ),
    'field' => array(
        'tabident' => array(
            'label' => '{#i18n:ML_LABEL_TAB_IDENT#}',
            'help' => '{#i18n:ML_TEXT_TAB_IDENT#}'
        ),
        'oauth.token' => array(
            'label' => 'Temu-Zugang',
            'help' => '
                <p>Klicken Sie auf den Button, um Ihr Temu-Verkäuferkonto mit magnalister zu verbinden.</p>
                <p>Sie werden zum Temu Seller Central weitergeleitet, wo Sie magnalister den Zugriff auf Ihr Verkäuferkonto autorisieren können.</p>
                <strong>Wichtig:</strong>
                <ul>
                    <li>Wählen Sie vor dem Verbinden Ihre Region/Land aus - dies bestimmt den API-Endpunkt und die Währung</li>
                    <li>Sie müssen als Temu-Verkäufer registriert sein, bevor Sie sich verbinden können</li>
                    <li>Die Autorisierung ist ein Jahr gültig und wird automatisch erneuert</li>
                </ul>
                <p><strong>Verbindungsstatus:</strong></p>
                <ul>
                    <li><span style="color: green;">Grün</span> = Erfolgreich verbunden</li>
                    <li><span style="color: orange;">Orange</span> = Token läuft bald ab - bitte erneut verbinden</li>
                    <li><span style="color: red;">Rot</span> = Token abgelaufen - erneute Verbindung erforderlich</li>
                </ul>
            ',
        ),
    ),
), false);

MLI18n::gi()->add('temu_config_prepare__field__vat', array(
    'label' => 'MwSt.',
    'help' => 'Sie müssen mindestens eine MwSt. im Shopsystem definiert haben',
    'hint' => '',
    'matching' => array(
        'titlesrc' => 'Shop-Steuerklassen',
        'titledst' => 'Temu-Steuercodes',
    )
));

MLI18n::gi()->temu_config_account_prepare = 'Artikelvorbereitung';
MLI18n::gi()->add('temu_config_prepare', array(
    'legend' => array(
        'prepare' => 'Artikelvorbereitung',
        'pictures' => 'Einstellungen für Bilder',
        'shipping' => 'Versand',
        'upload' => 'Artikelupload',
    ),
    'field' => array(
        'freightforwarding' => array(
            'label' => 'Lieferung per Spedition',
            'help' => '',
        ),
        'processingtime' => array(
            'label' => 'Bearbeitungszeit',
            'help' => 'Geben Sie hier an, wie viele Werktage von der Bestellung durch den Kunden bis zum Erhalt des Pakets vergehen',
        ),
        'shippingtype' => array(
            'label' => 'Versandart',
            'help' => 'Geben Sie die Versandart ein. Verfügbare Werte: PARCEL und FORWARDER',
        ),
    )
), false);

MLI18n::gi()->temu_config_account_sync = 'Preis und Lager';
MLI18n::gi()->temu_config_account_orderimport = 'Bestellungen';
MLI18n::gi()->temu_config_account_fulfillment = 'Fulfillment';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_title = 'Retourentracking-Schlüssel';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group'} = 'Freitextfelder';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group_value'} = 'Mit magnalister-Freitextfeld bei spezifischer Bestellung zuordnen';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_info = 'Für den Standard-Versandservice ist auf dem Temu-Marktplatz ein "Retourentracking-Schlüssel" erforderlich. Da das Shopsystem solche Felder nicht standardmäßig bereitstellt, müssen wir es einem benutzerdefinierten Feld zuordnen.';

MLI18n::gi()->add('temu_config_order', array(
    'legend' => array(
        'orderimport' => 'Grundeinstellungen Bestellimport',
        'mwst' => 'MwSt.',
        'orderstatusimport' => 'Bestellstatus: Import (Marktplatz zu Shop)',
        'paymentandshipping' => 'Zahlungs- und Versandart der Bestellungen',
        'orderstatus' => 'Bestellstatus: Synchronisation (Shop zu Marktplatz)',
    ),
    'field' => array(
        'importactive' => array(
            'label' => 'Import aktivieren',
        ),
        'orderimport.blacklisting' => array(
            'label' => 'Kunden-E-Mails unterdr&uuml;cken',
            'help' => 'Aktivieren Sie diese Option, um zu verhindern, dass Ihr Shop Bestellbest&auml;tigungs- und Versandbenachrichtigungs-E-Mails an Temu-Kunden sendet. Empfohlen, um doppelte Benachrichtigungen zu vermeiden, da Temu die gesamte Kundenkommunikation &uuml;bernimmt.',
        ),
        'orderimport.temupromotionsdiscount' => array(
            'label' => 'Temu Werbeaktion',
            'help' => '<p>Sie haben die M&ouml;glichkeit, im Temu Seller Center Werbeaktionen in Form von Temu- oder Verk&auml;ufer-Rabatten anzulegen. Wird ein Produkt auf Temu mit einem entsprechenden Rabatt verkauft, so ber&uuml;cksichtigt magnalister dies beim Bestellimport:</p>
                <p>Dabei werden Temu-Rabatt und Verk&auml;ufer-Rabatt im Rahmen des Bestellimports jeweils als eigene Produktpositionen an der Bestellung im Webshop hinterlegt.</p>
                <p>Hierzu legt magnalister die Bestellposition mit der vordefinierten Artikelnummer (SKU) an, die hier im rechten Eingabefeld hinterlegt ist. Standardm&auml;&szlig;ig haben wir folgende SKUs vordefiniert:</p>
                <ul>
                    <li>Temu-Rabatt: "__TEMU_DISCOUNT__"</li>
                    <li>Verk&auml;ufer-Rabatt: "__SELLER_DISCOUNT__"</li>
                </ul>
                <p>Sie k&ouml;nnen diese SKUs jederzeit &uuml;berschreiben und eigene Bezeichnungen hinterlegen.</p>
                <p><strong>Wichtiger Hinweis:</strong> Stellen Sie bei der Vergabe eigener SKUs sicher, dass diese nicht identisch zu SKUs bestehender Shop-Produkte sind, da sonst an diesen Produkten ungewollt der Bestand beim Bestellimport einer Werbeaktion reduziert wird.</p>',
        ),
        'orderimport.temupromotionsdiscount.temu_sku' => array(
            'label' => 'Temu-Rabatt Artikelnummer',
        ),
        'orderimport.temupromotionsdiscount.seller_sku' => array(
            'label' => 'Verk&auml;ufer-Rabatt Artikelnummer',
        ),
        'orderstatus.temu.usebuyshipping' => array(
            'label' => 'Buy Shipping verwenden, wenn von Temu zugewiesen',
            'help'  => 'Temu weist jeder Bestellung automatisch einen Versandtyp zu: <b>Buy Shipping</b> oder <b>Eigenversand</b>.<br><br>Wenn diese Option <b>aktiviert</b> ist, verarbeitet magnalister jede Bestellung gem&auml;&szlig; dem von Temu zugewiesenen Versandtyp. Bei Buy-Shipping-Bestellungen erstellt Temu das Versandlabel zu <b>verg&uuml;nstigten, von Temu verhandelten Versandtarifen</b>, die in der Regel g&uuml;nstiger sind als ein selbst gekauftes Label. Sie k&ouml;nnen das Label entweder direkt in magnalister &uuml;ber den Tab <b>{#i18n:ML_Temu_Shippinglabel#}</b> oder im Temu Seller Center kaufen. Die Labelgeb&uuml;hr wird dem Temu-Konto des Verk&auml;ufers belastet.<br><br>Wenn diese Option <b>nicht aktiviert</b> ist (Standard), erzwingt magnalister f&uuml;r alle Bestellungen den Eigenversand, unabh&auml;ngig von der Temu-Zuweisung. Sie m&uuml;ssen f&uuml;r jede Bestellung eine eigene Sendungsverfolgungsnummer und einen Versanddienstleister angeben und den Versand au&szlig;erhalb von Temu organisieren (und bezahlen).',
        ),
        'orderstatus.temu.buyshipping.weight' => array(
            'label' => 'Standard-Paketgewicht',
            'help' => 'Standardgewicht f&uuml;r den Buy-Shipping-Labelkauf. Geben Sie den Gewichtswert ein und w&auml;hlen Sie die Einheit.',
        ),
        'orderstatus.temu.buyshipping.weightunit' => array(
            'label' => 'Einheit',
        ),
        'orderstatus.temu.buyshipping.weightamount' => array(
            'label' => 'Gewicht',
        ),
        'orderstatus.temu.buyshipping.dimensions' => array(
            'label' => 'Standard-Paketma&szlig;e (L &times; B &times; H)',
            'help' => 'Standard-Paketma&szlig;e (L&auml;nge &times; Breite &times; H&ouml;he) f&uuml;r den Buy-Shipping-Labelkauf.',
        ),
        'orderstatus.temu.buyshipping.length' => array(
            'label' => 'L&auml;nge',
        ),
        'orderstatus.temu.buyshipping.width' => array(
            'label' => 'Breite',
        ),
        'orderstatus.temu.buyshipping.height' => array(
            'label' => 'H&ouml;he',
        ),
        'orderstatus.temu.buyshipping.dimensionunit' => array(
            'label' => 'Einheit',
        ),
        'orderstatus.temu.buyshipping.shiplater' => array(
            'label' => 'Sp&auml;ter versenden',
            'help' => 'Wenn aktiviert, wird das Versandlabel gekauft, aber das Paket nicht sofort als versendet markiert. Sie m&uuml;ssen den Versand separat best&auml;tigen. Ohne Best&auml;tigung best&auml;tigt Temu automatisch nach 48 Stunden.',
        ),
        'orderstatus.temu.buyshipping.logisticstype' => array(
            'label' => 'Bevorzugter Logistiktyp',
            'help' => 'W&auml;hlen Sie den bevorzugten Logistik-Servicetyp f&uuml;r Buy-Shipping-Bestellungen.',
        ),
        'orderstatus.temu.warehouseid' => array(
            'label' => 'Lager-ID',
            'help' => 'W&auml;hlen Sie das Temu-Lager f&uuml;r Versandbest&auml;tigungen aus. Diese Lager-ID wird mit jeder Versandbest&auml;tigung an Temu gesendet.',
        ),
    )
));

MLI18n::gi()->{'temu_config_order__legend__orderstatusimport'} = 'Bestellstatus: Import (Marktplatz zu Shop)';
MLI18n::gi()->{'temu_config_order__legend__paymentandshipping'} = 'Zahlungs- und Versandart der Bestellungen';
MLI18n::gi()->{'temu_config_order__legend__orderstatus'} = 'Bestellstatus: Synchronisation (Shop zu Marktplatz)';

MLI18n::gi()->{'formgroups_temu__orderstatusimport'} = 'Bestellstatus: Import (Marktplatz zu Shop)';
MLI18n::gi()->{'formgroups_temu__paymentandshipping'} = 'Zahlungs- und Versandart der Bestellungen';
MLI18n::gi()->{'formgroups_temu__orderstatus'} = 'Bestellstatus: Synchronisation (Shop zu Marktplatz)';
MLI18n::gi()->{'formgroups_temu__fulfillment'} = 'Buy Shipping verwenden';
MLI18n::gi()->{'formgroups_temu__shipment_general'} = 'Allgemeine Versandeinstellungen';
MLI18n::gi()->{'formgroups_temu__selffulfilled_settings'} = 'Einstellungen f&uuml;r Eigenversand';
MLI18n::gi()->{'formgroups_temu__buyshipping_defaults'} = 'Buy-Shipping-Standardwerte';

MLI18n::gi()->temu_config_general_autosync = 'Automatische Synchronisierung per CronJob (empfohlen)';
MLI18n::gi()->temu_config_general_nosync = 'keine Synchronisierung';

MLI18n::gi()->temu_configform_orderstatus_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);

MLI18n::gi()->temu_configform_orderimport_payment_values = array(
    'textfield' => array(
        'title' => 'Aus Textfeld',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Zahlart von {#setting:currentMarketplaceName#} übernehmen',
    ),
);

MLI18n::gi()->temu_configform_orderimport_shipping_values = array(
    'textfield' => array(
        'title' => 'Aus Textfeld',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Versandart von {#setting:currentMarketplaceName#} übernehmen',
    ),
);

MLI18n::gi()->{'temu_config_carrier_option_group_marketplace_carrier'} = 'Marktplatz-unterst&uuml;tzte Versanddienstleister ausw&auml;hlen:';
MLI18n::gi()->{'temu_config_carrier_option_group_additional_option'} = 'Weitere Optionen:';
MLI18n::gi()->{'temu_config_carrier_option_matching_option'} = 'Marktplatz-unterst&uuml;tzte Versanddienstleister mit den im Shopsystem definierten Versanddienstleistern zuordnen';
MLI18n::gi()->{'temu_config_carrier_matching_title_marketplace_carrier'} = 'Marktplatz-unterst&uuml;tzte Versanddienstleister';
MLI18n::gi()->{'temu_config_carrier_matching_title_shop_carrier'} = 'Im Shopsystem definierte Versanddienstleister (Versandmodul)';

MLI18n::gi()->{'formgroups_legend_quantity'} = 'Lagerbestand';
MLI18n::gi()->{'formfields__price__label'} = 'Preis';

// added labels because of warning on WooCommerce
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = '';

MLI18n::gi()->{'formfields__price__hint'} = '<span style="color: red">Der unter &bdquo;Artikelvorbereitung&ldquo; ausgew&auml;hlte Versandzuschlag wird zum hier definierten Preis addiert</span>';
MLI18n::gi()->{'formfields__price__help'} = 'Geben Sie einen prozentualen oder festen Preisaufschlag oder Rabatt ein. Rabatt mit Minuszeichen davor.<br><br><span style="color: red">Der unter &bdquo;Artikelvorbereitung&ldquo; ausgew&auml;hlte Versandzuschlag wird zum hier definierten Preis addiert</span>';
MLI18n::gi()->{'formfields__stocksync.tomarketplace__help'} = '
            Hinweis: Temu unterst&uuml;tzt nur &bdquo;verf&uuml;gbar&ldquo; und &bdquo;nicht verf&uuml;gbar&ldquo; f&uuml;r Ihre Angebote.<br />
            <br />
            Bestand Shop > 0 = verf&uuml;gbar auf {#i18n:sModuleNameTemu#}<br />
            Bestand Shop < 1 = nicht verf&uuml;gbar auf {#i18n:sModuleNameTemu#}<br />
            <br />
            <br />
            Funktion:<br />
            Automatische Synchronisation per CronJob (empfohlen)<br />
            <br />
            <br />
            Die Funktion &bdquo;Automatische Synchronisation per CronJob&ldquo; pr&uuml;ft den Shop-Bestand alle 4 Stunden*<br />
            <br />
            <br />
            Bei diesem Verfahren werden die Datenbankwerte auf &Auml;nderungen gepr&uuml;ft. Die neuen Daten werden auch dann &uuml;bermittelt, wenn die &Auml;nderungen durch ein Warenwirtschaftssystem vorgenommen wurden.<br />
            <br />
            Sie k&ouml;nnen Bestands&auml;nderungen manuell synchronisieren, indem Sie auf die entsprechende Schaltfl&auml;che in der magnalister-Kopfzeile klicken, links neben dem Ameisen-Logo.<br />
            <br />
            Zus&auml;tzlich k&ouml;nnen Sie Bestands&auml;nderungen synchronisieren, indem Sie einen eigenen CronJob auf folgenden Shop-Link setzen:<br />
            <i>{#setting:sSyncInventoryUrl#}</i><br />
            <br />
            Eigene CronJob-Aufrufe, die eine Viertelstunde &uuml;berschreiten, werden blockiert.<br />
            <br />
            <br />
            Hinweis: Die Konfigurationswerte &bdquo;Konfiguration&ldquo; &rarr; &bdquo;Voreinstellungen&ldquo; ...<br />
            <br />
            &rarr; &bdquo;Bestelllimit pro Tag&ldquo; und<br />
            &rarr; &bdquo;Shop-Bestand&ldquo;<br />
            werden ber&uuml;cksichtigt.
';

MLI18n::gi()->{'sTemu_automatically'} = '-- automatisch zuordnen --';

MLI18n::gi()->{'temu_config_matching_options'} = 'Matching-Optionen';
MLI18n::gi()->{'temu_config_matching_shop_values'} = 'Shop-Werte';
MLI18n::gi()->{'temu_config_matching_temu_values'} = 'Temu-Werte';

MLI18n::gi()->temu_config_account_price = 'Preisberechnung';
MLI18n::gi()->temu_config_account_emailtemplate = 'Promotion-E-Mail Template';
MLI18n::gi()->temu_config_account_producttemplate = 'Produkt Template';
MLI18n::gi()->temu_configform_orderstatus_cancelreason = array(
    '1' => 'Kein Bestand',
    '2' => 'Verdacht auf Sammelerstattung',
    '3' => 'Falsche Adresse',
);
MLI18n::gi()->temu_configform_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_stocksync_values = array(
    'rel' => 'Bestellung reduziert Shop-Lagerbestand (empfohlen)',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricesync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricaandstock_deliverytime = 'Kein Matching';

MLI18n::gi()->temu_config_sync_inventory_import = array(
    'true' => 'Ja',
    'false' => 'Nein'
);

MLI18n::gi()->temu_config_account_emailtemplate_sender = 'Beispiel-Shop';
MLI18n::gi()->temu_config_account_emailtemplate_sender_email = 'beispiel@onlineshop.de';
MLI18n::gi()->temu_config_account_emailtemplate_subject = 'Ihre Bestellung bei #SHOPURL#';
MLI18n::gi()->temu_config_producttemplate_content = '<p>#TITLE#</p>'.
    '<p>#ARTNR#</p>'.
    '<p>#SHORTDESCRIPTION#</p>'.
    '<p>#PICTURE1#</p>'.
    '<p>#PICTURE2#</p>'.
    '<p>#PICTURE3#</p>'.
    '<p>#DESCRIPTION#</p>';
MLI18n::gi()->temu_config_emailtemplate_content = '
 <style><!--
body {
    font: 12px sans-serif;
}
table.ordersummary {
	width: 100%;
	border: 1px solid #e8e8e8;
}
table.ordersummary td {
	padding: 3px 5px;
}
table.ordersummary thead td {
	background: #cfcfcf;
	color: #000;
	font-weight: bold;
	text-align: center;
}
table.ordersummary thead td.name {
	text-align: left;
}
table.ordersummary tbody tr.even td {
	background: #e8e8e8;
	color: #000;
}
table.ordersummary tbody tr.odd td {
	background: #f8f8f8;
	color: #000;
}
table.ordersummary td.price,
table.ordersummary td.fprice {
	text-align: right;
	white-space: nowrap;
}
table.ordersummary tbody td.qty {
	text-align: center;
}
--></style>
<p>Hallo #FIRSTNAME# #LASTNAME#,</p>
<p>vielen Dank f&uuml;r Ihre Bestellung! Sie haben &uuml;ber #MARKETPLACE# in unserem Shop folgendes bestellt:</p>
#ORDERSUMMARY#
<p>Zuz&uuml;glich etwaiger Versandkosten.</p>
<p>&nbsp;</p>
<p>Mit freundlichen Gr&uuml;&szlig;en,</p>
<p>Ihr Online-Shop-Team</p>';

// ==================== P11: Versandeinstellungen ====================

MLI18n::gi()->{'formgroups_temu__shipping'} = 'Versandeinstellungen';

MLI18n::gi()->add('temu_config_prepare__field__upload.costtemplateid', array(
    'label' => 'Versandkostenvorlage',
    'help' => 'W&auml;hlen Sie die Versandkostenvorlage f&uuml;r den Produktupload. Vorlagen werden in Ihrem Temu Seller Center verwaltet.',
));

MLI18n::gi()->add('temu_config_prepare__field__upload.shipmentlimitday', array(
    'label' => 'Versandfrist (Tage)',
    'help' => 'Maximale Anzahl Tage zwischen Bestelleingang und Versand. 0 = gleicher Tag, 1 = n&auml;chster Tag, 2 = innerhalb von 2 Tagen.',
));

MLI18n::gi()->{'temu_config_upload_shipmentlimitday_0'} = 'Gleicher Tag (0 Tage)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_1'} = 'N&auml;chster Tag (1 Tag)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_2'} = 'Innerhalb von 2 Tagen';

MLI18n::gi()->add('temu_config_priceandstock__field__price.alignvariants', array(
    'label' => 'Variantenpreise einer Farbe angleichen',
    'help' => 'Bei Bekleidung verlangt Temu, dass alle Gr&ouml;&szlig;en einer Farbe denselben Preis haben; sonst lehnt Temu den Upload ab (Fehler 150010086). Mit dieser Einstellung erhalten alle Gr&ouml;&szlig;en einer Farbe auf Temu einen gemeinsamen Preis. Ihre Shop-Preise &auml;ndern sich nicht.<br><br><b>Deaktiviert</b>: Jede Gr&ouml;&szlig;e beh&auml;lt ihren eigenen Preis.<br><b>H&ouml;chster Preis der Farbe</b>: Alle Gr&ouml;&szlig;en erhalten den h&ouml;chsten Preis ihrer Farbe. G&uuml;nstigere Gr&ouml;&szlig;en werden teurer, unter Umst&auml;nden &uuml;ber eine zugeordnete UVP oder den von Temu vorgeschlagenen Preis.<br><b>Niedrigster Preis der Farbe</b>: Alle Gr&ouml;&szlig;en erhalten den niedrigsten Preis ihrer Farbe. Teurere Gr&ouml;&szlig;en werden g&uuml;nstiger, was Ihre Marge verringert.<br>Beispiel: Rot S 80 &euro;, M 85 &euro;, L 95 &euro; &rarr; H&ouml;chster: 95 &euro; f&uuml;r alle drei; Niedrigster: 80 &euro; f&uuml;r alle drei.<br><br>Betroffen sind nur Produkte, die in einer Bekleidungskategorie vorbereitet sind; bereiten Sie alle Varianten eines Produkts in derselben Kategorie vor. Der h&ouml;chste bzw. niedrigste Preis wird aus den Gr&ouml;&szlig;en der Farbe ermittelt, die auf Temu sind oder gerade hochgeladen werden.<br><br>Die Preise werden beim Upload und beim Preisabgleich angeglichen. Wenn Sie die Einstellung aktivieren oder &auml;ndern, werden Ihre Angebote auf Temu daher beim n&auml;chsten Preisabgleich aktualisiert.',
));

MLI18n::gi()->{'temu_config_price_alignvariants_disabled'} = 'Deaktiviert';
MLI18n::gi()->{'temu_config_price_alignvariants_highest'} = 'H&ouml;chster Preis der Farbe';
MLI18n::gi()->{'temu_config_price_alignvariants_lowest'} = 'Niedrigster Preis der Farbe';

MLI18n::gi()->{'temu_pricealign_badge'} = 'Farbpreis {#price#} ({#mode#})';
MLI18n::gi()->{'temu_pricealign_mode_highest'} = 'h&ouml;chster der Farbe';
MLI18n::gi()->{'temu_pricealign_mode_lowest'} = 'niedrigster der Farbe';
MLI18n::gi()->{'temu_pricealign_checkin_marker'} = 'Farbpreis ({#mode#}): Diese Gr&ouml;&szlig;e wird mit demselben Preis wie die anderen Gr&ouml;&szlig;en ihrer Farbe hochgeladen.';
MLI18n::gi()->{'temu_pricealign_upload_mixed_categories'} = 'Die Farbpreise des Produkts {#product#} wurden nicht angeglichen: Seine Varianten sind teils in Bekleidungs- und teils in anderen Kategorien vorbereitet. Bereiten Sie das ganze Produkt in einer Kategorie vor.';

MLI18n::gi()->{'formfields__importactive__hint'} = '';

// Versandlabel-Status (Bestelldetails) — FEAT-019-P05
MLI18n::gi()->{'ShippingLabel'} = 'Versandlabel';
MLI18n::gi()->{'temu_order_label_pending'} = 'Warte auf Temu...';
MLI18n::gi()->{'temu_order_label_creating'} = 'Wird erstellt...';
MLI18n::gi()->{'temu_order_label_ready'} = 'Download wird vorbereitet...';
MLI18n::gi()->{'temu_order_label_cached'} = 'Versandlabel herunterladen';
MLI18n::gi()->{'temu_order_label_error'} = 'Fehler';

// Mandatory fulfillment configuration for order status sync
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_CARRIER_REQUIRED = 'Die Bestellstatus-Synchronisation ist aktiv: Bitte wählen Sie einen Versanddienstleister aus (in jedem Versandmodus erforderlich). Ohne Versanddienstleister können keine Versandbestätigungen an Temu übermittelt werden.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_REQUIRED = 'Die Bestellstatus-Synchronisation ist aktiv: Bitte wählen Sie ein Lager aus. Ohne Lager können keine Versandbestätigungen an Temu übermittelt werden.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_UNAVAILABLE = 'Die Liste der Temu-Lager konnte nicht geladen werden. Es ist daher keine Auswahl möglich – bitte prüfen Sie die Verbindung zu Ihrem Temu-Konto und laden Sie die Seite erneut. Solange kein Lager ausgewählt ist, werden keine Versandbestätigungen an Temu übermittelt.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_NONE_IN_ACCOUNT = 'In diesem Temu-Konto ist kein Lager hinterlegt. Bitte legen Sie zuerst im Temu Seller Center ein Lager an; danach können Sie es hier auswählen. Solange kein Lager ausgewählt ist, werden keine Versandbestätigungen an Temu übermittelt.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_LOGISTICSTYPE_REQUIRED = 'Die Bestellstatus-Synchronisation ist mit Buy Shipping aktiv: Bitte wählen Sie einen Versandtyp (Logistics Type) aus. Ohne diesen können keine Versandbestätigungen an Temu übermittelt werden.';
