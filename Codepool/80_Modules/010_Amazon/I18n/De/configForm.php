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

MLI18n::gi()->amazon_config_carrier_other = 'Andere';
MLI18n::gi()->amazon_config_general_mwstoken_help = '
Bitte tragen Sie hier Ihre die Amazon Marktplatz-ID ein, welche Sie auf dem jeweiligen Amazon Marketplace beantragen können.<br>
<br>
Eine Anleitung, um den MWS Token zu beantragen finden Sie unter dem folgenden FAQ Artikel:<br>
<a href="https://otrs.magnalister.com/otrs/public.pl?Action=PublicFAQZoom;ItemID=997" title="Amazon Token" target="_blank">Wie beantragt man den Amazon Token?</a>';
MLI18n::gi()->amazon_config_general_autosync = 'Automatische Synchronisierung per CronJob (empfohlen)';
MLI18n::gi()->amazon_config_general_nosync = 'keine Synchronisierung';
MLI18n::gi()->amazon_config_account_title = 'Zugangsdaten';
MLI18n::gi()->amazon_config_account_prepare = 'Artikelvorbereitung';
MLI18n::gi()->amazon_config_account_price = 'Preisberechnung';
MLI18n::gi()->amazon_configform_orderstatus_sync_values = array(
    'auto' => '{#i18n:amazon_config_general_autosync#}',
    'no' => '{#i18n:amazon_config_general_nosync#}',
);
MLI18n::gi()->amazon_configform_sync_values = array(
    'auto' => '{#i18n:amazon_config_general_autosync#}',
    //'auto_fast' => 'Schnellere automatische Synchronisation cronjob (auf 15 Minuten)',
    'no' => '{#i18n:amazon_config_general_nosync#}',
);
MLI18n::gi()->amazon_configform_stocksync_values = array(
    'rel' => 'Bestellung (keine FBA-Bestellung) reduziert Shop-Lagerbestand (empfohlen)',
    'fba' => 'Bestellung (auch FBA-Bestellung) reduziert Shop-Lagerbestand',
    'no' => '{#i18n:amazon_config_general_nosync#}',
);
MLI18n::gi()->amazon_configform_pricesync_values = array(
    'auto' => '{#i18n:amazon_config_general_autosync#}',
    'no' => '{#i18n:amazon_config_general_nosync#}',
);
MLI18n::gi()->amazon_configform_orderimport_payment_values = array(    
    'textfield' => array(
        'title' => 'Aus Textfeld',
        'textoption' => true
    ),
    'Amazon' => array(
        'title' => 'Amazon',
    ),
);

MLI18n::gi()->amazon_configform_orderimport_shipping_values = array(
    'textfield' => array(
        'title' => 'Aus Textfeld',
        'textoption' => true
    ),
);
MLI18n::gi()->amazon_config_account_sync = 'Synchronisation';
MLI18n::gi()->amazon_config_account_orderimport = 'Bestellimport';
MLI18n::gi()->amazon_config_account_emailtemplate = '{#i18n:configform_emailtemplate_legend#}';
MLI18n::gi()->amazon_config_account_shippinglabel = 'Versandentgelt';
MLI18n::gi()->amazon_config_account_vcs = 'Rechnungen | VCS';
MLI18n::gi()->amazon_config_account_emailtemplate_sender = 'Beispiel-Shop';
MLI18n::gi()->amazon_config_account_emailtemplate_sender_email = 'beispiel@onlineshop.de';
MLI18n::gi()->amazon_config_account_emailtemplate_subject = 'Ihre Bestellung bei #SHOPURL#';
MLI18n::gi()->amazon_config_account_emailtemplate_content = '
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
MLI18n::gi()->amazon_config_tier_error = 'Amazon Business (B2B): Konfiguration f&uuml;r die B2B Staffelpreis-Ebene {#TierNumber#} ist nicht korrekt! Bitte Stückzahl und Rabatt beide ausfüllen oder beide leer lassen. Stückzahl und Rabatt müssen höher sein als in der Ebene davor (bei Fixed muss der Preis niedriger sein), und zwischen zwei ausgefüllten Ebenen darf keine leer sein.';

MLI18n::gi()->{'amazon_config_how_to_authorize_magnalister_header'} = 'magnalister für Amazon autorisieren';
MLI18n::gi()->{'amazon_config_how_to_authorize_magnalister_body'} = '
    Um magnalister in Verbindung mit Amazon zu nutzen, brauchen wir Ihre Zustimmung.<br />
    <br />
    Mit der Autorisierung von magnalister in Ihrem Seller Central Portal, erlauben Sie uns mit Ihrem Amazon Shop zu interagieren. 
    Das heißt konkret: Bestellungen abzufragen, Produkte hochzuladen, Bestände zu synchronisieren und vieles mehr.
    <br />
    <br />
    Um magnalister zu autorisieren führen Sie bitte folgende Schritte durch:<br />
    <ol>
        <li>Nachdem Sie die Amazon Site ausgewählt und auf Token beantragen geklickt haben, öffnet sich nach diesem Hinweisfenster gleich ein Fenster zu Amazon. Loggen Sie sich dort bitte ein.</li>
        <li>Folgen Sie den Anweisungen auf Amazon selbst und schließen Sie die Autorisierung ab.</li>
        <li>Klicken Sie im Anschluss auf "Weiter zur Artikelvorbereitung"</li>
    </ol>
    <br />
    <strong>Wichtig:</strong> Nachdem Sie Ihren Token beantragt haben, dürfen Sie ihre Amazon Site nicht mehr ändern. Sollten Sie fälschlicherweise eine 
    falsche Amazon Site gewählt und Ihren Token bereits beantragt haben, wählen Sie die korrekte Site aus und beantragen Sie bitte einen neuen Token.<br />
    <br />
    <strong>Hinweis:</strong> magnalister kann die an und von Amazon übermittelten nicht-personenbezogenen Daten für interne statistische Zwecke verarbeiten.
';

MLI18n::gi()->{'amazon_config_amazonvcsinvoice_invoicenumberoption_values_magnalister'} = 'Rechnungsnummern über magnalister erzeugen';
MLI18n::gi()->{'amazon_config_amazonvcsinvoice_reversalinvoicenumberoption_values_magnalister'} = 'Stornorechnungsnummer über magnalister erzeugen';
MLI18n::gi()->add('amazon_config_account', array(
    'legend' => array(
        'account' => 'Zugangsdaten',
        'tabident' => 'Tab'
    ),
    'field' => array(
        'tabident' => array(
            'label' => '{#i18n:ML_LABEL_TAB_IDENT#}',
            'help' => '{#i18n:ML_TEXT_TAB_IDENT#}'
        ),
        'username' => array(
            'label' => 'Seller Central E-Mail-Adresse',
            'hint' => '',
        ),
        'password' => array(
            'label' => 'Seller Central Kennwort',
            'help' => 'Tragen Sie hier Ihr aktuelles Amazon-Passwort ein, mit dem Sie sich auch auf Ihrem Seller-Central-Account einloggen.',
        ),
        'spapitoken' => array(
            'label' => 'Amazon-Token',
            'help' => 'Um einen neuen Amazon-Token zu beantragen, klicken Sie bitte auf den Button.<br>
                        Sollte kein Fenster zu Amazon aufgehen, wenn Sie auf den Button klicken, haben Sie womöglich einen Pop-Up Blocker aktiv.<br><br>
                        Der Token ist notwendig, um &uuml;ber elektronische	Schnittstellen wie den magnalister Artikel auf Amazon einzustellen und zu verwalten.<br>
                        Folgen Sie von da an den Anweisungen auf der Amazon Seite, um den Token zu beantragen und Ihren Online-Shop &uuml;ber magnalister mit Amazon zu verbinden.',
        ),
        'mwstoken' => array(
            'label' => 'MWS Token',
            'help' => '{#i18n:amazon_config_general_mwstoken_help#}',
        ),
        'merchantid' => array(
            'label' => 'H&auml;ndler-ID',
            'help' => '{#i18n:amazon_config_general_mwstoken_help#}',
        ),
        'marketplaceid' => array(
            'label' => 'Marktplatz-ID',
            'help' => '{#i18n:amazon_config_general_mwstoken_help#}',
        ),
        'site' => array(
            'label' => 'Amazon Site',
        ),
    ),
), false);


