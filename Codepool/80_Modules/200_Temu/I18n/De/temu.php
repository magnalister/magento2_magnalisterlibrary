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

MLI18n::gi()->sModuleNameTemu = 'Temu';
MLI18n::gi()->{'temu_prepare_apply'} = "Neue Produkte erstellen";

// Checkin / Prepare messages
MLI18n::gi()->ML_Temu_TEXT_NO_MATCHED_PRODUCTS = 'Es sind noch keine Produkte für Temu vorbereitet worden. Bevor Sie Produkte hier hochladen können, müssen Sie diese unter dem Reiter "Produkte vorbereiten" bearbeiten.<br>
        Falls Sie an der Stelle Artikel vermissen sollten, die Sie bereits vorbereitet haben, überprüfen Sie, ob diese ggf. auf Inaktiv gesetzt sind und Sie die Konfiguration entsprechend eingestellt haben.';

// OAuth / Token related translations
MLI18n::gi()->ML_TEMU_BUTTON_TOKEN_NEW = 'Mit Temu verbinden';
MLI18n::gi()->ML_TEMU_BUTTON_TOKEN_CONNECTED = 'Verbunden';
MLI18n::gi()->ML_TEMU_BUTTON_TOKEN_RECONNECT = 'Erneut verbinden';
MLI18n::gi()->ML_TEMU_STATUS_CONNECTED = 'Erfolgreich mit Temu verbunden';
MLI18n::gi()->ML_TEMU_STATUS_NOT_CONNECTED = 'Nicht mit Temu verbunden';

// Region selection
MLI18n::gi()->ML_TEMU_LABEL_SELECT_REGION = 'Region auswählen';
MLI18n::gi()->ML_TEMU_LABEL_SELECT_REGION_HINT = 'Wählen Sie das Land/die Region, in dem/der Sie verkaufen. Dies bestimmt die Währung und den verwendeten API-Endpunkt.';
MLI18n::gi()->ML_TEMU_ERROR_REGIONS_UNAVAILABLE = 'Die Liste der verfügbaren Regionen konnte nicht geladen werden. Bitte versuchen Sie es in Kürze erneut.';

// Region groups (for optgroup labels)
MLI18n::gi()->ML_TEMU_REGION_GROUP_EU = 'Europa';
MLI18n::gi()->ML_TEMU_REGION_GROUP_US = 'Vereinigte Staaten';
MLI18n::gi()->ML_TEMU_REGION_GROUP_GLOBAL = 'Global';

// Legacy region labels (kept for backwards compatibility)
MLI18n::gi()->ML_TEMU_REGION_EU = 'Europa (EU)';
MLI18n::gi()->ML_TEMU_REGION_US = 'Vereinigte Staaten (US)';
MLI18n::gi()->ML_TEMU_REGION_GLOBAL = 'Global';

// Authorization status display
MLI18n::gi()->ML_TEMU_AUTH_MALL_ID = 'Mall ID';
MLI18n::gi()->ML_TEMU_AUTH_REGION = 'Region';
MLI18n::gi()->ML_TEMU_AUTH_EXPIRES_AT = 'Token läuft ab';
MLI18n::gi()->ML_TEMU_AUTH_WARNING_EXPIRING_SOON = 'Warnung: Ihre Temu-Autorisierung läuft bald ab. Bitte verbinden Sie sich erneut, um Unterbrechungen zu vermeiden.';
MLI18n::gi()->ML_TEMU_AUTH_EXPIRED = 'Ihre Temu-Autorisierung ist abgelaufen. Bitte verbinden Sie sich erneut, um Temu weiter nutzen zu können.';
MLI18n::gi()->ML_TEMU_AUTH_DAYS_REMAINING = '%d Tage verbleibend';
MLI18n::gi()->ML_TEMU_AUTH_HOURS_REMAINING = '%d Stunden verbleibend';
MLI18n::gi()->ML_TEMU_AUTH_PRICE_SCOPE = 'Base Price Management';
MLI18n::gi()->ML_TEMU_AUTH_SCOPE_GRANTED = 'Erteilt';
MLI18n::gi()->ML_TEMU_AUTH_SCOPE_MISSING = 'Nicht erteilt';
MLI18n::gi()->ML_TEMU_AUTH_SCOPE_MISSING_HEADLINE = 'Temu hat die Berechtigung "Base Price Management" nicht erteilt';
MLI18n::gi()->ML_TEMU_AUTH_SCOPE_MISSING_CONSEQUENCE = 'Ohne sie lehnt Temu jeden von magnalister übermittelten Preis ab. Produktpreise können daher nicht abgeglichen werden und die Preiseinstellungen im Reiter "Preis und Bestand" bleiben wirkungslos. Der Bestandsabgleich ist nicht betroffen.';
MLI18n::gi()->ML_TEMU_AUTH_SCOPE_MISSING_HINT = 'Erteilen Sie magnalister die Berechtigung "Base Price Management" in den Autorisierungseinstellungen Ihres Temu Seller Center, trennen Sie die Verbindung hier und verbinden Sie das Konto erneut.';
MLI18n::gi()->ML_TEMU_BUTTON_TOKEN_REVOKE = 'Konto trennen';
MLI18n::gi()->ML_TEMU_REVOKE_CONFIRM_HEADLINE = 'Temu-Konto trennen?';
MLI18n::gi()->ML_TEMU_REVOKE_CONFIRM_TEXT = 'Die gespeicherten Zugangsdaten dieses Temu-Kontos werden gelöscht. magnalister kann keine Bestellungen mehr importieren und keine Produkte, Preise oder Bestände mehr übermitteln, bis Sie wieder ein Konto verbinden.';
MLI18n::gi()->ML_TEMU_REVOKE_CONFIRM_IRREVERSIBLE = 'Dieser Schritt kann nicht widerrufen werden. Um weiter über Temu zu verkaufen, müssen Sie sich erneut verbinden - mit demselben oder einem anderen Konto.';
MLI18n::gi()->ML_TEMU_ERROR_REVOKE_TOKEN_HEADLINE = 'Trennen fehlgeschlagen';
MLI18n::gi()->ML_TEMU_ERROR_REVOKE_TOKEN_TEXT = 'Das Temu-Konto konnte nicht getrennt werden. Bitte versuchen Sie es in einem Moment erneut.';
MLI18n::gi()->ML_TEMU_ERROR_MISSING_SCOPE_HEADLINE = 'Autorisierung abgelehnt: Eine Berechtigung fehlt';
MLI18n::gi()->ML_TEMU_ERROR_MISSING_SCOPE_TEXT = 'Die letzte Autorisierung enthielt nicht alle Berechtigungen, die magnalister benötigt, und wurde daher nicht übernommen. Erteilen Sie magnalister die fehlende Berechtigung im Temu Seller Center und verbinden Sie das Konto erneut.';

