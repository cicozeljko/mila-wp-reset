<?php
/**
 * Exports snapshot tables to a portable SQL dump.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Builds an SQL dump from a snapshot's copied tables.
 *
 * @phpstan-import-type Snapshot from Snapshot_Repository
 */
class SQL_Dumper {

	/**
	 * Rows fetched per query while dumping.
	 */
	const BATCH_SIZE = 500;

	/**
	 * Rows per INSERT statement.
	 */
	const INSERT_BATCH = 100;

	/**
	 * Create an SQL dump for a snapshot.
	 *
	 * @param Snapshot $snapshot Snapshot metadata.
	 * @return string SQL contents.
	 * @throws \RuntimeException When a table cannot be read.
	 */
	public function dump( $snapshot ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$lines   = array();
		$lines[] = '-- Mila WP Reset SQL export';
		$lines[] = '-- Snapshot: ' . str_replace( array( "\r", "\n" ), ' ', $snapshot['name'] );
		$lines[] = '-- Snapshot ID: ' . $snapshot['id'];
		$lines[] = '-- WordPress version: ' . $snapshot['wp_version'];
		$lines[] = '-- Created: ' . gmdate( 'Y-m-d H:i:s', $snapshot['created'] ) . ' UTC';
		$lines[] = '';
		$lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
		$lines[] = "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';";
		$lines[] = '';

		foreach ( $snapshot['tables'] as $table ) {
			$original       = $table['name'];
			$snapshot_table = $table['snapshot_table'];

			if ( '' === $original || '' === $snapshot_table ) {
				continue;
			}

			if ( ! Snapshot_Repository::is_snapshot_table_name( $snapshot_table ) || 0 !== strpos( $original, $wpdb->prefix ) ) {
				continue;
			}

			$create_row = $wpdb->get_row(
				$wpdb->prepare( 'SHOW CREATE TABLE %i', $snapshot_table ),
				ARRAY_N
			);

			if ( ! is_array( $create_row ) || empty( $create_row[1] ) || ! is_scalar( $create_row[1] ) ) {
				throw new \RuntimeException(
					wp_kses_post(
						sprintf(
						/* translators: %s: database table name. */
							__( 'Could not read the schema of %s.', 'mila-wp-reset' ),
							$original
						)
					)
				);
			}

			$create_src = (string) $create_row[1];
			$create_sql = str_replace(
				'`' . $snapshot_table . '`',
				'`' . $original . '`',
				$create_src
			);

			$lines[] = '-- Table: ' . $original;
			$lines[] = 'DROP TABLE IF EXISTS `' . $original . '`;';
			$lines[] = $create_sql . ';';

			$columns_row = $wpdb->get_row(
				$wpdb->prepare( 'SELECT * FROM %i LIMIT 1', $snapshot_table ),
				ARRAY_A
			);
			$columns     = is_array( $columns_row ) ? '`' . implode( '`, `', array_keys( $columns_row ) ) . '`' : '';

			$offset = 0;
			while ( true ) {
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT * FROM %i LIMIT %d, %d',
						$snapshot_table,
						$offset,
						self::BATCH_SIZE
					),
					ARRAY_A
				);

				if ( empty( $rows ) ) {
					break;
				}

				$offset += count( $rows );

				foreach ( array_chunk( $rows, self::INSERT_BATCH ) as $chunk ) {
					$values = array();
					foreach ( $chunk as $row ) {
						$values[] = '(' . implode(
							',',
							array_map(
								static function ( $value ) {
									return self::sql_value( $value );
								},
								array_values( $row )
							)
						) . ')';
					}

					if ( '' !== $columns ) {
						$lines[] = 'INSERT INTO `' . $original . '` (' . $columns . ') VALUES ' . implode( ',', $values ) . ';';
					}
				}
			}

			$lines[] = '';
		}

		$lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
		$lines[] = '';

		return implode( "\n", $lines );
	}

	/**
	 * Convert a value into an SQL literal.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	private static function sql_value( $value ) {
		if ( null === $value ) {
			return 'NULL';
		}

		return "'" . esc_sql( Value::string( $value ) ) . "'";
	}
}