MLI18n::gi()->add('amazon_config_prepare', array(
    'legend' => array(
        'prepare' => 'Artikelvorbereitung',
        'machingbehavior' => 'Matchingverhalten',
        'apply' => 'Neue Produkte erstellen',
        'shipping' => 'Versandeinstellungen',
        'upload' => 'Artikel hochladen: Voreinstellungen',
        'shippingtemplate' => 'Verk&auml;uferversandgruppen',
    ),
    'field' => array(
        'prepare.status' => array(
            'label' => 'Statusfilter',
            'valuehint' => 'nur aktive Artikel anzeigen',
        ),
        'checkin.status' => array(
            'label' => 'Statusfilter',
            'valuehint' => 'nur aktive Artikel anzeigen',
        ),
        'lang' => array(
            'label' => 'Artikelbeschreibung',
        ),
        'itemcondition' => array(
            'label' => 'Artikelzustand',
        ),
        'prepare.bulletpointseparator' => array(
            'label' => 'Trennzeichen f&uuml;r Aufz&auml;hlungspunkte',
            'help'  => 'Die Aufz&auml;hlungspunkte (Bullet Points) werden aus der {#i18n:sAmazon_product_bolletpoints_fieldName#} gezogen und an diesem Trennzeichen in einzelne Punkte aufgeteilt.<br /><br />
                        Enthalten Ihre Texte Kommas innerhalb eines Wertes &ndash; etwa bei Ma&szlig;angaben wie &bdquo;10,5 cm&ldquo; &ndash; dann zerlegt das reine Komma diese Werte f&auml;lschlich in mehrere Punkte, und echte Merkmale fallen hinten heraus.<br /><br />
                        <strong>Empfehlung: Komma + Leerzeichen.</strong> Auf ein Komma innerhalb einer Zahl folgt nie ein Leerzeichen, deshalb bleiben Ma&szlig;- und Preisangaben damit unversehrt.',
        ),
        'internationalshipping' => array(
            'label' => 'Versandeinstellungen für gematchte Produkte',
            'hint' => 'Wenn die Verkäuferversandgruppen aktiviert sind wird diese Einstellung ignoriert',
        ),
        'multimatching' => array(
            'label' => 'Neu matchen',
            'valuehint' => 'Bereits gematchte Produkte beim Multi- und Automatching &uuml;berschreiben.',
            'help' => 'Sollten Sie diese Einstellung aktivieren, werden die bereits gematcheten Produkte durch das neue Matching &uuml;berschrieben.'
        ),
        'multimatching.itemsperpage' => array(
            'label' => 'Ergebnisse',
            'help' => 'Hier k&ouml;nnen Sie festlegen, wie viele Produkte pro Seite beim Multimatching angezeigt werden sollen. <br/>
					Je h&ouml;her die Anzahl, desto h&ouml;her auch die Ladezeit (bei 50 Ergebnissen ca. 30 Sekunden).',
            'hint' => 'pro Seite beim Multimatching',
        ),
        'prepare.manufacturerfallback' => array(
            'label' => 'Alternativ-Hersteller',
            'help' => 'Falls ein Produkt keinen Hersteller hinterlegt hat, wird der hier angegebene Hersteller verwendet.<br />
                        Unter „Globale Konfiguration“ > „Produkteigenschaften“ k&ouml;nnen Sie auch generell „Hersteller“ auf Ihre Attribute matchen.
                    ',
        ),
        'quantity' => array(
            'label' => 'St&uuml;ckzahl Lagerbestand',
            'help' => 'Geben Sie hier an, wie viel Lagermenge eines Artikels auf dem Marktplatz verf&uuml;gbar sein soll.<br/>
                        <br/>
                        Um &Uuml;berverk&auml;ufe zu vermeiden, k&ouml;nnen Sie den Wert<br/>
                        "Shop-Lagerbestand &uuml;bernehmen abzgl. Wert aus rechtem Feld" aktivieren.<br/>
                        <br/>
                        <strong>Beispiel:</strong> Wert auf "2" setzen. Ergibt &#8594; Shoplager: 10 &#8594; Amazon-Lager: 8<br/>
                        <br/>
                        <strong>Hinweis:</strong>Wenn Sie Artikel, die im Shop inaktiv gesetzt werden, unabh&auml;ngig der verwendeten Lagermengen<br/>
                        auch auf dem Marktplatz als Lager "0" behandeln wollen, gehen Sie bitte wie folgt vor:<br/>
                        <ul>
                        <li>Synchronisation des Inventars" > "Lagerver&auml;nderung Shop" auf "automatische Synchronisation per CronJob" einstellen</li>
                        <li>"Globale Konfiguration" > "Produktstatus" > "Wenn Produktstatus inaktiv ist, wird der Lagerbestand wie 0 behandelt" aktivieren</li>
                        </ul>',
        ),
        'maxquantity' => array(
            'label' => 'St&uuml;ckzahl-Begrenzung',
            'help' => 'Hier k&ouml;nnen Sie die St&uuml;ckzahlen der auf Amazon eingestellten Artikel begrenzen.<br /><br />'.
                '<strong>Beispiel:</strong> Sie stellen bei "St&uuml;ckzahl" ein "Shop-Lagerbestand &uuml;bernehmen", und tragen hier 20 ein. Dann werden beim Hochladen so viel St&uuml;ck eingestellt wie im Shop vorhanden, aber nicht mehr als 20. Die Lagersynchronisierung (wenn aktiviert) gleicht die Amazon-St&uuml;ckzahl an den Shopbestand an, solange der Shopbestand unter 20 St&uuml;ck ist. Wenn im Shop mehr als 20 St&uuml;ck auf Lager sind, wird die Amazon-St&uuml;ckzahl auf 20 gesetzt.<br /><br />'.
                'Lassen Sie dieses Feld leer oder tragen Sie 0 ein, wenn Sie keine Begrenzung w&uuml;nschen.<br /><br />'.
                '<strong>Hinweis:</strong> Wenn die "St&uuml;ckzahl"-Einstellung "Pauschal (aus rechtem Feld)" ist, hat die Begrenzung keine Wirkung.',
        ),
        'leadtimetoship' => array(
            'label' => 'Bearbeitungszeit (in Tagen)',
            'help' => 'Wählen Sie hier <strong>entweder</strong> eine feste Bearbeitungszeit in Tagen <strong>oder</strong> eines der Felder Ihres Shops, die ganz oben in der Liste stehen (z. B. "Lieferzeit aus dem Shop"). Dann übernimmt magnalister je Artikel den Wert, der an diesem Artikel in Ihrem Shop hinterlegt ist. So können Sie unterschiedliche Bearbeitungszeiten pflegen, ohne jeden Artikel einzeln vorzubereiten. Welche Felder angeboten werden, hängt von Ihrem Shopsystem ab: Shopware 6 bietet die Lieferzeit des Artikels an, Shopify Ihre Produkt-Metafelder.<br /><br />
<strong>Welcher Wert übertragen wird</strong>:
<ul>
    <li>Ist in der <strong>Artikelvorbereitung</strong> des Artikels eine Bearbeitungszeit hinterlegt, hat diese immer Vorrang. Dort stehen dieselben Werte zur Auswahl wie hier, die Shop-Felder eingeschlossen: Sie können also einzelne Artikel auf das Shop-Feld stellen, obwohl hier ein fester Wert eingestellt ist – und umgekehrt.</li>
    <li>Andernfalls gilt die hier gewählte Einstellung: der feste Wert bzw. der Wert aus dem gewählten Shop-Feld.</li>
    <li>Bei "Standardbearbeitungszeit (Amazon)" wird keine Bearbeitungszeit übertragen. Der in Ihrem Amazon Seller Central hinterlegte Wert bleibt unverändert.</li>
</ul>
<strong>Bei einem Feld aus dem Shop</strong>:
<ul>
    <li>Shopware 6: übernommen wird die am Artikel hinterlegte Lieferzeit (Artikel &rarr; Allgemein &rarr; Lieferbarkeit &rarr; Lieferzeit). Die Einheit wird in Tage umgerechnet ("1-2 Wochen" = 14 Tage).</li>
    <li>Shopify: übernommen wird der Wert des gewählten Produkt-Metafelds als Anzahl Tage, z. B. "5". Einheiten im Text werden dabei nicht umgerechnet.</li>
    <li>Enthält der Wert einen Bereich wie "1-3", wird der höchste Wert übernommen (also 3).</li>
    <li>Angefangene Tage werden aufgerundet, maximal werden 30 Tage übertragen.</li>
    <li>Ist am Artikel kein Wert hinterlegt, wird für diesen Artikel keine Bearbeitungszeit übertragen und der auf Amazon hinterlegte Wert bleibt unverändert. Ein fester Wert greift dann <strong>nicht</strong> ersatzweise.</li>
</ul>
<strong>Wichtiger Hinweis</strong>: Die Synchronisation der Bearbeitungszeit mit dem Marktplatz ist nur in Kombination mit dem Preis-/Lager-Abgleich möglich. Gehen Sie wie folgt vor: Passen Sie die Bearbeitungszeit in der magnalister Artikelvorbereitung an. Ändern Sie nun auch den Preis oder den Lagerbestand des Produktes und synchronisieren Sie die Änderungen mit dem Marktplatz. Nun wurde die neue Bearbeitungszeit übertragen. Setzen Sie zum Schluss den Preis oder Lagerbestand des Produktes in magnalister wieder auf den Ursprungswert zurück und stoßen Sie die Synchronisation erneut an.
',
        ),
        'checkin.skuasmfrpartno' => array(
            'label' => 'Herstellerartikelnummer',
            'help' => 'SKU wird als Herstellerartikelnummer &uuml;bertragen.',
            'valuehint' => 'SKU wird als Herstellerartikelnummer verwenden',
        ),
        'imagesize' => array(
            'label' => 'Bildgr&ouml;&szlig;e',
            'help' => '<p>Geben Sie hier die Pixel-Breite an, die Ihr Bild auf dem Marktplatz haben soll.
Die H&ouml;he wird automatisch dem urspr&uuml;nglichen Seitenverh&auml;ltnis nach angepasst.</p>
<p>
Die Quelldateien werden aus dem Bildordner {#setting:sSourceImagePath#} verarbeitet und mit der hier gew&auml;hlten Pixelbreite im Ordner {#setting:sImagePath#}  f&uuml;r die &Uuml;bermittlung zum Marktplatz abgelegt.</p>',
            'hint' => 'Gespeichert unter: {#setting:sImagePath#}'
        ),
        'shipping.template.active' => array(
            'label' => 'Verk&auml;uferversandgruppen nutzen',
            'help' => 'Verk&auml;ufer k&ouml;nnen eine Gruppe mit verschiedenen Versandeinstellungen erstellen, je nach gesch&auml;ftlichen Erfordernissen und Anwendungsf&auml;llen. F&uuml;r verschiedene Regionen k&ouml;nnen unterschiedliche Gruppen von Versandeinstellungen gew&auml;hlt werden, mit unterschiedlichen Versandbedingungen und &ndash;geb&uuml;hren f&uuml;r die jeweilige Region. Wenn der Verk&auml;ufer ein Produkt als Angebot erstellt, muss der Verk&auml;ufer eine seiner angelegten Gruppen von Versandeinstellungen f&uuml;r das jeweilige Produkt festlegen. Die Versandeinstellungen dieser Gruppe werden dann genutzt, um die jeweils g&uuml;ltige Versandoption je Produkt auf der Website anzuzeigen.',
        ),
        'shipping.template.name' => array(
            'label' => 'Verk&auml;uferversandgruppe',
            'hint' => 'Standard-Versandgruppe, die verwendet wird, wenn in der Produktvorbereitung keine Versandgruppe ausgew&auml;hlt wurde oder die Checkbox &quot;Immer Wert aus Konfiguration nehmen&quot; aktiviert ist.',
        ),
    )
), false);

MLI18n::gi()->add('amazon_config_price', array(
    'legend' => array(
        'price' => 'Preisberechnung',
        'b2b' => 'Amazon Business (B2B)',
    ),
    'field' => array(
        'price' => array(
            'label' => 'Preis',
            'hint' => '',
            'help' => 'Geben Sie einen prozentualen oder fest definierten Preis Auf- oder Abschlag an. Abschlag mit vorgesetztem Minus-Zeichen.'
        ),
        'price.addkind' => array(
            'label' => '',
            'hint' => '',
        ),
        'price.factor' => array(
            'label' => '',
            'hint' => '',
        ),
        'price.signal' => array(
            'label' => 'Nachkommastelle',
            'hint' => 'Nachkommastelle',
            'help' => '
                Dieses Textfeld wird beim &Uuml;bermitteln der Daten zu Amazon als Nachkommastelle an Ihrem Preis &uuml;bernommen.<br/><br/>
                <strong>Beispiel:</strong> <br />
                Wert im Textfeld: 99 <br />
                Preis-Ursprung: 5.58 <br />
                Finales Ergebnis: 5.99 <br /><br />
                Die Funktion hilft insbesondere bei prozentualen Preis-Auf-/Abschl&auml;gen.<br/>
                Lassen Sie das Feld leer, wenn Sie keine Nachkommastelle &uuml;bermitteln wollen.<br/>
                Das Eingabe-Format ist eine ganzstellige Zahl mit max. 2 Ziffern.
            '
        ),
        'priceoptions' => array(
            'label' => 'Verkaufspreis aus Kundengruppe',
            'help' => '{#i18n:configform_price_field_priceoptions_help#}',
            'hint' => '',
        ),
        'price.group' => array(
            'label' => '',
            'hint' => '',
        ),
        'price.usespecialoffer' => array(
            'label' => 'auch Sonderpreise verwenden',
            'hint' => '',
            
        ),
        'exchangerate_update' => array(
            'label' => 'Wechselkurs',
            'hint' => 'Wechselkurs automatisch aktualisieren',
            'help' => '{#i18n:form_config_orderimport_exchangerate_update_help#}',
            'alert' => '{#i18n:form_config_orderimport_exchangerate_update_alert#}',
        ),
        'b2bactive' => array(
            'label' => 'Amazon B2B verwenden',
            'help' => '
                <p>Als Amazon H&auml;ndler haben Sie die M&ouml;glichkeit, Ihren Amazon-Account um Business-Funktionen zu erweitern. Sie k&ouml;nnen dann ihre Artikel sowohl an End- als auch an Gesch&auml;ftskunden (mit ausgewiesenen Steuersatz) verkaufen.</p>
                <p>Dazu muss Ihr Account f&uuml;r &ldquo;Amazon Business&rdquo; freigeschaltet werden. Die Freischaltung k&ouml;nnen Sie in Ihrem Amazon Seller Central Account vornehmen.</p>
                <p>Bitte beachten Sie, dass ein freigeschalteter Amazon Business Account&nbsp;<strong>sowie die Aktivierung hier Grundvoraussetzungen</strong> f&uuml;r die Nutzung der nachfolgenden Funktionen sind. Dar&uuml;ber hinaus m&uuml;ssen Sie als &ldquo;Professional Seller&rdquo; bei Amazon registriert sein.</p>
                <p>Weitere Infos:</p>
                <ul>
                <li>Hinweise zum Import von Amazon B2B Bestellungen finden Sie im Info Icon unter &ldquo;Bestellimport&rdquo; -&gt; &ldquo;Import aktivieren&rdquo;.<br><br></li>
                <li>Die nachfolgenden Einstellungen dienen zur globalen Konfiguration von Amazon B2B. Sie k&ouml;nnen sp&auml;ter in der Artikelvorbereitung &Auml;nderungen auf Produktebene vornehmen.</li>
                </ul>
            ',
            'notification' => '<p>Um Amazon Business zu nutzen, brauchen Sie eine Aktivierung in Ihrem Amazon-Konto. <b>Bitte stellen Sie sicher, dass Ihr Amazon Konto f&uuml;r Amazon Business freigeschaltet ist.</b> Andernfalls wird das Hochladen von B2B-Artikeln zu Fehlern f&uuml;hren.</p><p>Um Ihr Konto f&uuml;r Amazon Business freizuschalten, folgen Sie bitte der Anleitung unter <a href="https://sellercentral.amazon.de/business/b2bregistration" target="_blank">diesem Link</a>.</p>',
            'values' => array(
                'true' => '{#i18n:ML_BUTTON_LABEL_YES#}',
                'false' => '{#i18n:ML_BUTTON_LABEL_NO#}',
            ),
        ),
        'b2b.tax_code' => array(
            'label' => 'Business Steuerklassen-Matching',
            'hint' => '',
            'matching' => array(
                'titlesrc' => 'Shop Steuers&auml;tze',
                'titledst' => 'Amazon Business Steuers&auml;tze',
            ),
            'help' => '
                <p>Matchen Sie die in Ihrem Shopsystem angelegten Steuers&auml;tze mit den von Amazon Business vorgegebenen Steuers&auml;tzen. Dies dient einerseits dazu, dass Amazon K&auml;ufern w&auml;hrend des Bestellvorgangs die korrekten Umsatzsteuers&auml;tze angezeigt werden. Andererseits k&ouml;nnen mithilfe des Steuerklassen-Matchings korrekte Umsatzsteuer-Rechnungen generiert und B2B-K&auml;ufern zur Verf&uuml;gung gestellt werden.</p>
                <p>In der linken Spalte werden dazu die im Shopsystem hinterlegten Steuers&auml;tze angezeigt. Um das Matching vorzunehmen, w&auml;hlen Sie den entsprechenden Amazon Steuersatz aus den Dropdown-Listen in der rechten Spalte.</p>
                <p>Eine Erl&auml;uterung der von Amazon vorgegebenen Steuers&auml;tze finden Sie im Amazon Seller Central im Hilfebereich unter &ldquo;Umsatzsteuers&auml;tze und Produktsteuercodes&rdquo;.</p>
                <p><strong>Hinweis:</strong> Im n&auml;chsten Men&uuml;punkt k&ouml;nnen Sie auch Steuermatchings auf Kategorieebene vornehmen, die Vorrang vor den hier getroffenen Einstellungen haben.</p>
            '
        ),
        'b2b.tax_code.taxclass' => array(
            'label' => 'Shop Steuerklasse',
            'hint' => '',
        ),
        'b2b.tax_code.amazoncode' => array(
            'label' => 'Amazon Business Steuercode',
            'hint' => '',
        ),
        'b2b.tax_code_container' => array(
            'label' => 'Business Steuerklassen-Matching - f&uuml;r Kategorie',
            'hint' => '',
            'help' => '
                <p>Hier k&ouml;nnen Sie auf Basis von Amazon Kategorien (z. B. &ldquo;Baumarkt&rdquo; oder &ldquo;Bekleidung&rdquo;) Shop-Steuers&auml;tze mit Amazon Business Steuers&auml;tzen matchen. &Uuml;ber das &ldquo;+&rdquo;-Symbol k&ouml;nnen Sie beliebig viele Kategorien hinzuf&uuml;gen.</p>
                <p><strong>Wichtiger Hinweis:</strong> Auf Kategorieebene gematchte Steuers&auml;tze haben Vorrang vor Steuers&auml;tzen, die Sie im Men&uuml;punkt zuvor individuell gematched haben.</p>
            '
        ),
        'b2b.tax_code_specific' => array(
            'label' => '',
            'hint' => '',
            'matching' => array(
                'titlesrc' => 'Shop Steuers&auml;tze',
                'titledst' => 'Amazon Business Steuers&auml;tze',
            )
        ),
        'b2b.tax_code_category' => array(
            'label' => '',
            'hint' => '',
        ),
        'b2bsellto' => array(
            'label' => 'Verkauf an',
            'help' => '
                <p>Hier haben Sie folgende Auswahlm&ouml;glichkeiten:</p>
                <ul>
                <li><strong>B2B und B2C</strong>: Per magnalister hochgeladene Produkte sind auf Amazon f&uuml;r B2B- und B2C-K&auml;ufer sichtbar.<br><br></li>
                <li><strong>Nur B2B</strong>: Per magnalister hochgeladene Produkte sind auf Amazon ausschlie&szlig;lich f&uuml;r B2B-K&auml;ufer sichtbar.</li>
                </ul>
                <p><strong>Hinweis</strong>: In der Produktvorbereitung haben Sie die M&ouml;glichkeit, diese Einstellung auf Artikelebene nachtr&auml;glich zu &auml;ndern.</p>
            ',
            'values' => array(
                'b2b_b2c' => 'B2B und B2C',
                'b2b_only' => 'Nur B2B',
            ),
        ),
        'b2b.price' => array(
            'label' => 'Business Preis',
            'help' => '
                <p>Hier k&ouml;nnen Sie einen prozentualen oder fixen Preis-Aufschlag oder -Abschlag f&uuml;r den <strong>auf Amazon angezeigten &ldquo;Business Preis&rdquo;</strong> (wird ausschlie&szlig;lich B2B-Kunden angezeigt) definieren.</p>
                <p>Dar&uuml;ber hinaus k&ouml;nnen Sie die Nachkommastellen beim Business Preis anpassen (geben Sie z. B. in das Feld &ldquo;99&rdquo; ein, wenn Sie m&ouml;chten, dass alle Amazon Business Preise mit dem Nachkommastellenwert &ldquo;,99&rdquo; angezeigt werden. Beispiel: 2,99 Euro)</p>
            ',
        ),
        'b2b.price.addkind' => array(
            'label' => '',
            'hint' => '',
        ),
        'b2b.price.factor' => array(
            'label' => '',
            'hint' => '',
        ),
        'b2b.price.signal' => array(
            'label' => 'Nachkommastelle',
            'hint' => 'Nachkommastelle',
            'help' => '
                Dieses Textfeld wird beim &Uuml;bermitteln der Daten zu Amazon als Nachkommastelle an Ihrem Preis &uuml;bernommen.<br/><br/>
                <strong>Beispiel:</strong> <br />
                Wert im Textfeld: 99 <br />
                Preis-Ursprung: 5.58 <br />
                Finales Ergebnis: 5.99 <br /><br />
                Die Funktion hilft insbesondere bei prozentualen Preis-Auf-/Abschl&auml;gen.<br/>
                Lassen Sie das Feld leer, wenn Sie keine Nachkommastelle &uuml;bermitteln wollen.<br/>
                Das Eingabe-Format ist eine ganzstellige Zahl mit max. 2 Ziffern.
            '
        ),
        'b2b.priceoptions' => array(
            'label' => 'Business Preisoptionen',
            'help' => '
                <p>Hier k&ouml;nnen Sie Business-Preise auf Basis von Shop-Kundengruppen &uuml;bermitteln. Haben Sie im Shop am Artikel z. B. "Shopkunden" als Kundengruppe angelegt, werden die Preise aus dieser Kundengruppe &uuml;bernommen und synchronisiert. Haken Sie &ldquo;auch Sonderpreise verwenden&rdquo; an, wenn Sie m&ouml;chten, dass die am Artikel hinterlegten Sonderpreise an Amazon &uuml;bermittelt werden.</p>
            ',
        ),
        'b2b.price.group' => array(
            'label' => '',
            'hint' => '',
        ),
        'b2b.price.usespecialoffer' => array(
            'label' => 'auch Sonderpreise verwenden',
        ),
        'b2bdiscounttype' => array(
            'label' => 'Staffelpreis-Berechnung',
            'help' => '
                <p>Staffelpreise sind erm&auml;&szlig;igte Preise, die f&uuml;r Gesch&auml;ftskunden beim Kauf gr&ouml;&szlig;erer St&uuml;ckzahlen verf&uuml;gbar sind. Verk&auml;ufer, die am Amazon Business Seller Programm teilnehmen, k&ouml;nnen entsprechende Mindestmengen (&rdquo;St&uuml;ckzahl&rdquo;) und Preisabschl&auml;ge (&ldquo;Rabatt&rdquo;) definieren.</p>
                <p>Unter &ldquo;Staffelpreis-Berechnung&rdquo; haben Sie nun folgende Auswahlm&ouml;glichkeiten:</p>
                <ul>
                    <li><strong>Nicht verwenden</strong>: Deaktiviert die Amazon Business Staffelpreis-Option<br><br></li>
                    <li><strong>Prozent</strong>: Es wird ein prozentualer Preisabschlag auf die definierten Staffelpreise angewendet (z. B. ab 100 Stk. -&gt; 10 % Rabatt, ab 500 Stk. -&gt; 15 % Rabatt usw.)</li>
                </ul>
                <p>Die gew&uuml;nschten Preisstaffeln lassen sich nun in den Feldern &ldquo;Staffelpreis Ebene 1 - 5&rdquo; eintragen. Beispiel f&uuml;r eine prozentuale <strong>Rabattstaffel</strong>:</p>
                <table>
                    <tr>
                        <td>Staffelpreis Ebene 1</td>
                        <td>St&uuml;ckzahl: 100</td>
                        <td>Rabatt: 10</td>
                    </tr>
                    <tr>
                        <td>Staffelpreis Ebene 2</td>
                        <td>St&uuml;ckzahl: 500</td>
                        <td>Rabatt: 15</td>
                    </tr>
                    <tr>
                        <td>Staffelpreis Ebene 3</td>
                        <td>St&uuml;ckzahl: 1000</td>
                        <td>Rabatt: 25</td>
                    </tr>
                </table>
                <p><strong>Weitere Hinweise</strong>:&nbsp;</p>
                <ul>
                    <li>In der magnalister Produktvorbereitung steht Ihnen bei den Staffelpreisen eine weitere Option zur Verf&uuml;gung: &ldquo;<strong>Fixed</strong>&rdquo;. Dar&uuml;ber k&ouml;nnen Sie individuell f&uuml;r jedes vorzubereitende Produkt pauschale Preisaufschl&auml;ge oder -abschl&auml;ge definieren (z. B. ab 100 Stk. -&gt; 10 Euro Rabatt, ab 500 Stk. -&gt; 50 Euro Rabatt usw.).<br><br></li>
                    <li>M&ouml;chten Sie f&uuml;r einzelne Produkte, die in der Amazon Marktplatz-Konfiguration allgemein definierten Amazon Business Einstellungen nicht anwenden, k&ouml;nnen Sie diese in der Produktvorbereitung jederzeit &uuml;berschreiben.</li>
                </ul>
            ',
            'values' => array(
                '' => 'Nicht verwenden',
                'percent' => 'Prozent',
            ),
        ),
        'b2bdiscounttier1' => array(
            'label' => 'Staffelpreis Ebene 1',
            'hint' => 'Nicht benötigte Ebenen können leer bleiben. Als Dezimaltrennzeichen sind Punkt und Komma erlaubt.'
        ),
        'b2bdiscounttier2' => array(
            'label' => 'Staffelpreis Ebene 2',
        ),
        'b2bdiscounttier3' => array(
            'label' => 'Staffelpreis Ebene 3',
        ),
        'b2bdiscounttier4' => array(
            'label' => 'Staffelpreis Ebene 4',
        ),
        'b2bdiscounttier5' => array(
            'label' => 'Staffelpreis Ebene 5',
        ),
        'b2bdiscounttier1quantity' => array(
            'label' => 'St&uuml;ckzahl',
        ),
        'b2bdiscounttier2quantity' => array(
            'label' => 'St&uuml;ckzahl',
        ),
        'b2bdiscounttier3quantity' => array(
            'label' => 'St&uuml;ckzahl',
        ),
        'b2bdiscounttier4quantity' => array(
            'label' => 'St&uuml;ckzahl',
        ),
        'b2bdiscounttier5quantity' => array(
            'label' => 'St&uuml;ckzahl',
        ),
        'b2bdiscounttier1discount' => array(
            'label' => 'Rabatt',
        ),
        'b2bdiscounttier2discount' => array(
            'label' => 'Rabatt',
        ),
        'b2bdiscounttier3discount' => array(
            'label' => 'Rabatt',
        ),
        'b2bdiscounttier4discount' => array(
            'label' => 'Rabatt',
        ),
        'b2bdiscounttier5discount' => array(
            'label' => 'Rabatt',
        )
    ),
), false);


MLI18n::gi()->add('amazon_config_sync',  array(
    'legend' => array(
        'sync' => 'Synchronisation des Inventars',
    ),
    'field' => array(
        'stocksync.tomarketplace' => array(
            'label' => 'Lagerver&auml;nderung Shop',
            'hint' => '',
            'help' => '{#i18n:formfields__stocksync.tomarketplace__help#}',
        ),
        'stocksync.frommarketplace' => array(
            'label' => 'Lagerver&auml;nderung Amazon',
            'hint' => '',
            'help' => '
                Wenn z. B. bei {#setting:currentMarketplaceName#} ein Artikel 3 mal gekauft wurde, wird der Lagerbestand im Shop um 3 reduziert.<br />
                <br />
                <strong>Wichtig:</strong> Diese Funktion läuft nur, wenn Sie den Bestellimport aktiviert haben!
            ',
        ),
        'inventorysync.price' => array(
            'label' => 'Artikelpreis',
            'hint' => '',
            'help' => '
                <dl>
                    <dt>Automatische Synchronisierung per CronJob (empfohlen)</dt>
                    <dd>
                        Mit der Funktion "Automatische Synchronisierung" wird der im Webshop hinterlegte Preis an den {#setting:currentMarketplaceName#}-Marktplatz übermittelt (sofern in magnalister konfiguriert, mit Preisauf- oder abschlägen). Synchronisiert wird alle 4 Stunden (Startpunkt: 0:00 Uhr nachts).<br />
                        Dabei werden die Werte aus der Datenbank geprüft und übernommen, auch wenn die Änderungen durch z.B. eine Warenwirtschaft nur in der Datenbank erfolgten.<br />
                        <br />
                        Einen manuellen Abgleich können Sie anstoßen, indem Sie den entsprechenden Funktionsbutton "Preis- und Lagersynchronisation" oben rechts im magnalister Plugin anklicken.<br />
                        <br />
                        Zusätzlich können Sie den Preisabgleich auch durch einen eigenen CronJob anstoßen, indem Sie folgenden Link zu Ihrem Shop aufrufen:<br />
                        <i>{#setting:sSyncInventoryUrl#}</i><br />
                        Eigene CronJob-Aufrufe durch Kunden, die nicht im Tarif Enterprise sind oder die häufiger als viertelstündlich laufen, werden geblockt.<br />
                    </dd>
                </dl>
                <br />
                <strong>Hinweis:</strong> Die Einstellungen unter "Konfiguration" → "Preisberechnung" werden berücksichtigt.
            ',
        ),
    ),
), false);

MLI18n::gi()->add('amazon_config_orderimport', array(
    'legend' => array(
        'importactive' => 'Bestellimport',
        'mwst' => 'Mehrwertsteuer',
        'orderstatus' => 'Synchronisation des Bestell-Status vom Shop zu Amazon',
    ),
    'field' => array(
        'orderstatus.shipped' => array(
            'label' => 'Versand best&auml;tigen mit',
            'hint' => '',
            'help' => 'Setzen Sie hier den Shop-Status, der auf Amazon automatisch den Status "Versand best&auml;tigen" setzen soll.',
        ),
        'orderstatus.canceled' => array(
            'label' => 'Bestellung stornieren mit',
            'hint' => '',
            'help' => '
                Setzen Sie hier den Shop-Status, der auf  Amazon automatisch den Status "Bestellung stornieren" setzen soll. <br/><br/>
                Hinweis: Teilstorno ist hier&uuml;ber nicht m&ouml;glich. Die gesamte Bestellung wird &uuml;ber diese Funktion storniert
                und dem K&auml;ufer gutgeschrieben.
            ',
        ),
        'orderimport.shop' => array(
            'label' => '{#i18n:form_config_orderimport_shop_lable#}',
            'hint' => '',
            'help' => '{#i18n:form_config_orderimport_shop_help#}',
        ),
        'orderimport.paymentmethod' => array(
            'label' => 'Zahlart der Bestellungen',
            'help' => 'Zahlart, die allen Amazon-Bestellungen zugeordnet wird. Standard: "Amazon".<br><br>
				           Diese Einstellung ist wichtig f&uuml;r den Rechnungs- und Lieferscheindruck und f&uuml;r die nachtr&auml;gliche
				           Bearbeitung der Bestellung im Shop sowie einige Warenwirtschaften.',
            'hint' => '',
        ),
        'orderimport.shippingmethod' => array(
            'label' => 'Versandart der Bestellungen',
            'help' => 'Versandart, die allen Amazon-Bestellungen zugeordnet wird. Standard: "Amazon".<br><br>
				           Diese Einstellung ist wichtig f&uuml;r den Rechnungs- und Lieferscheindruck und f&uuml;r die nachtr&auml;gliche
				           Bearbeitung der Bestellung im Shop sowie einige Warenwirtschaften.',
           'hint' => '',
        ),
        'mwstfallback' => array(
            'label' => 'MwSt. Shop-fremder Artikel',
            'hint' => 'Steuersatz, der f&uuml;r Shop-fremde Artikel bei Bestellimport verwendet wird in %.',
            'help' => '
                Sollte der Artikel im Web-Shop nicht gefunden werden, verwendet magnalister den hier hinterlegten Steuersatz, da die Marktpl&auml;tze beim Bestellimport keine Angabe zur Mehrwertsteuer machen.<br />
                <br />
                Weitere Erl&auml;uterungen:<br />
                Grunds&auml;tzlich verh&auml;lt sich magnalister beim Bestellimport bei der Berechnung der Mehrwertsteuer so wie das Shop-System selbst.<br />
                <br />
                Damit die Mehrwertsteuer pro Land automatisch ber&uuml;cksichtigt werden kann, muss der gekaufte Artikel mit seinem des Nummernkreis (SKU) im Web-Shop gefunden werden.<br />
                magnalister verwendet dann die im Web-Shop konfigurierten Steuerklassen.
            ',
        ),
        'mwstbusiness' => array(
            'label' => 'Business-Bestellung mit USt-IdNr.',
            'valuehint' => 'Bestellungen mit gültiger USt-IdNr., die innerhalb der EU versendet werden, stets steuerfrei anlegen (Reverse-Charge-Verfahren)',
            'help' => '
                <p>Damit magnalister Bestellungen als <strong>steuerfreie innergemeinschaftliche Lieferung</strong> erkennen kann, ist es erforderlich, dass die <strong>Umsatzsteuer-Identifikationsnummer (USt-IdNr.)</strong> sowie der <strong>Firmenname</strong> vom Marktplatz mitgeliefert werden.</p>
<strong> Beachten Sie folgende Punkte :</strong>
<ul>
    <li>Bei Amazon müssen diese Informationen explizit im <strong>Bestellbericht (Flatfile)</strong> aktiviert werden.</li>
    <li>Bitte stelle sicher, dass in deinem Amazon Seller Central unter</li>
    <li><strong>Einstellungen > Bestellberichte > Zusatzinformationen einblenden</strong></li>
    <li>die folgenden Optionen aktiviert sind:
        <ul>
            <li><strong>Firmenname anzeigen</strong></li>
            <li><strong>USt-IdNr. anzeigen</strong></li>
        </ul>
    </li>
</ul>
Nur wenn diese Angaben in den Bestelldaten enthalten sind, kann magnalister erkennen, ob eine Bestellung als innergemeinschaftlich steuerfrei angelegt werden soll.
<br><br>
<strong>Versandland (Ship-From):</strong>
<p>magnalister vergleicht das <strong>Absendeland</strong> mit dem <strong>Empf&auml;ngerland</strong>. Nur bei unterschiedlichen L&auml;ndern wird Reverse-Charge angewendet (z.B. DE &rarr; FR = steuerfrei, DE &rarr; DE = mit MwSt.).</p>
<p>Verwendet wird die <strong>konfigurierte Absenderadresse</strong> unter <em>Synchronisation des Bestell-Status vom Shop zu Amazon &gt; &bdquo;Versand best&auml;tigen und Absenderadresse festlegen&ldquo; &gt; Land</em>. Wenn Amazon in den Bestelldaten ausdr&uuml;cklich ein Absendeland &uuml;bermittelt, hat dieses Vorrang.</p><p><strong>Amazon-Marktplatz als Fallback:</strong> Liefern weder die Bestelldaten noch eine konfigurierte Absenderadresse ein Land, verwendet magnalister das Land des konfigurierten Amazon-Marktplatzes (z.B. DE f&uuml;r amazon.de). Mit &bdquo;Bitte w&auml;hlen&ldquo; liefert diese Adresse kein Land. Pr&uuml;fen Sie das tats&auml;chliche Lagerland und w&auml;hlen Sie es ausdr&uuml;cklich aus, wenn es vom Marktplatzland abweicht. Bei mehreren Absenderadressen wird das <strong>erste nicht leere Land</strong> verwendet.</p>
            ',
        ),
        'mwstbusiness.deducttax' => array(
            'alertbuttonabort' => 'Abbrechen',
            'alertbuttonok' => 'Aktivieren',
            'alert' => '<p><b>Steuerfreie Bestellungen netto anlegen</b></p><p>Bislang wird bei einer steuerfreien Bestellung nur der Steuersatz auf 0&nbsp;% gesetzt; der Bestellwert bleibt der Bruttowert des Marktplatzes. Mit dieser Option wird die enthaltene Umsatzsteuer zus&auml;tzlich vom Bestellwert abgezogen.</p><p><b>Bitte beachten Sie:</b></p><ul><li>Der Nettowert wird je St&uuml;ckpreis berechnet und auf zwei Nachkommastellen gerundet. Dadurch kann die Bestellsumme im Shop um weniger als einen Cent je St&uuml;ck von der Summe abweichen, die Amazon ausweist.</li><li>Amazon-Rabatte auf Artikel und Geschenkverpackungen werden ebenfalls netto und mit 0&nbsp;% angelegt.</li><li>Die Option wirkt nur auf selbst versandte Bestellungen (MFN), nicht auf FBA-Bestellungen (AFN).</li><li>Bereits importierte Bestellungen werden nicht ge&auml;ndert.</li></ul><p>M&ouml;chten Sie den Abzug der Umsatzsteuer aktivieren?</p>',
            'label' => 'Steuerfreie Bestellungen netto anlegen',
            'valuehint' => 'Bei steuerfreien Bestellungen die enthaltene USt. vom Bestellwert abziehen (Rundungsdifferenzen m&ouml;glich)',
            'help' => '
                <p>Wird eine Bestellung als <strong>steuerfreie innergemeinschaftliche Lieferung</strong> erkannt, setzt magnalister
                bisher nur den Steuersatz auf 0&nbsp;%. Der &uuml;bergebene Betrag bleibt der <strong>Bruttobetrag</strong> des
                Marktplatzes, sodass der Nettowert der Bestellung im Shop dem Bruttowert entspricht.</p>
                <p>Mit dieser Option zieht magnalister die enthaltene Umsatzsteuer vom Betrag ab, bevor die Bestellung angelegt wird.</p>
                <p><strong>Welcher Steuersatz verwendet wird:</strong></p>
                <ol>
                    <li>Ein Steuersatz, den der Marktplatz verl&auml;sslich f&uuml;r die Position meldet. Bei selbst versandten
                        Bestellungen meldet Amazon in der Regel keinen; meldet Amazon 0&nbsp;%, ist der Betrag bereits netto und
                        bleibt unver&auml;ndert.</li>
                    <li>Andernfalls der Steuersatz, den der Web-Shop f&uuml;r den Artikel und das Lieferland verwendet &ndash; wie beim regul&auml;ren Bestellimport (in der Regel die Steuerklasse bzw. Steuerregel des Artikels; Shopify: Mehrwertsteuer-Matching, sonst der Steuersatz des Lieferlandes). Hat der Artikel dort 0&nbsp;%, wird nichts abgezogen.</li>
                    <li>Nur f&uuml;r Artikel, die der Web-Shop nicht kennt: der oben konfigurierte Steuersatz f&uuml;r
                        <em>Shop-fremde Artikel</em> (Magento 2: zuerst der Steuersatz der Steuerklasse f&uuml;r Shop-fremde Artikel).</li>
                </ol>
                <p>L&auml;sst sich auf keinem dieser Wege ein Steuersatz ermitteln, bleibt die Position unver&auml;ndert brutto.
                Es wird kein Wert gesch&auml;tzt.</p>
                <p><strong>Rabatte und Geschenkverpackung:</strong> Amazon-Rabatte auf Artikel und Geschenkverpackungen werden mit
                dem h&ouml;chsten Steuersatz der Artikel derselben Bestellung netto gerechnet und mit 0&nbsp;% angelegt. Bei
                Bestellungen mit unterschiedlichen Steuers&auml;tzen kann ein Rabatt daher mit einem zu hohen Satz gerechnet werden.
                Versandrabatte folgen der Option <em>Versandkosten ebenfalls netto anlegen</em>.</p>
                <p><strong>Rundung:</strong> Der Nettowert wird je St&uuml;ckpreis berechnet und auf zwei Nachkommastellen gerundet;
                der Shop multipliziert ihn mit der Menge. Die Bestellsumme kann daher um weniger als einen Cent je St&uuml;ck von der Summe
                abweichen, die Amazon ausweist.</p>
                <p><strong>Voraussetzungen:</strong> Die Option wirkt nur, wenn <em>Business-Bestellung mit USt-IdNr.</em> aktiv ist
                und die Bestellung tats&auml;chlich als steuerfrei erkannt wurde. Sie gilt ausschlie&szlig;lich f&uuml;r selbst
                versandte Bestellungen (MFN) und wirkt nicht r&uuml;ckwirkend auf bereits importierte Bestellungen. In WooCommerce wirkt sie ab Version 3.3.</p>
            ',
        ),
        'mwstbusiness.deducttax.shipping' => array(
            'alertbuttonabort' => 'Abbrechen',
            'alertbuttonok' => 'Aktivieren',
            'alert' => '<p><b>Versandkosten ebenfalls netto anlegen</b></p><p>Amazon behandelt Artikel und Versandkosten unterschiedlich: Bei den Artikeln bleibt der Nettobetrag konstant, bei den Versandkosten der Bruttobetrag. Ein Abzug der Umsatzsteuer von den Versandkosten kann daher von dem Betrag abweichen, den Amazon abrechnet.</p><p>Aktivieren Sie diese Option nur, wenn Sie den Abzug f&uuml;r Ihr Versandprofil gepr&uuml;ft haben.</p><p>M&ouml;chten Sie den Abzug bei den Versandkosten aktivieren?</p>',
            'label' => 'Versandkosten ebenfalls netto anlegen',
            'valuehint' => 'Die USt. auch von den Versandkosten abziehen',
            'help' => '
                <p>Zus&auml;tzliche Option zu <em>Steuerfreie Bestellungen netto anlegen</em>. Ohne sie bleiben die Versandkosten und die Amazon-Versandrabatte unver&auml;ndert.</p>
                <p><strong>Warum getrennt schaltbar:</strong> Amazon behandelt die beiden Positionsarten unterschiedlich. Bei den
                Artikeln bleibt der Nettobetrag gleich und der Bruttobetrag sinkt; bei den Versandkosten bleibt der Bruttobetrag
                gleich. Der Abzug der gemeldeten Umsatzsteuer ist damit f&uuml;r die Artikel richtig, kann bei den Versandkosten
                aber von dem Betrag abweichen, den Amazon tats&auml;chlich abrechnet.</p>
                <p>Der Steuersatz ist der h&ouml;chste Steuersatz der Artikel derselben Bestellung, ermittelt wie oben beschrieben
                &ndash; so legen auch die Shopsysteme den Steuersatz der Versandkosten fest. Ist kein Satz ermittelbar, bleiben die
                Versandkosten brutto. Amazon-Versandrabatte werden mit dieser Option ebenfalls netto angelegt.</p>
            ',
        ),
        'mwst.fbawaitforvidr' => array(
            'alertbuttonabort' => 'Abbrechen',
            'alertbuttonok' => 'Aktivieren',
            'alert' => '<p><b>USt-Daten f&uuml;r FBA-Bestellungen (VID-Report)</b></p><p>Voraussetzung: Das Amazon VCS-Programm muss in Ihrem Seller Central aktiviert sein.</p><p>Bei FBA-Bestellungen liefert Amazon die Bestelldaten in der Regel ohne Angaben zur Umsatzsteuer. Die tats&auml;chlichen Steuers&auml;tze, die USt-IdNr. des K&auml;ufers und der Firmenname stehen erst im VAT Invoice Data Report (VIDR), den Amazon zeitversetzt bereitstellt.</p><p>Mit dieser Option ruft magnalister den VID-Report automatisch ab. Eine FBA-Bestellung wird erst dann zum Import freigegeben, wenn die passenden Report-Daten vorliegen; die Steuerdaten daraus werden in die Bestellung &uuml;bernommen.</p><p><b>Wichtig:</b></p><ul><li>Ist VCS in Ihrem Seller Central nicht aktiviert, erstellt Amazon keinen VID-Report.</li><li>Der Import einer FBA-Bestellung verz&ouml;gert sich, bis Amazon die Report-Daten liefert.</li><li>Liegen nach 48 Stunden keine VID-Daten vor, wird die Bestellung trotzdem importiert &ndash; dann ohne die Steuerdaten aus dem Report.</li><li>Die Option wirkt nur auf FBA-Bestellungen (AFN), nicht auf selbst versandte Bestellungen (MFN).</li></ul><p>M&ouml;chten Sie das automatische Abrufen der VID-Report-Daten aktivieren?</p>',
            'label' => 'USt-Daten f&uuml;r FBA-Bestellungen (VID-Report)',
            'valuehint' => 'FBA-Bestellungen erst importieren, wenn die USt-Daten aus dem Amazon VID-Report vorliegen',
            'help' => '
                <p>Bei <strong>FBA-Bestellungen (AFN)</strong> liefert Amazon die Bestelldaten in der Regel <strong>ohne
                Angaben zur Umsatzsteuer</strong>. Die tats&auml;chlichen Steuers&auml;tze, die USt-IdNr. des K&auml;ufers
                und der Firmenname stehen erst im <strong>VAT Invoice Data Report (VIDR)</strong>, den Amazon zeitversetzt
                bereitstellt.</p>
                <p>Ist diese Option aktiv, wird eine FBA-Bestellung <strong>erst dann zum Import freigegeben</strong>, wenn
                die passenden VID-Report-Daten vorliegen. Die Steuerdaten aus dem Report werden dann in die Bestellung
                &uuml;bernommen. Das verhindert, dass FBA-Bestellungen steuerfrei bzw. mit dem Fallback-Steuersatz im Shop
                angelegt werden.</p>
                <p><strong>Bitte beachten:</strong></p>
                <ul>
                    <li>Der Import einer FBA-Bestellung <strong>verz&ouml;gert sich</strong>, bis Amazon die Report-Daten
                        liefert.</li>
                    <li>Liegen nach <strong>48 Stunden</strong> noch keine VID-Daten vor, wird die Bestellung trotzdem
                        importiert &ndash; dann ohne die Steuerdaten aus dem Report.</li>
                    <li>Die Option wirkt <strong>nur auf FBA-Bestellungen</strong>. Selbst versandte Bestellungen (MFN)
                        werden unver&auml;ndert importiert.</li>
                    <li>Diese Einstellung ist <strong>unabh&auml;ngig</strong> von der Option unter <em>Amazon VCS</em>:
                        jene h&auml;lt nur fest, welchen Rechnungsweg Sie gew&auml;hlt haben, w&auml;hrend hier entschieden
                        wird, ob der VID-Report &uuml;berhaupt abgerufen werden darf. Voraussetzung ist allerdings, dass
                        <strong>VCS in Ihrem Amazon Seller Central aktiviert</strong> ist &ndash; sonst erstellt Amazon
                        keinen Report.</li>
                </ul>
            ',
        ),
        /*//{search: 1427198983}
        'mwst.shipping' => array(
            'label' => 'MwSt. Versandkosten',
            'hint' => 'Steuersatz f&uuml;r Versandkosten in %.',
            'help' => '
                Amazon &uuml;bermittelt nicht den Steuersatz der Versandkosten, sondern nur die Brutto-Preise. Daher muss der Steuersatz zur korrekten Berechnung der Mehrwertsteuer f&uuml;r die Versandkosten hier angegeben werden. Falls Sie mehrwertsteuerbefreit sind, tragen Sie in das Feld 0 ein.
            ',
        ),
        //*/
        'importactive' => array(
            'label' => 'Import aktivieren',
            'hint' => '',
            'help' => '
                <p>Wenn die Funktion aktiviert ist, werden Bestellungen voreingestellt st&uuml;ndlich importiert.</p>
                <p>Einen manuellen Import k&ouml;nnen Sie ansto&szlig;en, indem Sie den entsprechenden Funktionsbutton rechts in der Kopfzeile von magnalister anklicken.</p>
                <p>Zus&auml;tzlich k&ouml;nnen Sie den Bestellimport (ab Tarif Enterprise - maximal viertelst&uuml;ndlich) auch durch einen eigenen CronJob ansto&szlig;en, indem Sie folgenden Link zu Ihrem Shop aufrufen:<br><em>{#setting:sImportOrdersUrl#}<br><br></em></p>
                <p><strong>Mehrwertsteuer:</strong></p>
                <p>Die Steuers&auml;tze f&uuml;r den Bestellimport k&ouml;nnen f&uuml;r die L&auml;nder, mit denen Sie handeln, nur korrekt ermittelt werden, wenn Sie die entsprechenden Mehrwertsteuers&auml;tze im Web-Shop gepflegt haben und die gekauften Artikel anhand der SKU im Web-Shop identifiziert werden k&ouml;nnen.<br>Wenn der Artikel nicht im Web-Shop gefunden wird, verwendet magnalister den unter "Bestellimport" &gt; "MwSt. Shop-fremder Artikel" hinterlegten Steuersatz als "Fallback".<br><br></p>
                <p><strong>Hinweis f&uuml;r Rechnungsstellung und Amazon B2B Bestellungen</strong> (setzt Teilnahme am Amazon Business-Verk&auml;uferprogramm voraus):</p>
                <p>Amazon &uuml;bergibt f&uuml;r den Bestellimport keine Umsatzsteuer-Identnummer. Somit kann magnalister zwar die B2B-Bestellungen im Web-Shop anlegen, jedoch sind formell korrekte Rechnungsstellungen somit nicht immer m&ouml;glich.</p>
                <p>Es besteht jedoch die Option, dass Sie die Umsatzsteuer-IDs &uuml;ber Ihre Amazon Seller Central abrufen und manuell in Ihre Shop-/ bzw. Warenwirtschaftssysteme nachpflegen. Auch k&ouml;nnen Sie den f&uuml;r B2B Bestellungen von Amazon angebotenen Rechnungsservice nutzen, der alle rechtlich relevanten Daten auf den Belegen an Ihre Kunden bereith&auml;lt.</p>
                <p>Sie erhalten als am Amazon Business-Verk&auml;uferprogramm teilnehmender H&auml;ndler alle f&uuml;r die Bestellungen notwendigen Unterlagen inkl. Umsatzsteuer-IDs in Ihrer Seller Central unter dem Punkt "Berichte" &gt; "Steuerdokumente". Wann die IDs zur Verf&uuml;gung stehen, h&auml;ngt von Ihrem B2B-Vertrag mit Amazon ab (entweder nach 3 oder 30 Tagen).</p>
                <p>Sollten Sie f&uuml;r FBA angemeldet sein, erhalten Sie die Umsatzsteuer-IDs auch unter dem Punkt "Versand durch Amazon" im Reiter "Berichte".<br><br></p>
                <p><strong>Hinweis f&uuml;r den Bestellimport von Amazon FBA-Bestellungen</strong></p>
                <p>Sie haben die M&ouml;glichkeit, den Import von Amazon FBA-Bestellungen zu unterbinden. Dazu &ouml;ffnen Sie die Experteneinstellungen ganz unten. Unter &ldquo;Bestellimport&rdquo; -&gt; &ldquo;FBA Bestellimport&rdquo; k&ouml;nnen Sie den Import deaktivieren.</p>
                <p><strong>Wichtig:</strong> Trotz deaktiviertem FBA-Bestellimport wird die Anzahl der FBA-Bestellungen in magnalister im Hintergrund festgehalten und zu Ihrem Listing-Kontingent hinzugerechnet. Damit beugen wir einem m&ouml;glichen Missbrauch des magnalister Plugins f&uuml;r Amazon FBA vor.</p>
                <p><strong>Zus&auml;tzlich gilt:</strong> Aufgrund von Amazon-Vorschriften k&ouml;nnen FBA-Bestellungen nur dreimal t&auml;glich importiert werden. Diese Einschr&auml;nkung ist systembedingt und kann nicht umgangen werden.</p>
            '
        ),
        'import' => array(
            'label' => '',
            'hint' => '',
        ),
        'preimport.start' => array(
            'label' => 'erstmalig ab Zeitpunkt',
            'hint' => 'Startzeitpunkt',
            'help' => 'Startzeitpunkt, ab dem die Bestellungen erstmalig importiert werden sollen. Bitte beachten Sie, dass dies nicht beliebig weit in die Vergangenheit m&ouml;glich ist, da die Daten bei Amazon h&ouml;chstens einige Wochen lang vorliegen.',
        ),
        'customergroup' => array(
            'label' => 'Kundengruppe',
            'hint' => '',
            'help' => 'Kundengruppe, zu der Kunden bei neuen Bestellungen zugeordnet werden sollen.',
        ),
        'orderstatus.open' => array(
            'label' => 'Bestellstatus im Shop',
            'hint' => '',
            'help' => '
                Der Status, den eine von Amazon neu eingegangene Bestellung im Shop automatisch bekommen soll.<br />
                Sollten Sie ein angeschlossenes Mahnwesen verwenden, ist es empfehlenswert, den Bestellstatus auf "Bezahlt" zu setzen (Konfiguration → Bestellstatus).
            ',
        ),
        'orderimport.fbablockimport' => array(
            'label' => 'FBA Bestellimport',
            'valuehint' => 'FBA Bestellungen nicht importieren',
            'help' => '
                <p><strong>Bestellungen &uuml;ber Amazon FBA nicht importieren</strong></p>
                <p>Sie haben die M&ouml;glichkeit, den Import von FBA Bestellungen in Ihren Shop zu unterbinden.</p>
                <p>Setzen Sie daf&uuml;r das H&auml;kchen und der Bestellimport wird f&uuml;r ab sofort exklusive der FBA Bestellungen stattfinden.</p>
                <p>Sollten Sie den Haken wieder entfernen, so werden neue FBA Bestellungen wie gewohnt importiert.</p>
                <p><strong>Wichtige Hinweise:</strong></p>
                <ul>
                    <li>Sollten Sie diese Funktion aktivieren, stehen Ihnen alle anderen FBA Funktionen im Rahmen des Bestellimports f&uuml;r diese Zeit nicht zur Verf&uuml;gung.<br><br></li>
                    <li>Trotz deaktiviertem FBA-Bestellimport wird die Anzahl der FBA-Bestellungen in magnalister im Hintergrund festgehalten und zu Ihrem Listing-Kontingent hinzugerechnet. Damit beugen wir einem m&ouml;glichen Missbrauch des magnalister Plugins f&uuml;r Amazon FBA vor.</li>
                    <li>Aufgrund von Amazon-Vorschriften k&ouml;nnen FBA-Bestellungen nur dreimal t&auml;glich importiert werden. Diese Einschr&auml;nkung ist systembedingt und kann nicht umgangen werden.</li>
                </ul>
            ',
        ),
        'orderstatus.fba' => array(
            'label' => 'Status f&uuml;r FBA-Bestellungen',
            'hint' => '',
            'help' => 'Funktion nur f&uuml;r H&auml;ndler, die am Programm "Versand durch Amazon (FBA)" teilnehmen: <br/>Definiert wird der Bestellstatus, 
				           den eine von Amazon importierte FBA-Bestellung im Shop automatisch bekommen soll. <br/><br/>
				           Sollten Sie ein angeschlossenes Mahnwesen verwenden, ist es empfehlenswert, den Bestellstatus auf "Bezahlt" zu setzen (Konfiguration &rarr; 
						   Bestellstatus).',
        ),
        'orderimport.fbapaymentmethod' => array(
            'label' => 'Zahlart der Bestellungen (FBA)',
            'help' => 'Zahlart, die allen Amazon-Bestellungen zugeordnet wird, die durch Amazon versendet werden. Standard: "Amazon".<br><br>
                        Diese Einstellung ist wichtig f&uuml;r den Rechnungs- und Lieferscheindruck und f&uuml;r die nachtr&auml;gliche
                        Bearbeitung der Bestellung im Shop sowie einige Warenwirtschaften.',
            'hint' => '',
        ),
        'orderimport.fbashippingmethod' => array(
            'label' => 'Versandart der Bestellungen (FBA)',
            'help' => 'Versandart, die allen Amazon-Bestellungen zugeordnet wird, die durch Amazon versendet werden. Standard: "amazon".<br><br>
				           Diese Einstellung ist wichtig f&uuml;r den Rechnungs- und Lieferscheindruck und f&uuml;r die nachtr&auml;gliche
				           Bearbeitung der Bestellung im Shop sowie einige Warenwirtschaften.',
            'hint' => '',
        ),
        'orderstatus.carrier'=>array(
            'label' => 'Transportunternehmen',
            'help' => '',
            'hint' => 'Wählen Sie hier das Transportunternehmen (Versanddienstleister), das allen Amazon Bestellungen standardmäßig zugeordnet wird. Eine Angabe ist seitens Amazon verpflichtend. Weitere Details siehe Info-Icon.',
        ),
        'orderstatus.cancelled' => array(
            'label' => 'Bestellung stornieren mit',
            'hint' => '',
            'help' => '
                <p>Setzen Sie hier den Shop-Status, der auf Amazon automatisch den Status "Bestellung stornieren" setzen soll.</p>
               
                <h2>Welche Bestellungen können Sie stornieren?</h2>
                <p>Sie können <strong>offene Bestellungen</strong> stornieren, d. h. Bestellungen, die sich in folgenden Status befinden:</p>
                <ul>
                    <li><strong>Nicht versandt</strong></li>
                </ul>
                
                <h2>Welche Bestellungen können Sie nicht stornieren?</h2>
                <ul>
                    <li><strong>Versandt</strong> → Bereits versandte Bestellungen können nicht storniert werden.</li>
                    <li><strong>Storniert</strong> → Bereits stornierte Bestellungen können nicht erneut storniert werden.</li>
                    <li><strong>Ausstehend</strong> → Bestellungen, die noch nicht vollständig bestätigt sind, können nicht storniert werden.</li>
                </ul>
                
                <p>Hinweis: Teilstorno wird &uuml;ber die API von Amazon nicht angeboten. Die gesamte Bestellung wird &uuml;ber diese Funktion storniert und dem K&auml;ufer gutgeschrieben.</p>
            ',
        ),
        'orderimport.amazonpromotionsdiscount' => array(
            'label' => 'Amazon Werbeaktion',
            'help' => '<p>Sie haben die Möglichkeit, im Amazon Seller Central Werbeaktionen in Form von Produkt- oder Versandrabatten anzulegen. Wird ein Produkt auf Amazon mit einem entsprechenden Rabatt verkauft, so berücksichtigt magnalister dies beim Bestellimport:</p>
                <p>Dabei werden Produkt- und Versandrabatt im Rahmen des Bestellimports jeweils als eigene Produktpositionen an der Bestellung im Webshop hinterlegt.</p>
                <p>Hierzu legt magnalister die Bestellposition mit der vordefinierten Artikelnummer (SKU) an, die hier im rechten Eingabefeld hinterlegt ist. Standardmäßig haben wir folgende SKUs vordefiniert:</p>
                <ul>
                    <li>Produktrabatte: “__AMAZON_DISCOUNT__”</li>
                    <li>Versandrabatte:  “__AMAZON_SHIPPING_DISCOUNT__”</li>
                </ul>
                <p>Sie können diese SKUs jederzeit überschreiben und eigene Bezeichnungen hinterlegen.</p>
                <p><strong>Wichtiger Hinweis:</strong> Stellen Sie bei der Vergabe eigener SKUs sicher, dass diese nicht identisch zu SKUs bestehender Shop-Produkte sind, da sonst an diesen Produkten ungewollt der Bestand beim Bestellimport einer Werbeaktion reduziert wird.</p>',
        ),
        'orderimport.amazonpromotionsdiscount.products_sku' => array(
            'label' => 'Produktrabatt Artikelnummer',
        ),
        'orderimport.amazonpromotionsdiscount.shipping_sku' => array(
            'label' => 'Versandrabatt Artikelnummer',
        ),
    ),
), false);

MLI18n::gi()->add('amazon_config_emailtemplate', array(
    'legend' => array(
        'guidelines' => 'Amazon Kommunikationsrichtlinien',
        'mail' => '{#i18n:configform_emailtemplate_legend#}',
    ),
    'field' => array(
        'orderimport.amazoncommunicationrules.blacklisting' => array(
            'label' => 'Amazon Kommunikationsrichtlinien',
            'valuehint' => 'Amazon Richtlinien einhalten und E-Mails an Amazon Käufer vermeiden',
            'help' => '<p><strong>Amazon Richtlinien einhalten und E-Mails an Amazon K&auml;ufer vermeiden</strong></p>
                <p></p>
                <p>Die Amazon Kommunikationsrichtlinien untersagen den Versand von E-Mail-Benachrichtigungen (z. B. Bestellbest&auml;tigung, Versandbest&auml;tigung) au&szlig;erhalb der Amazon Plattform von Verk&auml;ufer zu K&auml;ufer.&nbsp;<br><br>Wenn der Haken bei &ldquo;Amazon Richtlinien einhalten und E-Mails an Amazon K&auml;ufer vermeiden&rdquo; gesetzt ist, &auml;ndert magnalister die Amazon-E-Mail Adresse dahin ab, dass sie ung&uuml;ltig und nicht mehr zustellbar wird. Die Amazon Kommunikationsrichtlinien w&auml;ren damit eingehalten, selbst wenn Ihr Shopsystem automatisch E-Mails an K&auml;ufer versendet.</p>
                <p>M&ouml;chten Sie trotz geltender Amazon Kommunikationsrichtlinien den Versand von E-Mails aus dem Shopsystem oder magnalister vornehmen, so entfernen Sie den Haken.</p>
                <p><strong>Wichtiger Hinweis:</strong>&nbsp;Der direkte Versand von E-Mail-Benachrichtigungen von Verk&auml;ufer zu K&auml;ufer kann dazu f&uuml;hren, dass Sie von Amazon gesperrt werden. Wir raten daher davon ab, die Standard-Einstellung zu deaktivieren und &uuml;bernehmen keine Haftung f&uuml;r eventuell entstehende Sch&auml;den.</p>
                <p><strong>Wie funktioniert das Unterdr&uuml;cken von E-Mails durch magnalister genau?</strong><br><br></p>
                <p>Wird der E-Mail-Versand von Ihrem Shopsystem oder magnalister angesto&szlig;en, setzt magnalister den Prefix &ldquo;blacklisted&quot; vor die E-Mail-Adresse des Amazon K&auml;ufers, sodass die E-Mail nicht ankommt (Beispiel: blacklisted-max-mustermann@amazon.de). Sie erhalten infolgedessen eine Unzustellbarkeitsbenachrichtigung (sog. Mailer Daemon) von Ihrem Mailserver. <br><br>Das betrifft sowohl E-Mails, die vom Shopsystem verschickt werden, als auch die Bestellbest&auml;tigung, die Sie im n&auml;chsten Abschnitt (&ldquo;E-Mail an K&auml;ufer&rdquo;) aktivieren k&ouml;nnen.</p>
            ',
        ),
        'mail.send' => array(
            'label' => '{#i18n:configform_emailtemplate_field_send_label#}',
            'help' => '<p><strong>E-Mail bei Bestelleingang an K&auml;ufer versenden?</strong></p>
                <p>Hier k&ouml;nnen Sie einstellen, ob Sie E-Mail-Benachrichtigungen (z. B. Bestellbest&auml;tigungen) aus magnalister heraus an Amazon K&auml;ufer versenden m&ouml;chten. Weiter unten k&ouml;nnen Sie dann die E-Mail-Details anpassen.</p>
                <p><strong>Wichtiger Hinweis:</strong> Die Amazon Kommunikationsrichtlinien untersagen eine direkte Kommunikation in Form von E-Mail-Benachrichtigungen von Verk&auml;ufer zu K&auml;ufer. Um nicht Gefahr zu laufen, von Amazon gesperrt zu werden, raten wir davon ab, E-Mails aus magnalister oder Ihrem Shopsystem heraus an den Amazon K&auml;ufer zu senden und &uuml;bernehmen keine Haftung f&uuml;r eventuell entstehende Sch&auml;den.</p>
                <p><strong>Achtung:</strong> M&ouml;chten Sie dennoch E-Mails an K&auml;ufer aus magnalister heraus versenden, m&uuml;ssen Sie zuerst den Haken weiter oben bei &ldquo;Amazon Richtlinien einhalten und E-Mails an Amazon K&auml;ufer vermeiden&rdquo; entfernen.</p>
            ',
            'modal' => array(
                'true' => '<p><strong>Wichtiger Hinweis zu den Amazon Kommunikationsrichtlinien</strong></p>
                    <p>Bitte beachten Sie, dass die Amazon Kommunikationsrichtlinien eine direkte Kommunikation in Form von E-Mail-Benachrichtigungen von Verkäufer und Käufer untersagen.</p>
                    <p>Wenn Sie Ihre Kunden trotzdem über Bestelleingänge per E-Mail informieren möchten, dann müssen Sie gleichzeitig den Haken zu “Amazon Richtlinien einhalten und E-Mails an Amazon Käufer vermeiden” <strong>entfernen</strong>.</p>
                    <p>Bestätigen Sie bitte, dass Sie diese Änderung vornehmen möchten:</p>
                    <p><strong>Ok</strong>: Ja, Ich möchte den Haken entfernen und E-Mails an Amazon Käufer senden</p>
                    <p><strong>Abbrechen</strong>: Nein, ich möchte mich an die Amazon Kommunikationsrichtlinien halten </p>
                '
            )
        ),
        'mail.originator.name' => array(
            'label' => 'Absender Name',
        ),
        'mail.originator.adress' => array(
            'label' => 'Absender E-Mail Adresse',
        ),
        'mail.subject' => array(
            'label' => 'Betreff',
        ),
        'mail.content' => array(
            'label' => 'E-Mail Inhalt',
            'hint' => 'Liste verf&uuml;gbarer Platzhalter f&uuml;r Betreff und Inhalt:
        <dl>
                <dt>#MARKETPLACEORDERID#</dt>
                        <dd>Marktplatz Bestellnummer</dd>
                <dt>#FIRSTNAME#</dt>
                        <dd>Vorname des K&auml;ufers</dd>
                <dt>#LASTNAME#</dt>
                        <dd>Nachname des K&auml;ufers</dd>
                <dt>#EMAIL#</dt>
                        <dd>E-Mail Adresse des K&auml;ufers</dd>
                <dt>#PASSWORD#</dt>
                        <dd>Password des K&auml;ufers zum Einloggen in Ihren Shop. Nur bei Kunden, die dabei automatisch angelegt werden, sonst wird der Platzhalter durch \'(wie bekannt)\' ersetzt.</dd>
                <dt>#ORDERSUMMARY#</dt>
                        <dd>Zusammenfassung der gekauften Artikel. Sollte extra in einer Zeile stehen.<br/><i>Kann nicht im Betreff verwendet werden!</i></dd>
                <dt>#ORIGINATOR#</dt>
                        <dd>Absender Name</dd>
        </dl>',
        ),
        'mail.copy' => array(
            'label' => 'Kopie an Absender',
            'help' => 'Die Kopie wird an die Absender E-Mail Adresse gesendet.',
        ),
    ),
), false);

MLI18n::gi()->add('amazon_config_shippinglabel', array(
    'legend' => array(
        'shippingaddresses' => 'Versandadressen {#i18n:Amazon_Productlist_Apply_Requiered_Fields#}',
        'shippingservice' => 'Versandeinstellungen',
        'shippinglabel' => 'Versandoptionen',
    ),
    'field' => array(
        'shippinglabel.address' => array(
            'label' => 'Versandadresse'
        ),
        'shippinglabel.address.name' => array(
            'label' => 'Name<span class="bull">&bull;</span>'
        ),
        'shippinglabel.address.company' => array(
            'label' => 'Firmenname'
        ),
        'shippinglabel.address.streetandnr' => array(
            'label' => 'Straße und Hausnummer<span class="bull">&bull;</span>'
        ),
        'shippinglabel.address.city' => array(
            'label' => 'Stadt<span class="bull">&bull;</span>'
        ),
        'shippinglabel.address.state' => array(
            'label' => 'Bundesland / Kanton'
        ),
        'shippinglabel.address.zip' => array(
            'label' => 'Postleitzahl<span class="bull">&bull;</span>'
        ),
        'shippinglabel.address.country' => array(
            'label' => 'Land<span class="bull">&bull;</span>'
        ),
        'shippinglabel.address.phone' => array(
            'label' => 'Telefonnummer<span class="bull">&bull;</span>'
        ),
        'shippinglabel.address.email' => array(
            'label' => 'E-Mail-Adresse<span class="bull">&bull;</span>'
        ),
        'shippingservice.carrierwillpickup' => array(
            'label' => 'Paket Abholung',
            'default' => 'false',
        ),
        'shippingservice.deliveryexperience' => array(
            'label' => 'Versandbedingung',
        ),
        'shippinglabel.fallback.weight' => array(
            'label' => 'Alternativ Gewicht',
            'help' => ' Falls ein Produkt kein Gewicht hinterlegt hat, wird der hier angegebene Wert verwendet.',
        ),
        'shippinglabel.weight.unit' => array(
            'label' => 'Maßeinheit Gewicht',
        ),
        'shippinglabel.size.unit' => array(
            'label' => 'Maßeinheit Gr&ouml;ße',
        ),
        'shippinglabel.default.dimension' => array(
            'label' => 'Benutzerdefinierte Paketgr&ouml;ßen',
        ),
        'shippinglabel.default.dimension.text' => array(
            'label' => 'Bezeichnung',
        ),
        'shippinglabel.default.dimension.length' => array(
            'label' => 'L&auml;nge',
        ),
        'shippinglabel.default.dimension.width' => array(
            'label' => 'Breite',
        ),
        'shippinglabel.default.dimension.height' => array(
            'label' => 'H&ouml;he',
        ),
    ),
), false);

MLI18n::gi()->{'amazon_config_uploadInvoiceOption_help_retry'} = '<p><b>Wie lange versucht magnalister, eine Rechnung abzuholen?</b></p>
<p>Für Rechnungen, die magnalister aus dem Shopsystem oder aus dem Quell-Ordner (z. B. ERP) abholt, gilt:
Liegt eine Rechnung beim Abgleich noch nicht vor, versucht magnalister es bei jedem weiteren Abgleich erneut –
bei Rechnungen bis zu 7 Tage nach dem Versand, bei Gutschriften bis zu 14 Tage nach der Erstattung.
Danach wird die Rechnung nicht mehr automatisch zu Amazon übermittelt.</p>
<p>Stellen Sie die Rechnungen daher rechtzeitig im Shopsystem bzw. im Quell-Ordner bereit.</p>';

MLI18n::gi()->add('amazon_config_vcs', array(
    'legend' => array(
        'amazonvcs' => 'Rechnungsübermittlung und Amazon VCS-Programm',
        'amazonvcsinvoice' => 'Daten für die Rechnungserzeugung durch magnalister',
    ),
    'field' => array(
        'amazonvcs.option' => array(
            'label' => 'Im Seller Central vorgenommene VCS-Einstellungen',
            'values' => array(
                'off' => 'Ich nehme nicht am Amazon VCS-Programm teil',
                'vcs' => 'Amazon Einstellung: Amazon erstellt meine Rechnungen',
                'vcs-lite' => 'Amazon Einstellung: Ich lade meine eigenen Rechnungen zu Amazon hoch',
            ),
            'hint' => 'Die hier eingestellte Option sollte Ihrer Auswahl im Amazon VCS-Programm (Eingabe im Amazon Seller Central) entsprechen.',
            'help' => '
                Bitte wählen Sie hier aus, ob und in welcher Form Sie bereits am Amazon VCS-Programm teilnehmen. Die Grundeinrichtung nehmen Sie im Seller Central vor.
                <br>
                Seitens magnalister stehen Ihnen drei Optionen zur Verfügung:
                <ol>
                    <li>
                        Ich nehme nicht am Amazon VCS-Programm teil<br>
                        <br>
                        Wenn Sie sich gegen eine Teilnahme am Amazon VCS-Programm entschlossen haben, wählen Sie diese Option. Sie können unter “Rechnungsübermittlung” dennoch wählen, ob und wie Sie Ihre Rechnungen zu Amazon hochladen möchten. Allerdings profitieren Sie dann nicht mehr von den Vorteilen des VCS-Programms (z.B. Verkäufer-Abzeichen und besseres Ranking).<br>
                        <br>
                    </li>
                    <li>
                        Amazon Einstellung: Amazon erstellt meine Rechnungen<br>
                        <br>
                        Die Rechnungserstellung und Umsatzsteuerberechnung erfolgt vollständig auf Amazons Seite im Rahmen des VCS-Programms. Die Konfiguration dazu nehmen Sie im Seller Central vor.<br>
                        <br>
                    </li>
                    <li>
                        Amazon Einstellung: Ich lade meine eigenen Rechnungen zu Amazon hoch<br>
                        <br>
                        Wählen Sie diese Option, wenn Sie entweder vom Shopsystem oder von magnalister erstellte Rechnungen (konkrete Auswahl im Feld “Rechnungsübermittlung”) zu Amazon hochladen möchten. Amazon übernimmt dann nur die Umsatzsteuerberechnung. Auch diese Auswahl erfolgt zuerst in der Seller Central.<br>
                        <br>
                    </li>
                </ol>
                <br>
                Wichtige Hinweise:
                <ul>
                    <li>Sofern Sie Option 1 oder 3 wählen, prüft magnalister bei jedem Bestellimport, ob eine Rechnung für eine von magnalister importierte Amazon Bestellung vorliegt. Ist dies der Fall, überträgt magnalister die Rechnung innerhalb von 60 Minuten an Amazon. Im Falle von Option 3 geschieht dies, sobald die Bestellung im Webshop den Versendet-Status erhalten hat.<br><br></li>
                    <li>Liegt die Rechnung noch nicht vor, versucht magnalister es bei jedem weiteren Abgleich erneut: bei Rechnungen bis zu 7 Tage nach dem Versand, bei Gutschriften bis zu 14 Tage nach der Erstattung.<br><br></li>
                </ul>
            '
        ),
        'amazonvcs.invoice'                      => array(
            'label' => '{#i18n:formfields__config_uploadInvoiceOption__label#}',
            'values' => '{#i18n:formfields_uploadInvoiceOption_values#}',
            'help' => '{#i18n:formfields__config_uploadInvoiceOption__help#}{#i18n:amazon_config_uploadInvoiceOption_help_retry#}',
        ),
        'amazonvcsinvoice.invoicedir'            => array(
            'label'      => 'Übermittelte Rechnungen',
            'buttontext' => 'Anzeigen',
        ),
        'amazonvcsinvoice.language'              => array(
            'label' => 'Sprache der Rechnungen',
        ),
        'amazonvcsinvoice.mailcopy'              => array(
            'label' => 'Rechnungskopie an',
            'hint'  => 'Tragen Sie hier Ihre E-Mail-Adresse ein, um eine Kopie der hochgeladenen Rechnung per Mail zu erhalten.',
        ),
        'amazonvcsinvoice.invoiceprefix'         => array(
            'label'   => 'Präfix Rechnungsnummer',
            'hint'    => 'Wenn Sie hier ein Präfix eintragen, wird es vor die Rechnungsnummer gesetzt. Beispiel: R10000. Von magnalister generierte Rechnungen beginnen mit der Nummer 10000.',
            'default' => 'R', //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.reversalinvoiceprefix' => array(
            'label' => 'Präfix Stornorechnung',
            'hint' => 'Wenn Sie hier ein Präfix eintragen, wird es vor die Stornorechnungsnummer gesetzt. Beispiel: S20000. Von magnalister generierte Stornorechnungen beginnen mit der Nummer 20000.',
            'default' => 'S', //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.companyadressleft'     => array(
            'label' => 'Firmenadresse Anschriftfeld (links)',
            'default' => 'Ihr Name, Ihre Strasse 1, 12345 Ihr Ort', //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.companyadressright'    => array(
            'label' => 'Adresse Informationsblock rechts',
            'default' => "Ihr Name\nIhre Strasse 1\n\n12345 Ihr Ort", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.headline' => array(
            'label' => 'Überschrift Rechnung',
            'default' => 'Ihre Rechnung', //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.invoicehintheadline' => array(
            'label' => 'Überschrift Rechnungshinweise',
            'default' => "Rechnungshinweis", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.invoicehinttext' => array(
            'label' => 'Hinweistext',
            'hint' => 'Leer lassen wenn kein Hinweistext auf der Rechnung erscheinen sollen',
            'default' => "Ihr Hinweistext für die Rechnung", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.footercell1' => array(
            'label' => 'Fußzeile Spalte 1',
            'default' => "Ihr Name\nIhre Strasse 1\n\n12345 Ihr Ort", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.footercell2' => array(
            'label' => 'Fußzeile Spalte 2',
            'default' => "Ihre Telefonnummer\nIhre Faxnummer\nIhre Homepage\nIhre E-Mail", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.footercell3' => array(
            'label' => 'Fußzeile Spalte 3',
            'default' => "Ihre Steuernummer\nIhre Ust. ID. Nr.\nIhre Gerichtsbarkeit\nIhre Informationen", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.footercell4' => array(
            'label' => 'Fußzeile Spalte 4',
            'default' => "Zusätzliche\nInformationen\nin der vierten\nSpalte", //@see ML_Amazon_Controller_Amazon_Config_VCS -> useI18nDefault
        ),
        'amazonvcsinvoice.preview' => array(
            'label' => 'Rechnungsvorschau',
            'buttontext' => 'Vorschau',
            'hint' => 'Hier können Sie sich eine Vorschau Ihrer Rechnung mit den von Ihnen hinterlegten Daten anzeigen lassen.',
        ),
    ),
), false);

// New Shipment Options
MLI18n::gi()->{'amazon_config_carrier_option_group_marketplace_carrier'} = 'Von Amazon vorgeschlagene Transportunternehmen';
MLI18n::gi()->{'amazon_config_carrier_option_group_additional_option'} = 'Zusätzliche Optionen';
MLI18n::gi()->{'amazon_config_carrier_option_matching_option_carrier'} = 'Von Amazon vorgeschlagene Transportunternehmen mit Versanddienstleistern aus Webshop Versandkosten-Modul matchen';
MLI18n::gi()->{'amazon_config_carrier_option_matching_option_shipmethod'} = 'Lieferservice mit Einträgen aus Webshop Versandkosten-Modul matchen';
MLI18n::gi()->{'amazon_config_carrier_option_database_option'} = 'Datenbank Matching';
MLI18n::gi()->{'amazon_config_carrier_option_orderfreetextfield_option'} = 'magnalister fügt ein Freitextfeld in den Bestelldetails hinzu';
MLI18n::gi()->{'amazon_config_carrier_option_freetext_option_carrier'} = 'Transportunternehmen pauschal aus Textfeld übernehmen';
MLI18n::gi()->{'amazon_config_carrier_option_freetext_option_shipmethod'} = 'Lieferservice pauschal aus Textfeld übernehmen';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.carrier.freetext__label'} = 'Transportunternehmen:';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.carrier.freetext__placeholder'} = 'Tragen Sie hier ein Transportunternehmen ein';
MLI18n::gi()->{'amazon_config_carrier_matching_title_marketplace_carrier'} = 'Von Amazon vorgeschlagenes Transportunternehmen';
MLI18n::gi()->{'amazon_config_carrier_matching_title_marketplace_shipmethod'} = 'Manuelle Eingabe eines Lieferservice';
MLI18n::gi()->{'amazon_config_carrier_matching_title_shop_carrier'} = 'Versanddienstleister aus Webshop Versandkosten-Modul';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shipmethod__label'} = 'Lieferservice (Versandart / Versandmethode)';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shipmethod__hint'} = 'Wählen Sie hier den Lieferservice (Versandart / Versandmethode), der allen Amazon Bestellungen standardmäßig zugeordnet wird. Eine Angabe ist seitens Amazon verpflichtend. Weitere Details siehe Info-Icon.';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shipmethod.freetext__label'} = 'Lieferservice:';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shipmethod.freetext__placeholder'} = 'Tragen Sie hier einen Lieferservice ein';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress__label'} = 'Versand bestätigen und Absenderadresse festlegen';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress__help'} = '
Wählen Sie unter “Bestellstatus” den Webshop-Status aus, mit dem der Versand der Ware bestätigt werden soll.<br>
<br>
Rechts daneben können Sie die Adresse eintragen, von der die Ware versendet wird. Das bietet sich an, wenn die Versandadresse von der in Amazon hinterlegten Standard-Adresse abweichen soll (z. B. bei Versand aus einem externen Warenlager).<br>
<br>
Wenn Sie die Adressfelder leer lassen, verwendet Amazon die Absenderadresse, die Sie in Ihren Amazon Versandeinstellungen (Seller Central) angegeben haben.
';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.name__label'} = 'Name des Lagerstandortes';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.line1__label'} = 'Adresse (Zeile 1)';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.line2__label'} = 'Adresse (Zeile 2)';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.line3__label'} = 'Adresse (Zeile 3)';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.city__label'} = 'Stadt';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.county__label'} = 'Bezirk';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.stateorregion__label'} = 'Bundesland';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.postalcode__label'} = 'Postleitzahl';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.countrycode__label'} = 'Land';


