<?php
/**
 * Uninstall routine: removes plugin options, user preferences, cron events and snapshot tables.
 *
 * @package MilaWpReset
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove plugin data for the current site.
 *
 * @return void
 */
function mwr_uninstall_site() {
	/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
	global $wpdb;

	$snapshots = get_option( 'mwr_snapshots', array() );

	if ( is_array( $snapshots ) ) {
		foreach ( $snapshots as $snapshot ) {
			if ( ! is_array( $snapshot ) || empty( $snapshot['tables'] ) || ! is_array( $snapshot['tables'] ) ) {
				continue;
			}
			foreach ( $snapshot['tables'] as $table ) {
				if ( ! is_array( $table ) || empty( $table['snapshot_table'] ) || ! is_scalar( $table['snapshot_table'] ) ) {
					continue;
				}
				$snapshot_table = (string) $table['snapshot_table'];
				if ( 1 !== preg_match( '/^mwr_s_[a-f0-9]{12}_\d+$/', $snapshot_table ) ) {
					continue;
				}
				$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $snapshot_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- uninstall cleanup.
			}
		}
	}

	$options = array(
		'mwr_settings',
		'mwr_snapshots',
		'mwr_automated_snapshots',
		'mwr_custom_resets',
		'mwr_collections',
		'mwr_install_time',
		'mwr_plugin_version',
		'mwr_log',
	);

	foreach ( $options as $option_name ) {
		delete_option( $option_name );
	}

	delete_metadata( 'user', 0, 'mwr_ui_preferences', '', true );
	delete_transient( 'mwr_wp_versions' );

	foreach ( array( 'mwr_auto_snapshot_hourly', 'mwr_auto_snapshot_daily', 'mwr_auto_snapshot_weekly', 'mwr_auto_snapshot_monthly', 'mwr_run_scheduled_collection' ) as $hook ) {
		wp_clear_scheduled_hook( $hook );
	}
}

mwr_uninstall_site();
