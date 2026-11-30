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


MLI18n::gi()->{'form_select_option_firstoption'} = 'Select an option ...';
MLI18n::gi()->{'form_type_optional_select__true'} = 'Apply';
MLI18n::gi()->{'form_type_optional_select__false'} = 'Don\'t apply';
MLI18n::gi()->{'form_type_matching_multi_select'} = 'Multiselect';
MLI18n::gi()->{'form_type_matching_select_optional'} = 'Please choose';
MLI18n::gi()->{'form_type_matching_select_all'} = 'All';
MLI18n::gi()->{'form_type_matching_select_reset'} = 'Undo matching';
MLI18n::gi()->{'form_type_matching_select_manual'} = 'Specify own values';
MLI18n::gi()->{'form_type_matching_select_auto'} = 'Auto-match';
MLI18n::gi()->{'form_type_duplicate_radiogroup'} = 'Default';
MLI18n::gi()->{'form_type_matching_optional'} = 'Do not transfer';
MLI18n::gi()->{'form_type_matching_select_autofill'} = 'will be filled automatically';
MLI18n::gi()->{'form_type_carriermatch_mode_title'} = 'Match type';
MLI18n::gi()->{'form_type_carriermatch_mode_exact'} = 'Exact match';
MLI18n::gi()->{'form_type_carriermatch_mode_startswith'} = 'Starts with';
MLI18n::gi()->{'form_type_carriermatch_mode_contains'} = 'Contains';
MLI18n::gi()->{'form_type_carriermatch_mode_any'} = 'Any (fallback)';
MLI18n::gi()->{'form_type_carriermatch_pattern_placeholder'} = 'Part of the shipping method name, e.g. DHL';
MLI18n::gi()->{'form_type_carriermatch_mode_help'} = 'Exact match: the shipping method must be the one selected. Starts with / Contains: compares the shipping method name, so "DHL" also matches "DHL Paket". Any: catches every order no other row matched. The most specific row wins; of several fallback rows only the first is used.';
MLI18n::gi()->{'syncorderstatus_errorlog_carrier_not_matched'} = 'Shipping confirmation without carrier: no row of the carrier matching applies to this order. Either the order in the shop has no carrier, or the carrier is missing from the matching. Check the matching in the configuration under "Order status synchronisation" or add a row "Any (fallback)".';
MLI18n::gi()->{'syncorderstatus_errorlog_shipmethod_not_matched'} = 'Shipping confirmation without shipping method: no row of the shipping method matching applies to this order. Either the order in the shop has no shipping method, or it is missing from the matching. Check the matching in the configuration under "Order status synchronisation" or add a row "Any (fallback)".';
MLI18n::gi()->{'syncorderstatus_errorlog_carrier_not_configured'} = 'Shipping confirmation without carrier: no carrier is set in the configuration under "Order status synchronisation", or the selected source returns no value for this order.';
MLI18n::gi()->{'syncorderstatus_errorlog_shipmethod_not_configured'} = 'Shipping confirmation without shipping method: no shipping method is set in the configuration under "Order status synchronisation", or the selected source returns no value for this order.';
MLI18n::gi()->{'syncorderstatus_errorlog_multiple_fallback'} = 'The matching contains more than one row "Any (fallback)". Only the first one is used. Please remove the others in the configuration under "Order status synchronisation".';
MLI18n::gi()->{'syncorderstatus_errorlog_configuration_problem'} = 'Configuration problem in the order status synchronisation. Please check the configuration under "Order status synchronisation". Technical details are shown below.';
MLI18n::gi()->{'form_text_addon_error'} = 'The Addon {#Sku#} could not be booked.<br /><br />Error: {#Error#}';
MLI18n::gi()->{'form_text_addon_success'} = 'The Addon {#Sku#} has been booked. You will receive a confirmation E-Mail.';
MLI18n::gi()->{'form_action_default_legend'} = 'Actions';
MLI18n::gi()->{'form_action_default_empty_custom_attribute_name'} = 'Name of custom attribute cannot be empty. Please choose the attribute name.';
MLI18n::gi()->{'form_action_default_duplicated_custom_attribute_name'} = 'Custom attribute {#attributeName#} can not be the same as any predefined {#marketplace#} attribute or other custom attribute. Please choose different name.';
MLI18n::gi()->{'form_action_default_maximal_number_custom_attributes_exceeded'} = 'Maximal number of additional attributes is {#numberOfAttributes#}. Please choose {#numberOfAttributes#} additional attributes.';
MLI18n::gi()->{'form_action_prepare'} = 'Save';
MLI18n::gi()->{'form_action_unprepare'} = 'Cancel prepare';
MLI18n::gi()->{'form_action_save'} = 'Save';
MLI18n::gi()->{'form_action_wizard_save'} = 'Continue with "%s"';
MLI18n::gi()->{'form_action_finish_wizard_save'} = 'Finish and save';
MLI18n::gi()->{'form_action_expert'} = 'Expert settings';
MLI18n::gi()->{'form_action_reset'} = 'Reset';
MLI18n::gi()->{'form_text_choose'} = 'Choose';
MLI18n::gi()->{'ml_prepare_form_category_notvalid'} = 'This category is not valid';
MLI18n::gi()->{'form_fileBrowser_headline'} = 'File Browser';
MLI18n::gi()->{'form_fileBrowser_information'} = 'Please note that only folders for which the read and write permissions are set correctly are displayed here.';
MLI18n::gi()->{'form_product_preparation_title'} = 'Saving your product preparation...';

