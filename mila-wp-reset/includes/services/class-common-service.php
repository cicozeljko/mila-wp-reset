<?php
/**
 * Shared read-only helpers for the admin panel.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Collects system information shown in the sidebar modal.
 */
class Common_Service {

	/**
	 * Build grouped system information.
	 *
	 * @return array<int, array{title:string,rows:array<int,array{label:string,value:mixed}>}>
	 */
	public function get_system_info() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$theme        = wp_get_theme();
		$parent       = $theme->parent();
		$uploads      = wp_upload_dir( null, false );
		$active_list  = array();
		$active_files = Value::string_list( get_option( 'active_plugins', array() ) );

		foreach ( $active_files as $plugin_file ) {
			$path = WP_PLUGIN_DIR . '/' . $plugin_file;
			if ( ! file_exists( $path ) ) {
				continue;
			}
			$data          = get_plugin_data( $path, false, false );
			$active_list[] = $data['Name'] . ' [' . $data['Version'] . ']';
		}

		$server_software = 'n/a';
		if ( isset( $_SERVER['SERVER_SOFTWARE'] ) ) {
			$server_software = sanitize_text_field( Value::string( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Value::string() normalizes the value before sanitize_text_field().
		}

		$snapshots  = get_option( Settings::OPTION_SNAPSHOTS, array() );
		$resets     = get_option( Settings::OPTION_CUSTOM_RESETS, array() );
		$collection = get_option( Settings::OPTION_COLLECTIONS, array() );

		return array(
			array(
				'title' => __( 'Server environment', 'mila-wp-reset' ),
				'rows'  => array(
					array(
						'label' => __( 'Server software', 'mila-wp-reset' ),
						'value' => $server_software,
					),
					array(
						'label' => __( 'PHP version', 'mila-wp-reset' ),
						'value' => PHP_VERSION,
					),
					array(
						'label' => __( 'Database server', 'mila-wp-reset' ),
						'value' => $wpdb->db_version(),
					),
					array(
						'label' => __( 'Server OS', 'mila-wp-reset' ),
						'value' => php_uname( 's' ),
					),
					array(
						'label' => __( 'Max execution time', 'mila-wp-reset' ),
						'value' => (string) ini_get( 'max_execution_time' ),
					),
					array(
						'label' => __( 'Memory limit', 'mila-wp-reset' ),
						'value' => (string) ini_get( 'memory_limit' ),
					),
				),
			),
			array(
				'title' => __( 'WordPress', 'mila-wp-reset' ),
				'rows'  => array(
					array(
						'label' => __( 'WordPress version', 'mila-wp-reset' ),
						'value' => get_bloginfo( 'version' ),
					),
					array(
						'label' => __( 'Active theme', 'mila-wp-reset' ),
						'value' => $theme->get( 'Name' ) . ' [' . $theme->get( 'Version' ) . ']',
					),
					array(
						'label' => __( 'Parent theme', 'mila-wp-reset' ),
						'value' => $parent ? $parent->get( 'Name' ) . ' [' . $parent->get( 'Version' ) . ']' : '-',
					),
					array(
						'label' => __( 'Active plugins', 'mila-wp-reset' ),
						'value' => $active_list,
					),
					array(
						'label' => __( 'Permalink structure', 'mila-wp-reset' ),
						'value' => get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : __( 'Plain', 'mila-wp-reset' ),
					),
				),
			),
			array(
				'title' => __( 'Configuration', 'mila-wp-reset' ),
				'rows'  => array(
					array(
						'label' => __( 'WP_DEBUG', 'mila-wp-reset' ),
						'value' => defined( 'WP_DEBUG' ) && WP_DEBUG ? __( 'Enabled', 'mila-wp-reset' ) : __( 'Disabled', 'mila-wp-reset' ),
					),
					array(
						'label' => __( 'WP_DEBUG_LOG', 'mila-wp-reset' ),
						'value' => defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ? __( 'Enabled', 'mila-wp-reset' ) : __( 'Disabled', 'mila-wp-reset' ),
					),
					array(
						'label' => __( 'WP_DEBUG_DISPLAY', 'mila-wp-reset' ),
						'value' => defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ? __( 'Enabled', 'mila-wp-reset' ) : __( 'Disabled', 'mila-wp-reset' ),
					),
					array(
						'label' => __( 'Site URL', 'mila-wp-reset' ),
						'value' => get_site_url(),
					),
					array(
						'label' => __( 'Home URL', 'mila-wp-reset' ),
						'value' => get_home_url(),
					),
				),
			),
			array(
				'title' => __( 'Filesystem permissions', 'mila-wp-reset' ),
				'rows'  => array(
					array(
						'label' => __( 'Uploads directory writable', 'mila-wp-reset' ),
						'value' => wp_is_writable( $uploads['basedir'] ) ? __( 'Yes', 'mila-wp-reset' ) : __( 'No', 'mila-wp-reset' ),
					),
					array(
						'label' => __( 'Plugins directory writable', 'mila-wp-reset' ),
						'value' => wp_is_writable( WP_PLUGIN_DIR ) ? __( 'Yes', 'mila-wp-reset' ) : __( 'No', 'mila-wp-reset' ),
					),
					array(
						'label' => __( 'Themes directory writable', 'mila-wp-reset' ),
						'value' => wp_is_writable( get_theme_root() ) ? __( 'Yes', 'mila-wp-reset' ) : __( 'No', 'mila-wp-reset' ),
					),
				),
			),
			array(
				'title' => __( 'Mila WP Reset', 'mila-wp-reset' ),
				'rows'  => array(
					array(
						'label' => __( 'Plugin version', 'mila-wp-reset' ),
						'value' => MWR_VERSION,
					),
					array(
						'label' => __( 'Snapshots', 'mila-wp-reset' ),
						'value' => (string) ( is_array( $snapshots ) ? count( $snapshots ) : 0 ),
					),
					array(
						'label' => __( 'Saved custom resets', 'mila-wp-reset' ),
						'value' => (string) ( is_array( $resets ) ? count( $resets ) : 0 ),
					),
					array(
						'label' => __( 'Collections', 'mila-wp-reset' ),
						'value' => (string) ( is_array( $collection ) ? count( $collection ) : 0 ),
					),
				),
			),
		);
	}
}
