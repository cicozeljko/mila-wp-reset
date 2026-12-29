<?php
/**
 * Admin menu registration.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the Mila Reset top-level admin screen and plugin action link.
 */
class Admin_Menu {

	/**
	 * Screen hook of the plugin page.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . MWR_PLUGIN_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Add the top-level menu page at the bottom of the admin menu.
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->page_hook = (string) add_menu_page(
			__( 'Mila Reset', 'mila-wp-reset' ),
			__( 'Mila Reset', 'mila-wp-reset' ),
			'manage_options',
			'mila-wp-reset',
			array( $this, 'render_page' ),
			'dashicons-update',
			100
		);
	}

	/**
	 * Enqueue assets only on the plugin screen.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( '' === $this->page_hook || $hook !== $this->page_hook ) {
			return;
		}

		Assets::enqueue();
	}

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		( new Admin_Page() )->render();
	}

	/**
	 * Add an "Open panel" link on the Plugins screen.
	 *
	 * @param array<int|string, string> $links Existing action links.
	 * @return array<int|string, string>
	 */
	public function action_links( $links ) {
		$url = admin_url( 'admin.php?page=mila-wp-reset' );

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Open panel', 'mila-wp-reset' ) . '</a>'
		);

		return $links;
	}
}
