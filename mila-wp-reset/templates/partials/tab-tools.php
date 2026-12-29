<?php
/**
 * Tools tab.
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
$show_hint = ! empty( $view['settings']['show_help'] ) && ! in_array( 'tools', $view['prefs']['dismissed_hints'], true );

$action_labels = array(
	'clean'  => __( 'Clean', 'mila-wp-reset' ),
	'delete' => __( 'Delete', 'mila-wp-reset' ),
	'reset'  => __( 'Reset', 'mila-wp-reset' ),
);
$action_styles = array(
	'clean'  => 'mwr-btn--dark',
	'delete' => 'mwr-btn--danger',
	'reset'  => 'mwr-btn--primary',
);
$action_icons  = array(
	'clean'  => 'shield',
	'delete' => 'trash',
	'reset'  => 'reset',
);
?>
<?php if ( $show_hint ) : ?>
	<div class="mwr-hint" data-hint="tools">
		<span class="mwr-hint__icon"><?php Template::icon( 'info', 18 ); ?></span>
		<p><?php esc_html_e( 'Tools run immediately and cannot be undone. Each row shows how many items will be affected; tools with nothing to clean hide their action button.', 'mila-wp-reset' ); ?></p>
		<button type="button" class="mwr-hint__close" data-dismiss-hint="tools" aria-label="<?php esc_attr_e( 'Dismiss hint', 'mila-wp-reset' ); ?>"><?php Template::icon( 'close', 15 ); ?></button>
	</div>
<?php endif; ?>

<?php foreach ( $view['groups'] as $group_key => $group ) : ?>
	<?php $accordion_id = 'tools-' . $group_key; ?>
	<details class="mwr-accordion mwr-tools-group" data-accordion="<?php echo esc_attr( $accordion_id ); ?>" <?php echo in_array( $accordion_id, $collapsed, true ) ? '' : 'open'; ?>>
		<summary class="mwr-accordion__head">
			<span class="mwr-accordion__icon"><?php Template::icon( $group['icon'], 18 ); ?></span>
			<span class="mwr-accordion__title"><?php echo esc_html( $group['title'] ); ?></span>
			<span class="mwr-badge mwr-badge--muted"><?php echo esc_html( number_format_i18n( count( $group['tasks'] ) ) ); ?></span>
			<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
		</summary>
		<div class="mwr-accordion__body mwr-tools-group__body">
			<?php foreach ( $group['tasks'] as $task ) : ?>
				<?php
				$task_key    = $task['task'];
				$action      = $task['action'];
				$countable   = ! empty( $task['countable'] );
				$btn_style   = isset( $action_styles[ $action ] ) ? $action_styles[ $action ] : 'mwr-btn--dark';
				$btn_icon    = isset( $action_icons[ $action ] ) ? $action_icons[ $action ] : 'shield';
				$btn_label   = isset( $action_labels[ $action ] ) ? $action_labels[ $action ] : __( 'Run', 'mila-wp-reset' );
				$files_class = ! empty( $task['touches_files'] ) ? 'mwr-chip--danger' : 'mwr-chip--muted';
				$db_class    = ! empty( $task['touches_db'] ) ? 'mwr-chip--danger' : 'mwr-chip--muted';
				?>
				<div class="mwr-tool" data-task="<?php echo esc_attr( $task_key ); ?>">
					<div class="mwr-tool__head">
						<div class="mwr-tool__title-row">
							<h3 class="mwr-tool__title"><?php echo esc_html( $task['title'] ); ?></h3>
							<?php if ( $countable ) : ?>
								<span class="mwr-tool__count-wrap">
									<span class="mwr-spinner mwr-spinner--sm mwr-tool__spinner" data-count-spinner="<?php echo esc_attr( $task_key ); ?>" aria-hidden="true"></span>
									<span class="mwr-count" data-count-for="<?php echo esc_attr( $task_key ); ?>" hidden></span>
								</span>
							<?php else : ?>
								<span class="mwr-count mwr-count--na" title="<?php esc_attr_e( 'This tool does not report a count.', 'mila-wp-reset' ); ?>">-</span>
							<?php endif; ?>
						</div>
						<div class="mwr-tool__chips">
							<span class="mwr-chip <?php echo esc_attr( $files_class ); ?>" title="<?php echo esc_attr( ! empty( $task['touches_files'] ) ? __( 'This tool may delete or change files.', 'mila-wp-reset' ) : __( 'This tool does not touch files.', 'mila-wp-reset' ) ); ?>">
								<?php Template::icon( 'files', 13 ); ?>
								<span><?php esc_html_e( 'Files', 'mila-wp-reset' ); ?></span>
							</span>
							<span class="mwr-chip <?php echo esc_attr( $db_class ); ?>" title="<?php echo esc_attr( ! empty( $task['touches_db'] ) ? __( 'This tool may delete or change database data.', 'mila-wp-reset' ) : __( 'This tool does not touch the database.', 'mila-wp-reset' ) ); ?>">
								<?php Template::icon( 'tables', 13 ); ?>
								<span><?php esc_html_e( 'Database', 'mila-wp-reset' ); ?></span>
							</span>
						</div>
					</div>
					<div class="mwr-tool__body">
						<p class="mwr-tool__desc"><?php echo wp_kses_post( $task['description'] ); ?></p>
						<?php if ( 'themes-files' === $task_key ) : ?>
							<label class="mwr-check-row mwr-tool__option">
								<input type="checkbox" class="mwr-check" id="mwr-keep-active-theme" checked />
								<span><?php esc_html_e( 'Keep active theme', 'mila-wp-reset' ); ?></span>
							</label>
						<?php endif; ?>
						<div class="mwr-tool__actions">
							<button
								type="button"
								class="mwr-btn <?php echo esc_attr( $btn_style ); ?> mwr-btn--sm mwr-tool-run"
								data-task="<?php echo esc_attr( $task_key ); ?>"
								data-task-title="<?php echo esc_attr( $task['title'] ); ?>"
							>
								<?php Template::icon( $btn_icon, 14 ); ?>
								<span><?php echo esc_html( $btn_label ); ?></span>
							</button>
							<span class="mwr-tool__empty" data-empty-for="<?php echo esc_attr( $task_key ); ?>" hidden>
								<?php esc_html_e( 'Nothing to clean', 'mila-wp-reset' ); ?>
							</span>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</details>
<?php endforeach; ?>
