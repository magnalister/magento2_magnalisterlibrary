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

// Form-level i18n for the Attributes-Matching tab (form name: walmart_prepare_variations).
// The form abstract reads this array's 'field' branch unconditionally, so a module
// without a prepareForm file raises "Undefined array key \"field\"" and the tab renders empty.
// Walmart has no category-independent attributes, so no legend is defined for that group.
MLI18n::gi()->{'walmart_prepare_variations__legend__variations'} = 'Walmart-Produkttyp auswählen';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationmatching__0'} = '{#i18n:attributes_matching_required_attributes#}';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationmatching__1'} = '{#i18n:attributes_matching_title#}';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationmatchingoptional__0'} = '{#i18n:attributes_matching_optional_attributes#}';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationmatchingoptional__1'} = '{#i18n:attributes_matching_title#}';
MLI18n::gi()->{'walmart_prepare_variations__legend__action'} = '{#i18n:form_action_default_legend#}';
MLI18n::gi()->{'walmart_prepare_variations__field__variationgroups.value__label'} = '';
MLI18n::gi()->{'walmart_prepare_variations__field__variationgroups__label'} = '{#i18n:formfields_walmart__prepare_variationgroups__label#}';
MLI18n::gi()->{'walmart_prepare_apply_form__field__variationgroups__label'} = '{#i18n:formfields_walmart__prepare_variationgroups__label#}';
MLI18n::gi()->{'walmart_prepare_apply_form__field__variationgroups.value__label'} = '';
MLI18n::gi()->{'walmart_prepare_variations__field__saveaction__label'} = '{#i18n:ML_BUTTON_LABEL_SAVE_DATA#}';
MLI18n::gi()->{'walmart_prepare_variations__field__resetaction__label'} = '{#i18n:attributes_matching_option_reset_matching#}';
MLI18n::gi()->{'walmart_prepare_variations__field__resetaction__confirmtext'} = '{#i18n:attributes_matching_reset_matching_message#}';

// Runtime messages read by the shared VariationsAbstract (save/reset/auto-match flow).
// Referenced keys resolve to the shared attributes_matching translations.
MLI18n::gi()->{'walmart_prepare_variations_saved'} = '{#i18n:attributes_matching_matching_variations_saved#}';
MLI18n::gi()->{'walmart_prepare_match_variations_no_selection'} = '{#i18n:attributes_matching_matching_variations_no_category_selection#}';
MLI18n::gi()->{'walmart_prepare_match_variations_category_missing'} = 'Bitte wählen Sie einen Walmart-Produkttyp aus.';
MLI18n::gi()->{'walmart_prepare_variations_reset_success'} = 'Das Matching wurde zurückgesetzt.';
MLI18n::gi()->{'walmart_prepare_variations_notice'} = '{#i18n:attributes_matching_prepared_different_notice#}';
MLI18n::gi()->{'walmart_prepare_variations_error_text'} = '{#i18n:attributes_matching_attribute_required_error#}';
MLI18n::gi()->{'walmart_prepare_variations_error_free_text'} = '{#i18n:attributes_matching_attribute_free_text_error#}';
MLI18n::gi()->{'walmart_prepare_variations_error_duplicated_custom_attribute_name'} = '{#i18n:form_action_default_duplicated_custom_attribute_name#}';
MLI18n::gi()->{'walmart_prepare_variations_manualy_matched'} = '{#i18n:attributes_matching_type_manually_matched#}';
MLI18n::gi()->{'walmart_prepare_variations_auto_matched'} = '{#i18n:attributes_matching_type_auto_matched#}';
MLI18n::gi()->{'walmart_prepare_variations_free_text_add'} = '{#i18n:attributes_matching_type_free_text#}';
MLI18n::gi()->{'walmart_prepare_match_notice_not_all_auto_matched'} = 'Es wurden keine Übereinstimmungen gefunden.';
MLI18n::gi()->{'walmart_prepare_variations_multiselect_hint'} = '{#i18n:attributes_matching_multi_select_hint#}';
MLI18n::gi()->{'walmart_prepare_variations_mandatory_fields_info'} = '{#i18n:attributes_matching_mandatory_fields_info#}';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationdimensions__0'} = 'Variation';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationdimensions__1'} = '{#i18n:attributes_matching_title#}';
// Section titles and save error of the React attribute matching
MLI18n::gi()->{'walmart_prepare_variation_title'} = 'Variation';
MLI18n::gi()->{'walmart_prepare_producttype_attributes_title'} = 'Produkttyp-Attribute';
MLI18n::gi()->{'walmart_attribute_save_error'} = 'Das Speichern des Attribut-Matchings ist fehlgeschlagen — Ihre Änderungen wurden NICHT gespeichert. Bitte versuchen Sie es erneut.';

// Prepare-form save (VerifyAddItems errors/warnings, "matching changed" reason).
MLI18n::gi()->{'walmart_prepare_verify_more'} = '(+%d weitere)';
MLI18n::gi()->{'walmart_prepare_verify_spec_unchecked'} = 'Für %s liefen nur die Grundprüfungen - die vollständige Prüfung folgt beim Hochladen.';
MLI18n::gi()->{'walmart_prepare_matching_changed'} = 'Attribut-Matching geändert - speichern Sie das Formular, um erneut zu prüfen.';

// Attribute matching (shared React form and the base variations form): labels read per marketplace
// (the additional options Free text / Walmart value, messages) and the value-matching column titles.
MLI18n::gi()->{'walmart_prepare_variations_free_text'} = '{#i18n:attributes_matching_option_free_text#}';
MLI18n::gi()->{'walmart_prepare_variations_choose_mp_value'} = '{#i18n:attributes_matching_option_marketplace_value#}';
MLI18n::gi()->{'walmart_prepare_variations_matching_table'} = '{#i18n:attributes_matching_table_matched_headline#}';
MLI18n::gi()->{'walmart_prepare_variations_reset_info'} = '{#i18n:attributes_matching_reset_matching_message#}';
MLI18n::gi()->{'walmart_prepare_variations_change_attribute_info'} = '{#i18n:attributes_matching_change_attribute_info#}';
MLI18n::gi()->{'walmart_prepare_variations_additional_attribute_label'} = '{#i18n:attributes_matching_custom_attributes#}';
MLI18n::gi()->{'walmart_prepare_variations_separator_line_label'} = '{#i18n:attributes_matching_option_separator#}';
MLI18n::gi()->{'walmart_prepare_variations_already_matched'} = '{#i18n:attributes_matching_already_matched#}';
MLI18n::gi()->{'walmart_prepare_variations_error_empty_custom_attribute_name'} = '{#i18n:form_action_default_empty_custom_attribute_name#}';
MLI18n::gi()->{'walmart_prepare_variations_error_maximal_number_custom_attributes_exceeded'} = 'Die maximale Anzahl von {#numberOfAttributes#} benutzerdefinierten Attributen wurde &uuml;berschritten.';
MLI18n::gi()->{'walmart_prepare_variations_theme_mandatory_error'} = 'Varianten-Thema ist erforderlich. Bitte w&auml;hlen Sie ein Varianten-Thema aus.';
MLI18n::gi()->shopValueColumn = 'Shop-Wert';
MLI18n::gi()->amazonValueColumn = 'Walmart-Wert';
