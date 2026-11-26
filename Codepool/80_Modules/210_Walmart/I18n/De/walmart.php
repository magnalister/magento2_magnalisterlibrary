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

MLI18n::gi()->sModuleNameWalmart = 'Walmart';
MLI18n::gi()->walmart_prepare_apply = 'Neue Produkte anlegen';

// Authentication / token widget
MLI18n::gi()->{'formfields_walmart__oauth.token'} = 'Walmart-Verbindung';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_NEW = 'Mit Walmart verbinden';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_CONNECTED = 'Mit Walmart verbunden';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_RECONNECT = 'Erneut mit Walmart verbinden';
MLI18n::gi()->ML_WALMART_BUTTON_TOKEN_DISCONNECT = 'Verbindung zu Walmart trennen';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TITLE = 'Verbindung zu Walmart trennen';
MLI18n::gi()->ML_WALMART_DISCONNECT_CONFIRM_TEXT = '<p>magnalister entfernt die Verbindung zu diesem Walmart-Verkäuferkonto. Hochladen, Preis- und Bestandsabgleich und der Bestellimport stoppen, bis Sie sich erneut verbinden.</p><p><strong>Ihre Artikel bleiben auf Walmart aktiv, ihr Bestand und Preis werden aber nicht mehr aktualisiert.</strong></p><p>Walmart behält den App-Zugriff von magnalister, bis Sie die App im Walmart Seller Center (Apps) entfernen. Ihre vorbereiteten Produkte und Einstellungen in magnalister bleiben erhalten.</p>';
MLI18n::gi()->ML_WALMART_DISCONNECT_ERROR = 'Die Verbindung zu Walmart konnte nicht entfernt werden. Bitte versuchen Sie es erneut.';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRED = 'Ihre Walmart-Autorisierung ist abgelaufen. Bitte verbinden Sie sich erneut.';
MLI18n::gi()->ML_WALMART_ORDERS_SANDBOX_ACTIVE = 'Dieser Shop verwendet die Walmart-Bestell-Sandbox: Bestellungen werden aus der Testumgebung importiert und dorthin gesendet. Echte Walmart-Bestellungen werden nicht importiert. Artikel, Preise und Lagerbestände sind davon nicht betroffen.';
MLI18n::gi()->ML_WALMART_AUTH_WARNING_EXPIRING_SOON = 'Ihre Walmart-Autorisierung läuft bald ab. Bitte verbinden Sie sich rechtzeitig erneut.';
MLI18n::gi()->ML_WALMART_AUTH_DAYS_REMAINING = '%d Tage verbleibend';
MLI18n::gi()->ML_WALMART_AUTH_HOURS_REMAINING = '%d Stunden verbleibend';
MLI18n::gi()->ML_WALMART_STATUS_CONNECTED = 'Verbunden';
MLI18n::gi()->ML_WALMART_MODE_SANDBOX = 'Sandbox';
MLI18n::gi()->ML_WALMART_MODE_PRODUCTION = 'Produktiv';
MLI18n::gi()->ML_WALMART_AUTH_SELLER_ID = 'Verkäufer-ID';
MLI18n::gi()->ML_WALMART_AUTH_EXPIRES_AT = 'Autorisierung gültig bis';
MLI18n::gi()->ML_WALMART_ERROR_CODE = 'Fehlercode';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES = 'Walmart Produkttyp-Import';
MLI18n::gi()->ML_WALMART_IMPORT_CATEGORIES_SUCCESS = 'Produkttyp-Import abgeschlossen';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_LABEL = 'Walmart-Produkttyp';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_PLACEHOLDER = 'Suchen, z. B. Bettlaken';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_HINT = 'Mindestens 2 Buchstaben eingeben.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_COUNT = '{#count#} Treffer';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_MORE = 'Die ersten {#count#} Treffer werden angezeigt - geben Sie mehr ein, um die Liste einzugrenzen.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_SEARCH_NONE = 'Kein Produkttyp gefunden. Versuchen Sie ein anderes Wort oder durchsuchen Sie alle Kategorien.';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE = 'Alle Kategorien durchsuchen';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_BROWSE_HIDE = 'Alle Kategorien ausblenden';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_CHOOSE_OTHER = 'Anderen Produkttyp wählen …';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_USE = '{#name#} verwenden';
MLI18n::gi()->ML_WALMART_PRODUCT_TYPE_RECENT = 'Zuletzt verwendet';

// Apply form - field errors and prepare-form texts
MLI18n::gi()->ML_WALMART_ERROR_WRONG_MSRP = 'Die unverbindliche Preisempfehlung muss eine Zahl ab 0 sein, z. B. 19.99.';
MLI18n::gi()->ML_WALMART_ERROR_WRONG_SHIPPINGWEIGHT = 'Das Versandgewicht muss eine Zahl größer als 0 sein (Pfund), z. B. 1.5, oder eine Zahl mit Einheit, z. B. 0.5 kg.';
MLI18n::gi()->ML_WALMART_ERROR_BARCODE_PER_VARIANT = 'Jede Variante braucht einen eigenen Barcode: bitte ein Shop-Feld mit dem Barcode jeder Variante zuordnen statt eines festen Werts.';
MLI18n::gi()->ML_WALMART_ERROR_COUNTRY_LIST_UNAVAILABLE = 'Walmarts Länderliste konnte nicht geladen werden. Bitte versuchen Sie es später erneut.';
MLI18n::gi()->ML_WALMART_ERROR_NOT_CONNECTED = 'Bitte verbinden Sie sich zuerst mit Walmart.';
MLI18n::gi()->walmart_prepareform_category = 'Bitte wählen Sie einen Walmart-Produkttyp.';
MLI18n::gi()->walmart_prepare_please_select = '- bitte wählen -';
MLI18n::gi()->walmart_upload_explanation = 'Bitte beachten Sie, dass der Upload im Hintergrund läuft: magnalister übermittelt Ihre Artikel per Feed an Walmart, und es kann bis zu einer Stunde dauern, bis sie im Inventar von magnalister sichtbar sind.<br>Sollte es ein Problem mit einem Produkt geben, finden Sie weitere Informationen dann im Fehlerlog.<br><br>Neue Artikel durchlaufen anschließend die Prüfung durch Walmart, die bis zu 48 Stunden dauern kann, bevor sie veröffentlicht werden.';
MLI18n::gi()->walmart_gtinexemption_title = 'GTIN-Ausnahmen';
MLI18n::gi()->walmart_gtinexemption_producttype = 'Produkttyp';
MLI18n::gi()->walmart_gtinexemption_brand = 'Marke';
MLI18n::gi()->walmart_gtinexemption_status = 'Status';
MLI18n::gi()->walmart_gtinexemption_reason = 'Grund';
MLI18n::gi()->walmart_gtinexemption_submitted = 'Eingereicht (UTC)';
MLI18n::gi()->walmart_gtinexemption_none = 'magnalister hat für diesen Produkttyp und diese Marke noch keine Entscheidung zur GTIN-Ausnahme erfasst.';
MLI18n::gi()->walmart_gtinexemption_status_approved = 'Genehmigt';
MLI18n::gi()->walmart_gtinexemption_status_denied = 'Abgelehnt';
MLI18n::gi()->walmart_gtinexemption_status_processing = 'In Prüfung';
MLI18n::gi()->walmart_gtinexemption_status_needs_info = 'Angaben fehlen';
MLI18n::gi()->walmart_gtinexemption_status_closed = 'Geschlossen';

// Order details (walmart.php is loaded on every page, also the shop's order details)
MLI18n::gi()->ML_WALMART_TAX_BY_WALMART = 'Umsatzsteuer (Sales Tax) von Walmart abgeführt';
MLI18n::gi()->ML_WALMART_ORDER_STATUS = 'Letzter bekannter Walmart-Status';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CREATED = 'Erstellt';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_ACKNOWLEDGED = 'Bestätigt';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_SHIPPED = 'Versendet';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_DELIVERED = 'Zugestellt';
MLI18n::gi()->ML_WALMART_ORDER_STATUS_CANCELLED = 'Storniert';

// Cancellation reasons (Config › Orders › Order status sync)
MLI18n::gi()->walmart_cancelreason_out_of_stock = 'Nicht vorrätig';
MLI18n::gi()->walmart_cancelreason_pricing_error = 'Preisfehler';
MLI18n::gi()->walmart_cancelreason_address_not_serviceable = 'Adresse nicht belieferbar';
MLI18n::gi()->walmart_cancelreason_fraud_stop_shipment = 'Betrug – Versand stoppen';
MLI18n::gi()->walmart_config_carrier_matching_incomplete = 'Versanddienstleister-Zuordnung: Jede Zeile braucht einen Walmart-Versanddienstleister und eine Shop-Versandart.';
// Title of the prepare form's block for the fields every item needs whatever its product type.
MLI18n::gi()->walmart_prepare_category_independent_title = 'Attribute f&uuml;r alle Produkttypen';
