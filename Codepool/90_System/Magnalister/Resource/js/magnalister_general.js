/**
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
 * $Id$
 *
 * (c) 2010 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the GNU General Public License v2 or later
 * -----------------------------------------------------------------------------
 */

function in_array (needle, haystack, argStrict) {
	// Checks if the given value exists in the array  
    // 
    // version: 1004.2314
    // discuss at: http://phpjs.org/functions/in_array
    // +   original by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +   improved by: vlado houba
    // +   input by: Billy
    // +   bugfixed by: Brett Zamir (http://brett-zamir.me)
    // *     example 1: in_array('van', ['Kevin', 'van', 'Zonneveld']);
    // *     returns 1: true
    // *     example 2: in_array('vlado', {0: 'Kevin', vlado: 'van', 1: 'Zonneveld'});
    // *     returns 2: false
    // *     example 3: in_array(1, ['1', '2', '3']);
    // *     returns 3: true
    // *     example 3: in_array(1, ['1', '2', '3'], false);
    // *     returns 3: true
    // *     example 4: in_array(1, ['1', '2', '3'], true);
    // *     returns 4: false
    var key = '', strict = !!argStrict; 
    if (strict) {
        for (key in haystack) {
            if (haystack[key] === needle) {
                return true;
            }
        }
    } else {
        for (key in haystack) {
            if (haystack[key] == needle) {
            	return true;
            }
        }
    }
    return false;
}

/* From http://phpjs.org */
function function_exists (function_name) {
    // Checks if the function exists  
    // 
    // version: 1004.1212
    // discuss at: http://phpjs.org/functions/function_exists    
    // +   original by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +   improved by: Steve Clay
    // +   improved by: Legaev Andrey
    // *     example 1: function_exists('isFinite');
    // *     returns 1: true
    if (typeof function_name == 'string'){
        return (typeof this.window[function_name] == 'function');
    } else{
        return (function_name instanceof Function);
    }
}

function is_object (mixed_var) {
    // Returns true if variable is an object  
    // 
    // version: 1008.1718
    // discuss at: http://phpjs.org/functions/is_object
    // +   original by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +   improved by: Legaev Andrey
    // +   improved by: Michael White (http://getsprink.com)
    // *     example 1: is_object('23');
    // *     returns 1: false
    // *     example 2: is_object({foo: 'bar'});
    // *     returns 2: true
    // *     example 3: is_object(null);
    // *     returns 3: false
    if (mixed_var instanceof Array) {
    	return false;
    } else {
        return (mixed_var !== null) && (typeof( mixed_var ) == 'object');
    }
}

function strformat() {
	if (arguments.length <= 0) {
		return '';
	}
	var formatted = arguments[0];
	if (arguments.length == 1) {
		return formatted;
	}
    for (i = 1; i < arguments.length; ++i) {
        formatted = formatted.replace("{" + i + "}", arguments[i]);
    }
    return formatted;
}

function number_format(number, decimals, dec_point, thousands_sep) {
    // http://kevin.vanzonneveld.net
    // +   original by: Jonas Raoni Soares Silva (http://www.jsfromhell.com)
    // +   improved by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +     bugfix by: Michael White (http://getsprink.com)
    // +     bugfix by: Benjamin Lupton
    // +     bugfix by: Allan Jensen (http://www.winternet.no)
    // +    revised by: Jonas Raoni Soares Silva (http://www.jsfromhell.com)
    // +     bugfix by: Howard Yeend
    // +    revised by: Luke Smith (http://lucassmith.name)
    // +     bugfix by: Diogo Resende
    // +     bugfix by: Rival
    // +      input by: Kheang Hok Chin (http://www.distantia.ca/)
    // +   improved by: davook
    // +   improved by: Brett Zamir (http://brett-zamir.me)
    // +      input by: Jay Klehr
    // +   improved by: Brett Zamir (http://brett-zamir.me)
    // +      input by: Amir Habibi (http://www.residence-mixte.com/)
    // +     bugfix by: Brett Zamir (http://brett-zamir.me)
    // +   improved by: Theriault
    // +      input by: Amirouche
    // +   improved by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // *     example 1: number_format(1234.56);
    // *     returns 1: '1,235'
    // *     example 2: number_format(1234.56, 2, ',', ' ');
    // *     returns 2: '1 234,56'
    // *     example 3: number_format(1234.5678, 2, '.', '');
    // *     returns 3: '1234.57'
    // *     example 4: number_format(67, 2, ',', '.');
    // *     returns 4: '67,00'
    // *     example 5: number_format(1000);
    // *     returns 5: '1,000'
    // *     example 6: number_format(67.311, 2);
    // *     returns 6: '67.31'
    // *     example 7: number_format(1000.55, 1);
    // *     returns 7: '1,000.6'
    // *     example 8: number_format(67000, 5, ',', '.');
    // *     returns 8: '67.000,00000'
    // *     example 9: number_format(0.9, 0);
    // *     returns 9: '1'
    // *    example 10: number_format('1.20', 2);
    // *    returns 10: '1.20'
    // *    example 11: number_format('1.20', 4);
    // *    returns 11: '1.2000'
    // *    example 12: number_format('1.2000', 3);
    // *    returns 12: '1.200'
    // *    example 13: number_format('1 000,50', 2, '.', ' ');
    // *    returns 13: '100 050.00'
    number = (number+'').replace(',', '').replace(' ', '');
    var n = !isFinite(+number) ? 0 : +number, 
        prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
        sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
        dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
        s = '',
        toFixedFix = function (n, prec) {
            var k = Math.pow(10, prec);
            return '' + Math.round(n * k) / k;
        };
    // Fix for IE parseFloat(0.55).toFixed(0) = 0;
    s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
    if (s[0].length > 3) {
        s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
    }
    if ((s[1] || '').length < prec) {
        s[1] = s[1] || '';
        s[1] += new Array(prec - s[1].length + 1).join('0');
    }
    return s.join(dec);
}

