<?php
/**
 * Sidebar partial.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>}
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;
?>
<div class="mwr-side-card">
	<h2 class="mwr-side-card__title"><?php Template::icon( 'shield', 16 ); ?><span><?php esc_html_e( 'Before you reset', 'mila-wp-reset' ); ?></span></h2>
	<ol class="mwr-side-steps">
		<li><?php esc_html_e( 'Take a snapshot of your database.', 'mila-wp-reset' ); ?></li>
		<li><?php esc_html_e( 'Make sure you have a full backup of files and database.', 'mila-wp-reset' ); ?></li>
		<li><?php esc_html_e( 'Run destructive actions on staging first when possible.', 'mila-wp-reset' ); ?></li>
	</ol>
	<button type="button" class="mwr-btn mwr-btn--primary mwr-btn--full" data-goto-tab="snapshots">
		<?php Template::icon( 'snapshot', 15 ); ?>
		<span><?php esc_html_e( 'Open Snapshots', 'mila-wp-reset' ); ?></span>
	</button>
</div>

<?php $quick_links_collapsed = in_array( 'quick-links', $view['prefs']['collapsed'], true ); ?>
<details class="mwr-side-card mwr-side-card--collapsible" data-accordion="quick-links" <?php echo $quick_links_collapsed ? '' : 'open'; ?>>
	<summary class="mwr-side-card__title mwr-side-card__toggle">
		<?php Template::icon( 'tools', 16 ); ?>
		<span><?php esc_html_e( 'Quick links', 'mila-wp-reset' ); ?></span>
		<span class="mwr-side-card__chevron"><?php Template::icon( 'chevron', 16 ); ?></span>
	</summary>
	<ul class="mwr-side-links">
		<li>
			<a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>">
				<?php Template::icon( 'shield', 15 ); ?><span><?php esc_html_e( 'Site Health', 'mila-wp-reset' ); ?></span>
			</a>
		</li>
		<li>
			<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">
				<?php Template::icon( 'tools', 15 ); ?><span><?php esc_html_e( 'Manage plugins', 'mila-wp-reset' ); ?></span>
			</a>
		</li>
		<li>
			<a href="<?php echo esc_url( admin_url( 'themes.php' ) ); ?>">
				<?php Template::icon( 'pages', 15 ); ?><span><?php esc_html_e( 'Manage themes', 'mila-wp-reset' ); ?></span>
			</a>
		</li>
		<li>
			<a href="<?php echo esc_url( admin_url( 'tools.php' ) ); ?>">
				<?php Template::icon( 'external', 15 ); ?><span><?php esc_html_e( 'All tools', 'mila-wp-reset' ); ?></span>
			</a>
		</li>
		<li>
			<a href="<?php echo esc_url( 'https://artcentar.org' ); ?>" target="_blank" rel="noopener noreferrer">
				<?php Template::icon( 'globe', 15 ); ?><span>Artcentar.org</span>
			</a>
		</li>
	</ul>
</details>

<div class="mwr-side-card">
	<h2 class="mwr-side-card__title"><?php Template::icon( 'info', 16 ); ?><span><?php esc_html_e( 'System information', 'mila-wp-reset' ); ?></span></h2>
	<p class="mwr-side-text"><?php esc_html_e( 'Inspect server, WordPress, permissions and plugin details - useful when reporting an issue or checking whether files are writable.', 'mila-wp-reset' ); ?></p>
	<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--full" id="mwr-system-info-btn">
		<?php Template::icon( 'info', 15 ); ?>
		<span><?php esc_html_e( 'View system info', 'mila-wp-reset' ); ?></span>
	</button>
</div>
