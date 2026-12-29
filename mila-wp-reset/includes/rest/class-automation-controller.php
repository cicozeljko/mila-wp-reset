<?php
/**
 * REST controller for automated snapshot schedules.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Automation_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Route: /automated-snapshots.
 */
class Automation_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/automated-snapshots',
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
	 * Save automated snapshot configuration.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save( $request ) {
		$config = $request->get_param( 'config' );
		$config = is_array( $config ) ? $config : array();

		try {
			$saved = Automation_Service::instance()->save_config( $config );

			return rest_ensure_response( array( 'config' => $saved ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Saving snapshot schedule failed', 'mila-wp-reset' ) );
		}
	}
}
