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

/**
 * Client side of the "separatorinput" form type.
 *
 * Mirrors ML_Modul_Helper_String::splitBySeparator() so the preview shows exactly what the
 * backend will do. Keep the two in sync: the escape handling and the empty-separator fallback
 * are the parts that actually differ between naive implementations.
 */
(function ($) {
    'use strict';

    var DEFAULT_SEPARATOR = ',';

    /**
     * Turns the stored separator into the characters it stands for.
     * Only "\n" and "\t" are escapes; everything else — spaces included — is literal.
     *
     * @param {string} separator
     * @returns {string}
     */
    function decodeSeparator(separator) {
        if (typeof separator !== 'string') {
            return '';
        }

        return separator.replace(/\\n/g, '\n').replace(/\\t/g, '\t');
    }

    /**
     * @param {string} text
     * @param {string} separator
     * @returns {Array<string>}
     */
    function splitBySeparator(text, separator) {
        var decoded = decodeSeparator(separator);
        if (decoded === '') {
            decoded = DEFAULT_SEPARATOR;
        }

        return String(text === null || typeof text === 'undefined' ? '' : text)
            .split(decoded)
            .map(function (part) {
                return part.replace(/^\s+|\s+$/g, '');
            });
    }

    /*
     * Box and text metrics the backdrop has to share with the input for the whitespace blocks to
     * line up. Copied from the live computed style so the widget survives any shop back end theme.
     */
    var MIRRORED_STYLES = [
        'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'letterSpacing', 'lineHeight',
        'textIndent', 'textAlign',
        'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
        'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth'
    ];

    /**
     * Whitespace characters that need a coloured block, mapped to their class. Written as
     * escapes on purpose: a space, a non-breaking space and a narrow non-breaking space are
     * impossible to tell apart in source.
     */
    var WHITESPACE_CLASSES = {
        '\u0020': 'ml-separatorinput__ws',
        '\u00A0': 'ml-separatorinput__ws ml-separatorinput__ws--nbsp',
        '\u202F': 'ml-separatorinput__ws ml-separatorinput__ws--nbsp'
    };

    /**
     * @param {string} text
     * @returns {string}
     */
    function escapeHtml(text) {
        return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    /**
     * Mirrors the PHP $fHighlight closure in the widget template: every whitespace character
     * becomes a coloured span, everything else stays plain text.
     *
     * @param {string} value
     * @returns {string} HTML
     */
    function renderHighlights(value) {
        var html = '';
        var index;
        var character;

        for (index = 0; index < value.length; index++) {
            character = value.charAt(index);
            html += WHITESPACE_CLASSES[character]
                ? '<span class="' + WHITESPACE_CLASSES[character] + '">' + character + '</span>'
                : escapeHtml(character);
        }

        return html;
    }

    /**
     * Repaints the whitespace blocks behind the text field and keeps the backdrop aligned with
     * the input.
     *
     * @param {jQuery} container
     */
    function refreshBackdrop(container) {
        var input = container.find('.ml-separatorinput__input');
        var backdrop = container.find('.ml-separatorinput__backdrop');

        if (!input.length || !backdrop.length) {
            return;
        }

        var computed = window.getComputedStyle(input.get(0));
        $.each(MIRRORED_STYLES, function (index, property) {
            backdrop.css(property, computed[property]);
        });

        // The inner element carries the text; the backdrop itself centres it (see the CSS).
        var text = backdrop.find('.ml-separatorinput__backdrop-text');
        if (!text.length) {
            text = $('<span class="ml-separatorinput__backdrop-text"></span>').appendTo(backdrop);
        }
        text.html(renderHighlights(String(input.val())));
    }

    /**
     * Redraws the preview list of one widget instance.
     *
     * @param {jQuery} container
     */
    function refreshPreview(container) {
        var sample = container.data('sample');
        var limit = parseInt(container.data('preview-limit'), 10) || 5;
        var separator = container.find('.ml-separatorinput__input').val();
        var list = container.find('.ml-separatorinput__preview-list');
        var parts = splitBySeparator(sample, separator).slice(0, limit);

        list.empty();
        $.each(parts, function (index, part) {
            var item = $('<li></li>');
            if (part === '') {
                item.addClass('ml-separatorinput__preview-empty').html('&mdash;');
            } else {
                item.text(part);
            }
            list.append(item);
        });
    }

    $(document).ready(function () {
        $('.magnalisterForm').on('click', '.ml-separatorinput__chip', function (event) {
            event.preventDefault();
            var chip = $(this);
            var container = chip.closest('[data-ml-separatorinput]');

            container.find('.ml-separatorinput__input').val(chip.attr('data-value')).trigger('change');
            refreshBackdrop(container);
            refreshPreview(container);
        });

        $('.magnalisterForm').on('keyup input change', '.ml-separatorinput__input', function () {
            var container = $(this).closest('[data-ml-separatorinput]');
            refreshBackdrop(container);
            refreshPreview(container);
        });

        // The input scrolls horizontally once the value is longer than the field.
        $('.magnalisterForm').on('scroll', '.ml-separatorinput__input', function () {
            $(this).closest('[data-ml-separatorinput]')
                .find('.ml-separatorinput__backdrop')
                .scrollLeft($(this).scrollLeft());
        });

        $('.magnalisterForm [data-ml-separatorinput]').each(function () {
            refreshBackdrop($(this));
            refreshPreview($(this));
        });
    });
})(jqml);
