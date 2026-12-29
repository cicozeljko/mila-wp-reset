<?php
/**
 * Lightweight line based diff.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Computes a line diff using a longest common subsequence table.
 */
class Line_Diff {

	/**
	 * Maximum number of cells before falling back to a simple replace diff.
	 */
	const MAX_CELLS = 250000;

	/**
	 * Compare two lists of lines.
	 *
	 * @param string[] $old_lines Old lines.
	 * @param string[] $new_lines New lines.
	 * @return array<int, array{type:string,text:string}>
	 */
	public static function diff( $old_lines, $new_lines ) {
		$old_lines = array_values( array_map( 'strval', (array) $old_lines ) );
		$new_lines = array_values( array_map( 'strval', (array) $new_lines ) );

		$old_count = count( $old_lines );
		$new_count = count( $new_lines );

		if ( 0 === $old_count && 0 === $new_count ) {
			return array();
		}

		if ( ( $old_count + 1 ) * ( $new_count + 1 ) > self::MAX_CELLS ) {
			$result = array();
			foreach ( $old_lines as $line ) {
				$result[] = array(
					'type' => 'removed',
					'text' => $line,
				);
			}
			foreach ( $new_lines as $line ) {
				$result[] = array(
					'type' => 'added',
					'text' => $line,
				);
			}
			return $result;
		}

		$table = array_fill( 0, $old_count + 1, array_fill( 0, $new_count + 1, 0 ) );

		for ( $i = $old_count - 1; $i >= 0; $i-- ) {
			for ( $j = $new_count - 1; $j >= 0; $j-- ) {
				if ( $old_lines[ $i ] === $new_lines[ $j ] ) {
					$table[ $i ][ $j ] = $table[ $i + 1 ][ $j + 1 ] + 1;
				} else {
					$table[ $i ][ $j ] = max( $table[ $i + 1 ][ $j ], $table[ $i ][ $j + 1 ] );
				}
			}
		}

		$result = array();
		$i      = 0;
		$j      = 0;

		while ( $i < $old_count && $j < $new_count ) {
			if ( $old_lines[ $i ] === $new_lines[ $j ] ) {
				$result[] = array(
					'type' => 'same',
					'text' => $old_lines[ $i ],
				);
				++$i;
				++$j;
			} elseif ( $table[ $i + 1 ][ $j ] >= $table[ $i ][ $j + 1 ] ) {
				$result[] = array(
					'type' => 'removed',
					'text' => $old_lines[ $i ],
				);
				++$i;
			} else {
				$result[] = array(
					'type' => 'added',
					'text' => $new_lines[ $j ],
				);
				++$j;
			}
		}

		while ( $i < $old_count ) {
			$result[] = array(
				'type' => 'removed',
				'text' => $old_lines[ $i ],
			);
			++$i;
		}

		while ( $j < $new_count ) {
			$result[] = array(
				'type' => 'added',
				'text' => $new_lines[ $j ],
			);
			++$j;
		}

		return $result;
	}
}
