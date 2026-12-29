<?php
/**
 * Plugin Name:       Mila WP Reset
 * Plugin URI:        http://artcentar.org/
 * Description:       Clean control panel for resetting WordPress, taking database snapshots, running targeted cleanup tools and building tool collections.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Cico Zeljko
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mila-wp-reset
 * Domain Path:       /languages
 *
 * @package MilaWpReset
 */

defined( 'ABSPATH' ) || exit;

define( 'MWR_VERSION', '1.1.0' );
define( 'MWR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MWR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MWR_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once MWR_PLUGIN_DIR . 'includes/class-autoloader.php';
MilaWpReset\Autoloader::register();

register_activation_hook( __FILE__, array( 'MilaWpReset\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MilaWpReset\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		MilaWpReset\Plugin::instance()->boot();
	}
);
/**
 * Update manager for the plugin. This is a custom implementation that checks for updates from a GitHub repository.
 */
require_once plugin_dir_path( __FILE__ ) . 'includes/update/update-mila.php';
