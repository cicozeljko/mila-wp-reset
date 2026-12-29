<?php
/**
 * Human readable time formatting helpers.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Formats Unix timestamps into compact "time ago" strings.
 */
class Time_Formatter {

	/**
	 * Return a compact "time ago" label, e.g. "2d 4h ago".
	 *
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	public static function ago( $timestamp ) {
		$timestamp = (int) $timestamp;
		$diff      = time() - $timestamp;

		if ( $diff <= 0 ) {
			return __( 'just now', 'mila-wp-reset' );
		}

		$units = array(
			array( 365 * DAY_IN_SECONDS, __( 'y', 'mila-wp-reset' ) ),
			array( 30 * DAY_IN_SECONDS, __( 'mo', 'mila-wp-reset' ) ),
			array( DAY_IN_SECONDS, __( 'd', 'mila-wp-reset' ) ),
			array( HOUR_IN_SECONDS, __( 'h', 'mila-wp-reset' ) ),
			array( MINUTE_IN_SECONDS, __( 'm', 'mila-wp-reset' ) ),
			array( 1, __( 's', 'mila-wp-reset' ) ),
		);

		$parts = array();
		foreach ( $units as $unit ) {
			list( $seconds, $suffix ) = $unit;
			$value                    = (int) floor( $diff / $seconds );
			if ( $value > 0 && count( $parts ) < 2 ) {
				$parts[] = $value . $suffix;
				$diff   -= $value * $seconds;
			}
		}

		/* translators: %s: compact elapsed time, e.g. "2d 4h". */
		return sprintf( __( '%s ago', 'mila-wp-reset' ), implode( ' ', $parts ) );
	}

	/**
	 * Format a byte count into a human readable size.
	 *
	 * @param int $bytes Number of bytes.
	 * @return string
	 */
	public static function bytes( $bytes ) {
		$bytes = (float) $bytes;
		if ( $bytes <= 0 ) {
			return '0 B';
		}

		$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
		$index = max( 0, (int) floor( log( $bytes, 1024 ) ) );
		$index = min( $index, count( $units ) - 1 );
		$value = $bytes / pow( 1024, $index );

		return number_format_i18n( $value, $value < 10 && $index > 0 ? 2 : 1 ) . ' ' . $units[ $index ];
	}
}
