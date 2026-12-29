<?php
/**
 * REST controller for saved custom resets.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Custom_Reset_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Routes for saved custom reset configurations.
 */
class Custom_Reset_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/custom-resets',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_all' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/custom-resets/bulk-delete',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'bulk_delete' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/custom-resets/(?P<id>[a-f0-9]{12})',
			array(
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/custom-resets/(?P<id>[a-f0-9]{12})/run',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'run' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * List saved custom resets.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_all() {
		return rest_ensure_response(
			array(
				'resets' => ( new Custom_Reset_Service() )->get_formatted_list(),
			)
		);
	}

	/**
	 * Save a custom reset configuration.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( $request ) {
		$name   = sanitize_text_field( $this->string_param( $request, 'name' ) );
		$config = $request->get_param( 'config' );

		try {
			$entry = ( new Custom_Reset_Service() )->create(
				array(
					'name'   => $name,
					'config' => is_array( $config ) ? $config : array(),
				)
			);

			return rest_ensure_response(
				array(
					'created' => true,
					'id'      => $entry['id'],
					'name'    => $entry['name'],
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Saving custom reset failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Delete one saved custom reset.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			( new Custom_Reset_Service() )->delete( $id );

			return rest_ensure_response( array( 'deleted' => true ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Deleting custom reset failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Delete several saved custom resets.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function bulk_delete( $request ) {
		$ids = $request->get_param( 'ids' );

		try {
			$deleted = ( new Custom_Reset_Service() )->bulk_delete( is_array( $ids ) ? $ids : array() );

			return rest_ensure_response( array( 'deleted' => $deleted ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Bulk deleting custom resets failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Run a saved custom reset.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function run( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			( new Custom_Reset_Service() )->run( $id );

			return rest_ensure_response( array( 'action' => 'reload' ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Running custom reset failed', 'mila-wp-reset' ) );
		}
	}
}
