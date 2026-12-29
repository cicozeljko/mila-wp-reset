<?php
/**
 * Catalog of all partial-reset tools shown on the Tools and Collections tabs.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

defined( 'ABSPATH' ) || exit;

/**
 * Defines tool groups, labels, capabilities and descriptions.
 *
 * @phpstan-type Tool array{task:string,action:string,title:string,description:string,description_collections?:string,touches_files:bool,touches_db:bool,countable:bool,in_collections:bool}
 * @phpstan-type ToolGroup array{title:string,icon:string,tasks:list<Tool>}
 */
class Tools_Catalog {

	/**
	 * Cached catalog for the current request.
	 *
	 * @var array<string, ToolGroup>|null
	 */
	private static $cache = null;

	/**
	 * Return all tool groups.
	 *
	 * @return array<string, ToolGroup>
	 */
	public static function get_groups() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$theme_note      = self::theme_description( false );
		$theme_coll_note = self::theme_description( true );
		$cache_note      = self::cache_description();
		$current_user    = wp_get_current_user();
		$current_email   = $current_user && $current_user->exists() ? $current_user->user_email : '';
		$uploads_path    = '<code>/wp-content/uploads</code>';
		$mu_plugins_path = '<code>/wp-content/mu-plugins</code>';
		$wp_content_path = '<code>/wp-content</code>';