MLI18n::gi()->{'form_type_attributematch_date_format_label'} = 'Date format';
MLI18n::gi()->{'form_type_attributematch_numeric_value_label'} = 'If the content contains a unit or text:';
MLI18n::gi()->{'form_type_attributematch_numeric_value_drop'} = 'Send only if purely numeric';
MLI18n::gi()->{'form_type_attributematch_numeric_value_number'} = 'Send only the number';
MLI18n::gi()->{'form_type_attributematch_numeric_value_raw'} = 'Send unchanged';
MLI18n::gi()->{'form_type_attributematch_numeric_value_info'} = "OTTO expects purely numeric content for this attribute.\n\"Send unchanged\": The content is sent exactly as it was entered or matched. If, for example, \"40 cm\" is entered, this content is sent exactly like that. However, magnalister removes the unit on upload and shows a notice.\n\"Send only the number\": Only the first numeric value of the entry is sent. For \"40 cm\" only \"40\" is sent, for \"1,5 l\" only \"1,5\". If, however, \"3 cm x 4 cm\" is entered, only \"3\" is sent (i.e. the first content). If the entered value contains no number, the attribute is not sent.\n\"Send only if purely numeric\": If the entered value contains no purely numeric content (e.g. \"40 cm\", \"1,5 l\", \"red\" etc.), the attribute is not sent, not even empty. If, however, the content consists of a purely numeric value (e.g. \"1\", \"2,5\" etc.), this content is sent unchanged.";
MLI18n::gi()->{'form_type_attributematch_numeric_value_info_amazon'} = "Amazon expects purely numeric content for this attribute.\n\"Send unchanged\": The content is sent exactly as it was entered or matched. If, for example, \"40 cm\" is entered, this content is sent exactly like that. Amazon might reject this value, however.\n\"Send only the number\": Only the first numeric value of the entry is sent. For \"40 cm\" only \"40\" is sent, for \"1,5 l\" only \"1,5\". If, however, \"3 cm x 4 cm\" is entered, only \"3\" is sent (i.e. the first content). If the entered value contains no number, the attribute is not sent.\n\"Send only if purely numeric\": If the entered value contains no purely numeric content (e.g. \"40 cm\", \"1,5 l\", \"red\" etc.), the attribute is not sent, not even empty. If, however, the content consists of a purely numeric value (e.g. \"1\", \"2,5\" etc.), this content is sent unchanged.";
MLI18n::gi()->{'form_type_attributematch_date_format_iso'} = 'YYYY-MM-DD (ISO)';
MLI18n::gi()->{'form_type_attributematch_date_format_de'} = 'DD.MM.YYYY';
MLI18n::gi()->{'form_type_attributematch_date_format_us'} = 'MM/DD/YYYY';
MLI18n::gi()->{'form_type_attributematch_date_format_uk'} = 'DD/MM/YYYY';

MLI18n::gi()->{'product_description_hint_placeholder_modifiers'} = '<br/><b>Placeholder modifiers:</b> You can append a modifier after a colon to any placeholder.<br/>'
    . '<i>Date formatting:</i><br/>'
    . '<code>#PLACEHOLDER:date:d.m.Y#</code> &rarr; 15.03.2024<br/>'
    . '<code>#PLACEHOLDER:date:m/d/Y#</code> &rarr; 03/15/2024<br/>'
    . '<code>#PLACEHOLDER:date:d/m/Y#</code> &rarr; 15/03/2024';

MLI18n::gi()->{'prepareSavedSuccess'} = 'Product preparation has been saved successfully. You can now submit your prepared products to {#setting:currentMarketplaceName#} in the <a href="{#link#}">Upload</a> tab.';


