<?php
/**
 * REST controller for snapshots.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Snapshot_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Routes for listing, creating, restoring, comparing, exporting and deleting snapshots.
 */
class Snapshot_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/snapshots',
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
			'/snapshots/bulk-delete',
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
			'/snapshots/(?P<id>[a-f0-9]{12})',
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
			'/snapshots/(?P<id>[a-f0-9]{12})/restore',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'restore' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/snapshots/(?P<id>[a-f0-9]{12})/compare',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'compare' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * List snapshots.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_all() {
		return rest_ensure_response(
			array(
				'snapshots' => ( new Snapshot_Service() )->get_list(),
			)
		);
	}

	/**
	 * Create a snapshot.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create( $request ) {
		$name = sanitize_text_field( $this->string_param( $request, 'name' ) );

		try {
			$snapshot = ( new Snapshot_Service() )->create( array( 'name' => $name ) );

			return rest_ensure_response(
				array(
					'created' => true,
					'id'      => $snapshot['id'],
					'name'    => $snapshot['name'],
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Snapshot creation failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Restore a snapshot.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function restore( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			( new Snapshot_Service() )->restore( $id );

			return rest_ensure_response( array( 'action' => 'reload' ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Snapshot restore failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Compare a snapshot with the current database.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function compare( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			$comparison = ( new Snapshot_Service() )->compare( $id );

			return rest_ensure_response( array( 'comparison' => $comparison ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Snapshot comparison failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Delete one snapshot.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete( $request ) {
		$id = sanitize_text_field( $this->string_param( $request, 'id' ) );

		try {
			( new Snapshot_Service() )->delete( $id );

			return rest_ensure_response( array( 'deleted' => true ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Snapshot deletion failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Delete several snapshots.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function bulk_delete( $request ) {
		$ids = $request->get_param( 'ids' );

		try {
			$deleted = ( new Snapshot_Service() )->bulk_delete( is_array( $ids ) ? $ids : array() );

			return rest_ensure_response( array( 'deleted' => $deleted ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Snapshot bulk deletion failed', 'mila-wp-reset' ) );
		}
	}
}
