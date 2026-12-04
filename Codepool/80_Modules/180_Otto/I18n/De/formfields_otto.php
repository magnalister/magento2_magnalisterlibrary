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
 * (c) 2010 - 2025 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLI18n::gi()->add('formfields_otto', array(
    'vat' => array(
        'label' => 'Steuern',
        'hint' => ''
    ),
    'vat.taxclass' => array(
        'label' => 'Shop Steuerklasse',
        'hint' => ''
    ),
    'vat.ottocode' => array(
        'label' => 'OTTO Steuercode',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Sprache',
        'hint' => ''
    ),
    'prepare.descriptionsource' => array(
        'label' => 'Beschreibung aus Feld',
        'help' => 'Wählen Sie ein Feld Ihres Shops (z. B. ein Metafeld, eine Eigenschaft oder ein Zusatzfeld), dessen Wert als Produktbeschreibung an OTTO übertragen wird. Bei Varianten wird zuerst die Variante, dann der Hauptartikel gelesen. Ist das Feld leer oder nichts ausgewählt, wird die Produktbeschreibung des Shops verwendet.<br /><br />Die Beschreibung wird beim Hochladen gesendet, nicht mit der Preis- und Lagersynchronisation. Laden Sie bereits eingestellte Artikel erneut hoch.<br /><br />Haben Sie in der Vorbereitung eine eigene Beschreibung gespeichert, hat diese Vorrang. Wählen Sie die Artikel dann in der Vorbereiten-Liste aus und führen Sie „Vorbereitung für die Artikelbeschreibung aufheben“ aus.',
    ),
    'imagesize' => array(
        'label' => 'Bildgröße',
        'hint' => ''
    ),
    'delivery' => array(
        'label' => 'Versand',
        'hint' => 'Wenn „Aus Versandprofil übernehmen“ ausgewählt ist, wird die Standardbearbeitungszeit aus dem Versandprofil verwendet. Andernfalls wird diese überschrieben und bleibt unverändert, selbst wenn das Versandprofil geändert wird. Die Bearbeitungszeit gibt an, wie lange der Händler benötigt, um eine Bestellung für den Versand vorzubereiten.<br><br>
                    Hinweis: Die Bearbeitungszeit wird in „Arbeitstagen“ angegeben. Sie beschreibt die Zeit von der Auftragsfreigabe bis zur Übergabe an den Versanddienstleister. Eine „1“ gilt bis zur Cut-Off-Zeit als taggleicher Versand (0 Tage).'

    ),
//    'deliverytype' => array(
//        'label' => 'Art der Zustellung'
//    ),
//    'deliverytime' => array(
//        'label' => 'Lieferzeit in Tagen'
//    ),
    'shippingprofile' => array(
        'label' => 'Versandprofil',
    ),
    'processingtime' => array(
        'label' => 'Bearbeitungszeit',
    ),
    'prepare_title' => array(
        'label' => 'Title',
        'hint' => '',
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
    'prepare_mainimage' => array(
        'label' => 'Produkt-Hauptbild<span class="bull">•</span>',
        'help' => '<p>W&auml;hlen Sie hier das an Ihrem Shop-Produkt hinterlegte Bild, das als Hauptbild f&uuml;r OTTO verwendet werden soll.</p>
<p></p>
<p>Die &Uuml;bermittlung eines Produkt-Hauptbildes ist f&uuml;r OTTO verpflichtend. Es muss freigestellt und mit wei&szlig;em Hintergrund &uuml;bermittelt werden.</p>
<p></p>
<p>Wenn Sie die Option "Immer aktuell aus dem Web-Shop verwenden" w&auml;hlen, so wird das erste, an Ihrem Shop-Produkt hinterlegte Bild, an OTTO &uuml;bermittelt.</p>
<p></p>
<p>Bitte beachten Sie, dass Sie f&uuml;r bereits an OTTO hochgeladene Produkte einen erneuten Produkt-Upload in magnalister durchf&uuml;hren m&uuml;ssen, damit die &Auml;nderungen zum Produkt-Hauptbild &uuml;bernommen werden.</p>',
        'hint' => '',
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
    'freightforwarding' => array(
        'label' => 'Lieferung per Spedition',
        'hint' => 'Geben Sie an, ob Ihr Produkt per Spedition versendet wird.',
    ),
    'orderstatus.open' => array(
        'label' => 'Webshop-Status für “offene” Bestellungen',
        'help' => '
            <p>Der OTTO Market Bestellstatus “offen” bedeutet, dass der Käufer die Ware bereits bezahlt hat. Sie kann also risikofrei versendet werden.</p>
            <p>Wählen Sie hier den entsprechenden Webshop-Bestellstatus, den eine importierte OTTO Market Bestellung mit dem Status “offen” erhalten soll.</p>
        ',
    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Zahlstatus im Shop',
        'help' => 'W&auml;hlen Sie hier, welcher Webshop-Zahlstatus während des magnalister Bestellimports in den Bestelldetails hinterlegt werden soll.'
    ),

    /*
    'paymentmethods' => array(
        'label' => 'Payment Methods',
        'help' => 'Payment method that will apply to all orders imported from OTTO Market. Standard: "OTTO Market"<br><br>
            This setting is necessary for the invoice and shipping notice, and for editing orders later in the Shop or via ERP.'
    ),
    'shippingservice' => array(
        'label' => 'Shipping Service',
        'help' => 'Shipping methods that will be assigned to all OTTO Market orders. Standard: "Marketplace"<br><br>
            This setting is necessary for the invoice and shipping notice, and for editing orders later in the Shop or via ERP.'
    ),*/

    'orderstatus.standardshipping' => array(
        'label' => 'Versanddienstleister für versendete Bestellungen',
        'hint' => 'OTTO Market lässt nur bestimmte Versanddienstleister zu.<br>Bitte achten Sie darauf, dass Sie nur gültige Daten angeben.'
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Versanddienstleister (Spedition) für versendete Bestellungen',
        'hint' => 'OTTO Market lässt nur bestimmte Versanddienstleister zu.<br>Bitte achten Sie darauf, dass Sie nur gültige Daten angeben.'
    ),
    'orderstatus.shippedaddress' => array(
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
    'orderstatus.shippedaddress.returnwarehouse' => array(
        'label' => 'Retourenlager',
        'firstoption' => 'Wie im Feld „Retourenlager“'
    ),
    'orderstatus.carrier' => array(
        'label' => 'Spediteur',
        'help' => 'Vorausgew&auml;hlter Spediteur beim Best&auml;tigen des Versandes nach OTTO Market.',
    ),
    'customfield.carrier' => array(
        'label' => 'Versanddienstleister'
    ),
    'return.carrier' => array(
        'label' => 'Versanddienstleister des Retourenschein',
        'hint' => 'OTTO Market lässt nur bestimmte Versanddienstleister zu.<br>Bitte achten Sie darauf, dass Sie nur gültige Daten angeben.'
    ),
    'return.trackingkey' => array(
        'label' => 'Retouren-Sendungsnummer des Retourenschein',
        'hint' => '<span style="color: red">Hinweis: Die Angabe der Retouren-Sendungsnummer ist für die Versandbestätigung bei OTTO verpflichtend!</span>'
    ),
    'trackingkey' => array(
        'label' => 'Send Tracking Key Option',
    ),
    'customfield.trackingnumber' => array(
        'label' => 'Sendungsnummer'
    ),
));

MLI18n::gi()->add('otto_prepare_form', array(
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

MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__firstoption'} = 'OTTO-Standard-Retourenlager wird verwendet';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__pleaseselect'} = 'Bitte Retourenlager auswählen';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__label'} = 'Retourenlager';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__notloaded'} = 'Retourenlager konnten nicht geladen werden';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__savedvalue'} = 'Gespeichertes Retourenlager (Liste konnte nicht geladen werden)';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__unknown'} = 'Gewähltes Retourenlager existiert bei OTTO nicht mehr – bitte neu wählen';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__multiplewarning'} = 'OTTO: Sie haben mehrere Retourenlager bzw. Retouren-Carrier. Bitte wählen Sie im Feld „Retourenlager“, welches magnalister bei der Versandbestätigung übermittelt. Ohne Auswahl lehnt OTTO Versandbestätigungen ab.';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__unknownwarning'} = 'OTTO: Das gewählte Retourenlager gibt es bei OTTO nicht mehr. Bitte wählen Sie im Feld „Retourenlager“ ein neues aus, sonst kann OTTO Versandbestätigungen ablehnen.';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__help'} = '<p>Das Retourenlager, das magnalister bei der Versandbestätigung an OTTO übermittelt. Retourenlager werden im OTTO Partner-Portal (portal.otto.market) angelegt und verwaltet. OTTO verlangt dies, sobald Sie mehr als ein Retourenlager oder mehr als einen Retouren-Carrier haben. Für einzelne Versandorte können Sie unter „Bestätigen Sie die Versand- und Absenderadresse mit“ ein eigenes Retourenlager wählen; dieses Feld gilt für alle übrigen.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetextfield_shopware'} = 'OTTO Retourenlager';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetextfield_shopware6'} = 'Retourenlager (Tab „magnalister“ der Bestellung)';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetexthelp'} = '<p><b>magnalister fügt ein Feld hinzu:</b> magnalister legt in den Bestelldetails das Feld <b>„{#FieldName#}“</b> an.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__freetexthelp_neworders'} = '<p>Bei Shopify und WooCommerce bekommen nur Bestellungen das Feld, die ab jetzt importiert werden.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__shopfieldhelp'} = '<p><b>Zusatzfelder:</b> magnalister liest das Retourenlager pro Bestellung aus dem gewählten Feld der Bestellung in Ihrem Shop.</p>';
MLI18n::gi()->{'formfields_otto__orderstatus.returnwarehouse__orderfieldhelp'} = '<p>Tragen Sie im Feld der Bestellung ein, welches Retourenlager an OTTO übermittelt werden soll – bevor die Bestellung auf „Versendet“ gesetzt wird:</p><ul><li>den Namen des Retouren-Versanddienstleisters, z. B. <b>DHL</b> oder <b>GLS</b> (geht nur, wenn es bei OTTO genau ein Retourenlager mit diesem Versanddienstleister gibt), oder</li><li>die OTTO-ID des Retourenlagers (returnAddressCarrierId).</li></ul><p>Bleibt das Feld leer, verwendet OTTO das Standard-Retourenlager. Einen Wert, den magnalister keinem Retourenlager zuordnen kann, finden Sie im Fehlerlog; die Versandbestätigung wird dann ohne Retourenlager gesendet.</p><p>Hat ein Versandort unter „Bestätigen Sie die Versand- und Absenderadresse mit“ ein eigenes Retourenlager, gilt für diesen Versandort das dort gewählte Lager. Das Feld in der Bestellung wird dann nicht ausgewertet.</p>';
MLI18n::gi()->{'otto_syncorderstatus_errorlog_returnwarehouse_unknown'} = 'OTTO Versandbestätigung: Das Retourenlager „{#Value#}“ aus dem Feld der Bestellung gibt es bei OTTO nicht. Bitte die OTTO-ID oder den Namen des Retouren-Versanddienstleisters (z. B. DHL) eintragen. Die Versandbestätigung wurde ohne Retourenlager gesendet (OTTO-Standard-Retourenlager).';
MLI18n::gi()->{'otto_syncorderstatus_errorlog_returnwarehouse_ambiguous'} = 'OTTO Versandbestätigung: Zum Versanddienstleister „{#Value#}“ aus dem Feld der Bestellung gibt es bei OTTO mehrere Retourenlager. Bitte die OTTO-ID des Retourenlagers eintragen. Die Versandbestätigung wurde ohne Retourenlager gesendet (OTTO-Standard-Retourenlager).';
MLI18n::gi()->{'otto_syncorderstatus_errorlog_returnwarehouse_notloaded'} = 'OTTO Versandbestätigung: Die Retourenlager konnten nicht von OTTO geladen werden. Der Wert „{#Value#}“ aus dem Feld der Bestellung konnte deshalb keinem Retourenlager zugeordnet werden. Die Versandbestätigung wurde ohne Retourenlager gesendet (OTTO-Standard-Retourenlager).';
