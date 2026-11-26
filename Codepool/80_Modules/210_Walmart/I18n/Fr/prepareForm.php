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
MLI18n::gi()->{'walmart_prepare_variations__legend__variations'} = 'Sélectionner le type de produit Walmart';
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
MLI18n::gi()->{'walmart_prepare_match_variations_category_missing'} = 'Veuillez sélectionner un type de produit Walmart.';
MLI18n::gi()->{'walmart_prepare_variations_reset_success'} = 'La correspondance a été réinitialisée.';
MLI18n::gi()->{'walmart_prepare_variations_notice'} = '{#i18n:attributes_matching_prepared_different_notice#}';
MLI18n::gi()->{'walmart_prepare_variations_error_text'} = '{#i18n:attributes_matching_attribute_required_error#}';
MLI18n::gi()->{'walmart_prepare_variations_error_free_text'} = '{#i18n:attributes_matching_attribute_free_text_error#}';
MLI18n::gi()->{'walmart_prepare_variations_error_duplicated_custom_attribute_name'} = '{#i18n:form_action_default_duplicated_custom_attribute_name#}';
MLI18n::gi()->{'walmart_prepare_variations_manualy_matched'} = '{#i18n:attributes_matching_type_manually_matched#}';
MLI18n::gi()->{'walmart_prepare_variations_auto_matched'} = '{#i18n:attributes_matching_type_auto_matched#}';
MLI18n::gi()->{'walmart_prepare_variations_free_text_add'} = '{#i18n:attributes_matching_type_free_text#}';
MLI18n::gi()->{'walmart_prepare_match_notice_not_all_auto_matched'} = 'Aucune correspondance trouvée.';
MLI18n::gi()->{'walmart_prepare_variations_multiselect_hint'} = '{#i18n:attributes_matching_multi_select_hint#}';
MLI18n::gi()->{'walmart_prepare_variations_mandatory_fields_info'} = '{#i18n:attributes_matching_mandatory_fields_info#}';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationdimensions__0'} = 'Variation';
MLI18n::gi()->{'walmart_prepare_variations__legend__variationdimensions__1'} = '{#i18n:attributes_matching_title#}';
// Section titles and save error of the React attribute matching
MLI18n::gi()->{'walmart_prepare_variation_title'} = 'Variation';
MLI18n::gi()->{'walmart_prepare_producttype_attributes_title'} = 'Attributs du type de produit';
MLI18n::gi()->{'walmart_attribute_save_error'} = 'L\'enregistrement de l\'appariement d\'attributs a échoué — vos modifications n\'ont PAS été enregistrées. Veuillez réessayer.';

// Prepare-form save (VerifyAddItems errors/warnings, "matching changed" reason).
MLI18n::gi()->{'walmart_prepare_verify_more'} = '(+%d de plus)';
MLI18n::gi()->{'walmart_prepare_verify_spec_unchecked'} = 'Seuls les contrôles de base ont été effectués pour %s ; le contrôle complet est refait lors du téléchargement.';
MLI18n::gi()->{'walmart_prepare_matching_changed'} = 'Le matching des attributs a changé : enregistrez le formulaire pour le vérifier à nouveau.';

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
MLI18n::gi()->{'walmart_prepare_variations_error_maximal_number_custom_attributes_exceeded'} = 'Le nombre maximum de {#numberOfAttributes#} attributs personnalis&eacute;s a &eacute;t&eacute; d&eacute;pass&eacute;.';
MLI18n::gi()->{'walmart_prepare_variations_theme_mandatory_error'} = 'Le th&egrave;me de variation est obligatoire. Veuillez s&eacute;lectionner un th&egrave;me de variation.';
MLI18n::gi()->shopValueColumn = 'Valeur de la boutique';
MLI18n::gi()->amazonValueColumn = 'Valeur Walmart';
