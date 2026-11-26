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
 * (c) 2010 - 2021 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLI18n::gi()->add('formfields_obi', array(
    'country' => array(
        'label' => 'OBI-Site',
        'hint' => 'Wählen Sie die OBI-Site, auf der Ihre Produkte gelistet und Bestellungen importiert werden sollen.',
        'alert' => array(
            '*' => array(
                'title' => 'Neue OBI-Site ausgewählt',
                'content' => '
                    <p>Sie haben eine andere OBI-Site ausgewählt. Das wirkt sich auf weitere Optionen aus, da die OBI-Sites ggf. unterschiedliche Zahlungs- und Versandarten anbieten. Artikel werden dann auf die neue OBI-Site eingestellt und nur dort synchronisiert, Bestellungen ebenfalls nur von dort importiert.</p>
                    <p><strong>Soll die neue Einstellung &uuml;bernommen werden?</strong></p>
                ',
            ),
        ),
    ),
    'vat' => array(
        'label' => 'Steuern',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Sprache',
        'hint' => ''
    ),
    'imagesize' => array(
        'label' => 'Bildgröße',
        'hint' => ''
    ),
    'delivery' => array(
        'label' => 'Versand'
    ),
    'deliverytype' => array(
        'label' => 'Art der Zustellung'
    ),
    'deliverytime' => array(
        'label' => 'Lieferzeit in Tagen',
        'help' => '
                     <p>Hier k&ouml;nnen Sie die Lieferzeit festlegen, die w&auml;hrend der Preis-Lager-Synchronisation an den OBI-Marktplatz &uuml;bermittelt wird. Die &Uuml;bermittlung eines Wertes ist seitens OBI verpflichtend.</p>
                    <p>Sie haben folgende Optionen:</p>
                    <ul>
                        <li aria-level="1">
                            <p><strong>Attributsmatching<br><br></strong>Bitte w&auml;hlen Sie hier das Feld aus Ihrem Shopsystem, aus dem die Lieferzeit &uuml;bernommen werden soll. Beachten Sie, dass nicht jedes Shopsystem ein Standardfeld f&uuml;r die Lieferzeit vorsieht. Sie m&uuml;ssen daher ggf. zuerst ein Meta- bzw. Freitextfeld in Ihrem Shopsystem anlegen und in den Produktdetails pflegen.<br><br><strong>Wichtiger Hinweis</strong>: Erlaubte Werte f&uuml;r das Lieferzeitfeld sind nur ganze Tage (Beispiel: &ldquo;1&rdquo; f&uuml;r einen Tag Lieferzeit, &ldquo;2&rdquo; f&uuml;r zwei Tage Lieferzeit usw.)<br><br></p>
                        </li>
                    </ul>
                    <ul>
                        <li aria-level="1">
                            <p><strong>Standardwert<br><br></strong>M&ouml;chten Sie das Attributsmatching nicht verwenden, so belassen Sie unter&nbsp; &ldquo;Attributsmatching&rdquo; die Auswahl bei &ldquo;Kein Matching&rdquo;.<br><br>Nun k&ouml;nnen Sie im rechten Dropdown unter &ldquo;Standardwert&rdquo; die gew&uuml;nschte Lieferzeit ausw&auml;hlen (1 - 99 Tage), die dann f&uuml;r alle Produkte &uuml;bernommen wird. <br><br>Zus&auml;tzlicher Hinweis: Der Standardwert wird auch dann verwendet, wenn ein Matching unter &ldquo;Attributsmatching&rdquo; konfiguriert ist, aber im entsprechenden Feld im Shopsystem kein Wert eingetragen ist.</p>
                        </li>
                    </ul>'
    ),
    'deliverytime_default' => array(
        'label' => 'Standardwert',
    ),
    'prepare_ean' => array(
        'label' => 'EAN<span class="bull">•</span>',
        'hint' => 'Eindeutige Produktkennung (EAN/GTIN). Pflichtfeld für OBI.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aktuell aus Web-Shop verwenden',
            ),
        ),
    ),
    'prepare_brand' => array(
        'label' => 'Marke<span class="bull">•</span>',
        'hint' => 'Markenname des Produkts. Pflichtfeld für OBI.',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aktuell aus Web-Shop verwenden',
            ),
        ),
    ),
    'prepare_title' => array(
        'label' => 'Titel',
        'hint' => '',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aktuell aus Web-Shop verwenden',
            ),
        ),
    ),
    'prepare_mainimage' => array(
        'label' => 'Hauptbild<span class="bull">•</span>',
        'hint' => 'Wählen Sie das Hauptbild für das Produkt',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aktuell aus Web-Shop verwenden',
            ),
        )
    ),
    'prepare_variationgroups' => array(
        'label' => 'Marktplatz-Kategorie<span class="bull">•</span>',
        'hint' => 'Wählen Sie die OBI Kategorie für das Produkt',
    ),
    'prepare_description' => array(
        'label' => 'Beschreibung<span class="bull">•</span>',
        'hint' => 'Detaillierte und informative Beschreibung des Produkts mit seinen Spezifikationen und Eigenschaften. Angebotsdetails, Versand- oder Shopinformationen wie Preise, Lieferbedingungen, etc. sind nicht erlaubt. Bitte beachten Sie, dass es nur eine Produktdetailseite pro Produkt gibt, die von allen Verkäufern, die dieses Produkt anbieten, geteilt wird. Fügen Sie keine Hyperlinks, Bilder oder Videos hinzu.<br><br>May contain HTML elements<br><br>Maximal 2000 Zeichen',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aktuell aus Web-Shop verwenden',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Produktbilder<span class="bull">•</span>',
        'hint' => 'Es muss mindestens ein Bild übermittelt werden',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aktuell aus Web-Shop verwenden',
            ),
        )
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
    'processingtime' => array(
        'label' => 'Lieferzeit in Werktagen',
        'hint' => 'Tragen Sie hier ein, wie viele Werktage vom Zeitpunkt der Bestellung durch den Kunden es bis zum Erhalt des Pakets dauert.',
    ),
    'deliverytype_config' => array(
        'label' => 'Versand',
        'help' => 'Legen Sie hier die Standard-Versandart gemäß OBI-Vorgabe fest (Parcel 1–9, Freight 1–9 oder Free Shipping). Dieser Wert wird bei der Produktvorbereitung automatisch übernommen, sofern dort nichts anderes konfiguriert wurde.',
    ),
    'deliverytime_config' => array(
        'label' => 'Lieferzeit in Tagen',
        'help' => 'Standard-Lieferzeit in Werktagen (1–99). Dieser Wert wird bei der Produktvorbereitung automatisch übernommen, sofern dort nichts anderes konfiguriert wurde.',
    ),
    'prepare_deliverytype' => array(
        'label' => 'Versand<span class="bull">•</span>',
        'hint' => 'Versandart für das Produkt gemäß OBI-Vorgabe (Parcel 1–9, Freight 1–9 oder Free Shipping).',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aus Konfiguration übernehmen',
            ),
        ),
    ),
    'prepare_deliverytime' => array(
        'label' => 'Lieferzeit in Tagen<span class="bull">•</span>',
        'hint' => 'Lieferzeit in Werktagen (1–99).',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'immer aus Konfiguration übernehmen',
            ),
        ),
    ),
    'freightforwarding' => array(
        'label' => 'Lieferung per Spedition',
        'hint' => 'Geben Sie an, ob Ihr Produkt per Spedition versendet wird.',
    ),
    'orderstatus.open' => array(
        'label' => 'Webshop-Status für “offene” Bestellungen',
        'help' => '
            <p>Der OBI Bestellstatus “offen” bedeutet, dass der Käufer die Ware bereits bezahlt hat. Sie kann also risikofrei versendet werden.</p>
            <p>Wählen Sie hier den entsprechenden Webshop-Bestellstatus, den eine importierte OBI Bestellung mit dem Status “offen” erhalten soll.</p>
        ',
    ),
    'orderstatus.cancelreason' => array(
        'label' => 'Bestellung stornieren - Grund',
        'help' => 'Um eine Bestellung auf OBI zu stornieren muss ein Grund angebeben werden',
    ),
    'orderstatus.return' => array(
        'label' => 'Retoure',
        'help' => 'Setzen Sie hier den Shop-Status, der auf {#setting:currentMarketplaceName#} automatisch den Status "Retoure" setzen soll.',
    ),
