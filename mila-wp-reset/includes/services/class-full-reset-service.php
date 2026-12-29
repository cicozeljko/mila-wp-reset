<?php
/**
 * Orchestrates Site, Full and Custom resets.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Models\Administrator_Guard;
use MilaWpReset\Models\Full_Reset_Runner;
use MilaWpReset\Models\Tools_Runner;
use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Performs a complete database reset, optionally replacing files and applying custom rules.
 *
 * @phpstan-type CustomConfig array{keep_themes:bool,themes:list<array{stylesheet:string,action:string}>,keep_plugins:bool,plugins:list<array{filename:string,action:string}>,keep_users:bool,users:list<string>,keep_blog_info:bool,blog_info:array{name:string,description:string,url:string,admin_email:string},keep_plugin_configuration:bool,plugin_config:array{snapshots:bool,custom_resets:bool,collections:bool,visibility_settings:bool}}
 */
class Full_Reset_Service {

	/**
	 * Normalize and sanitize a custom reset configuration.
	 *
	 * @param mixed $raw Raw configuration.
	 * @return CustomConfig
	 */
	public static function sanitize_custom_config( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();

		$themes_map = array();
		if ( isset( $raw['themes'] ) && is_array( $raw['themes'] ) ) {
			foreach ( $raw['themes'] as $theme ) {
				if ( ! is_array( $theme ) || empty( $theme['stylesheet'] ) || ! is_scalar( $theme['stylesheet'] ) ) {
					continue;
				}
				$stylesheet = self::sanitize_slug_path( $theme['stylesheet'] );
				$action     = isset( $theme['action'] ) && is_scalar( $theme['action'] ) ? sanitize_key( (string) $theme['action'] ) : '';
				if ( '' === $stylesheet || ! in_array( $action, array( 'activate', 'deactivate', 'uninstall' ), true ) ) {
					continue;
				}
				$themes_map[ $stylesheet ] = $action;
			}
		}

		$themes = array();
		foreach ( $themes_map as $stylesheet => $action ) {
			$themes[] = array(
				'stylesheet' => $stylesheet,
				'action'     => $action,
			);
		}

		$plugins_map = array();
		if ( isset( $raw['plugins'] ) && is_array( $raw['plugins'] ) ) {
			foreach ( $raw['plugins'] as $plugin ) {
				if ( ! is_array( $plugin ) || empty( $plugin['filename'] ) || ! is_scalar( $plugin['filename'] ) ) {
					continue;
				}
				$filename = self::sanitize_slug_path( $plugin['filename'] );
				$action   = isset( $plugin['action'] ) && is_scalar( $plugin['action'] ) ? sanitize_key( (string) $plugin['action'] ) : '';
				if ( '' === $filename || '.php' !== substr( $filename, -4 ) || ! in_array( $action, array( 'activate', 'deactivate', 'uninstall' ), true ) ) {
					continue;
				}
				$plugins_map[ $filename ] = $action;
			}
		}

		$plugins = array();
		foreach ( $plugins_map as $filename => $action ) {
			$plugins[] = array(
				'filename' => $filename,
				'action'   => $action,
			);
		}

		$users = array();
		if ( isset( $raw['users'] ) && is_array( $raw['users'] ) ) {
			foreach ( $raw['users'] as $user ) {
				$login = '';
				if ( is_array( $user ) && isset( $user['userlogin'] ) && is_scalar( $user['userlogin'] ) ) {
					$login = sanitize_text_field( (string) $user['userlogin'] );
				} elseif ( is_scalar( $user ) ) {
					$login = sanitize_text_field( (string) $user );
				}
				if ( '' !== $login && ! in_array( $login, $users, true ) ) {
					$users[] = $login;
				}
			}
		}

		$raw_blog = isset( $raw['blog_info'] ) && is_array( $raw['blog_info'] ) ? $raw['blog_info'] : array();
		$blog     = array(
			'name'        => isset( $raw_blog['name'] ) && is_scalar( $raw_blog['name'] ) ? sanitize_text_field( (string) $raw_blog['name'] ) : '',
			'description' => isset( $raw_blog['description'] ) && is_scalar( $raw_blog['description'] ) ? sanitize_textarea_field( (string) $raw_blog['description'] ) : '',
			'url'         => isset( $raw_blog['url'] ) && is_scalar( $raw_blog['url'] ) ? esc_url_raw( (string) $raw_blog['url'] ) : '',
			'admin_email' => isset( $raw_blog['admin_email'] ) && is_scalar( $raw_blog['admin_email'] ) ? sanitize_email( (string) $raw_blog['admin_email'] ) : '',
		);

		$raw_plugin_config = isset( $raw['plugin_config'] ) && is_array( $raw['plugin_config'] ) ? $raw['plugin_config'] : array();

		return array(
			'keep_themes'               => ! empty( $raw['keep_themes'] ),
			'themes'                    => $themes,
			'keep_plugins'              => ! empty( $raw['keep_plugins'] ),
			'plugins'                   => $plugins,
			'keep_users'                => ! empty( $raw['keep_users'] ),
			'users'                     => $users,
			'keep_blog_info'            => ! empty( $raw['keep_blog_info'] ),
			'blog_info'                 => $blog,
			'keep_plugin_configuration' => ! empty( $raw['keep_plugin_configuration'] ),
			'plugin_config'             => array(
				'snapshots'           => ! empty( $raw_plugin_config['snapshots'] ),
				'custom_resets'       => ! empty( $raw_plugin_config['custom_resets'] ),
				'collections'         => ! empty( $raw_plugin_config['collections'] ),
				'visibility_settings' => ! empty( $raw_plugin_config['visibility_settings'] ),
			),
		);
	}

