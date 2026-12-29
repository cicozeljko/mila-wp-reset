<?php
/**
 * Helpers that protect Administrator accounts and the Administrator role during resets.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Detects Administrator accounts and preserves the Administrator role definition.
 */
class Administrator_Guard {

	/**
	 * Check whether a user object has the administrator role.
	 *
	 * @param mixed $user User object.
	 * @return bool
	 */
	public static function is_administrator( $user ) {
		if ( ! is_object( $user ) || empty( $user->roles ) ) {
			return false;
		}

		return in_array( 'administrator', (array) $user->roles, true );
	}

	/**
	 * Get IDs of all users with the administrator role.
	 *
	 * @return int[]
	 */
	public static function get_administrator_ids() {
		$ids = get_users(
			array(
				'role'   => 'administrator',
				'number' => -1,
				'fields' => 'ids',
			)
		);

		return array_values(
			array_unique(
				array_map(
					static function ( $id ) {
						return Value::int( $id );
					},
					is_array( $ids ) ? $ids : array()
				)
			)
		);
	}

	/**
	 * Get logins of all users with the administrator role.
	 *
	 * @return string[]
	 */
	public static function get_administrator_logins() {
		$users  = get_users(
			array(
				'role'   => 'administrator',
				'number' => -1,
			)
		);
		$logins = array();

		foreach ( (array) $users as $user ) {
			if ( is_object( $user ) && ! empty( $user->user_login ) ) {
				$logins[] = (string) $user->user_login;
			}
		}

		return array_values( array_unique( $logins ) );
	}

	/**
	 * Capture the current Administrator role definition.
	 *
	 * @return array{name:string,capabilities:array<string,bool>}|null
	 */
	public static function get_role_definition() {
		$roles = wp_roles();
		$role  = isset( $roles->roles['administrator'] ) ? $roles->roles['administrator'] : null;

		if ( ! is_array( $role ) || empty( $role ) ) {
			return null;
		}

		if ( ! isset( $role['capabilities'] ) || ! is_array( $role['capabilities'] ) ) {
			return null;
		}

		$capabilities = array();
		foreach ( $role['capabilities'] as $capability => $enabled ) {
			if ( is_string( $capability ) && is_scalar( $enabled ) ) {
				$capabilities[ $capability ] = (bool) $enabled;
			}
		}

		return array(
			'name'         => Value::string( isset( $role['name'] ) ? $role['name'] : 'Administrator', 'Administrator' ),
			'capabilities' => $capabilities,
		);
	}

	/**
	 * Restore a captured Administrator role definition in memory and in the database.
	 *
	 * @param array{name?:mixed,capabilities?:mixed}|null $definition Captured role definition.
	 * @return void
	 */
	public static function restore_role_definition( $definition ) {
		if ( ! is_array( $definition ) || ! isset( $definition['capabilities'] ) || ! is_array( $definition['capabilities'] ) ) {
			return;
		}

		$capabilities = array();
		foreach ( $definition['capabilities'] as $capability => $enabled ) {
			if ( is_string( $capability ) && is_bool( $enabled ) ) {
				$capabilities[ $capability ] = $enabled;
			}
		}

		$roles = wp_roles();
		$name  = Value::string( isset( $definition['name'] ) ? $definition['name'] : 'Administrator', 'Administrator' );

		$roles->roles['administrator']        = array(
			'name'         => $name,
			'capabilities' => $capabilities,
		);
		$roles->role_objects['administrator'] = new \WP_Role( 'administrator', $capabilities );
		$roles->role_names['administrator']   = $name;

		if ( ! empty( $roles->role_key ) ) {
			update_option( $roles->role_key, $roles->roles, true );
		}
	}
}
