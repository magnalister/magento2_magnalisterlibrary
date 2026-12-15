/**
 * Feedback points of the debug mode (blDebug), config from View/Main/Debug/bar.php (#ml-feedback-config).
 *
 * A small tab at the right edge of the window opens a panel with three points and what they mean:
 * blue "Ändern", red "Raus", orange "Besprechen".
 * Drag one onto a spot of the plugin and write what should change. "Feedback senden" passes all points to the
 * API (ML_Magnalister_Controller_Do_Feedback::callAjaxSend()), where whoever implements them reads them.
 *
 * - A point remembers its element (CSS path below .magna or a dialog) and the spot within it (0 to 1), so it
 *   stays on the element when the page scrolls or the window changes size.
 * - Points and started comments live in localStorage (per shop) until they are sent: they survive a reload and
 *   a change of page, and a second tab sees them. Only the points of the current page (controller and
 *   marketplace) are shown.
 * - The description of an element is built from UI texts only (buttons, labels, headings, column heads).
 *   Contents of table cells and form values are never read: they may be data of the shop's customers.
 * - To find the spot in the code a point also carries the labels of the active tabs, the ml[...] parameters of
 *   the page URL (no keys or tokens) and the id and name of the element or the nearest one that has them.
 * - Dragging a set point off the page (onto the bar) removes it.
 * - The panel lists all unsent points by page. A click on one shows it, or opens its page with the ml[...]
 *   parameters it was set with and shows it there.
 * - Sending needs a name, so whoever implements a point knows whom to ask.
 *
 * shortcut: a new point needs a pointer (mouse, pen, touch), set points open with the keyboard;
 * add a "set on the focused element" key when someone needs it.
 */