//    'orderstatus.cancellationreason' => array(
//        'label' => 'Bestellung stornieren - Grund',
//        'hint'  => 'Um eine Bestellung auf OBI zu stornieren muss ein Grund angebeben werden',
//    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Zahlstatus im Shop',
        'help' => 'W&auml;hlen Sie hier, welcher Webshop-Zahlstatus während des magnalister Bestellimports in den Bestelldetails hinterlegt werden soll.'
    ),
    'orderstatus.standardshipping' => array(
        'label' => 'Versanddienstleister für versendete Bestellungen',
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Versanddienstleister (Spedition) für versendete Bestellungen',
        'hint' => 'OBI lässt nur bestimmte Versanddienstleister zu.<br>Bitte achten Sie darauf, dass Sie nur gültige Daten angeben.'
    ),
    'orderstatus.shipped' => array(
        'label' => 'Bestätigen Sie die Versand- und Absenderadresse mit',
        'help' => 'Bestätigen Sie den Versand mit den Webshop-Status und das Lager oder den Ort, von dem die Sendung zur endgültigen Zustellung Versand wird.'
    ),
    'orderstatus.shippedaddress.city' => array(
        'label' => 'Stadt'
    ),
    'orderstatus.shippedaddress.code' => array(
        'label' => 'Land'
    ),
    'orderstatus.shippedaddress.zip' => array(
        'label' => 'Postleitzahl'
    ),
    'orderstatus.carrier' => array(
        'label' => 'Spediteur',
        'help' => 'Vorausgew&auml;hlter Spediteur beim Best&auml;tigen des Versandes nach OBI.',
    ),
    'customfield.carrier' => array(
        'label' => 'Versanddienstleister'
    ),
    'return.carrier' => array(
        'label' => 'Versanddienstleister des Retourenschein',
        'hint' => 'OBI lässt nur bestimmte Versanddienstleister zu.<br>Bitte achten Sie darauf, dass Sie nur gültige Daten angeben.'
    ),
    'return.trackingkey' => array(
        'label' => 'Retouren-Sendungsnummer des Retourenschein',
        'hint' => '<span style="color: red">Hinweis: Die Angabe der Retouren-Sendungsnummer ist für die Versandbestätigung bei OBI verpflichtend!</span>'
    ),
    'trackingkey' => array(
        'label' => 'Send Tracking Key Option',
    ),
    'customfield.trackingnumber' => array(
        'label' => 'Sendungsnummer'
    ),
    'warehouseid' => array(
        'label' => 'WarehouseId',
    ),
    'prepare_parcel_dimensions' => array(
        'label' => 'Paketabmessungen<span class="bull">•</span>',
        'hint' => 'Maße und Gewicht des verpackten Produkts (inkl. Verpackung). Gewicht in Kilogramm (kg), alle Längenangaben in Millimetern (mm).',
    ),
    'prepare_parcelweight' => array(
        'label' => 'Paketgewicht (kg)',
        'hint' => 'Gewicht des verpackten Produkts in Kilogramm',
    ),
    'prepare_parcelwidth' => array(
        'label' => 'Paketbreite (mm)',
        'hint' => 'Breite des verpackten Produkts in Millimetern',
    ),
    'prepare_parcelheight' => array(
        'label' => 'Pakethöhe (mm)',
        'hint' => 'Höhe des verpackten Produkts in Millimetern',
    ),
    'prepare_parcellength' => array(
        'label' => 'Paketlänge (mm)',
        'hint' => 'Länge des verpackten Produkts in Millimetern',
    ),
    'prepare_real_dimensions' => array(
        'label' => 'Produktabmessungen<span class="bull">•</span>',
        'hint' => 'Tatsächliche Maße und Gewicht des Produkts ohne Verpackung. Gewicht in Kilogramm (kg), alle Längenangaben in Millimetern (mm).',
    ),
    'prepare_realweight' => array(
        'label' => 'Produktgewicht (kg)',
        'hint' => 'Gewicht des Produkts ohne Verpackung in Kilogramm',
    ),
    'prepare_realwidth' => array(
        'label' => 'Produktbreite (mm)',
        'hint' => 'Breite des Produkts in Millimetern',
    ),
    'prepare_realheight' => array(
        'label' => 'Produkthöhe (mm)',
        'hint' => 'Höhe des Produkts in Millimetern',
    ),
    'prepare_reallength' => array(
        'label' => 'Produktlänge (mm)',
        'hint' => 'Länge des Produkts in Millimetern',
    ),
    'prepare_base_price' => array(
        'label' => 'Grundpreis<span class="bull">•</span>',
        'hint' => 'Grundpreis-Basis für die Berechnung des Preises pro Einheit.',
    ),
    'prepare_baseprice_divisor' => array(
        'label' => 'Grundpreis-Divisor',
        'hint' => 'Divisor zur Berechnung des Grundpreises (z. B. 100 für 100 g)',
    ),
    'prepare_baseprice_unit' => array(
        'label' => 'Grundpreis-Einheit',
        'hint' => 'Einheit für den Grundpreis (z. B. KG, L, STK)',
    ),
));

MLI18n::gi()->add('obi_prepare_form', array(
    'field' => array(
        'variationgroups' => array(
            'label' => 'Marktplatz-Kategorie<span class="bull">•</span>',
            'hint' => '',
        ),
        'variationgroups.value' => array(
            'label' => 'Marktplatz-Kategorie:',
        ),
    ),
), false);
