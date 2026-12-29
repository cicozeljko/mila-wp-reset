<?php
/**
 * Shared helpers for REST controllers.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Rest;

use MilaWpReset\Services\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Base REST controller with permission checks and a consistent error format.
 */
abstract class Base_Controller {

	/**
	 * REST namespace.
	 */
	const REST_NAMESPACE = 'mila-wp-reset/v1';

	/**
	 * Register routes for the controller.
	 *
	 * @return void
	 */
	abstract public function register_routes();

	/**
	 * Default permission check.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Read a scalar request parameter as a string.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @param string           $key     Parameter name.
	 * @return string
	 */
	protected function string_param( $request, $key ) {
		$value = $request->get_param( $key );

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Build a REST error response.
	 *
	 * @param string $message Error message.
	 * @param int    $status  HTTP status.
	 * @param string $code    Optional error code.
	 * @return \WP_Error
	 */
	protected function error( $message, $status = 400, $code = 'mwr_error' ) {
		return new \WP_Error(
			$code,
			$message,
			array( 'status' => (int) $status )
		);
	}

	/**
	 * Log an exception and convert it to a REST error.
	 *
	 * @param \Throwable $e       Exception.
	 * @param string     $context Context label.
	 * @return \WP_Error
	 */
	protected function fail( \Throwable $e, $context ) {
		Settings::log( sprintf( '%1$s: %2$s', $context, $e->getMessage() ), 'error' );

		return $this->error( $e->getMessage(), 400 );
	}
}
