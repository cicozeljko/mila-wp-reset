<?php
/**
 * Plugin activation routine.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset;

use MilaWpReset\Services\Automation_Service;
use MilaWpReset\Services\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Runs when the plugin is activated.
 */
class Activator {

	/**
	 * Activate the plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		Settings::ensure_defaults();

		if ( false === get_option( Settings::OPTION_INSTALL_TIME ) ) {
			add_option( Settings::OPTION_INSTALL_TIME, time(), '', false );
		}

		update_option( Settings::OPTION_PLUGIN_VERSION, MWR_VERSION, false );

		Automation_Service::instance()->sync_schedules();
	}
}
