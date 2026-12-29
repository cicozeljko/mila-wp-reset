<?php
/**
 * Defensive scalar value helpers for dynamic WordPress option and database data.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Converts untrusted mixed values into safe scalar types.
 */
class Value {

	/**
	 * Convert a scalar value to string.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Fallback for non-scalar values.
	 * @return string
	 */
	public static function string( $value, $fallback = '' ) {
		return is_scalar( $value ) ? (string) $value : $fallback;
	}

	/**
	 * Convert a numeric value to integer.
	 *
	 * @param mixed $value    Raw value.
	 * @param int   $fallback Fallback for non-numeric values.
	 * @return int
	 */
	public static function int( $value, $fallback = 0 ) {
		return is_numeric( $value ) ? (int) $value : $fallback;
	}

	/**
	 * Convert a mixed list to a list of strings.
	 *
	 * @param mixed $value Raw list.
	 * @return list<string>
	 */
	public static function string_list( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$list = array();
		foreach ( $value as $item ) {
			if ( is_scalar( $item ) ) {
				$list[] = (string) $item;
			}
		}

		return $list;
	}
}
