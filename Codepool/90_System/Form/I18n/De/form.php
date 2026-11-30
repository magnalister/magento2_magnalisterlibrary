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

MLI18n::gi()->form_select_option_firstoption = 'Bitte wählen ...';
MLI18n::gi()->form_type_optional_select__true = 'Anwenden';
MLI18n::gi()->form_type_optional_select__false = 'Nicht anwenden';
MLI18n::gi()->form_type_matching_select_optional = 'Bitte wählen';
MLI18n::gi()->form_type_matching_multi_select = 'Multiselect';
MLI18n::gi()->form_type_matching_select_all = 'Alle';
MLI18n::gi()->form_type_matching_select_reset = 'Matching aufheben';
MLI18n::gi()->form_type_matching_select_manual = 'Eigene Angaben machen';
MLI18n::gi()->form_type_matching_select_auto = 'Auto-Matching';
MLI18n::gi()->form_type_matching_select_notmatch = 'Not to Match or Submit';
MLI18n::gi()->form_type_matching_select_autofill = 'wird automatisch gefüllt';

MLI18n::gi()->form_type_duplicate_radiogroup = 'Standard';

MLI18n::gi()->form_type_matching_optional = 'Nicht übertragen';

MLI18n::gi()->form_type_carriermatch_mode_title = 'Abgleich-Typ';
MLI18n::gi()->form_type_carriermatch_mode_exact = 'Genaue Übereinstimmung';
MLI18n::gi()->form_type_carriermatch_mode_startswith = 'Beginnt mit';
MLI18n::gi()->form_type_carriermatch_mode_contains = 'Enthält';
MLI18n::gi()->form_type_carriermatch_mode_any = 'Beliebig (Fallback)';
MLI18n::gi()->form_type_carriermatch_pattern_placeholder = 'Teil des Namens der Versandart, z. B. DHL';
MLI18n::gi()->form_type_carriermatch_mode_help = 'Genaue Übereinstimmung: Die Versandart muss die rechts ausgewählte sein. Beginnt mit / Enthält: vergleicht den Namen der Versandart, "DHL" passt also auch auf "DHL Paket". Beliebig: fängt jede Bestellung ab, die keine andere Zeile erfasst. Die genaueste Zeile gewinnt; von mehreren Fallback-Zeilen wird nur die erste verwendet.';
MLI18n::gi()->syncorderstatus_errorlog_carrier_not_matched = 'Versandbestätigung ohne Versanddienstleister: Keine Zeile im Versanddienstleister-Abgleich passt zu dieser Bestellung. Entweder ist in der Bestellung im Shop kein Versanddienstleister hinterlegt, oder er fehlt im Abgleich. Prüfen Sie den Abgleich in der Konfiguration unter "Synchronisation des Bestellstatus" oder legen Sie eine Zeile "Beliebig (Fallback)" an.';
MLI18n::gi()->syncorderstatus_errorlog_shipmethod_not_matched = 'Versandbestätigung ohne Versandart: Keine Zeile im Versandart-Abgleich passt zu dieser Bestellung. Entweder ist in der Bestellung im Shop keine Versandart hinterlegt, oder sie fehlt im Abgleich. Prüfen Sie den Abgleich in der Konfiguration unter "Synchronisation des Bestellstatus" oder legen Sie eine Zeile "Beliebig (Fallback)" an.';
MLI18n::gi()->syncorderstatus_errorlog_carrier_not_configured = 'Versandbestätigung ohne Versanddienstleister: In der Konfiguration unter "Synchronisation des Bestellstatus" ist kein Versanddienstleister festgelegt, oder die gewählte Quelle liefert für diese Bestellung keinen Wert.';
MLI18n::gi()->syncorderstatus_errorlog_shipmethod_not_configured = 'Versandbestätigung ohne Versandart: In der Konfiguration unter "Synchronisation des Bestellstatus" ist keine Versandart festgelegt, oder die gewählte Quelle liefert für diese Bestellung keinen Wert.';
MLI18n::gi()->syncorderstatus_errorlog_multiple_fallback = 'Im Abgleich sind mehrere Zeilen "Beliebig (Fallback)" angelegt. Es wird nur die erste verwendet. Bitte entfernen Sie die übrigen in der Konfiguration unter "Synchronisation des Bestellstatus".';
MLI18n::gi()->syncorderstatus_errorlog_configuration_problem = 'Konfigurationsproblem bei der Synchronisation des Bestellstatus. Bitte prüfen Sie die Konfiguration unter "Synchronisation des Bestellstatus". Technische Details stehen unten.';

