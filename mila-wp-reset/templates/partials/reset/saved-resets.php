<?php
/**
 * Saved custom resets list.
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
<details class="mwr-accordion" data-accordion="reset-saved" <?php echo in_array( 'reset-saved', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'history', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Saved Custom RESETs', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-list-toolbar">
			<p class="mwr-note"><?php esc_html_e( 'Reuse a saved configuration with one click or remove the ones you no longer need.', 'mila-wp-reset' ); ?></p>
			<button type="button" class="mwr-btn mwr-btn--ghost-danger mwr-btn--sm" id="mwr-custom-resets-bulk-delete">
				<?php Template::icon( 'trash', 15 ); ?>
				<span><?php esc_html_e( 'Delete selected', 'mila-wp-reset' ); ?></span>
			</button>
		</div>
		<div class="mwr-list" id="mwr-custom-resets-list" data-list="custom-resets">
			<div class="mwr-list__loading" id="mwr-custom-resets-loading">
				<span class="mwr-spinner mwr-spinner--sm" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Loading saved custom resets…', 'mila-wp-reset' ); ?></span>
			</div>
			<p class="mwr-list__empty" id="mwr-custom-resets-empty" hidden>
				<?php esc_html_e( 'No saved custom resets yet. Configure a Custom Reset above and click “Save custom reset”.', 'mila-wp-reset' ); ?>
			</p>
		</div>
		<template id="mwr-tpl-custom-reset">
			<article class="mwr-item">
				<div class="mwr-item__head">
					<label class="mwr-item__check">
						<input type="checkbox" class="mwr-check mwr-item-select" aria-label="<?php esc_attr_e( 'Select custom reset', 'mila-wp-reset' ); ?>" />
					</label>
					<div class="mwr-item__main">
						<span class="mwr-item__name"></span>
						<span class="mwr-item__meta"><span class="mwr-item__created"></span></span>
					</div>
					<div class="mwr-item__actions">
						<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-action="run">
							<?php Template::icon( 'play', 14 ); ?>
							<span><?php esc_html_e( 'Run', 'mila-wp-reset' ); ?></span>
						</button>
						<button type="button" class="mwr-btn mwr-btn--ghost-danger mwr-btn--sm" data-action="delete">
							<?php Template::icon( 'trash', 14 ); ?>
							<span><?php esc_html_e( 'Delete', 'mila-wp-reset' ); ?></span>
						</button>
						<button type="button" class="mwr-item__toggle" data-action="toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'Show details', 'mila-wp-reset' ); ?>">
							<?php Template::icon( 'chevron', 16 ); ?>
						</button>
					</div>
				</div>
				<div class="mwr-item__body" hidden></div>
			</article>
		</template>
	</div>
</details>
