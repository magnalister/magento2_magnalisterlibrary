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

MLI18n::gi()->add('formfields_temu', array(
    'vat' => array(
        'label' => 'MwSt.',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Sprache',
        'hint' => ''
    ),
    'imagesize' => array(
        'label' => 'Bildgr&ouml;&szlig;e',
        'hint' => ''
    ),
    'provider' => array(
        'label' => 'Anbieter'
    ),
    'prepare_title' => array(
        'label' => 'Titel',
        'hint' => '',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Immer die aktuellsten Daten aus dem Webshop verwenden',
            ),
        )
    ),
    'prepare_description' => array(
        'label' => 'Beschreibung<span class="bull">&bull;</span>',
        'hint' => 'Detaillierte und informative Beschreibung des Produkts mit seinen Spezifikationen und Eigenschaften. Angebotsdetails, Versand- oder Shop-Informationen wie Preise, Lieferbedingungen usw. sind nicht erlaubt. Bitte beachten Sie, dass es pro Produkt nur eine Produktdetailseite gibt, die von allen Verk&auml;ufern geteilt wird, die dieses Produkt anbieten. F&uuml;gen Sie keine Hyperlinks, Bilder oder Videos hinzu.<br><br>Darf HTML-Elemente enthalten<br><br>Maximal 2.000 Zeichen',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Immer die aktuellsten Daten aus dem Webshop verwenden',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Produktbilder<span class="bull">&bull;</span>',
        'hint' => 'Mindestens 1 Produktbild',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Immer die aktuellsten Daten aus dem Webshop verwenden',
            ),
        )
    ),
    'processingtime' => array(
        'label' => 'Bearbeitungszeit in Werktagen',
        'hint' => 'Geben Sie hier an, wie viele Werktage Sie f&uuml;r die Auftragsbearbeitung ben&ouml;tigen (vom Eingang der Bestellung bis zum Versand der Ware).',
    ),
    'shippingtype' => array(
        'label' => 'Versandart',
        'help' => 'Geben Sie die Versandart ein. Verf&uuml;gbare Werte: PARCEL und FORWARDER',
    ),
    'freightforwarding' => array(
        'label' => 'Lieferung per Spedition',
        'hint' => 'Geben Sie an, ob Ihr Produkt per Spedition versendet wird.',
    ),
    'orderstatus.open' => array(
        'label' => 'Bestellstatus (Webshop)',
        'help' => '
            <p>Der Status, den eine von Temu importierte Bestellung im Shop automatisch erhalten soll.</p>
            <p>magnalister importiert ausschlie&szlig;lich bezahlte und versandbereite Temu-Bestellungen, die ohne Risiko versendet werden k&ouml;nnen.</p>
        ',
    ),
    'orderimport.blacklisting' => array(
        'label' => 'Kunden-E-Mails unterdr&uuml;cken',
        'help' => 'Aktivieren Sie diese Option, um zu verhindern, dass Ihr Shop Bestellbest&auml;tigungs- und Versandbenachrichtigungs-E-Mails an Temu-Kunden sendet. Empfohlen, um doppelte Benachrichtigungen zu vermeiden, da Temu die gesamte Kundenkommunikation &uuml;bernimmt.',
    ),
    'orderstatus.temu.warehouseid' => array(
        'label' => 'Lager-ID',
        'help' => 'W&auml;hlen Sie das Temu-Lager f&uuml;r Versandbest&auml;tigungen aus. Diese Lager-ID wird mit jeder Versandbest&auml;tigung an Temu gesendet.',
    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Zahlungsstatus (Webshop)',
        'help' => '<p>Temu &uuml;bermittelt keinen Zahlungsstatus f&uuml;r importierte Bestellungen.</p>
            <p>W&auml;hlen Sie hier den Webshop-Zahlungsstatus, der bei importierten Temu-Bestellungen in den Bestelldetails hinterlegt werden soll.</p>
            <p>Diese Einstellung ist wichtig f&uuml;r Rechnungen und Lieferscheine, die weitere Bearbeitung der Bestellung im Shop und f&uuml;r einige ERP-Systeme.</p>'
    ),
    'orderstatus.canceled' => array(
        'label' => 'Bestellung storniert wegen fehlendem Bestand mit',
        'help' => '
                <h3>Wichtige Hinweise zu Temu-Stornierungen: </h3>
                <p><strong>Unterst&uuml;tzte Gr&uuml;nde:</strong> Magnalister unterst&uuml;tzt derzeit nur Stornierungen wegen &bdquo;Kein Bestand&ldquo;. Um eine Bestellung wegen Betrug oder falscher Adresse zu stornieren, bearbeiten Sie diese bitte direkt in Ihrem Temu Seller Center, da Temu hierf&uuml;r Nachweise ben&ouml;tigt.</p>
                <p><strong>Voraussetzung f&uuml;r &bdquo;Kein Bestand&ldquo;:</strong> Bevor Sie hier eine &bdquo;Kein Bestand&ldquo;-Stornierung durchf&uuml;hren, verlangt Temu, dass der Artikel aus Ihrer aktiven Verkaufsliste entfernt wird. Wir planen, dies in einem zuk&uuml;nftigen Update zu automatisieren, aber bitte entfernen Sie vorerst das Produkt manuell aus Ihrer Temu-Verkaufsliste, bevor Sie stornieren.</p>      '
    ),
    'orderstatus.cancelreason' => array(
        'label' => 'Bestellung stornieren - Grund',
        'help' => 'Um eine Bestellung auf Temu zu stornieren, muss ein Grund angegeben werden',
    ),
    'orderstatus.shipping' => array(
        'label' => 'Versand best&auml;tigen mit',
        'help' => 'Hier legen Sie den Shop-Status fest, der den {#setting:currentMarketplaceName#}-Bestellstatus auf &bdquo;versendet&ldquo; setzt.'
    ),
    'orderstatus.standardshipping' => array(
        'label' => 'Versanddienstleister',
        'hint' => 'Temu erlaubt nur bestimmte Versanddienstleister. Bitte stellen Sie sicher, dass Sie nur g&uuml;ltige Daten angeben.'
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Speditions-Option',
        'hint' => 'Temu erlaubt nur bestimmte Spediteure. Bitte stellen Sie sicher, dass Sie nur g&uuml;ltige Daten angeben.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress' => array(
        'label' => 'Versand best&auml;tigen und Absenderadresse',
        'help' => 'Versandstatus best&auml;tigen und das Lager oder den Standort angeben, von dem die Sendung zur endg&uuml;ltigen Zustellung abgeholt wird.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.city' => array(
        'label' => 'Stadt'
    ),
    'orderstatus.shippedaddress.code' => array(
        'label' => 'L&auml;ndercode'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.zip' => array(
        'label' => 'PLZ'
    ),
    'orderstatus.shippedaddress.status' => array(
        'label' => 'Bestellstatus'
    ),
    'orderstatus.carrier' => array(
        'label' => 'Versanddienstleister',
        'help' => 'Vorausgew&auml;hlter Spediteur f&uuml;r die Versandbest&auml;tigung an Temu.',
    ),
    'customfield.carrier' => array(
        'label' => 'Versanddienstleister'
    ),
    'return.carrier' => array(
        'label' => 'Retouren-Versanddienstleister-Option',
        'hint' => 'Temu erlaubt nur bestimmte Versanddienstleister. Bitte stellen Sie sicher, dass Sie nur g&uuml;ltige Daten angeben.'
    ),
    'return.trackingkey' => array(
        'label' => 'Retouren-Tracking-Schl&uuml;ssel-Option',
    ),
    'trackingkey' => array(
        'label' => 'Sendungs-Tracking-Schl&uuml;ssel-Option',
    ),
    'customfield.trackingnumber' => array(
        'label' => 'Sendungsnummer'
    ),
    'orderstatus.return' => array(
        'label' => 'Retoure best&auml;tigen mit',
    ),
));

MLI18n::gi()->add('temu_prepare_form', array(
    'field' => array(
        'variationgroups' => array(
            'label' => 'Marktplatz-Kategorie<span class="bull">&bull;</span>',
            'hint' => '',
        ),
        'variationgroups.value' => array(
            'label' => 'Marktplatz-Kategorie:',
        ),
    ),
), false);