/* form type "separatorinput" — see 90_System/Form/View/widget/form/type/separatorinput.php */
MLI18n::gi()->{'form_type_separatorinput_suggestions'} = 'Suggestions:';
MLI18n::gi()->{'form_type_separatorinput_preview'} = 'Resulting split:';
MLI18n::gi()->{'form_type_separatorinput_sample'} = 'Size: 10.5 x 20.5 cm, colour blue, battery 1,000 mAh, weight 2.5 kg';
MLI18n::gi()->{'form_type_separatorinput_chip_comma'} = 'Comma';
MLI18n::gi()->{'form_type_separatorinput_chip_comma_space'} = 'Comma + space (recommended)';
MLI18n::gi()->{'form_type_separatorinput_chip_semicolon'} = 'Semicolon';
MLI18n::gi()->{'form_type_separatorinput_chip_semicolon_space'} = 'Semicolon + space';
MLI18n::gi()->{'form_type_separatorinput_chip_spaced_semicolon'} = 'Space + semicolon + space';
MLI18n::gi()->{'form_type_separatorinput_chip_nbsp_semicolon'} = 'Non-breaking space + semicolon';
MLI18n::gi()->{'form_type_separatorinput_chip_pipe'} = 'Pipe';
MLI18n::gi()->{'form_type_separatorinput_chip_newline'} = 'Line break';

