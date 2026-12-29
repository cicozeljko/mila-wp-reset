<?php
/**
 * Executes every partial-reset tool against files and the database.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

use MilaWpReset\Services\Automation_Service;
use MilaWpReset\Services\Settings;
use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Destructive tool implementations. Every tool returns an action hint
 * ("keep" or "reload") plus the number of affected items.
 */
class Tools_Runner {

	/**
	 * Determine whether a plugin belongs to Mila WP Reset and must never be removed.
	 *
	 * @param string $plugin_file Plugin basename, e.g. folder/plugin.php.
	 * @return bool
	 */
	public static function is_protected_plugin( $plugin_file ) {
		$plugin_file = wp_normalize_path( (string) $plugin_file );
		$own_file    = wp_normalize_path( MWR_PLUGIN_BASENAME );

		if ( $plugin_file === $own_file ) {
			return true;
		}

		$own_dir    = dirname( $own_file );
		$plugin_dir = dirname( $plugin_file );

		if ( '.' === $own_dir || '' === $own_dir ) {
			return false;
		}

		return '.' !== $plugin_dir && '' !== $plugin_dir && 0 === strpos( $plugin_file, $own_dir . '/' );
	}

	/**
	 * Return custom database tables: prefixed tables that are not WordPress core tables.
	 *
	 * @return string[]
	 */
	public static function get_custom_tables() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$found = $wpdb->get_col(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$wpdb->esc_like( $wpdb->prefix ) . '%'
			)
		);

		if ( ! is_array( $found ) ) {
			return array();
		}

		$core = array_values( (array) $wpdb->tables( 'all', true ) );
		$core = array_unique(
			array_merge(
				$core,
				array(
					$wpdb->users,
					$wpdb->usermeta,
					$wpdb->posts,
					$wpdb->postmeta,
					$wpdb->comments,
					$wpdb->commentmeta,
					$wpdb->terms,
					$wpdb->termmeta,
					$wpdb->term_taxonomy,
					$wpdb->term_relationships,
					$wpdb->links,
					$wpdb->options,
				)
			)
		);

		$custom = array();
		foreach ( $found as $table ) {
			if ( ! is_scalar( $table ) ) {
				continue;
			}
			$table = (string) $table;
			if ( in_array( $table, $core, true ) ) {
				continue;
			}
			$custom[] = $table;
		}

		return $custom;
	}

	/**
	 * Execute a tool.
	 *
	 * @param string               $task Tool slug.
	 * @param array<string, mixed> $args Optional arguments.
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When the tool is unknown or fails.
	 */
	public function run( $task, $args = array() ) {
		$args = is_array( $args ) ? $args : array();

		switch ( $task ) {
			case 'uploads-files':
				return $this->empty_uploads();
			case 'themes-files':
				return $this->delete_all_themes( ! array_key_exists( 'keep_active_theme', $args ) || (bool) $args['keep_active_theme'] );
			case 'plugins-files':
				return $this->delete_all_plugins();
			case 'wp-content-files':
				return $this->clean_wp_content();
			case 'mu-plugins-files':
				return $this->delete_mu_plugins();
			case 'htaccess-files':
				return $this->delete_htaccess();
			case 'dropins':
				return $this->delete_dropins();
			case 'cache':
				return $this->purge_cache();
			case 'pending-comments':
			case 'spam-comments':
			case 'trashed-comments':
			case 'pingbacks':
			case 'trackbacks':
			case 'all-comments':
				return $this->delete_comments( $task );
			case 'all-options':
				return $this->reset_all_options();
			case 'nav-menus':
				return $this->delete_nav_menus();
			case 'widgets':
				return $this->delete_widgets();
			case 'transients':
				return $this->delete_transients();
			case 'posts':
				return $this->delete_posts_by_type( 'post' );
			case 'pages':
				return $this->delete_posts_by_type( 'page' );
			case 'media':
				return $this->delete_media();
			case 'posts-drafts':
				return $this->delete_posts_by_type( 'post', 'draft' );
			case 'posts-auto-draft':
				return $this->delete_posts_by_type( 'post', 'auto-draft' );
			case 'posts-empty-trash':
				return $this->delete_posts_by_type( 'post', 'trash' );
			case 'pages-drafts':
				return $this->delete_posts_by_type( 'page', 'draft' );
			case 'pages-auto-draft':
				return $this->delete_posts_by_type( 'page', 'auto-draft' );
			case 'pages-empty-trash':
				return $this->delete_posts_by_type( 'page', 'trash' );
			case 'pages-revisions':
				return $this->delete_revisions();
			case 'categories':
				return $this->delete_categories();
			case 'tags':
				return $this->delete_tags();
			case 'user-roles':
				return $this->reset_user_roles();
			case 'users':
				return $this->delete_users();
			case 'cookies':
				return $this->delete_cookies();
			case 'session':
				return $this->destroy_session();
			case 'local-storage':
				return array(
					'action'   => 'keep',
					'affected' => 0,
				);
			case 'empty-custom-tables':
				return $this->empty_custom_tables();
			case 'drop-custom-tables':
				return $this->drop_custom_tables();
			default:
				throw new \RuntimeException( wp_kses_post( sprintf( /* translators: %s: tool slug. */ __( 'Unknown tool: %s', 'mila-wp-reset' ), $task ) ) );
		}
	}

	/**
	 * Empty uploads and remove attachment records.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function empty_uploads() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$uploads = wp_upload_dir( null, false );
		Filesystem_Helper::delete_contents( $uploads['basedir'] );

		$affected = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE post_type = %s',
				$wpdb->posts,
				'attachment'
			)
		);

		$wpdb->query(
			(string) $wpdb->prepare(
				'DELETE FROM %i WHERE post_id IN (SELECT ID FROM %i WHERE post_type = %s)',
				$wpdb->postmeta,
				$wpdb->posts,
				'attachment'
			)
		);

		$wpdb->query(
			(string) $wpdb->prepare(
				'DELETE FROM %i WHERE post_type = %s',
				$wpdb->posts,
				'attachment'
			)
		);

		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => $affected,
		);
	}

	/**
	 * Delete all themes, optionally keeping the active theme and its parent.
	 *
	 * @param bool $keep_active_theme Keep active theme and parent.
	 * @return array{action:string,affected:int}
	 */
	private function delete_all_themes( $keep_active_theme ) {
		$themes            = wp_get_themes( array( 'errors' => null ) );
		$active_stylesheet = get_stylesheet();
		$active_template   = get_template();
		$themes_root       = get_theme_root();
		$deleted           = 0;

		foreach ( $themes as $stylesheet => $theme ) {
			$stylesheet = $theme->get_stylesheet();

			if ( $keep_active_theme && ( $stylesheet === $active_stylesheet || $stylesheet === $active_template ) ) {
				continue;
			}

			$directory = $themes_root . '/' . $stylesheet;

			if ( is_dir( $directory ) && Filesystem_Helper::is_inside( $directory, $themes_root ) ) {
				Filesystem_Helper::delete_directory( $directory );
				++$deleted;
			}
		}

		if ( ! $keep_active_theme ) {
			update_option( 'template', '' );
			update_option( 'stylesheet', '' );
			update_option( 'current_theme', '' );
		}

		if ( ! function_exists( 'wp_clean_themes_cache' ) ) {
			require_once ABSPATH . 'wp-admin/includes/theme.php';
		}

		wp_clean_themes_cache();
		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => $deleted,
		);
	}

	/**
	 * Deactivate and delete all plugins except Mila WP Reset.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When a plugin cannot be deleted.
	 */
	private function delete_all_plugins() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';

		$plugins = get_plugins();
		$targets = array();

		foreach ( array_keys( $plugins ) as $plugin_file ) {
			if ( self::is_protected_plugin( $plugin_file ) ) {
				continue;
			}
			$targets[] = $plugin_file;
		}

		if ( empty( $targets ) ) {
			return array(
				'action'   => 'keep',
				'affected' => 0,
			);
		}

		deactivate_plugins( $targets, true );

		$result = delete_plugins( $targets );

		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( wp_kses_post( $result->get_error_message() ) );
		}

		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => count( $targets ),
		);
	}

	/**
	 * Delete everything inside wp-content except index.php and the main folders.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When the wp-content directory cannot be read.
	 */
	private function clean_wp_content() {
		$skip     = array( '.', '..', 'index.php', 'plugins', 'themes', 'uploads', 'mu-plugins' );
		$entries  = scandir( WP_CONTENT_DIR );
		$affected = 0;

		if ( false === $entries ) {
			throw new \RuntimeException( wp_kses_post( __( 'Could not read the wp-content directory.', 'mila-wp-reset' ) ) );
		}

		foreach ( $entries as $entry ) {
			if ( in_array( $entry, $skip, true ) ) {
				continue;
			}

			$path = WP_CONTENT_DIR . DIRECTORY_SEPARATOR . $entry;

			if ( is_dir( $path ) && ! is_link( $path ) ) {
				Filesystem_Helper::delete_directory( $path );
			} else {
				Filesystem_Helper::delete_file( $path );
			}
			++$affected;
		}

		return array(
			'action'   => 'keep',
			'affected' => $affected,
		);
	}

	/**
	 * Delete everything inside mu-plugins except index.php.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When the mu-plugins directory cannot be read.
	 */
	private function delete_mu_plugins() {
		if ( ! defined( 'WPMU_PLUGIN_DIR' ) || ! is_dir( WPMU_PLUGIN_DIR ) ) {
			return array(
				'action'   => 'keep',
				'affected' => 0,
			);
		}

		$entries  = scandir( WPMU_PLUGIN_DIR );
		$affected = 0;

		if ( false === $entries ) {
			throw new \RuntimeException( wp_kses_post( __( 'Could not read the mu-plugins directory.', 'mila-wp-reset' ) ) );
		}

		foreach ( $entries as $entry ) {
			if ( '.' === $entry || '..' === $entry || 'index.php' === $entry ) {
				continue;
			}

			$path = WPMU_PLUGIN_DIR . DIRECTORY_SEPARATOR . $entry;

			if ( is_dir( $path ) && ! is_link( $path ) ) {
				Filesystem_Helper::delete_directory( $path );
			} else {
				Filesystem_Helper::delete_file( $path );
			}
			++$affected;
		}

		return array(
			'action'   => 'keep',
			'affected' => $affected,
		);
	}

	/**
	 * Delete the root .htaccess file.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When the .htaccess file is missing or not writable.
	 */
	private function delete_htaccess() {
		if ( ! function_exists( 'get_home_path' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$htaccess = get_home_path() . '.htaccess';
		clearstatcache();

		if ( ! file_exists( $htaccess ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'The .htaccess file does not exist.', 'mila-wp-reset' ) ) );
		}

		if ( ! wp_is_writable( $htaccess ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'The .htaccess file is not writable.', 'mila-wp-reset' ) ) );
		}

		Filesystem_Helper::delete_file( $htaccess );

		return array(
			'action'   => 'keep',
			'affected' => 1,
		);
	}

	/**
	 * Delete known drop-in files from wp-content.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_dropins() {
		if ( ! function_exists( 'get_dropins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$deleted = 0;

		foreach ( array_keys( get_dropins() ) as $file ) {
			$path = trailingslashit( WP_CONTENT_DIR ) . $file;
			if ( file_exists( $path ) ) {
				Filesystem_Helper::delete_file( $path );
				++$deleted;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $deleted,
		);
	}

	/**
	 * Flush the WordPress object cache and common cache plugins.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function purge_cache() {
		wp_cache_flush();

		try {
			$this->call_optional_static( 'Cache_Enabler', 'clear_complete_cache' );
			if ( function_exists( 'w3tc_flush_all' ) ) {
				w3tc_flush_all();
			}
			if ( function_exists( 'wp_cache_clear_cache' ) ) {
				wp_cache_clear_cache();
			}
			if ( class_exists( 'WpFastestCache' ) ) {
				$fastest = new \WpFastestCache();
				if ( method_exists( $fastest, 'deleteCache' ) ) {
					$fastest->deleteCache( true );
				}
			}
			if ( class_exists( 'HyperCache' ) && isset( \HyperCache::$instance ) && is_object( \HyperCache::$instance ) && method_exists( \HyperCache::$instance, 'hook_hyper_cache_clean' ) ) {
				\HyperCache::$instance->hook_hyper_cache_clean();
			}
			$this->call_optional_static( 'autoptimizeCache', 'clearall' );
			$this->call_optional_static( '\LiteSpeed\Purge', 'purge_all' );
			if ( function_exists( 'rocket_clean_domain' ) ) {
				rocket_clean_domain();
			}
		} catch ( \Throwable $e ) {
			Settings::log(
				sprintf(
					/* translators: %s: error message. */
					__( 'Cache purge finished with a warning: %s', 'mila-wp-reset' ),
					$e->getMessage()
				),
				'warning'
			);
		}

		return array(
			'action'   => 'keep',
			'affected' => 0,
		);
	}

	/**
	 * Invoke a static method from an optional cache plugin class when available.
	 *
	 * @param string $class_name  Fully qualified class name.
	 * @param string $method_name Static method name.
	 * @return void
	 */
	private function call_optional_static( $class_name, $method_name ) {
		if ( ! class_exists( $class_name ) || ! method_exists( $class_name, $method_name ) ) {
			return;
		}

		$callable = array( $class_name, $method_name );
		if ( is_callable( $callable ) ) {
			call_user_func( $callable );
		}
	}

	/**
	 * Delete comments matching a filter.
	 *
	 * @param string $type Comment filter slug.
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When the comment filter is unknown.
	 */
	private function delete_comments( $type ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		if ( 'all-comments' === $type ) {
			$affected = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments}" );
			$wpdb->query( "DELETE FROM {$wpdb->commentmeta}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- complete cleanup.
			$wpdb->query( "DELETE FROM {$wpdb->comments}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- complete cleanup.
			wp_cache_flush();

			return array(
				'action'   => 'keep',
				'affected' => $affected,
			);
		}

		$filters = array(
			'pending-comments' => array( 'comment_approved', '0' ),
			'spam-comments'    => array( 'comment_approved', 'spam' ),
			'trashed-comments' => array( 'comment_approved', 'trash' ),
			'pingbacks'        => array( 'comment_type', 'pingback' ),
			'trackbacks'       => array( 'comment_type', 'trackback' ),
		);

		if ( ! isset( $filters[ $type ] ) ) {
			throw new \RuntimeException( wp_kses_post( sprintf( /* translators: %s: comment filter slug. */ __( 'Unknown comment filter: %s', 'mila-wp-reset' ), $type ) ) );
		}

		list( $column, $value ) = $filters[ $type ];

		$affected = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE %i = %s',
				$wpdb->comments,
				$column,
				$value
			)
		);

		$wpdb->query(
			(string) $wpdb->prepare(
				'DELETE FROM %i WHERE %i = %s',
				$wpdb->comments,
				$column,
				$value
			)
		);

		$wpdb->query( "DELETE cm FROM {$wpdb->commentmeta} cm LEFT JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id WHERE c.comment_ID IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- removes orphaned meta.
		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => $affected,
		);
	}

	/**
	 * Reset all options to WordPress defaults while preserving site basics and plugin data.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function reset_all_options() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$preserved_site = array(
			'blogname'        => get_option( 'blogname' ),
			'blogdescription' => get_option( 'blogdescription' ),
			'admin_email'     => get_option( 'admin_email' ),
			'siteurl'         => get_option( 'siteurl' ),
			'home'            => get_option( 'home' ),
			'blog_public'     => get_option( 'blog_public' ),
			'timezone_string' => get_option( 'timezone_string' ),
			'gmt_offset'      => get_option( 'gmt_offset' ),
			'WPLANG'          => get_option( 'WPLANG' ),
			'date_format'     => get_option( 'date_format' ),
			'time_format'     => get_option( 'time_format' ),
			'start_of_week'   => get_option( 'start_of_week' ),
		);

		$active_plugins = get_option( 'active_plugins', array() );
		$stylesheet     = get_stylesheet();
		$affected       = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options}" );

		$roles_key   = 'wp_user_roles';
		$saved_roles = false;
		if ( function_exists( 'wp_roles' ) ) {
			$roles_key   = Value::string( wp_roles()->role_key, 'wp_user_roles' );
			$saved_roles = get_option( $roles_key, false );
		}

		$own_options = Settings::all_options();
		$saved_own   = array();

		foreach ( $own_options as $own_option ) {
			$row = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT option_name, option_value FROM %i WHERE option_name = %s',
					$wpdb->options,
					$own_option
				)
			);
			if ( ! is_object( $row ) ) {
				continue;
			}
			$data = get_object_vars( $row );
			$name = Value::string( isset( $data['option_name'] ) ? $data['option_name'] : '' );
			if ( '' === $name ) {
				continue;
			}
			$saved_own[ $name ] = maybe_unserialize( Value::string( isset( $data['option_value'] ) ? $data['option_value'] : '' ) );
		}

		$wpdb->query( "DELETE FROM {$wpdb->options}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- intentional complete reset.
		wp_cache_flush();

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		require_once ABSPATH . 'wp-admin/includes/schema.php';
		populate_options();

		foreach ( $preserved_site as $option_name => $option_value ) {
			if ( null !== $option_value && false !== $option_value ) {
				update_option( $option_name, $option_value );
			}
		}

		if ( $stylesheet && wp_get_theme( $stylesheet )->exists() ) {
			switch_theme( $stylesheet );
		}

		update_option( 'active_plugins', is_array( $active_plugins ) ? $active_plugins : array() );

		if ( false !== $saved_roles ) {
			update_option( $roles_key, $saved_roles );
		}

		foreach ( $saved_own as $option_name => $option_value ) {
			update_option( $option_name, $option_value, false );
		}

		update_option( 'fresh_site', 0 );

		Automation_Service::instance()->sync_schedules();

		flush_rewrite_rules();
		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => $affected,
		);
	}

	/**
	 * Delete all navigation menus.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_nav_menus() {
		$menus = wp_get_nav_menus();
		$count = 0;

		foreach ( $menus as $menu ) {
			if ( wp_delete_nav_menu( $menu->term_id ) ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Remove all widgets and clear sidebars.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_widgets() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$sidebars = get_option( 'sidebars_widgets', array() );
		$cleared  = array();

		if ( is_array( $sidebars ) ) {
			foreach ( $sidebars as $sidebar_id => $widgets ) {
				if ( 'array_version' === $sidebar_id ) {
					$cleared[ $sidebar_id ] = is_array( $widgets ) ? $widgets : array();
				} else {
					$cleared[ $sidebar_id ] = array();
				}
			}
		}

		$like    = $wpdb->esc_like( 'widget_' ) . '%';
		$deleted = $wpdb->query(
			(string) $wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s',
				$wpdb->options,
				$like
			)
		);

		wp_set_sidebars_widgets( $cleared );
		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => (int) $deleted,
		);
	}

	/**
	 * Delete all transients stored in options.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_transients() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$deleted = $wpdb->query(
			(string) $wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_' ) . '%',
				$wpdb->esc_like( '_site_transient_' ) . '%'
			)
		);

		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => (int) $deleted,
		);
	}

	/**
	 * Collect post IDs for a type and optional status.
	 *
	 * @param string      $post_type Post type.
	 * @param string|null $status    Optional post status.
	 * @return int[]
	 */
	private function get_post_ids( $post_type, $status = null ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		if ( null === $status ) {
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT ID FROM %i WHERE post_type = %s',
					$wpdb->posts,
					$post_type
				)
			);
		} else {
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					'SELECT ID FROM %i WHERE post_type = %s AND post_status = %s',
					$wpdb->posts,
					$post_type,
					$status
				)
			);
		}

		return array_map( 'intval', (array) $ids );
	}

	/**
	 * Permanently delete posts of a type and optional status.
	 *
	 * @param string      $post_type Post type.
	 * @param string|null $status    Optional post status.
	 * @return array{action:string,affected:int}
	 */
	private function delete_posts_by_type( $post_type, $status = null ) {
		$ids   = $this->get_post_ids( $post_type, $status );
		$count = 0;

		foreach ( $ids as $id ) {
			if ( wp_delete_post( $id, true ) ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Delete all media attachments and their files.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_media() {
		$ids   = $this->get_post_ids( 'attachment' );
		$count = 0;

		foreach ( $ids as $id ) {
			if ( wp_delete_attachment( $id, true ) ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Delete all post revisions.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_revisions() {
		$ids   = $this->get_post_ids( 'revision' );
		$count = 0;

		foreach ( $ids as $id ) {
			if ( wp_delete_post_revision( $id ) ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Delete all categories except the default one.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When categories cannot be loaded.
	 */
	private function delete_categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		if ( is_wp_error( $terms ) ) {
			throw new \RuntimeException( wp_kses_post( $terms->get_error_message() ) );
		}

		$default = Value::int( get_option( 'default_category' ) );
		$count   = 0;

		foreach ( $terms as $term_id ) {
			$term_id = (int) $term_id;
			if ( $term_id === $default ) {
				continue;
			}
			$deleted = wp_delete_term( $term_id, 'category' );
			if ( true === $deleted ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Delete all tags.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When tags cannot be loaded.
	 */
	private function delete_tags() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'post_tag',
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);

		if ( is_wp_error( $terms ) ) {
			throw new \RuntimeException( wp_kses_post( $terms->get_error_message() ) );
		}

		$count = 0;
		foreach ( $terms as $term_id ) {
			$deleted = wp_delete_term( (int) $term_id, 'post_tag' );
			if ( true === $deleted ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Restore default WordPress roles and capabilities while keeping the Administrator role unchanged.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function reset_user_roles() {
		global $wp_roles;

		$role_key = 'wp_user_roles';
		if ( is_object( $wp_roles ) && isset( $wp_roles->role_key ) ) {
			$role_key = Value::string( $wp_roles->role_key, 'wp_user_roles' );
		}

		$administrator = Administrator_Guard::get_role_definition();
		$before        = is_object( $wp_roles ) && isset( $wp_roles->roles ) && is_array( $wp_roles->roles ) ? count( $wp_roles->roles ) : 0;

		delete_option( $role_key );
		// Clear the cached roles object so populate_roles() recreates the defaults.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- intentional cache reset after deleting the roles option.
		$wp_roles = null;
		wp_roles();

		require_once ABSPATH . 'wp-admin/includes/schema.php';
		populate_roles();
		Administrator_Guard::restore_role_definition( $administrator );
		wp_cache_flush();

		$after = count( wp_roles()->roles );

		return array(
			'action'   => 'keep',
			'affected' => max( 0, $before - $after ),
		);
	}

	/**
	 * Delete every user except Administrator accounts and the current user, reassigning content.
	 *
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When there is no logged-in administrator.
	 */
	private function delete_users() {
		$current = wp_get_current_user();

		if ( ! $current || ! $current->exists() ) {
			throw new \RuntimeException( wp_kses_post( __( 'No logged-in administrator found.', 'mila-wp-reset' ) ) );
		}

		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$protected_ids   = Administrator_Guard::get_administrator_ids();
		$protected_ids[] = (int) $current->ID;
		$protected_ids   = array_values( array_unique( $protected_ids ) );

		$user_ids = get_users(
			array(
				'number' => -1,
				'fields' => 'ids',
			)
		);

		$count = 0;
		foreach ( $user_ids as $user_id ) {
			$user_id = Value::int( $user_id );
			if ( in_array( $user_id, $protected_ids, true ) ) {
				continue;
			}
			if ( wp_delete_user( $user_id, (int) $current->ID ) ) {
				++$count;
			}
		}

		return array(
			'action'   => 'keep',
			'affected' => $count,
		);
	}

	/**
	 * Delete WordPress authentication cookies and force logout.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function delete_cookies() {
		wp_clear_auth_cookie();

		$expire = time() - YEAR_IN_SECONDS;

		foreach ( array_keys( $_COOKIE ) as $name ) {
			$name = (string) $name;
			if ( ! preg_match( '/^[A-Za-z0-9_\-]+$/', $name ) ) {
				continue;
			}
			if ( 'wordpress_test_cookie' !== $name && ! preg_match( '/^(wordpress_|wp-|wp_)/', $name ) ) {
				continue;
			}

			setcookie( $name, '', $expire, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
			unset( $_COOKIE[ $name ] );
		}

		return array(
			'action'   => 'reload',
			'affected' => 0,
		);
	}

	/**
	 * Destroy the active PHP session.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function destroy_session() {
		if ( session_status() === PHP_SESSION_ACTIVE ) {
			$_SESSION = array();
			session_destroy();
		}

		return array(
			'action'   => 'reload',
			'affected' => 0,
		);
	}

	/**
	 * Truncate every custom table.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function empty_custom_tables() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$tables = self::get_custom_tables();

		foreach ( $tables as $table ) {
			$wpdb->query( (string) $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- explicit cleanup tool.
		}

		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => count( $tables ),
		);
	}

	/**
	 * Drop every custom table.
	 *
	 * @return array{action:string,affected:int}
	 */
	private function drop_custom_tables() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$tables = self::get_custom_tables();

		foreach ( $tables as $table ) {
			$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- explicit cleanup tool.
		}

		wp_cache_flush();

		return array(
			'action'   => 'keep',
			'affected' => count( $tables ),
		);
	}
}