MLI18n::gi()->form_text_addon_error = 'Das Addon {#Sku#} konnte nicht gebucht werden.<br /><br />Fehler: {#Error#}';
MLI18n::gi()->form_text_addon_success = 'Das Addon {#Sku#} wurde erfolgreich gebucht. Sie erhalten zur Best&auml;tigung eine E-Mail.';

MLI18n::gi()->form_action_default_legend = 'Aktionen';

MLI18n::gi()->form_action_default_empty_custom_attribute_name = 'Der Name des maßgeschneiderten Attributes darf nicht leer sein. Bitte wählen Sie einen Attributsnamen.';
MLI18n::gi()->form_action_default_duplicated_custom_attribute_name = 'Das maßgeschneiderte Attribut {#attributeName#} darf nicht identisch mit dem von {#marketplace#} oder anderen vordefinierten maßgeschneiderten Attributen sein.';
MLI18n::gi()->form_action_default_maximal_number_custom_attributes_exceeded = 'Die maximale Anzahl maßgeschneiderter Attribute ist {#numberOfAttributes#}. Bitte wählen Sie maximal {#numberOfAttributes#} maßgeschneiderte Attribute.';

MLI18n::gi()->form_action_prepare = 'Daten speichern';
MLI18n::gi()->form_action_unprepare = 'Vorbereitung aufheben';
MLI18n::gi()->form_action_save = 'Daten speichern';
MLI18n::gi()->form_action_wizard_save = 'Weiter zu "%s"';
MLI18n::gi()->form_action_finish_wizard_save = 'Fertigstellen';
MLI18n::gi()->form_action_expert = 'Experteneinstellungen';
MLI18n::gi()->form_action_reset = 'Zur&uuml;cksetzen';

MLI18n::gi()->form_text_choose = 'Wählen';
MLI18n::gi()->{'ml_prepare_form_category_notvalid'} = 'Diese Kategorie ist ungültig';
MLI18n::gi()->form_fileBrowser_headline = 'Datei-Manager';
MLI18n::gi()->form_fileBrowser_information = 'Bitte beachten Sie, dass hier nur Ordner angezeigt werden, für die die Lese- und Schreibrechte korrekt gesetzt sind.';
MLI18n::gi()->{'form_product_preparation_title'} = 'Produktvorbereitung wird gespeichert...';

MLI18n::gi()->form_type_attributematch_date_format_label = 'Datumsformat';
MLI18n::gi()->form_type_attributematch_numeric_value_label = 'Enthält der Inhalt eine Einheit oder Text:';
MLI18n::gi()->form_type_attributematch_numeric_value_drop = 'Nur übertragen, wenn rein numerisch';
MLI18n::gi()->form_type_attributematch_numeric_value_number = 'Nur die Zahl übertragen';
MLI18n::gi()->form_type_attributematch_numeric_value_raw = 'Unverändert übertragen';
MLI18n::gi()->form_type_attributematch_numeric_value_info = "OTTO erwartet bei diesem Attribut einen rein numerischen Inhalt.\n„Unverändert übertragen“: Der Inhalt wird so übertragen, wie er angegeben oder gematcht wurde. Wird beispielsweise „40 cm“ angegeben, wird dieser Inhalt exakt so übertragen. magnalister entfernt die Einheit jedoch beim Hochladen und zeigt einen Hinweis.\n„Nur die Zahl übertragen“: Es wird nur der erste numerische Wert der Angabe übertragen. Bei „40 cm“ wird nur „40“ übertragen, bei „1,5 l“ nur „1,5“. Wird jedoch „3 cm x 4 cm“ angegeben, wird nur „3“ übertragen (also der erste Inhalt). Enthält der angegebene Wert keine Zahl, wird das Attribut nicht übertragen.\n„Nur übertragen, wenn rein numerisch“: Enthält der angegebene Wert keinen rein numerischen Inhalt (also z. B. „40 cm“, „1,5 l“, „rot“ etc.), wird das Attribut nicht übertragen, auch nicht leer. Besteht der Inhalt jedoch aus einem rein numerischen Wert (z. B. „1“, „2,5“ etc.), wird dieser Inhalt unverändert übertragen.";
MLI18n::gi()->form_type_attributematch_numeric_value_info_amazon = "Amazon erwartet bei diesem Attribut einen rein numerischen Inhalt.\n„Unverändert übertragen“: Der Inhalt wird so übertragen, wie er angegeben oder gematcht wurde. Wird beispielsweise „40 cm“ angegeben, wird dieser Inhalt exakt so übertragen. Amazon würde diesen Wert jedoch möglicherweise ablehnen.\n„Nur die Zahl übertragen“: Es wird nur der erste numerische Wert der Angabe übertragen. Bei „40 cm“ wird nur „40“ übertragen, bei „1,5 l“ nur „1,5“. Wird jedoch „3 cm x 4 cm“ angegeben, wird nur „3“ übertragen (also der erste Inhalt). Enthält der angegebene Wert keine Zahl, wird das Attribut nicht übertragen.\n„Nur übertragen, wenn rein numerisch“: Enthält der angegebene Wert keinen rein numerischen Inhalt (also z. B. „40 cm“, „1,5 l“, „rot“ etc.), wird das Attribut nicht übertragen, auch nicht leer. Besteht der Inhalt jedoch aus einem rein numerischen Wert (z. B. „1“, „2,5“ etc.), wird dieser Inhalt unverändert übertragen.";
MLI18n::gi()->form_type_attributematch_date_format_iso = 'JJJJ-MM-TT (ISO)';
MLI18n::gi()->form_type_attributematch_date_format_de = 'TT.MM.JJJJ';
MLI18n::gi()->form_type_attributematch_date_format_us = 'MM/TT/JJJJ';
MLI18n::gi()->form_type_attributematch_date_format_uk = 'TT/MM/JJJJ';