// App version message
MLI18n::gi()->ML_TEMU_NEW_APP_VERSION_AVAILABLE = 'Eine neue Version der Temu-App ist verfügbar. Bitte aktualisieren Sie die App im Temu Seller Center.';

// Error messages
MLI18n::gi()->ML_TEMU_ERROR_CREATE_TOKEN_LINK_HEADLINE = 'Token-Link konnte nicht erstellt werden';
MLI18n::gi()->ML_TEMU_ERROR_CREATE_TOKEN_LINK_TEXT = 'Es konnte keine Verbindung zu Temu hergestellt werden. Bitte laden Sie die Seite neu.<br><br>Falls der Fehler weiterhin besteht, kontaktieren Sie bitte den magnalister Support.';

// Region mismatch error
MLI18n::gi()->ML_TEMU_ERROR_REGION_MISMATCH_HEADLINE = 'Region stimmt nicht überein';
MLI18n::gi()->ML_TEMU_ERROR_REGION_MISMATCH_TEXT = 'Die in magnalister ausgewählte Region stimmt nicht mit dem in Temu autorisierten Marktplatz überein. Bitte klicken Sie auf "Erneut verbinden" und stellen Sie sicher, dass Sie sowohl in magnalister ALS AUCH im Temu Seller Center unter "Autorisierte Verkaufsmarktplätze" denselben Marktplatz auswählen.';

// Prepare Form Field Labels
MLI18n::gi()->{'formfields_temu__prepare_title__label'} = 'Produkttitel';
//MLI18n::gi()->{'formfields_temu__prepare_title__help'} = 'Temu generiert Produkttitel automatisch aus Attributen. Eine direkte Titelübermittlung wird nicht unterstützt.';
MLI18n::gi()->{'formfields_temu__prepare_description__label'} = 'Produktbeschreibung';
MLI18n::gi()->{'formfields_temu__prepare_description__help'} = 'Geben Sie die Produktbeschreibung ein (max. 2.000 Zeichen).';
MLI18n::gi()->{'formfields_temu__prepare_image__label'} = 'Galerie-Bilder';
MLI18n::gi()->{'formfields_temu__prepare_image__help'} = 'Wählen Sie mindestens 1 Bild pro Variante. Die ausgewählten Bilder des Hauptprodukts werden zusätzlich als Detailbilder auf der Temu-Produktseite angezeigt (max. 49). Bildanforderungen: 1:1 Verhältnis min. 800x800px (Nicht-Bekleidung) oder 3:4 Verhältnis min. 1340x1785px (Bekleidung), max. 3 MB, JPEG/JPG/PNG.';
MLI18n::gi()->{'formfields_temu__prepare_mainimage__label'} = 'Hauptbild';
MLI18n::gi()->{'formfields_temu__prepare_mainimage__help'} = 'Wählen Sie das Hauptproduktbild aus.';
MLI18n::gi()->{'formfields_temu__prepare_variationgroups__label'} = 'Temu Kategorie';
MLI18n::gi()->{'formfields_temu__prepare_variationgroups__help'} = 'Wählen Sie die Temu-Marktplatzkategorie für dieses Produkt. Es können nur Endkategorien ausgewählt werden.';
MLI18n::gi()->{'formfields_temu__imagesize__label'} = 'Bildgröße';
MLI18n::gi()->{'formfields_temu__imagesize__help'} = 'Maximale Bildgröße in Pixel für den Upload.';

