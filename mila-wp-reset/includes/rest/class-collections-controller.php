<?php
/**
 * REST controller for tool collections.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Collections_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Routes for collections.
 */
class Collections_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/collections',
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
			'/collections/bulk-delete',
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
			'/collections/(?P<id>[a-f0-9]{12})',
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
			'/collections/(?P<id>[a-f0-9]{12})/run',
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
	 * List collections.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_all() {
		return rest_ensure_response(
			array(
				'collections' => ( new Collections_Service() )->get_formatted_list(),
			)
		);
	}

	/**
	 * Create a collection.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( $request ) {
		$params = array(
			'name'        => $request->get_param( 'name' ),
			'tasks'       => $request->get_param( 'tasks' ),
			'periodicity' => $request->get_param( 'periodicity' ),
		);

		try {
			$collection = ( new Collections_Service() )->create( $params );

			return rest_ensure_response(
				array(
					'created'    => true,
					'collection' => $collection,
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Creating collection failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Delete one collection.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			( new Collections_Service() )->delete( $id );

			return rest_ensure_response( array( 'deleted' => true ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Deleting collection failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Delete several collections.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function bulk_delete( $request ) {
		$ids = $request->get_param( 'ids' );

		try {
			$deleted = ( new Collections_Service() )->bulk_delete( is_array( $ids ) ? $ids : array() );

			return rest_ensure_response( array( 'deleted' => $deleted ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Bulk deleting collections failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Run a collection.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function run( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			$result = ( new Collections_Service() )->run( $id );

			return rest_ensure_response(
				array(
					'action' => isset( $result['action'] ) ? $result['action'] : 'keep',
					'ran'    => isset( $result['ran'] ) ? (int) $result['ran'] : 0,
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Running collection failed', 'mila-wp-reset' ) );
		}
	}
}
