/* Store preparation timestamps in UTC and display them (and log times) in the viewer's browser timezone. */
var mlPreparedTimestamp = {
    now: function () {
        return new Date().toISOString().slice(0, 19).replace('T', ' ');
    },

    format: function (date, format) {
        // Preserve the shipped date formats; use the browser's format for custom PHP tokens.
        if (/[A-Za-z\\]/.test(format.replace(/[YmdHiM]/g, ''))) {
            return date.toLocaleString();
        }
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        // Tokens used by ML_DATETIME_FORMAT in the shipped translations.
        var parts = {
            Y: date.getFullYear(), m: pad(date.getMonth() + 1), d: pad(date.getDate()),
            H: pad(date.getHours()), i: pad(date.getMinutes()),
            M: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][date.getMonth()]
        };
        return format.replace(/[YmdHiM]/g, function (token) { return parts[token]; });
    },

    /**
     * "2026-11-25 18:16:34 MEZ": seconds precision plus the browser's short timezone name,
     * so log times never look like local times without saying so.
     */
    formatLocalSeconds: function (date) {
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };
        var label = date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) + ' ' +
            pad(date.getHours()) + ':' + pad(date.getMinutes()) + ':' + pad(date.getSeconds());
        var zone = '';
        try {
            var parts = new Intl.DateTimeFormat(undefined, {timeZoneName: 'short'}).formatToParts(date);
            for (var i = 0; i < parts.length; i++) {
                if (parts[i].type === 'timeZoneName') {
                    zone = parts[i].value;
                }
            }
        } catch (e) {
            zone = '';
        }
        return zone === '' ? label : label + ' ' + zone;
    },

    localize: function () {
        // <time datetime="ISO 8601" data-ml-local-time>: absolute times (e.g. log entries) in the viewer's timezone.
        jqml('time[data-ml-local-time]').each(function () {
            var time = jqml(this);
            var date = new Date(time.attr('datetime'));
            if (!isNaN(date.getTime())) {
                time.text(mlPreparedTimestamp.formatLocalSeconds(date));
            }
        });
        jqml('option[data-prepared-utc]').each(function () {
            var option = jqml(this);
            var date = new Date(option.attr('data-prepared-utc'));
            var label = isNaN(date.getTime()) ? null : mlPreparedTimestamp.format(date, option.attr('data-prepared-format'));
            if (label !== null) {
                option.text(label);
            }
        });
    }
};

jqml(function () { mlPreparedTimestamp.localize(); });
jqml(document).ajaxComplete(function () { mlPreparedTimestamp.localize(); });