MLI18n::gi()->{'temu_order_status'} = 'Bestellstatus';
MLI18n::gi()->ML_TEMU_ORDER_STATUS = 'Webshop-Bestellstatus';
MLI18n::gi()->sTemuNoInternationalShipping = 'Kein Versand ins Ausland';
MLI18n::gi()->sTemuSyncButtonDisableIfno = 'Diese Funktion steht Ihnen derzeit nicht zur Verf&uuml;gung.';
MLI18n::gi()->sTemuDefaultValueText = 'Standard';
MLI18n::gi()->ML_TEMU_N_PENDING_UPDATES_TITLE_ITEMS = 'Preis und Lagerabgleich:';
MLI18n::gi()->ML_TEMU_N_PENDING_UPDATES_TITLE_PRODUCTDETAILUPDATES = 'Temu verpflichtende Produkteigenschaften:';
MLI18n::gi()->ML_TEXT_WARNING = 'Warnung';
MLI18n::gi()->temuSalesRecordNumber = 'Verkaufsprotokollnummer';
MLI18n::gi()->ML_TEMU_LABEL_NOIDENTIFIERFLAG_NO = 'Nein';
MLI18n::gi()->ML_TEMU_LABEL_NOIDENTIFIERFLAG_YES = 'Ja, Sonderanfertigung ohne MPN und EAN';
MLI18n::gi()->ML_TEMU_LABEL_FSK_NOINFO = 'Keine Angabe';
MLI18n::gi()->ML_TEMU_LABEL_FSK_UNKNOWN = 'Unbekannt';
MLI18n::gi()->ML_TEMU_LABEL_ATTRIBUTES_FOR = 'Attribute f&uuml;r';
MLI18n::gi()->ML_LABEL_TEMU_PRIMARY_CATEGORY = 'Prim&auml;r-Kategorie';
MLI18n::gi()->ML_LABEL_TEMU_SECONDARY_CATEGORY = 'Sekund&auml;r-Kategorie';
MLI18n::gi()->ML_LABEL_TEMU_STORE_CATEGORY = 'Temu Store Kategorie';
MLI18n::gi()->ML_LABEL_TEMU_ITEM_ID = 'Temu Angebotsnr.';
MLI18n::gi()->ML_LABEL_TEMU_TITLE = 'Temu Titel';
MLI18n::gi()->ML_PRICE_SHOP_PRICE_TEMU = 'Preis Shop / Temu';
MLI18n::gi()->ML_STOCK_SHOP_STOCK_TEMU = 'Shop-Bestand / Temu';
MLI18n::gi()->ML_LAST_SYNC = 'Letzte Synchronisation';
MLI18n::gi()->ML_TEMU_N_PENDING_UPDATES_ESTIMATED_TIME_M = '%s Artikel werden derzeit synchronisiert. Restdauer ca. %s Minuten.';
MLI18n::gi()->ML_LABEL_TEMU_DELETION_REASON = 'Gel&ouml;scht durch';
MLI18n::gi()->ML_SYNCHRONIZATION = 'Lagerabgleich';
MLI18n::gi()->ML_DELETION_BUTTON = 'L&ouml;sch-Button';
MLI18n::gi()->ML_NOT_BY_ML = 'extern (nicht ml)';
MLI18n::gi()->ML_TEMU_LABEL_PREPARE = 'Vorbereiten';
MLI18n::gi()->ML_TEMU_LABEL_PREPARED = 'Vorbereitete Artikel';
MLI18n::gi()->ML_TEMU_BUTTON_PREPARE = 'Vorbereiten';
MLI18n::gi()->ML_TEMU_BUTTON_UNPREPARE = 'Vorbereitung f&uuml;r komplette Auswahl aufheben';
MLI18n::gi()->ML_TEMU_BUTTON_RESET_DESCRIPTION = 'Vorbereitung f&uuml;r Artikelbeschreibung aufheben';
MLI18n::gi()->ML_TEMU_LABEL_ONLY_NOT_PREPARED = 'Nur Artikel die noch nicht vorbereitet sind';
MLI18n::gi()->ML_TEMU_CATEGORY_PREPARED_NONE = 'Die Kategorie enth&auml;lt keine vorbereiteten Artikel';
MLI18n::gi()->ML_TEMU_CATEGORY_PREPARED_FAULTY = 'Die Kategorie enth&auml;lt einige Artikel, deren Vorbereitung gescheitert ist';
MLI18n::gi()->ML_TEMU_CATEGORY_PREPARED_INCOMPLETE = 'Die Kategorie enth&auml;lt einige vorbereitete Artikel';
MLI18n::gi()->ML_TEMU_CATEGORY_PREPARED_ALL = 'Die Kategorie enth&auml;lt nur vorbereitete Artikel';
MLI18n::gi()->ML_TEMU_PRODUCT_MATCHED_NO = 'Das Produkt wurde noch nicht vorbereitet';
MLI18n::gi()->ML_TEMU_PRODUCT_PREPARED_FAULTY = 'Die Vorbereitung des Produkts ist bisher gescheitert';
MLI18n::gi()->ML_TEMU_PRODUCT_PREPARED_OK = 'Das Produkt ist korrekt vorbereitet und kann eingestellt werden';
MLI18n::gi()->ML_TEMU_DURATION_SHORT = 'Laufzeit';
MLI18n::gi()->ML_TEMU_LABEL_SELECT_CATEGORY = 'Kategorie-Auswahl';
MLI18n::gi()->ML_TEMU_LABEL_SHIPPING_COSTS = 'Versandkosten';
MLI18n::gi()->ML_TEMU_LISTINGTYPE_STORESFIXEDPRICE = 'Festpreis (Temu Store)';
MLI18n::gi()->ML_TEMU_PRODUCT_DETAILS = 'Artikeldetails';
MLI18n::gi()->ML_TEMU_MAX_80_CHARS = 'Titel max. 80 Zeichen<br />Erlaubte Platzhalter:<br />#BASEPRICE# - Grundpreis';
MLI18n::gi()->ML_TEMU_CAUSES_COSTS = 'kostenpflichtig';
MLI18n::gi()->ML_TEMU_DESCRIPTION = 'Beschreibung';
MLI18n::gi()->ML_TEMU_PRODUCTS_DESCRIPTION = 'Produktbeschreibung';
MLI18n::gi()->ML_TEMU_PLACEHOLDERS = 'Verf&uuml;gbare Platzhalter';
MLI18n::gi()->ML_TEMU_ITEM_NAME_TITLE = 'Produktname (Titel)';
MLI18n::gi()->ML_TEMU_ARTNO = 'Artikelnummer';
MLI18n::gi()->ML_TEMU_PRODUCTS_ID = 'Products-ID';
MLI18n::gi()->ML_TEMU_PRICE = 'Preis';
MLI18n::gi()->ML_TEMU_CALCULATED = 'berechnet';
MLI18n::gi()->ML_TEMU_PRICE_CALCULATED = 'Berechneter Preis <small>(gem. Konfig)</small>';
MLI18n::gi()->ML_TEMU_YOUR_PRICE_IF_OTHER = 'Ihr Temu Preis<br />(falls anders)'; /* deprecated */
MLI18n::gi()->ML_TEMU_PRICE_CALCULATED_TOOLTIP = 'Der Preis wird je nach Konfigurations-Einstellung berechnet.';
MLI18n::gi()->ML_TEMU_YOUR_FIXED_PRICE = 'Ihr Temu Preis';
MLI18n::gi()->ML_TEMU_SHORTDESCRIPTION_FROM_SHOP = 'Kurzbeschreibung aus dem Shop';
MLI18n::gi()->ML_TEMU_DESCRIPTION_FROM_SHOP = 'Beschreibung aus dem Shop';
MLI18n::gi()->ML_TEMU_FIRST_PIC = 'erstes Produktbild';
MLI18n::gi()->ML_TEMU_MORE_PICS = 'zweites Produktbild; mit #PICTURE3#, #PICTURE4# usw. k&ouml;nnen weitere Bilder &uuml;bermittelt werden, so viele wie im Shop vorhanden.';
MLI18n::gi()->ML_TEMU_AUCTION_SETTINGS = 'Auktionseinstellungen';
MLI18n::gi()->ML_TEMU_SITE = 'Temu-Marktplatz, auf dem Sie einstellen.';
MLI18n::gi()->ML_TEMU_BESTPRICE_SHORT = 'Preisvorschlag';
MLI18n::gi()->ML_TEMU_START_TIME_SHORT = 'Startzeit<br />(falls vorbelegt)';
MLI18n::gi()->ML_TEMU_START_TIME = 'Im Normalfall ist ein Temu-Artikel sofort nach dem Hochladen aktiv. Aber wenn Sie dieses Feld f&uuml;llen, erst ab Startzeit (kostenpflichtig).';
MLI18n::gi()->ML_TEMU_CATEGORY = 'Temu-Kategorie';
MLI18n::gi()->ML_TEMU_CATEGORY_DESC = 'Die Temu-Kategorie';
MLI18n::gi()->ML_TEMU_PRIMARY_CATEGORY = 'Prim&auml;rkategorie';
MLI18n::gi()->ML_TEMU_CHOOSE = 'W&auml;hlen';
MLI18n::gi()->ML_TEMU_DELETE = 'L&ouml;schen';
MLI18n::gi()->ML_TEMU_IMPORT_CATEGORIES = 'Temu Kategorie-Import';
MLI18n::gi()->ML_TEMU_IMPORT_CATEGORIES_SUCCESS = 'Kategorieimport abgeschlossen';
MLI18n::gi()->ML_TEMU_DATAFIELD = 'Datenfeld';
MLI18n::gi()->ML_TEMU_ORDER_ID = 'Temu Bestell-ID';
MLI18n::gi()->ML_TEMU_ORDER_NUMBER = 'Temu Bestellnummer';

