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
 * (c) 2010 - 2023 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
if (!class_exists('ML', false))
    throw new Exception();
?>
<table class="attributesTable">
    <?php foreach ($aField['subfields'] as $aSubField){ ?>
        <?php $aSubField['type'] = 'select'; ?>
        <tr>
            <td class="ml-js-wm-pt-field" data-ml-catselector="#modal-<?php echo $aSubField['id']; ?>" style="width:100%;border:none; padding-left: 0px;padding-right: 0px;"><?php $this->includeType($aSubField); ?></td>
        </tr>
    <?php } ?>
</table>

<?php foreach ($aField['subfields'] as $aSubField){ ?>
    <?php
        $sType = $aSubField['cattype'];
        ob_start();
    ?>
        <?php $sDialogTitle = trim((string)$aSubField['i18n']['label']) !== '' ? $aSubField['i18n']['label'] : MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_LABEL'); ?>
        <div class="ml-modal ml-wm-pt" id="modal-<?php echo $aSubField['id']; ?>" title="<?php echo htmlspecialchars($sDialogTitle); ?>">
            <?php if (isset($aSubField['i18n']['catinfo'])) { ?>
            <div class="successBoxBlue"><?php echo $aSubField['i18n']['catinfo'] ?></div>
            <?php } ?>
            <span class="ml-js-ui-dialog-titlebar-additional">
                <a class="ui-icon ui-corner-all ui-state-focus global-ajax ui-icon-arrowrefresh-wrap ml-js-noBlockUi"
                   id="importCategories" title="<?php echo MLI18n::gi()->get('ML_WALMART_IMPORT_CATEGORIES') ?>"
                   href="<?php echo MLHttp::gi()->getUrl(array('mpid' => MLModule::gi()->getMarketPlaceId(), 'do' => 'ImportCategories')); ?>">
                    <span class="ui-icon ui-icon-arrowrefresh-1-n">reload</span>
                </a>
            </span>
            <div class="ml-js-wm-ptsearch"
                 data-url="<?php echo MLHttp::gi()->getUrl(array('mp' => MLModule::gi()->getMarketPlaceId(), 'controller' => 'do_categories', 'method' => 'SearchProductTypes', 'kind' => 'ajax')); ?>"
                 data-param="<?php echo MLHttp::gi()->parseFormFieldName('search'); ?>">
                <div class="ml-wm-pt-searchbox">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#5a6270" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
                    <input class="ml-js-wm-ptsearch-input" type="text" autocomplete="off"
                           aria-label="<?php echo htmlspecialchars(MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_LABEL')); ?>"
                           placeholder="<?php echo htmlspecialchars(MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_PLACEHOLDER')); ?>"/>
                    <span class="ml-js-wm-ptsearch-count ml-wm-pt-count" aria-live="polite"></span>
                </div>
                <p class="ml-js-wm-ptsearch-status ml-wm-pt-status"></p>
                <form><div class="ml-js-wm-ptsearch-results ml-wm-pt-results"></div></form>
                <form class="ml-js-wm-pt-recent ml-wm-pt-recent" style="display: none;">
                    <span class="ml-wm-pt-recent-title"><?php echo MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_RECENT'); ?></span>
                    <div class="ml-js-wm-pt-chips ml-wm-pt-chips"></div>
                </form>
                <a href="#" class="ml-js-noBlockUi ml-js-wm-ptsearch-browse ml-wm-pt-browse" style="display: none;"><?php echo MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_BROWSE'); ?></a>
            </div>
            <div class="ml-js-wm-pttree ml-wm-pt-tree" style="display: none;">
                <?php $this->includeView('do_categories_childcategories', array('sParentId' => 0, 'sType' => $sType, 'sSearchId' => isset($aSubField['value'])? $aSubField['value'] : '')); ?>
            </div>
        </div>
    <?php
      $sModal = ob_get_contents();
      ob_end_clean();
      MLSetting::gi()->add('aModals', $sModal);
    ?>
<?php } ?>
<?php
    try {
        MLSetting::gi()->get('catSelectorJSInit');
    } catch (Exception $oEx) {
        MLSetting::gi()->set('catSelectorJSInit', true);
        ?>
        <style>
            .ml-wm-pt { font-size: 14px; color: #1f2328; }
            .ml-wm-pt-searchbox { display: flex; align-items: center; gap: 10px; height: 44px; box-sizing: border-box; padding: 0 14px; border: 2px solid #c8102e; border-radius: 6px; background: #fff; }
            .ml-wm-pt-searchbox:focus-within { box-shadow: 0 0 0 3px rgba(200, 16, 46, 0.2); }
            .ml-wm-pt-searchbox svg { flex: none; }
            .ml-wm-pt-searchbox input[type="text"], .ml-wm-pt-searchbox input[type="text"]:focus { flex: 1 1 auto; min-width: 0; height: auto; margin: 0; padding: 0; border: 0 !important; outline: none !important; box-shadow: none !important; background: transparent; font-size: 15px; color: #1f2328; }
            .ml-wm-pt-count { flex: none; font-size: 12px; color: #5a6270; white-space: nowrap; }
            .ml-wm-pt-status { margin: 8px 0 0; font-size: 13px; color: #5a6270; }
            .ml-wm-pt-status:empty, .ml-wm-pt-results:empty { display: none; }
            .ml-wm-pt-results { max-height: 300px; overflow-y: auto; margin-top: 14px; border: 1px solid #d0d5dc; border-radius: 6px; }
            .ml-wm-pt-item { position: relative; display: flex; flex-direction: column; gap: 2px; float: none; padding: 10px 14px; border-top: 1px solid #eceef1; cursor: pointer; }
            .ml-wm-pt-item:first-child { border-top: 0; }
            .ml-wm-pt-item:hover { background: #f6f7f9; }
            .ml-wm-pt-item:has(input:checked) { background: #fdecee; }
            .ml-wm-pt-item:has(input:focus-visible), .ml-wm-pt-chip:has(input:focus-visible) { outline: 2px solid #c8102e; outline-offset: -2px; }
            .ml-wm-pt-item input, .ml-wm-pt-chip input { position: absolute; width: 1px; height: 1px; margin: 0; opacity: 0; }
            .ml-wm-pt-name { font-size: 15px; }
            .ml-wm-pt-path { font-size: 12px; color: #5a6270; }
            .ml-wm-pt-recent { display: flex; flex-direction: column; gap: 8px; margin-top: 20px; }
            .ml-wm-pt-recent-title { font-size: 12px; font-weight: 600; color: #5a6270; text-transform: uppercase; letter-spacing: 0.04em; }
            .ml-wm-pt-chips { display: flex; flex-wrap: wrap; gap: 8px; }
            .ml-wm-pt-chip { position: relative; display: inline-flex; align-items: center; float: none; height: 32px; padding: 0 12px; border: 1px solid #d0d5dc; border-radius: 16px; background: #f6f7f9; font-size: 13px; cursor: pointer; }
            .ml-wm-pt-chip:has(input:checked) { border-color: #c8102e; background: #fdecee; color: #b00e28; }
            .ui-dialog-buttonpane .ml-wm-pt-browse { float: left; margin: 1.1em 0 0 1em; font-size: 13px; color: #b00e28; }

            /* Title bar of this dialog: reload and close as two matching icon buttons. */
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar { display: flex; align-items: center; gap: 4px; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar::before, body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar::after { display: none; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-title { flex: 1 1 auto; float: none; width: auto; margin: 0; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ml-ui-dialog-titlebar-additional { float: none; padding: 0; line-height: 0; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar-close, body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog a#importCategories { position: static; flex: none; box-sizing: border-box; width: 32px; height: 32px; margin: 0; padding: 0; border: 0; border-radius: 6px; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%235a6270' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M6 6l12 12M18 6L6 18'/%3E%3C/svg%3E") center no-repeat; cursor: pointer; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar-close { order: 1; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog a#importCategories { display: block; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%235a6270' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M20 11a8 8 0 0 0-14.3-4.4L4 8.5'/%3E%3Cpath d='M4 4v4.5h4.5'/%3E%3Cpath d='M4 13a8 8 0 0 0 14.3 4.4l1.7-1.9'/%3E%3Cpath d='M20 20v-4.5h-4.5'/%3E%3C/svg%3E"); }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog a#importCategories span { display: none; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar-close:hover, body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog a#importCategories:hover { background-color: #eceef1; }
            body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog .ui-dialog-titlebar-close:focus-visible, body.magna.jqueryui .ui-dialog.ml-wm-pt-dialog a#importCategories:focus-visible { outline: 2px solid #c8102e; outline-offset: 1px; }

            /* The category tree inside this dialog: plain rows instead of the folder sprites. */
            .ml-wm-pt-tree { margin-top: 14px; }
            .ml-wm-pt-tree table.ml-catMatch { font-size: 14px; line-height: 30px; }
            .ml-wm-pt-tree table.ml-catMatch tr:not(:first-child) { display: none; }
            .ml-wm-pt-tree table.ml-catMatch td.ml-catMatch-treeContainer { padding: 0; border: 1px solid #d0d5dc; border-radius: 6px; }
            .ml-wm-pt-tree table.ml-catMatch td ul.ml-js-catMatch-tree { height: 300px; margin: 0; padding: 6px 8px; }
            .ml-wm-pt-tree table.ml-catMatch ul.ml-js-catMatch-branch { margin: 0; padding: 0; list-style: none; }
            .ml-wm-pt-tree table.ml-catMatch li.ml-js-catMatch-element { margin-top: 0 !important; margin-bottom: 0 !important; }
            .ml-wm-pt-tree table.ml-catMatch td div.ml-js-catMatch-nameContainer li.ml-js-catMatch-element { margin-left: 20px; }
            /* A 20px box centred on the label's capitals (5px above the baseline of 14px text); overflow makes its bottom edge the baseline. */
            .ml-wm-pt-tree table.ml-catMatch .ml-js-catMatch-toggle { display: inline-block; position: relative; overflow: hidden; width: 20px; height: 20px; background: none; color: #8a919c; font-size: 0; vertical-align: -5px; }
            .ml-wm-pt-tree .ml-js-catMatch-toggle::before { content: ''; position: absolute; top: 50%; left: 50%; box-sizing: border-box; }
            .ml-wm-pt-tree .ml-js-catMatch-toggle-plus::before, .ml-wm-pt-tree .ml-js-catMatch-toggle-minus::before { width: 7px; height: 7px; margin: -3.5px 0 0 -5px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(-45deg); }
            .ml-wm-pt-tree .ml-js-catMatch-toggle-minus::before { margin: -5px 0 0 -3.5px; transform: rotate(45deg); }
            .ml-wm-pt-tree .ml-js-catMatch-toggle-leaf::before { width: 12px; height: 12px; margin: -6px 0 0 -6px; border: 2px solid #8a919c; border-radius: 50%; }
            .ml-wm-pt-tree label:has(input:checked) .ml-js-catMatch-toggle-leaf::before { border-color: #c8102e; background: #c8102e; box-shadow: inset 0 0 0 2px #fff; }
            .ml-wm-pt-tree table.ml-catMatch a.ml-catMatch-name, .ml-wm-pt-tree table.ml-catMatch label.ml-catMatch-name { color: #1f2328 !important; }
            .ml-wm-pt-tree table.ml-catMatch a.ml-catMatch-name:hover { color: #b00e28 !important; }
            .ml-wm-pt-tree table.ml-catMatch label.ml-catMatch-name { display: block; border-radius: 4px; }
            .ml-wm-pt-tree table.ml-catMatch label.ml-catMatch-name:hover { background: #f6f7f9; }
            .ml-wm-pt-tree table.ml-catMatch label.ml-catMatch-name:has(input:checked) { background: #fdecee; color: #b00e28 !important; }
        </style>
        <script type="text/javascript">/*<![CDATA[*/
            (function($) {
                function escapeSelector(s){
                    return s.replace( /(:|\.|\[|\])/g, "\\$1" );
                }
                var oSearchTexts = <?php echo json_encode(array(
                    'hint' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_HINT'),
                    'count' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_COUNT'),
                    'more' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_MORE'),
                    'none' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_SEARCH_NONE'),
                    'use' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_USE'),
                    'ok' => MLI18n::gi()->get('ML_BUTTON_LABEL_OK'),
                    'choose' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_CHOOSE_OTHER'),
                    'browse' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_BROWSE'),
                    'hide' => MLI18n::gi()->get('ML_WALMART_PRODUCT_TYPE_BROWSE_HIDE'),
                )); ?>;
                var iSearchLimit = <?php MLFilesystem::gi()->loadClass('Walmart_Model_Table_Walmart_CategoriesMarketplace'); echo (int)ML_Walmart_Model_Table_Walmart_CategoriesMarketplace::SEARCH_LIMIT; ?>;
                var iRecentLimit = 5;
                var iSearchTimer = null;
                /* One selectable product type: a label around a visually hidden radio. */
                function productTypeOption(sClass, sId, sPath, sName) {
                    return jqml('<label></label>').addClass(sClass).append(
                        jqml('<input type="radio" name="selectedCat"/>').val(sId).attr({'title': (sPath ? sPath + ' > ' : '') + sName, 'data-name': sName})
                    );
                }
                function appendHighlighted(eTarget, sText, sTerm) {
                    var iPos = sText.toLowerCase().indexOf(sTerm.toLowerCase());
                    if (iPos < 0) {
                        eTarget.text(sText);
                        return;
                    }
                    eTarget.append(document.createTextNode(sText.substring(0, iPos)))
                        .append(jqml('<strong></strong>').text(sText.substring(iPos, iPos + sTerm.length)))
                        .append(document.createTextNode(sText.substring(iPos + sTerm.length)));
                }
                /* The OK button names the chosen product type and stays disabled without one. */
                function updateUseButton(eDialog) {
                    var eRadio = eDialog.find('.ml-modal input[name=selectedCat]:checked').first();
                    var sName = eRadio.attr('data-name') || String(eRadio.attr('title') || '').split(' > ').pop();
                    eDialog.find('.ui-dialog-buttonpane .mlbtnok')
                        .prop('disabled', eRadio.length === 0)
                        .toggleClass('ui-state-disabled', eRadio.length === 0)
                        .text(eRadio.length === 0 ? oSearchTexts.ok : oSearchTexts.use.replace('{#name#}', sName));
                }
                function searchProductTypes(eBox, sTerm) {
                    var eResults = eBox.find('.ml-js-wm-ptsearch-results');
                    var eStatus = eBox.find('.ml-js-wm-ptsearch-status');
                    var eCount = eBox.find('.ml-js-wm-ptsearch-count');
                    sTerm = String(sTerm).trim();
                    eBox.data('term', sTerm);
                    if (sTerm.length < 2) {
                        eResults.empty();
                        eCount.text('');
                        eStatus.text(sTerm.length === 0 ? '' : oSearchTexts.hint);
                        updateUseButton(eBox.closest('.ui-dialog'));
                        return;
                    }
                    var oData = {};
                    oData[eBox.data('param')] = sTerm;
                    jqml.ajax({
                        'method': 'get',
                        'url': eBox.data('url'),
                        'data': oData,
                        'global': false,
                        'success': function (data) {
                            if (eBox.data('term') !== sTerm) {
                                return; /* an answer to an older term */
                            }
                            var aResults = [];
                            try {
                                aResults = (typeof data === 'string' ? JSON.parse(data) : data).results || [];
                            } catch (e) {
                                aResults = [];
                            }
                            eResults.empty();
                            jqml.each(aResults, function (i, oType) {
                                var eName = jqml('<span class="ml-wm-pt-name"></span>');
                                appendHighlighted(eName, oType.name, sTerm);
                                eResults.append(
                                    productTypeOption('ml-wm-pt-item', oType.id, oType.path, oType.name)
                                        .append(eName)
                                        .append(jqml('<span class="ml-wm-pt-path"></span>').text(oType.path))
                                );
                            });
                            eCount.text(oSearchTexts.count.replace('{#count#}', aResults.length >= iSearchLimit ? iSearchLimit + '+' : aResults.length));
                            eStatus.text(aResults.length === 0 ? oSearchTexts.none : (aResults.length >= iSearchLimit ? oSearchTexts.more.replace('{#count#}', iSearchLimit) : ''));
                            updateUseButton(eBox.closest('.ui-dialog'));
                        }
                    });
                }
                jqml(document).on('input', '.ml-js-wm-ptsearch-input', function () {
                    var eInput = jqml(this);
                    clearTimeout(iSearchTimer);
                    iSearchTimer = setTimeout(function () {
                        searchProductTypes(eInput.closest('.ml-js-wm-ptsearch'), eInput.val());
                    }, 250);
                });
                jqml(document).on('click', '.ui-dialog-buttonpane .ml-js-wm-ptsearch-browse', function () {
                    var eTree = jqml(this).closest('.ui-dialog').find('.ml-js-wm-pttree');
                    eTree.toggle();
                    jqml(this).text(eTree.is(':visible') ? oSearchTexts.hide : oSearchTexts.browse);
                    return false;
                });
                /* Results, recently used and tree are separate radio groups: keep one choice per dialog. */
                jqml(document).on('change', '.ml-modal input[name=selectedCat]', function () {
                    var eModal = jqml(this).closest('.ml-modal');
                    eModal.find('input[name=selectedCat]').not(this).prop('checked', false);
                    if (jqml(this).closest('.ml-js-catMatch-tree').length === 0) {
                        /* the shared tree script marks its own choice with inline styles */
                        eModal.find('.ml-js-catMatch-tree').find('label, a').css('fontWeight', '');
                        eModal.find('.ml-js-catMatch-toggle-tick').removeClass('ml-js-catMatch-toggle-tick');
                    }
                    updateUseButton(eModal.closest('.ui-dialog'));
                });
                /* The dropdown's last entry is no product type: it opens the dialog. */
                var sChooseValue = 'ml-choose-product-type';
                function openProductTypeDialog(eSelect, eModal) {
                        eModal.jDialog({
                            width : Math.min(720, jqml(window).width() - 40),
                            buttons: [
                                {
                                    "text": '<?php echo MLI18n::gi()->get('ML_BUTTON_LABEL_ABORT'); ?>',
                                    "class": 'mlbtnreset',
                                    "click": function () {
                                        jqml(this).dialog("close");
                                    }
                                }, {
                                    "text": "<?php echo MLI18n::gi()->get('ML_BUTTON_LABEL_OK'); ?>",
                                    "class": 'mlbtnok',
                                    "click": function () {
                                        var eRadio = eModal.find("input[type=radio]:checked");
                                        if (eSelect.find("option[value=" + escapeSelector(eRadio.val()) + "]").length == 0) {
                                            eSelect.find('option').last().before(jqml('<option></option>').val(eRadio.val()).text(eRadio.attr("title")));
                                        }
                                        eSelect.data('ml-prev', eRadio.val());
                                        eSelect.val(eRadio.val()).change();
                                        jqml(this).dialog("close");
                                    }
                                }
                            ]
                        });
                        eModal.parents('.ui-dialog').find('.ui-dialog-titlebar').append(eModal.find('.ml-js-ui-dialog-titlebar-additional').addClass('ml-ui-dialog-titlebar-additional'));
                        var eDialog = eModal.closest('.ui-dialog').addClass('ml-wm-pt-dialog');
                        var ePane = eDialog.find('.ui-dialog-buttonpane');
                        ePane.find('.ml-js-wm-ptsearch-browse').remove();
                        ePane.prepend(eModal.find('.ml-js-wm-ptsearch-browse').first().clone().show());
                        /* Recently used: the product types the dropdown already offers. */
                        var eChips = eModal.find('.ml-js-wm-pt-chips').empty();
                        eSelect.find('option').each(function () {
                            var sId = jqml(this).val(), sPath = String(jqml(this).text()).trim();
                            if (!sId || sId === 'none' || sId === sChooseValue || eChips.children().length >= iRecentLimit) {
                                return;
                            }
                            var aPath = sPath.split(' > ');
                            var sName = aPath.pop();
                            eChips.append(productTypeOption('ml-wm-pt-chip', sId, aPath.join(' > '), sName).append(document.createTextNode(sName)));
                        });
                        eModal.find('.ml-js-wm-pt-recent').toggle(eChips.children().length > 0);
                        /* The full tree shows only on request, also when the dialog is opened again. */
                        eModal.find('.ml-js-wm-pttree').hide();
                        updateUseButton(eDialog);
                        eModal.find('.ml-js-wm-ptsearch-input').trigger('focus');
                }
                /* Capturing: the form's own change handlers must never see the entry as a product type. */
                document.addEventListener('change', function (oEvent) {
                    var eSelect = jqml(oEvent.target).filter('.ml-js-wm-pt-field select');
                    if (eSelect.length === 0) {
                        return;
                    }
                    if (eSelect.val() !== sChooseValue) {
                        eSelect.data('ml-prev', eSelect.val());
                        return;
                    }
                    oEvent.stopImmediatePropagation();
                    eSelect.val(eSelect.data('ml-prev'));
                    openProductTypeDialog(eSelect, jqml(eSelect.closest('.ml-js-wm-pt-field').attr('data-ml-catselector')));
                }, true);
                jqml(document).ready(function() {
                    jqml('.ml-js-wm-pt-field select').each(function () {
                        var eSelect = jqml(this);
                        eSelect.data('ml-prev', eSelect.val());
                        eSelect.append(jqml('<option></option>').val(sChooseValue).text(oSearchTexts.choose));
                    });
                    /* The reload icon pages through do=ImportCategories with a progress */
                    /* bar; without this handler only the first 500 rows would land. */
                    jqml('#importCategories').click(function(){
                        var currentA = jqml(this);
                        currentA.magnalisterRecursiveAjax({
                            sOffset:'<?php echo MLHttp::gi()->parseFormFieldName('offset') ?>',
                            sAddParam:'<?php echo MLHttp::gi()->parseFormFieldName('ajax') ?>=true',
                            oI18n:{
                                sProcess    : '<?php echo $this->__s('ML_STATUS_FILTER_SYNC_CONTENT',array('\'')) ?>',
                                sError      : '<?php echo $this->__s('ML_ERROR_LABEL',array('\'')) ?>',
                                sSuccess    : '<?php echo $this->__s('ML_WALMART_IMPORT_CATEGORIES_SUCCESS',array('\'')) ?>'
                            },
                            onFinalize: function(){
                                window.location=window.location;/* reload without post */
                            },
                            blDebug: <?php echo MLSetting::gi()->get('blDebug') ? 'true' : 'false' ?>,
                            sDebugLoopParam: "<?php echo MLHttp::gi()->parseFormFieldName('saveSelection') ?>=true"
                        });
                        return false;
                    });
                });
            })(jqml);
        /*]]>*/</script>
<?php } ?>