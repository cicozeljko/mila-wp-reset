<?php
/**
 * Custom Reset accordion.
 *
 * @package MilaWpReset
 *
 * @var array{
 *     prefs: array{active_tab:string,collapsed:list<string>,dismissed_hints:list<string>},
 *     blog_info: array{name:string,description:string,url:string,admin_email:string},
 *     themes: list<array{stylesheet:string,name:string,version:string,active:bool}>,
 *     plugins: list<array{filename:string,name:string,version:string,active:bool,protected:bool}>,
 *     users: list<array{login:string,email:string,roles:string,is_current:bool,is_admin:bool}>,
 *     users_warning: string
 * } $view View data.
 */

use MilaWpReset\Admin\Template;

defined( 'ABSPATH' ) || exit;

$collapsed  = $view['prefs']['collapsed'];
$blog_info  = $view['blog_info'];
$themes     = $view['themes'];
$plugins    = $view['plugins'];
$users      = $view['users'];
$keep_rules = array(
	'themes' => __( 'Choose what happens to each theme after the reset:', 'mila-wp-reset' ),
);
?>
<details class="mwr-accordion" data-accordion="reset-custom" <?php echo in_array( 'reset-custom', $collapsed, true ) ? '' : 'open'; ?>>
	<summary class="mwr-accordion__head">
		<span class="mwr-accordion__icon"><?php Template::icon( 'reset', 18 ); ?></span>
		<span class="mwr-accordion__title"><?php esc_html_e( 'Custom Reset', 'mila-wp-reset' ); ?></span>
		<span class="mwr-badge mwr-badge--accent"><?php esc_html_e( 'Fine control', 'mila-wp-reset' ); ?></span>
		<span class="mwr-accordion__chevron"><?php Template::icon( 'chevron', 17 ); ?></span>
	</summary>
	<div class="mwr-accordion__body">
		<p class="mwr-lead">
			<?php esc_html_e( 'Custom Reset gives you full control over what happens after the database reset. Keep entire areas exactly as they are, or choose an action for each theme, plugin, user and site setting.', 'mila-wp-reset' ); ?>
		</p>

		<div class="mwr-config-list">
			<!-- Themes -->
			<section class="mwr-config-card">
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-keep-themes" data-config-toggle="mwr-themes-block" checked />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Keep themes as they are', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'Uncheck to activate, deactivate or delete individual themes after the reset.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
				<div class="mwr-config-block" id="mwr-themes-block">
					<p class="mwr-note"><?php echo esc_html( $keep_rules['themes'] ); ?></p>
					<div class="mwr-table-wrap">
						<table class="mwr-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Theme', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Activate', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Deactivate', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Delete', 'mila-wp-reset' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( empty( $themes ) ) : ?>
									<tr>
										<td colspan="4" class="mwr-table__empty"><?php esc_html_e( 'No themes found.', 'mila-wp-reset' ); ?></td>
									</tr>
								<?php endif; ?>
								<?php foreach ( $themes as $theme ) : ?>
									<?php
									$theme_name = $theme['name'] . ' ' . $theme['version'];
									$radio_name = 'mwr-theme-' . $theme['stylesheet'];
									?>
									<tr>
										<td>
											<span class="mwr-table__name"><?php echo esc_html( $theme_name ); ?></span>
											<?php if ( $theme['active'] ) : ?>
												<span class="mwr-badge mwr-badge--success"><?php esc_html_e( 'Active', 'mila-wp-reset' ); ?></span>
											<?php endif; ?>
										</td>
										<td class="mwr-ta-center">
											<input
												type="radio"
												class="mwr-radio mwr-theme-radio"
												name="<?php echo esc_attr( $radio_name ); ?>"
												value="activate"
												data-action="activate"
												data-stylesheet="<?php echo esc_attr( $theme['stylesheet'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: theme name. */ __( 'Activate %s', 'mila-wp-reset' ), $theme_name ) ); ?>"
												<?php echo $theme['active'] ? 'checked' : ''; ?>
											/>
										</td>
										<td class="mwr-ta-center">
											<input
												type="radio"
												class="mwr-radio mwr-theme-radio"
												name="<?php echo esc_attr( $radio_name ); ?>"
												value="deactivate"
												data-action="deactivate"
												data-stylesheet="<?php echo esc_attr( $theme['stylesheet'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: theme name. */ __( 'Deactivate %s', 'mila-wp-reset' ), $theme_name ) ); ?>"
												<?php echo $theme['active'] ? '' : 'checked'; ?>
											/>
										</td>
										<td class="mwr-ta-center">
											<input
												type="radio"
												class="mwr-radio mwr-theme-radio"
												name="<?php echo esc_attr( $radio_name ); ?>"
												value="uninstall"
												data-action="uninstall"
												data-stylesheet="<?php echo esc_attr( $theme['stylesheet'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: theme name. */ __( 'Delete %s', 'mila-wp-reset' ), $theme_name ) ); ?>"
											/>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- Plugins -->
			<section class="mwr-config-card">
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-keep-plugins" data-config-toggle="mwr-plugins-block" checked />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Keep plugins as they are', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'Uncheck to activate, deactivate or delete individual plugins after the reset.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
				<div class="mwr-config-block" id="mwr-plugins-block">
					<p class="mwr-note"><?php esc_html_e( 'Choose what happens to each plugin after the reset. Mila WP Reset itself is always protected.', 'mila-wp-reset' ); ?></p>
					<div class="mwr-table-wrap">
						<table class="mwr-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Plugin', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Activate', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Deactivate', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Delete', 'mila-wp-reset' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( empty( $plugins ) ) : ?>
									<tr>
										<td colspan="4" class="mwr-table__empty"><?php esc_html_e( 'No plugins found.', 'mila-wp-reset' ); ?></td>
									</tr>
								<?php endif; ?>
								<?php foreach ( $plugins as $plugin_index => $plugin ) : ?>
									<?php
									$plugin_name = $plugin['name'] . ' ' . $plugin['version'];
									$radio_name  = 'mwr-plugin-' . $plugin_index;
									?>
									<tr>
										<td>
											<span class="mwr-table__name"><?php echo esc_html( $plugin_name ); ?></span>
											<?php if ( $plugin['active'] ) : ?>
												<span class="mwr-badge mwr-badge--success"><?php esc_html_e( 'Active', 'mila-wp-reset' ); ?></span>
											<?php endif; ?>
											<?php if ( $plugin['protected'] ) : ?>
												<span class="mwr-badge mwr-badge--primary"><?php esc_html_e( 'Protected', 'mila-wp-reset' ); ?></span>
											<?php endif; ?>
										</td>
										<td class="mwr-ta-center">
											<input
												type="radio"
												class="mwr-radio mwr-plugin-radio"
												name="<?php echo esc_attr( $radio_name ); ?>"
												value="activate"
												data-action="activate"
												data-filename="<?php echo esc_attr( $plugin['filename'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: plugin name. */ __( 'Activate %s', 'mila-wp-reset' ), $plugin_name ) ); ?>"
												<?php echo $plugin['active'] ? 'checked' : ''; ?>
											/>
										</td>
										<td class="mwr-ta-center">
											<input
												type="radio"
												class="mwr-radio mwr-plugin-radio"
												name="<?php echo esc_attr( $radio_name ); ?>"
												value="deactivate"
												data-action="deactivate"
												data-filename="<?php echo esc_attr( $plugin['filename'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: plugin name. */ __( 'Deactivate %s', 'mila-wp-reset' ), $plugin_name ) ); ?>"
												<?php echo $plugin['active'] ? '' : 'checked'; ?>
											/>
										</td>
										<td class="mwr-ta-center">
											<input
												type="radio"
												class="mwr-radio mwr-plugin-radio"
												name="<?php echo esc_attr( $radio_name ); ?>"
												value="uninstall"
												data-action="uninstall"
												data-filename="<?php echo esc_attr( $plugin['filename'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: plugin name. */ __( 'Delete %s', 'mila-wp-reset' ), $plugin_name ) ); ?>"
												<?php echo $plugin['protected'] ? 'disabled' : ''; ?>
											/>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- Users -->
			<section class="mwr-config-card">
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-keep-users" data-config-toggle="mwr-users-block" checked />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Keep all users as they are', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'Uncheck to choose exactly which users survive the reset. Administrator accounts and the current user are always kept.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
				<div class="mwr-config-block" id="mwr-users-block">
					<p class="mwr-note"><?php esc_html_e( 'Tick the users you want to retain after the reset:', 'mila-wp-reset' ); ?></p>
					<?php if ( '' !== $view['users_warning'] ) : ?>
						<p class="mwr-callout mwr-callout--info"><?php Template::icon( 'info', 16 ); ?><span><?php echo esc_html( $view['users_warning'] ); ?></span></p>
					<?php endif; ?>
					<div class="mwr-table-wrap">
						<table class="mwr-table">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'User', 'mila-wp-reset' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Roles', 'mila-wp-reset' ); ?></th>
									<th scope="col" class="mwr-ta-center"><?php esc_html_e( 'Keep', 'mila-wp-reset' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( empty( $users ) ) : ?>
									<tr>
										<td colspan="3" class="mwr-table__empty"><?php esc_html_e( 'No users found.', 'mila-wp-reset' ); ?></td>
									</tr>
								<?php endif; ?>
								<?php foreach ( $users as $user_index => $user ) : ?>
									<tr>
										<td>
											<span class="mwr-table__name"><?php echo esc_html( $user['email'] ); ?></span>
											<span class="mwr-table__sub"><?php echo esc_html( $user['login'] ); ?></span>
											<?php if ( $user['is_current'] ) : ?>
												<span class="mwr-badge mwr-badge--primary"><?php esc_html_e( 'You', 'mila-wp-reset' ); ?></span>
											<?php elseif ( ! empty( $user['is_admin'] ) ) : ?>
												<span class="mwr-badge mwr-badge--primary"><?php esc_html_e( 'Protected', 'mila-wp-reset' ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo esc_html( $user['roles'] ); ?></td>
										<td class="mwr-ta-center">
											<input
												type="checkbox"
												class="mwr-check mwr-user-keep"
												id="mwr-user-<?php echo esc_attr( (string) $user_index ); ?>"
												value="<?php echo esc_attr( $user['login'] ); ?>"
												data-login="<?php echo esc_attr( $user['login'] ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: user email. */ __( 'Keep %s', 'mila-wp-reset' ), $user['email'] ) ); ?>"
												checked
												<?php echo ( $user['is_current'] || ! empty( $user['is_admin'] ) ) ? 'disabled data-locked="1"' : ''; ?>
											/>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			</section>

			<!-- Site info -->
			<section class="mwr-config-card">
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-keep-blog-info" data-config-toggle="mwr-blog-block" checked />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Keep current site info', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'Uncheck to set a new site title, tagline, URL or admin email during the reset.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
				<div class="mwr-config-block" id="mwr-blog-block">
					<div class="mwr-field-grid">
						<div class="mwr-field">
							<label for="mwr-blog-name"><?php esc_html_e( 'Site title', 'mila-wp-reset' ); ?></label>
							<input type="text" class="mwr-input" id="mwr-blog-name" value="<?php echo esc_attr( $blog_info['name'] ); ?>" />
						</div>
						<div class="mwr-field">
							<label for="mwr-blog-url"><?php esc_html_e( 'Site URL', 'mila-wp-reset' ); ?></label>
							<input type="url" class="mwr-input" id="mwr-blog-url" value="<?php echo esc_attr( $blog_info['url'] ); ?>" />
						</div>
						<div class="mwr-field mwr-field--full">
							<label for="mwr-blog-description"><?php esc_html_e( 'Tagline', 'mila-wp-reset' ); ?></label>
							<textarea class="mwr-textarea" id="mwr-blog-description" rows="3"><?php echo esc_textarea( $blog_info['description'] ); ?></textarea>
						</div>
						<div class="mwr-field">
							<label for="mwr-blog-email"><?php esc_html_e( 'Admin email', 'mila-wp-reset' ); ?></label>
							<input type="email" class="mwr-input" id="mwr-blog-email" value="<?php echo esc_attr( $blog_info['admin_email'] ); ?>" />
						</div>
					</div>
				</div>
			</section>

			<!-- Plugin data -->
			<section class="mwr-config-card">
				<label class="mwr-switch-row">
					<input type="checkbox" class="mwr-switch" id="mwr-keep-plugin-config" data-config-toggle="mwr-plugin-config-block" checked />
					<span class="mwr-switch-row__text">
						<strong><?php esc_html_e( 'Keep Mila WP Reset data', 'mila-wp-reset' ); ?></strong>
						<small><?php esc_html_e( 'Uncheck to choose which Mila WP Reset data should survive the reset.', 'mila-wp-reset' ); ?></small>
					</span>
				</label>
				<div class="mwr-config-block" id="mwr-plugin-config-block">
					<div class="mwr-check-grid">
						<label class="mwr-check-row">
							<input type="checkbox" class="mwr-check" id="mwr-keep-data-snapshots" checked />
							<span><strong><?php esc_html_e( 'Snapshots', 'mila-wp-reset' ); ?></strong><small><?php esc_html_e( 'Snapshots and automated snapshot schedules', 'mila-wp-reset' ); ?></small></span>
						</label>
						<label class="mwr-check-row">
							<input type="checkbox" class="mwr-check" id="mwr-keep-data-custom-resets" checked />
							<span><strong><?php esc_html_e( 'Custom resets', 'mila-wp-reset' ); ?></strong><small><?php esc_html_e( 'Saved custom reset configurations', 'mila-wp-reset' ); ?></small></span>
						</label>
						<label class="mwr-check-row">
							<input type="checkbox" class="mwr-check" id="mwr-keep-data-collections" checked />
							<span><strong><?php esc_html_e( 'Collections', 'mila-wp-reset' ); ?></strong><small><?php esc_html_e( 'Saved collections and their schedules', 'mila-wp-reset' ); ?></small></span>
						</label>
						<label class="mwr-check-row">
							<input type="checkbox" class="mwr-check" id="mwr-keep-data-visibility" checked />
							<span><strong><?php esc_html_e( 'Settings and visibility', 'mila-wp-reset' ); ?></strong><small><?php esc_html_e( 'Plugin settings, install date and activity log', 'mila-wp-reset' ); ?></small></span>
						</label>
					</div>
				</div>
			</section>
		</div>

		<div class="mwr-callout mwr-callout--info">
			<?php Template::icon( 'save', 17 ); ?>
			<p><?php esc_html_e( 'You can store the configuration above under a name and run it again later from “Saved Custom RESETs”.', 'mila-wp-reset' ); ?></p>
			<button type="button" class="mwr-btn mwr-btn--success mwr-btn--sm" id="mwr-save-custom-reset">
				<?php Template::icon( 'save', 15 ); ?>
				<span><?php esc_html_e( 'Save custom reset', 'mila-wp-reset' ); ?></span>
			</button>
		</div>

		<div class="mwr-callout mwr-callout--warning">
			<?php Template::icon( 'warning', 17 ); ?>
			<p><?php esc_html_e( 'There is no undo. Type RESET below and confirm to run this custom reset.', 'mila-wp-reset' ); ?></p>
		</div>

		<form class="mwr-reset-form mwr-inline-form" id="mwr-reset-custom-form" data-type="custom" autocomplete="off">
			<label class="mwr-sr-only" for="mwr-reset-confirm-custom"><?php esc_html_e( 'Type RESET to confirm', 'mila-wp-reset' ); ?></label>
			<input type="text" class="mwr-input mwr-input--confirm" id="mwr-reset-confirm-custom" placeholder="RESET" autocomplete="off" spellcheck="false" />
			<button type="submit" class="mwr-btn mwr-btn--danger">
				<?php Template::icon( 'reset', 16 ); ?>
				<span><?php esc_html_e( 'Reset', 'mila-wp-reset' ); ?></span>
			</button>
		</form>
	</div>
</details>
