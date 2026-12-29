<?php
/**
 * Site Reset accordion.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>},
 *     current_user_email: string
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$collapsed = $view['prefs']['collapsed'];
?>
<details class="mwr-accordion" data-accordion="reset-site" <?php echo in_array( 'reset-site', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'reset', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Site Reset', 'mila-wp-reset' ); ?></span>
		<span class="mwr-badge mwr-badge--danger"><?php esc_html_e( 'Database', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<p class="mwr-lead">
			<?php esc_html_e( 'Site Reset restores your database to a fresh WordPress installation while keeping your files and essential site settings. All of the following items are removed:', 'mila-wp-reset' ); ?>
		</p>

		<div class="mwr-split">
			<div class="mwr-info-panel mwr-info-panel--danger">
				<h3 class="mwr-info-panel__title"><?php esc_html_e( 'Removed', 'mila-wp-reset' ); ?></h3>
				<ul class="mwr-check-list">
					<li><?php Template::icon( 'close', 15 ); ?><span><?php esc_html_e( 'Pages, posts, media and comments', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'close', 15 ); ?><span><?php esc_html_e( 'Custom database tables (tables using the WordPress table prefix)', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'close', 15 ); ?><span><?php esc_html_e( 'Users except administrator accounts', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'close', 15 ); ?><span><?php esc_html_e( 'Mila WP Reset data: snapshots and plugin options', 'mila-wp-reset' ); ?></span></li>
				</ul>
			</div>
			<div class="mwr-info-panel mwr-info-panel--safe">
				<h3 class="mwr-info-panel__title"><?php esc_html_e( 'Kept', 'mila-wp-reset' ); ?></h3>
				<ul class="mwr-check-list">
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Current administrator:', 'mila-wp-reset' ); ?> <strong><?php echo esc_html( $view['current_user_email'] ); ?></strong></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'All Administrator accounts', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Files, uploads, themes, plugins and must-use plugins', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Site title, tagline, URLs, admin email, timezone, language and date formats', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Database tables that do not use the WordPress table prefix', 'mila-wp-reset' ); ?></span></li>
				</ul>
			</div>
		</div>

		<div class="mwr-callout mwr-callout--warning">
			<?php Template::icon( 'warning', 17 ); ?>
			<p><?php esc_html_e( 'There is no undo. Type RESET below and confirm to continue.', 'mila-wp-reset' ); ?></p>
		</div>

		<form class="mwr-reset-form mwr-inline-form" id="mwr-reset-default-form" data-type="default" autocomplete="off">
			<label class="mwr-sr-only" for="mwr-reset-confirm-default"><?php esc_html_e( 'Type RESET to confirm', 'mila-wp-reset' ); ?></label>
			<input type="text" class="mwr-input mwr-input--confirm" id="mwr-reset-confirm-default" placeholder="RESET" autocomplete="off" spellcheck="false" />
			<button type="submit" class="mwr-btn mwr-btn--danger">
				<?php Template::icon( 'reset', 16 ); ?>
				<span><?php esc_html_e( 'Reset', 'mila-wp-reset' ); ?></span>
			</button>
		</form>
	</div>
</details>
