<?php
if (!function_exists('ctype_digit')) {
	function ctype_digit($string) {
		// PHP 8.5: the (boolean) cast is deprecated, (bool) is the same cast and works in all PHP versions
		return (bool)preg_match('/^[0-9]*$/', $string);
	}
}
