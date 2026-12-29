<?php
/**
 * Help tab: beginner-friendly guide, FAQ, glossary and safety checklist.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>}
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$collapsed = $view['prefs']['collapsed'];
?>
<div class="mwr-help-intro">
	<span class="mwr-help-intro__icon"><?php Template::icon( 'help', 26 ); ?></span>
	<div>
		<h2 class="mwr-help-intro__title"><?php esc_html_e( 'New to Mila WP Reset? Start here', 'mila-wp-reset' ); ?></h2>
		<p class="mwr-help-intro__text"><?php esc_html_e( 'This guide explains every part of the plugin in plain language. You do not need to know how to code to use it safely - just follow the steps and read each confirmation before you continue.', 'mila-wp-reset' ); ?></p>
	</div>
</div>

<details class="mwr-accordion" data-accordion="help-quick-start" <?php echo in_array( 'help-quick-start', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'play', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Quick start in 4 steps', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<ol class="mwr-help-steps">
			<li class="mwr-help-step">
				<span class="mwr-help-step__num">1</span>
				<div>
					<h3><?php esc_html_e( 'Take a snapshot first', 'mila-wp-reset' ); ?></h3>
					<p><?php esc_html_e( 'Open the Snapshots tab, give the snapshot a clear name like “Before testing” and click Take Snapshot. A snapshot saves a copy of your database so you can go back to that moment if something goes wrong.', 'mila-wp-reset' ); ?></p>
					<button type="button" class="mwr-btn mwr-btn--primary mwr-btn--sm" data-goto-tab="snapshots">
						<?php Template::icon( 'snapshot', 14 ); ?>
						<span><?php esc_html_e( 'Open Snapshots', 'mila-wp-reset' ); ?></span>
					</button>
				</div>
			</li>
			<li class="mwr-help-step">
				<span class="mwr-help-step__num">2</span>
				<div>
					<h3><?php esc_html_e( 'Choose what you want to do', 'mila-wp-reset' ); ?></h3>
					<p><?php esc_html_e( 'Use Reset to start the site over, Tools for one small cleanup task, or Collections to run several tools together. Each tab is explained below.', 'mila-wp-reset' ); ?></p>
				</div>
			</li>
			<li class="mwr-help-step">
				<span class="mwr-help-step__num">3</span>
				<div>
					<h3><?php esc_html_e( 'Read the confirmation and type RESET when asked', 'mila-wp-reset' ); ?></h3>
					<p><?php esc_html_e( 'Every destructive action asks you to confirm. Site, Full and Custom resets also require you to type the word RESET in the confirmation field before the Reset button works.', 'mila-wp-reset' ); ?></p>
				</div>
			</li>
			<li class="mwr-help-step">
				<span class="mwr-help-step__num">4</span>
				<div>
					<h3><?php esc_html_e( 'Check the result and restore if needed', 'mila-wp-reset' ); ?></h3>
					<p><?php esc_html_e( 'The page reloads or the item counts refresh automatically. If the result is not what you expected, open Snapshots and restore the snapshot you created in step 1.', 'mila-wp-reset' ); ?></p>
				</div>
			</li>
		</ol>

		<div class="mwr-callout mwr-callout--warning">
			<?php Template::icon( 'warning', 17 ); ?>
			<p><?php esc_html_e( 'Resets and tools are permanent and there is no undo button. Snapshots protect database data only - always keep a separate full backup of your files as well.', 'mila-wp-reset' ); ?></p>
		</div>
	</div>
</details>

<details class="mwr-accordion" data-accordion="help-tabs" <?php echo in_array( 'help-tabs', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'pages', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'What each tab does', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-help-cards">
			<article class="mwr-help-card">
				<div class="mwr-help-card__head">
					<span class="mwr-accordion__icon"><?php Template::icon( 'reset', 17 ); ?></span>
					<h3><?php esc_html_e( 'Reset', 'mila-wp-reset' ); ?></h3>
				</div>
				<p><?php esc_html_e( 'Starts your website over with a clean database. Choose the level of reset you need:', 'mila-wp-reset' ); ?></p>
				<ul class="mwr-check-list">
					<li><?php Template::icon( 'check', 15 ); ?><span><strong><?php esc_html_e( 'Site Reset', 'mila-wp-reset' ); ?></strong> - <?php esc_html_e( 'rebuilds the database but keeps files, uploads, themes and plugins.', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><strong><?php esc_html_e( 'Full Reset', 'mila-wp-reset' ); ?></strong> - <?php esc_html_e( 'removes database data and site files; only Administrator accounts and this plugin remain.', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><strong><?php esc_html_e( 'Custom Reset', 'mila-wp-reset' ); ?></strong> - <?php esc_html_e( 'you choose what happens to themes, plugins, users, site info and plugin data.', 'mila-wp-reset' ); ?></span></li>
				</ul>
				<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-goto-tab="reset">
					<span><?php esc_html_e( 'Go to Reset', 'mila-wp-reset' ); ?></span>
				</button>
			</article>

			<article class="mwr-help-card">
				<div class="mwr-help-card__head">
					<span class="mwr-accordion__icon"><?php Template::icon( 'snapshot', 17 ); ?></span>
					<h3><?php esc_html_e( 'Snapshots', 'mila-wp-reset' ); ?></h3>
				</div>
				<p><?php esc_html_e( 'Save, restore, download and compare copies of your database. You can also schedule automatic snapshots every hour, day, week or month.', 'mila-wp-reset' ); ?></p>
				<ul class="mwr-check-list">
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'A snapshot contains database tables only - not images or theme/plugin files.', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Take one before every reset or risky tool.', 'mila-wp-reset' ); ?></span></li>
				</ul>
				<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-goto-tab="snapshots">
					<span><?php esc_html_e( 'Go to Snapshots', 'mila-wp-reset' ); ?></span>
				</button>
			</article>

			<article class="mwr-help-card">
				<div class="mwr-help-card__head">
					<span class="mwr-accordion__icon"><?php Template::icon( 'tools', 17 ); ?></span>
					<h3><?php esc_html_e( 'Tools', 'mila-wp-reset' ); ?></h3>
				</div>
				<p><?php esc_html_e( '37 small, focused cleanup tasks such as deleting spam comments, emptying the uploads folder, removing transients or resetting user roles.', 'mila-wp-reset' ); ?></p>
				<ul class="mwr-check-list">
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Each tool shows a count of the items it will affect before you run it.', 'mila-wp-reset' ); ?></span></li>
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'When the count is 0 the action button is hidden because there is nothing to clean.', 'mila-wp-reset' ); ?></span></li>
				</ul>
				<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-goto-tab="tools">
					<span><?php esc_html_e( 'Go to Tools', 'mila-wp-reset' ); ?></span>
				</button>
			</article>

			<article class="mwr-help-card">
				<div class="mwr-help-card__head">
					<span class="mwr-accordion__icon"><?php Template::icon( 'collections', 17 ); ?></span>
					<h3><?php esc_html_e( 'Collections', 'mila-wp-reset' ); ?></h3>
				</div>
				<p><?php esc_html_e( 'A collection is a saved list of tools that run together with one click. Build it once and reuse it whenever you need a quick clean-up.', 'mila-wp-reset' ); ?></p>
				<ul class="mwr-check-list">
					<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'Run a collection on demand, or schedule it daily, weekly or monthly.', 'mila-wp-reset' ); ?></span></li>
				</ul>
				<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-goto-tab="collections">
					<span><?php esc_html_e( 'Go to Collections', 'mila-wp-reset' ); ?></span>
				</button>
			</article>

			<article class="mwr-help-card">
				<div class="mwr-help-card__head">
					<span class="mwr-accordion__icon"><?php Template::icon( 'settings', 17 ); ?></span>
					<h3><?php esc_html_e( 'Settings', 'mila-wp-reset' ); ?></h3>
				</div>
				<p><?php esc_html_e( 'Control how the plugin behaves: show or hide help banners, remember the last opened tab, review recent activity and see how much plugin data is stored.', 'mila-wp-reset' ); ?></p>
				<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-goto-tab="settings">
					<span><?php esc_html_e( 'Go to Settings', 'mila-wp-reset' ); ?></span>
				</button>
			</article>

			<article class="mwr-help-card">
				<div class="mwr-help-card__head">
					<span class="mwr-accordion__icon"><?php Template::icon( 'help', 17 ); ?></span>
					<h3><?php esc_html_e( 'Help', 'mila-wp-reset' ); ?></h3>
				</div>
				<p><?php esc_html_e( 'The page you are reading now: a plain-language guide, answers to common questions, a glossary of technical terms and a safety checklist.', 'mila-wp-reset' ); ?></p>
			</article>
		</div>
	</div>
</details>

<details class="mwr-accordion" data-accordion="help-choose-reset" <?php echo in_array( 'help-choose-reset', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'reset', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Which reset should I choose?', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-split">
			<div class="mwr-info-panel mwr-info-panel--safe">
				<h3 class="mwr-info-panel__title"><?php esc_html_e( 'Site Reset', 'mila-wp-reset' ); ?></h3>
				<p class="mwr-note"><?php esc_html_e( 'Rebuilds the database like a fresh WordPress installation while keeping all administrator accounts, files, uploads, themes, plugins and basic site settings.', 'mila-wp-reset' ); ?></p>
				<p class="mwr-note"><strong><?php esc_html_e( 'Removes:', 'mila-wp-reset' ); ?></strong> <?php esc_html_e( 'posts, pages, media and comments, custom tables using the WordPress prefix, other users, and Mila WP Reset data including snapshots.', 'mila-wp-reset' ); ?></p>
				<p class="mwr-note"><strong><?php esc_html_e( 'Choose it when:', 'mila-wp-reset' ); ?></strong> <?php esc_html_e( 'you want a clean database but want to keep your images, theme and plugins.', 'mila-wp-reset' ); ?></p>
			</div>
			<div class="mwr-info-panel mwr-info-panel--danger">
				<h3 class="mwr-info-panel__title"><?php esc_html_e( 'Full Reset', 'mila-wp-reset' ); ?></h3>
				<p class="mwr-note"><?php esc_html_e( 'Removes all database data and site files. Only administrator accounts, Mila WP Reset (files and data) and database tables that do not use the WordPress prefix are kept.', 'mila-wp-reset' ); ?></p>
				<p class="mwr-note"><strong><?php esc_html_e( 'Warning:', 'mila-wp-reset' ); ?></strong> <?php esc_html_e( 'afterwards your site has no theme and no other plugins until you upload or install them again.', 'mila-wp-reset' ); ?></p>
				<p class="mwr-note"><strong><?php esc_html_e( 'Choose it when:', 'mila-wp-reset' ); ?></strong> <?php esc_html_e( 'you want a completely clean installation, usually on a test or development site.', 'mila-wp-reset' ); ?></p>
			</div>
		</div>

		<div class="mwr-info-panel mwr-info-panel--plain">
			<h3 class="mwr-info-panel__title"><?php esc_html_e( 'Custom Reset', 'mila-wp-reset' ); ?></h3>
			<p class="mwr-note"><?php esc_html_e( 'Works like Site Reset, but you decide what happens to each theme, plugin, user and site setting. You can also choose which Mila WP Reset data survives and save the whole configuration under a name for later use.', 'mila-wp-reset' ); ?></p>
			<p class="mwr-note"><strong><?php esc_html_e( 'Choose it when:', 'mila-wp-reset' ); ?></strong> <?php esc_html_e( 'you need fine control, for example keeping one editor account and activating a specific theme after the reset.', 'mila-wp-reset' ); ?></p>
		</div>

		<div class="mwr-callout mwr-callout--info">
			<?php Template::icon( 'info', 17 ); ?>
			<p><?php esc_html_e( 'Site Reset and Full Reset remove Mila WP Reset snapshots and plugin options. If you may need a snapshot later, download its SQL file first or use Custom Reset and keep the plugin data.', 'mila-wp-reset' ); ?></p>
		</div>
	</div>
</details>

<details class="mwr-accordion" data-accordion="help-faq" <?php echo in_array( 'help-faq', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'comments', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Beginner FAQ', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-help-faq">
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'Will I lose my images, theme or plugins?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'It depends on the action. Site Reset keeps uploads, themes and plugins - it only rebuilds the database. Full Reset deletes uploaded files, themes and all plugins except Mila WP Reset. Custom Reset lets you choose what happens to each theme and plugin. Tools change only what their description says, so read the description before clicking.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'What is the difference between the database and files?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'The database stores your posts, pages, comments, users, settings and options. Files are everything in the WordPress folder: core files, themes, plugins and images inside wp-content/uploads. Snapshots copy the database tables only; they never copy files.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'How do I undo a reset or a tool?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'Restore the snapshot you took before the action. That brings your database tables back to the saved state. Files deleted by a tool or by Full Reset cannot be restored from a snapshot - for those you need a full backup from your hosting provider or backup plugin.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'What happens to other users?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'Site Reset and Full Reset keep every Administrator account, including the one you are logged in with. Custom Reset can keep all users or only the ones you tick, but Administrator accounts are always kept. The Delete all users tool removes every user except Administrator accounts and reassigns their content to your account.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'Why is a tool button missing?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'Each countable tool shows how many items it found. If the number is 0 there is nothing to clean, so the button is hidden and “Nothing to clean” is shown instead. Ticking or unticking “Keep active theme” recalculates the themes count.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'Why did my scheduled snapshot or collection not run on time?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'Schedules use WP-Cron, which only runs when someone visits your site. On a site with very little traffic, tasks can run late. For exact timing, set up a real server cron job that calls wp-cron.php every few minutes.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'Is it safe to use this plugin on a live website?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'The plugin only allows administrators to run its actions and asks for confirmation before every destructive step. Still, always keep a recent full backup and test resets on a staging copy first, especially Full Reset and file-related tools.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'Does it work on WordPress multisite?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'No. Mila WP Reset is designed for single-site installations and refuses full resets on multisite networks.', 'mila-wp-reset' ); ?></p>
			</details>
			<details class="mwr-help-question">
				<summary><?php esc_html_e( 'What happens when I uninstall the plugin?', 'mila-wp-reset' ); ?></summary>
				<p><?php esc_html_e( 'Removing Mila WP Reset through the Plugins screen deletes its options, per-user preferences, scheduled events and every snapshot table. This cannot be undone, so download any snapshot you want to keep first.', 'mila-wp-reset' ); ?></p>
			</details>
		</div>
	</div>
</details>

<details class="mwr-accordion" data-accordion="help-glossary" <?php echo in_array( 'help-glossary', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'info', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Words you may not know (glossary)', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<dl class="mwr-help-glossary">
			<div>
				<dt><?php esc_html_e( 'Database', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'Where WordPress stores your posts, pages, comments, users, settings and options.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Table', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'A spreadsheet-like structure inside the database. WordPress core uses tables such as posts, options and users.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Table prefix', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'The short beginning of every WordPress table name, usually wp_. Some hosts use a different prefix for security.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Snapshot', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'A saved copy of every database table that uses your WordPress table prefix at one moment in time. It does not include files.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Cache', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'Temporary stored data that helps pages load faster. Clearing the cache is safe; WordPress rebuilds it automatically.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Transients', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'Temporary values stored in the options table with an expiry time, often used for API responses and cache.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'WP-Cron', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'WordPress’s built-in scheduler. Scheduled snapshots and collections run through WP-Cron when the site receives traffic.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'MU plugin', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'A must-use plugin placed in wp-content/mu-plugins. It is loaded automatically and cannot be deactivated from the dashboard.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Drop-in', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'A special file in wp-content that replaces a WordPress feature, for example object-cache.php or advanced-cache.php.', 'mila-wp-reset' ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Custom table', 'mila-wp-reset' ); ?></dt>
				<dd><?php esc_html_e( 'A table created by a theme or plugin that uses your WordPress prefix but is not part of WordPress core.', 'mila-wp-reset' ); ?></dd>
			</div>
		</dl>
	</div>
</details>

<details class="mwr-accordion" data-accordion="help-safety" <?php echo in_array( 'help-safety', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'shield', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Safety checklist before you start', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<ul class="mwr-check-list">
			<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'I have a recent full backup of both the database and the site files.', 'mila-wp-reset' ); ?></span></li>
			<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'I took a snapshot and downloaded the SQL file if I may need it later.', 'mila-wp-reset' ); ?></span></li>
			<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'I tested the action on a staging copy first, or I am sure I can restore the site.', 'mila-wp-reset' ); ?></span></li>
			<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'I understand the difference between Site Reset, Full Reset and Custom Reset.', 'mila-wp-reset' ); ?></span></li>
			<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'I know that Full Reset removes all themes and other plugins from the site.', 'mila-wp-reset' ); ?></span></li>
			<li><?php Template::icon( 'check', 15 ); ?><span><?php esc_html_e( 'If I plan to use Full Reset, I have copies of any theme or plugin I will need again.', 'mila-wp-reset' ); ?></span></li>
		</ul>
	</div>
</details>
