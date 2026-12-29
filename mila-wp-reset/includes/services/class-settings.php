<?php
/**
 * Plugin settings, options registry, activity log and per-user UI preferences.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Central place for every option name and preference used by Mila WP Reset.
 */
class Settings {

	const OPTION_SETTINGS       = 'mwr_settings';
	const OPTION_SNAPSHOTS      = 'mwr_snapshots';
	const OPTION_AUTOMATED      = 'mwr_automated_snapshots';
	const OPTION_CUSTOM_RESETS  = 'mwr_custom_resets';
	const OPTION_COLLECTIONS    = 'mwr_collections';
	const OPTION_INSTALL_TIME   = 'mwr_install_time';
	const OPTION_PLUGIN_VERSION = 'mwr_plugin_version';
	const OPTION_LOG            = 'mwr_log';
	const USER_META_PREFS       = 'mwr_ui_preferences';
	const MAX_LOG_ENTRIES       = 20;

	/**
	 * Tabs available in the admin panel.
	 *
	 * @return string[]
	 */
	public static function allowed_tabs() {
		return array( 'reset', 'snapshots', 'tools', 'collections', 'settings', 'help' );
	}

	/**
	 * Default settings.
	 *
	 * @return array{show_help:bool,remember_tab:bool}
	 */
	public static function defaults() {
		return array(
			'show_help'    => true,
			'remember_tab' => true,
		);
	}

	/**
	 * Ensure the settings option exists.
	 *
	 * @return void
	 */
	public static function ensure_defaults() {
		if ( false === get_option( self::OPTION_SETTINGS, false ) ) {
			add_option( self::OPTION_SETTINGS, self::defaults(), '', false );
		}
	}

	/**
	 * Get sanitized settings merged with defaults.
	 *
	 * @return array{show_help:bool,remember_tab:bool}
	 */
	public static function get() {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array_merge( self::defaults(), self::sanitize( $saved ) );
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param mixed $input Raw input.
	 * @return array{show_help:bool,remember_tab:bool}
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		return array(
			'show_help'    => ! empty( $input['show_help'] ),
			'remember_tab' => ! empty( $input['remember_tab'] ),
		);
	}

	/**
	 * Persist settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array{show_help:bool,remember_tab:bool} Saved settings.
	 */
	public static function update( $input ) {
		$clean = self::sanitize( $input );
		update_option( self::OPTION_SETTINGS, $clean, false );

		return $clean;
	}

	/**
	 * Option groups that can be preserved by a full reset.
	 *
	 * @return array<string, string[]>
	 */
	public static function keep_groups() {
		return array(
			'snapshots'     => array( self::OPTION_SNAPSHOTS, self::OPTION_AUTOMATED ),
			'custom_resets' => array( self::OPTION_CUSTOM_RESETS ),
			'collections'   => array( self::OPTION_COLLECTIONS ),
			'visibility'    => array(
				self::OPTION_SETTINGS,
				self::OPTION_INSTALL_TIME,
				self::OPTION_PLUGIN_VERSION,
				self::OPTION_LOG,
			),
		);
	}

	/**
	 * Every option created by this plugin.
	 *
	 * @return string[]
	 */
	public static function all_options() {
		$options = array(
			self::OPTION_SETTINGS,
			self::OPTION_SNAPSHOTS,
			self::OPTION_AUTOMATED,
			self::OPTION_CUSTOM_RESETS,
			self::OPTION_COLLECTIONS,
			self::OPTION_INSTALL_TIME,
			self::OPTION_PLUGIN_VERSION,
			self::OPTION_LOG,
		);

		return array_values( array_unique( $options ) );
	}

	/**
	 * Append an entry to the plugin activity log.
	 *
	 * @param string $message Human readable message.
	 * @param string $type    info|success|warning|error.
	 * @return void
	 */
	public static function log( $message, $type = 'info' ) {
		$log = get_option( self::OPTION_LOG, array() );
		$log = is_array( $log ) ? $log : array();

		array_unshift(
			$log,
			array(
				'time'    => time(),
				'type'    => sanitize_key( $type ),
				'message' => sanitize_text_field( $message ),
			)
		);

		$log = array_slice( $log, 0, self::MAX_LOG_ENTRIES );
		update_option( self::OPTION_LOG, $log, false );
	}

