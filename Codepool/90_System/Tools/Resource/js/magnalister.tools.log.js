/* Filesystem log explorer. Deliberately independent of the floating Devbar's lifecycle. */
(function () {
    'use strict';

    /** @typedef {{line:number, offset:number, date:string, isodate:(string|null), build:string, process:string, data:string}} LogEntry */
    /** @typedef {{entries:LogEntry[], oldest:LogEntry[], total:number, remaining:number, before:number|null, snapshot:string, logtimezone:string, errors:string[]}} LogResult */

    /** The log stores the server's wall clock (often UTC); show it in the viewer's timezone. */
    function localDate(entry) {
        const date = entry.isodate ? new Date(entry.isodate) : null;
        if (!date || isNaN(date.getTime()) || !window.mlPreparedTimestamp) { return entry.date; }
        return window.mlPreparedTimestamp.formatLocalSeconds(date);
    }

    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    function button(text, action, handler) {
        const node = element('button', '', text);
        node.type = 'button';
        node.dataset.action = action;
        node.addEventListener('click', handler);
        return node;
    }

    /** Preserve the original numeric lexeme, including integers outside JavaScript's safe range. */
    class JsonNumber {
        constructor(text) { this.text = text; }
    }

    function isCollection(value) {
        return value !== null && typeof value === 'object' && !(value instanceof JsonNumber);
    }

    function valueText(value) {
        if (value instanceof JsonNumber) { return value.text; }
        return typeof value === 'string' ? JSON.stringify(value) : String(value);
    }

    /** Validate first, then retain numeric tokens and object keys without coercing their values. */
    function parseData(text) {
        try {
            JSON.parse(text);
            const tokens = text.match(/"(?:\\.|[^"\\])*"|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?|true|false|null|[{}\[\]:,]/g) || [];
            let position = 0;
            function read() {
                const token = tokens[position++];
                if (token === '{' || token === '[') {
                    const array = token === '[';
                    const result = array ? [] : Object.create(null);
                    const end = array ? ']' : '}';
                    while (tokens[position] !== end) {
                        const key = array ? result.length : JSON.parse(tokens[position++]);
                        if (!array) { position++; } // colon, already validated by JSON.parse
                        result[key] = read();
                        if (tokens[position] === ',') { position++; }
                    }
                    position++;
                    return result;
                }
                if (token[0] === '"') { return JSON.parse(token); }
                if (token === 'null') { return null; }
                if (token === 'true' || token === 'false') { return token === 'true'; }
                return new JsonNumber(token);
            }
            const value = read();
            // Format source tokens, preserving duplicate keys, key order and exact numbers for copying.
            let pretty = '';
            let depth = 0;
            tokens.forEach(function (token, index) {
                if (token === '{' || token === '[') {
                    pretty += token;
                    if (tokens[index + 1] !== '}' && tokens[index + 1] !== ']') { depth++; pretty += '\n' + '  '.repeat(depth); }
                } else if (token === '}' || token === ']') {
                    if (tokens[index - 1] !== '{' && tokens[index - 1] !== '[') { depth--; pretty += '\n' + '  '.repeat(depth); }
                    pretty += token;
                } else if (token === ',') { pretty += ',\n' + '  '.repeat(depth); }
                else if (token === ':') { pretty += ': '; }
                else { pretty += token; }
            });
            return {valid: true, value: value, pretty: pretty};
        } catch (error) {
            return {valid: false, value: undefined, pretty: text};
        }
    }

    function serializeNode(value, depth) {
        if (!isCollection(value)) { return valueText(value); }
        const array = Array.isArray(value);
        const keys = Object.keys(value);
        if (!keys.length) { return array ? '[]' : '{}'; }
        const indent = '  '.repeat(depth + 1);
        return (array ? '[' : '{') + '\n' + keys.map(function (key) {
            return indent + (array ? '' : JSON.stringify(key) + ': ') + serializeNode(value[key], depth + 1);
        }).join(',\n') + '\n' + '  '.repeat(depth) + (array ? ']' : '}');
    }

    async function copyText(text, trigger) {
        try {
            try {
                if (!navigator.clipboard || !navigator.clipboard.writeText) { throw new Error('Clipboard unavailable'); }
                await navigator.clipboard.writeText(text);
            } catch (error) {
                const previous = document.activeElement;
                const field = element('textarea', 'ml-log-clipboard');
                field.value = text;
                trigger.closest('#ml-log-explorer').append(field);
                field.select();
                let copied = false;
                try { copied = document.execCommand('copy'); }
                finally { field.remove(); if (previous) { previous.focus(); } }
                if (!copied) { throw new Error('Clipboard access was denied. Select the formatted text to copy it.'); }
            }
            trigger.textContent = 'Copied';
            trigger.setAttribute('aria-label', 'Copied to clipboard');
        } catch (error) {
            trigger.textContent = 'Copy failed';
            trigger.setAttribute('aria-label', error.message);
            trigger.title = error.message;
        }
    }

    class DataView {
        constructor(source, maximize) {
            this.source = source === null ? '(Invalid UTF-8 data)' : String(source);
            this.parsed = parseData(this.source);
            this.mode = this.parsed.valid ? 'tree' : 'raw';
            this.query = '';
            this.openDepth = 1;
            this.element = element('div', 'ml-log-data');
            const toolbar = element('div', 'ml-log-data-toolbar');
            this.treeButton = button('Tree', 'tree', this.setMode.bind(this, 'tree'));
            this.rawButton = button('Formatted', 'raw', this.setMode.bind(this, 'raw'));
            this.filter = element('input');
            this.filter.type = 'search';
            this.filter.placeholder = 'Filter data keys or values';
            this.filter.setAttribute('aria-label', 'Filter data keys or values');
            this.filter.addEventListener('input', this.filterData.bind(this));
            this.collapseButton = button('Collapse', 'collapse', this.collapse.bind(this));
            const copy = button('Copy data', 'copy-data', function (event) { copyText(this.parsed.pretty, event.currentTarget); }.bind(this));
            toolbar.append(this.treeButton, this.rawButton, this.filter, this.collapseButton, copy);
            if (maximize) { toolbar.append(button('Maximize', 'maximize', maximize)); }
            this.content = element('div', 'ml-log-data-content');
            this.element.append(toolbar, this.content);
            this.render();
        }

        setMode(mode) { this.mode = mode; this.render(); }
        filterData() { this.query = this.filter.value.trim().toLowerCase(); this.render(); }
        collapse() { this.openDepth = 0; this.query = ''; this.filter.value = ''; this.render(); }

        includes(value, key) {
            if (!this.query || String(key).toLowerCase().includes(this.query)) { return true; }
            if (isCollection(value)) {
                return Object.keys(value).some(function (child) { return this.includes(value[child], child); }.bind(this));
            }
            return valueText(value).toLowerCase().includes(this.query);
        }

        treeNode(value, key, depth, path) {
            if (!isCollection(value)) {
                const row = element('div', 'ml-log-leaf');
                row.append(element('span', 'ml-log-key', key === '' ? '' : key + ': '));
                const type = value instanceof JsonNumber ? 'number' : value === null ? 'null' : typeof value;
                const multiline = typeof value === 'string' && /[\r\n]/.test(value);
                if (multiline) {
                    row.append(button('Copy text', 'copy-text', function (event) { copyText(value, event.currentTarget); }));
                }
                // Display decoded line breaks, while JSON serialization keeps the original escaping.
                row.append(element('span', 'ml-log-value is-' + type + (multiline ? ' is-multiline' : ''), multiline ? value : valueText(value)));
                row.title = path;
                return row;
            }
            const group = element('details', 'ml-log-tree-node');
            const keys = Object.keys(value);
            const summary = element('summary');
            summary.append(element('span', 'ml-log-key', key === '' ? '' : key + ': '), element('span', 'ml-log-type', (Array.isArray(value) ? 'Array [' : 'Object {') + keys.length + (Array.isArray(value) ? ']' : '}')));
            summary.title = path;
            summary.append(button('Copy', 'copy-node', function (event) {
                event.preventDefault(); event.stopPropagation(); copyText(serializeNode(value, 0), event.currentTarget);
            }));
            const children = element('div', 'ml-log-tree-children');
            group.append(summary, children);
            let rendered = false;
            const renderChildren = function () {
                if (rendered) { return; }
                rendered = true;
                // A matching parent reveals its children; a child match reveals only relevant branches.
                const showAll = !this.query || String(key).toLowerCase().includes(this.query);
                const visible = keys.filter(function (child) { return showAll || this.includes(value[child], child); }.bind(this));
                let position = 0;
                const more = button('More fields', 'more-fields', function () { more.remove(); appendBatch(); });
                const appendBatch = function () {
                    const end = Math.min(position + 100, visible.length);
                    for (; position < end; position++) {
                        const child = visible[position];
                        children.append(this.treeNode(value[child], child, depth + 1, path + '[' + JSON.stringify(child) + ']'));
                    }
                    if (position < visible.length) { more.textContent = 'More fields (' + (visible.length - position) + ' remaining)'; children.append(more); }
                }.bind(this);
                appendBatch();
            }.bind(this);
            group.addEventListener('toggle', function () { if (group.open) { renderChildren(); } });
            if (depth < this.openDepth || this.query !== '') { group.open = true; renderChildren(); }
            return group;
        }

        render() {
            this.content.replaceChildren();
            const tree = this.parsed.valid && this.mode === 'tree';
            this.treeButton.hidden = !this.parsed.valid;
            this.rawButton.hidden = !this.parsed.valid;
            this.filter.hidden = !tree;
            this.collapseButton.hidden = !tree;
            this.treeButton.setAttribute('aria-pressed', String(tree));
            this.rawButton.setAttribute('aria-pressed', String(!tree));
            if (!tree) { this.content.append(element('pre', 'ml-log-raw', this.parsed.pretty)); return; }
            if (this.includes(this.parsed.value, '')) {
                this.content.append(this.treeNode(this.parsed.value, '', 0, '$'));
            } else { this.content.append(element('p', 'ml-log-muted', 'No matching keys or values.')); }
        }
    }

    class LogExplorer {
        constructor(root) {
            this.root = root;
            this.form = root.querySelector('[data-log-form]');
            this.results = root.querySelector('[data-log-results]');
            this.gap = root.querySelector('[data-log-gap]');
            this.moreButton = root.querySelector('[data-action="more"]');
            this.status = root.querySelector('[data-log-status]');
            this.errors = root.querySelector('[data-log-errors]');
            this.modal = root.querySelector('[data-log-modal]');
            this.modalBody = root.querySelector('[data-log-modal-body]');
            this.requestSequence = 0;
            this.requestController = null;
            const timezone = this.form.querySelector('[data-log-timezone]');
            try { timezone.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (error) { timezone.value = ''; }
            this.activeFilters = new URLSearchParams(new FormData(this.form));
            this.handleClick = this.onClick.bind(this);
            this.handleKey = this.onKey.bind(this);
            this.handleSubmit = this.onSubmit.bind(this);
            this.handleDirty = this.onDirty.bind(this);
            this.handlePageHide = this.onPageHide.bind(this);
            root.addEventListener('click', this.handleClick);
            this.form.addEventListener('submit', this.handleSubmit);
            this.form.addEventListener('input', this.handleDirty);
            this.form.addEventListener('change', this.handleDirty);
            window.addEventListener('pagehide', this.handlePageHide);
            this.showResults(JSON.parse(root.querySelector('[data-log-bootstrap]').value));
        }

        onSubmit(event) { event.preventDefault(); this.search(false); }
        onDirty() { this.status.textContent = 'Filters changed. Choose Show to apply them.'; this.updateMode(); }
        updateMode() { this.root.querySelector('[data-log-regex-hint]').hidden = this.form.querySelector('[data-log-mode]').value !== 'regex'; }

        onClick(event) {
            const trigger = event.target.closest('[data-action]');
            if (!trigger || !this.root.contains(trigger)) {
                if (event.target === this.modal) { this.closeModal(); }
                return;
            }
            switch (trigger.dataset.action) {
                case 'add-term': this.addTerm(); break;
                case 'remove-term': this.removeTerm(trigger); break;
                case 'clear-filters': this.clearFilters(); break;
                case 'more': this.search(true); break;
                case 'close-modal': this.closeModal(); break;
            }
        }

        addTerm() {
            const container = this.root.querySelector('[data-log-terms]');
            if (container.children.length >= 20) { this.showError('Use at most 20 search terms.'); return; }
            const row = element('div', 'ml-log-term-row');
            const input = element('input');
            input.type = 'search'; input.name = this.root.dataset.termName; input.dataset.logTerm = ''; input.maxLength = 1000;
            input.placeholder = 'Word, order ID or /pattern/i';
            const remove = element('button', 'ml-log-term-button', '−');
            remove.title = 'Remove this term';
            remove.type = 'button'; remove.dataset.action = 'remove-term';
            row.append(input, remove); container.append(row);
            this.labelTerms(); input.focus();
        }

        labelTerms() {
            this.root.querySelectorAll('.ml-log-term-row').forEach(function (row, index) {
                row.querySelector('input').setAttribute('aria-label', 'Search term ' + (index + 1));
                row.querySelector('button').setAttribute('aria-label', 'Remove search term ' + (index + 1));
            });
        }

        removeTerm(trigger) {
            const row = trigger.closest('.ml-log-term-row');
            if (row.parentElement.children.length === 1) { row.querySelector('input').value = ''; row.querySelector('input').focus(); }
            else { const next = row.nextElementSibling || row.previousElementSibling; row.remove(); next.querySelector('input').focus(); }
            this.labelTerms(); this.onDirty();
        }

        clearFilters() {
            const terms = this.root.querySelector('[data-log-terms]');
            while (terms.children.length > 1) { terms.lastElementChild.remove(); }
            terms.querySelector('input').value = '';
            this.form.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(function (field) { field.value = ''; });
            this.form.querySelector('[data-log-mode]').value = 'text';
            this.form.querySelector('select[name$="[match]"]').value = 'all';
            this.form.querySelector('input[type="checkbox"]').checked = false;
            this.labelTerms(); this.onDirty();
        }

        showError(message) { this.errors.textContent = message; this.errors.hidden = !message; }

        /** Both raw JSON and the application's UTF-8 base64 envelope are supported. */
        decodeResponse(text) {
            try { return JSON.parse(text); }
            catch (error) {
                const match = text.match(/\{#([A-Za-z0-9+/=\s]+)#\}/);
                if (!match) { throw new Error('The server returned an unreadable response. Reload the page and try again.'); }
                const binary = atob(match[1].replace(/\s/g, ''));
                const json = decodeURIComponent(Array.from(binary, function (char) { return '%' + char.charCodeAt(0).toString(16).padStart(2, '0'); }).join(''));
                return JSON.parse(json);
            }
        }

        async search(more) {
            if (!more && !this.form.reportValidity()) { return; }
            const params = more ? new URLSearchParams(this.activeFilters) : new URLSearchParams(new FormData(this.form));
            params.set(this.root.dataset.ajaxName, 'true');
            params.set(this.root.dataset.methodName, 'Logs');
            if (more) {
                params.set(this.root.dataset.beforeName, String(this.state.before));
                params.set(this.root.dataset.snapshotName, this.state.snapshot);
            }
            const sequence = ++this.requestSequence;
            if (this.requestController) { this.requestController.abort(); }
            this.requestController = new AbortController();
            this.moreButton.disabled = true;
            this.root.querySelector('[data-log-show]').disabled = true;
            this.results.setAttribute('aria-busy', 'true');
            this.status.textContent = more ? 'Loading older matches…' : 'Searching the log…';
            this.showError('');
            try {
                const response = await fetch(this.form.action, {
                    method: 'POST', credentials: 'same-origin', signal: this.requestController.signal,
                    headers: {'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'X-Requested-With': 'XMLHttpRequest'}, body: params.toString()
                });
                if (!response.ok) { throw new Error('Could not load results (HTTP ' + response.status + '). Reload the page and try again.'); }
                const payload = this.decodeResponse(await response.text());
                if (sequence !== this.requestSequence) { return; }
                if (!payload.log || !payload.success || payload.log.errors.length) {
                    throw new Error(payload.log && payload.log.errors.length ? payload.log.errors.join(' ') : payload.error || 'The search failed. Try again.');
                }
                if (more) {
                    payload.log.entries.forEach(function (entry) { this.newest.append(this.entry(entry)); }.bind(this));
                    this.state.before = payload.log.before;
                    this.state.remaining = payload.log.remaining;
                    this.updateCount();
                } else {
                    this.activeFilters = new URLSearchParams(params);
                    this.showResults(payload.log);
                    const file = this.form.querySelector('[data-log-file]');
                    this.root.querySelector('[data-log-file-label]').textContent = params.get(file.name) + '.log';
                }
            } catch (error) {
                if (error.name !== 'AbortError' && sequence === this.requestSequence) {
                    this.showError(error.message); this.status.textContent = 'Results were kept. Retry the request.';
                }
            } finally {
                if (sequence === this.requestSequence) {
                    this.moreButton.disabled = false;
                    this.root.querySelector('[data-log-show]').disabled = false;
                    this.results.removeAttribute('aria-busy');
                    this.requestController = null;
                }
            }
        }

        /** @param {LogResult} result */
        showResults(result) {
            this.state = result;
            this.results.replaceChildren();
            this.newest = element('div', 'ml-log-newest');
            result.entries.forEach(function (entry) { this.newest.append(this.entry(entry)); }.bind(this));
            this.results.append(this.newest, this.gap);
            if (result.oldest.length) {
                const oldest = element('div', 'ml-log-oldest');
                oldest.append(element('h4', 'ml-log-boundary', 'Earliest matches'));
                result.oldest.forEach(function (entry) { oldest.append(this.entry(entry)); }.bind(this));
                this.results.append(oldest);
            }
            if (!result.total) {
                this.newest.append(element('div', 'ml-log-empty', this.form.querySelector('[data-log-file]').value ? 'No matching entries. Change the terms or date range and choose Show.' : 'Select a log file and choose Show to begin.'));
            }
            this.updateArchives(result.archives || []);
            this.showError(result.errors.join(' '));
            this.updateCount();
        }

        updateArchives(archives) {
            const section = this.root.querySelector('[data-log-archives]');
            const list = section.querySelector('[data-log-archive-list]');
            list.replaceChildren();
            archives.forEach(function (archive) {
                const link = element('a', 'ml-js-noBlockUi', archive.name);
                link.href = archive.url;
                const item = element('li'); item.append(link); list.append(item);
            });
            section.querySelector('[data-log-archive-count]').textContent = '(' + archives.length + ')';
            section.hidden = archives.length === 0;
        }

        updateCount() {
            this.root.querySelector('[data-log-count]').textContent = String(this.state.total);
            const shown = this.root.querySelectorAll('[data-log-entry]').length;
            this.status.textContent = shown + ' of ' + this.state.total + ' matches shown · newest first';
            this.gap.hidden = this.state.remaining === 0;
            this.moreButton.hidden = this.state.remaining === 0;
            this.gap.querySelector('[data-log-remaining]').textContent = this.state.remaining + ' matches between the latest and earliest entries';
            this.moreButton.textContent = 'More older results (' + Math.min(50, this.state.remaining) + ')';
        }

        /** @param {LogEntry} entry */
        entry(entry) {
            const row = element('article', 'ml-log-entry');
            row.dataset.logEntry = String(entry.line);
            const meta = element('aside', 'ml-log-meta');
            const time = element('time', 'ml-log-time', entry.date ? localDate(entry) : 'No timestamp');
            if (entry.isodate) {
                time.dateTime = entry.isodate;
                time.title = 'In the log file: ' + entry.date + (this.state && this.state.logtimezone ? ' (' + this.state.logtimezone + ')' : '');
            }
            meta.append(element('span', 'ml-log-line', 'Line ' + entry.line), time);
            const details = element('dl');
            [['Build', entry.build], ['Process', entry.process]].forEach(function (field) { details.append(element('dt', '', field[0]), element('dd', '', field[1] || '—')); });
            meta.append(details, button('Copy entry', 'copy-entry', function (event) {
                copyText((entry.date ? entry.date + ' (Build: ' + entry.build + (entry.process ? ' ProcessId: ' + entry.process : '') + ') ' : '') + entry.data, event.currentTarget);
            }));
            const view = new DataView(entry.data, function (event) { this.openModal(entry, event.currentTarget); }.bind(this));
            row.append(meta, view.element);
            return row;
        }

        openModal(entry, trigger) {
            this.returnFocus = trigger;
            this.root.querySelector('#ml-log-modal-title').textContent = 'Line ' + entry.line + (entry.date ? ' · ' + localDate(entry) : '');
            this.modalBody.replaceChildren(new DataView(entry.data).element);
            this.modal.hidden = false;
            this.previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            document.addEventListener('keydown', this.handleKey);
            this.modal.querySelector('[data-action="close-modal"]').focus();
        }

        closeModal() {
            if (this.modal.hidden) { return; }
            this.modal.hidden = true;
            document.body.style.overflow = this.previousOverflow;
            document.removeEventListener('keydown', this.handleKey);
            this.modalBody.replaceChildren();
            if (this.returnFocus && this.returnFocus.isConnected) { this.returnFocus.focus(); }
        }

        onKey(event) {
            if (event.key === 'Escape') { event.preventDefault(); this.closeModal(); return; }
            if (event.key !== 'Tab') { return; }
            const controls = Array.from(this.modal.querySelectorAll('button, input, summary, [tabindex="0"]')).filter(function (node) { return !node.hidden && !node.disabled && !node.closest('[hidden]') && node.getClientRects().length > 0; });
            const first = controls[0]; const last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }

        onPageHide(event) {
            if (!event.persisted) { this.destroy(); return; }
            // BFCache preserves the DOM and its loaded pages; retain their event wiring too.
            if (this.requestController) { this.requestController.abort(); }
            this.requestSequence++;
            this.requestController = null;
            this.moreButton.disabled = false;
            this.root.querySelector('[data-log-show]').disabled = false;
            this.results.removeAttribute('aria-busy');
            this.closeModal();
            this.updateCount();
        }

        destroy() {
            if (this.requestController) { this.requestController.abort(); }
            this.closeModal();
            this.root.removeEventListener('click', this.handleClick);
            this.form.removeEventListener('submit', this.handleSubmit);
            this.form.removeEventListener('input', this.handleDirty);
            this.form.removeEventListener('change', this.handleDirty);
            window.removeEventListener('pagehide', this.handlePageHide);
            delete this.root.mlLogViewer;
        }
    }

    function start() {
        const root = document.getElementById('ml-log-explorer');
        if (root && !root.mlLogViewer) { root.mlLogViewer = new LogExplorer(root); }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start, {once: true}); }
    else { start(); }
})();
