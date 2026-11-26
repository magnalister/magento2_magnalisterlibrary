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
 * (c) 2010 - 2020 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

MLI18n::gi()->form_config_orderimport_exchangerate_update_help = '{#i18n:configuration_price_field_exchangerate_help#}';
MLI18n::gi()->form_config_orderimport_exchangerate_update_alert = '<strong>Achtung:</strong>
<p>
Durch Aktivieren wird der im Web-Shop hinterlegte Wechselkurs mit dem Import Dienst aktualisiert, der in Magento unter "System" > "Währungen verwalten“ aktiviert ist. 
<u>Dadurch werden auch die Preise in Ihrem Web-Shop mit dem aktualisierten Wechselkurs zum Verkauf angezeigt:</u>
</p>
<p>
Folgende Funktionen lösen die Aktualisierung aus:
<ul>
<li>Bestellimport</li>
<li>Artikel-Vorbereitung</li>
<li>Artikel-Upload</li>
<li>Lager-/Preis-Synchronisation</li>
</ul>
</p>
';

MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_label'} = 'Steuerklasse für Produkte außerhalb des Shops';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_help'} = 'Wählen Sie die Steuerklasse aus, die für Produkte verwendet werden soll, die im Shop nicht gefunden werden. Diese Einstellung arbeitet mit den Versand- und Rechnungsadressdaten der Bestellung und ermöglicht es Magento 2, die Steuer basierend auf dem Zielland mithilfe der integrierten Steuerberechnungsfunktion zu berechnen. Produktsteuerklassen in Magento können hier gefunden und definiert werden:<br/>
Stores > Steuern > Steuerregeln';
MLI18n::gi()->{'formfields__mwst.fallback__label'} = 'Ersatz-Mehrwertsteuer für Nicht-Shop-Artikel';
MLI18n::gi()->{'formfields__mwst.fallback__hint'} = 'Der Ersatz-Mehrwertsteuersatz (in %) für Nicht-Shop-Artikel bei Bestellimporten, falls die Mehrwertsteuer nicht anhand der Versandadresse, Rechnungsadresse und Produktsteuerklasse berechnet werden kann.';
MLI18n::gi()->{'formfields__mwst.fallback__help'} = '
        Dieser Ersatz-Mehrwertsteuersatz wird für Nicht-Shop-Artikel bei Bestellimporten verwendet, wenn die Mehrwertsteuer nicht anhand der Versandadresse, Rechnungsadresse und Produktsteuerklasse ermittelt werden kann.<br />
        <br />
        Ist eine Mehrwertsteuerberechnung nicht möglich, weil der Artikel nicht im Webshop gefunden wird oder die erforderlichen Steuerinformationen fehlen, wendet magnalister den hier angegebenen Ersatzsatz an.<br />
        <br />
        So wird sichergestellt, dass immer ein Steuersatz angewendet wird, auch wenn Marktplätze beim Bestellimport keine ausreichenden Mehrwertsteuerangaben liefern.
    ';
MLI18n::gi()->{'magento2_configform_orderimport_nonshopproducttaxclassid_empty_value'} = 'Immer den Fallback-Wert verwenden';