MLI18n::gi()->product_description_hint_placeholder_modifiers = '<br/><b>Platzhalter-Modifikatoren:</b> An jeden Platzhalter kann nach einem Doppelpunkt ein Modifikator angeh&auml;ngt werden.<br/>'
    . '<i>Datumsformatierung:</i><br/>'
    . '<code>#PLATZHALTER:date:d.m.Y#</code> &rarr; 15.03.2024<br/>'
    . '<code>#PLATZHALTER:date:m/d/Y#</code> &rarr; 03/15/2024<br/>'
    . '<code>#PLATZHALTER:date:d/m/Y#</code> &rarr; 15/03/2024';

MLI18n::gi()->prepareSavedSuccess = 'Produktvorbereitung wurde erfolgreich gespeichert. Sie können Ihre vorbereiteten Produkte jetzt im Tab "<a href="{#link#}">Hochladen</a>" an {#setting:currentMarketplaceName#} übertragen.';

/* form type "separatorinput" — see 90_System/Form/View/widget/form/type/separatorinput.php */
MLI18n::gi()->form_type_separatorinput_suggestions = 'Vorschläge:';
MLI18n::gi()->form_type_separatorinput_preview = 'So wird aufgeteilt:';
MLI18n::gi()->form_type_separatorinput_sample = 'Maße: 10,5 x 20,5 cm, Farbe blau, Material Holz, Gewicht 1,2 kg';
MLI18n::gi()->form_type_separatorinput_chip_comma = 'Komma';
MLI18n::gi()->form_type_separatorinput_chip_comma_space = 'Komma + Leerzeichen (empfohlen)';
MLI18n::gi()->form_type_separatorinput_chip_semicolon = 'Semikolon';
MLI18n::gi()->form_type_separatorinput_chip_semicolon_space = 'Semikolon + Leerzeichen';
MLI18n::gi()->form_type_separatorinput_chip_spaced_semicolon = 'Leerzeichen + Semikolon + Leerzeichen';
MLI18n::gi()->form_type_separatorinput_chip_nbsp_semicolon = 'Geschütztes Leerzeichen + Semikolon';
MLI18n::gi()->form_type_separatorinput_chip_pipe = 'Senkrechter Strich';
MLI18n::gi()->form_type_separatorinput_chip_newline = 'Zeilenumbruch';

