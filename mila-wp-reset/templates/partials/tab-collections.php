<?php
/**
 * Collections tab.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>},
 *     settings: array{show_help:bool,remember_tab:bool},
 *     groups: array<string, array{title:string,icon:string,tasks:list<array{task:string,action:string,title:string,description:string,description_collections?:string,touches_files:bool,touches_db:bool,countable:bool,in_collections:bool}>}>
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$collapsed = $view['prefs']['collapsed'];
$show_hint = ! empty( $view['settings']['show_help'] ) && ! in_array( 'collections', $view['prefs']['dismissed_hints'], true );
$schedules = array(
	'on-demand' => __( 'Run on demand', 'mila-wp-reset' ),
	'daily'     => __( 'Run daily', 'mila-wp-reset' ),
	'weekly'    => __( 'Run weekly', 'mila-wp-reset' ),
	'monthly'   => __( 'Run monthly (every 30 days)', 'mila-wp-reset' ),
);
?>
<?php if ( $show_hint ) : ?>
	<div class="mwr-hint" data-hint="collections">
		<span class="mwr-hint__icon"><?php Template::icon( 'info', 18 ); ?></span>
		<p><?php esc_html_e( 'A collection groups several tools so they can be run together with one click, or automatically on a daily, weekly or monthly schedule through WP-Cron.', 'mila-wp-reset' ); ?></p>
		<button type="button" class="mwr-hint__close" data-dismiss-hint="collections" aria-label="<?php esc_attr_e( 'Dismiss hint', 'mila-wp-reset' ); ?>"><?php Template::icon( 'close', 15 ); ?></button>
	</div>
<?php endif; ?>

<!-- Collection builder -->
<details class="mwr-accordion" data-accordion="collections-builder" <?php echo in_array( 'collections-builder', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'collections', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Collection Builder', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<form id="mwr-collection-form" autocomplete="off">
			<fieldset class="mwr-builder-section">
				<legend class="mwr-builder-section__title"><?php esc_html_e( '1. Select tools', 'mila-wp-reset' ); ?></legend>
				<p class="mwr-note"><?php esc_html_e( 'Pick the tools to include in this collection. “Clear local storage” is browser-only and cannot be scheduled.', 'mila-wp-reset' ); ?></p>
				<div class="mwr-collection-tasks">
					<?php foreach ( $view['groups'] as $group ) : ?>
						<?php foreach ( $group['tasks'] as $task ) : ?>
							<?php
							if ( empty( $task['in_collections'] ) ) {
								continue;
							}
							$files_class = ! empty( $task['touches_files'] ) ? 'mwr-chip--danger' : 'mwr-chip--muted';
							$db_class    = ! empty( $task['touches_db'] ) ? 'mwr-chip--danger' : 'mwr-chip--muted';
							?>
							<div class="mwr-collection-task">
								<div class="mwr-collection-task__head">
									<label class="mwr-check-row">
										<input
											type="checkbox"
											class="mwr-check mwr-collection-task"
											id="mwr-coll-task-<?php echo esc_attr( $task['task'] ); ?>"
											name="<?php echo esc_attr( $task['task'] ); ?>"
											value="<?php echo esc_attr( $task['task'] ); ?>"
										/>
										<span><strong><?php echo esc_html( $task['title'] ); ?></strong></span>
									</label>
									<span class="mwr-tool__chips">
										<span class="mwr-chip <?php echo esc_attr( $files_class ); ?>"><?php esc_html_e( 'Files', 'mila-wp-reset' ); ?></span>
										<span class="mwr-chip <?php echo esc_attr( $db_class ); ?>"><?php esc_html_e( 'Database', 'mila-wp-reset' ); ?></span>
									</span>
								</div>
								<p class="mwr-collection-task__desc"><?php echo wp_kses_post( ! empty( $task['description_collections'] ) ? $task['description_collections'] : $task['description'] ); ?></p>
							</div>
						<?php endforeach; ?>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="mwr-builder-section">
				<legend class="mwr-builder-section__title"><?php esc_html_e( '2. Schedule', 'mila-wp-reset' ); ?></legend>
				<div class="mwr-radio-stack">
					<?php foreach ( $schedules as $value => $label ) : ?>
						<label class="mwr-radio-row">
							<input
								type="radio"
								class="mwr-radio"
								name="mwr-collection-periodicity"
								value="<?php echo esc_attr( $value ); ?>"
								<?php checked( 'on-demand', $value ); ?>
							/>
							<span><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<fieldset class="mwr-builder-section">
				<legend class="mwr-builder-section__title"><?php esc_html_e( '3. Name and save', 'mila-wp-reset' ); ?></legend>
				<div class="mwr-field mwr-field--inline">
					<label for="mwr-collection-name"><?php esc_html_e( 'Collection name', 'mila-wp-reset' ); ?></label>
					<input type="text" class="mwr-input" id="mwr-collection-name" placeholder="<?php esc_attr_e( 'e.g. Weekly clean-up', 'mila-wp-reset' ); ?>" maxlength="200" autocomplete="off" />
				</div>
				<div class="mwr-form-actions">
					<button type="submit" class="mwr-btn mwr-btn--success" id="mwr-collection-save">
						<?php Template::icon( 'save', 15 ); ?>
						<span><?php esc_html_e( 'Save', 'mila-wp-reset' ); ?></span>
					</button>
					<button type="button" class="mwr-btn mwr-btn--primary" id="mwr-collection-save-run">
						<?php Template::icon( 'play', 15 ); ?>
						<span><?php esc_html_e( 'Save and run', 'mila-wp-reset' ); ?></span>
					</button>
					<button type="reset" class="mwr-btn mwr-btn--ghost" id="mwr-collection-reset">
						<?php esc_html_e( 'Clear form', 'mila-wp-reset' ); ?>
					</button>
				</div>
			</fieldset>
		</form>
	</div>
</details>

<!-- Saved collections -->
<details class="mwr-accordion" data-accordion="collections-list" <?php echo in_array( 'collections-list', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'collections', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Saved Collections', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-list-toolbar">
			<p class="mwr-note"><?php esc_html_e( 'Run a collection immediately or delete collections you no longer need.', 'mila-wp-reset' ); ?></p>
			<button type="button" class="mwr-btn mwr-btn--ghost-danger mwr-btn--sm" id="mwr-collections-bulk-delete">
				<?php Template::icon( 'trash', 15 ); ?>
				<span><?php esc_html_e( 'Delete selected', 'mila-wp-reset' ); ?></span>
			</button>
		</div>
		<div class="mwr-list" id="mwr-collections-list" data-list="collections">
			<div class="mwr-list__loading" id="mwr-collections-loading">
				<span class="mwr-spinner mwr-spinner--sm" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Loading collections…', 'mila-wp-reset' ); ?></span>
			</div>
			<p class="mwr-list__empty" id="mwr-collections-empty" hidden>
				<?php esc_html_e( 'No collections found. Build your first collection above.', 'mila-wp-reset' ); ?>
			</p>
		</div>

		<template id="mwr-tpl-collection">
			<article class="mwr-item">
				<div class="mwr-item__head">
					<label class="mwr-item__check">
						<input type="checkbox" class="mwr-check mwr-item-select" aria-label="<?php esc_attr_e( 'Select collection', 'mila-wp-reset' ); ?>" />
					</label>
					<div class="mwr-item__main">
						<span class="mwr-item__name"></span>
						<span class="mwr-item__meta">
							<span class="mwr-item__created"></span>
							<span aria-hidden="true">·</span>
							<span class="mwr-badge mwr-badge--muted mwr-item__schedule"></span>
						</span>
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
				<div class="mwr-item__body" hidden>
					<p class="mwr-detail-label"><?php esc_html_e( 'Tools', 'mila-wp-reset' ); ?></p>
					<ul class="mwr-item__tool-list"></ul>
				</div>
			</article>
		</template>
	</div>
</details>