		$groups = array(
			'files'      => array(
				'title' => __( 'File management tools', 'mila-wp-reset' ),
				'icon'  => 'files',
				'tasks' => array(
					array(
						'task'          => 'uploads-files',
						'action'        => 'clean',
						'title'         => __( "Empty 'uploads' folder", 'mila-wp-reset' ),
						'description'   => sprintf(
							/* translators: %s: uploads directory path wrapped in code tags. */
							__( 'Deletes every file and folder inside %s (images, videos, documents, subfolders…) together with attachment records. The uploads folder itself stays in place.', 'mila-wp-reset' ),
							$uploads_path
						),
						'touches_files' => true,
						'touches_db'    => true,
					),
					array(
						'task'                    => 'themes-files',
						'action'                  => 'delete',
						'title'                   => __( 'Delete all themes', 'mila-wp-reset' ),
						'description'             => $theme_note,
						'description_collections' => $theme_coll_note,
						'touches_files'           => true,
						'touches_db'              => true,
					),
					array(
						'task'          => 'plugins-files',
						'action'        => 'delete',
						'title'         => __( 'Delete all plugins', 'mila-wp-reset' ),
						'description'   => __( 'Deactivates and deletes every installed plugin except Mila WP Reset, which stays installed and active.', 'mila-wp-reset' ),
						'touches_files' => true,
						'touches_db'    => true,
					),
					array(
						'task'          => 'wp-content-files',
						'action'        => 'clean',
						'title'         => __( "Clean 'wp-content' folder", 'mila-wp-reset' ),
						'description'   => sprintf(
							/* translators: 1: wp-content directory path wrapped in code tags, 2: index.php, 3-6: preserved folder names. */
							__( 'Deletes files and folders inside %1$s except %2$s and the %3$s, %4$s, %5$s and %6$s folders.', 'mila-wp-reset' ),
							$wp_content_path,
							'<code>index.php</code>',
							'<code>plugins</code>',
							'<code>themes</code>',
							'<code>uploads</code>',
							'<code>mu-plugins</code>'
						),
						'touches_files' => true,
						'touches_db'    => false,
					),
					array(
						'task'          => 'mu-plugins-files',
						'action'        => 'delete',
						'title'         => __( 'Delete MU plugins', 'mila-wp-reset' ),
						'description'   => sprintf(
							/* translators: %s: mu-plugins directory path wrapped in code tags. */
							__( 'Deletes every must-use plugin inside %s. Must-use plugins cannot be deactivated from the dashboard, so removing their files is the only way to disable them.', 'mila-wp-reset' ),
							$mu_plugins_path
						),
						'touches_files' => true,
						'touches_db'    => false,
					),
					array(
						'task'          => 'htaccess-files',
						'action'        => 'delete',
						'title'         => __( "Delete '.htaccess' file", 'mila-wp-reset' ),
						'description'   => __( 'Deletes the .htaccess file from the WordPress root. This Apache configuration file is used for permalinks, redirects and caching rules; WordPress can regenerate the default rules afterwards.', 'mila-wp-reset' ),
						'touches_files' => true,
						'touches_db'    => false,
					),
					array(
						'task'          => 'dropins',
						'action'        => 'delete',
						'title'         => __( 'Delete drop-in plugins', 'mila-wp-reset' ),
						'description'   => __( 'Deletes drop-in files from wp-content such as advanced-cache.php, db.php, object-cache.php or maintenance.php. Drop-ins replace WordPress functionality and cannot be managed from the Plugins screen.', 'mila-wp-reset' ),
						'touches_files' => true,
						'touches_db'    => false,
					),
					array(
						'task'          => 'cache',
						'action'        => 'clean',
						'title'         => __( 'Purge cache', 'mila-wp-reset' ),
						'description'   => $cache_note,
						'touches_files' => true,
						'touches_db'    => true,
						'countable'     => false,
					),
				),
			),
			'comments'   => array(
				'title' => __( 'Comments management tools', 'mila-wp-reset' ),
				'icon'  => 'comments',
				'tasks' => array(
					array(
						'task'          => 'pending-comments',
						'action'        => 'delete',
						'title'         => __( 'Delete pending comments', 'mila-wp-reset' ),
						'description'   => __( 'Deletes comments that are waiting for moderation.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'spam-comments',
						'action'        => 'delete',
						'title'         => __( 'Delete spam comments', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all comments marked as spam.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'trashed-comments',
						'action'        => 'delete',
						'title'         => __( 'Delete trashed comments', 'mila-wp-reset' ),
						'description'   => __( 'Permanently deletes comments that are sitting in the Trash.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'pingbacks',
						'action'        => 'delete',
						'title'         => __( 'Delete pingbacks', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all pingbacks. Pingbacks notify other sites when you link to their articles.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'trackbacks',
						'action'        => 'delete',
						'title'         => __( 'Delete trackbacks', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all trackbacks. Trackbacks work similarly to pingbacks but use a different notification mechanism.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'all-comments',
						'action'        => 'delete',
						'title'         => __( 'Delete all comments', 'mila-wp-reset' ),
						'description'   => __( 'Deletes every comment regardless of status, including related comment meta.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
			'options'    => array(
				'title' => __( 'Options management tools', 'mila-wp-reset' ),
				'icon'  => 'options',
				'tasks' => array(
					array(
						'task'          => 'all-options',
						'action'        => 'reset',
						'title'         => __( 'Reset all options', 'mila-wp-reset' ),
						'description'   => __( 'Rebuilds the options table with WordPress defaults. Site title, URLs, admin email, timezone, language, the active theme and active plugins are restored afterwards, and Mila WP Reset data is kept.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'nav-menus',
						'action'        => 'delete',
						'title'         => __( 'Delete navigation menus', 'mila-wp-reset' ),
						'description'   => __( 'Deletes every navigation menu and its menu items.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'widgets',
						'action'        => 'delete',
						'title'         => __( 'Delete widgets', 'mila-wp-reset' ),
						'description'   => __( 'Removes all widget instances and clears every sidebar and widget area.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'transients',
						'action'        => 'delete',
						'title'         => __( 'Delete transients', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all regular and network transients stored in the options table.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
			'posts'      => array(
				'title' => __( 'Posts management tools', 'mila-wp-reset' ),
				'icon'  => 'posts',
				'tasks' => array(
					array(
						'task'          => 'posts',
						'action'        => 'delete',
						'title'         => __( 'Delete posts', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all posts in every status: published, draft, pending, private, scheduled and trashed.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'media',
						'action'        => 'delete',
						'title'         => __( 'Delete media', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all media library items from the database together with their files in the uploads folder.', 'mila-wp-reset' ),
						'touches_files' => true,
						'touches_db'    => true,
					),
					array(
						'task'          => 'posts-drafts',
						'action'        => 'delete',
						'title'         => __( 'Delete drafts', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all posts that have the draft status.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'posts-auto-draft',
						'action'        => 'delete',
						'title'         => __( 'Delete auto-drafts', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all auto-draft posts created by the editor.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'posts-empty-trash',
						'action'        => 'clean',
						'title'         => __( 'Empty trash', 'mila-wp-reset' ),
						'description'   => __( 'Permanently deletes all posts currently in the Trash.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
			'pages'      => array(
				'title' => __( 'Pages management tools', 'mila-wp-reset' ),
				'icon'  => 'pages',
				'tasks' => array(
					array(
						'task'          => 'pages',
						'action'        => 'delete',
						'title'         => __( 'Delete pages', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all pages in every status: published, draft, pending, private, scheduled and trashed.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'pages-revisions',
						'action'        => 'delete',
						'title'         => __( 'Delete revisions', 'mila-wp-reset' ),
						'description'   => __( 'Deletes every stored revision of posts and pages.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'pages-drafts',
						'action'        => 'delete',
						'title'         => __( 'Delete drafts', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all pages that have the draft status.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'pages-auto-draft',
						'action'        => 'delete',
						'title'         => __( 'Delete auto-drafts', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all auto-draft pages created by the editor.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'pages-empty-trash',
						'action'        => 'clean',
						'title'         => __( 'Empty trash', 'mila-wp-reset' ),
						'description'   => __( 'Permanently deletes all pages currently in the Trash.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
			'taxonomies' => array(
				'title' => __( 'Taxonomies management tools', 'mila-wp-reset' ),
				'icon'  => 'tags',
				'tasks' => array(
					array(
						'task'          => 'categories',
						'action'        => 'delete',
						'title'         => __( 'Delete categories', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all categories except the default category. Posts are kept and moved to the default category.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'tags',
						'action'        => 'delete',
						'title'         => __( 'Delete tags', 'mila-wp-reset' ),
						'description'   => __( 'Deletes all tags and removes them from posts. Posts themselves are kept.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
			'users'      => array(
				'title' => __( 'Users and roles management tools', 'mila-wp-reset' ),
				'icon'  => 'users',
				'tasks' => array(
					array(
						'task'          => 'user-roles',
						'action'        => 'reset',
						'title'         => __( 'Reset user roles', 'mila-wp-reset' ),
						'description'   => __( 'Restores the default WordPress roles and capabilities. Custom roles are removed; users who had only custom roles lose those roles. The Administrator role and its capabilities are kept unchanged.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'users',
						'action'        => 'delete',
						'title'         => __( 'Delete all users', 'mila-wp-reset' ),
						'description'   => sprintf(
							/* translators: %s: current administrator email wrapped in code tags. */
							__( 'Deletes all users except Administrator accounts and the current administrator %s. Content owned by deleted users is reassigned to the current administrator.', 'mila-wp-reset' ),
							'<code>' . esc_html( $current_email ) . '</code>'
						),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
			'local-data' => array(
				'title' => __( 'Local data management tools', 'mila-wp-reset' ),
				'icon'  => 'local',
				'tasks' => array(
					array(
						'task'          => 'cookies',
						'action'        => 'delete',
						'title'         => __( 'Delete cookies', 'mila-wp-reset' ),
						'description'   => __( 'Clears WordPress authentication cookies and logs you out of this browser.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => false,
						'countable'     => false,
					),
					array(
						'task'           => 'local-storage',
						'action'         => 'clean',
						'title'          => __( 'Clear local storage', 'mila-wp-reset' ),
						'description'    => __( 'Clears the HTML5 local storage of the current browser origin. This action runs entirely in your browser.', 'mila-wp-reset' ),
						'touches_files'  => false,
						'touches_db'     => false,
						'countable'      => false,
						'in_collections' => false,
					),
					array(
						'task'          => 'session',
						'action'        => 'delete',
						'title'         => __( 'Delete session data', 'mila-wp-reset' ),
						'description'   => __( 'Destroys the active PHP session, removing server-side session data.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => false,
						'countable'     => false,
					),
				),
			),
			'tables'     => array(
				'title' => __( 'Custom tables management tools', 'mila-wp-reset' ),
				'icon'  => 'tables',
				'tasks' => array(
					array(
						'task'          => 'empty-custom-tables',
						'action'        => 'clean',
						'title'         => __( 'Empty custom tables', 'mila-wp-reset' ),
						'description'   => __( 'Truncates custom tables created by themes or plugins. Custom tables are tables with the WordPress table prefix that are not part of WordPress core.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
					array(
						'task'          => 'drop-custom-tables',
						'action'        => 'delete',
						'title'         => __( 'Drop custom tables', 'mila-wp-reset' ),
						'description'   => __( 'Drops custom tables created by themes or plugins. Only tables with the WordPress table prefix that are not WordPress core tables are affected.', 'mila-wp-reset' ),
						'touches_files' => false,
						'touches_db'    => true,
					),
				),
			),
		);

		$normalized = array();
		foreach ( $groups as $group_key => $group ) {
			$tasks = array();
			foreach ( $group['tasks'] as $task ) {
				$normalized_task = array(
					'task'           => $task['task'],
					'action'         => $task['action'],
					'title'          => $task['title'],
					'description'    => $task['description'],
					'touches_files'  => $task['touches_files'],
					'touches_db'     => $task['touches_db'],
					'countable'      => isset( $task['countable'] ) ? (bool) $task['countable'] : true,
					'in_collections' => isset( $task['in_collections'] ) ? (bool) $task['in_collections'] : true,
				);
				if ( isset( $task['description_collections'] ) ) {
					$normalized_task['description_collections'] = $task['description_collections'];
				}
				$tasks[] = $normalized_task;
			}
			$normalized[ $group_key ] = array(
				'title' => $group['title'],
				'icon'  => $group['icon'],
				'tasks' => $tasks,
			);
		}

		self::$cache = $normalized;

		return self::$cache;
	}

	/**
	 * Return all tools keyed by task slug.
	 *
	 * @return array<string, Tool>
	 */
	public static function get_flat() {
		$flat = array();
		foreach ( self::get_groups() as $group ) {
			foreach ( $group['tasks'] as $task ) {
				$flat[ $task['task'] ] = $task;
			}
		}

		return $flat;
	}

	/**
	 * Get a single tool definition.
	 *
	 * @param string $task Task slug.
	 * @return Tool|null
	 */
	public static function get_task( $task ) {
		$flat = self::get_flat();

		return isset( $flat[ $task ] ) ? $flat[ $task ] : null;
	}

	/**
	 * Tools that can be added to a collection.
	 *
	 * @return array<string, string> Task slug => title.
	 */
	public static function get_collection_tasks() {
		$tasks = array();
		foreach ( self::get_flat() as $key => $task ) {
			if ( $task['in_collections'] ) {
				$tasks[ $key ] = $task['title'];
			}
		}

		return $tasks;
	}

	/**
	 * Build the dynamic description for the "Delete all themes" tool.
	 *
	 * @param bool $for_collections Whether the text is shown in the collections builder.
	 * @return string
	 */
	private static function theme_description( $for_collections = false ) {
		$theme = wp_get_theme();

		if ( ! $theme->exists() ) {
			return __( 'Deletes all installed themes.', 'mila-wp-reset' );
		}

		$parent = $theme->parent();

		if ( $parent ) {
			return sprintf(
				/* translators: 1: active theme name, 2: parent theme name. */
				__( 'Deletes all themes except the active theme %1$s and its parent theme %2$s.', 'mila-wp-reset' ),
				'<code>' . esc_html( (string) $theme->get( 'Name' ) ) . '</code>',
				'<code>' . esc_html( (string) $parent->get( 'Name' ) ) . '</code>'
			);
		}

		if ( $for_collections ) {
			return sprintf(
				/* translators: %s: active theme name. */
				__( 'Deletes all themes except the active theme %s. Collections always keep the active theme.', 'mila-wp-reset' ),
				'<code>' . esc_html( (string) $theme->get( 'Name' ) ) . '</code>'
			);
		}

		return sprintf(
			/* translators: %s: active theme name. */
			__( 'Deletes all themes except the active theme %s. Uncheck "Keep active theme" to delete it as well.', 'mila-wp-reset' ),
			'<code>' . esc_html( (string) $theme->get( 'Name' ) ) . '</code>'
		);
	}

	/**
	 * Build the dynamic description for "Purge cache".
	 *
	 * @return string
	 */
	private static function cache_description() {
		$plugins = array(
			array( 'Cache Enabler', class_exists( 'Cache_Enabler' ) ),
			array( 'W3 Total Cache', function_exists( 'w3tc_flush_all' ) ),
			array( 'WP Super Cache', function_exists( 'wp_cache_clear_cache' ) ),
			array( 'WP Fastest Cache', class_exists( 'WpFastestCache' ) ),
			array( 'Hyper Cache', class_exists( 'HyperCache' ) ),
			array( 'Autoptimize', class_exists( 'autoptimizeCache' ) ),
			array( 'LiteSpeed Cache', class_exists( '\LiteSpeed\Purge' ) ),
		);

		$items = array();
		foreach ( $plugins as $plugin ) {
			list( $name, $active ) = $plugin;
			$label                 = '<code>' . esc_html( $name ) . '</code>';
			if ( $active ) {
				$label .= ' <strong>' . esc_html__( '(active)', 'mila-wp-reset' ) . '</strong>';
			}
			$items[] = $label;
		}

		return sprintf(
			/* translators: %s: comma separated list of supported cache plugins. */
			__( 'Flushes the WordPress object cache and purges caches from supported caching plugins: %s.', 'mila-wp-reset' ),
			implode( ', ', $items )
		);
	}
}
