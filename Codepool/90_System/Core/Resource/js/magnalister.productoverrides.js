/*
 * Shows the overrides of price, title and description that the API holds for a product on this
 * marketplace, after the page has rendered: in the product lists ([data-ml-override-sku] cells), the
 * inventory (rows with data-ml-override-sku, columns marked in the head), where the merchant sets,
 * changes and removes a price override, and the prepare form ([data-ml-override-form]), where a title
 * or description override replaces its field row read-only and can only be removed.
 * Values from the API are only ever set as text.
 */
(function ($) {
    'use strict';

    var config = null;

    function text(key, values) {
        var out = (config.texts && config.texts[key]) ? String(config.texts[key]) : key;
        $.each(values || {}, function (name, value) {
            out = out.split('{#' + name + '#}').join(value);
        });
        return out;
    }

    function fieldName(key) {
        return config.field.split('__').join(key);
    }

    function formatPrice(value) {
        var number = Number(value);
        if (!isFinite(number)) {
            return String(value);
        }
        try {
            if (config.currency) {
                return new Intl.NumberFormat(config.lang || undefined, {style: 'currency', currency: config.currency}).format(number);
            }
        } catch (e) {
            // an unknown currency code: the number alone
        }
        return number.toFixed(2);
    }

    /** A price as the merchant types it: two decimals, a comma where the language writes one. */
    function priceForInput(value) {
        var number = Number(value);
        if (!isFinite(number)) {
            return String(value);
        }
        var shown = number.toFixed(2);
        return /^(de|fr|es|it|nl|pt|pl|cs)/.test(config.lang) ? shown.replace('.', ',') : shown;
    }

    function post(method, data, done) {
        var body = $.extend({}, config.post);
        body[fieldName('method')] = method;
        $.each(data, function (key, value) {
            body[fieldName(key)] = value;
        });
        $.ajax({url: config.url, type: 'POST', dataType: 'json', data: body, mlProductOverride: true})
            .done(function (answer) { done(answer && answer.success ? answer : null); })
            .fail(function () { done(null); });
    }

    /** The value to show for a field of an override, or null when that field is not overridden. */
    function shownValue(override, field) {
        if (!override || override[field] === null || override[field] === undefined) {
            return null;
        }
        return field === 'price' ? formatPrice(override[field]) : String(override[field]);
    }

    /** "19.11.2026, 16:02" in the language of the page, or '' when the API sent no date. */
    function formatDate(value) {
        var date = value ? new Date(String(value).replace(' ', 'T')) : null;
        if (!date || isNaN(date.getTime())) {
            return '';
        }
        try {
            return new Intl.DateTimeFormat(config.lang || undefined, {dateStyle: 'medium', timeStyle: 'short'}).format(date);
        } catch (e) {
            return date.toLocaleString();
        }
    }

    /** "set by magnaMCP · 19.11.2026, 16:02" */
    function origin(override) {
        var date = formatDate(override.dateUpdated);
        return text('BySource_' + override.source) + (date ? ' · ' + date : '');
    }

    /** A button that looks like a link, as the plugin's secondary actions do. */
    function linkButton(label) {
        return $('<button type="button" class="ml-override-link"></button>').text(label);
    }

    function warningIcon() {
        return $('<svg class="ml-override-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#e31a1c" stroke-width="2" aria-hidden="true">'
            + '<path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18v.5"/></svg>');
    }

    /** Back to the regular value, as the page rendered it. */
    function reset(cell) {
        cell.find('.ml-override-new, .ml-override-edit, .ml-override-editor').remove();
        cell.find('.ml-override-old').each(function () {
            $(this).replaceWith($(this).contents());
        });
        cell.find('.ml-override-part').contents().unwrap();
        cell.removeClass('ml-override-has');
        cell[0].normalize();
    }

    /**
     * Inventory price cells read "shop price / marketplace price". The override takes the place of the shop
     * price, which is what magnalister would send; the marketplace price stays as the marketplace last reported
     * it, so an override that was not sent yet or not accepted stays visible. Wraps the shop price part, or
     * returns null when the cell has no such separator.
     */
    function shopPricePart(cell) {
        var nodes = cell.contents().toArray();
        for (var i = 0; i < nodes.length; i++) {
            var at = nodes[i].nodeType === 3 ? nodes[i].nodeValue.indexOf(' / ') : -1;
            if (at >= 0) {
                nodes[i].splitText(at);
                var before = nodes.slice(0, i + 1);
                return $('<span class="ml-override-part"></span>').insertBefore(before[0]).append(before);
            }
        }
        return null;
    }

    function infoIcon() {
        return $('<svg class="ml-override-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#727273" stroke-width="2" aria-hidden="true">'
            + '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/></svg>');
    }

    var popCount = 0;

    /**
     * Only the override in a list cell: dot, value, the word "overridden" and an info icon. The regular value,
     * who set it and a changed shop price (with keep and cancel) appear when the icon is hovered or focused.
     * No strike-through: marketplaces show their own struck-through strike price.
     */
    function showInCell(cell, override, field, editable, sku) {
        cell.removeClass('ml-override-loading');
        var value = shownValue(override, field);
        if (cell.hasClass('ml-override-has')) {
            return;
        }
        if (value === null) {
            if (editable) {
                var part = shopPricePart(cell);
                if (part) {
                    cell.addClass('ml-override-has');
                    part.append(' ', editButton(cell, sku, null));
                }
            }
            return;
        }
        var target = (field === 'price' && cell.is('td') && shopPricePart(cell)) || cell;
        cell.addClass('ml-override-has');
        target.wrapInner('<span class="ml-override-old"></span>');
        var old = target.children('.ml-override-old').hide();
        var regular = old.text().replace(/\s*\(/g, ' (').replace(/\s+/g, ' ').trim();
        if (field === 'price' && !/\d/.test(regular)) {
            // no price in the cell ("please prepare first"): the price magnalister last calculated, if the API has one
            regular = override.shopPriceNow !== null && override.shopPriceNow !== undefined ? formatPrice(override.shopPriceNow) : '';
        }
        var id = 'ml-override-pop-' + (++popCount);
        var pop = $('<span class="ml-override-pop" role="tooltip"></span>').attr('id', id);
        if (regular !== '') {
            pop.append($('<span class="ml-override-pop-line ml-override-pop-strong"></span>').text(text('Regular', {value: regular})));
        }
        pop.append($('<span class="ml-override-pop-line"></span>').text(text('Tooltip', {source: origin(override)})));
        var changed = field === 'price' && override.shopPriceChanged;
        if (changed) {
            pop.append(shopPriceHint(sku, override, editable, function () { load(); }));
        }
        if (editable) {
            pop.append(priceActions(cell, sku, override));
        }
        var button = $('<button type="button" class="ml-override-info-button"></button>')
            .attr({'aria-label': text('Details'), 'aria-describedby': id})
            .append(changed ? warningIcon() : infoIcon());
        target.prepend($('<span class="ml-override-new"></span>').append(
            $('<span class="ml-override-value"></span>').text(value),
            $('<span class="ml-override-tag"></span>').text(text('Tag')),
            $('<span class="ml-override-info"></span>').append(button, pop)
        ));
    }

    /**
     * The regular price changed since the override was set: "Shop price X -> Y", with "Keep" in the inventory,
     * the only place a price override is changed (remove is beside change there).
     */
    function shopPriceHint(sku, override, editable, after) {
        var values = {from: formatPrice(override.shopPrice), to: formatPrice(override.shopPriceNow)};
        var hint = $('<span class="ml-override-hint"></span>').append(warningIcon(),
            $('<span></span>').text(text('ShopPriceChangedShort', values)));
        if (editable) {
            hint.append(' ', linkButton(text('KeepShort')).on('click', function () {
                hint.find('button').prop('disabled', true);
                post('SaveProductOverride', {sku: sku, act: 'keep'}, function () { after(); });
            }));
        }
        return hint;
    }

    function pencilIcon() {
        return $('<svg class="ml-override-icon" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#727273" stroke-width="2" aria-hidden="true">'
            + '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/></svg>');
    }

    /** Inventory, no price override yet: a small pencil after the shop price that opens the editor. */
    function editButton(cell, sku, override) {
        return $('<button type="button" class="ml-override-edit"></button>')
            .attr({'aria-label': text('Edit', {sku: sku}), title: text('Edit', {sku: sku})})
            .append(pencilIcon())
            .on('click', function () { openEditor(cell, sku, override); });
    }

    /** Inventory, with a price override: change or remove it, in the popover. */
    function priceActions(cell, sku, override) {
        var line = $('<span class="ml-override-pop-line ml-override-pop-actions"></span>');
        line.append(linkButton(text('Change')).on('click', function () { openEditor(cell, sku, override); }), ' · ',
            linkButton(text('CancelShort')).on('click', function () {
                line.find('button').prop('disabled', true);
                post('SaveProductOverride', {sku: sku, act: 'cancel', fields: ['price']}, function () { load(); });
            }));
        return line;
    }

    /**
     * The price editor in place of the shop price: the price as the merchant types it, save and cancel.
     * A price the merchant sets has the source "merchant"; the API does not check it against the price floor.
     */
    function openEditor(cell, sku, override) {
        reset(cell);
        var part = shopPricePart(cell);
        if (!part) {
            return;
        }
        cell.addClass('ml-override-has ml-override-editing');
        part.wrapInner('<span class="ml-override-old"></span>');
        var old = part.children('.ml-override-old').hide();
        var start = override && override.price !== null && override.price !== undefined ? override.price
            : (old.text().match(/\d[\d.,]*/) || [''])[0];
        var input = $('<input type="text" inputmode="decimal" class="ml-override-input">')
            .attr('aria-label', text('NewPrice', {sku: sku}))
            .val(typeof start === 'number' ? priceForInput(start) : start);
        var message = $('<span class="ml-override-message" role="status"></span>');
        var save = $('<button type="button" class="mlbtn action ml-override-save"></button>').text(text('SaveShort'));
        var close = function () {
            cell.removeClass('ml-override-editing');
            reset(cell);
            load();
        };
        save.on('click', function () {
            var value = String(input.val()).trim();
            if (value === '') {
                input.trigger('focus');
                return;
            }
            editor.find('button, input').prop('disabled', true);
            post('SaveProductOverride', {sku: sku, act: 'save', price: value}, function (answer) {
                var status = answer && answer.result ? answer.result.price : null;
                if (!answer || /^(rejected|not supported)/.test(String(status))) {
                    editor.find('button, input').prop('disabled', false);
                    message.text(text('Failed', {reason: status ? String(status) : '–'}));
                    return;
                }
                close();
            });
        });
        input.on('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                save.trigger('click');
            } else if (event.key === 'Escape') {
                close();
            }
        });
        var editor = $('<span class="ml-override-editor"></span>').append(input, ' ', save, ' ',
            linkButton(text('Abort')).on('click', close), message);
        part.prepend(editor);
        input.trigger('focus').trigger('select');
    }

    /** The prepare form's field row of a title or description: ids end in _field_<name> (Title, ItemTitle, Description). */
    function formRow(form, field) {
        var names = field === 'title' ? ['title', 'itemtitle'] : ['description'];
        var found = $();
        $.each(names, function (i, name) {
            found = found.add(form.find('tr.js-field').filter(function () {
                return $(this).find('[id$="_field_' + name + '"]').length > 0;
            }));
        });
        return found.first();
    }

    /** Text of an HTML description, without running or loading anything of it. */
    function plainText(value) {
        var doc = new DOMParser().parseFromString(String(value), 'text/html');
        $(doc.body).find('script, style, template').remove();
        $(doc.body).find('br').replaceWith('\n');
        $(doc.body).find('p, div, li, h1, h2, h3, h4, h5, h6').append('\n');
        return (doc.body.textContent || '').replace(/\n{3,}/g, '\n\n').trim();
    }

    /**
     * A title or description override in its own field row of the prepare form: where the form shows that
     * field, an override of any SKU the product is sent with replaces it read-only, with the "take from shop"
     * checkbox unchecked, a note and a remove control. The field itself stays in the form, hidden and
     * unchanged, so saving the preparation does not touch it. No field, no override shown.
     */
    function renderFormRows(holder, overrides) {
        var skus = [];
        try {
            skus = JSON.parse(holder.attr('data-ml-override-form')) || [];
        } catch (e) {
            skus = [];
        }
        var form = holder.closest('form').length ? holder.closest('form') : holder.parent();
        $.each(['title', 'description'], function (i, field) {
            var row = formRow(form, field);
            if (!row.length) {
                return;
            }
            var input = row.children('td.input').first();
            input.children('.ml-override-field').remove();
            input.children('.ml-override-hidden').removeClass('ml-override-hidden').show();
            var having = $.grep(skus, function (sku) { return shownValue(overrides[sku], field) !== null; });
            if (!having.length) {
                return;
            }
            // the same text for every SKU is the usual case; different texts each name their SKUs
            var texts = [];
            $.each(having, function (k, sku) {
                var found = $.grep(texts, function (entry) { return entry.value === overrides[sku][field]; })[0];
                if (found) {
                    found.skus.push(sku);
                } else {
                    texts.push({value: overrides[sku][field], skus: [sku]});
                }
            });
            var box = $('<div class="ml-override-field"></div>');
            var checkbox = row.find('input.optional[type="checkbox"]').first();
            if (checkbox.length) {
                var label = row.find('label[for="' + checkbox.attr('id') + '"]').first().text().trim();
                box.append($('<label class="ml-override-check"></label>').append(
                    $('<input type="checkbox" disabled>'), $('<span></span>').text(label)));
            }
            $.each(texts, function (k, entry) {
                var shown = field === 'description' ? plainText(entry.value) : String(entry.value);
                box.append($('<div class="ml-override-text"></div>')
                    .addClass(field === 'description' ? 'ml-override-text-long' : '')
                    .text(texts.length > 1 ? entry.skus.join(', ') + ': ' + shown : shown));
            });
            var remove = linkButton(text('CancelField')).on('click', function () {
                box.find('button').prop('disabled', true);
                post('SaveProductOverride', {skus: having, act: 'cancel', fields: [field]}, function () { load(); });
            });
            box.append($('<div class="ml-override-field-note"></div>').append(
                $('<span class="ml-override-dot" aria-hidden="true"></span>'),
                $('<span></span>').text(text('FromApi', {source: origin(overrides[having[0]])})), ' ', remove));
            input.children().addClass('ml-override-hidden').hide();
            input.append(box);
        });
    }

    /** Marked cells of the page: product list cells and the inventory columns marked in the head. */
    function cells() {
        var found = [];
        $('[data-ml-override-field][data-ml-override-sku]').each(function () {
            found.push({cell: $(this), sku: $(this).attr('data-ml-override-sku'), field: $(this).attr('data-ml-override-field'), editable: false});
        });
        $('table').has('thead [data-ml-override-field]').each(function () {
            var table = $(this);
            table.find('thead tr').first().children().each(function (index) {
                var field = $(this).attr('data-ml-override-field');
                if (!field) {
                    return;
                }
                table.find('tbody tr[data-ml-override-sku]').each(function () {
                    var cell = $(this).children().eq(index);
                    if (cell.length) {
                        // the inventory: the only place a price override is set, changed or removed
                        found.push({cell: cell, sku: $(this).attr('data-ml-override-sku'), field: field, editable: field === 'price'});
                    }
                });
            });
        });
        return found;
    }

    function load(after) {
        var marked = cells();
        var forms = $('[data-ml-override-form]');
        var skus = {};
        $.each(marked, function (i, item) { skus[item.sku] = true; });
        forms.each(function () {
            try {
                $.each(JSON.parse($(this).attr('data-ml-override-form')) || [], function (i, sku) { skus[sku] = true; });
            } catch (e) {
                // no SKUs
            }
        });
        var list = Object.keys(skus);
        if (!list.length) {
            return;
        }
        marked = $.grep(marked, function (item) { return !item.cell.hasClass('ml-override-editing'); });
        $.each(marked, function (i, item) {
            if (!item.cell.hasClass('ml-override-has')) {
                item.cell.addClass('ml-override-loading');
            }
        });
        post('ProductOverrides', {skus: list}, function (answer) {
            var overrides = answer && answer.overrides ? answer.overrides : {};
            $.each(marked, function (i, item) {
                if (item.cell.hasClass('ml-override-editing')) {
                    return;
                }
                reset(item.cell);
                showInCell(item.cell, overrides[item.sku], item.field, item.editable, item.sku);
            });
            forms.each(function () { renderFormRows($(this), overrides); });
            if (after) {
                after();
            }
        });
    }

    $(function () {
        var element = $('#ml-override-config');
        if (!element.length) {
            return;
        }
        try {
            config = {
                url: element.attr('data-url'),
                post: JSON.parse(element.attr('data-post') || '{}'),
                field: element.attr('data-field') || '__',
                currency: element.attr('data-currency') || '',
                lang: element.attr('data-lang') || '',
                texts: JSON.parse(element.attr('data-texts') || '{}')
            };
        } catch (e) {
            return;
        }
        load();
        // rows that come later (expanded variants, next page by ajax) get their overrides too
        var timer = null;
        $(document).on('ajaxComplete', function (event, xhr, settings) {
            if (settings && settings.mlProductOverride) {
                return;
            }
            clearTimeout(timer);
            timer = setTimeout(function () { load(); }, 300);
        });
    });
})(jqml);
