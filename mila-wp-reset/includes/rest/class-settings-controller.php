<?php
/**
 * REST controller for plugin settings.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Route: /settings.
 */
class Settings_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * Save settings.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save( $request ) {
		$saved = Settings::update(
			array(
				'show_help'    => $request->get_param( 'show_help' ),
				'remember_tab' => $request->get_param( 'remember_tab' ),
			)
		);

		return rest_ensure_response( array( 'settings' => $saved ) );
	}
}
