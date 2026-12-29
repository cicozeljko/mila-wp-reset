<?php
/**
 * REST controller for system information and UI preferences.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Common_Service;
use MilaWpReset\Services\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Routes: /system and /preferences.
 */
class Common_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/system',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_system' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/preferences',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_preferences' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * Return grouped system information.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_system() {
		return rest_ensure_response(
			array(
				'groups' => ( new Common_Service() )->get_system_info(),
			)
		);
	}

	/**
	 * Save per-user UI preferences.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function save_preferences( $request ) {
		$changes = array();
		$tab     = $request->get_param( 'active_tab' );

		if ( null !== $tab && is_scalar( $tab ) ) {
			$changes['active_tab'] = sanitize_key( (string) $tab );
		}

		$collapsed = $request->get_param( 'collapsed' );
		if ( is_array( $collapsed ) ) {
			$changes['collapsed'] = $collapsed;
		}

		$dismissed = $request->get_param( 'dismissed_hints' );
		if ( is_array( $dismissed ) ) {
			$changes['dismissed_hints'] = $dismissed;
		}

		$prefs = Settings::update_ui_preferences( $changes );

		return rest_ensure_response( array( 'preferences' => $prefs ) );
	}
}