MLI18n::gi()->ML_TEMU_SUBMIT_ADD_TEXT_ZERO_STOCK_ITEMS_REMOVED = 'Artikel ohne Lagerbestand wurden ausgelassen.';

/* Status-Aenderung bei Bestellungen */
MLI18n::gi()->ML_TEMU_ORDER_PAID = "magnalister-Verarbeitung:\nZahlung bei Temu eingegangen.";

MLI18n::gi()->ML_TEMU_MANDATORY_FIELDS_INFO = '{#i18n:attributes_matching_mandatory_fields_info#}';

/*
 * Error Messages of prepare
 */
MLI18n::gi()->ML_TEMU_ERROR_MISSING_CATEGORY = 'Die Marktplatz-Kategorie ist ein Pflichtfeld und darf nicht leer sein.';
MLI18n::gi()->ML_TEMU_ERROR_MISSING_TITLE = 'Der Produkttitel f&uuml;r Temu ist ein Pflichtfeld und darf nicht leer sein.';
MLI18n::gi()->ML_TEMU_ERROR_MISSING_DESCRIPTION = 'Die Produktbeschreibung f&uuml;r Temu Market ist ein Pflichtfeld und darf nicht leer sein.';
MLI18n::gi()->ML_TEMU_ERROR_MISSING_IMAGES = 'Mindestens ein Bild muss ausgew&auml;hlt und an Temu Market gesendet werden.';
MLI18n::gi()->ML_TEMU_DELETED_OFFER_PURGE_INFO = 'Hinweis <br>Gel&ouml;schte Artikel werden nach 30 Tagen endg&uuml;ltig aus der Datenbank und &Uuml;bersicht entfernt.';
MLI18n::gi()->ML_TEMU_ERROR_WRONG_DELIVERY_TIME = 'Lieferzeit in Tagen muss gr&ouml;&szlig;er als &bdquo;0&ldquo; sein.';
MLI18n::gi()->temu_prepare_match_notice_not_all_auto_matched = 'Es wurden keine &Uuml;bereinstimmungen gefunden.';

