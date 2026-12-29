<?php
/**
 * Snapshots tab.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>},
 *     schedule: array{
 *         enabled: bool,
 *         hourly: array{enabled:bool,mode:string,from:string,to:string},
 *         daily: array{enabled:bool,mode:string,time:string,exclude:list<string>},
 *         weekly: array{enabled:bool,mode:string,day:string},
 *         monthly: array{enabled:bool,mode:string}
 *     },
 *     days: list<string>,
 *     settings: array{show_help:bool,remember_tab:bool}
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$collapsed  = $view['prefs']['collapsed'];
$schedule   = $view['schedule'];
$days       = $view['days'];
$show_hint  = ! empty( $view['settings']['show_help'] ) && ! in_array( 'snapshots', $view['prefs']['dismissed_hints'], true );
$day_labels = array(
	'Monday'    => __( 'Monday', 'mila-wp-reset' ),
	'Tuesday'   => __( 'Tuesday', 'mila-wp-reset' ),
	'Wednesday' => __( 'Wednesday', 'mila-wp-reset' ),
	'Thursday'  => __( 'Thursday', 'mila-wp-reset' ),
	'Friday'    => __( 'Friday', 'mila-wp-reset' ),
	'Saturday'  => __( 'Saturday', 'mila-wp-reset' ),
	'Sunday'    => __( 'Sunday', 'mila-wp-reset' ),
);
$weekly_now = sprintf(
	/* translators: 1: weekday name, 2: time. */
	__( 'Starting now (every %1$s at %2$s)', 'mila-wp-reset' ),
	wp_date( 'l' ),
	wp_date( 'H:i' )
);
$monthly_now = sprintf(
	/* translators: %s: day number of the month, e.g. 20. */
	__( 'Starting now (every month on day %s at midnight)', 'mila-wp-reset' ),
	wp_date( 'j' )
);
?>
<?php if ( $show_hint ) : ?>
	<div class="mwr-hint" data-hint="snapshots">
		<span class="mwr-hint__icon"><?php Template::icon( 'info', 18 ); ?></span>
		<p><?php esc_html_e( 'A snapshot is a full copy of every database table using the WordPress table prefix. Restore it to rewind your database; files are not included, so snapshots do not replace full backups.', 'mila-wp-reset' ); ?></p>
		<button type="button" class="mwr-hint__close" data-dismiss-hint="snapshots" aria-label="<?php esc_attr_e( 'Dismiss hint', 'mila-wp-reset' ); ?>"><?php Template::icon( 'close', 15 ); ?></button>
	</div>
<?php endif; ?>

