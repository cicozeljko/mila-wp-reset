<?php
/**
 * Reset tab.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>},
 *     settings: array{show_help:bool,remember_tab:bool}
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$show_hint = ! empty( $view['settings']['show_help'] ) && ! in_array( 'reset', $view['prefs']['dismissed_hints'], true );
?>
<?php if ( $show_hint ) : ?>
	<div class="mwr-hint" data-hint="reset">
		<span class="mwr-hint__icon"><?php Template::icon( 'info', 18 ); ?></span>
		<p><?php esc_html_e( 'Take a snapshot before running a reset so you can restore your database if something goes wrong. Site and Custom resets keep your files; Full Reset removes them as well.', 'mila-wp-reset' ); ?></p>
		<button type="button" class="mwr-hint__close" data-dismiss-hint="reset" aria-label="<?php esc_attr_e( 'Dismiss hint', 'mila-wp-reset' ); ?>"><?php Template::icon( 'close', 15 ); ?></button>
	</div>
<?php endif; ?>

<?php require MWR_PLUGIN_DIR . 'templates/partials/reset/site-reset.php'; ?>
<?php require MWR_PLUGIN_DIR . 'templates/partials/reset/full-reset.php'; ?>
<?php require MWR_PLUGIN_DIR . 'templates/partials/reset/custom-reset.php'; ?>
<?php require MWR_PLUGIN_DIR . 'templates/partials/reset/saved-resets.php'; ?>