MLI18n::gi()->ML_TEMU_STATUS_PRODUCT_IS_CREATING = 'Produkt wird erstellt';
MLI18n::gi()->ML_TEMU_STATUS_PRODUCT_IS_CREATED = 'Produkt wurde erstellt und wartet auf Validierung';
MLI18n::gi()->ML_TEMU_STATUS_PRODUCT_IS_PENDING_DELETE = 'Produkt wartet auf L&ouml;schung';
MLI18n::gi()->ML_TEMU_STATUS_PRODUCT_IS_PENDING_CREATION = 'Wartet auf &Uuml;bermittlung an Temu Market';
MLI18n::gi()->ML_TEMU_STATUS_PRODUCT_IS_PENDING_UPDATE = 'Produkt wird auf Temu Market aktualisiert';

MLI18n::gi()->temu_upload_explanation = 'Bitte beachten Sie, dass es bis zu einer Stunde dauern kann bis Ihre Artikel im Inventar von magnalister sichtbar sind.<br>Sollte es ein Problem mit einem Produkt geben, finden Sie weitere Informationen dann im Fehlerlog.<br><br>In der Regel dauert die Verarbeitung f&uuml;r neue Produkte auf Temu Market ca. 2 - 3 Werktage.';
MLI18n::gi()->temu_button_upload_compliance_only = 'Nur Compliance hochladen';
MLI18n::gi()->temu_upload_compliance_only_info = 'Sendet nur die Compliance-Daten (GPSR, Governance-Attribute, Zertifikate, Echtfotos, Bedienungsanleitung) der ausgew&auml;hlten Produkte, die bereits auf Temu sind. Inhalte, Preis, Bestand und Verkaufsstatus bleiben unver&auml;ndert. Nutzen Sie diese Funktion, wenn Temu Compliance-Angaben anfordert oder abgelehnt hat.';
MLI18n::gi()->temu_checkin_note_add = 'L&auml;dt die ausgew&auml;hlten, vorbereiteten Produkte mit allen Daten zu Temu hoch: Inhalte, Bilder, Attribute, Preis, Bestand und Compliance-Daten. Produkte, die noch nicht auf Temu sind, werden angelegt, Produkte, die bereits auf Temu sind, werden aktualisiert.';
MLI18n::gi()->temu_compliance_upload_process = 'Compliance-Daten werden gesendet &hellip;';
MLI18n::gi()->temu_compliance_upload_success = 'Compliance-Daten gesendet';

MLI18n::gi()->ML_TEMU_IMPORTANT_INFORMATION_QUANTITYSYNC_TITLE = 'Wichtige Information';
MLI18n::gi()->ML_TEMU_IMPORTANT_INFORMATION_QUANTITYSYNC_TEXT = '<p>Wir k&ouml;nnen die Produktmenge nur durch den Bestellimport in den Online-Shop abziehen.<br><br>Wenn die bestellte Produkt-SKU nicht mit Shop-Produkten erkannt (zugeordnet) werden kann, oder wenn der H&auml;ndler die Produktmenge auf Temu.de &auml;ndert (ohne magnalister zu verwenden), kann die Menge nicht mehr korrekt zugeordnet werden.</p>';

