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

/**
 * What the React attribute matching needs to render its compact view from the first paint.
 */
class ML_Form_Helper_AttributeMatchingView {

    /**
     * @param object $oController Form controller that renders the attribute matching
     * @return array 'texts' of the compact view and 'preview': whether the form has products
     *               to preview (the preparation form; the Attributes Matching tab has none)
     */
    public function getProps($oController) {
        return array(
            'texts' => $this->getTexts(),
            'preview' => $oController instanceof ML_Form_Controller_Widget_Form_PrepareWithVariationMatchingAbstract,
        );
    }

    /**
     * @return array Texts of the compact view, keyed as the React component names them
     */
    public function getTexts() {
        $aTexts = array();
        foreach (array(
                'previewHeader' => 'header',
                'previewSent' => 'sent',
                'previewSentFor' => 'sent_for',
                'previewOff' => 'off',
            'previewSpace' => 'space',
                'attributeAbout' => 'attribute_about',
                'previewLoading' => 'loading',
                'previewFailed' => 'failed',
                'previewNothingSent' => 'nothing_sent',
                'previewProductEmpty' => 'product_empty',
                'previewUnmatched' => 'unmatched',
                'previewOwnValue' => 'own_value',
                'previewSearch' => 'search',
                'previewNoProducts' => 'no_products',
                'sourceLabel' => 'source_label',
                'sourceGeneral' => 'source_general',
                'sourceProducts' => 'source_products',
                'sourceThisTab' => 'source_this_tab',
                'sourceApplied' => 'source_applied',
                'sourceFailed' => 'source_failed',
                'sourceSaved' => 'source_saved',
                'savedDefaultMark' => 'saved_default_mark',
                'saveOpen' => 'save_open',
                'saveTitle' => 'save_title',
                'saveBody' => 'save_body',
                'saveName' => 'save_name',
                'saveMerge' => 'save_merge',
                'saveDefault' => 'save_default',
                'saveNothing' => 'save_nothing',
                'saveConfirm' => 'save_confirm',
                'savedAs' => 'saved_as',
                'saveFailed' => 'save_failed',
                'savedDefault' => 'saved_default',
                'savedUpdate' => 'saved_update',
                'savedUpdateTitle' => 'saved_update_title',
                'savedUpdateBody' => 'saved_update_body',
                'savedUpdateConfirm' => 'saved_update_confirm',
                'savedUpdated' => 'saved_updated',
                'savedDelete' => 'saved_delete',
                'savedDeleteConfirm' => 'saved_delete_confirm',
                'savedDeleted' => 'saved_deleted',
                'savedChangeFailed' => 'saved_change_failed',
                'dialogOfferBody' => 'dialog_offer_body',
                'filterAll' => 'filter_all',
                'filterTodo' => 'filter_todo',
                'filterRequired' => 'filter_required',
                'filterOptional' => 'filter_optional',
                'searchAttribute' => 'search_attribute',
                'checkWith' => 'check_with',
                'requiredDone' => 'required_done',
                'notMatched' => 'not_matched',
                'ownValue' => 'own_value_summary',
                'fixedValue' => 'fixed_value',
                'valuesMatched' => 'values_matched',
                'nothingMatched' => 'nothing_matched',
                'unmatchedIssue' => 'unmatched_issue',
                'emptyIssue' => 'empty_issue',
                'emptyAllIssue' => 'empty_all_issue',
                'filledInfoLimited' => 'filled_info_limited',
                'emptyIssueLimited' => 'empty_issue_limited',
                'openAttribute' => 'open_attribute',
                'closeAttribute' => 'close_attribute',
                'statusDone' => 'status_done',
                'statusTodo' => 'status_todo',
                'statusOwn' => 'own_value',
                'statusOptional' => 'filter_optional',
                'statusHint' => 'status_hint',
                'legendOk' => 'legend_ok',
                'legendHint' => 'legend_hint',
                'legendTodo' => 'legend_todo',
                'legendRequired' => 'legend_required',
                'dialogTitle' => 'dialog_title',
                'dialogBody' => 'dialog_body',
                'dialogSelectAll' => 'dialog_select_all',
                'dialogSelected' => 'dialog_selected',
                'dialogIdentical' => 'dialog_identical',
                'dialogColumnAttribute' => 'dialog_column_attribute',
                'dialogColumnCurrent' => 'dialog_column_current',
                'dialogColumnSource' => 'dialog_column_source',
                'dialogClears' => 'dialog_clears',
                'dialogShowAll' => 'dialog_show_all',
                'dialogMore' => 'dialog_more',
                'dialogNothing' => 'dialog_nothing',
                'dialogDropped' => 'dialog_dropped',
                'dialogGeneralUnchanged' => 'dialog_general_unchanged',
                'dialogCancel' => 'dialog_cancel',
                'dialogConfirm' => 'dialog_confirm',
                'customName' => 'custom_name',
                'customValue' => 'custom_value',
                'customValueMissing' => 'custom_value_missing',
                'removeAttribute' => 'remove_attribute',
            ) as $sKey => $sSuffix) {
            $aTexts[$sKey] = MLI18n::gi()->get('form_type_attributematch_preview_'.$sSuffix);
        }
        return $aTexts;
    }
}
