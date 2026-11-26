/* Store preparation timestamps in UTC and display them in the viewer's browser timezone. */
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

    localize: function () {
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
