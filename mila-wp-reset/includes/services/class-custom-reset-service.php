<?php
/**
 * Saved custom reset configurations.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Utils\Time_Formatter;
use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * CRUD and execution for named custom reset configurations.
 *
 * @phpstan-import-type CustomConfig from Full_Reset_Service
 * @phpstan-type CustomReset array{id:string,name:string,created:int,config:CustomConfig}
 */
class Custom_Reset_Service {

	/**
	 * Validate a saved reset ID.
	 *
	 * @param string $id Reset ID.
	 * @return bool
	 */
	public static function is_valid_id( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^[a-f0-9]{12}$/', $id );
	}

	/**
	 * Get all saved custom resets.
	 *
	 * @return list<CustomReset>
	 */
	public function get_all() {
		$raw = get_option( Settings::OPTION_CUSTOM_RESETS, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$resets = array();
		foreach ( $raw as $reset ) {
			if ( ! is_array( $reset ) ) {
				continue;
			}
			$id = Value::string( isset( $reset['id'] ) ? $reset['id'] : '' );
			if ( ! self::is_valid_id( $id ) ) {
				continue;
			}
			$resets[] = array(
				'id'      => $id,
				'name'    => Value::string( isset( $reset['name'] ) ? $reset['name'] : '' ),
				'created' => Value::int( isset( $reset['created'] ) ? $reset['created'] : 0 ),
				'config'  => Full_Reset_Service::sanitize_custom_config( isset( $reset['config'] ) ? $reset['config'] : array() ),
			);
		}

		return $resets;
	}

	/**
	 * Get saved resets formatted for the UI, newest first.
	 *
	 * @return list<array{id:string,name:string,created:int,created_ago:string,config:CustomConfig}>
	 */
	public function get_formatted_list() {
		$list = array();

		foreach ( $this->get_all() as $reset ) {
			$list[] = array(
				'id'          => $reset['id'],
				'name'        => $reset['name'],
				'created'     => $reset['created'],
				'created_ago' => Time_Formatter::ago( $reset['created'] ),
				'config'      => $reset['config'],
			);
		}

		return array_reverse( $list );
	}

	/**
	 * Find a saved reset by ID.
	 *
	 * @param string $id Reset ID.
	 * @return CustomReset|null
	 */
	public function get_by_id( $id ) {
		if ( ! self::is_valid_id( $id ) ) {
			return null;
		}

		foreach ( $this->get_all() as $reset ) {
			if ( $reset['id'] === $id ) {
				return $reset;
			}
		}

		return null;
	}

	/**
	 * Save the resets list.
	 *
	 * @param list<CustomReset> $resets Entries.
	 * @return void
	 */
	private function save_all( $resets ) {
		update_option( Settings::OPTION_CUSTOM_RESETS, array_values( $resets ), false );
	}

	/**
	 * Generate a unique reset ID.
	 *
	 * @return string
	 */
	private function generate_id() {
		$existing = array();
		foreach ( $this->get_all() as $reset ) {
			$existing[] = $reset['id'];
		}

		do {
			$id = bin2hex( random_bytes( 6 ) );
		} while ( in_array( $id, $existing, true ) );

		return $id;
	}

	/**
	 * Create a saved custom reset configuration.
	 *
	 * @param mixed $params Raw data with name and config.
	 * @return CustomReset Saved entry.
	 * @throws \RuntimeException When the name is missing.
	 */
	public function create( $params ) {
		$params = is_array( $params ) ? $params : array();
		$name   = isset( $params['name'] ) && is_scalar( $params['name'] ) ? sanitize_text_field( (string) $params['name'] ) : '';
		$name   = trim( $name );

		if ( '' === $name ) {
			throw new \RuntimeException( wp_kses_post( __( 'Please enter a name for the custom reset.', 'mila-wp-reset' ) ) );
		}

		if ( strlen( $name ) > 200 ) {
			$name = substr( $name, 0, 200 );
		}

		$raw_config = isset( $params['config'] ) && is_array( $params['config'] ) ? $params['config'] : array();

		$entry = array(
			'id'      => $this->generate_id(),
			'name'    => $name,
			'created' => time(),
			'config'  => Full_Reset_Service::sanitize_custom_config( $raw_config ),
		);

		$all   = $this->get_all();
		$all[] = $entry;
		$this->save_all( $all );

		Settings::log(
			sprintf(
				/* translators: %s: custom reset name. */
				__( 'Saved custom reset "%s".', 'mila-wp-reset' ),
				$name
			),
			'success'
		);

		return $entry;
	}

	/**
	 * Delete a saved custom reset.
	 *
	 * @param string $id Reset ID.
	 * @return bool
	 * @throws \RuntimeException When the reset does not exist.
	 */
	public function delete( $id ) {
		$entry = $this->get_by_id( $id );

		if ( ! $entry ) {
			throw new \RuntimeException( wp_kses_post( __( 'Custom reset not found.', 'mila-wp-reset' ) ) );
		}

		$remaining = array();
		foreach ( $this->get_all() as $item ) {
			if ( $item['id'] !== $id ) {
				$remaining[] = $item;
			}
		}

		$this->save_all( $remaining );

		Settings::log(
			sprintf(
				/* translators: %s: custom reset name. */
				__( 'Deleted custom reset "%s".', 'mila-wp-reset' ),
				$entry['name']
			),
			'info'
		);

		return true;
	}

	/**
	 * Delete several saved custom resets.
	 *
	 * @param mixed $ids Reset IDs.
	 * @return int Number of deleted entries.
	 * @throws \RuntimeException When nothing matched.
	 */
	public function bulk_delete( $ids ) {
		if ( ! is_array( $ids ) || empty( $ids ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'No saved custom resets selected.', 'mila-wp-reset' ) ) );
		}

		$deleted = 0;
		foreach ( $ids as $id ) {
			$id = is_scalar( $id ) ? sanitize_text_field( (string) $id ) : '';
			if ( ! self::is_valid_id( $id ) ) {
				continue;
			}
			try {
				$this->delete( $id );
				++$deleted;
			} catch ( \Throwable $e ) {
				continue;
			}
		}

		if ( 0 === $deleted ) {
			throw new \RuntimeException( wp_kses_post( __( 'No matching custom resets were found.', 'mila-wp-reset' ) ) );
		}

		return $deleted;
	}

	/**
	 * Run a saved custom reset.
	 *
	 * @param string $id Reset ID.
	 * @return array{user_id:int,type:string}
	 * @throws \RuntimeException When the reset does not exist or fails.
	 */
	public function run( $id ) {
		$entry = $this->get_by_id( $id );

		if ( ! $entry ) {
			throw new \RuntimeException( wp_kses_post( __( 'Custom reset not found.', 'mila-wp-reset' ) ) );
		}

		return ( new Full_Reset_Service() )->execute( 'custom', $entry['config'] );
	}
}