(function ($) {
    'use strict';

    var COLORS = {change: 'Ändern', remove: 'Raus', discuss: 'Besprechen'};
    var MEANINGS = {change: 'soll anders sein', remove: 'soll weg', discuss: 'Frage oder Idee'};
    var KINDS = {button: 'Button', input: 'Button', label: 'Label', th: 'Spalte', legend: 'Gruppe'};
    // with the shop id: cloud shops share one origin, and points must not go to the API as another shop's
    var STORE = 'ml-feedback-pins-';
    var BUSY = 'ml-feedback-sending-'; // with the shop id: when a tab started to send
    var SENDER = 'ml-feedback-sender';
    var OPEN = 'ml-feedback-open';
    var EXPANDED = 'ml-feedback-expanded';
    var MAX_PER_REQUEST = 50; // ML_Magnalister_Controller_Do_Feedback::MAX_PINS
    // a dialog is its own root: jQuery UI moves it around in the body, so a path through the body would break
    var ROOTS = ['.magna', '.ui-dialog'];
    var NAMED = '[aria-label],button,input[type=submit],input[type=button],label,h1,h2,h3,h4,th,legend';
    var HEADING = 'h1,h2,h3,h4,legend,.ui-dialog-title';

    var config = null;
    var pins = [];
    var layer, ghost, panel, list, sender, sendButton, status, count;
    var note = null;
    var drag = null;
    var justDragged = false;
    var sending = false;

    function read(key, fallback) {
        try {
            var value = window.localStorage.getItem(key);
            return value === null ? fallback : JSON.parse(value);
        } catch (e) {
            return fallback;
        }
    }

    function write(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch (e) {
            // storage blocked or full: the points live in this page only
        }
    }

    function el(tag, props, children) {
        var node = document.createElement(tag);
        $.each(props || {}, function (name, value) {
            if (name === 'text') {
                node.textContent = value;
            } else {
                node.setAttribute(name, value);
            }
        });
        (children || []).forEach(function (child) {
            node.appendChild(child);
        });
        return node;
    }

    function clean(text) {
        return String(text || '').replace(/\s+/g, ' ').trim().slice(0, 60);
    }

    /** The text of a UI element without the values and options of form fields in it. */
    function textOf(node) {
        var copy = node.cloneNode(true);
        Array.prototype.forEach.call(copy.querySelectorAll('select,textarea,input,script,style'), function (field) {
            field.remove();
        });
        return clean(copy.textContent);
    }

    function rootOf(element) {
        return element.closest(ROOTS.join(','));
    }

    function titleOf(root) {
        var title = root.matches('.ui-dialog') ? root.querySelector('.ui-dialog-title') : null;
        return title ? clean(title.textContent) : '';
    }

    /** CSS path from the root (.magna or a dialog) to the element, with nth-of-type at each step */
    function cssPath(element) {
        var root = rootOf(element);
        var steps = [];
        for (var node = element; node && node !== root; node = node.parentElement) {
            var tag = node.tagName.toLowerCase();
            var same = node.parentElement ? Array.prototype.filter.call(node.parentElement.children, function (child) {
                return child.tagName === node.tagName;
            }) : [];
            steps.unshift(same.length > 1 ? tag + ':nth-of-type(' + (same.indexOf(node) + 1) + ')' : tag);
        }
        var rootSelector = ROOTS.filter(function (selector) {
            return root.matches(selector);
        })[0];
        return [rootSelector].concat(steps).join(' > ');
    }

    /** What a reader of the feedback recognizes: the named element, its row or column and the heading near it */
    function describe(target) {
        var root = rootOf(target);
        var parts = [];
        var named = target.closest(NAMED);
        if (named && named !== root && root.contains(named)) {
            var tag = named.tagName.toLowerCase();
            var kind = named.getAttribute('role') || (/^h\d$/.test(tag) ? 'Überschrift' : KINDS[tag] || tag);
            // title: icon buttons have no text
            var name = clean(named.getAttribute('aria-label') || (tag === 'input' ? named.value : textOf(named)) || named.getAttribute('title') || '');
            parts.push(name ? kind + ' „' + name + '“' : kind);
        } else {
            named = null;
            parts.push(target.tagName.toLowerCase());
        }
        var cell = target.closest('td,th');
        if (cell && root.contains(cell)) {
            var row = cell.parentElement;
            var rowHead = row.querySelector(':scope > th');
            var table = cell.closest('table');
            // the table's own head: the plugin page itself sits in a layout table
            var headRow = (table && table.tHead) ? table.tHead.rows[0] : null;
            var column = (headRow && headRow.children[cell.cellIndex]) ? textOf(headRow.children[cell.cellIndex]) : '';
            if (headRow === row) {
                // column heads are td as often as th; a sort button in one keeps its own name
                if (column && named) {
                    parts.push('Spalte „' + column + '“');
                } else if (column) {
                    parts[0] = 'Spalte „' + column + '“';
                }
            } else if (rowHead && textOf(rowHead)) {
                parts.push('in Zeile „' + textOf(rowHead) + '“');
            } else if (column) {
                parts.push('Spalte „' + column + '“, Zeile ' + (row.sectionRowIndex + 1));
            }
        }
        // the nearest heading above the element, not one that follows it
        for (var node = target.parentElement; node && node !== root.parentElement; node = node.parentElement) {
            var above = Array.prototype.filter.call(node.querySelectorAll(HEADING), function (heading) {
                return heading !== named && !heading.contains(target) && textOf(heading) &&
                    (heading.compareDocumentPosition(target) & Node.DOCUMENT_POSITION_FOLLOWING);
            });
            if (above.length) {
                parts.push('bei „' + textOf(above[above.length - 1]) + '“');
                break;
            }
        }
        return parts.join(', ').slice(0, 255);
    }

    /** The element under a point of the window with the spot within it, or null outside the plugin */
    function anchorAt(x, y) {
        // set points lie above the page: a moved one is under the pointer itself when it is dropped
        var target = document.elementsFromPoint(x, y).filter(function (element) {
            return !element.closest('.ml-feedback-layer');
        })[0];
        if (!target || target.closest('[data-ml-feedback]') || !rootOf(target)) {
            return null;
        }
        var box = target.getBoundingClientRect();
        var root = rootOf(target);
        // id or name of the element or of one close around it; a page container's id says nothing
        var marked = null;
        for (var near = target, level = 0; near && near !== root && level < 4 && !marked; near = near.parentElement, level++) {
            marked = (near.id || near.getAttribute('name')) ? near : null;
        }
        return {
            ElementId: marked ? marked.id.slice(0, 255) : '',
            ElementName: marked ? (marked.getAttribute('name') || '').slice(0, 255) : '',
            CssPath: cssPath(target),
            X: box.width ? +((x - box.left) / box.width).toFixed(5) : 0,
            Y: box.height ? +((y - box.top) / box.height).toFixed(5) : 0,
            RootTitle: titleOf(rootOf(target)),
            Element: describe(target)
        };
    }

    function elementOf(pin) {
        var steps = String(pin.CssPath).split(' > ');
        var rootSelector = steps.shift();
        if (ROOTS.indexOf(rootSelector) < 0) {
            return null;
        }
        var roots = Array.prototype.slice.call(document.querySelectorAll(rootSelector));
        // by title, so two dialogs stay apart; a single one counts even when its title changed
        var titled = pin.RootTitle ? roots.filter(function (candidate) { return titleOf(candidate) === pin.RootTitle; }) : [];
        // innermost first, like closest() when the point was set: in Shopware 6 the body carries .magna as well
        var candidates = titled.length ? titled : ((pin.RootTitle && roots.length !== 1) ? [] : roots.reverse());
        for (var i = 0; i < candidates.length; i++) {
            try {
                var found = steps.length ? candidates[i].querySelector(':scope > ' + steps.join(' > ')) : candidates[i];
                if (found) {
                    return found;
                }
            } catch (e) {
                return null; // a stored path that is no selector
            }
        }
        return null;
    }

    function positionOf(pin) {
        var element = elementOf(pin);
        var box = element ? element.getBoundingClientRect() : null;
        if (!box || (!box.width && !box.height)) {
            return null; // gone or hidden, e.g. a closed dialog
        }
        return {x: box.left + pin.X * box.width, y: box.top + pin.Y * box.height};
    }

    function byId(id) {
        return pins.filter(function (pin) { return pin.id === id; })[0] || null;
    }

    function here() {
        return pins.filter(function (pin) {
            return pin.Controller === config.controller && String(pin.MarketplaceId) === config.mp;
        });
    }

    /** Labels of the active tabs, e.g. "eBay › Produkte vorbereiten › Neue Produkte erstellen" */
    function tabPath() {
        return Array.prototype.map.call(document.querySelectorAll('.magna li.selected'), function (tab) {
            var image = tab.querySelector('img[alt]');
            return textOf(tab) || (image ? clean(image.getAttribute('alt')) : '');
        }).filter(Boolean).join(' › ').slice(0, 255);
    }

    /** The plugin's own parameters of the page URL; the shop's (session keys, tokens) stay out. */
    function pageParams() {
        var params = [];
        new URLSearchParams(window.location.search).forEach(function (value, key) {
            if (key.indexOf('ml[') === 0 && !/token|key|auth|pass|session|sid/i.test(key)) {
                params.push(key + '=' + value);
            }
        });
        return params.join('&').slice(0, 2000);
    }

    function page() {
        return {
            Path: tabPath(),
            Params: pageParams(),
            Controller: config.controller,
            MarketplaceId: config.mp,
            ViewportWidth: window.innerWidth,
            ViewportHeight: window.innerHeight
        };
    }

    function load() {
        var stored = read(STORE + config.shop, []);
        pins = Array.isArray(stored) ? stored.filter(function (pin) { return pin && pin.id && COLORS[pin.Color]; }) : [];
    }

    function store() {
        write(STORE + config.shop, pins);
    }

    /**
     * A request with the points is on its way, from this tab or another one. Until its answer is there the set
     * points are removed with it, so a change now would be lost and a second request would send them twice.
     */
    function busy() {
        // shortcut: the mark of a tab that was closed while sending ends after 30 s, and so does the lock
        // between tabs for a slower request; send a heartbeat when requests take that long
        return sending || Date.now() - read(BUSY + config.shop, 0) < 30000;
    }

    /** The page of a point: this one with the ml[...] parameters the point was set with, and in debug mode */
    function urlOf(pin) {
        var params = new URLSearchParams(window.location.search);
        Array.from(params.keys()).forEach(function (key) {
            if (key.indexOf('ml[') === 0) {
                params.delete(key);
            }
        });
        new URLSearchParams(pin.Params || '').forEach(function (value, key) {
            params.append(key, value);
        });
        params.set(fieldName('MLDEBUG'), 'true');
        return '?' + params.toString();
    }

    /**
     * Scrolls to a point of this page and opens its comment; a point in a closed dialog cannot be shown.
     * tries: after loading, the page builds parts of itself with scripts; look again every 300 ms that often
     */
    function show(pin, tries) {
        var element = elementOf(pin);
        if (element) {
            element.scrollIntoView({block: 'center'});
        }
        if (positionOf(pin)) {
            openNote(pin.id);
        } else if (tries) {
            window.setTimeout(function () {
                var again = byId(pin.id);
                if (again) {
                    show(again, tries - 1);
                }
            }, 300);
        } else {
            write(OPEN, null);
            status.textContent = pin.RootTitle ? 'Erst den Dialog „' + pin.RootTitle + '“ öffnen.' : 'Die Stelle ist gerade nicht zu sehen.';
        }
    }

    /** All unsent points by page: links to the other pages, the ones of this page are shown in place */
    function drawList() {
        list.textContent = '';
        var pages = {};
        pins.forEach(function (pin) {
            var key = pin.Controller + ' ' + pin.MarketplaceId;
            (pages[key] = pages[key] || []).push(pin);
        });
        $.each(pages, function (key, group) {
            var current = group[0].Controller === config.controller && String(group[0].MarketplaceId) === config.mp;
            var name = group[group.length - 1].Path || (group[0].Controller === 'main' ? 'Startseite' : group[0].Controller);
            list.appendChild(el('p', {'class': 'ml-feedback-page', text: name + (current ? ' (diese Seite)' : '')}));
            group.forEach(function (pin) {
                var item = el('a', {'class': 'ml-feedback-item', href: current ? '#' : urlOf(pin)}, [
                    el('span', {'class': 'ml-feedback-dot ml-feedback-' + pin.Color, 'aria-hidden': 'true'}),
                    el('span', {}, [
                        el('span', {text: clean(pin.Text) || pin.Element}),
                        el('small', {text: COLORS[pin.Color] + (pin.RootTitle ? ', im Dialog „' + pin.RootTitle + '“' : '') + (current ? '' : ' →')})
                    ])
                ]);
                item.addEventListener('click', function (event) {
                    // the page that opens shows the point like after a reload
                    write(OPEN, pin.id);
                    if (current) {
                        event.preventDefault();
                        show(pin);
                    }
                });
                list.appendChild(item);
            });
        });
    }

    /** The points of this page and the list, rebuilt after every change */
    function draw() {
        var mine = here();
        layer.textContent = '';
        mine.forEach(function (pin) {
            var dot = el('button', {
                type: 'button',
                'class': 'ml-feedback-dot ml-feedback-' + pin.Color,
                'data-id': pin.id,
                'aria-label': COLORS[pin.Color] + ': ' + pin.Element,
                title: pin.Text || COLORS[pin.Color] + ': ' + pin.Element
            });
            dot.addEventListener('pointerdown', function (event) {
                startDrag(event, pin.Color, pin.id);
            });
            dot.addEventListener('click', function () {
                if (justDragged) {
                    return;
                }
                if (note && note.getAttribute('data-id') === pin.id) {
                    closeNote();
                } else {
                    openNote(pin.id);
                }
            });
            layer.appendChild(dot);
        });
        drawList();
        sendButton.textContent = 'Feedback senden (' + pins.length + ')';
        count.textContent = (panel.hidden || mine.length === pins.length) ? (pins.length || '') : mine.length + ' hier · ' + pins.length + ' gesamt';
        sendButton.disabled = sending || !pins.length || !sender.value.trim();
        place();
    }

    /** The page scrolls, opens dialogs and changes size; the points follow their elements */
    function place() {
        Array.prototype.forEach.call(layer.children, function (dot) {
            var pin = byId(dot.getAttribute('data-id'));
            var at = drag && drag.moved && drag.id === pin.id ? drag : positionOf(pin);
            dot.style.display = at ? '' : 'none';
            if (at) {
                dot.style.left = at.x + 'px';
                dot.style.top = at.y + 'px';
            }
            if (at && note && note.getAttribute('data-id') === pin.id) {
                note.style.left = Math.max(8, Math.min(at.x + 16, window.innerWidth - note.offsetWidth - 8)) + 'px';
                note.style.top = Math.max(8, Math.min(at.y + 16, window.innerHeight - note.offsetHeight - 8)) + 'px';
            }
        });
    }

    function closeNote() {
        if (note) {
            note.remove();
            note = null;
            write(OPEN, null);
        }
    }

    function openNote(id) {
        closeNote();
        var pin = byId(id);
        if (!pin || busy()) {
            return;
        }
        var text = el('textarea', {
            rows: 3,
            maxlength: 2000, // the API cuts a longer comment without a word
            'aria-label': 'Kommentar',
            placeholder: pin.Color === 'discuss' ? 'Was passt nicht?' : 'Was genau: nur dieses Element oder der ganze Bereich?'
        });
        text.value = pin.Text;
        // kept with every keystroke, so a reload does not lose a started comment
        text.addEventListener('input', function () {
            var current = byId(id); // not the object from above: another tab may have replaced the list
            if (current && !busy()) {
                current.Text = text.value;
                store();
            }
        });
        var remove = el('button', {type: 'button', text: 'Punkt löschen'});
        remove.addEventListener('click', function () {
            pins = pins.filter(function (other) { return other.id !== id; });
            closeNote();
            store();
            draw();
        });
        var done = el('button', {type: 'button', 'class': 'ml-feedback-primary', text: 'Fertig'});
        done.addEventListener('click', function () {
            closeNote();
            draw();
        });
        note = el('div', {
            'class': 'ml-feedback-note',
            'data-ml-feedback': '',
            'data-id': id,
            role: 'dialog',
            'aria-label': 'Kommentar zum Punkt „' + COLORS[pin.Color] + '“'
        }, [el('p', {text: pin.Element}), text, el('div', {'class': 'ml-feedback-actions'}, [remove, done])]);
        note.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeNote();
                draw();
            }
        });
        document.body.appendChild(note);
        write(OPEN, id);
        place();
        text.focus();
    }

    /** Dragging a point: from the bar (id null, a new one) or a set one; ends with a drop on the page or nowhere */
    function startDrag(event, color, id) {
        if (event.button || (id && busy())) {
            return;
        }
        if (drag) {
            drag.end(); // a drag that never ended
        }
        event.preventDefault();
        var from = {x: event.clientX, y: event.clientY};
        var end = function () {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', up);
            window.removeEventListener('pointercancel', end);
            var done = drag;
            drag = null;
            layer.className = 'ml-feedback-layer';
            ghost.style.display = 'none';
            place();
            return done;
        };
        var move = function (ev) {
            // the button was let go outside the window (the plugin often runs in an iframe): no pointerup came,
            // and the next click must not drop the point where it happens
            if (ev.pointerType === 'mouse' && !ev.buttons) {
                end();
                return;
            }
            drag.x = ev.clientX;
            drag.y = ev.clientY;
            if (!drag.moved && Math.hypot(ev.clientX - from.x, ev.clientY - from.y) > 4) {
                drag.moved = true;
                closeNote();
                // set points must not hide the element below them from elementFromPoint
                layer.className = 'ml-feedback-layer ml-feedback-dragging';
                if (!id) {
                    ghost.className = 'ml-feedback-dot ml-feedback-ghost ml-feedback-' + color;
                    ghost.style.display = '';
                }
            }
            if (drag.moved) {
                ghost.style.left = drag.x + 'px';
                ghost.style.top = drag.y + 'px';
                place();
            }
        };
        var up = function (ev) {
            var done = end();
            if (!done.moved || (done.id && busy())) {
                return;
            }
            // the click that follows a drag is no click
            justDragged = true;
            window.setTimeout(function () { justDragged = false; }, 0);
            drop(done, ev.clientX, ev.clientY);
        };
        drag = {color: color, id: id, x: from.x, y: from.y, moved: false, end: end};
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', up);
        // touch: the browser took the gesture over, e.g. to scroll; there is no pointerup then
        window.addEventListener('pointercancel', end);
    }

    function drop(done, x, y) {
        var hit = anchorAt(x, y);
        var pin = done.id ? byId(done.id) : null;
        if (pin && !hit) {
            pins = pins.filter(function (other) { return other !== pin; });
        } else if (pin) {
            $.extend(pin, hit, page());
        } else if (hit) {
            pin = $.extend({
                id: Date.now().toString(36) + Math.random().toString(36).slice(2, 8),
                Color: done.color,
                Text: '',
                CreatedAt: new Date().toISOString()
            }, hit, page());
            pins.push(pin);
        }
        store();
        draw();
        if (!done.id && hit) {
            openNote(pin.id);
        }
    }

    function fieldName(key) {
        return config.field.split('__').join(key);
    }

    function send() {
        closeNote();
        var batch = pins.slice(0, MAX_PER_REQUEST);
        var sent = batch.map(function (pin) { return pin.id; });
        // draw() runs while the request is on its way; without the flag it would offer the same points again
        if (busy() || !batch.length) {
            if (!sending && batch.length) {
                status.textContent = 'Ein anderer Tab sendet gerade.';
            }
            return;
        }
        sending = true;
        write(BUSY + config.shop, Date.now());
        var body = $.extend({}, config.post);
        body[fieldName('method')] = 'send';
        body[fieldName('sender')] = sender.value;
        body[fieldName('pins')] = batch.map(function (pin) {
            var copy = $.extend({}, pin, {Text: pin.Text.trim()});
            delete copy.id;
            return copy;
        });
        sendButton.disabled = true;
        status.textContent = 'Sende …';
        var finish = function (error) {
            sending = false;
            write(BUSY + config.shop, 0);
            if (error) {
                // the points stay, so nothing is lost
                status.textContent = 'Nicht gesendet: ' + error;
            } else {
                pins = pins.filter(function (pin) { return sent.indexOf(pin.id) < 0; });
                store();
                status.textContent = batch.length + ' gesendet' + (pins.length ? ', ' + pins.length + ' noch offen' : '');
            }
            draw();
        };
        $.ajax({url: config.url, type: 'POST', dataType: 'json', data: body})
            .done(function (answer) {
                finish(answer && answer.success ? null : (answer && answer.error) || 'unbekannter Fehler');
            })
            .fail(function () {
                finish('keine Antwort vom Shop');
            });
    }

    $(function () {
        var element = document.getElementById('ml-feedback-config');
        if (!element) {
            return;
        }
        try {
            config = {
                url: element.getAttribute('data-url'),
                post: JSON.parse(element.getAttribute('data-post') || '{}'),
                field: element.getAttribute('data-field') || '__',
                shop: element.getAttribute('data-shop') || '',
                controller: element.getAttribute('data-controller') || '',
                mp: element.getAttribute('data-mp') || ''
            };
        } catch (e) {
            return;
        }
        // a modal jQuery UI dialog takes the focus back from everything outside it; the comment field must keep it
        if ($.ui && $.ui.dialog) {
            var allowInteraction = $.ui.dialog.prototype._allowInteraction;
            $.ui.dialog.prototype._allowInteraction = function (event) {
                return !!$(event.target).closest('[data-ml-feedback]').length || allowInteraction.apply(this, arguments);
            };
        }
        load();

        // closed it is a small tab with the number of unsent points; a click opens the panel with the legend
        var bar = el('div', {'class': 'ml-feedback-bar', 'data-ml-feedback': '', role: 'region', 'aria-label': 'Kommentar-Punkte'});
        count = el('span', {'class': 'ml-feedback-count'});
        var toggle = el('button', {type: 'button', 'class': 'ml-feedback-toggle'}, [
            el('span', {'class': 'ml-feedback-minis', 'aria-hidden': 'true'}, Object.keys(COLORS).map(function (color) {
                return el('span', {'class': 'ml-feedback-' + color});
            })),
            el('span', {'class': 'ml-feedback-title', text: 'Feedback'}),
            count
        ]);
        panel = el('div', {'class': 'ml-feedback-panel'}, [el('p', {'class': 'ml-feedback-hint', text: 'Punkt auf eine Stelle ziehen:'})]);
        var expand = function (expanded) {
            bar.className = 'ml-feedback-bar' + (expanded ? '' : ' ml-feedback-collapsed');
            panel.hidden = !expanded;
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.title = expanded ? 'Einklappen' : 'Kommentar-Punkte setzen';
            write(EXPANDED, expanded);
        };
        toggle.addEventListener('click', function () {
            expand(panel.hidden);
            draw();
        });
        $.each(COLORS, function (color, label) {
            // the whole row is the handle, the dot alone is a small target
            var row = el('button', {type: 'button', 'class': 'ml-feedback-row', title: label + ': auf die Seite ziehen'}, [
                el('span', {'class': 'ml-feedback-dot ml-feedback-' + color, 'aria-hidden': 'true'}),
                el('span', {}, [el('strong', {text: label}), el('small', {text: MEANINGS[color]})])
            ]);
            row.addEventListener('pointerdown', function (event) {
                startDrag(event, color, null);
            });
            panel.appendChild(row);
        });
        list = el('div', {'class': 'ml-feedback-list'});
        sender = el('input', {type: 'text', maxlength: 60, required: '', placeholder: 'Vorname reicht'});
        sender.value = read(SENDER, '');
        sender.addEventListener('input', function () {
            write(SENDER, sender.value);
            draw();
        });
        sendButton = el('button', {type: 'button', 'class': 'ml-feedback-primary'});
        sendButton.addEventListener('click', send);
        status = el('p', {role: 'status'});
        panel.appendChild(list);
        panel.appendChild(el('label', {'class': 'ml-feedback-name'}, [
            el('strong', {text: 'Dein Name'}),
            sender,
            el('small', {text: 'Damit wir bei Rückfragen wissen, wen wir fragen.'})
        ]));
        panel.appendChild(sendButton);
        panel.appendChild(status);
        bar.appendChild(toggle);
        bar.appendChild(panel);
        expand(read(EXPANDED, false) === true);

        layer = el('div', {'class': 'ml-feedback-layer', 'data-ml-feedback': ''});
        ghost = el('div', {'data-ml-feedback': '', 'aria-hidden': 'true', style: 'display:none'});
        document.body.appendChild(layer);
        document.body.appendChild(ghost);
        document.body.appendChild(bar);
        draw();

        // after a reload, or a click on the point in the list of another page, the point opens again
        var open = byId(read(OPEN, null));
        if (open && here().indexOf(open) >= 0) {
            show(open, 10);
        }
        // another tab changed the points: without this, the next change here would write its old list over them
        window.addEventListener('storage', function (event) {
            if (event.key === BUSY + config.shop) {
                if (busy()) {
                    closeNote(); // another tab sends: a comment typed now would be lost
                }
                return;
            }
            if (event.key !== STORE + config.shop) {
                return;
            }
            load();
            var shown = note ? byId(note.getAttribute('data-id')) : null;
            if (note && !shown) {
                closeNote();
            } else if (shown) {
                note.querySelector('textarea').value = shown.Text;
            }
            draw();
        });
        window.addEventListener('scroll', place, true);
        window.addEventListener('resize', place);
        window.setInterval(place, 300);
    });
})(jqml);
