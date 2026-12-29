<?php
/**
 * Builds the view data and renders the admin page template.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Admin;

use MilaWpReset\Models\Tools_Runner;
use MilaWpReset\Services\Automation_Service;
use MilaWpReset\Services\Settings;
use MilaWpReset\Services\Tools_Catalog;
use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the single-page admin application.
 */
class Admin_Page {

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'mila-wp-reset' ) );
		}

		if ( ! function_exists( 'get_plugins' ) || ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$view = $this->build_view();

		require MWR_PLUGIN_DIR . 'templates/admin-page.php';
	}

	/**
	 * Build all template data.
	 *
	 * @return array<string, mixed>
	 */
	private function build_view() {
		$prefs      = Settings::get_ui_preferences();
		$settings   = Settings::get();
		$active_tab = $settings['remember_tab'] ? $prefs['active_tab'] : 'reset';
		$groups     = Tools_Catalog::get_groups();
		$config     = Automation_Service::instance()->get_config();

		$snapshots   = get_option( Settings::OPTION_SNAPSHOTS, array() );
		$resets      = get_option( Settings::OPTION_CUSTOM_RESETS, array() );
		$collections = get_option( Settings::OPTION_COLLECTIONS, array() );

		$count_users   = count_users();
		$admins_only   = (int) $count_users['total_users'] > 20;
		$users         = $this->get_users( $admins_only );
		$users_warning = $admins_only ? __( 'More than 20 users were found, so only administrators are listed.', 'mila-wp-reset' ) : '';

		$tools_meta = array();
		foreach ( Tools_Catalog::get_flat() as $task => $definition ) {
			$tools_meta[ $task ] = array(
				'title'  => $definition['title'],
				'action' => $definition['action'],
			);
		}

		$view = array(
			'prefs'              => $prefs,
			'settings'           => $settings,
			'active_tab'         => $active_tab,
			'groups'             => $groups,
			'schedule'           => $config,
			'days'               => Automation_Service::days(),
			'themes'             => $this->get_themes(),
			'plugins'            => $this->get_plugins(),
			'users'              => $users,
			'users_warning'      => $users_warning,
			'blog_info'          => array(
				'name'        => get_bloginfo( 'name' ),
				'description' => get_bloginfo( 'description' ),
				'url'         => get_bloginfo( 'url' ),
				'admin_email' => get_option( 'admin_email', '' ),
			),
			'current_user_email' => wp_get_current_user()->user_email,
			'stats'              => array(
				'snapshots'   => is_array( $snapshots ) ? count( $snapshots ) : 0,
				'custom'      => is_array( $resets ) ? count( $resets ) : 0,
				'collections' => is_array( $collections ) ? count( $collections ) : 0,
			),
			'log'                => $this->get_formatted_log(),
			'wp_version'         => get_bloginfo( 'version' ),
		);

		$js_config = array(
			'restUrl'       => esc_url_raw( rest_url( 'mila-wp-reset/v1' ) ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'downloadUrl'   => esc_url_raw( admin_url( 'admin-post.php' ) ),
			'downloadNonce' => wp_create_nonce( 'mwr_download_snapshot' ),
			'wpVersion'     => $view['wp_version'],
			'activeTab'     => $active_tab,
			'prefs'         => $prefs,
			'settings'      => $settings,
			'tools'         => $tools_meta,
			'strings'       => $this->get_js_strings(),
		);

		$view['js_config'] = $js_config;

		return $view;
	}

	/**
	 * Collect installed themes.
	 *
	 * @return list<array{stylesheet:string,name:string,version:string,active:bool}>
	 */
	private function get_themes() {
		$active_stylesheet = get_stylesheet();
		$themes            = array();

		foreach ( wp_get_themes( array( 'errors' => null ) ) as $stylesheet => $theme ) {
			$themes[] = array(
				'stylesheet' => Value::string( $stylesheet ),
				'name'       => Value::string( $theme->get( 'Name' ) ),
				'version'    => Value::string( $theme->get( 'Version' ) ),
				'active'     => $stylesheet === $active_stylesheet,
			);
		}

		return $themes;
	}

	/**
	 * Collect installed plugins.
	 *
	 * @return list<array{filename:string,name:string,version:string,active:bool,protected:bool}>
	 */
	private function get_plugins() {
		$plugins = array();

		foreach ( get_plugins() as $file => $data ) {
			if ( ! is_array( $data ) ) {
				continue;
			}
			$filename = Value::string( $file );
			if ( '' === $filename ) {
				continue;
			}
			$plugins[] = array(
				'filename'  => $filename,
				'name'      => Value::string( isset( $data['Name'] ) ? $data['Name'] : '' ),
				'version'   => Value::string( isset( $data['Version'] ) ? $data['Version'] : '' ),
				'active'    => is_plugin_active( $filename ),
				'protected' => Tools_Runner::is_protected_plugin( $filename ),
			);
		}

		return $plugins;
	}

	/**
	 * Collect users (administrators only when the site has more than 20 users).
	 *
	 * @param bool $administrators_only Whether to list administrators only.
	 * @return list<array{login:string,email:string,roles:string,is_current:bool,is_admin:bool}>
	 */
	private function get_users( $administrators_only = false ) {
		$current_id = get_current_user_id();
		$query      = array( 'number' => -1 );

		if ( $administrators_only ) {
			$query['role'] = 'administrator';
		}

		$users = array();
		foreach ( get_users( $query ) as $user ) {
			$users[] = array(
				'login'      => $user->user_login,
				'email'      => $user->user_email,
				'roles'      => implode( ', ', (array) $user->roles ),
				'is_current' => (int) $user->ID === $current_id,
				'is_admin'   => in_array( 'administrator', (array) $user->roles, true ),
			);
		}

		return $users;
	}

	/**
	 * Format activity log entries for display.
	 *
	 * @return list<array{time:string,type:string,message:string}>
	 */
	private function get_formatted_log() {
		$entries = array();

		foreach ( Settings::get_log() as $entry ) {
			if ( empty( $entry['time'] ) || ! is_scalar( $entry['time'] ) ) {
				continue;
			}
			$entries[] = array(
				'time'    => Value::string( wp_date( 'M j, Y H:i', Value::int( $entry['time'] ) ) ),
				'type'    => isset( $entry['type'] ) ? sanitize_key( Value::string( $entry['type'] ) ) : 'info',
				'message' => Value::string( isset( $entry['message'] ) ? $entry['message'] : '' ),
			);
		}

		return $entries;
	}

	/**
	 * Translatable strings exposed to JavaScript.
	 *
	 * @return array<string, string>
	 */
	private function get_js_strings() {
		return array(
			'processing'                 => __( 'Processing…', 'mila-wp-reset' ),
			'network_error'              => __( 'Network request failed. Check your connection and try again.', 'mila-wp-reset' ),
			/* translators: %s: HTTP status code. */
			'request_failed'             => __( 'Request failed (%s).', 'mila-wp-reset' ),
			'confirm_title'              => __( 'Please confirm', 'mila-wp-reset' ),
			'cancel'                     => __( 'Cancel', 'mila-wp-reset' ),
			'confirm'                    => __( 'Confirm', 'mila-wp-reset' ),
			'close'                      => __( 'Close', 'mila-wp-reset' ),
			'run'                        => __( 'Run', 'mila-wp-reset' ),
			'delete'                     => __( 'Delete', 'mila-wp-reset' ),
			'unknown_error'              => __( 'Something went wrong. Please try again.', 'mila-wp-reset' ),
			'type_reset_error'           => __( 'Type RESET in the confirmation field first.', 'mila-wp-reset' ),
			'reset_confirm_default'      => __( 'You are about to reset your database. All content, users except administrator accounts, and Mila WP Reset data will be removed. This cannot be undone.', 'mila-wp-reset' ),
			'reset_confirm_full'         => __( 'You are about to perform a Full Reset. All database data and site files will be removed except administrator accounts and Mila WP Reset. This cannot be undone.', 'mila-wp-reset' ),
			'reset_confirm_custom'       => __( 'You are about to run a custom reset using the options configured below. This cannot be undone.', 'mila-wp-reset' ),
			'reset_now'                  => __( 'Reset now', 'mila-wp-reset' ),
			'reset_running'              => __( 'Resetting your site. Please wait…', 'mila-wp-reset' ),
			'reset_done'                 => __( 'Reset completed. Reloading…', 'mila-wp-reset' ),
			'save_custom_title'          => __( 'Save custom reset', 'mila-wp-reset' ),
			'save_custom_label'          => __( 'Configuration name', 'mila-wp-reset' ),
			'save_custom_placeholder'    => __( 'e.g. Before theme update', 'mila-wp-reset' ),
			'save_custom_confirm'        => __( 'Save custom reset', 'mila-wp-reset' ),
			'name_required'              => __( 'Please enter a name.', 'mila-wp-reset' ),
			'custom_saved'               => __( 'Custom reset saved.', 'mila-wp-reset' ),
			'custom_deleted'             => __( 'Custom reset deleted.', 'mila-wp-reset' ),
			'custom_delete_title'        => __( 'Delete custom reset', 'mila-wp-reset' ),
			'custom_delete_confirm'      => __( 'Delete this saved custom reset? This cannot be undone.', 'mila-wp-reset' ),
			'custom_running'             => __( 'Running custom reset…', 'mila-wp-reset' ),
			'snapshot_name_required'     => __( 'Please enter a snapshot name.', 'mila-wp-reset' ),
			'snapshot_created'           => __( 'Snapshot created.', 'mila-wp-reset' ),
			'snapshot_deleted'           => __( 'Snapshot deleted.', 'mila-wp-reset' ),
			'snapshot_restoring'         => __( 'Restoring snapshot…', 'mila-wp-reset' ),
			'snapshot_restore_title'     => __( 'Restore snapshot', 'mila-wp-reset' ),
			'snapshot_restore_confirm'   => __( 'Restore this snapshot? The database tables will be replaced with the snapshot copy. This cannot be undone.', 'mila-wp-reset' ),
			/* translators: 1: snapshot WordPress version, 2: current WordPress version. */
			'snapshot_version_warning'   => __( 'Warning: this snapshot was taken on WordPress %1$s, while the site currently runs WordPress %2$s. Restoring a snapshot across different WordPress versions may cause issues.', 'mila-wp-reset' ),
			'snapshot_delete_title'      => __( 'Delete snapshot', 'mila-wp-reset' ),
			'snapshot_delete_confirm'    => __( 'Delete this snapshot and its copied tables? This cannot be undone.', 'mila-wp-reset' ),
			'snapshot_compare_loading'   => __( 'Comparing snapshot with the current database…', 'mila-wp-reset' ),
			'snapshot_compare_title'     => __( 'Snapshot comparison', 'mila-wp-reset' ),
			'snapshot_downloading'       => __( 'Preparing SQL export…', 'mila-wp-reset' ),
			'snapshot_downloaded'        => __( 'Snapshot downloaded.', 'mila-wp-reset' ),
			'bulk_delete_title'          => __( 'Delete selected items', 'mila-wp-reset' ),
			'bulk_delete_confirm'        => __( 'Delete the selected items? This cannot be undone.', 'mila-wp-reset' ),
			'no_selection'               => __( 'Select at least one item first.', 'mila-wp-reset' ),
			'tool_confirm_title'         => __( 'Run this tool', 'mila-wp-reset' ),
			'tool_confirm'               => __( 'You are about to run:', 'mila-wp-reset' ),
			'tool_running'               => __( 'Running tool…', 'mila-wp-reset' ),
			'tool_done'                  => __( 'Tool finished.', 'mila-wp-reset' ),
			'tool_local_storage_note'    => __( 'This clears localStorage for this site in this browser.', 'mila-wp-reset' ),
			'tool_skip_current_theme'    => __( 'the current theme will be kept', 'mila-wp-reset' ),
			'tool_include_current_theme' => __( 'the current theme will be deleted too', 'mila-wp-reset' ),
			'collection_saved'           => __( 'Collection saved.', 'mila-wp-reset' ),
			'collection_running'         => __( 'Running collection…', 'mila-wp-reset' ),
			'collection_done'            => __( 'Collection finished.', 'mila-wp-reset' ),
			'collection_deleted'         => __( 'Collection deleted.', 'mila-wp-reset' ),
			'collection_name_required'   => __( 'Enter a collection name.', 'mila-wp-reset' ),
			'collection_tasks_required'  => __( 'Select at least one tool.', 'mila-wp-reset' ),
			'collection_run_title'       => __( 'Run collection', 'mila-wp-reset' ),
			'collection_run_confirm'     => __( 'Run every tool in this collection now? This cannot be undone.', 'mila-wp-reset' ),
			'collection_delete_title'    => __( 'Delete collection', 'mila-wp-reset' ),
			'collection_delete_confirm'  => __( 'Delete this collection? Its schedule will be removed too. This cannot be undone.', 'mila-wp-reset' ),
			'schedule_saved'             => __( 'Snapshot schedule saved.', 'mila-wp-reset' ),
			'settings_saved'             => __( 'Settings saved.', 'mila-wp-reset' ),
			'system_loading'             => __( 'Loading system information…', 'mila-wp-reset' ),
			'system_title'               => __( 'System information', 'mila-wp-reset' ),
			'system_error'               => __( 'Could not load system information.', 'mila-wp-reset' ),
			'summary_keep_themes'        => __( 'Keep themes as they are', 'mila-wp-reset' ),
			'summary_themes'             => __( 'Themes:', 'mila-wp-reset' ),
			'summary_keep_plugins'       => __( 'Keep plugins as they are', 'mila-wp-reset' ),
			'summary_plugins'            => __( 'Plugins:', 'mila-wp-reset' ),
			'summary_keep_users'         => __( 'Keep all users as they are', 'mila-wp-reset' ),
			'summary_users'              => __( 'Users to keep:', 'mila-wp-reset' ),
			'summary_keep_blog'          => __( 'Keep site info as it is', 'mila-wp-reset' ),
			'summary_blog'               => __( 'Site info:', 'mila-wp-reset' ),
			'summary_keep_plugin_data'   => __( 'Keep Mila WP Reset data', 'mila-wp-reset' ),
			'summary_plugin_data'        => __( 'Mila WP Reset data to keep:', 'mila-wp-reset' ),
			'summary_snapshots'          => __( 'Snapshots', 'mila-wp-reset' ),
			'summary_custom_resets'      => __( 'Custom resets', 'mila-wp-reset' ),
			'summary_collections'        => __( 'Collections', 'mila-wp-reset' ),
			'summary_visibility'         => __( 'Settings and visibility', 'mila-wp-reset' ),
			'summary_blog_name'          => __( 'Title', 'mila-wp-reset' ),
			'summary_blog_desc'          => __( 'Tagline', 'mila-wp-reset' ),
			'summary_blog_url'           => __( 'URL', 'mila-wp-reset' ),
			'summary_blog_email'         => __( 'Admin email', 'mila-wp-reset' ),
			'action_activate'            => __( 'activate', 'mila-wp-reset' ),
			'action_deactivate'          => __( 'deactivate', 'mila-wp-reset' ),
			'action_uninstall'           => __( 'delete', 'mila-wp-reset' ),
			'snapshot_table_rows'        => __( 'rows', 'mila-wp-reset' ),
			'snapshot_source_auto'       => __( 'Automatic', 'mila-wp-reset' ),
			'snapshot_source_manual'     => __( 'Manual', 'mila-wp-reset' ),
			'snapshot_restore_btn'       => __( 'Restore', 'mila-wp-reset' ),
			'compare_only_current'       => __( 'Only in current database', 'mila-wp-reset' ),
			'compare_only_snapshot'      => __( 'Only in snapshot', 'mila-wp-reset' ),
			'compare_identical'          => __( 'Identical tables', 'mila-wp-reset' ),
			'compare_differences'        => __( 'Different tables', 'mila-wp-reset' ),
			'compare_no_only_current'    => __( 'No tables exist only in the current database.', 'mila-wp-reset' ),
			'compare_no_only_snapshot'   => __( 'No tables exist only in the snapshot.', 'mila-wp-reset' ),
			'compare_no_identical'       => __( 'No identical tables.', 'mila-wp-reset' ),
			'compare_no_differences'     => __( 'No differences found.', 'mila-wp-reset' ),
			'compare_current_rows'       => __( 'Current rows', 'mila-wp-reset' ),
			'compare_snapshot_rows'      => __( 'Snapshot rows', 'mila-wp-reset' ),
			'compare_rows_label'         => __( 'rows', 'mila-wp-reset' ),
			'compare_schema_changed'     => __( 'Schema changed', 'mila-wp-reset' ),
			'compare_schema_same'        => __( 'Schema identical', 'mila-wp-reset' ),
			'compare_data_changed'       => __( 'Data changed', 'mila-wp-reset' ),
			'compare_data_same'          => __( 'Data identical', 'mila-wp-reset' ),
			'compare_legend_removed'     => __( 'Snapshot only', 'mila-wp-reset' ),
			'compare_legend_added'       => __( 'Current only', 'mila-wp-reset' ),
			'compare_empty'              => __( 'Everything matches.', 'mila-wp-reset' ),
			'snapshot_restore_running'   => __( 'Restoring snapshot. Reloading…', 'mila-wp-reset' ),
		);
	}
}