	/**
	 * Get the activity log, newest first.
	 *
	 * @return list<array{time:int,type:string,message:string}>
	 */
	public static function get_log() {
		$log = get_option( self::OPTION_LOG, array() );
		if ( ! is_array( $log ) ) {
			return array();
		}

		$entries = array();
		foreach ( $log as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$entries[] = array(
				'time'    => Value::int( isset( $entry['time'] ) ? $entry['time'] : 0 ),
				'type'    => isset( $entry['type'] ) ? sanitize_key( Value::string( $entry['type'], 'info' ) ) : 'info',
				'message' => Value::string( isset( $entry['message'] ) ? $entry['message'] : '' ),
			);
		}

		return $entries;
	}

	/**
	 * Accordion keys that are collapsed by default on a fresh install.
	 *
	 * @return list<string>
	 */
	public static function default_collapsed_accordions() {
		return array(
			'reset-site',
			'reset-full',
			'reset-custom',
			'reset-saved',
			'snapshots-create',
			'snapshots-list',
			'snapshots-schedule',
			'tools-files',
			'tools-comments',
			'tools-options',
			'tools-posts',
			'tools-pages',
			'tools-taxonomies',
			'tools-users',
			'tools-local-data',
			'tools-tables',
			'collections-builder',
			'collections-list',
			'settings-general',
			'settings-activity',
			'settings-data',
			'help-quick-start',
			'help-tabs',
			'help-choose-reset',
			'help-faq',
			'help-glossary',
			'help-safety',
			'quick-links',
		);
	}

	/**
	 * Default per-user UI preferences.
	 *
	 * @return array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>}
	 */
	public static function default_ui_preferences() {
		return array(
			'active_tab'      => 'reset',
			'collapsed'       => self::default_collapsed_accordions(),
			'dismissed_hints' => array(),
		);
	}

	/**
	 * Get UI preferences for a user.
	 *
	 * @param int $user_id Optional user ID, defaults to current user.
	 * @return array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>}
	 */
	public static function get_ui_preferences( $user_id = 0 ) {
		$user_id  = $user_id ? (int) $user_id : get_current_user_id();
		$defaults = self::default_ui_preferences();

		if ( ! $user_id ) {
			return $defaults;
		}

		$saved = get_user_meta( $user_id, self::USER_META_PREFS, true );
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$active_tab = isset( $saved['active_tab'] ) ? sanitize_key( Value::string( $saved['active_tab'] ) ) : 'reset';
		if ( ! in_array( $active_tab, self::allowed_tabs(), true ) ) {
			$active_tab = 'reset';
		}

		return array(
			'active_tab'      => $active_tab,
			'collapsed'       => self::sanitize_key_list( isset( $saved['collapsed'] ) ? $saved['collapsed'] : $defaults['collapsed'] ),
			'dismissed_hints' => self::sanitize_key_list( isset( $saved['dismissed_hints'] ) ? $saved['dismissed_hints'] : array() ),
		);
	}

	/**
	 * Merge and save UI preferences for a user.
	 *
	 * @param mixed $changes Partial preference changes.
	 * @param int   $user_id Optional user ID, defaults to current user.
	 * @return array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>} Updated preferences.
	 */
	public static function update_ui_preferences( $changes, $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$prefs   = self::get_ui_preferences( $user_id );

		if ( ! is_array( $changes ) ) {
			return $prefs;
		}

		if ( isset( $changes['active_tab'] ) ) {
			$tab = sanitize_key( Value::string( $changes['active_tab'] ) );
			if ( in_array( $tab, self::allowed_tabs(), true ) ) {
				$prefs['active_tab'] = $tab;
			}
		}

		if ( isset( $changes['collapsed'] ) ) {
			$prefs['collapsed'] = self::sanitize_key_list( $changes['collapsed'] );
		}

		if ( isset( $changes['dismissed_hints'] ) ) {
			$prefs['dismissed_hints'] = self::sanitize_key_list( $changes['dismissed_hints'] );
		}

		if ( $user_id ) {
			update_user_meta( $user_id, self::USER_META_PREFS, $prefs );
		}

		return $prefs;
	}

	/**
	 * Sanitize a list of short keys.
	 *
	 * @param mixed $items Raw list.
	 * @return list<string>
	 */
	private static function sanitize_key_list( $items ) {
		if ( ! is_array( $items ) ) {
			return array();
		}

		$clean = array();
		foreach ( $items as $item ) {
			if ( ! is_scalar( $item ) ) {
				continue;
			}
			$key = sanitize_key( (string) $item );
			if ( '' !== $key ) {
				$clean[] = $key;
			}
		}

		return array_values( array_unique( $clean ) );
	}
}