// Attribute matching preview column and take-matching-from selector
MLI18n::gi()->{'form_type_attributematch_preview_header'} = 'Vorschau des Werts für SKU';
MLI18n::gi()->{'form_type_attributematch_preview_sent'} = 'Wird an den Marktplatz übertragen';
MLI18n::gi()->{'form_type_attributematch_preview_sent_for'} = 'für SKU {product}';
MLI18n::gi()->{'form_type_attributematch_preview_off'} = 'Keine Vorschau';
MLI18n::gi()->{'form_type_attributematch_preview_space'} = 'Leerzeichen';
MLI18n::gi()->{'form_type_attributematch_preview_attribute_about'} = 'Zu diesem Attribut';
MLI18n::gi()->{'form_type_attributematch_preview_loading'} = 'Wird berechnet ...';
MLI18n::gi()->{'form_type_attributematch_preview_failed'} = 'Vorschau nicht verfügbar';
MLI18n::gi()->{'form_type_attributematch_preview_nothing_sent'} = 'wird nicht übertragen';
MLI18n::gi()->{'form_type_attributematch_preview_product_empty'} = 'das Produkt hat keinen Wert';
MLI18n::gi()->{'form_type_attributematch_preview_unmatched'} = 'Shop-Wert "{value}" hat keinen zugeordneten Wert';
MLI18n::gi()->{'form_type_attributematch_preview_own_value'} = 'Eigener Wert';
MLI18n::gi()->{'form_type_attributematch_preview_search'} = 'SKU oder Name suchen';
MLI18n::gi()->{'form_type_attributematch_preview_no_products'} = 'Kein Produkt gefunden';
MLI18n::gi()->{'form_type_attributematch_preview_source_label'} = 'Matching übernehmen';
MLI18n::gi()->{'form_type_attributematch_preview_source_general'} = '„{#i18n:attributes_matching_tab_title#}“ dieser Kategorie';
MLI18n::gi()->{'form_type_attributematch_preview_source_products'} = 'Vorbereitete Produkte dieser Kategorie';
MLI18n::gi()->{'form_type_attributematch_preview_source_applied'} = 'Matching von "{source}" übernommen.';
MLI18n::gi()->{'form_type_attributematch_preview_source_failed'} = 'Das Matching konnte nicht geladen werden.';
MLI18n::gi()->{'form_type_attributematch_preview_source_saved'} = 'Gespeicherte Matchings';
MLI18n::gi()->{'form_type_attributematch_preview_saved_default_mark'} = 'Standard für diese Kategorie';
MLI18n::gi()->{'form_type_attributematch_preview_save_open'} = 'Für nächste Vorbereitung merken';
MLI18n::gi()->{'form_type_attributematch_preview_save_title'} = 'Matching speichern';
MLI18n::gi()->{'form_type_attributematch_preview_save_body'} = 'Speichern Sie die ausgewählten Attribute unter einem Namen, um sie in anderen Vorbereitungen dieses Marktplatzes zu übernehmen.';
MLI18n::gi()->{'form_type_attributematch_preview_save_name'} = 'Name';
MLI18n::gi()->{'form_type_attributematch_preview_save_merge'} = 'Unter diesem Namen ist bereits ein Matching gespeichert: Die ausgewählten Attribute werden ergänzt und ersetzen gleichnamige Attribute.';
MLI18n::gi()->{'form_type_attributematch_preview_save_default'} = 'Standard für diese Kategorie: beim Öffnen einer Vorbereitung dieser Kategorie anbieten';
MLI18n::gi()->{'form_type_attributematch_preview_save_nothing'} = 'Noch nichts zu speichern: Kein Attribut ist zugeordnet.';
MLI18n::gi()->{'form_type_attributematch_preview_save_confirm'} = 'Speichern ({count})';
MLI18n::gi()->{'form_type_attributematch_preview_saved_as'} = 'Matching als „{name}“ gespeichert.';
MLI18n::gi()->{'form_type_attributematch_preview_save_failed'} = 'Das Matching konnte nicht gespeichert werden.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_default'} = 'Standard für diese Kategorie';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update'} = 'Gespeichertes Matching aktualisieren';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update_title'} = '„{name}“ aktualisieren';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update_body'} = 'Fügen Sie die ausgewählten Attribute aus dem aktuellen Matching dieser Vorbereitung hinzu oder ersetzen Sie sie.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update_confirm'} = 'Aktualisieren ({count})';
MLI18n::gi()->{'form_type_attributematch_preview_saved_updated'} = 'Gespeichertes Matching „{name}“ wurde aktualisiert.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_delete'} = 'Gespeichertes Matching löschen';
MLI18n::gi()->{'form_type_attributematch_preview_saved_delete_confirm'} = 'Gespeichertes Matching „{name}“ löschen? Das kann nicht rückgängig gemacht werden.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_deleted'} = 'Gespeichertes Matching „{name}“ gelöscht.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_change_failed'} = 'Das gespeicherte Matching konnte nicht geändert werden.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_offer_body'} = 'Der Standard dieser Kategorie, „{source}“, kann noch nicht zugeordnete Attribute füllen. Diese sind ausgewählt; zugeordnete Attribute bleiben unverändert, solange Sie sie nicht auswählen.';
MLI18n::gi()->{'form_type_attributematch_preview_source_this_tab'} = 'dieser Tab';
MLI18n::gi()->{'form_type_attributematch_preview_filter_all'} = 'Alle';
MLI18n::gi()->{'form_type_attributematch_preview_filter_todo'} = 'Zu erledigen';
MLI18n::gi()->{'form_type_attributematch_preview_filter_required'} = 'Pflicht';
MLI18n::gi()->{'form_type_attributematch_preview_filter_optional'} = 'Optional';
MLI18n::gi()->{'form_type_attributematch_preview_search_attribute'} = 'Attribut suchen';
MLI18n::gi()->{'form_type_attributematch_preview_check_with'} = 'Prüfen mit';
MLI18n::gi()->{'form_type_attributematch_preview_required_done'} = '{done} von {total} Pflichtattributen fertig';
MLI18n::gi()->{'form_type_attributematch_preview_not_matched'} = 'Noch nicht zugeordnet';
MLI18n::gi()->{'form_type_attributematch_preview_fixed_value'} = '{#i18n:attributes_matching_option_marketplace_value#}';
MLI18n::gi()->{'form_type_attributematch_preview_own_value_summary'} = '{#i18n:attributes_matching_option_free_text#}';
MLI18n::gi()->{'form_type_attributematch_preview_values_matched'} = '{count} zugeordnet';
MLI18n::gi()->{'form_type_attributematch_preview_nothing_matched'} = 'noch nichts zugeordnet';
MLI18n::gi()->{'form_type_attributematch_preview_unmatched_issue'} = 'nicht zugeordnet: {values}';
MLI18n::gi()->{'form_type_attributematch_preview_empty_issue'} = '{count} von {total} Produkten ohne Wert';
MLI18n::gi()->{'form_type_attributematch_preview_empty_all_issue'} = 'Keins der {total} Produkte hat einen Wert';
MLI18n::gi()->{'form_type_attributematch_preview_filled_info_limited'} = 'erste {total} Produkte geprüft: alle mit Wert';
MLI18n::gi()->{'form_type_attributematch_preview_empty_issue_limited'} = 'erste {total} Produkte geprüft: {count} ohne Wert';
MLI18n::gi()->{'form_type_attributematch_preview_open_attribute'} = '{name} öffnen';
MLI18n::gi()->{'form_type_attributematch_preview_close_attribute'} = '{name} schließen';
MLI18n::gi()->{'form_type_attributematch_preview_status_done'} = 'Fertig';
MLI18n::gi()->{'form_type_attributematch_preview_status_todo'} = 'Zu erledigen';
MLI18n::gi()->{'form_type_attributematch_preview_status_hint'} = 'Hinweis';
MLI18n::gi()->{'form_type_attributematch_preview_legend_ok'} = 'Alle Produkte haben einen Wert';
MLI18n::gi()->{'form_type_attributematch_preview_legend_hint'} = 'Teilweise oder optional ohne Wert, zählt als fertig';
MLI18n::gi()->{'form_type_attributematch_preview_legend_todo'} = 'Pflicht ohne Wert, zählt bei „Zu erledigen“';
MLI18n::gi()->{'form_type_attributematch_preview_legend_required'} = 'Pflichtattribut';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_title'} = 'Matching übernehmen?';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_body'} = 'Wählen Sie, welche Attribute von „{source}“ übernommen werden. Nicht ausgewählte Attribute bleiben unverändert.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_select_all'} = 'Alle auswählen';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_selected'} = '{selected} von {count} Attributen ausgewählt';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_identical'} = '{count} gleich, nicht aufgeführt';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_column_attribute'} = 'Attribut';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_column_current'} = 'Aktuell';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_column_source'} = 'Quelle';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_clears'} = 'nicht zugeordnet, wird geleert';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_show_all'} = 'Alle {count} Attribute anzeigen';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_more'} = '+{count} weitere';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_nothing'} = 'Nichts zu übernehmen: alle Attribute sind gleich zugeordnet.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_dropped'} = 'Weggelassen, diese Werte gibt es hier nicht ({count}): {values}';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_general_unchanged'} = 'Das „{#i18n:attributes_matching_tab_title#}“ dieser Kategorie bleibt unverändert.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_cancel'} = 'Abbrechen';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_confirm'} = 'Übernehmen ({count})';
MLI18n::gi()->{'form_type_attributematch_preview_custom_name'} = 'Attributname';
MLI18n::gi()->{'form_type_attributematch_preview_custom_value'} = 'Wert';
MLI18n::gi()->{'form_type_attributematch_preview_custom_value_missing'} = 'Wert fehlt';
MLI18n::gi()->{'form_type_attributematch_preview_remove_attribute'} = 'Attribut entfernen';