// Sender-country safeguards for reverse-charge order imports.
MLI18n::gi()->{'amazon_config_orderimport__field__mwstbusiness__alert'} = '<p><strong>Pr&uuml;fen Sie vor der Aktivierung von Reverse Charge das Absendeland.</strong></p><p>Scrollen Sie nach unten zu <strong>Synchronisation des Bestell-Status vom Shop zu Amazon &gt; &bdquo;Versand best&auml;tigen und Absenderadresse festlegen&ldquo; &gt; Land</strong> und pr&uuml;fen Sie das tats&auml;chliche Lagerland. Bei mehreren Absenderadressen wird das erste nicht leere Land verwendet.</p><p>magnalister vergleicht dieses Land mit dem Empf&auml;ngerland. <strong>Dasselbe Land verhindert Reverse Charge; ein falsches abweichendes Land kann eine Bestellung f&auml;lschlich steuerfrei machen.</strong> Der Amazon-Marktplatz entspricht nicht zwingend dem tats&auml;chlichen Lagerland.</p><p><strong>Wenn kein Absendeland ausgew&auml;hlt ist (&bdquo;Bitte w&auml;hlen&ldquo;), wird das Land des konfigurierten Amazon-Marktplatzes als Fallback verwendet (z.B. DE f&uuml;r amazon.de).</strong> Ein von Amazon in den Bestelldaten ausdr&uuml;cklich &uuml;bermitteltes Absendeland hat Vorrang. Pr&uuml;fen Sie, ob der Fallback dem tats&auml;chlichen Lagerland entspricht, oder w&auml;hlen Sie unten das richtige Land.</p><p>Amazon muss au&szlig;erdem den Firmennamen und eine g&uuml;ltige USt-IdNr. &uuml;bermitteln. Aktivieren Sie <strong>Firmenname anzeigen</strong> und <strong>USt-IdNr. anzeigen</strong> unter Seller Central &gt; Einstellungen &gt; Bestellberichte &gt; Zusatzinformationen einblenden.</p><p>M&ouml;chten Sie Reverse Charge aktivieren?</p>';
MLI18n::gi()->{'amazon_config_orderimport__field__mwstbusiness__alertbuttonabort'} = 'Abbrechen';
MLI18n::gi()->{'amazon_config_orderimport__field__mwstbusiness__alertbuttonok'} = 'Aktivieren';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.countrycode__reversechargealerttitle'} = 'Absendeland und Reverse Charge';
MLI18n::gi()->{'amazon_config_orderimport__field__orderstatus.shippedaddress.countrycode__reversechargealert'} = '<p><strong>Reverse Charge ist aktiviert.</strong></p><p>Das hier ausgew&auml;hlte Absendeland wird verwendet, um zu ermitteln, ob Business-Bestellungen steuerfrei importiert werden. <strong>Ein falsches Land kann zu einer falschen Steuerbefreiung f&uuml;hren oder Reverse Charge verhindern.</strong></p><p>W&auml;hlen Sie das tats&auml;chliche Lagerland. Bei mehreren Absenderadressen wird das erste nicht leere Land verwendet. Das Land des Amazon-Marktplatzes kann vom Lagerland abweichen.</p><p>Wenn keine Absenderadresse ein Land liefert (&bdquo;Bitte w&auml;hlen&ldquo;), wird das Land des konfigurierten Amazon-Marktplatzes als Fallback verwendet. Ein von Amazon in den Bestelldaten ausdr&uuml;cklich &uuml;bermitteltes Absendeland hat Vorrang. &Auml;nderungen gelten f&uuml;r zuk&uuml;nftige Importe; bereits importierte Bestellungen bleiben unver&auml;ndert.</p>';
