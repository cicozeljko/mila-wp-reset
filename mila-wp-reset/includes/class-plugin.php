<?php
/**
 * Main plugin bootstrapper.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset;

use MilaWpReset\Admin\Admin_Menu;
use MilaWpReset\Admin\Download_Handler;
use MilaWpReset\Rest\Automation_Controller;
use MilaWpReset\Rest\Collections_Controller;
use MilaWpReset\Rest\Common_Controller;
use MilaWpReset\Rest\Custom_Reset_Controller;
use MilaWpReset\Rest\Full_Reset_Controller;
use MilaWpReset\Rest\Settings_Controller;
use MilaWpReset\Rest\Snapshot_Controller;
use MilaWpReset\Rest\Tools_Controller;
use MilaWpReset\Services\Automation_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin services, admin screens and REST routes together.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
	}

	/**
	 * Register plugin hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'init', array( $this, 'load_textdomain' ) );

		Automation_Service::instance()->register_hooks();

		if ( is_admin() ) {
			( new Admin_Menu() )->register();
		}

		add_action( 'admin_post_mwr_download_snapshot', array( Download_Handler::class, 'handle' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	/**
	 * Load plugin translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'mila-wp-reset',
			false,
			dirname( MWR_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Register all REST controllers.
	 *
	 * @return void
	 */
	public function register_rest_routes() {
		$controllers = array(
			Common_Controller::class,
			Tools_Controller::class,
			Full_Reset_Controller::class,
			Snapshot_Controller::class,
			Custom_Reset_Controller::class,
			Collections_Controller::class,
			Automation_Controller::class,
			Settings_Controller::class,
		);

		foreach ( $controllers as $controller_class ) {
			$controller = new $controller_class();
			$controller->register_routes();
		}
	}
}
