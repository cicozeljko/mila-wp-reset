<?php
/**
 * REST controller for Site, Full and Custom resets.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Full_Reset_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Route: /reset/run.
 */
class Full_Reset_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/reset/run',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'run_reset' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * Execute a reset.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function run_reset( $request ) {
		$type    = sanitize_key( $this->string_param( $request, 'type' ) );
		$payload = $request->get_param( 'payload' );
		$payload = is_array( $payload ) ? $payload : array();

		try {
			$result = ( new Full_Reset_Service() )->execute( $type, $payload );

			return rest_ensure_response(
				array(
					'action' => 'reload',
					'result' => $result,
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Full reset failed', 'mila-wp-reset' ) );
		}
	}
}
