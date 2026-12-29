<?php
/**
 * Plugin deactivation routine.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset;

use MilaWpReset\Services\Automation_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Runs when the plugin is deactivated. Data is intentionally preserved.
 */
class Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * @return void
	 */
	public static function deactivate() {
		Automation_Service::instance()->clear_all_schedules();
	}
}
