<?php
/**
 * Settings tab.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>},
 *     settings: array{show_help:bool,remember_tab:bool},
 *     log: list<array{time:string,type:string,message:string}>,
 *     stats: array{snapshots:int,custom:int,collections:int}
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$collapsed = $view['prefs']['collapsed'];
$log_types = array(
	'info'    => __( 'Info', 'mila-wp-reset' ),
	'success' => __( 'Success', 'mila-wp-reset' ),
	'warning' => __( 'Warning', 'mila-wp-reset' ),
	'error'   => __( 'Error', 'mila-wp-reset' ),
);
?>
<details class="mwr-accordion" data-accordion="settings-general" <?php echo in_array( 'settings-general', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'settings', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Mila WP Reset Settings', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-info-panel mwr-info-panel--plain">
			<h3 class="mwr-info-panel__title"><?php esc_html_e( 'About this plugin', 'mila-wp-reset' ); ?></h3>
			<p class="mwr-note">
				<?php
				printf(
					/* translators: %s: plugin version. */
					esc_html__( 'Mila WP Reset v%s - a clean, self-contained toolkit for resetting, snapshotting and maintaining WordPress.', 'mila-wp-reset' ),
					esc_html( MWR_VERSION )
				);
				?>
			</p>
			<ul class="mwr-feature-list">
				<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Site Reset, Full Reset and Custom Reset with saved configurations', 'mila-wp-reset' ); ?></span></li>
				<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Database snapshots: create, restore, download, compare and schedule', 'mila-wp-reset' ); ?></span></li>
				<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( '37 targeted cleanup tools with live item counts', 'mila-wp-reset' ); ?></span></li>
				<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Collections with one-click runs and automatic schedules', 'mila-wp-reset' ); ?></span></li>
			</ul>
		</div>

		<form id="mwr-settings-form" autocomplete="off">
			<div class="mwr-config-card">
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-setting-show-help" <?php checked( ! empty( $view['settings']['show_help'] ) ); ?> />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Show contextual help banners', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'Displays a short explanatory banner at the top of each tab. You can also dismiss individual banners.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-setting-remember-tab" <?php checked( ! empty( $view['settings']['remember_tab'] ) ); ?> />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Remember the last opened tab', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'When disabled, the panel always opens on the Reset tab for this user.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
			</div>
			<div class="mwr-form-actions">
				<button type="submit" class="mwr-btn mwr-btn--primary" id="mwr-settings-save">
					<?php Template::icon( 'save', 15 ); ?>
					<span><?php esc_html_e( 'Save settings', 'mila-wp-reset' ); ?></span>
				</button>
			</div>
		</form>
	</div>
</details>

<details class="mwr-accordion" data-accordion="settings-activity" <?php echo in_array( 'settings-activity', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'history', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Recent Activity', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<?php if ( empty( $view['log'] ) ) : ?>
			<p class="mwr-list__empty"><?php esc_html_e( 'No activity recorded yet. Snapshots, resets, tools and schedule changes will appear here.', 'mila-wp-reset' ); ?></p>
		<?php else : ?>
			<ul class="mwr-log-list">
				<?php foreach ( $view['log'] as $entry ) : ?>
					<?php $type = isset( $log_types[ $entry['type'] ] ) ? $entry['type'] : 'info'; ?>
					<li class="mwr-log-row">
						<span class="mwr-badge mwr-badge--<?php echo esc_attr( 'success' === $type ? 'success' : ( 'error' === $type ? 'danger' : ( 'warning' === $type ? 'warning' : 'muted' ) ) ); ?>">
							<?php echo esc_html( $log_types[ $type ] ); ?>
						</span>
						<span class="mwr-log-row__message"><?php echo esc_html( $entry['message'] ); ?></span>
						<span class="mwr-log-row__time"><?php echo esc_html( $entry['time'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</details>

<details class="mwr-accordion" data-accordion="settings-data" <?php echo in_array( 'settings-data', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'tables', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Plugin Data', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<p class="mwr-note"><?php esc_html_e( 'Mila WP Reset stores its data in prefixed WordPress options and keeps each snapshot in separate database tables. Removing the plugin through the Plugins screen deletes all of this plugin data, including snapshot tables.', 'mila-wp-reset' ); ?></p>
		<div class="mwr-stat-grid">
			<div class="mwr-stat-card">
				<span class="mwr-stat-card__value"><?php echo esc_html( (string) $view['stats']['snapshots'] ); ?></span>
				<span class="mwr-stat-card__label"><?php esc_html_e( 'Snapshots', 'mila-wp-reset' ); ?></span>
			</div>
			<div class="mwr-stat-card">
				<span class="mwr-stat-card__value"><?php echo esc_html( (string) $view['stats']['custom'] ); ?></span>
				<span class="mwr-stat-card__label"><?php esc_html_e( 'Saved custom resets', 'mila-wp-reset' ); ?></span>
			</div>
			<div class="mwr-stat-card">
				<span class="mwr-stat-card__value"><?php echo esc_html( (string) $view['stats']['collections'] ); ?></span>
				<span class="mwr-stat-card__label"><?php esc_html_e( 'Collections', 'mila-wp-reset' ); ?></span>
			</div>
		</div>
	</div>
</details>
