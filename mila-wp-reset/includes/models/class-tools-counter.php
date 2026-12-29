<?php
/**
 * Computes item counts for each partial-reset tool.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only counters used by the Tools and Collections screens.
 */
class Tools_Counter {

	/**
	 * Count items handled by a tool.
	 *
	 * @param string               $task Task slug.
	 * @param array<string, mixed> $args Optional arguments, e.g. keep_active_theme.
	 * @return int
	 * @throws \RuntimeException When the task is unknown.
	 */
	public function count( $task, $args = array() ) {
		switch ( $task ) {
			case 'uploads-files':
				return $this->count_uploads();
			case 'themes-files':
				return $this->count_themes( $this->keep_active_theme( $args ) );
			case 'plugins-files':
				return $this->count_plugins();
			case 'wp-content-files':
				return $this->count_wp_content();
			case 'mu-plugins-files':
				return $this->count_mu_plugins();
			case 'htaccess-files':
				return $this->count_htaccess();
			case 'dropins':
				return $this->count_dropins();
			case 'pending-comments':
			case 'spam-comments':
			case 'trashed-comments':
			case 'pingbacks':
			case 'trackbacks':
			case 'all-comments':
				return $this->count_comments( $task );
			case 'all-options':
				return $this->count_all_options();
			case 'nav-menus':
				return count( wp_get_nav_menus() );
			case 'widgets':
				return $this->count_widgets();
			case 'transients':
				return $this->count_transients();
			case 'posts':
				return $this->count_posts_by_type( 'post' );
			case 'pages':
				return $this->count_posts_by_type( 'page' );
			case 'media':
				return $this->count_posts_by_type( 'attachment' );
			case 'posts-drafts':
				return $this->count_posts_by_type( 'post', 'draft' );
			case 'posts-auto-draft':
				return $this->count_posts_by_type( 'post', 'auto-draft' );
			case 'posts-empty-trash':
				return $this->count_posts_by_type( 'post', 'trash' );
			case 'pages-drafts':
				return $this->count_posts_by_type( 'page', 'draft' );
			case 'pages-auto-draft':
				return $this->count_posts_by_type( 'page', 'auto-draft' );
			case 'pages-empty-trash':
				return $this->count_posts_by_type( 'page', 'trash' );
			case 'pages-revisions':
				return $this->count_posts_by_type( 'revision' );
			case 'categories':
				return $this->count_categories();
			case 'tags':
				return $this->count_tags();
			case 'user-roles':
				return $this->count_custom_roles();
			case 'users':
				return $this->count_users();
			case 'empty-custom-tables':
				return $this->count_custom_tables( true );
			case 'drop-custom-tables':
				return $this->count_custom_tables( false );
			default:
				throw new \RuntimeException( wp_kses_post( sprintf( /* translators: %s: tool slug. */ __( 'Unknown tool: %s', 'mila-wp-reset' ), $task ) ) );
		}
	}

	/**
	 * Normalize the keep_active_theme flag.
	 *
	 * @param array<string, mixed> $args Arguments.
	 * @return bool
	 */
	private function keep_active_theme( $args ) {
		if ( ! array_key_exists( 'keep_active_theme', $args ) ) {
			return true;
		}

		return (bool) $args['keep_active_theme'];
	}

	/**
	 * Count entries in the uploads directory.
	 *
	 * @return int
	 */
	private function count_uploads() {
		$uploads = wp_upload_dir( null, false );

		return Filesystem_Helper::count_entries( $uploads['basedir'] );
	}

	/**
	 * Count themes that would be removed.
	 *
	 * @param bool $keep_active_theme Whether to keep the active theme and its parent.
	 * @return int
	 */
	private function count_themes( $keep_active_theme ) {
		$themes = wp_get_themes( array( 'errors' => null ) );
		$total  = is_array( $themes ) ? count( $themes ) : 0;

		if ( ! $keep_active_theme || $total <= 0 ) {
			return $total;
		}

		$active_stylesheet = get_stylesheet();
		$active_template   = get_template();
		$kept              = 0;

		if ( isset( $themes[ $active_stylesheet ] ) ) {
			++$kept;
		}
		if ( $active_template && $active_template !== $active_stylesheet && isset( $themes[ $active_template ] ) ) {
			++$kept;
		}

		return max( 0, $total - $kept );
	}

	/**
	 * Count plugins that would be removed (Mila WP Reset is excluded).
	 *
	 * @return int
	 */
	private function count_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = get_plugins();
		$count   = 0;

		foreach ( array_keys( $plugins ) as $plugin_file ) {
			if ( Tools_Runner::is_protected_plugin( $plugin_file ) ) {
				continue;
			}
			++$count;
		}

