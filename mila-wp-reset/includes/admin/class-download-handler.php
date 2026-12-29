<?php
/**
 * Handles snapshot SQL downloads through admin-post.php.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Admin;

use MilaWpReset\Services\Snapshot_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Streams a snapshot SQL export as a file download.
 */
class Download_Handler {

	/**
	 * Handle the download request.
	 *
	 * @return never
	 */
	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to download snapshots.', 'mila-wp-reset' ),
				'',
				array( 'response' => 403 )
			);
		}

		$nonce = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'mwr_download_snapshot' ) ) {
			wp_die(
				esc_html__( 'The download link expired. Reload the page and try again.', 'mila-wp-reset' ),
				'',
				array( 'response' => 403 )
			);
		}

		$id = isset( $_GET['id'] ) && is_string( $_GET['id'] ) ? sanitize_text_field( wp_unslash( $_GET['id'] ) ) : '';

		try {
			$export = ( new Snapshot_Service() )->export( $id );
		} catch ( \Throwable $e ) {
			wp_die(
				esc_html( $e->getMessage() ),
				'',
				array( 'response' => 400 )
			);
		}

		$filename = str_replace( array( '"', "\r", "\n" ), '', sanitize_file_name( $export['filename'] ) );

		nocache_headers();
		header( 'Content-Type: application/sql; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $export['sql'] ) );
		header( 'X-Content-Type-Options: nosniff' );

		echo $export['sql']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw SQL export download.
		exit;
	}
}
