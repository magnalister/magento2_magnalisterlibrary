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

MLI18n::gi()->formfields_walmart__lang = 'Sprache';
MLI18n::gi()->{'formfields_walmart__orderstatus.open'} = 'Bestellstatus (Webshop)';
// Config › Orders › Order status sync
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__label'} = 'Status-Synchronisation';
MLI18n::gi()->{'formfields_walmart__orderstatus.sync__help'} = 'Automatisch: magnalister prüft regelmäßig Ihre Walmart-Bestellungen im Shop. Bekommt eine Bestellung den Status "Versand bestätigen mit", wird der Versand bei Walmart bestätigt, mit dem Versanddienstleister und der Sendungsnummer der Bestellung; bekommt sie den Status "Bestellung stornieren mit", wird sie bei Walmart storniert. Bestätigen Sie den Versand zeitnah: Walmart storniert Bestellungen, die nicht rechtzeitig versendet werden.';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__label'} = 'Versand bestätigen mit';
MLI18n::gi()->{'formfields_walmart__orderstatus.shipped__help'} = 'Der Shop-Status, der den Versand der ganzen Bestellung bei Walmart bestätigt. Walmart braucht eine Sendungsnummer: Tragen Sie sie in der Bestellung ein, bevor Sie diesen Status setzen.';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__label'} = 'Versanddienstleister';
MLI18n::gi()->{'formfields_walmart__orderstatus.carrier.default__help'} = 'Walmart akzeptiert nur die Versanddienstleister seiner Liste. Wählen Sie einen Walmart-Versanddienstleister für alle Bestellungen, ordnen Sie Ihre Shop-Versandarten Walmart-Versanddienstleistern zu, übernehmen Sie ihn aus einem Feld der Bestellung oder geben Sie einen Namen genau wie in Walmarts Liste ein.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__label'} = 'Bestellung stornieren mit';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelled__help'} = 'Der Shop-Status, der alle offenen Artikel der Bestellung bei Walmart storniert. Walmart erstattet dem Kunden dann den Betrag.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__label'} = 'Stornogrund';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__hint'} = 'Bei "Nicht vorrätig" setzt Walmart den Bestand des Artikels bis zum nächsten Bestandsabgleich auf 0.';
MLI18n::gi()->{'formfields_walmart__orderstatus.cancelreason__help'} = 'Walmart braucht für jede Stornierung einen Grund. Wählen Sie "Betrug – Versand stoppen" nur, nachdem Sie Walmart wegen der Bestellung kontaktiert haben.';

MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__label'} = 'Walmart-Produkttyp';
MLI18n::gi()->{'formfields_walmart__prepare_variationgroups__help'} = 'Wählen Sie den Walmart-Produkttyp (Leaf-Kategorie) für dieses Produkt. Dessen Pflichtattribute werden anschließend unten zugeordnet.';

// Apply form - details (one product, or the variants of one master)
MLI18n::gi()->{'formfields_walmart__prepare_description__label'} = 'Beschreibung<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_description__hint'} = 'Walmart "Site Description". Einfaches HTML ist erlaubt (Absätze, Listen, Fettdruck).';
MLI18n::gi()->{'formfields_walmart__prepare_description__optional__checkbox__labelNegativ'} = 'immer aktuell aus Web-Shop verwenden';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__label'} = 'Hauptbild<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__hint'} = '';
MLI18n::gi()->{'formfields_walmart__prepare_mainimage__optional__checkbox__labelNegativ'} = 'immer aktuell aus Web-Shop verwenden';
MLI18n::gi()->{'formfields_walmart__prepare_images__label'} = 'Bilder<span class="bull">•</span>';
MLI18n::gi()->{'formfields_walmart__prepare_images__hint'} = 'Manche Produkttypen verlangen eine Mindestanzahl weiterer Bilder - mit weniger schlägt die Vorbereitung fehl. Wählen Sie genug Bilder oder nur das Hauptbild.';
MLI18n::gi()->{'formfields_walmart__prepare_images__optional__checkbox__labelNegativ'} = 'immer aktuell aus Web-Shop verwenden';
// Config › Prepare (country of origin, lag time, key-features separator)
MLI18n::gi()->{'formfields_walmart__countryoforigin__label'} = 'Herkunftsland';
MLI18n::gi()->{'formfields_walmart__countryoforigin__help'} = 'Vorbelegung im Vorbereitungsformular. Walmarts Länderliste; der Wert kann nicht mehr geändert werden, sobald ein Artikel bei Walmart existiert.';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__label'} = 'Bearbeitungszeit (Tage)';
MLI18n::gi()->{'formfields_walmart__fulfillmentlagtime__help'} = 'Vorbelegung im Vorbereitungsformular. 0–1 Tag; mehr erfordert Walmarts Lag-Time-Ausnahme.';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__label'} = 'Trennzeichen für Hauptmerkmale';
MLI18n::gi()->{'formfields_walmart__prepare.bulletpointseparator__help'} = 'Die Hauptmerkmale werden aus der Meta-Beschreibung des Produkts übernommen und an diesem Trennzeichen aufgeteilt. ", " (Komma und Leerzeichen) lässt Zahlen wie "1,000 mAh" oder "10,5 cm" unversehrt.';