<!-- Create snapshot -->
<details class="mwr-accordion" data-accordion="snapshots-create" <?php echo in_array( 'snapshots-create', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'snapshot', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Take a Snapshot', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<p class="mwr-lead"><?php esc_html_e( 'Give the snapshot a meaningful name, such as the change you are about to make. You can restore, download or compare it at any time.', 'mila-wp-reset' ); ?></p>
		<form class="mwr-inline-form" id="mwr-snapshot-form" autocomplete="off">
			<label class="mwr-sr-only" for="mwr-snapshot-name"><?php esc_html_e( 'Snapshot name', 'mila-wp-reset' ); ?></label>
			<input type="text" class="mwr-input" id="mwr-snapshot-name" placeholder="<?php esc_attr_e( 'e.g. Before plugin update', 'mila-wp-reset' ); ?>" maxlength="200" autocomplete="off" />
			<button type="submit" class="mwr-btn mwr-btn--primary" id="mwr-snapshot-create">
				<?php Template::icon( 'snapshot', 16 ); ?>
				<span><?php esc_html_e( 'Take Snapshot', 'mila-wp-reset' ); ?></span>
			</button>
		</form>
	</div>
</details>

<!-- Available snapshots -->
<details class="mwr-accordion" data-accordion="snapshots-list" <?php echo in_array( 'snapshots-list', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'history', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Available Snapshots', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<div class="mwr-list-toolbar">
			<p class="mwr-note"><?php esc_html_e( 'Expand a snapshot to see its tables and available actions.', 'mila-wp-reset' ); ?></p>
			<button type="button" class="mwr-btn mwr-btn--ghost-danger mwr-btn--sm" id="mwr-snapshots-bulk-delete">
				<?php Template::icon( 'trash', 15 ); ?>
				<span><?php esc_html_e( 'Delete selected', 'mila-wp-reset' ); ?></span>
			</button>
		</div>

		<div class="mwr-callout mwr-callout--warning" id="mwr-snapshot-size-notice" hidden>
			<?php Template::icon( 'warning', 17 ); ?>
			<p><?php esc_html_e( 'One of these snapshots contains more than 10 tables. Snapshots can use a considerable amount of database storage, so review and delete the ones you no longer need.', 'mila-wp-reset' ); ?></p>
		</div>

		<div class="mwr-list" id="mwr-snapshots-list" data-list="snapshots">
			<div class="mwr-list__loading" id="mwr-snapshots-loading">
				<span class="mwr-spinner mwr-spinner--sm" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Loading snapshots…', 'mila-wp-reset' ); ?></span>
			</div>
			<p class="mwr-list__empty" id="mwr-snapshots-empty" hidden>
				<?php esc_html_e( 'No snapshots found. Take your first snapshot above.', 'mila-wp-reset' ); ?>
			</p>
		</div>

		<template id="mwr-tpl-snapshot">
			<article class="mwr-item">
				<div class="mwr-item__head">
					<label class="mwr-item__check">
						<input type="checkbox" class="mwr-check mwr-item-select" aria-label="<?php esc_attr_e( 'Select snapshot', 'mila-wp-reset' ); ?>" />
					</label>
					<div class="mwr-item__main">
						<span class="mwr-item__name"></span>
						<span class="mwr-item__meta">
							<span class="mwr-item__created"></span>
							<span aria-hidden="true">·</span>
							<span class="mwr-item__size"></span>
							<span class="mwr-badge mwr-badge--muted mwr-item__source"></span>
						</span>
					</div>
					<div class="mwr-item__actions">
						<button type="button" class="mwr-item__toggle" data-action="toggle" aria-expanded="false" aria-label="<?php esc_attr_e( 'Show details', 'mila-wp-reset' ); ?>">
							<?php Template::icon( 'chevron', 16 ); ?>
						</button>
					</div>
				</div>
				<div class="mwr-item__body" hidden>
					<dl class="mwr-detail-grid">
						<div>
							<dt><?php esc_html_e( 'Snapshot ID', 'mila-wp-reset' ); ?></dt>
							<dd><code class="mwr-item__id"></code></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'WordPress version', 'mila-wp-reset' ); ?></dt>
							<dd class="mwr-item__wp"></dd>
						</div>
						<div>
							<dt><?php esc_html_e( 'Total rows', 'mila-wp-reset' ); ?></dt>
							<dd class="mwr-item__rows"></dd>
						</div>
					</dl>
					<p class="mwr-detail-label"><?php esc_html_e( 'Tables', 'mila-wp-reset' ); ?></p>
					<ul class="mwr-tables-list"></ul>
					<div class="mwr-item__buttons">
						<button type="button" class="mwr-btn mwr-btn--dark mwr-btn--sm" data-action="compare">
							<?php Template::icon( 'compare', 14 ); ?>
							<span><?php esc_html_e( 'Compare to current', 'mila-wp-reset' ); ?></span>
						</button>
						<button type="button" class="mwr-btn mwr-btn--success mwr-btn--sm" data-action="restore">
							<?php Template::icon( 'restore', 14 ); ?>
							<span><?php esc_html_e( 'Restore', 'mila-wp-reset' ); ?></span>
						</button>
						<button type="button" class="mwr-btn mwr-btn--primary mwr-btn--sm" data-action="download">
							<?php Template::icon( 'download', 14 ); ?>
							<span><?php esc_html_e( 'Download', 'mila-wp-reset' ); ?></span>
						</button>
						<button type="button" class="mwr-btn mwr-btn--danger mwr-btn--sm" data-action="delete">
							<?php Template::icon( 'trash', 14 ); ?>
							<span><?php esc_html_e( 'Delete', 'mila-wp-reset' ); ?></span>
						</button>
					</div>
				</div>
			</article>
		</template>
	</div>
</details>

<!-- Schedule snapshots -->
<details class="mwr-accordion" data-accordion="snapshots-schedule" <?php echo in_array( 'snapshots-schedule', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'clock', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Schedule Snapshots', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<p class="mwr-lead"><?php esc_html_e( 'Automated snapshots run through WP-Cron. Choose one or more frequencies; scheduling depends on site traffic or a real server cron job.', 'mila-wp-reset' ); ?></p>
		<form id="mwr-schedule-form" autocomplete="off">
			<label class="mwr-switch-row mwr-switch-row--strong">
				<input type="checkbox" class="mwr-switch" id="mwr-auto-enabled" <?php checked( ! empty( $schedule['enabled'] ) ); ?> />
				<span class="mwr-switch-row__text">
					<strong><?php esc_html_e( 'Enable automated snapshots', 'mila-wp-reset' ); ?></strong>
					<small><?php esc_html_e( 'Turn the automatic schedule on or off without losing your saved choices.', 'mila-wp-reset' ); ?></small>
				</span>
			</label>

			<div class="mwr-schedule-grid" id="mwr-auto-config" <?php echo empty( $schedule['enabled'] ) ? 'hidden' : ''; ?>>
				<!-- Hourly -->
				<section class="mwr-schedule-card" data-schedule="hourly">
					<label class="mwr-check-row">
						<input type="checkbox" class="mwr-check" id="mwr-hourly-enabled" <?php checked( ! empty( $schedule['hourly']['enabled'] ) ); ?> />
						<span><strong><?php esc_html_e( 'Every hour', 'mila-wp-reset' ); ?></strong></span>
					</label>
					<div class="mwr-radio-stack">
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-hourly-mode" value="from_now" <?php checked( $schedule['hourly']['mode'], 'from_now' ); ?> />
							<span><?php esc_html_e( 'Starting now', 'mila-wp-reset' ); ?></span>
						</label>
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-hourly-mode" value="next_hour" <?php checked( $schedule['hourly']['mode'], 'next_hour' ); ?> />
							<span><?php esc_html_e( 'Starting next hour', 'mila-wp-reset' ); ?></span>
						</label>
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-hourly-mode" value="window" <?php checked( $schedule['hourly']['mode'], 'window' ); ?> />
							<span><?php esc_html_e( 'Only between specific hours', 'mila-wp-reset' ); ?></span>
						</label>
						<div class="mwr-time-window mwr-subsetting" data-show-when="window" <?php echo 'window' === $schedule['hourly']['mode'] ? '' : 'hidden'; ?>>
							<label>
								<span><?php esc_html_e( 'From', 'mila-wp-reset' ); ?></span>
								<input type="time" class="mwr-input mwr-input--time" id="mwr-hourly-from" value="<?php echo esc_attr( $schedule['hourly']['from'] ); ?>" />
							</label>
							<label>
								<span><?php esc_html_e( 'to', 'mila-wp-reset' ); ?></span>
								<input type="time" class="mwr-input mwr-input--time" id="mwr-hourly-to" value="<?php echo esc_attr( $schedule['hourly']['to'] ); ?>" />
							</label>
						</div>
					</div>
				</section>

				<!-- Daily -->
				<section class="mwr-schedule-card" data-schedule="daily">
					<label class="mwr-check-row">
						<input type="checkbox" class="mwr-check" id="mwr-daily-enabled" <?php checked( ! empty( $schedule['daily']['enabled'] ) ); ?> />
						<span><strong><?php esc_html_e( 'Every day', 'mila-wp-reset' ); ?></strong></span>
					</label>
					<div class="mwr-radio-stack">
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-daily-mode" value="from_now" <?php checked( $schedule['daily']['mode'], 'from_now' ); ?> />
							<span><?php esc_html_e( 'Starting now', 'mila-wp-reset' ); ?></span>
						</label>
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-daily-mode" value="midnight" <?php checked( $schedule['daily']['mode'], 'midnight' ); ?> />
							<span><?php esc_html_e( 'Starting at midnight', 'mila-wp-reset' ); ?></span>
						</label>
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-daily-mode" value="at" <?php checked( $schedule['daily']['mode'], 'at' ); ?> />
							<span><?php esc_html_e( 'Starting at a specific time', 'mila-wp-reset' ); ?></span>
						</label>
						<div class="mwr-time-window mwr-subsetting" data-show-when="at" <?php echo 'at' === $schedule['daily']['mode'] ? '' : 'hidden'; ?>>
							<label>
								<span><?php esc_html_e( 'Time', 'mila-wp-reset' ); ?></span>
								<input type="time" class="mwr-input mwr-input--time" id="mwr-daily-time" value="<?php echo esc_attr( $schedule['daily']['time'] ); ?>" />
							</label>
						</div>
						<fieldset class="mwr-days-fieldset">
							<legend><?php esc_html_e( 'Skip these days', 'mila-wp-reset' ); ?></legend>
							<div class="mwr-days-grid">
								<?php foreach ( $days as $day ) : ?>
									<label class="mwr-check-pill">
										<input
											type="checkbox"
											class="mwr-check"
											name="mwr-daily-exclude[]"
											id="mwr-exclude-<?php echo esc_attr( strtolower( $day ) ); ?>"
											value="<?php echo esc_attr( $day ); ?>"
											<?php checked( in_array( $day, $schedule['daily']['exclude'], true ) ); ?>
										/>
										<span><?php echo esc_html( $day_labels[ $day ] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>
					</div>
				</section>

				<!-- Weekly -->
				<section class="mwr-schedule-card" data-schedule="weekly">
					<label class="mwr-check-row">
						<input type="checkbox" class="mwr-check" id="mwr-weekly-enabled" <?php checked( ! empty( $schedule['weekly']['enabled'] ) ); ?> />
						<span><strong><?php esc_html_e( 'Every week', 'mila-wp-reset' ); ?></strong></span>
					</label>
					<div class="mwr-radio-stack">
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-weekly-mode" value="from_now" <?php checked( $schedule['weekly']['mode'], 'from_now' ); ?> />
							<span><?php echo esc_html( $weekly_now ); ?></span>
						</label>
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-weekly-mode" value="on" <?php checked( $schedule['weekly']['mode'], 'on' ); ?> />
							<span><?php esc_html_e( 'Every', 'mila-wp-reset' ); ?></span>
						</label>
						<div class="mwr-time-window mwr-subsetting" data-show-when="on" <?php echo 'on' === $schedule['weekly']['mode'] ? '' : 'hidden'; ?>>
							<label>
								<span><?php esc_html_e( 'Day of the week (at midnight)', 'mila-wp-reset' ); ?></span>
								<select class="mwr-select" id="mwr-weekly-day">
									<?php foreach ( $days as $day ) : ?>
										<option value="<?php echo esc_attr( $day ); ?>" <?php selected( $schedule['weekly']['day'], $day ); ?>>
											<?php echo esc_html( $day_labels[ $day ] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</label>
						</div>
					</div>
				</section>

				<!-- Monthly -->
				<section class="mwr-schedule-card" data-schedule="monthly">
					<label class="mwr-check-row">
						<input type="checkbox" class="mwr-check" id="mwr-monthly-enabled" <?php checked( ! empty( $schedule['monthly']['enabled'] ) ); ?> />
						<span><strong><?php esc_html_e( 'Every month', 'mila-wp-reset' ); ?></strong></span>
					</label>
					<div class="mwr-radio-stack">
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-monthly-mode" value="from_today" <?php checked( $schedule['monthly']['mode'], 'from_today' ); ?> />
							<span><?php echo esc_html( $monthly_now ); ?></span>
						</label>
						<label class="mwr-radio-row">
							<input type="radio" class="mwr-radio" name="mwr-monthly-mode" value="first_day" <?php checked( $schedule['monthly']['mode'], 'first_day' ); ?> />
							<span><?php esc_html_e( 'On the 1st day of each month at midnight', 'mila-wp-reset' ); ?></span>
						</label>
					</div>
				</section>
			</div>

			<div class="mwr-form-actions">
				<button type="submit" class="mwr-btn mwr-btn--primary" id="mwr-schedule-save">
					<?php Template::icon( 'clock', 16 ); ?>
					<span><?php esc_html_e( 'Save schedule', 'mila-wp-reset' ); ?></span>
				</button>
			</div>
		</form>
	</div>
</details>