	/**
	 * Sanitize a relative slug path (theme stylesheet or plugin file).
	 *
	 * @param mixed $value Raw path.
	 * @return string
	 */
	private static function sanitize_slug_path( $value ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$value = trim( sanitize_text_field( (string) $value ) );
		$value = str_replace( '\\', '/', $value );

		if ( '' === $value || false !== strpos( $value, '..' ) ) {
			return '';
		}

		if ( 1 !== preg_match( '#^[A-Za-z0-9._\-/]+$#', $value ) ) {
			return '';
		}

		return ltrim( $value, '/' );
	}

	/**
	 * Capabilities required for a reset type and configuration.
	 *
	 * @param string               $type   Reset type: default, full or custom.
	 * @param array<string, mixed> $config Sanitized custom reset config.
	 * @return string[]
	 */
	public static function required_capabilities( $type, $config = array() ) {
		// Every reset reactivates Mila WP Reset; role definitions are rebuilt from defaults.
		$required = array( 'manage_options', 'promote_users', 'activate_plugins' );

		if ( 'default' === $type ) {
			$required[] = 'switch_themes';
			$required[] = 'delete_users';
		} elseif ( 'full' === $type ) {
			$required[] = 'delete_plugins';
			$required[] = 'delete_themes';
			$required[] = 'delete_users';
		} elseif ( 'custom' === $type ) {
			$config = is_array( $config ) ? $config : array();

			$has_theme_activation = ! empty( $config['keep_themes'] );
			$has_theme_uninstall  = false;

			if ( ! empty( $config['themes'] ) && is_array( $config['themes'] ) ) {
				foreach ( $config['themes'] as $entry ) {
					if ( ! is_array( $entry ) || ! isset( $entry['action'] ) ) {
						continue;
					}
					if ( 'activate' === $entry['action'] ) {
						$has_theme_activation = true;
					} elseif ( 'uninstall' === $entry['action'] ) {
						$has_theme_uninstall = true;
					}
				}
			}

			if ( empty( $config['keep_themes'] ) && $has_theme_uninstall ) {
				$required[] = 'delete_themes';
			}

			if ( $has_theme_activation ) {
				$required[] = 'switch_themes';
			}

			if ( empty( $config['keep_plugins'] ) && ! empty( $config['plugins'] ) && is_array( $config['plugins'] ) ) {
				foreach ( $config['plugins'] as $entry ) {
					if ( is_array( $entry ) && isset( $entry['action'] ) && 'uninstall' === $entry['action'] ) {
						$required[] = 'delete_plugins';
						break;
					}
				}
			}

			if ( empty( $config['keep_users'] ) ) {
				$required[] = 'delete_users';
			}
		}

		return array_values( array_unique( $required ) );
	}