		return $count;
	}

	/**
	 * Count removable entries in wp-content.
	 *
	 * @return int
	 */
	private function count_wp_content() {
		return Filesystem_Helper::count_entries(
			WP_CONTENT_DIR,
			array( 'index.php', 'plugins', 'themes', 'uploads', 'mu-plugins' )
		);
	}

	/**
	 * Count removable entries in mu-plugins.
	 *
	 * @return int
	 */
	private function count_mu_plugins() {
		return Filesystem_Helper::count_entries( WPMU_PLUGIN_DIR, array( 'index.php' ) );
	}

	/**
	 * Count the .htaccess file.
	 *
	 * @return int
	 */
	private function count_htaccess() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		clearstatcache();

		return file_exists( get_home_path() . '.htaccess' ) ? 1 : 0;
	}

	/**
	 * Count existing drop-in files.
	 *
	 * @return int
	 */
	private function count_dropins() {
		if ( ! function_exists( 'get_dropins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$count = 0;
		foreach ( array_keys( get_dropins() ) as $file ) {
			if ( file_exists( trailingslashit( WP_CONTENT_DIR ) . $file ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Count comments by filter.
	 *
	 * @param string $type Filter slug.
	 * @return int
	 */
	private function count_comments( $type ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		switch ( $type ) {
			case 'all-comments':
				return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments}" );
			case 'pending-comments':
				return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE comment_approved = %s', $wpdb->comments, '0' ) );
			case 'spam-comments':
				return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE comment_approved = %s', $wpdb->comments, 'spam' ) );
			case 'trashed-comments':
				return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE comment_approved = %s', $wpdb->comments, 'trash' ) );
			case 'pingbacks':
				return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE comment_type = %s', $wpdb->comments, 'pingback' ) );
			case 'trackbacks':
				return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE comment_type = %s', $wpdb->comments, 'trackback' ) );
		}

		return 0;
	}

	/**
	 * Count rows in the options table.
	 *
	 * @return int
	 */
	private function count_all_options() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options}" );
	}

	/**
	 * Count widgets assigned to sidebars and orphan widget options.
	 *
	 * @return int
	 */
	private function count_widgets() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$sidebars = get_option( 'sidebars_widgets', array() );
		$count    = 0;

		if ( is_array( $sidebars ) ) {
			foreach ( $sidebars as $sidebar_id => $widgets ) {
				if ( 'array_version' === $sidebar_id || ! is_array( $widgets ) ) {
					continue;
				}
				$count += count( $widgets );
			}
		}

		$like      = $wpdb->esc_like( 'widget_' ) . '%';
		$instances = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE option_name LIKE %s', $wpdb->options, $like ) );

		return max( $count, $instances );
	}

	/**
	 * Count transient rows stored in options.
	 *
	 * @return int
	 */
	private function count_transients() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_' ) . '%',
				$wpdb->esc_like( '_site_transient_' ) . '%'
			)
		);
	}

	/**
	 * Count posts of a post type, optionally limited to a status.
	 *
	 * @param string      $post_type Post type.
	 * @param string|null $status    Optional post status.
	 * @return int
	 */
	private function count_posts_by_type( $post_type, $status = null ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		if ( null === $status ) {
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM %i WHERE post_type = %s',
					$wpdb->posts,
					$post_type
				)
			);
		}

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE post_type = %s AND post_status = %s',
				$wpdb->posts,
				$post_type,
				$status
			)
		);
	}

	/**
	 * Count categories excluding the default category.
	 *
	 * @return int
	 */
	private function count_categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		if ( is_wp_error( $terms ) ) {
			return 0;
		}

		$default = Value::int( get_option( 'default_category' ) );
		$count   = count( $terms );

		if ( in_array( $default, array_map( 'intval', $terms ), true ) ) {
			--$count;
		}

		return max( 0, $count );
	}

	/**
	 * Count tags.
	 *
	 * @return int
	 */
	private function count_tags() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'post_tag',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		return is_wp_error( $terms ) ? 0 : count( $terms );
	}

	/**
	 * Count roles that are not part of default WordPress.
	 *
	 * @return int
	 */
	private function count_custom_roles() {
		$roles = wp_roles()->roles;
		$count = 0;
		$core  = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );

		foreach ( array_keys( $roles ) as $role ) {
			if ( ! in_array( $role, $core, true ) ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Count users that would be deleted (non-administrators except the current user).
	 *
	 * @return int
	 */
	private function count_users() {
		$total       = count_users();
		$total_users = (int) $total['total_users'];
		$admins      = isset( $total['avail_roles']['administrator'] ) ? (int) $total['avail_roles']['administrator'] : count( Administrator_Guard::get_administrator_ids() );
		$current     = wp_get_current_user();
		$protected   = $admins;

		if ( ! Administrator_Guard::is_administrator( $current ) ) {
			++$protected;
		}

		return max( 0, $total_users - $protected );
	}

	/**
	 * Count custom tables, optionally only those containing rows.
	 *
	 * @param bool $only_non_empty Count only tables with at least one row.
	 * @return int
	 */
	private function count_custom_tables( $only_non_empty ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$tables = Tools_Runner::get_custom_tables();

		if ( ! $only_non_empty ) {
			return count( $tables );
		}

		$count = 0;
		foreach ( $tables as $table ) {
			$rows = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
			if ( (int) $rows > 0 ) {
				++$count;
			}
		}

		return $count;
	}
}
