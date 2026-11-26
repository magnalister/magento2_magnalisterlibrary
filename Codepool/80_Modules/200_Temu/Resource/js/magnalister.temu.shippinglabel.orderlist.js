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

(function($) {
    jqml(document).ready(function() {
        var tooltipText = window.mlTemuShippingLabelTooltip || 'Please select at least one order first.';

        function updateButtonState() {
            var checkedCount = $('input.js-mlFilter-activeRowCheckBox[type="checkbox"]:checked').length;
            var actionButton = $('.ml-container-action a.mlbtn-red.action');

            var tabLinks = $('a[href*="shippinglabel_upload_form"]:not(.mlbtn), ' +
                           'a[href*="shippinglabel_upload_shippingmethod"]:not(.mlbtn), ' +
                           'a[href*="shippinglabel_upload_summary"]:not(.mlbtn)');

            if (tabLinks.length === 0) {
                tabLinks = $('li a[href*="shippinglabel_upload"]').not('.mlbtn');
            }

            if (checkedCount > 0) {
                actionButton.removeClass('inactive');
                actionButton.css('pointer-events', 'auto');
                actionButton.css('cursor', '');

                tabLinks.each(function() {
                    var $link = $(this);
                    var originalTitle = $link.data('original-title');
                    if (originalTitle !== undefined) {
                        $link.attr('title', originalTitle);
                        $link.removeData('original-title');
                    }
                    $link.css('pointer-events', 'auto');
                    $link.removeAttr('style');
                });
            } else {
                if (!actionButton.hasClass('inactive')) {
                    actionButton.addClass('inactive');
                }
                actionButton.css('pointer-events', 'auto');
                actionButton.css('cursor', 'not-allowed');

                tabLinks.each(function() {
                    var $link = $(this);
                    if ($link.data('original-title') === undefined) {
                        $link.data('original-title', $link.attr('title') || '');
                    }
                    $link.attr('title', tooltipText);
                    $link.css('pointer-events', 'auto');
                    $link.css('cursor', 'not-allowed');
                });
            }
        }

        $(document).on('click', '.ml-container-action a.mlbtn-red.action.inactive', function(e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        });

        $(document).on('click', 'a[href*="shippinglabel_upload_form"], a[href*="shippinglabel_upload_shippingmethod"], a[href*="shippinglabel_upload_summary"]', function(e) {
            var checkedCount = $('input.js-mlFilter-activeRowCheckBox[type="checkbox"]:checked').length;

            if (checkedCount === 0 && !$(this).hasClass('mlbtn')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });

        $(document).on('change', 'input.js-mlFilter-activeRowCheckBox[type="checkbox"]', function() {
            updateButtonState();
        });

        $(document).on('mouseenter', 'li.inactive a, li.tab a', function() {
            var $link = $(this);
            var href = $link.attr('href') || '';

            if (href.indexOf('shippinglabel_upload_form') > -1 ||
                href.indexOf('shippinglabel_upload_shippingmethod') > -1 ||
                href.indexOf('shippinglabel_upload_summary') > -1) {

                var checkedCount = $('input.js-mlFilter-activeRowCheckBox[type="checkbox"]:checked').length;

                if (checkedCount === 0) {
                    if ($link.data('original-title') === undefined) {
                        $link.data('original-title', $link.attr('title') || '');
                    }
                    $link.attr('title', tooltipText);
                }
            }
        });

        updateButtonState();
    });
})(jqml);