// Delivery Types
MLI18n::gi()->ML_TEMU_DELIVERYTYPE_PARCEL = 'Paketware';
MLI18n::gi()->ML_TEMU_DELIVERYTYPE_FORWARDER_PREFERREDLOCATION = 'Spediteur - bevorzugter Standort';
MLI18n::gi()->ML_TEMU_DELIVERYTYPE_FORWARDER_CURBSIDE = 'Spediteur - Bordsteinkante';

MLI18n::gi()->ML_TEMU_PREPARE_TITLE_INFO = 'Die &Uuml;bertragung des Produkttitels ist bei Temu Market nicht m&ouml;glich.<br>Temu Market erstellt den Titel basierend auf den Attributen, die Sie &uuml;bertragen, wie Hersteller, Marke, Produktlinie und viele mehr.';

MLI18n::gi()->sTemu_order_detail_header = 'Retouren-Versanddienstleister und Retouren-Tracking-Schl&uuml;ssel';
MLI18n::gi()->sTemu_order_detail_return_carrier = 'Retouren-Versanddienstleister';
MLI18n::gi()->sTemu_order_detail_return_tracking_key = 'Retouren-Tracking-Schl&uuml;ssel';
MLI18n::gi()->sTemu_order_detail_save_button = 'Speichern';
MLI18n::gi()->sTemu_order_detail_form_save_success = 'Erfolgreich gespeichert';
MLI18n::gi()->sTemu_order_detail_form_save_failed = 'Ein Fehler ist aufgetreten';

// Prepare Form Translations
MLI18n::gi()->{'temu_prepare_variations'} = 'Variantenmatching';
MLI18n::gi()->{'temu_prepare_category_independent_title'} = 'Kategorie&uuml;bergreifende Attribute';
MLI18n::gi()->{'temu_prepare_saved_success'} = 'Produktvorbereitung erfolgreich gespeichert.';
MLI18n::gi()->{'temu_prepare_no_products_selected'} = 'Bitte w&auml;hlen Sie mindestens ein Produkt zur Vorbereitung aus.';

// Variation Matching Messages
MLI18n::gi()->{'temu_prepare_variations_saved'} = 'Variantenmatching erfolgreich gespeichert.';
MLI18n::gi()->{'temu_prepare_variations_reset_success'} = 'Variantenmatching wurde zur&uuml;ckgesetzt.';
MLI18n::gi()->{'temu_prepare_variations_notice'} = 'Hinweis: Einige Produkte in der Kategorie &bdquo;{#category_name#}&ldquo; haben ein anderes Attributmatching als hier konfiguriert.';
MLI18n::gi()->{'temu_prepare_variations_error_text'} = 'Pflichtattribut &bdquo;{#attribute_name#}&ldquo; ist nicht zugeordnet.';
MLI18n::gi()->{'temu_prepare_variations_additional_attribute_label'} = 'Zus&auml;tzliches Attribut';
MLI18n::gi()->{'temu_prepare_match_variations_attribute_missing'} = 'Bitte w&auml;hlen Sie zuerst eine Kategorie aus.';

// Inventory Status column — Temu skuStatus values
MLI18n::gi()->ML_TEMU_STATUS_ACTIVE = 'Aktiv';
MLI18n::gi()->ML_TEMU_STATUS_INACTIVE = 'Inaktiv';
MLI18n::gi()->ML_TEMU_STATUS_INCOMPLETE = 'Unvollst&auml;ndig';
MLI18n::gi()->ML_TEMU_STATUS_DRAFT = 'Entwurf';
MLI18n::gi()->ML_TEMU_STATUS_DELETED = 'Gel&ouml;scht';

