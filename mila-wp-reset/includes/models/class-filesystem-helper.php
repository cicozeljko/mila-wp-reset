<?php
/**
 * Guarded filesystem helpers used by the cleanup tools.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes files and directories while protecting WordPress root directories.
 */
class Filesystem_Helper {

	/**
	 * Direct filesystem instance used for guarded deletions.
	 *
	 * @var \WP_Filesystem_Direct|null
	 */
	private static $filesystem = null;

	/**
	 * Return a reusable direct filesystem instance.
	 *
	 * @return \WP_Filesystem_Direct
	 */
	private static function filesystem() {
		if ( null === self::$filesystem ) {
			if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			}
			self::$filesystem = new \WP_Filesystem_Direct( null );
		}

		return self::$filesystem;
	}

	/**
	 * Directories that can never be removed themselves.
	 *
	 * @return string[]
	 */
	private static function protected_roots() {
		$uploads = wp_upload_dir( null, false );
		$roots   = array(
			ABSPATH,
			WP_CONTENT_DIR,
			WP_PLUGIN_DIR,
			WPMU_PLUGIN_DIR,
			get_theme_root(),
		);

		if ( ! empty( $uploads['basedir'] ) ) {
			$roots[] = $uploads['basedir'];
		}

		$normalized = array();
		foreach ( $roots as $root ) {
			$real = realpath( $root );
			if ( false !== $real ) {
				$normalized[] = self::normalize( $real );
			}
		}

		return $normalized;
	}

	/**
	 * Normalize path separators and trim trailing slashes.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	private static function normalize( $path ) {
		return rtrim( wp_normalize_path( $path ), '/' );
	}

	/**
	 * Check whether a path is inside a given root directory.
	 *
	 * @param string $path Path to check.
	 * @param string $root Root directory.
	 * @return bool
	 */
	public static function is_inside( $path, $root ) {
		$real_path = realpath( $path );
		$real_root = realpath( $root );

		if ( false === $real_path || false === $real_root ) {
			return false;
		}

		$path_norm = self::normalize( $real_path );
		$root_norm = self::normalize( $real_root );

		return $path_norm === $root_norm || 0 === strpos( $path_norm . '/', $root_norm . '/' );
	}

	/**
	 * Delete every file and folder inside a directory, keeping the directory itself.
	 *
	 * @param string $directory Directory to empty.
	 * @return void
	 * @throws \RuntimeException When a file or folder cannot be removed.
	 */
	public static function delete_contents( $directory ) {
		$directory = rtrim( (string) $directory, '/\\' );

		if ( '' === $directory || ! is_dir( $directory ) ) {
			return;
		}

		$real = realpath( $directory );
		if ( false === $real ) {
			return;
		}

		$entries = scandir( $real );
		if ( false === $entries ) {
			throw new \RuntimeException(
				wp_kses_post(
					sprintf(
					/* translators: %s: directory path. */
						__( 'Could not read directory: %s', 'mila-wp-reset' ),
						$directory
					)
				)
			);
		}

		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry ) {
				continue;
			}

			$path = $real . DIRECTORY_SEPARATOR . $entry;

			if ( is_link( $path ) || is_file( $path ) ) {
				if ( ! self::filesystem()->delete( $path, false, 'f' ) ) {
					throw new \RuntimeException(
						wp_kses_post(
							sprintf(
							/* translators: %s: file name. */
								__( 'Could not delete file: %s', 'mila-wp-reset' ),
								$entry
							)
						)
					);
				}
			} elseif ( is_dir( $path ) ) {
				self::delete_directory( $path );
			}
		}
	}

	/**
	 * Recursively delete a directory including its contents.
	 *
	 * @param string $directory Directory path.
	 * @return void
	 * @throws \RuntimeException When deletion is not possible or not allowed.
	 */
	public static function delete_directory( $directory ) {
		$directory = rtrim( (string) $directory, '/\\' );

		if ( '' === $directory || ! file_exists( $directory ) ) {
			return;
		}

		if ( is_link( $directory ) || is_file( $directory ) ) {
			self::delete_file( $directory );
			return;
		}

		$real = realpath( $directory );
		if ( false === $real ) {
			return;
		}

		if ( in_array( self::normalize( $real ), self::protected_roots(), true ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'Refusing to remove a protected WordPress root directory.', 'mila-wp-reset' ) ) );
		}

		self::delete_contents( $real );

		if ( ! self::filesystem()->rmdir( $real ) ) {
			throw new \RuntimeException(
				wp_kses_post(
					sprintf(
					/* translators: %s: directory name. */
						__( 'Could not remove directory: %s', 'mila-wp-reset' ),
						basename( $directory )
					)
				)
			);
		}
	}

	/**
	 * Delete a single file.
	 *
	 * @param string $file File path.
	 * @return void
	 * @throws \RuntimeException When the file cannot be removed.
	 */
	public static function delete_file( $file ) {
		if ( '' === (string) $file || ! file_exists( $file ) ) {
			return;
		}

		if ( ! self::filesystem()->delete( $file, false, 'f' ) ) {
			throw new \RuntimeException(
				wp_kses_post(
					sprintf(
					/* translators: %s: file name. */
						__( 'Could not delete file: %s', 'mila-wp-reset' ),
						basename( $file )
					)
				)
			);
		}
	}

	/**
	 * Count entries inside a directory (top level only).
	 *
	 * @param string   $directory Directory path.
	 * @param string[] $exclude   Entry names to ignore.
	 * @return int
	 */
	public static function count_entries( $directory, $exclude = array() ) {
		if ( '' === (string) $directory || ! is_dir( $directory ) ) {
			return 0;
		}

		$entries = scandir( $directory );
		if ( false === $entries ) {
			return 0;
		}

		$exclude = array_merge( array( '.', '..' ), $exclude );
		$entries = array_diff( $entries, $exclude );

		return count( $entries );
	}
}
