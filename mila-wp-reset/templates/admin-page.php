<?php
/**
 * Main admin page template.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     active_tab: string,
 *     wp_version: string,
 *     stats: array{snapshots:int,custom:int,collections:int},
 *     js_config: array<string, mixed>
 * } $view View data built by Admin_Page.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$active_tab = $view['active_tab'];

$tabs = array(
	'reset'       => array(
		'label' => __( 'Reset', 'mila-wp-reset' ),
		'icon'  => 'reset',
	),
	'snapshots'   => array(
		'label' => __( 'Snapshots', 'mila-wp-reset' ),
		'icon'  => 'snapshot',
	),
	'tools'       => array(
		'label' => __( 'Tools', 'mila-wp-reset' ),
		'icon'  => 'tools',
	),
	'collections' => array(
		'label' => __( 'Collections', 'mila-wp-reset' ),
		'icon'  => 'collections',
	),
	'settings'    => array(
		'label' => __( 'Settings', 'mila-wp-reset' ),
		'icon'  => 'settings',
	),
	'help'        => array(
		'label' => __( 'Help', 'mila-wp-reset' ),
		'icon'  => 'help',
	),
);
?>
<div class="mwr-app" id="mwr-app">
	<header class="mwr-header">
		<div class="mwr-header__brand">
			<?php Template::logo( 46 ); ?>
			<div>
				<h1 class="mwr-header__title">
					<?php esc_html_e( 'Mila WP Reset', 'mila-wp-reset' ); ?>
					<span class="mwr-version">v<?php echo esc_html( MWR_VERSION ); ?></span>
				</h1>
				<p class="mwr-header__subtitle"><?php esc_html_e( 'Reset, snapshot and clean your WordPress site from one safe control panel.', 'mila-wp-reset' ); ?></p>
			</div>
		</div>
		<div class="mwr-header__stats" aria-label="<?php esc_attr_e( 'Site overview', 'mila-wp-reset' ); ?>">
			<div class="mwr-stat">
				<span class="mwr-stat__label"><?php esc_html_e( 'WordPress', 'mila-wp-reset' ); ?></span>
				<span class="mwr-stat__value"><?php echo esc_html( $view['wp_version'] ); ?></span>
			</div>
			<div class="mwr-stat">
				<span class="mwr-stat__label"><?php esc_html_e( 'Snapshots', 'mila-wp-reset' ); ?></span>
				<span class="mwr-stat__value" id="mwr-stat-snapshots"><?php echo esc_html( (string) $view['stats']['snapshots'] ); ?></span>
			</div>
			<div class="mwr-stat">
				<span class="mwr-stat__label"><?php esc_html_e( 'Custom resets', 'mila-wp-reset' ); ?></span>
				<span class="mwr-stat__value" id="mwr-stat-custom"><?php echo esc_html( (string) $view['stats']['custom'] ); ?></span>
			</div>
			<div class="mwr-stat">
				<span class="mwr-stat__label"><?php esc_html_e( 'Collections', 'mila-wp-reset' ); ?></span>
				<span class="mwr-stat__value" id="mwr-stat-collections"><?php echo esc_html( (string) $view['stats']['collections'] ); ?></span>
			</div>
		</div>
	</header>

	<div class="mwr-layout">
		<main class="mwr-main">
			<div class="mwr-tab-select">
				<label class="mwr-detail-label" for="mwr-tab-select"><?php esc_html_e( 'Choose a section', 'mila-wp-reset' ); ?></label>
				<select class="mwr-select" id="mwr-tab-select">
					<?php foreach ( $tabs as $tab_key => $tab ) : ?>
						<option value="<?php echo esc_attr( $tab_key ); ?>" <?php selected( $tab_key, $active_tab ); ?>>
							<?php echo esc_html( $tab['label'] ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<nav class="mwr-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Mila WP Reset sections', 'mila-wp-reset' ); ?>">
				<?php foreach ( $tabs as $tab_key => $tab ) : ?>
					<button
						type="button"
						class="mwr-tab<?php echo $tab_key === $active_tab ? ' is-active' : ''; ?>"
						role="tab"
						id="mwr-tab-<?php echo esc_attr( $tab_key ); ?>"
						aria-controls="mwr-panel-<?php echo esc_attr( $tab_key ); ?>"
						aria-selected="<?php echo $tab_key === $active_tab ? 'true' : 'false'; ?>"
						tabindex="<?php echo $tab_key === $active_tab ? '0' : '-1'; ?>"
						data-tab="<?php echo esc_attr( $tab_key ); ?>"
					>
						<?php Template::icon( $tab['icon'], 17 ); ?>
						<span><?php echo esc_html( $tab['label'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</nav>

			<div class="mwr-panels">
				<?php foreach ( $tabs as $tab_key => $tab ) : ?>
					<section
						class="mwr-panel"
						id="mwr-panel-<?php echo esc_attr( $tab_key ); ?>"
						role="tabpanel"
						aria-labelledby="mwr-tab-<?php echo esc_attr( $tab_key ); ?>"
						data-panel="<?php echo esc_attr( $tab_key ); ?>"
						<?php echo $tab_key === $active_tab ? '' : 'hidden'; ?>
					>
						<?php require MWR_PLUGIN_DIR . 'templates/partials/tab-' . $tab_key . '.php'; ?>
					</section>
				<?php endforeach; ?>
			</div>
		</main>

		<aside class="mwr-sidebar">
			<?php require MWR_PLUGIN_DIR . 'templates/partials/sidebar.php'; ?>
		</aside>
	</div>

	<dialog class="mwr-dialog" id="mwr-dialog" aria-labelledby="mwr-dialog-title">
		<div class="mwr-dialog__card">
			<header class="mwr-dialog__head">
				<h2 class="mwr-dialog__title" id="mwr-dialog-title"></h2>
				<button type="button" class="mwr-dialog__close" id="mwr-dialog-close" aria-label="<?php esc_attr_e( 'Close', 'mila-wp-reset' ); ?>">
					<?php Template::icon( 'close', 18 ); ?>
				</button>
			</header>
			<div class="mwr-dialog__body" id="mwr-dialog-body"></div>
			<footer class="mwr-dialog__foot" id="mwr-dialog-foot"></footer>
		</div>
	</dialog>

	<dialog class="mwr-dialog mwr-dialog--progress" id="mwr-progress-dialog" aria-live="polite">
		<div class="mwr-dialog__card">
			<div class="mwr-progress">
				<span class="mwr-spinner mwr-spinner--lg" aria-hidden="true"></span>
				<p class="mwr-progress__text" id="mwr-progress-text"></p>
			</div>
		</div>
	</dialog>

	<div class="mwr-toasts" id="mwr-toasts" aria-live="polite" aria-atomic="false"></div>

	<script type="application/json" id="mwr-config"><?php echo wp_json_encode( $view['js_config'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON inside a non-executable script tag with hex flags. ?></script>
</div>