// FEAT-052: Inventory Status column — API DisplayStatus ids (localize the [inv_status_*] bracket keys)
MLI18n::gi()->ML_TEMU_INV_STATUS_LIVE_IMPORTED        = 'Aktiv';
MLI18n::gi()->ML_TEMU_INV_STATUS_LIVE                 = 'Aktiv';
MLI18n::gi()->ML_TEMU_INV_STATUS_CREATING            = 'Wird hochgeladen&hellip;';
MLI18n::gi()->ML_TEMU_INV_STATUS_CREATING_AUDIT      = 'Temu pr&uuml;ft';
MLI18n::gi()->ML_TEMU_INV_STATUS_CREATING_PRICING    = 'Temu pr&uuml;ft Preis';
MLI18n::gi()->ML_TEMU_INV_STATUS_AUDITING            = 'Wird gepr&uuml;ft';
MLI18n::gi()->ML_TEMU_INV_STATUS_AUDIT_FAILED_DATA    = 'Pr&uuml;fung fehlgeschlagen: Daten';
MLI18n::gi()->ML_TEMU_INV_STATUS_AUDIT_FAILED_PRICING = 'Pr&uuml;fung fehlgeschlagen: Preis';
MLI18n::gi()->ML_TEMU_INV_STATUS_DELETED              = 'Gel&ouml;scht';
MLI18n::gi()->ML_TEMU_INV_STATUS_DELETED_BY_MERCHANT  = 'Auf Temu gel&ouml;scht';
MLI18n::gi()->ML_TEMU_INV_STATUS_DELETED_BY_PRICING   = 'Von Temu gel&ouml;scht (Preis)';
MLI18n::gi()->ML_TEMU_INV_STATUS_DELISTED            = 'Ausgelistet';
MLI18n::gi()->ML_TEMU_INV_STATUS_DRAFT               = 'Entwurf (Seller Center)';
MLI18n::gi()->ML_TEMU_INV_STATUS_ERROR                = 'Fehler: Importierte Zeile ohne Marktplatzstatus';
MLI18n::gi()->ML_TEMU_INV_STATUS_FAILED              = 'Hochladen fehlgeschlagen';
MLI18n::gi()->ML_TEMU_INV_STATUS_HARD_DELETED        = 'Endg&uuml;ltig gel&ouml;scht';
MLI18n::gi()->ML_TEMU_INV_STATUS_INACTIVE            = 'Inaktiv auf Temu';
MLI18n::gi()->ML_TEMU_INV_STATUS_INCOMPLETE           = 'Unvollst&auml;ndig';
MLI18n::gi()->ML_TEMU_INV_STATUS_MAYBE_DELETED        = 'M&ouml;glicherweise gel&ouml;scht';
MLI18n::gi()->ML_TEMU_INV_STATUS_NOT_FOUND            = 'Nicht auf Marktplatz gefunden';
MLI18n::gi()->ML_TEMU_INV_STATUS_PENDING_CREATION    = 'Warten auf Hochladen zu Temu';
MLI18n::gi()->ML_TEMU_INV_STATUS_PENDING_UPDATE      = 'Warten auf Aktualisierung';
MLI18n::gi()->ML_TEMU_INV_STATUS_SYNCING              = 'Synchronisiere Marktplatzstatus&hellip;';
MLI18n::gi()->ML_TEMU_INV_STATUS_UNKNOWN             = 'Unbekannt';
MLI18n::gi()->ML_TEMU_INV_STATUS_UPDATING            = 'Wird aktualisiert&hellip;';
MLI18n::gi()->ML_TEMU_INV_STATUS_WAITING             = 'In Warteschlange';
MLI18n::gi()->ML_TEMU_INV_STATUS_PENDING_DELETION    = 'L&ouml;schung ausstehend';

// FEAT-052: Price badge under the Price column (parallel to the product status)
MLI18n::gi()->ML_TEMU_INV_PRICE_STATUS_PRICE_PENDING  = 'Preis&auml;nderung in Pr&uuml;fung';
MLI18n::gi()->ML_TEMU_INV_PRICE_STATUS_PRICE_REJECTED = 'Preis&auml;nderung abgelehnt';

// Empty-state message shown while the initial inventory import is queued
MLI18n::gi()->ML_TEMU_INVENTORY_IMPORT_PENDING = 'Ihr Temu-Inventar wird gerade importiert. Der Vorgang dauert in der Regel wenige Minuten &mdash; bitte aktualisieren Sie diese Seite in K&uuml;rze.';

// Inventory Note column — SubStatus messages
MLI18n::gi()->ML_TEMU_NOTE_LABEL = 'Hinweis';
MLI18n::gi()->ML_TEMU_NOTE_ACTIVE_AT_RISK = 'Zus&auml;tzliche Unterlagen oder Korrekturen erforderlich. Bitte pr&uuml;fen Sie das Seller Center und aktualisieren Sie die Produktinformationen innerhalb der Frist.';
MLI18n::gi()->ML_TEMU_NOTE_CLOSE = 'Produkt wurde manuell deaktiviert oder nach einer Pr&uuml;fung offline genommen. Bei Bedarf &uuml;ber das Seller Center erneut listen.';
MLI18n::gi()->ML_TEMU_NOTE_BLOCK = 'Produkt wurde wegen Richtlinienversto&szlig; entfernt. Bitte pr&uuml;fen Sie die Compliance-Anforderungen im Seller Center.';
MLI18n::gi()->ML_TEMU_NOTE_OUT_OF_STOCK = 'Produkt ist ausverkauft und wird Kunden als &bdquo;Ausverkauft&ldquo; angezeigt. Bitte Bestand auff&uuml;llen, um erneut zu listen.';
MLI18n::gi()->ML_TEMU_NOTE_PRICING_UNDER_ASSESSMENT = 'Temu pr&uuml;ft derzeit den Produktpreis. Keine Aktion erforderlich &mdash; bitte warten Sie auf den Abschluss der Pr&uuml;fung.';
MLI18n::gi()->ML_TEMU_NOTE_AUDIT_IN_PROCESS = 'Produktdaten werden verarbeitet. Keine Aktion erforderlich &mdash; bitte warten Sie auf den Abschluss der Pr&uuml;fung.';
MLI18n::gi()->ML_TEMU_NOTE_PRICING_FAILURE = 'Der Preis wurde von Temu nicht akzeptiert. Bitte passen Sie Ihren Preis an und reichen Sie erneut ein.';
MLI18n::gi()->ML_TEMU_NOTE_PRODUCT_TO_BE_COMPLETE = 'Produktinformationen sind unvollst&auml;ndig oder die Pr&uuml;fung ist fehlgeschlagen. Bitte erg&auml;nzen Sie die fehlenden Daten und reichen Sie erneut ein.';
MLI18n::gi()->ML_TEMU_NOTE_DELETE_PRICE_TERMINATION = 'Produkt wurde aufgrund einer Preisablehnung gel&ouml;scht. Erstellen Sie ein neues Listing mit angepasstem Preis.';

