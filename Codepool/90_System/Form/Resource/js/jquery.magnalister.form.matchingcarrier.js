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

/*
 * Shows the shop-side control that the selected match mode uses.
 *
 * Exact mode compares the shop shipping method ID, so it keeps the <select>. The partial modes
 * compare the method NAME, so the merchant types a fragment instead. The fallback mode needs no
 * shop-side value at all.
 *
 * Both controls are always rendered and always submitted, under different names, so this script
 * only ever controls visibility -- a broken or blocked script cannot corrupt a saved mapping.
 *
 * The handler is delegated on .magnalisterForm so rows added later through the duplicate widget
 * are covered too: jquery.magnalister.form.ajax.js fires change on every input of a freshly
 * inserted row.
 */
(function ($) {
    jqml(document).ready(function () {
        jqml('.magnalisterForm').on('change', '.ml-carriermatch select.ml-carriermatch-mode', function () {
            var sMode = jqml(this).val();
            var eRow = jqml(this).parents('.ml-carriermatch');
            eRow.find('.ml-carriermatch-exact').toggle(sMode === 'exact');
            eRow.find('.ml-carriermatch-pattern').toggle(sMode === 'startswith' || sMode === 'contains');
        });

        jqml('.magnalisterForm .ml-carriermatch select.ml-carriermatch-mode').trigger('change');
    });
})(jqml);
