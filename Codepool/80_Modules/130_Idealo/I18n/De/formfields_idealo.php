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

// example for overwriting global element
MLI18n::gi()->add('formfields__quantity', array('help' => '{#setting:currentMarketplaceName#} kennt nur Lagermenge "Verfügbar" oder "Nicht verfügbar". Geben Sie hierüber an, ob Lagermenge entsprechend Ihres Shop-Lagerbestandes auf {#setting:currentMarketplaceName#} verfügbar sein soll.<br><br>Um Überverkäufe zu vermeiden, können Sie den Wert "Shop-Lagerbestand übernehmen und abzgl. "Wert aus rechtem Feld" aktivieren.<br><br><b>Beispiel:</b> Wert auf "2" setzen. Ergibt → Shoplager: 2 → {#setting:currentMarketplaceName#}-Lager: Artikel nicht verfügbar (0).<br><br> <b>Hinweis:</b> Wenn Sie Artikel, die im Shop inaktiv gesetzt werden, unabhängig der verwendeten Lagermengen auch auf {#setting:currentMarketplaceName#} als Lager "0" behandeln wollen, gehen Sie bitte wie folgt vor:<br><ul><li>"Synchronisation des Inventars" &gt; "Lagerveränderung Shop" auf "automatische Synchronisation per CronJob" einstellen</li><li>"Globale Konfiguration" &gt; "Produktstatus" &gt; "Wenn Produktstatus inaktiv ist, wird der Lagerbestand wie 0 behandelt" aktivieren</li></ul>'));
MLI18n::gi()->stocksync_tomarketplace_marketplace_additional_li = '
    <li>Da {#setting:currentMarketplaceName#} nur "verfügbar" oder "nicht verfügbar" für Ihre Angebote kennt, wird hierbei berücksichtigt:<br><br>Lagermenge Shop &gt; 0 = verfügbar auf {#setting:currentMarketplaceName#}<br>Lagermenge Shop &lt; 1 = nicht auf {#setting:currentMarketplaceName#} verfügbar</li>
';

MLI18n::gi()->add('formfields_idealo', array(
    'shippingcountry'                 => array(
        'label' => 'Versand nach',
    ),
    'shippingmethodandcost'           => array(
        'label'    => 'Versandkosten',
        'help'     => 'Tragen Sie hier die pauschalen Versandkosten für Ihre Artikel in Euro ein.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aus Konfiguration übernehmen',
            ),
        ),
    ),
    'shippingmethodandcostprepare'           => array(
        'label' => 'Versandkosten',
        'help'  => 'Tragen Sie hier die pauschalen Versandkosten für Ihre Artikel in Euro ein. In der Produktvorbereitung können Sie die Werte für die ausgewählten Artikel individuell speichern.',
    ),
    'shippingcostmethod'              => array(
        'values' => array(
            '__ml_lump'   => MLI18n::gi()->ML_COMPARISON_SHOPPING_LABEL_LUMP,
            '__ml_weight' => 'Versandkosten = Artikel-Gewicht',
        ),
    ),
    'paymentmethod'                   => array(
        'label'  => 'Zahlungsart <span class="bull">•</span>',
        'help'   => '
            Geben Sie hier die gewünschten Standard-Zahlungsarten für das Preisvergleichs-Portal an (Mehrfachauswahl möglich).<br />
            Sie können die Zahlungsarten unter "Produkte vorbereiten" jederzeit individuell für die vorzubereitenden Produkte anpassen.<br />
        ',
        'values' => array(
            'PAYPAL'     => 'PayPal',
            'CREDITCARD' => 'Kreditkarte',
            'SOFORT'     => 'Sofort&uuml;berweisung',
            'PRE'       => 'Vorkasse',
            'COD'       => 'Nachnahme',
            'BANKENTER' => 'Bankeinzug',
            'BILL'      => 'Rechnung',
            'GIROPAY'   => 'Giropay',
            'CLICKBUY'  => 'Click&Buy',
            'SKRILL'    => 'Skrill',
        ),
    ),
    'access.inventorypath'            => array(
        'label' => 'Pfad zu Ihrer CSV-Tabelle',
        'help'  => '
            <strong>Hinweis zum CSV-Feed</strong><br /><br />
            Der hier angezeigte CSV-Link ist der Datenfeed, den Sie bei idealo hinterlegen müssen.<br />
            Bitte tragen Sie diese URL in Ihrem idealo-Händleraccount im Bereich &bdquo;Datenfeed&ldquo; bzw. &bdquo;Produktdaten&ldquo; ein.<br /><br />
            <strong>Formatvorgaben</strong>
            <ul>
                <li>Trennzeichen: |</li>
                <li>Kodierung: UTF-8</li>
                <li>Preise mit Punkt als Dezimaltrennzeichen (z.&nbsp;B. 199.99)</li>
                <li>Der Feed muss öffentlich erreichbar sein und wird regelmäßig von idealo abgerufen</li>
            </ul>
        ',
    ),
    'shippingtime'                    => array(
        'label'    => 'Versandzeit',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aus Konfiguration übernehmen',
            ),
        )
    ),
    'shippingtimetype'                => array(
        'values' => array(
            '__ml_lump'   => array('title' => 'Pauschal (aus rechtem Feld)',),
            'immediately' => array('title' => 'sofort lieferbar',),
            '4-6days'     => array('title' => 'ca. 4-6 Werktage',),
            '1-2days'     => array('title' => 'ab Zahlungseingang innerhalb 1-2 Werktagen beim Kunden',),
            '2-3days'     => array('title' => '2-3 Tage',),
            '4weeks'      => array('title' => 'Lieferzeit: 4 Wochen',),
            '24h'         => array('title' => 'versandfertig in 24 Stunden',),
            '1-3days'     => array('title' => 'sofort lieferbar, 1 - 3 Werktage',),
            '3days'       => array('title' => 'versandfertig in 3 Tagen',),
            '3-5days'     => array('title' => '3-5 Werktage',),
        ),
    ),
    'shippingtimeproductfield'        => array(
        'label' => 'Versandzeit (Matching)',
        'help'  => '
            Über das Versandzeit-Matching können Sie am Artikel hinterlegte Attribute als Versandzeit automatisiert zu {#setting:currentMarketplaceName#} hochladen.<br />
            In der DropDown-Auswahl sehen Sie alle Attribute, die aktuell für Artikeln definiert sind. Sie können jederzeit neue Attribute über die Shop-Verwaltung hinzufügen und verwenden.
        ',
    ),
    'depositmethod'                   => array(
        'label' => 'Pfand / Deposit',
        'help'  => '
            Wenn Ihre Artikel einen gesetzlich vorgeschriebenen Pfandbetrag enthalten (z.B. Batteriepfand gem&auml;&szlig; &sect;19 BattG-DG), k&ouml;nnen Sie hier den Pfandbetrag konfigurieren.<br />
            W&auml;hlen Sie &bdquo;Pfandbetrag pauschal aus Textfeld &uuml;bernehmen&ldquo; und geben Sie den Betrag im rechten Feld ein, oder w&auml;hlen Sie ein Shop-Attribut, aus dem der Wert automatisch ausgelesen wird.
        ',
    ),
    'deposittype'                     => array(
        'firstoption' => 'nicht Anwenden',
        'group_attributes' => 'Pfandbetrag aus einem Shop-Attribut auslesen',
        'group_additional' => 'Zus&auml;tzliche Optionen',
        'option_freetext' => 'Pfandbetrag pauschal aus Textfeld &uuml;bernehmen',
    ),
    'depositmethod_freetext'          => array(
        'label' => 'Pfandbetrag:',
    ),
    'prepare_deposit'                 => array(
        'label' => 'Pfand / Deposit',
        'help'  => 'Pfandbetrag in Euro (z.B. 7.50). Leer lassen, wenn kein Pfand anfallen soll.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aus Konfiguration &uuml;bernehmen',
            ),
        ),
    ),
    'campaignlink' => array(
        'label' => 'Kampagnenlink',
        'help' => 'Um ein Kampagnenlink anzulegen, der sich speziell nachverfolgen lässt, geben Sie bitte eine Zeichenkette ohne Sonderzeichen (z. B. Umlaute, Interpunktionszeichen und Leerzeichen) ein, wie zum Beispiel "allesmussraus".',
    ),
    'campaignparametername' => array(
        'label' => 'Kampagnenparametername',
        'help' => 'Hier können Sie den Parameternamen für den Kampagnenlink festlegen, der in der URL verwendet wird. Wenn kein eigener Wert angegeben wird, wird standardmäßig „mlcampaign“ verwendet. Bitte geben Sie eine Zeichenkette ohne Sonderzeichen ein (z. B. keine Umlaute, Interpunktionszeichen oder Leerzeichen), wie zum Beispiel „kampagne1“.',
    ),
    'prepare_title' => array(
        'label' => 'Titel',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}',
            ),
        )
    ),
    'prepare_description' => array(
        'label' => 'Beschreibung',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Produktbilder',
        'hint' => 'Maximal 3 Produktbilder ',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => '{#i18n:ML_PRODUCTPREPARATION_ALWAYS_USE_FROM_WEBSHOP#}',
            ),
        )
    ),
    'currency' => array(
        'label' => 'Währung',
        'hint' => '',
    ),
    'itemconditiontype' => array(
        'label' => 'Artikelzustand',
        'help'  => 'Wählen Sie den Zustand Ihrer Artikel. Dieser Wert wird als "conditionType" an idealo übermittelt (Standard: Neu). In der Produktvorbereitung können Sie ihn für die ausgewählten Artikel individuell anpassen.',
        'values' => array(
            'NEW' => 'Neu',
            'AS_NEW' => 'Wie neu',
            'REFURBISHED' => 'Generalüberholt',
            'USED' => 'Gebraucht',
        ),
    ),
    'itemcondition' => array(
        'label' => 'Genauer Zustand',
        'help'  => 'Geben Sie einen genaueren Zustand an. Dieser Wert wird als "condition" an idealo übermittelt (Standard: Ausgezeichnet) und ist in der Regel für gebrauchte oder generalüberholte Artikel relevant.',
        'values' => array(
            'EXCELLENT' => 'Ausgezeichnet',
            'VERY_GOOD' => 'Sehr gut',
            'GOOD' => 'Gut',
            'ACCEPTABLE' => 'Akzeptabel',
        ),
    ),
    'freereturndays' => array(
        'label' => 'Kostenlose Rücksendung (Tage)',
        'help'  => 'Anzahl der Tage, innerhalb derer die Rücksendung kostenfrei ist. Wird als "freeReturnDays" an idealo übermittelt (z. B. 14). Hier vorbelegt und in der Produktvorbereitung je Artikel anpassbar.',
    ),
    'eecspectrum' => array(
        'label' => 'Energieeffizienz-Spektrum',
        'help'  => 'Die Skala des Energielabels. Wird als "eec_spectrum" an idealo übermittelt (z. B. A-G). Hier vorbelegt und in der Produktvorbereitung je Artikel anpassbar.',
    ),
    'eecefficiencyclass' => array(
        'label' => 'Energieeffizienzklasse',
        'help'  => 'Die Energieeffizienzklasse des Produkts. Wird als "eec_efficiencyClass" an idealo übermittelt (z. B. A).',
    ),
    'eeclabelurl' => array(
        'label' => 'Link zum Energielabel',
        'help'  => 'Link zum Bild des Energielabels. Wird als "eec_labelUrl" an idealo übermittelt.',
    ),
    'eecdatasheeturl' => array(
        'label' => 'Link zum Datenblatt',
        'help'  => 'Link zum Produktdatenblatt. Wird als "eec_dataSheetUrl" an idealo übermittelt.',
    ),
    'eecversion' => array(
        'label' => 'EEK-Version',
        'help'  => 'Die Version des Energieeffizienzlabels. Wird als "eec_version" an idealo übermittelt (z. B. 0).',
    ),
    'freereturndaysprepare' => array(
        'label' => 'Kostenlose Rücksendung (Tage)',
        'help'  => 'Anzahl der Tage, innerhalb derer die Rücksendung kostenfrei ist. Wird als "freeReturnDays" an idealo übermittelt (z. B. 14).',
    ),
    'eecspectrumprepare' => array(
        'label' => 'Energieeffizienz-Spektrum',
        'help'  => 'Die Skala des Energielabels. Wird als "eec_spectrum" an idealo übermittelt (z. B. A-G).',
    ),
));