// OTRS 613249 net-price rollout notice (Temu price sync disabled on update)
MLI18n::gi()->{'temu_netprice_rollout_notice'} = 'Mit diesem Update werden die Preise an Temu jetzt als <b>Netto</b> übertragen. Der automatische Temu-Preisabgleich wurde daher vorübergehend deaktiviert. Bitte prüfen Sie Ihre Netto-Preiskonfiguration unter <a href="{#priceurl#}">Temu &gt; Konfiguration &gt; Preis und Lager</a> und aktivieren Sie den Preisabgleich anschließend bewusst wieder. Falls Sie Ihren Temu-Preis zuvor über einen Preisfaktor oder Aufschlag gesenkt haben, um die früher höheren Preise auszugleichen, entfernen Sie diese Anpassung bitte vor dem erneuten Aktivieren des Preisabgleichs.';
MLI18n::gi()->{'temu_netprice_rollout_notice_dismiss'} = 'Hinweis ausblenden';

// Order status sync pre-flight guard — missing fulfillment configuration
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SKIP_CARRIER_MISSING = 'Die Versandbestätigung für Bestellung %s wurde nicht an Temu übermittelt: Es ist kein Versanddienstleister konfiguriert bzw. auflösbar. Bitte wählen Sie in der Temu-Bestellkonfiguration (Bereich Selbstversand) einen Versanddienstleister aus.';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SKIP_TRACKING_MISSING = 'Die Versandbestätigung für Bestellung %s wurde nicht an Temu übermittelt: Die Bestellung hat noch keine Sendungsnummer. Temu lehnt Versandbestätigungen im Selbstversand ohne Sendungsnummer ab.';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SYNC_BLOCKED_CARRIER_MISSING = 'Die Temu-Bestellstatus-Synchronisation wurde nicht gestartet: Es ist kein Versanddienstleister konfiguriert. Bitte wählen Sie in der Temu-Bestellkonfiguration (Bereich Selbstversand) einen Versanddienstleister aus.';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SYNC_BLOCKED_WAREHOUSE_MISSING = 'Die Temu-Bestellstatus-Synchronisation wurde nicht gestartet: Es ist kein Lager (Warehouse) konfiguriert. Bitte wählen Sie in der Temu-Bestellkonfiguration ein Lager aus.';
MLI18n::gi()->ML_TEMU_WAREHOUSE_GROUP_OTHER_COUNTRY = 'Weitere Länder';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SYNC_BLOCKED_LOGISTICSTYPE_MISSING = 'Die Temu-Bestellstatus-Synchronisation wurde nicht gestartet: Es ist kein Buy-Shipping-Versandtyp (Logistics Type) konfiguriert. Bitte wählen Sie in der Temu-Bestellkonfiguration einen Versandtyp aus.';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_BUYSHIPPING_LABEL_ERROR = 'Die Versandbestätigung für Bestellung %s ist fehlgeschlagen: Temu konnte das Buy-Shipping-Label nicht erstellen (%s). Diese Bestellung wird nicht automatisch erneut versucht — bitte prüfen Sie das Problem und kaufen Sie das Versandlabel im Reiter Buy Shipping Services erneut.';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SKIP_LABEL_NOT_READY = 'Die Versandbestätigung für Bestellung %s wurde nicht an Temu übermittelt: Das Buy-Shipping-Label ist noch nicht bereit (Status: %s). Kaufen bzw. vervollständigen Sie das Label im Reiter Buy Shipping Services; die Bestellung wird automatisch bestätigt, sobald das Label bereit ist.';
MLI18n::gi()->ML_TEMU_ORDERSTATUS_SKIP_NOT_READY_NO_LABEL = 'Die Versandbestätigung für Bestellung %s wurde nicht an Temu übermittelt: Die Bestellung ist noch nicht versandbereit. Kaufen Sie entweder ein Versandlabel im Reiter Buy Shipping Services (Buy Shipping), oder hinterlegen Sie eine Sendungsnummer für die Bestellung (Selbstversand). Die Bestellung wird automatisch bestätigt, sobald eines von beidem erfolgt ist.';
MLI18n::gi()->ML_TEMU_DELETE_SELECTED_VARIANTS_HINT = 'Temu kann einzelne Varianten nicht l&ouml;schen. Wenn Sie nur einzelne Varianten eines Produkts ausw&auml;hlen, werden diese vom Verkauf genommen und f&uuml;r K&auml;ufer ausgeblendet, die &uuml;brigen Varianten bleiben online. Das Produkt selbst wird nur gel&ouml;scht, wenn Sie alle seine Varianten ausw&auml;hlen.';
