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
 * Debug bar (blDebug), markup from View/Main/Debug/bar.php.
 *
 * - Closed: a round </> button top left - hover shows page time, queries, api requests and
 *   failures, a red badge counts the failures. Open: a floating panel. Open panel, height
 *   (drag the bottom edge) and maximized state survive page loads (localStorage, per browser).
 * - Every jqml ajax request and every magnalister fetch() - the React attribute matching
 *   uses fetch - is listed in the "Ajax" panel with request, response and the server-side
 *   debug bar of that request (`mlDebugBar`, see ML_Core_Controller_Abstract::finalizeAjax()
 *   and ::addAjaxDebugBar()).
 * - JSON (API requests, ajax responses, session, config) opens in a tree viewer with
 *   filter, path and copy.
 *
 * Shortcuts: Alt+Shift+D toggle the bar, Alt+Shift+A latest ajax request,
 * Alt+Shift+M maximize, Esc closes the JSON viewer.
 */
(function ($) {
    'use strict';

    const DEBUG_KEY = 'mlDebugBar';
    const MAX_AJAX_ENTRIES = 50;        // browser memory
    const CHUNK_SIZE = 200;             // children rendered per "show more"
    const AUTO_EXPAND_NODES = 400;      // smaller trees open completely
    const MAX_FILTER_MATCHES = 1000;
    const MAX_STRING_PREVIEW = 1000;

    // ------------------------------------------------------------------ helpers

    const store = {
        get(key, fallback) {
            try {
                const value = window.localStorage.getItem('mlDevBar.' + key);
                return value === null ? fallback : JSON.parse(value);
            } catch (e) {
                return fallback;
            }
        },
        set(key, value) {
            try {
                if (value === null || value === undefined) {
                    window.localStorage.removeItem('mlDevBar.' + key);
                } else {
                    window.localStorage.setItem('mlDevBar.' + key, JSON.stringify(value));
                }
            } catch (e) {
                // private mode / storage disabled - the bar works without remembering
            }
        }
    };

    function el(tag, attributes, children) {
        const node = document.createElement(tag);
        Object.keys(attributes || {}).forEach(function (name) {
            const value = attributes[name];
            if (value === null || value === undefined || value === false) {
                return;
            }
            if (name === 'text') {
                node.textContent = value;
            } else if (name === 'className') {
                node.className = value;
            } else if (name.indexOf('on') === 0) {
                node.addEventListener(name.slice(2), value);
            } else {
                node.setAttribute(name, value === true ? '' : value);
            }
        });
        (children || []).forEach(function (child) {
            if (child !== null && child !== undefined && child !== false) {
                node.append(child);
            }
        });
        return node;
    }

    function button(label, onClick, attributes) {
        return el('button', Object.assign({type: 'button', className: 'ml-devbar-btn', text: label, onclick: onClick}, attributes));
    }

    const ICONS = {
        search: ['M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z', 'M20 20l-3.5-3.5'],
        copy: ['M11 9h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-8a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2z', 'M5 15V5a2 2 0 0 1 2-2h10']
    };

    function icon(name, size) {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        [['width', size || 14], ['height', size || 14], ['viewBox', '0 0 24 24'], ['fill', 'none'], ['stroke', 'currentColor'],
            ['stroke-width', '2'], ['stroke-linecap', 'round'], ['stroke-linejoin', 'round'], ['aria-hidden', 'true']].forEach(function (attribute) {
            svg.setAttribute(attribute[0], attribute[1]);
        });
        ICONS[name].forEach(function (d) {
            const path = document.createElementNS(ns, 'path');
            path.setAttribute('d', d);
            svg.append(path);
        });
        return svg;
    }

    /** search input with icon - the label, its input is label.mlInput */
    function searchField(placeholder, onInput) {
        const input = el('input', {type: 'search', placeholder: placeholder, 'aria-label': placeholder, oninput: onInput});
        const field = el('label', {className: 'ml-devbar-search'}, [icon('search'), input]);
        field.mlInput = input;
        return field;
    }

    /** checkbox drawn as switch - the label, its input is label.mlInput */
    function toggleField(label, checked, onChange, title) {
        const input = el('input', {type: 'checkbox', className: 'ml-devbar-switch', checked: checked, onchange: onChange});
        const field = el('label', {className: 'ml-devbar-toggle', title: title}, [input, label]);
        field.mlInput = input;
        return field;
    }

    function debounce(fn, wait) {
        let timer = null;
        return function () {
            const args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () {
                fn.apply(null, args);
            }, wait);
        };
    }

    function formatMs(ms) {
        return ms >= 1000 ? (ms / 1000).toFixed(2) + 's' : Math.round(ms) + 'ms';
    }

    function formatBytes(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : bytes >= 1024 ? (bytes / 1024).toFixed(1) + ' KB' : bytes + ' B';
    }

    function legacyCopy(text) {
        const area = el('textarea', {readonly: true, style: 'position:fixed;top:-1000px;left:0;opacity:0'});
        area.value = text;
        document.body.append(area);
        area.select();
        let copied = false;
        try {
            copied = document.execCommand('copy');
        } finally {
            area.remove();
        }
        if (!copied) {
            throw new Error('copy failed');
        }
    }

    function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                legacyCopy(text);
            });
        }
        // the admin of a local shop often runs on plain http, there is no clipboard API
        return new Promise(function (resolve) {
            legacyCopy(text);
            resolve();
        });
    }

    function copyWithFeedback(trigger, text) {
        const label = trigger.dataset.mlDevbarLabel || trigger.textContent;
        trigger.dataset.mlDevbarLabel = label;
        copyText(text).then(function () {
            trigger.textContent = 'Copied';
        }, function () {
            trigger.textContent = 'Copy failed';
        });
        clearTimeout(trigger.mlDevbarTimer);
        trigger.mlDevbarTimer = setTimeout(function () {
            trigger.textContent = label;
        }, 1200);
    }

    function downloadText(text, filename) {
        const link = el('a', {href: URL.createObjectURL(new Blob([text], {type: 'application/json'})), download: filename});
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(function () {
            URL.revokeObjectURL(link.href);
        }, 1000);
    }

    // ------------------------------------------------------------------ JSON / request parsing

    function parseJson(text) {
        const trimmed = typeof text === 'string' ? text.trim() : '';
        if (trimmed[0] !== '{' && trimmed[0] !== '[') {
            return {ok: false};
        }
        try {
            return {ok: true, value: JSON.parse(trimmed)};
        } catch (e) {
            return {ok: false};
        }
    }

    /**
     * finalizeAjax() answers "{#<base64 json>#}" when blJsonBase64 is set, and php output
     * (notices, var_dump) can precede the JSON - split a response into that output and the JSON.
     */
    function splitResponse(text) {
        const direct = parseJson(text);
        if (direct.ok) {
            return {json: direct.value, prefix: ''};
        }
        const start = text.lastIndexOf('{#');
        const end = text.lastIndexOf('#}');
        if (start !== -1 && end > start) {
            try {
                const binary = window.atob(text.slice(start + 2, end).replace(/\s+/g, ''));
                const decoded = parseJson(new TextDecoder().decode(Uint8Array.from(binary, function (char) {
                    return char.charCodeAt(0);
                })));
                if (decoded.ok) {
                    return {json: decoded.value, prefix: text.slice(0, start).trim()};
                }
            } catch (e) {
                // no base64 marker
            }
        }
        const candidates = [text.indexOf('\n{'), text.indexOf('{"')];
        for (let i = 0; i < candidates.length; i++) {
            if (candidates[i] > 0) {
                const tail = parseJson(text.slice(candidates[i]));
                if (tail.ok) {
                    return {json: tail.value, prefix: text.slice(0, candidates[i]).trim()};
                }
            }
        }
        return {json: undefined, prefix: ''};
    }

    /** "ml[attributes][0][Code]" -> ["ml", "attributes", "0", "Code"] */
    function parseFormKey(key) {
        const match = /^([^[]*)((?:\[[^\]]*\])+)$/.exec(key);
        return match ? [match[1]].concat(match[2].slice(1, -1).split('][')) : [key];
    }

    /** form fields as nested object, values holding JSON (React: ml[attributesData]) decoded */
    function fieldsToObject(fields) {
        const result = {};
        for (const field of fields) {
            const path = parseFormKey(field[0]);
            const json = typeof field[1] === 'string' ? parseJson(field[1]) : {ok: false};
            let node = result;
            path.forEach(function (segment, index) {
                const name = segment === '' ? String(Object.keys(node).length) : segment;
                if (index === path.length - 1) {
                    node[name] = json.ok ? json.value : field[1];
                } else {
                    if (node[name] === null || typeof node[name] !== 'object') {
                        node[name] = {};
                    }
                    node = node[name];
                }
            });
        }
        return result;
    }

    function bodyToObject(body) {
        if (body === undefined || body === null || body === '') {
            return undefined;
        }
        if (typeof body === 'string') {
            const json = parseJson(body);
            return json.ok ? json.value : fieldsToObject(new URLSearchParams(body));
        }
        if (body instanceof URLSearchParams) {
            return fieldsToObject(body);
        }
        if (typeof FormData !== 'undefined' && body instanceof FormData) {
            return fieldsToObject(Array.from(body, function (field) {
                return [field[0], typeof field[1] === 'string' ? field[1] : '[file ' + field[1].name + ', ' + formatBytes(field[1].size) + ']'];
            }));
        }
        if (typeof Blob !== 'undefined' && body instanceof Blob) {
            return '[binary, ' + formatBytes(body.size) + ']';
        }
        return typeof body === 'object' ? body : String(body);
    }

    function queryToObject(url) {
        try {
            const params = new URL(url, window.location.href).searchParams;
            return Array.from(params.keys()).length ? fieldsToObject(params) : undefined;
        } catch (e) {
            return undefined;
        }
    }

    /** ml[method] instead of ml%5Bmethod%5D */
    function readableUrl(url) {
        try {
            return decodeURI(url);
        } catch (e) {
            return url;
        }
    }

    function isMagnalisterFields(text) {
        return /(^|[?&])ml(\[|%5B)/i.test(text);
    }

    /** decodes JSON held in string values: the server sees ml[attributesData] as a string */
    function expandJsonStrings(value) {
        if (typeof value === 'string') {
            const json = parseJson(value);
            return json.ok ? json.value : value;
        }
        if (value !== null && typeof value === 'object') {
            const copy = Array.isArray(value) ? [] : {};
            Object.keys(value).forEach(function (key) {
                copy[key] = expandJsonStrings(value[key]);
            });
            return copy;
        }
        return value;
    }

    // ------------------------------------------------------------------ JSON view

    function childPath(path, key, inArray) {
        if (inArray) {
            return path + '[' + key + ']';
        }
        if (/^[A-Za-z_$][\w$]*$/.test(key)) {
            return path === '' ? key : path + '.' + key;
        }
        return path + '[' + JSON.stringify(key) + ']';
    }

    function countNodes(value, limit) {
        let count = 0;
        const stack = [value];
        while (stack.length && count < limit) {
            const current = stack.pop();
            count++;
            if (current !== null && typeof current === 'object') {
                Object.keys(current).forEach(function (key) {
                    stack.push(current[key]);
                });
            }
        }
        return count;
    }

    /**
     * Collapsible tree (children rendered when opened), raw mode, filter over keys and
     * values, path of the clicked node, copy / download. Inline in a panel or in the Viewer.
     */
    class JsonView {
        constructor(options) {
            this.title = options.title || 'JSON';
            this.hasJson = options.value !== undefined;
            this.value = options.value;
            this.text = options.text === undefined ? '' : String(options.text);
            this.mode = this.hasJson ? (options.mode || 'tree') : 'raw';
            this.query = options.query || '';
            this.expandDepth = null;
            this.element = el('div', {className: 'ml-devbar-jv' + (options.inline ? ' is-inline' : '')});
            this.content = el('div', {className: 'ml-devbar-jv-content'});
            this.pathBar = el('div', {className: 'ml-devbar-jv-path', hidden: true});
            this.element.append(this.buildToolbar(options), this.pathBar, this.content);
            this.content.addEventListener('click', this.onContentClick.bind(this));
            this.render();
        }

        prettyText() {
            return this.hasJson ? JSON.stringify(this.value, null, 2) : this.text;
        }

        buildToolbar(options) {
            const tools = [];
            if (this.hasJson) {
                this.treeButton = button('Tree', this.setMode.bind(this, 'tree'), {title: 'Collapsible tree'});
                this.rawButton = button('Raw', this.setMode.bind(this, 'raw'), {title: 'Pretty printed text'});
                this.filterField = searchField('Filter keys / values', debounce(function () {
                    this.query = this.filterInput.value.trim();
                    this.render();
                }.bind(this), 150));
                this.filterInput = this.filterField.mlInput;
                this.filterInput.value = this.query;
                this.expandButton = button('Expand all', this.expand.bind(this, Infinity));
                this.collapseButton = button('Collapse', this.expand.bind(this, 1));
                tools.push(el('span', {className: 'ml-devbar-group'}, [this.treeButton, this.rawButton]), this.filterField, this.expandButton, this.collapseButton);
            } else if (this.text.trim() !== '') {
                tools.push(el('span', {className: 'ml-devbar-muted', text: 'not JSON'}));
            }
            tools.push(button('Copy', function (event) {
                copyWithFeedback(event.currentTarget, this.prettyText());
            }.bind(this), {className: 'ml-devbar-btn is-primary', title: this.hasJson ? 'Copy pretty printed JSON' : 'Copy text'}));
            if (this.hasJson) {
                tools.push(button('Copy minified', function (event) {
                    copyWithFeedback(event.currentTarget, JSON.stringify(this.value));
                }.bind(this)));
            }
            tools.push(button('Download', function () {
                downloadText(this.prettyText(), this.title.replace(/[^\w.-]+/g, '_').replace(/^_+|_+$/g, '') + (this.hasJson ? '.json' : '.txt'));
            }.bind(this)));
            if (options.inline) {
                tools.push(button('Fullscreen', function () {
                    Viewer.open({title: this.title, value: this.value, text: this.text, mode: this.mode, query: this.query});
                }.bind(this), {title: 'Open in the JSON viewer'}));
            }
            this.info = el('span', {className: 'ml-devbar-muted ml-devbar-jv-info'});
            tools.push(this.info);
            return el('div', {className: 'ml-devbar-toolbar'}, tools);
        }

        setMode(mode) {
            this.mode = mode;
            this.render();
        }

        expand(depth) {
            this.expandDepth = depth;
            if (this.mode !== 'tree') {
                this.mode = 'tree';
            }
            this.render();
        }

        focusFilter() {
            if (this.filterInput) {
                this.filterInput.focus();
            }
        }

        render() {
            this.content.textContent = '';
            if (this.hasJson) {
                this.treeButton.classList.toggle('is-active', this.mode === 'tree');
                this.rawButton.classList.toggle('is-active', this.mode === 'raw');
                [this.filterField, this.expandButton, this.collapseButton].forEach(function (control) {
                    control.hidden = this.mode !== 'tree';
                }.bind(this));
            }
            if (this.mode === 'raw') {
                const text = this.prettyText();
                this.info.textContent = formatBytes(text.length);
                this.content.append(el('pre', {className: 'ml-devbar-jv-raw', text: text === '' ? '(empty)' : text}));
                return;
            }
            this.matches = null;
            if (this.query !== '') {
                this.matches = this.collectMatches(this.query.toLowerCase());
                this.info.textContent = this.matches.count >= MAX_FILTER_MATCHES ? MAX_FILTER_MATCHES + '+ matches' : this.matches.count + (this.matches.count === 1 ? ' match' : ' matches');
                if (this.matches.count === 0) {
                    this.content.append(el('p', {className: 'ml-devbar-empty', text: 'Nothing matches "' + this.query + '".'}));
                    return;
                }
            } else {
                this.info.textContent = '';
            }
            const depth = this.expandDepth !== null ? this.expandDepth : (countNodes(this.value, AUTO_EXPAND_NODES + 1) <= AUTO_EXPAND_NODES ? Infinity : 2);
            this.content.append(this.renderNode(null, this.value, '', 0, depth));
        }

        collectMatches(query) {
            const matches = new Set();
            const ancestors = new Set();
            let count = 0;
            const walk = function (value, path) {
                let found = false;
                const inArray = Array.isArray(value);
                const keys = Object.keys(value);
                for (let i = 0; i < keys.length && count < MAX_FILTER_MATCHES; i++) {
                    const child = value[keys[i]];
                    const path2 = childPath(path, keys[i], inArray);
                    const isObject = child !== null && typeof child === 'object';
                    if ((!inArray && keys[i].toLowerCase().indexOf(query) !== -1) || (!isObject && String(child).toLowerCase().indexOf(query) !== -1)) {
                        matches.add(path2);
                        count++;
                        found = true;
                    }
                    if (isObject && walk(child, path2)) {
                        ancestors.add(path2);
                        found = true;
                    }
                }
                return found;
            };
            if (this.value !== null && typeof this.value === 'object' && walk(this.value, '')) {
                ancestors.add('');
            } else if ((this.value === null || typeof this.value !== 'object') && String(this.value).toLowerCase().indexOf(query) !== -1) {
                matches.add('');
                count++;
            }
            return {matches: matches, ancestors: ancestors, count: count};
        }

        highlight(text) {
            const nodes = [];
            const query = this.query.toLowerCase();
            if (query === '') {
                return [text];
            }
            const lower = text.toLowerCase();
            let position = 0;
            let found = lower.indexOf(query);
            while (found !== -1) {
                nodes.push(text.slice(position, found), el('mark', {text: text.slice(found, found + query.length)}));
                position = found + query.length;
                found = lower.indexOf(query, position);
            }
            nodes.push(text.slice(position));
            return nodes;
        }

        renderKey(key) {
            if (key === null) {
                return null;
            }
            const isIndex = typeof key === 'number';
            return el('span', {className: isIndex ? 'ml-jv-index' : 'ml-jv-key'}, isIndex ? [String(key)] : this.highlight(key));
        }

        renderValue(value) {
            if (value === null) {
                return el('span', {className: 'ml-jv-null', text: 'null'});
            }
            if (typeof value === 'string') {
                const node = el('span', {className: 'ml-jv-string'});
                const fill = function (text, truncated) {
                    node.textContent = '';
                    node.append('"');
                    node.append.apply(node, this.highlight(text));
                    node.append('"');
                    if (truncated) {
                        node.append(el('button', {
                            type: 'button',
                            className: 'ml-jv-more',
                            text: '\u2026 ' + (value.length - MAX_STRING_PREVIEW) + ' more chars',
                            onclick: function (event) {
                                event.stopPropagation();
                                fill(value, false);
                            }
                        }));
                    }
                }.bind(this);
                fill(value.length > MAX_STRING_PREVIEW ? value.slice(0, MAX_STRING_PREVIEW) : value, value.length > MAX_STRING_PREVIEW);
                return node;
            }
            return el('span', {className: 'ml-jv-' + typeof value}, this.highlight(String(value)));
        }

        renderNode(key, value, path, depth, expandDepth) {
            if (value === null || typeof value !== 'object') {
                const row = el('div', {className: 'ml-jv-row ml-jv-leaf'}, [this.renderKey(key), key === null ? null : ': ', this.renderValue(value)]);
                row.mlJv = {path: path, value: value};
                return row;
            }
            const inArray = Array.isArray(value);
            const keys = Object.keys(value);
            const filtered = this.matches !== null && this.matches.ancestors.has(path);
            const summary = el('summary', {className: 'ml-jv-row'}, [
                this.renderKey(key),
                key === null ? null : ': ',
                el('span', {className: 'ml-jv-meta', text: inArray ? 'Array(' + keys.length + ')' : 'Object{' + keys.length + '}'})
            ]);
            summary.mlJv = {path: path, value: value};
            const node = el('details', {className: 'ml-jv-node'}, [summary]);
            const renderChildren = function () {
                node.mlRendered = true;
                const children = el('div', {className: 'ml-jv-children'});
                const visibleKeys = filtered ? keys.filter(function (childKey) {
                    const path2 = childPath(path, childKey, inArray);
                    return this.matches.ancestors.has(path2) || this.matches.matches.has(path2);
                }.bind(this)) : keys;
                const appendChunk = function (offset) {
                    visibleKeys.slice(offset, offset + CHUNK_SIZE).forEach(function (childKey) {
                        children.append(this.renderNode(inArray ? Number(childKey) : childKey, value[childKey], childPath(path, childKey, inArray), depth + 1, expandDepth));
                    }.bind(this));
                    if (visibleKeys.length > offset + CHUNK_SIZE) {
                        const more = el('button', {
                            type: 'button',
                            className: 'ml-jv-more',
                            text: 'show ' + Math.min(CHUNK_SIZE, visibleKeys.length - offset - CHUNK_SIZE) + ' more of ' + (visibleKeys.length - offset - CHUNK_SIZE),
                            onclick: function () {
                                more.remove();
                                appendChunk(offset + CHUNK_SIZE);
                            }
                        });
                        children.append(more);
                    }
                }.bind(this);
                appendChunk(0);
                node.append(children);
            }.bind(this);
            if (filtered || depth < expandDepth) {
                node.open = true;
                renderChildren();
            } else {
                node.addEventListener('toggle', function () {
                    if (node.open && !node.mlRendered) {
                        renderChildren();
                    }
                });
            }
            return node;
        }

        onContentClick(event) {
            const row = event.target.closest('.ml-jv-row');
            if (!row || !row.mlJv || event.target.closest('.ml-jv-more')) {
                return;
            }
            const info = row.mlJv;
            const valueText = typeof info.value === 'string' ? info.value : JSON.stringify(info.value, null, 2);
            this.content.querySelectorAll('.ml-jv-row.is-selected').forEach(function (selected) {
                selected.classList.remove('is-selected');
            });
            row.classList.add('is-selected');
            this.pathBar.hidden = false;
            this.pathBar.replaceChildren(
                el('code', {text: info.path === '' ? '(root)' : info.path}),
                button('Copy path', function (event2) {
                    copyWithFeedback(event2.currentTarget, info.path);
                }, {className: 'ml-devbar-btn is-small'}),
                button('Copy value', function (event2) {
                    copyWithFeedback(event2.currentTarget, valueText);
                }, {className: 'ml-devbar-btn is-small'})
            );
        }
    }

    const Viewer = {
        overlay: null,
        open(options) {
            this.close();
            Bar.ensureOpen();
            const view = new JsonView(Object.assign({}, options, {inline: false}));
            this.overlay = el('div', {id: 'ml-devbar-viewer', className: 'ml-js-noBlockUi', role: 'dialog', 'aria-modal': 'true'}, [
                el('div', {className: 'ml-devbar-viewer-dialog'}, [
                    el('div', {className: 'ml-devbar-viewer-head'}, [
                        el('strong', {text: options.title || 'JSON'}),
                        button('Close', this.close.bind(this), {title: 'Esc'})
                    ]),
                    view.element
                ])
            ]);
            this.overlay.addEventListener('mousedown', function (event) {
                if (event.target === this.overlay) {
                    this.close();
                }
            }.bind(this));
            document.body.append(this.overlay);
            view.focusFilter();
        },
        openText(title, text) {
            const json = parseJson(text);
            this.open({title: title, value: json.ok ? json.value : undefined, text: text});
        },
        close() {
            if (this.overlay) {
                this.overlay.remove();
                this.overlay = null;
            }
        },
        isOpen() {
            return this.overlay !== null;
        }
    };

    // ------------------------------------------------------------------ tabs and panels

    function tabsOf(root) {
        return root.querySelectorAll(':scope > .ml-devbar-head > .ml-devbar-tabbar > .ml-devbar-tab');
    }

    function panelsOf(root) {
        return root.querySelectorAll(':scope > .ml-devbar-body > .ml-devbar-panel');
    }

    function findTab(root, key) {
        return Array.prototype.find.call(tabsOf(root), function (tab) {
            return tab.dataset.mlDevbarKey === key;
        }) || null;
    }

    function activeKey(root) {
        const tab = root.querySelector(':scope > .ml-devbar-head > .ml-devbar-tabbar > .ml-devbar-tab.is-active');
        return tab ? tab.dataset.mlDevbarKey : null;
    }

    function activate(root, key) {
        if (!root || !findTab(root, key)) {
            return false;
        }
        tabsOf(root).forEach(function (tab) {
            const active = tab.dataset.mlDevbarKey === key;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panelsOf(root).forEach(function (panel) {
            const active = panel.dataset.mlDevbarKey === key;
            panel.classList.toggle('is-active', active);
            if (active) {
                enhancePanel(panel);
            }
        });
        return true;
    }

    function deactivate(root) {
        root.querySelectorAll(':scope > .ml-devbar-head > .ml-devbar-tabbar > .ml-devbar-tab, :scope > .ml-devbar-body > .ml-devbar-panel').forEach(function (node) {
            node.classList.remove('is-active');
        });
    }

    function panelTitle(panel) {
        const root = panel.closest('.ml-devbar');
        const tab = root ? findTab(root, panel.dataset.mlDevbarKey) : null;
        const label = tab ? tab.querySelector('.ml-devbar-tab-label') : null;
        return label ? label.textContent.trim() : 'JSON';
    }

    /** panel extras are built when the panel is shown first - pages with long logs stay fast */
    function enhancePanel(panel) {
        if (panel.mlEnhanced) {
            return;
        }
        panel.mlEnhanced = true;
        if (typeof panel.mlRender === 'function') {
            panel.append(panel.mlRender());
        }
        panel.querySelectorAll('table[data-ml-devbar-filterable]').forEach(enhanceTable);
        // Session, Modul-Config, HTTP-Request: the JSON tree replaces the print_r / Kint dump
        const source = panel.querySelector(':scope > textarea.ml-devbar-json-source');
        const json = source ? parseJson(source.value) : {ok: false};
        if (json.ok) {
            Array.prototype.forEach.call(panel.children, function (child) {
                child.classList.add('ml-devbar-legacy');
            });
            panel.append(new JsonView({inline: true, title: panelTitle(panel), value: json.value}).element);
        }
        // Messages: every array cell (data, trace, ...) gets its own JSON tree instead of the Kint dump
        panel.querySelectorAll('td > textarea.ml-devbar-json-source').forEach(function (cellSource) {
            const cellJson = parseJson(cellSource.value);
            // the Ajax panel holds the sub panels of its requests, they enhance their own cells
            if (!cellJson.ok || cellSource.closest('.ml-devbar-panel') !== panel) {
                return;
            }
            // MLMessage::add() casts a JSON string to array(string): show the payload, not the wrapper
            const wrapped = Array.isArray(cellJson.value) && cellJson.value.length === 1 ? parseJson(cellJson.value[0]) : {ok: false};
            const cell = cellSource.parentNode;
            Array.prototype.forEach.call(cell.children, function (child) {
                child.classList.add('ml-devbar-legacy');
            });
            const message = cell.closest('tbody');
            const heading = message ? message.querySelector('th') : null;
            const column = cell.closest('tr').previousElementSibling;
            const columnHead = column ? column.cells[cell.cellIndex + 1] : null;
            const title = (heading ? heading.textContent.trim() : panelTitle(panel)) + (columnHead ? ' - ' + columnHead.textContent.trim() : '');
            cell.append(new JsonView({inline: true, title: title, value: wrapped.ok ? wrapped.value : cellJson.value}).element);
        });
    }

    /** filter, errors only and slowest first for the SQL / API request logs */
    function enhanceTable(table) {
        const rows = Array.prototype.filter.call(table.rows, function (row) {
            return row.querySelector('td') !== null;
        });
        if (rows.length === 0) {
            return;
        }
        rows.forEach(function (row, index) {
            row.mlIndex = index;
        });
        const errors = rows.filter(function (row) {
            return row.classList.contains('ml-devbar-error');
        }).length;
        const counter = el('span', {className: 'ml-devbar-count'});
        let sorted = false;
        let apply = null;
        const search = searchField('Filter ' + rows.length + ' rows', debounce(function () {
            apply();
        }, 150));
        const input = search.mlInput;
        const errorsField = toggleField('errors only (' + errors + ')', false, function () {
            apply();
        });
        const errorsOnly = errorsField.mlInput;
        apply = function () {
            const query = input.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach(function (row) {
                if (query !== '' && row.mlText === undefined) {
                    row.mlText = row.textContent.toLowerCase();
                }
                const show = (!errorsOnly.checked || row.classList.contains('ml-devbar-error')) && (query === '' || row.mlText.indexOf(query) !== -1);
                row.hidden = !show;
                visible += show ? 1 : 0;
            });
            counter.textContent = visible === rows.length ? rows.length + ' rows' : visible + ' / ' + rows.length + ' rows';
        };
        const sortButton = button('Slowest first', function () {
            sorted = !sorted;
            sortButton.classList.toggle('is-active', sorted);
            rows.slice().sort(function (a, b) {
                return sorted ? parseFloat(b.dataset.mlDevbarTime || 0) - parseFloat(a.dataset.mlDevbarTime || 0) : a.mlIndex - b.mlIndex;
            }).forEach(function (row) {
                row.parentNode.append(row);
            });
        });
        table.before(el('div', {className: 'ml-devbar-toolbar'}, [
            search,
            errors > 0 ? errorsField : null,
            rows[0].dataset.mlDevbarTime !== undefined ? sortButton : null,
            counter
        ]));
        apply();
    }

    /** one floating Copy / Maximize toolbar for every [data-ml-devbar-copy] and .ml-devbar-json */
    const HoverTools = {
        box: null,
        target: null,
        timer: null,
        init(root) {
            this.copyButton = button('Copy', this.copy.bind(this));
            this.viewButton = button('Maximize', this.view.bind(this), {title: 'Maximize this content'});
            this.box = el('div', {className: 'ml-devbar-hovertools', hidden: true}, [this.copyButton, this.viewButton]);
            // inside the bar (position: fixed): hovering the tools does not end a hover preview
            root.append(this.box);
            root.addEventListener('mouseover', this.onOver.bind(this));
            root.addEventListener('mouseleave', this.hide.bind(this));
            document.addEventListener('scroll', this.hide.bind(this), true);
        },
        onOver(event) {
            if (this.box.contains(event.target)) {
                clearTimeout(this.timer);
                return;
            }
            const target = event.target.closest('[data-ml-devbar-copy], .ml-devbar-json');
            if (target) {
                this.show(target);
            } else if (this.target) {
                clearTimeout(this.timer);
                this.timer = setTimeout(this.hide.bind(this), 250);
            }
        },
        show(target) {
            clearTimeout(this.timer);
            this.target = target;
            this.box.hidden = false;
            const rect = target.getBoundingClientRect();
            this.box.style.top = Math.max(rect.top + 2, 0) + 'px';
            this.box.style.left = Math.max(rect.right - this.box.offsetWidth - 18, rect.left) + 'px';
        },
        hide() {
            if (this.box) {
                this.box.hidden = true;
            }
            this.target = null;
        },
        text() {
            return this.target.value !== undefined ? this.target.value : this.target.textContent.trim();
        },
        copy(event) {
            if (this.target) {
                const json = this.target.classList.contains('ml-devbar-json') ? parseJson(this.text()) : {ok: false};
                copyWithFeedback(event.currentTarget, json.ok ? JSON.stringify(json.value, null, 2) : this.text());
            }
        },
        view() {
            if (this.target) {
                const panel = this.target.closest('.ml-devbar-panel');
                Viewer.openText(this.target.dataset.mlDevbarTitle || (panel ? panelTitle(panel) : 'JSON'), this.text());
                this.hide();
            }
        }
    };

    // ------------------------------------------------------------------ ajax requests

    function mlParams(object) {
        const params = {};
        if (object && typeof object === 'object' && object.ml && typeof object.ml === 'object') {
            Object.keys(object.ml).forEach(function (key) {
                if (typeof object.ml[key] !== 'object') {
                    params[key] = String(object.ml[key]);
                }
            });
        }
        return params;
    }

    function createEntry(meta, response) {
        const split = splitResponse(response.text || '');
        let debugBar = null;
        if (split.json && typeof split.json === 'object' && split.json[DEBUG_KEY]) {
            debugBar = split.json[DEBUG_KEY];
            delete split.json[DEBUG_KEY];
        }
        const browserRequest = {query: queryToObject(meta.url), body: bodyToObject(meta.body)};
        const params = Object.assign({}, mlParams(browserRequest.query), mlParams(browserRequest.body));
        const bar = debugBar || {};
        const controller = bar.controller || params.controller || '';
        const method = bar.method || params.method || '';
        const action = bar.action || params.action || '';
        let base = controller;
        if (base === '') {
            try {
                base = new URL(meta.url, window.location.href).pathname;
            } catch (e) {
                base = String(meta.url);
            }
        }
        const title = base + (method ? '::' + method + '()' : '') + (action ? ' \u25B8 ' + action : '');
        const entry = {
            source: meta.source,
            method: (meta.method || 'GET').toUpperCase(),
            url: meta.url,
            startedAt: meta.startedAt,
            duration: response.end - meta.start,
            status: response.status,
            statusText: response.statusText || '',
            transportError: response.error || '',
            browserRequest: browserRequest,
            json: split.json,
            prefix: split.prefix,
            raw: split.json === undefined ? (response.text || '') : '',
            debugBar: debugBar,
            title: title
        };
        // failed: no answer, http error or {"success": false}
        entry.error = entry.transportError !== '' || !entry.status || entry.status >= 400
            || (entry.json !== null && typeof entry.json === 'object' && entry.json.success === false);
        // answered, but with php output before the JSON, no JSON, or a failed query / api request on the server
        entry.warning = !entry.error && (entry.prefix !== '' || (entry.json === undefined && entry.raw.trim() !== '')
            || !!(debugBar && /^\s*<div[^>]*\bml-devbar-has-errors\b/.test(debugBar.html || '')));
        entry.searchText = [entry.title, entry.url, entry.method, entry.status, entry.source, action].join(' ').toLowerCase();
        return entry;
    }

    function requestView(entry, serverRequest) {
        const request = {method: entry.method, url: entry.url};
        if (serverRequest) {
            // what php received - masked like every other debug bar panel
            request.controller = serverRequest.Controller;
            request.request = expandJsonStrings(serverRequest.Request);
        } else {
            if (entry.browserRequest.query !== undefined) {
                request.query = entry.browserRequest.query;
            }
            if (entry.browserRequest.body !== undefined) {
                request.body = entry.browserRequest.body;
            }
        }
        const view = new JsonView({inline: true, title: entry.title + ' - Request', value: request});
        return el('div', {}, [
            serverRequest ? null : el('p', {className: 'ml-devbar-muted', text: 'As sent by the browser - the response carries no debug data of the server.'}),
            view.element
        ]);
    }

    function responseView(entry) {
        const nodes = [];
        if (entry.transportError !== '') {
            nodes.push(el('div', {className: 'ml-devbar-alert', text: 'Request failed: ' + entry.transportError}));
        }
        if (entry.prefix !== '') {
            nodes.push(el('div', {className: 'ml-devbar-alert is-warning'}, [
                el('strong', {text: 'Output before the JSON (php notices, debug output):'}),
                el('pre', {'data-ml-devbar-copy': true, text: entry.prefix})
            ]));
        }
        nodes.push(new JsonView({inline: true, title: entry.title + ' - Response', value: entry.json, text: entry.raw}).element);
        return el('div', {}, nodes);
    }

    function addSubPanel(root, key, title, badge, stateClass, render) {
        const tab = el('button', {type: 'button', role: 'tab', className: 'ml-devbar-tab' + (stateClass ? ' ' + stateClass : ''), 'data-ml-devbar-key': key}, [
            el('span', {className: 'ml-devbar-tab-label', text: title}),
            el('span', {className: 'ml-devbar-badge', text: badge})
        ]);
        const panel = el('section', {className: 'ml-devbar-panel', role: 'tabpanel', 'data-ml-devbar-key': key});
        panel.mlRender = render;
        root.querySelector(':scope > .ml-devbar-head > .ml-devbar-tabbar').prepend(tab);
        root.querySelector(':scope > .ml-devbar-body').prepend(panel);
    }

    function buildDetail(entry) {
        let root = null;
        if (entry.debugBar && entry.debugBar.html) {
            const holder = document.createElement('div');
            holder.innerHTML = entry.debugBar.html;
            root = holder.querySelector('.ml-devbar');
        }
        if (!root) {
            root = el('div', {className: 'ml-devbar ml-devbar-sub'}, [
                el('div', {className: 'ml-devbar-head'}, [el('div', {className: 'ml-devbar-tabbar', role: 'tablist'})]),
                el('div', {className: 'ml-devbar-body'})
            ]);
        }
        // the server's HTTP-Request panel becomes the Request tab
        let serverRequest = null;
        const httpPanel = root.querySelector(':scope > .ml-devbar-body > .ml-devbar-panel[data-ml-devbar-key="http-request"]');
        const httpSource = httpPanel ? httpPanel.querySelector('textarea.ml-devbar-json-source') : null;
        const httpJson = httpSource ? parseJson(httpSource.value) : {ok: false};
        if (httpJson.ok) {
            serverRequest = httpJson.value;
            findTab(root, 'http-request').remove();
            httpPanel.remove();
        }
        addSubPanel(root, 'request', 'Request', '', '', function () {
            return requestView(entry, serverRequest);
        });
        addSubPanel(root, 'response', 'Response', entry.status ? String(entry.status) : 'failed', entry.error ? 'ml-devbar-error' : entry.warning ? 'ml-devbar-warning' : 'ml-devbar-ok', function () {
            return responseView(entry);
        });
        return el('div', {className: 'ml-devbar-ajax-entry'}, [
            el('div', {className: 'ml-devbar-ajax-summary'}, [
                el('div', {className: 'ml-devbar-ajax-headline'}, [
                    el('strong', {text: entry.title}),
                    el('span', {className: 'ml-devbar-muted', text: [
                        entry.method,
                        entry.status ? (entry.status + ' ' + entry.statusText).trim() : 'no response',
                        formatMs(entry.duration),
                        entry.startedAt.toLocaleTimeString(),
                        entry.source
                    ].join(' \u00B7 ')})
                ]),
                el('div', {className: 'ml-devbar-ajax-urlrow'}, [
                    el('span', {className: 'ml-devbar-url', text: readableUrl(entry.url)}),
                    el('button', {
                        type: 'button',
                        className: 'ml-devbar-icon',
                        title: 'Copy URL',
                        'aria-label': 'Copy URL',
                        onclick: function (event) {
                            copyWithFeedback(event.currentTarget, readableUrl(entry.url));
                        }
                    }, [icon('copy')])
                ])
            ]),
            root
        ]);
    }

    const AjaxPanel = {
        entries: [],
        selectedId: null,
        sequence: 0,
        list: null,
        init(mount) {
            this.follow = store.get('ajaxFollow', true);
            const search = searchField('Filter: controller, action, url, status', debounce(this.applyFilter.bind(this), 120));
            this.filterInput = search.mlInput;
            const problems = toggleField('Problems only', false, this.applyFilter.bind(this), 'Failed requests and requests with warnings');
            this.errorsOnly = problems.mlInput;
            const follow = toggleField('Follow latest', this.follow, function () {
                this.follow = this.followBox.checked;
                store.set('ajaxFollow', this.follow);
            }.bind(this), 'Select every new request');
            this.followBox = follow.mlInput;
            this.counter = el('span', {className: 'ml-devbar-count'});
            this.list = el('ol', {className: 'ml-devbar-ajax-list', tabindex: '0', onclick: this.onListClick.bind(this), onkeydown: this.onListKey.bind(this)});
            this.detail = el('div', {className: 'ml-devbar-ajax-detail'});
            mount.append(
                el('div', {className: 'ml-devbar-toolbar'}, [
                    search,
                    follow,
                    problems,
                    button('Clear', this.clear.bind(this), {title: 'Remove all requests (double-click on the Ajax tab does the same)'}),
                    this.counter
                ]),
                el('div', {className: 'ml-devbar-ajax-split'}, [this.list, this.detail])
            );
            this.entries.forEach(function (entry) {
                this.list.prepend(this.renderItem(entry));
            }.bind(this));
            this.selectLatest();
            this.update();
        },
        add(entry) {
            entry.id = ++this.sequence;
            this.entries.push(entry);
            while (this.entries.length > MAX_AJAX_ENTRIES) {
                const index = this.entries.findIndex(function (old) {
                    return old.id !== this.selectedId;
                }.bind(this));
                this.remove(this.entries[index].id, true);
            }
            const rendered = !!this.list;
            const jump = entry.jump = !!(entry.debugBar && /\bdata-ml-devbar-open\b/.test(entry.debugBar.html || ''));
            if (jump) {
                Bar.open('ajax'); // renders the list on first use, with this entry in it
            }
            if (!rendered) {
                return;
            }
            const item = this.renderItem(entry);
            this.list.prepend(item);
            this.applyFilterTo(item, entry);
            // a request hidden by the filter (e.g. do_keepalive) never takes the view, and neither
            // does one that follows a debug upload: the product list reloads 300 ms after it
            const held = (this.find(this.selectedId) || {}).jump;
            if (jump || (this.follow && !item.hidden && !held) || this.selectedId === null) {
                this.select(entry.id);
            }
            this.update();
            Bar.flashAjaxTab();
        },
        find(id) {
            return this.entries.find(function (entry) {
                return entry.id === id;
            }) || null;
        },
        renderItem(entry) {
            const status = entry.transportError !== '' || !entry.status ? 'ERR' : String(entry.status);
            return el('li', {
                className: 'ml-devbar-ajax-item' + (entry.error ? ' is-error' : entry.warning ? ' is-warning' : ''),
                'data-id': entry.id,
                title: readableUrl(entry.url)
            }, [
                el('span', {className: 'ml-devbar-ajax-status', text: status}),
                el('span', {className: 'ml-devbar-ajax-title', text: entry.title}),
                el('span', {className: 'ml-devbar-ajax-meta', text: [entry.method, formatMs(entry.duration), entry.startedAt.toLocaleTimeString(), entry.source].join(' \u00B7 ')}),
                el('button', {type: 'button', className: 'ml-devbar-ajax-remove', title: 'Remove', text: '\u00D7'})
            ]);
        },
        itemOf(id) {
            return this.list ? this.list.querySelector('[data-id="' + id + '"]') : null;
        },
        select(id) {
            const entry = this.find(id);
            if (!entry || !this.list) {
                return;
            }
            this.selectedId = id;
            this.list.querySelectorAll('.is-active').forEach(function (item) {
                item.classList.remove('is-active');
            });
            const item = this.itemOf(id);
            if (item) {
                item.classList.add('is-active');
                // not scrollIntoView(): that may scroll the page behind the fixed bar
                if (item.offsetTop < this.list.scrollTop) {
                    this.list.scrollTop = item.offsetTop;
                } else if (item.offsetTop + item.offsetHeight > this.list.scrollTop + this.list.clientHeight) {
                    this.list.scrollTop = item.offsetTop + item.offsetHeight - this.list.clientHeight;
                }
            }
            if (!entry.node) {
                entry.node = buildDetail(entry);
            }
            this.detail.replaceChildren(entry.node);
            // keep the sub panel the developer looked at last, e.g. SQL-Log of each request
            const root = entry.node.querySelector('.ml-devbar-sub');
            const openMessage = root.querySelector('[data-ml-devbar-open]');
            if (!(openMessage && activate(root, 'messages')) && !activate(root, store.get('ajaxTab', 'response'))) {
                activate(root, 'response');
            }
            if (openMessage) {
                openMessage.scrollIntoView({block: 'start'});
            }
        },
        selectLatest() {
            if (this.entries.length) {
                this.select(this.entries[this.entries.length - 1].id);
            } else if (this.detail) {
                this.detail.replaceChildren(el('p', {className: 'ml-devbar-empty', text: 'No ajax request yet. jqml ajax and magnalister fetch() requests (React attribute matching) appear here.'}));
            }
        },
        remove(id, silent) {
            const index = this.entries.findIndex(function (entry) {
                return entry.id === id;
            });
            if (index === -1) {
                return;
            }
            this.entries.splice(index, 1);
            const item = this.itemOf(id);
            if (item) {
                item.remove();
            }
            if (this.selectedId === id) {
                this.selectedId = null;
                if (!silent) {
                    this.selectLatest();
                }
            }
            if (!silent) {
                this.update();
            }
        },
        clear() {
            this.entries = [];
            this.selectedId = null;
            if (this.list) {
                this.list.textContent = '';
                this.selectLatest();
                this.update();
            }
        },
        onListClick(event) {
            const item = event.target.closest('.ml-devbar-ajax-item');
            if (!item) {
                return;
            }
            if (event.target.closest('.ml-devbar-ajax-remove')) {
                this.remove(Number(item.dataset.id));
            } else {
                // reading an older request: new ones must not take the view away
                this.follow = false;
                this.followBox.checked = false;
                this.select(Number(item.dataset.id));
            }
        },
        onListKey(event) {
            if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
                return;
            }
            const items = Array.prototype.filter.call(this.list.children, function (item) {
                return !item.hidden;
            });
            const current = items.indexOf(this.itemOf(this.selectedId));
            const next = items[Math.min(Math.max(current + (event.key === 'ArrowDown' ? 1 : -1), 0), items.length - 1)];
            if (next) {
                this.select(Number(next.dataset.id));
            }
            event.preventDefault();
        },
        applyFilterTo(item, entry) {
            const query = this.filterInput.value.trim().toLowerCase();
            item.hidden = (this.errorsOnly.checked && !entry.error && !entry.warning) || (query !== '' && entry.searchText.indexOf(query) === -1);
        },
        applyFilter() {
            this.entries.forEach(function (entry) {
                const item = this.itemOf(entry.id);
                if (item) {
                    this.applyFilterTo(item, entry);
                }
            }.bind(this));
        },
        update() {
            const errors = this.entries.filter(function (entry) {
                return entry.error;
            }).length;
            const warnings = this.entries.filter(function (entry) {
                return entry.warning;
            }).length;
            this.counter.replaceChildren(
                this.entries.length + (this.entries.length === 1 ? ' request' : ' requests'),
                errors ? ' \u00B7 ' : '',
                errors ? el('span', {className: 'is-error', text: errors + ' failed'}) : '',
                warnings ? ' \u00B7 ' : '',
                warnings ? el('span', {className: 'is-warning', text: warnings + (warnings === 1 ? ' warning' : ' warnings')}) : ''
            );
            Bar.setAjaxBadge(this.entries.length ? this.entries.length + (errors ? ' \u00B7 ' + errors + ' failed' : '') : '', errors);
        }
    };

    // ------------------------------------------------------------------ capture

    let capturing = true; // until the DOM tells whether the debug bar is there
    const pending = [];

    function record(meta, response) {
        if (!capturing) {
            return;
        }
        try {
            const entry = createEntry(meta, response);
            if (Bar.root) {
                AjaxPanel.add(entry);
            } else {
                pending.push(entry);
            }
        } catch (e) {
            // the debug bar never breaks a request
            if (window.console) {
                console.warn('magnalister debug bar:', e);
            }
        }
    }

    function now() {
        return window.performance ? window.performance.now() : Date.now();
    }

    if ($ && typeof $.fn === 'object') {
        $(document).on('ajaxSend', function (event, xhr, settings) {
            if (capturing) {
                xhr.mlDevBar = {source: 'jqml', method: settings.type, url: settings.url, body: settings.data, start: now(), startedAt: new Date()};
            }
        });
        $(document).on('ajaxComplete', function (event, xhr) {
            if (xhr.mlDevBar) {
                record(xhr.mlDevBar, {status: xhr.status, statusText: xhr.statusText, text: xhr.responseText, end: now(), error: xhr.status === 0 ? 'no response (' + xhr.statusText + ')' : ''});
            }
        });
    }

    // fetch() is not seen by the jqml ajax events: wrap it for magnalister requests
    const nativeFetch = window.fetch;
    if (typeof nativeFetch === 'function' && !nativeFetch.mlDevBar) {
        const devBarFetch = function (input, init) {
            const result = nativeFetch.apply(window, arguments);
            if (!capturing) {
                return result;
            }
            try {
                const request = typeof Request !== 'undefined' && input instanceof Request ? input : null;
                const meta = {
                    source: 'fetch',
                    method: (init && init.method) || (request ? request.method : 'GET'),
                    url: request ? request.url : String(input),
                    body: init ? init.body : undefined,
                    start: now(),
                    startedAt: new Date()
                };
                const bodyText = typeof meta.body === 'string' ? meta.body : meta.body instanceof URLSearchParams ? meta.body.toString() : '';
                const isMagnalister = isMagnalisterFields(meta.url) || isMagnalisterFields(bodyText)
                    || (typeof FormData !== 'undefined' && meta.body instanceof FormData && Array.from(meta.body.keys()).some(function (key) {
                        return key.indexOf('ml[') === 0;
                    }));
                const sameOrigin = new URL(meta.url, window.location.href).origin === window.location.origin;
                if (isMagnalister || sameOrigin) {
                    result.then(function (response) {
                        const type = response.headers.get('content-type') || '';
                        if (!isMagnalister && type.indexOf('json') === -1) {
                            return;
                        }
                        response.clone().text().then(function (text) {
                            // other same-origin requests are only listed with debug data of magnalister
                            if (isMagnalister || text.indexOf('"' + DEBUG_KEY + '"') !== -1) {
                                record(meta, {status: response.status, statusText: response.statusText, text: text, end: now()});
                            }
                        }, function () {
                        });
                    }, function (error) {
                        if (isMagnalister) {
                            record(meta, {status: 0, text: '', end: now(), error: String(error && error.message || error)});
                        }
                    });
                }
            } catch (e) {
                // never get in the way of the request
            }
            return result;
        };
        devBarFetch.mlDevBar = true;
        window.fetch = devBarFetch;
    }

    // ------------------------------------------------------------------ main bar

    /**
     * Closed: the round </> button (summary pill on hover, red badge with the problem count).
     * Open: floating panel - pick tabs, drag the bottom edge for the height, maximize.
     */
    const Bar = {
        root: null,
        body: null,
        fab: null,
        serverProblems: 0,
        init(root) {
            this.root = root;
            this.body = root.querySelector(':scope > .ml-devbar-body');
            this.fab = root.querySelector(':scope > .ml-devbar-fab');
            this.serverProblems = parseInt(root.dataset.mlDevbarProblems || '0', 10) || 0;
            const height = store.get('height', null);
            if (height) {
                this.body.style.height = height + 'px';
            }
            root.classList.toggle('is-maximized', store.get('maximized', false) === true);
            const grip = el('div', {className: 'ml-devbar-resize', title: 'Drag to resize'});
            grip.addEventListener('pointerdown', this.startResize.bind(this));
            root.append(grip);
            root.addEventListener('click', this.onClick.bind(this));
            root.addEventListener('dblclick', function (event) {
                const tab = event.target.closest('.ml-devbar-tab');
                if (tab && tab.dataset.mlDevbarKey === 'ajax' && tab.closest('.ml-devbar') === root) {
                    AjaxPanel.clear();
                }
            });
            document.addEventListener('keydown', this.onKey.bind(this));
            const mount = root.querySelector('[data-ml-devbar-ajax]');
            if (mount) {
                AjaxPanel.init(mount);
            }
            pending.splice(0).forEach(function (entry) {
                AjaxPanel.add(entry);
            });
            this.updateProblems(0);
            const open = root.dataset.mlDevbarPinned || store.get('open', null);
            if (open && findTab(root, open)) {
                this.open(open);
            }
        },
        isOpen() {
            return this.root.classList.contains('is-open');
        },
        defaultKey() {
            const last = store.get('last', null);
            if (last && findTab(this.root, last)) {
                return last;
            }
            const tab = tabsOf(this.root)[0];
            return tab ? tab.dataset.mlDevbarKey : null;
        },
        open(key) {
            this.root.classList.add('is-open');
            key = key || activeKey(this.root) || this.defaultKey();
            activate(this.root, key);
            store.set('open', key);
            store.set('last', key);
        },
        close() {
            HoverTools.hide();
            this.root.classList.remove('is-open');
            store.set('open', null);
            if (this.fab) {
                this.fab.focus({preventScroll: true});
            }
        },
        ensureOpen() {
            if (this.root && !this.isOpen()) {
                this.open();
            }
        },
        toggle() {
            if (this.isOpen()) {
                this.close();
            } else {
                this.open();
            }
        },
        toggleMaximize() {
            const maximized = !this.root.classList.contains('is-maximized');
            this.root.classList.toggle('is-maximized', maximized);
            store.set('maximized', maximized);
            this.ensureOpen();
        },
        openAjax() {
            if (findTab(this.root, 'ajax')) {
                this.open('ajax');
                AjaxPanel.selectLatest();
            }
        },
        onClick(event) {
            const tab = event.target.closest('.ml-devbar-tab');
            if (tab) {
                const root = tab.closest('.ml-devbar');
                const key = tab.dataset.mlDevbarKey;
                if (root === this.root) {
                    this.open(key);
                } else {
                    activate(root, key);
                    if (root.closest('.ml-devbar-ajax')) {
                        store.set('ajaxTab', key);
                    }
                }
                return;
            }
            const action = event.target.closest('[data-ml-devbar-action]');
            const name = action ? action.dataset.mlDevbarAction : '';
            if (name === 'open') {
                this.open();
            } else if (name === 'close') {
                this.close();
            } else if (name === 'maximize') {
                this.toggleMaximize();
            }
        },
        onKey(event) {
            if (event.key === 'Escape') {
                if (Viewer.isOpen()) {
                    Viewer.close();
                    event.preventDefault();
                } else if (this.isOpen() && this.root.contains(document.activeElement)) {
                    this.close();
                    event.preventDefault();
                }
                return;
            }
            if (!event.altKey || !event.shiftKey || event.ctrlKey || event.metaKey) {
                return;
            }
            if (event.code === 'KeyD') {
                this.toggle();
            } else if (event.code === 'KeyA') {
                this.openAjax();
            } else if (event.code === 'KeyM') {
                this.toggleMaximize();
            } else {
                return;
            }
            event.preventDefault();
        },
        startResize(event) {
            if (event.button !== 0) {
                return;
            }
            event.preventDefault();
            const grip = event.currentTarget;
            const startY = event.clientY;
            const startHeight = this.body.getBoundingClientRect().height;
            const maxHeight = window.innerHeight - 100;
            const move = function (moveEvent) {
                this.body.style.height = Math.round(Math.min(Math.max(startHeight + moveEvent.clientY - startY, 120), maxHeight)) + 'px';
            }.bind(this);
            const stop = function () {
                grip.removeEventListener('pointermove', move);
                grip.removeEventListener('pointerup', stop);
                grip.removeEventListener('pointercancel', stop);
                store.set('height', parseInt(this.body.style.height, 10) || null);
            }.bind(this);
            grip.setPointerCapture(event.pointerId);
            grip.addEventListener('pointermove', move);
            grip.addEventListener('pointerup', stop);
            grip.addEventListener('pointercancel', stop);
        },
        /** red badge on the closed button: failed queries / api requests of the page plus failed ajax requests */
        updateProblems(ajaxFailed) {
            if (!this.fab) {
                return;
            }
            const problems = this.serverProblems + ajaxFailed;
            const badge = this.fab.querySelector('.ml-devbar-fab-badge');
            const failed = this.fab.querySelector('.ml-devbar-fab-failed');
            badge.textContent = problems > 99 ? '99+' : String(problems);
            badge.hidden = problems === 0;
            failed.textContent = problems + ' failed';
            failed.hidden = problems === 0;
            this.fab.setAttribute('aria-label', 'Open the debug bar' + (problems ? ', ' + problems + ' failed' : ''));
        },
        setAjaxBadge(text, failed) {
            const tab = findTab(this.root, 'ajax');
            if (tab) {
                tab.querySelector('.ml-devbar-badge').textContent = text;
                tab.classList.toggle('ml-devbar-error', failed > 0);
            }
            this.updateProblems(failed);
        },
        flashAjaxTab() {
            const tab = findTab(this.root, 'ajax');
            if (tab) {
                tab.classList.remove('is-new');
                void tab.offsetWidth; // restart the animation
                tab.classList.add('is-new');
            }
        }
    };

    function start() {
        const root = document.getElementById('devBar');
        if (!root || !root.classList.contains('ml-devbar')) {
            capturing = false;
            pending.length = 0;
            return;
        }
        Bar.init(root);
        HoverTools.init(root);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})(window.jqml);