// Attribute matching preview column and take-matching-from selector
MLI18n::gi()->{'form_type_attributematch_preview_header'} = 'Preview the value for SKU';
MLI18n::gi()->{'form_type_attributematch_preview_sent'} = 'Sent to the marketplace';
MLI18n::gi()->{'form_type_attributematch_preview_sent_for'} = 'for SKU {product}';
MLI18n::gi()->{'form_type_attributematch_preview_off'} = 'No preview';
MLI18n::gi()->{'form_type_attributematch_preview_space'} = 'Space';
MLI18n::gi()->{'form_type_attributematch_preview_attribute_about'} = 'About this attribute';
MLI18n::gi()->{'form_type_attributematch_preview_loading'} = 'Calculating ...';
MLI18n::gi()->{'form_type_attributematch_preview_failed'} = 'Preview not available';
MLI18n::gi()->{'form_type_attributematch_preview_nothing_sent'} = 'nothing sent';
MLI18n::gi()->{'form_type_attributematch_preview_product_empty'} = 'the product has no value';
MLI18n::gi()->{'form_type_attributematch_preview_unmatched'} = 'shop value "{value}" has no matched value';
MLI18n::gi()->{'form_type_attributematch_preview_own_value'} = 'Own value';
MLI18n::gi()->{'form_type_attributematch_preview_search'} = 'Search SKU or name';
MLI18n::gi()->{'form_type_attributematch_preview_no_products'} = 'No product found';
MLI18n::gi()->{'form_type_attributematch_preview_source_label'} = 'Take matching from';
MLI18n::gi()->{'form_type_attributematch_preview_source_general'} = '"{#i18n:attributes_matching_tab_title#}" of this category';
MLI18n::gi()->{'form_type_attributematch_preview_source_products'} = 'Prepared products of this category';
MLI18n::gi()->{'form_type_attributematch_preview_source_applied'} = 'Matching taken from "{source}".';
MLI18n::gi()->{'form_type_attributematch_preview_source_failed'} = 'The matching could not be loaded.';
MLI18n::gi()->{'form_type_attributematch_preview_source_saved'} = 'Saved matchings';
MLI18n::gi()->{'form_type_attributematch_preview_saved_default_mark'} = 'default for this category';
MLI18n::gi()->{'form_type_attributematch_preview_save_open'} = 'Keep for next preparation';
MLI18n::gi()->{'form_type_attributematch_preview_save_title'} = 'Save the matching';
MLI18n::gi()->{'form_type_attributematch_preview_save_body'} = 'Save the checked attributes under a name to take them over in other preparations of this marketplace.';
MLI18n::gi()->{'form_type_attributematch_preview_save_name'} = 'Name';
MLI18n::gi()->{'form_type_attributematch_preview_save_merge'} = 'A saved matching with this name exists: the checked attributes are added to it and replace the ones it already holds.';
MLI18n::gi()->{'form_type_attributematch_preview_save_default'} = 'Default for this category: offer it when a preparation of this category opens';
MLI18n::gi()->{'form_type_attributematch_preview_save_nothing'} = 'Nothing to save yet: no attribute is matched.';
MLI18n::gi()->{'form_type_attributematch_preview_save_confirm'} = 'Save ({count})';
MLI18n::gi()->{'form_type_attributematch_preview_saved_as'} = 'Matching saved as "{name}".';
MLI18n::gi()->{'form_type_attributematch_preview_save_failed'} = 'The matching could not be saved.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_default'} = 'Default for this category';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update'} = 'Update saved matching';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update_title'} = 'Update "{name}"';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update_body'} = 'Add or replace the checked attributes using the current matching in this preparation.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_update_confirm'} = 'Update ({count})';
MLI18n::gi()->{'form_type_attributematch_preview_saved_updated'} = 'Saved matching "{name}" updated.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_delete'} = 'Delete saved matching';
MLI18n::gi()->{'form_type_attributematch_preview_saved_delete_confirm'} = 'Delete the saved matching "{name}"? This cannot be undone.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_deleted'} = 'Saved matching "{name}" deleted.';
MLI18n::gi()->{'form_type_attributematch_preview_saved_change_failed'} = 'The saved matching could not be changed.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_offer_body'} = 'The default for this category, "{source}", can fill attributes that are not matched yet. Those are checked; matched attributes stay as they are unless you check them.';
MLI18n::gi()->{'form_type_attributematch_preview_source_this_tab'} = 'this tab';
MLI18n::gi()->{'form_type_attributematch_preview_filter_all'} = 'All';
MLI18n::gi()->{'form_type_attributematch_preview_filter_todo'} = 'To do';
MLI18n::gi()->{'form_type_attributematch_preview_filter_required'} = 'Required';
MLI18n::gi()->{'form_type_attributematch_preview_filter_optional'} = 'Optional';
MLI18n::gi()->{'form_type_attributematch_preview_search_attribute'} = 'Search attribute';
MLI18n::gi()->{'form_type_attributematch_preview_check_with'} = 'Check with';
MLI18n::gi()->{'form_type_attributematch_preview_required_done'} = '{done} of {total} required attributes done';
MLI18n::gi()->{'form_type_attributematch_preview_not_matched'} = 'Not matched yet';
MLI18n::gi()->{'form_type_attributematch_preview_fixed_value'} = '{#i18n:attributes_matching_option_marketplace_value#}';
MLI18n::gi()->{'form_type_attributematch_preview_own_value_summary'} = '{#i18n:attributes_matching_option_free_text#}';
MLI18n::gi()->{'form_type_attributematch_preview_values_matched'} = '{count} matched';
MLI18n::gi()->{'form_type_attributematch_preview_nothing_matched'} = 'nothing matched yet';
MLI18n::gi()->{'form_type_attributematch_preview_unmatched_issue'} = 'not matched: {values}';
MLI18n::gi()->{'form_type_attributematch_preview_empty_issue'} = '{count} of {total} products without a value';
MLI18n::gi()->{'form_type_attributematch_preview_empty_all_issue'} = 'None of the {total} products has a value';
MLI18n::gi()->{'form_type_attributematch_preview_filled_info_limited'} = 'first {total} products checked: all with a value';
MLI18n::gi()->{'form_type_attributematch_preview_empty_issue_limited'} = 'first {total} products checked: {count} without a value';
MLI18n::gi()->{'form_type_attributematch_preview_open_attribute'} = 'Open {name}';
MLI18n::gi()->{'form_type_attributematch_preview_close_attribute'} = 'Close {name}';
MLI18n::gi()->{'form_type_attributematch_preview_status_done'} = 'Done';
MLI18n::gi()->{'form_type_attributematch_preview_status_todo'} = 'To do';
MLI18n::gi()->{'form_type_attributematch_preview_status_hint'} = 'Note';
MLI18n::gi()->{'form_type_attributematch_preview_legend_ok'} = 'All products have a value';
MLI18n::gi()->{'form_type_attributematch_preview_legend_hint'} = 'Partly or optionally without a value, counts as done';
MLI18n::gi()->{'form_type_attributematch_preview_legend_todo'} = 'Required without a value, counts as "To do"';
MLI18n::gi()->{'form_type_attributematch_preview_legend_required'} = 'Required attribute';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_title'} = 'Take over the matching?';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_body'} = 'Choose which attributes to take over from "{source}". Attributes you leave unchecked stay as they are.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_select_all'} = 'Select all';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_selected'} = '{selected} of {count} attributes selected';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_identical'} = '{count} identical, not listed';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_column_attribute'} = 'Attribute';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_column_current'} = 'Current';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_column_source'} = 'Source';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_clears'} = 'not matched, clears it';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_show_all'} = 'Show all {count} attributes';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_more'} = '+{count} more';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_nothing'} = 'Nothing to take over: every attribute is matched the same way.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_dropped'} = 'Left out, these values do not exist here ({count}): {values}';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_general_unchanged'} = 'The "{#i18n:attributes_matching_tab_title#}" of this category stays unchanged.';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_cancel'} = 'Cancel';
MLI18n::gi()->{'form_type_attributematch_preview_dialog_confirm'} = 'Take over ({count})';
MLI18n::gi()->{'form_type_attributematch_preview_custom_name'} = 'Attribute name';
MLI18n::gi()->{'form_type_attributematch_preview_custom_value'} = 'Value';
MLI18n::gi()->{'form_type_attributematch_preview_custom_value_missing'} = 'Value missing';
MLI18n::gi()->{'form_type_attributematch_preview_remove_attribute'} = 'Remove attribute';
