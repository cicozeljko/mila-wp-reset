<?php
/**
 * REST controller for partial-reset tools.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Tools_Catalog;
use MilaWpReset\Services\Tools_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Routes: /tools/counts, /tools/count and /tools/run.
 */
class Tools_Controller extends Base_Controller {

	/**
	 * Register routes.
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/tools/counts',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'get_counts' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/tools/count',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'get_count' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/tools/run',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'run_tool' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);
	}

	/**
	 * Read the keep_active_theme flag as a boolean, rejecting non-scalar input.
	 *
	 * @param \WP_REST_Request $request  Request.
	 * @param bool             $fallback Value when the parameter is missing or invalid.
	 * @return bool
	 */
	private function keep_active_theme( $request, $fallback = true ) {
		$value = $request->get_param( 'keep_active_theme' );

		if ( is_bool( $value ) || is_int( $value ) || is_string( $value ) ) {
			return rest_sanitize_boolean( $value );
		}

		return $fallback;
	}

	/**
	 * Build counter arguments from the request.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return array{keep_active_theme:bool}
	 */
	private function count_args( $request ) {
		return array( 'keep_active_theme' => $this->keep_active_theme( $request ) );
	}

	/**
	 * Count all tools.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_counts( $request ) {
		try {
			$counts = ( new Tools_Service() )->counts( $this->count_args( $request ) );

			return rest_ensure_response( array( 'counts' => $counts ) );
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Tool counting failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Count a single tool.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_count( $request ) {
		$task = sanitize_key( $this->string_param( $request, 'task' ) );

		try {
			$count = ( new Tools_Service() )->count( $task, $this->count_args( $request ) );

			return rest_ensure_response(
				array(
					'task'  => $task,
					'count' => $count,
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail( $e, __( 'Tool counting failed', 'mila-wp-reset' ) );
		}
	}

	/**
	 * Execute a tool.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function run_tool( $request ) {
		$task = sanitize_key( $this->string_param( $request, 'task' ) );
		$args = array();

		if ( null !== $request->get_param( 'keep_active_theme' ) ) {
			$args['keep_active_theme'] = $this->keep_active_theme( $request );
		}

		try {
			$result     = ( new Tools_Service() )->run( $task, $args );
			$definition = Tools_Catalog::get_task( $task );

			return rest_ensure_response(
				array(
					'task'     => $task,
					'title'    => $definition ? $definition['title'] : $task,
					'action'   => isset( $result['action'] ) ? $result['action'] : 'keep',
					'affected' => isset( $result['affected'] ) ? (int) $result['affected'] : 0,
				)
			);
		} catch ( \Throwable $e ) {
			return $this->fail(
				$e,
				sprintf(
					/* translators: %s: tool name or slug. */
					__( 'Tool "%s" failed', 'mila-wp-reset' ),
					$task
				)
			);
		}
	}
}