function escape_string_for_regex(str) {
	if (typeof(str) != 'string') {
		return '';
	}
	return str.replace(/\//, '\\/')
	          .replace(/\^/, '\\^')
	          .replace(/\./, '\\.')
	          .replace(/\$/, '\\$')
	          .replace(/\|/, '\\|')
	          .replace(/\(/, '\\(')
	          .replace(/\)/, '\\)')
	          .replace(/\[/, '\\[')
	          .replace(/\]/, '\\]')
	          .replace(/\*/, '\\*')
	          .replace(/\+/, '\\+')
	          .replace(/\?/, '\\?')
	          .replace(/\{/, '\\{')
	          .replace(/\}/, '\\}')
	          .replace(/\,/, '\\,');
}

function convertPriceToFloat(price) {
	r = new RegExp('^([0-9\.,]*)$');
	if (!r.test(price)) {
		return -1
	}
	re = new RegExp('([\.,]{1,2}[0-9]{1,2})$');
    frac = price.match(re);
	if (frac != null) {
	    frac = frac[0];
	    price = price.substr(0, price.length - frac.length);
	} else {
	    frac = "0";
	}
	price = price.replace(".", "").replace(",", "")+"."+frac.replace(".", "").replace(",", "");
	return parseFloat(price);
}

function formatPriceWoCur(price, format) {
	return number_format(price, format[0], format[1], format[2]);
}

function str_replace (search, replace, subject, count) {
    // http://kevin.vanzonneveld.net
    // +   original by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +   improved by: Gabriel Paderni
    // +   improved by: Philip Peterson
    // +   improved by: Simon Willison (http://simonwillison.net)
    // +    revised by: Jonas Raoni Soares Silva (http://www.jsfromhell.com)
    // +   bugfixed by: Anton Ongson
    // +      input by: Onno Marsman
    // +   improved by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +    tweaked by: Onno Marsman
    // +      input by: Brett Zamir (http://brett-zamir.me)
    // +   bugfixed by: Kevin van Zonneveld (http://kevin.vanzonneveld.net)
    // +   input by: Oleg Eremeev
    // +   improved by: Brett Zamir (http://brett-zamir.me)
    // +   bugfixed by: Oleg Eremeev
    // %          note 1: The count parameter must be passed as a string in order
    // %          note 1:  to find a global variable in which the result will be given
    // *     example 1: str_replace(' ', '.', 'Kevin van Zonneveld');
    // *     returns 1: 'Kevin.van.Zonneveld'
    // *     example 2: str_replace(['{name}', 'l'], ['hello', 'm'], '{name}, lars');
    // *     returns 2: 'hemmo, mars'

    var i = 0, j = 0, temp = '', repl = '', sl = 0, fl = 0,
            f = [].concat(search),
            r = [].concat(replace),
            s = subject,
            ra = r instanceof Array, sa = s instanceof Array;
    s = [].concat(s);
    if (count) {
        this.window[count] = 0;
    }

    for (i=0, sl=s.length; i < sl; i++) {
        if (s[i] === '') {
            continue;
        }
        for (j=0, fl=f.length; j < fl; j++) {
            temp = s[i]+'';
            repl = ra ? (r[j] !== undefined ? r[j] : '') : r[0];
            s[i] = (temp).split(f[j]).join(repl);
            if (count && s[i] !== temp) {
                this.window[count] += (temp.length-s[i].length)/f[j].length;}
        }
    }
    return sa ? s : s[0];
}

(function ($) {
    /** Keep custom tooltips outside clipped containers, with one active tooltip per document. */
    class MLTooltipController {
        constructor() {
            this.trigger = null;
            this.$tooltip = null;
            this.describedElements = [];
            this.hideTimer = null;
            this.observer = null;
            this.tooltipId = 'ml-custom-tooltip-active';
            this.showFromEvent = this.showFromEvent.bind(this);
            this.scheduleHide = this.scheduleHide.bind(this);
            this.cancelHide = this.cancelHide.bind(this);
            this.position = this.position.bind(this);
            this.onScroll = this.onScroll.bind(this);
            this.onMutation = this.onMutation.bind(this);
            this.onKeyDown = this.onKeyDown.bind(this);
            this.hide = this.hide.bind(this);
            this.prepareInfoTriggers = this.prepareInfoTriggers.bind(this);
            $(document)
                .on('mouseenter.mlTooltip focusin.mlTooltip', '[data-ml-tooltip], .ml-info-tooltip', this.showFromEvent)
                .on('mouseleave.mlTooltip focusout.mlTooltip', '[data-ml-tooltip], .ml-info-tooltip', this.scheduleHide)
                .on('dialogclose.mlTooltip', this.hide)
                .on('ajaxComplete.mlTooltip', this.prepareInfoTriggers);
            $(this.prepareInfoTriggers);
        }

        /** Existing information icons also need to be reachable with the keyboard. */
        prepareInfoTriggers() {
            $('.ml-info-tooltip:not([tabindex])').attr('tabindex', '0');
        }

        /** Delegation supports both initial fields and fields inserted by an Ajax response. */
        showFromEvent(event) {
            const trigger = event.currentTarget;
            this.cancelHide();
            if (this.trigger === trigger) {
                this.describe(document.activeElement);
                return;
            }
            const $trigger = $(trigger);
            const content = $trigger.attr('data-ml-tooltip') || $trigger.children('.ml-info-tooltip-text').html();
            if (!content) {
                return;
            }
            this.hide();
            this.trigger = trigger;
            this.$tooltip = $('<div class="ml-tooltip" role="tooltip"><div class="ml-tooltip-arrow"></div><div class="ml-tooltip-content"></div></div>')
                .attr('id', this.tooltipId)
                .css('visibility', 'hidden')
                .appendTo(document.body);
            this.$tooltip.find('.ml-tooltip-content').html(content);
            this.$tooltip.on('mouseenter focusin', this.cancelHide).on('mouseleave focusout', this.scheduleHide);
            this.describe(trigger);
            this.describe(document.activeElement);
            this.position();
            if (!this.trigger) {
                return;
            }
            window.addEventListener('scroll', this.onScroll, true);
            window.addEventListener('resize', this.position);
            window.addEventListener('keydown', this.onKeyDown, true);
            this.observer = new MutationObserver(this.onMutation);
            this.observer.observe(document.body, {childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'class', 'hidden']});
        }

        /** Preserve existing descriptions on both a wrapper and its focused input. */
        describe(element) {
            if (!this.trigger || !element || (element !== this.trigger && !this.trigger.contains(element)) || this.describedElements.indexOf(element) !== -1) {
                return;
            }
            const ids = ($(element).attr('aria-describedby') || '').split(/\s+/).filter(Boolean);
            if (ids.indexOf(this.tooltipId) === -1) {
                ids.push(this.tooltipId);
            }
            $(element).attr('aria-describedby', ids.join(' '));
            this.describedElements.push(element);
        }

        /** Reject detached, hidden or fully clipped anchors, including scrollable dialog content. */
        isTriggerVisible() {
            if (!this.trigger || !document.documentElement.contains(this.trigger) || !$(this.trigger).is(':visible')) {
                return false;
            }
            const rect = this.trigger.getBoundingClientRect();
            let left = Math.max(0, rect.left), right = Math.min(window.innerWidth, rect.right);
            let top = Math.max(0, rect.top), bottom = Math.min(window.innerHeight, rect.bottom);
            for (let parent = this.trigger; parent && parent !== document.body; parent = parent.parentElement) {
                const style = window.getComputedStyle(parent);
                if (style.visibility === 'hidden' || style.visibility === 'collapse') {
                    return false;
                }
                if (parent === this.trigger) {
                    continue;
                }
                const bounds = parent.getBoundingClientRect();
                if (/(auto|scroll|hidden|clip)/.test(style.overflowX)) {
                    left = Math.max(left, bounds.left);
                    right = Math.min(right, bounds.right);
                }
                if (/(auto|scroll|hidden|clip)/.test(style.overflowY)) {
                    top = Math.max(top, bounds.top);
                    bottom = Math.min(bottom, bounds.bottom);
                }
            }
            return right > left && bottom > top;
        }

        /** Fit the box to the current frame and choose the side with enough vertical space. */
        position() {
            if (!this.$tooltip || !this.isTriggerVisible()) {
                this.hide();
                return;
            }
            const margin = 12, gap = 10;
            const rect = this.trigger.getBoundingClientRect();
            const $content = this.$tooltip.find('.ml-tooltip-content');
            $content.css('max-height', Math.max(0, window.innerHeight - 2 * margin));
            let height = this.$tooltip.outerHeight();
            const below = window.innerHeight - margin - rect.bottom - gap;
            const above = rect.top - margin - gap;
            const placement = height > below && above > below ? 'top' : 'bottom';
            $content.css('max-height', Math.max(0, placement === 'top' ? above : below));
            height = this.$tooltip.outerHeight();
            const width = this.$tooltip.outerWidth();
            const center = (rect.left + rect.right) / 2;
            const left = Math.max(margin, Math.min(center - width / 2, window.innerWidth - margin - width));
            const top = Math.max(margin, Math.min(placement === 'top' ? rect.top - gap - height : rect.bottom + gap, window.innerHeight - margin - height));
            this.$tooltip.attr('data-placement', placement).css({left: left, top: top, visibility: 'visible'});
            this.$tooltip.find('.ml-tooltip-arrow').css('left', Math.max(12, Math.min(width - 12, center - left)));
        }

        /** Follow scrolling ancestors without disturbing a scroll inside a long tooltip. */
        onScroll(event) {
            if (!this.$tooltip || !this.$tooltip[0].contains(event.target)) {
                this.position();
            }
        }

        /** Follow layout changes, but ignore our own positioning writes to avoid a feedback loop. */
        onMutation(records) {
            if (this.$tooltip && records.some(record => !this.$tooltip[0].contains(record.target))) {
                this.position();
            }
        }

        /** A short grace period lets the pointer cross the gap to selectable text and links. */
        scheduleHide() {
            this.cancelHide();
            this.hideTimer = window.setTimeout(() => {
                this.hideTimer = null;
                if (this.trigger && ($(this.trigger).is(':hover') || this.trigger.contains(document.activeElement) || this.$tooltip.is(':hover') || this.$tooltip[0].contains(document.activeElement))) {
                    return;
                }
                this.hide();
            }, 150);
        }

        /** Cancel pending dismissal when focus or the pointer returns. */
        cancelHide() {
            if (this.hideTimer !== null) {
                window.clearTimeout(this.hideTimer);
                this.hideTimer = null;
            }
        }

        /** Dismiss the tooltip before an enclosing dialog handles the same Escape key. */
        onKeyDown(event) {
            if (event.key === 'Escape') {
                event.stopPropagation();
                this.hide();
            }
        }

        /** Release every resource owned by the currently displayed tooltip. */
        hide() {
            this.cancelHide();
            window.removeEventListener('scroll', this.onScroll, true);
            window.removeEventListener('resize', this.position);
            window.removeEventListener('keydown', this.onKeyDown, true);
            if (this.observer) {
                this.observer.disconnect();
                this.observer = null;
            }
            this.describedElements.forEach(element => {
                const ids = ($(element).attr('aria-describedby') || '').split(/\s+/).filter(id => id && id !== this.tooltipId);
                if (ids.length) {
                    $(element).attr('aria-describedby', ids.join(' '));
                } else {
                    $(element).removeAttr('aria-describedby');
                }
            });
            this.describedElements = [];
            if (this.$tooltip) {
                this.$tooltip.remove();
                this.$tooltip = null;
            }
            this.trigger = null;
        }
    }

    new MLTooltipController();
})(jqml);
