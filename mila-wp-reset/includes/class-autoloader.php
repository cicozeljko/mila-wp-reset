<?php
/**
 * Class autoloader for the MilaWpReset namespace.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset;

defined( 'ABSPATH' ) || exit;

/**
 * Maps MilaWpReset\Sub_Namespace\Class_Name to includes/sub-namespace/class-name.php.
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Load a class file when it belongs to the plugin namespace.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative    = substr( $class_name, strlen( $prefix ) );
		$parts       = explode( '\\', $relative );
		$short_name  = array_pop( $parts );
		$directories = array_map( 'strtolower', $parts );
		$file_name   = 'class-' . strtolower( str_replace( '_', '-', $short_name ) ) . '.php';
		$path        = MWR_PLUGIN_DIR . 'includes/' . ( $directories ? implode( '/', $directories ) . '/' : '' ) . $file_name;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
