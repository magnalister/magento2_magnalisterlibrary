<?php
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
 * (c) 2010 - 2019 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */

class ML_Modul_Helper_String {

    /**
     * Fallback separator, kept identical to the value that was hard-coded in every
     * marketplace's stringToArray() before the separator became configurable.
     */
    const DEFAULT_SEPARATOR = ',';

    /**
     * Marketplace config key holding the separator used to derive bullet points / features
     * from a shop text field. Declared once so every marketplace uses the same key.
     */
    const SEPARATOR_CONFIG_KEY = 'prepare.bulletpointseparator';

    /**
     * Splits a shop text (typically the meta description) into raw parts.
     *
     * Marketplaces derive their bullet points / features from a single shop text field.
     * Which character actually separates two features differs per shop and per language:
     * de/fr/es write decimal numbers as "10,5 cm" and en writes thousands as "1,000 mAh",
     * so a bare "," shreds real values into fragments. ", " (comma + space) is safe in all
     * four languages because neither a decimal nor a thousands comma is ever followed by a space.
     *
     * This method deliberately does the split ONLY. Slicing to the marketplace's bullet count
     * and truncating to its max length stay with the callers, because the existing
     * implementations truncate differently (wordwrap-based vs. plain substr) and unifying
     * them here would silently change upload payloads.
     *
     * @param string|null $sString    Raw shop text.
     * @param string|null $sSeparator Separator; "\n" and "\t" are accepted as escapes so that
     *                                whitespace separators survive a single-line config input.
     *                                Anything empty or non-string falls back to ",".
     * @return array Trimmed parts. Empty parts are kept so slot indexes stay stable.
     */
    public function splitBySeparator($sString, $sSeparator = self::DEFAULT_SEPARATOR) {
        $sSeparator = $this->decodeSeparator($sSeparator);
        if ($sSeparator === '') {
            // explode('', ...) throws a ValueError on PHP 8 and warns on PHP 7.
            $sSeparator = self::DEFAULT_SEPARATOR;
        }
        $sString = ($sString === null) ? '' : (string)$sString;

        $aParts = explode($sSeparator, $sString);
        foreach ($aParts as $iKey => $sPart) {
            $aParts[$iKey] = trim($sPart);
        }

        return $aParts;
    }

    /**
     * Convenience wrapper around splitBySeparator() that reads the separator from the config of
     * the marketplace currently being processed (MLModule::gi(), which is what every caller's
     * own $this->oMarketplace resolves to as well).
     *
     * Shops that never touch the setting keep the historic "," behaviour, because the config
     * default is "," and an unset value falls back to it.
     *
     * @param string|null $sString Raw shop text, typically the meta description.
     * @return array Trimmed parts.
     */
    public function splitShopTextByConfiguredSeparator($sString) {
        return $this->splitBySeparator($sString, MLModule::gi()->getConfig(self::SEPARATOR_CONFIG_KEY));
    }

    /**
     * Turns the stored separator into the characters it actually stands for.
     *
     * The config field is a single-line text input, so a newline or tab separator can only be
     * expressed as the two-character escape "\n" / "\t". Every other character is literal —
     * especially spaces, which is the whole point of allowing ", " next to ",".
     *
     * @param string|null $sSeparator
     * @return string Empty string if the value is unusable.
     */
    public function decodeSeparator($sSeparator) {
        if (!is_string($sSeparator)) {
            return '';
        }

        return str_replace(array('\n', '\t'), array("\n", "\t"), $sSeparator);
    }

    /**
     * Removes all html tags of string and converts html <hr>, <br>, "\r" to "\n"
     *      equals to the sanitizeDescription from v2
     * @param string $string
     * @return string
     */
    public function removeHtml($string) {
        $string = preg_replace("#(<\\?div>|<\\?li>|<\\?p>|<\\?h1>|<\\?h2>|<\\?h3>|<\\?h4>|<\\?h5>|<\\?blockquote>)([^\n])#i", "$1\n$2", $string);
        // Replace <br> tags with new lines
        $string = preg_replace('/<[h|b]r[^>]*>/i', "\n", $string);
        $string = trim(strip_tags($string));
        // Normalize space
        $string = str_replace("\r", "\n", $string);
        $string = preg_replace("/\n{3,}/", "\n\n", $string);

        return $string;
    }


    /**
     * @param $str
     * @param string $allowable_tags
     * @param string $allowable_attributes
     * @return mixed|string|string[]|null
     */
    public function sanitizeProductDescription($str, $allowable_tags = '', $allowable_attributes = '') {
        // PHP 8.5: utf8_encode() removed — replaced with mb_convert_encoding (ISO-8859-1 to UTF-8)
        $str = !magnalisterIsUTF8($str) ? mb_convert_encoding($str, 'UTF-8', 'ISO-8859-1') : $str;

        $str = stripEvilBlockTags($str);

        /* Convert Gambio-Tabs to H1-Headlines */
        $str = preg_replace('/\[TAB:([^\]]*)\]/', '<h1>${1}</h1>', $str);

        if (stripos($allowable_tags, '<br') === false) {
            /* Convert (x)html breaks with or without atrributes to newlines. */
            $str = preg_replace('/\<br(\s*)?([[:alpha:]]*=".*")?(\s*)?\/?\>/i', "\n", $str);
        } else {
            $str = str_replace('<br/>', '<br />', $str);
        }
        $str = preg_replace("/<([^([:alpha:]|\/)])/", '&lt;\\1', $str);
        $str = strip_tags_attributes($str, $allowable_tags, $allowable_attributes);

        if ($allowable_tags === '') {
            $str = str_replace(array("\n", "\t", "\v", '|'), ' ', $str);
            $str = str_replace(array('&quot;', '&qout;'), '"', $str);

            $str = str_replace(array('&nbsp;'), ' ', $str);

            /* Converts all html entities to "real" characters */
            $str = html_entity_decode($str, null, 'UTF-8');
            $str = str_replace(array(';', "'"), ', ', $str);
        }

        /* Strip excess whitespace */
        $str = preg_replace('/\s\s+/', ' ', trim($str));
        return $str;
    }
}
