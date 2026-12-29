<?php
/**
 * Admin asset registration.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues the admin stylesheet and ES module entry point.
 */
class Assets {

	/**
	 * Enqueue assets for the plugin admin page.
	 *
	 * @return void
	 */
	public static function enqueue() {
		wp_enqueue_style(
			'mila-wp-reset-admin',
			MWR_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			MWR_VERSION
		);

		if ( function_exists( 'wp_enqueue_script_module' ) ) {
			wp_enqueue_script_module(
				'mila-wp-reset-admin',
				MWR_PLUGIN_URL . 'assets/js/admin.js',
				array(),
				MWR_VERSION
			);
		}
	}
}