	/**
	 * Execute a reset.
	 *
	 * @param string $type    default|full|custom.
	 * @param mixed  $payload Custom configuration for custom resets.
	 * @return array{user_id:int,type:string}
	 * @throws \RuntimeException When validation or any reset step fails.
	 */
	public function execute( $type, $payload = array() ) {
		if ( is_multisite() ) {
			throw new \RuntimeException( wp_kses_post( __( 'Mila WP Reset supports single-site installations only.', 'mila-wp-reset' ) ) );
		}

		$type = sanitize_key( (string) $type );

		if ( ! in_array( $type, array( 'default', 'full', 'custom' ), true ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'Unknown reset type.', 'mila-wp-reset' ) ) );
		}

		$config = self::sanitize_custom_config( 'custom' === $type ? $payload : array() );

		foreach ( self::required_capabilities( $type, $config ) as $capability ) {
			if ( ! current_user_can( $capability ) ) {
				throw new \RuntimeException( wp_kses_post( __( 'You do not have permission to reset this site.', 'mila-wp-reset' ) ) );
			}
		}

		$runner = new Full_Reset_Runner();
		$user   = $runner->get_current_admin();

		if ( ! $user ) {
			throw new \RuntimeException( wp_kses_post( __( 'No logged-in administrator found.', 'mila-wp-reset' ) ) );
		}

		$this->load_admin_includes();

		$admin_export    = $runner->export_user( $user->ID );
		$admin_role      = Administrator_Guard::get_role_definition();
		$admin_logins    = Administrator_Guard::get_administrator_logins();
		$original_blog   = $runner->export_blog_info();
		$orig_plugins    = Value::string_list( get_option( 'active_plugins', array() ) );
		$orig_stylesheet = get_stylesheet();

		if ( empty( $admin_export ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'Could not export the current administrator account.', 'mila-wp-reset' ) ) );
		}

		// Decide which plugin data groups survive.
		$keep = array(
			'snapshots'     => false,
			'custom_resets' => false,
			'collections'   => false,
			'visibility'    => false,
		);

		if ( 'full' === $type ) {
			$keep = array(
				'snapshots'     => true,
				'custom_resets' => true,
				'collections'   => true,
				'visibility'    => true,
			);
		} elseif ( 'custom' === $type ) {
			if ( $config['keep_plugin_configuration'] ) {
				$keep = array(
					'snapshots'     => true,
					'custom_resets' => true,
					'collections'   => true,
					'visibility'    => true,
				);
			} else {
				$keep = array(
					'snapshots'     => $config['plugin_config']['snapshots'],
					'custom_resets' => $config['plugin_config']['custom_resets'],
					'collections'   => $config['plugin_config']['collections'],
					'visibility'    => $config['plugin_config']['visibility_settings'],
				);
			}
		}

		// Apply custom blog overrides on top of the original values.
		$blog_values = $original_blog;
		if ( 'custom' === $type && ! $config['keep_blog_info'] ) {
			$blog_values['blogname']        = $config['blog_info']['name'];
			$blog_values['blogdescription'] = $config['blog_info']['description'];

			if ( '' !== $config['blog_info']['url'] ) {
				$blog_values['siteurl'] = $config['blog_info']['url'];
				$blog_values['home']    = $config['blog_info']['url'];
			}

			if ( is_email( $config['blog_info']['admin_email'] ) ) {
				$blog_values['admin_email'] = $config['blog_info']['admin_email'];
			}
		}

		// Delete snapshot tables when snapshots are not preserved.
		if ( ! $keep['snapshots'] ) {
			( new Snapshot_Service() )->delete_all();
		}

		// Export plugin options that must survive.
		$option_names = array();
		foreach ( Settings::keep_groups() as $group => $options ) {
			if ( ! empty( $keep[ $group ] ) ) {
				$option_names = array_merge( $option_names, $options );
			}
		}
		$saved_plugin_options = $this->export_plugin_options( $option_names );

		// Export users that must survive, including every Administrator account.
		$users_data = array();
		if ( 'custom' === $type && $config['keep_users'] ) {
			$users_data = $runner->export_users( null );
		} else {
			$logins     = ( 'custom' === $type ) ? $config['users'] : array();
			$logins     = array_merge( $logins, $admin_logins, array( $user->user_login ) );
			$users_data = $runner->export_users( array_values( array_unique( $logins ) ) );
		}

		// Back up tables and install a fresh WordPress.
		$backups_created = false;

		try {
			$runner->rename_tables_to_backup();
			$backups_created = true;

			$new_user_id = $runner->install_fresh_wordpress(
				$user,
				Value::string( isset( $original_blog['blogname'] ) ? $original_blog['blogname'] : '' ),
				Value::string( isset( $original_blog['WPLANG'] ) ? $original_blog['WPLANG'] : '' ),
				Value::int( isset( $original_blog['blog_public'] ) ? $original_blog['blog_public'] : 1, 1 ) > 0
			);

			$runner->restore_admin_account( $new_user_id, $admin_export['user'], $admin_export['meta'] );
			Administrator_Guard::restore_role_definition( $admin_role );

			if ( ! empty( $users_data ) ) {
				$runner->restore_users( $users_data, $user->user_login );
			}

			$runner->import_blog_info( $blog_values );

			foreach ( $saved_plugin_options as $option_name => $option_value ) {
				update_option( $option_name, $option_value, false );
			}

			Settings::ensure_defaults();
			update_option( Settings::OPTION_PLUGIN_VERSION, MWR_VERSION, false );
			if ( false === get_option( Settings::OPTION_INSTALL_TIME, false ) ) {
				add_option( Settings::OPTION_INSTALL_TIME, time(), '', false );
			}

			// Themes.
			if ( 'custom' === $type && ! $config['keep_themes'] ) {
				$activate_themes = array();
				foreach ( $config['themes'] as $theme_entry ) {
					$stylesheet = $theme_entry['stylesheet'];
					if ( ! wp_get_theme( $stylesheet )->exists() ) {
						continue;
					}
					if ( 'activate' === $theme_entry['action'] ) {
						$activate_themes[] = $stylesheet;
					} elseif ( 'uninstall' === $theme_entry['action'] ) {
						$runner->delete_theme_by_stylesheet( $stylesheet );
					}
				}

				if ( function_exists( 'wp_clean_themes_cache' ) ) {
					wp_clean_themes_cache();
				}

				foreach ( $activate_themes as $stylesheet ) {
					if ( wp_get_theme( $stylesheet )->exists() ) {
						switch_theme( $stylesheet );
						break;
					}
				}
			} elseif ( 'default' === $type || ( 'custom' === $type && $config['keep_themes'] ) ) {
				if ( $orig_stylesheet && wp_get_theme( $orig_stylesheet )->exists() ) {
					switch_theme( $orig_stylesheet );
				}
			}

			// Plugins.
			if ( 'custom' === $type && ! $config['keep_plugins'] ) {
				$all_plugins = get_plugins();
				$to_activate = array();

				foreach ( $config['plugins'] as $plugin_entry ) {
					$filename = $plugin_entry['filename'];
					if ( ! isset( $all_plugins[ $filename ] ) || Tools_Runner::is_protected_plugin( $filename ) ) {
						continue;
					}
					if ( 'activate' === $plugin_entry['action'] ) {
						$to_activate[] = $filename;
					} elseif ( 'uninstall' === $plugin_entry['action'] ) {
						$runner->delete_plugin_by_file( $filename );
					}
				}

				if ( ! function_exists( 'activate_plugin' ) || ! function_exists( 'is_plugin_active' ) ) {
					require_once ABSPATH . 'wp-admin/includes/plugin.php';
				}

				foreach ( $to_activate as $filename ) {
					if ( file_exists( WP_PLUGIN_DIR . '/' . $filename ) && ! is_plugin_active( $filename ) ) {
						activate_plugin( $filename, '', false, true );
					}
				}
			} elseif ( 'default' === $type || ( 'custom' === $type && $config['keep_plugins'] ) ) {
				$runner->restore_active_plugins( $orig_plugins );
			}

			$runner->activate_own_plugin();

			if ( 'full' === $type ) {
				$this->perform_full_cleanup( $runner );
			}

			Automation_Service::instance()->sync_schedules();
		} catch ( \Throwable $e ) {
			if ( $backups_created ) {
				throw new \RuntimeException(
					wp_kses_post(
						sprintf(
						/* translators: 1: error message, 2: backup table prefix. */
							__( 'Reset failed: %1$s. Backup tables with the %2$s prefix were kept for manual recovery.', 'mila-wp-reset' ),
							$e->getMessage(),
							'mwr_bkp_'
						)
					)
				);
			}

			throw new \RuntimeException(
				wp_kses_post(
					sprintf(
					/* translators: %s: error message. */
						__( 'Reset failed: %s', 'mila-wp-reset' ),
						$e->getMessage()
					)
				)
			);
		}

		$runner->drop_backup_tables();

		wp_set_current_user( $new_user_id );
		wp_set_auth_cookie( $new_user_id, true );
		flush_rewrite_rules( false );
		wp_cache_flush();

		Settings::log(
			sprintf(
				/* translators: %s: reset type. */
				__( 'Completed a %s reset.', 'mila-wp-reset' ),
				$type
			),
			'success'
		);

		return array(
			'user_id' => $new_user_id,
			'type'    => $type,
		);
	}

	/**
	 * Export selected plugin options.
	 *
	 * @param string[] $option_names Option names.
	 * @return array<string, mixed>
	 */
	private function export_plugin_options( $option_names ) {
		$sentinel = new \stdClass();
		$values   = array();

		foreach ( array_unique( $option_names ) as $option_name ) {
			$value = get_option( $option_name, $sentinel );
			if ( $value !== $sentinel ) {
				$values[ $option_name ] = $value;
			}
		}

		return $values;
	}

	/**
	 * Remove files and other plugins during a Full Reset.
	 *
	 * @param Full_Reset_Runner $runner Runner instance.
	 * @return void
	 */
	private function perform_full_cleanup( $runner ) {
		$reseter = new Tools_Runner();

		$tasks = array(
			'uploads-files',
			'dropins',
			'mu-plugins-files',
			'wp-content-files',
			'themes-files',
			'plugins-files',
		);

		foreach ( $tasks as $task ) {
			try {
				$args = 'themes-files' === $task ? array( 'keep_active_theme' => false ) : array();
				$reseter->run( $task, $args );
			} catch ( \Throwable $e ) {
				Settings::log(
					sprintf(
						/* translators: 1: cleanup task, 2: error message. */
						__( 'Full Reset cleanup warning (%1$s): %2$s', 'mila-wp-reset' ),
						$task,
						$e->getMessage()
					),
					'warning'
				);
			}
		}

		try {
			if ( function_exists( 'get_home_path' ) && file_exists( get_home_path() . '.htaccess' ) ) {
				$reseter->run( 'htaccess-files', array() );
			}
		} catch ( \Throwable $e ) {
			Settings::log(
				sprintf(
					/* translators: %s: error message. */
					__( 'Full Reset cleanup warning (htaccess-files): %s', 'mila-wp-reset' ),
					$e->getMessage()
				),
				'warning'
			);
		}

		if ( function_exists( 'wp_clean_themes_cache' ) ) {
			wp_clean_themes_cache();
		}

		$runner->activate_own_plugin();
		wp_cache_flush();
	}

	/**
	 * Load WordPress admin includes required during a reset.
	 *
	 * @return void
	 */
	private function load_admin_includes() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/user.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		require_once ABSPATH . 'wp-admin/includes/schema.php';
	}
}
