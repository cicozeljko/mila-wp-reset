<?php
/**
 * Low-level steps used by Site, Full and Custom resets.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Models;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Handles table backups, fresh installation, user restoration and plugin/theme file actions.
 */
class Full_Reset_Runner {

	/**
	 * Prefix used for temporary backup tables during a reset.
	 */
	const BACKUP_PREFIX = 'mwr_bkp_';

	/**
	 * Return the current logged-in administrator, if any.
	 *
	 * @return \WP_User|null
	 */
	public function get_current_admin() {
		$user = wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return null;
		}

		$roles = (array) $user->roles;
		if ( ! in_array( 'administrator', $roles, true ) && ! user_can( $user, 'manage_options' ) ) {
			return null;
		}

		return $user;
	}

	/**
	 * Export the site options that a reset must preserve.
	 *
	 * @return array<string, mixed>
	 */
	public function export_blog_info() {
		return array(
			'blogname'        => get_option( 'blogname', '' ),
			'blogdescription' => get_option( 'blogdescription', '' ),
			'admin_email'     => get_option( 'admin_email', '' ),
			'siteurl'         => get_option( 'siteurl', '' ),
			'home'            => get_option( 'home', '' ),
			'blog_public'     => get_option( 'blog_public', '1' ),
			'timezone_string' => get_option( 'timezone_string', '' ),
			'gmt_offset'      => get_option( 'gmt_offset', '' ),
			'WPLANG'          => get_option( 'WPLANG', '' ),
			'date_format'     => get_option( 'date_format', 'F j, Y' ),
			'time_format'     => get_option( 'time_format', 'g:i a' ),
			'start_of_week'   => get_option( 'start_of_week', 1 ),
		);
	}

	/**
	 * Write site options back.
	 *
	 * @param array<string, mixed> $values Option name => value.
	 * @return void
	 */
	public function import_blog_info( $values ) {
		foreach ( $values as $option_name => $option_value ) {
			if ( ! is_string( $option_name ) || null === $option_value || false === $option_value ) {
				continue;
			}
			update_option( $option_name, $option_value );
		}
	}

	/**
	 * Export one user row and all usermeta rows.
	 *
	 * @param int $user_id User ID.
	 * @return array{user:array<string, mixed>,meta:list<array<string, mixed>>}|null
	 */
	public function export_user( $user_id ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE ID = %d', $wpdb->users, (int) $user_id ),
			ARRAY_A
		);

		if ( ! is_array( $row ) || empty( $row ) ) {
			return null;
		}

		$user = array();
		foreach ( $row as $column => $value ) {
			if ( is_string( $column ) ) {
				$user[ $column ] = $value;
			}
		}

		if ( empty( $user ) ) {
			return null;
		}

		$meta = $wpdb->get_results(
			$wpdb->prepare( 'SELECT meta_key, meta_value FROM %i WHERE user_id = %d', $wpdb->usermeta, (int) $user_id ),
			ARRAY_A
		);

		$meta_rows = array();
		if ( is_array( $meta ) ) {
			foreach ( $meta as $meta_row ) {
				if ( ! is_array( $meta_row ) ) {
					continue;
				}
				$clean_meta = array();
				foreach ( $meta_row as $column => $value ) {
					if ( is_string( $column ) ) {
						$clean_meta[ $column ] = $value;
					}
				}
				$meta_rows[] = $clean_meta;
			}
		}

		return array(
			'user' => $user,
			'meta' => $meta_rows,
		);
	}

	/**
	 * Export users for a custom reset.
	 *
	 * @param string[]|null $logins Optional list of user logins to export; null exports all users.
	 * @return list<array{user:array<string, mixed>,meta:list<array<string, mixed>>}>
	 */
	public function export_users( $logins = null ) {
		$users_data = array();
		$users      = get_users( array( 'number' => -1 ) );

		foreach ( $users as $user ) {
			if ( is_array( $logins ) && ! in_array( $user->user_login, $logins, true ) ) {
				continue;
			}

			$entry = $this->export_user( $user->ID );
			if ( null !== $entry ) {
				$users_data[] = $entry;
			}
		}

		return $users_data;
	}

	/**
	 * Re-insert exported users into the fresh database.
	 *
	 * @param array<int, mixed> $users_data  Exported users.
	 * @param string            $admin_login Login recreated by wp_install (skipped here).
	 * @return int Number of restored users.
	 */
	public function restore_users( $users_data, $admin_login ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		if ( ! is_array( $users_data ) ) {
			return 0;
		}

		$restored = 0;

		foreach ( $users_data as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['user'] ) || ! is_array( $entry['user'] ) ) {
				continue;
			}

			$row = $entry['user'];

			if ( Value::string( isset( $row['user_login'] ) ? $row['user_login'] : '' ) === $admin_login && '' !== $admin_login ) {
				continue;
			}

			$existing = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT ID FROM %i WHERE user_login = %s OR user_email = %s LIMIT 1',
					$wpdb->users,
					Value::string( isset( $row['user_login'] ) ? $row['user_login'] : '' ),
					Value::string( isset( $row['user_email'] ) ? $row['user_email'] : '' )
				)
			);

			if ( $existing ) {
				continue;
			}

			unset( $row['ID'] );

			$inserted = $wpdb->insert( $wpdb->users, $row );

			if ( ! $inserted ) {
				continue;
			}

			$new_id = (int) $wpdb->insert_id;

			if ( isset( $entry['meta'] ) && is_array( $entry['meta'] ) ) {
				foreach ( $entry['meta'] as $meta ) {
					if ( ! is_array( $meta ) || ! isset( $meta['meta_key'] ) || ! is_scalar( $meta['meta_key'] ) ) {
						continue;
					}
					$wpdb->insert(
						$wpdb->usermeta,
						array(
							'user_id'    => $new_id,
							'meta_key'   => (string) $meta['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- restoring exported rows.
							'meta_value' => Value::string( isset( $meta['meta_value'] ) ? $meta['meta_value'] : '' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- restoring exported rows.
						)
					);
				}
			}

			++$restored;
		}

		if ( $restored > 0 ) {
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->users}" );
			update_option( 'user_count', $total );
			wp_cache_flush();
		}

		return $restored;
	}

	/**
	 * Restore the recreated administrator's row and usermeta from the captured state.
	 *
	 * @param int                       $user_id    New user ID created by wp_install.
	 * @param array<string, mixed>|null $admin_row  Original users row.
	 * @param array<int, mixed>|null    $admin_meta Original usermeta rows.
	 * @return void
	 */
	public function restore_admin_account( $user_id, $admin_row, $admin_meta ) {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$user_id = (int) $user_id;

		if ( is_array( $admin_row ) ) {
			$data = array();
			foreach ( array( 'user_login', 'user_pass', 'user_nicename', 'user_email', 'user_url', 'user_registered', 'user_activation_key', 'user_status', 'display_name' ) as $field ) {
				if ( array_key_exists( $field, $admin_row ) ) {
					$data[ $field ] = $admin_row[ $field ];
				}
			}

			if ( ! empty( $data ) ) {
				$wpdb->update(
					$wpdb->users,
					$data,
					array( 'ID' => $user_id )
				);
			}
		}

		if ( is_array( $admin_meta ) ) {
			$wpdb->delete( $wpdb->usermeta, array( 'user_id' => $user_id ) );

			foreach ( $admin_meta as $meta ) {
				if ( ! is_array( $meta ) || ! isset( $meta['meta_key'] ) || ! is_scalar( $meta['meta_key'] ) ) {
					continue;
				}
				$wpdb->insert(
					$wpdb->usermeta,
					array(
						'user_id'    => $user_id,
						'meta_key'   => (string) $meta['meta_key'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- restoring exported rows.
						'meta_value' => Value::string( isset( $meta['meta_value'] ) ? $meta['meta_value'] : '' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- restoring exported rows.
					)
				);
			}
		}

		clean_user_cache( $user_id );
		wp_cache_flush();
	}

	/**
	 * Return base table names using the WordPress table prefix.
	 *
	 * @return string[]
	 */
	private function get_prefixed_table_names() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SHOW TABLE STATUS LIKE %s',
				$wpdb->esc_like( $wpdb->prefix ) . '%'
			),
			ARRAY_A
		);

		$names = array();
		if ( ! is_array( $rows ) ) {
			return $names;
		}

		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['Engine'] ) ) {
				continue;
			}
			$name = Value::string( isset( $row['Name'] ) ? $row['Name'] : '' );
			if ( '' === $name || 0 !== strpos( $name, $wpdb->prefix ) ) {
				continue;
			}
			$names[] = $name;
		}

		return $names;
	}

	/**
	 * Compute the backup table name for a table.
	 *
	 * @param string $table Table name.
	 * @return string
	 */
	private function backup_table_name( $table ) {
		$name = self::BACKUP_PREFIX . $table;

		if ( strlen( $name ) > 64 ) {
			$name = self::BACKUP_PREFIX . md5( $table );
		}

		return $name;
	}

	/**
	 * Drop leftover reset backup tables.
	 *
	 * @return void
	 */
	public function drop_backup_tables() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		if ( 0 === strpos( $wpdb->prefix, self::BACKUP_PREFIX ) ) {
			return;
		}

		$tables = $wpdb->get_col(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$wpdb->esc_like( self::BACKUP_PREFIX ) . '%'
			)
		);

		foreach ( (array) $tables as $table ) {
			if ( 0 !== strpos( (string) $table, self::BACKUP_PREFIX ) ) {
				continue;
			}
			$wpdb->query( (string) $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching -- cleanup of plugin backup tables.
		}
	}

	/**
	 * Rename all prefixed tables to temporary backup names.
	 *
	 * @return void
	 * @throws \RuntimeException When a table cannot be renamed.
	 */
	public function rename_tables_to_backup() {
		/** @var \wpdb $wpdb */ // phpcs:ignore Generic.Commenting.DocComment.MissingShort -- Type declaration for the WordPress database global.
		global $wpdb;

		$this->drop_backup_tables();

		foreach ( $this->get_prefixed_table_names() as $table ) {
			$backup = $this->backup_table_name( $table );

			$result = $wpdb->query(
				(string) $wpdb->prepare(
					'RENAME TABLE %i TO %i',
					$table,
					$backup
				)
			);

			if ( false === $result ) {
				throw new \RuntimeException(
					wp_kses_post(
						sprintf(
						/* translators: %s: database table name. */
							__( 'Could not create backup table for %s.', 'mila-wp-reset' ),
							$table
						)
					)
				);
			}
		}

		wp_cache_flush();
	}

	/**
	 * Install a fresh WordPress database using the current admin account.
	 *
	 * @param \WP_User $user        Current administrator.
	 * @param string   $blog_title  Site title.
	 * @param string   $language    WordPress language.
	 * @param bool     $is_public   Search engine visibility flag.
	 * @return int New administrator user ID.
	 * @throws \RuntimeException When installation fails.
	 */
	public function install_fresh_wordpress( $user, $blog_title, $language, $is_public ) {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$result = wp_install(
			$blog_title,
			$user->user_login,
			$user->user_email,
			(bool) $is_public,
			'',
			'',
			$language
		);

		if ( ! is_array( $result ) || empty( $result['user_id'] ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'WordPress could not be reinstalled.', 'mila-wp-reset' ) ) );
		}

		return (int) $result['user_id'];
	}

	/**
	 * Activate Mila WP Reset itself.
	 *
	 * @return void
	 */
	public function activate_own_plugin() {
		if ( ! function_exists( 'activate_plugin' ) || ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active( MWR_PLUGIN_BASENAME ) ) {
			activate_plugin( MWR_PLUGIN_BASENAME, '', false, true );
		}
	}

	/**
	 * Re-activate a list of plugins when their files exist.
	 *
	 * @param array<int, mixed> $active_plugins Plugin basenames.
	 * @return void
	 */
	public function restore_active_plugins( $active_plugins ) {
		if ( ! function_exists( 'activate_plugin' ) || ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_array( $active_plugins ) ) {
			return;
		}

		foreach ( $active_plugins as $plugin_file ) {
			if ( ! is_string( $plugin_file ) || '' === $plugin_file ) {
				continue;
			}
			if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin_file ) && ! is_plugin_active( $plugin_file ) ) {
				activate_plugin( $plugin_file, '', false, true );
			}
		}
	}

	/**
	 * Delete a theme directory by stylesheet.
	 *
	 * @param string $stylesheet Theme stylesheet (directory name).
	 * @return void
	 */
	public function delete_theme_by_stylesheet( $stylesheet ) {
		$stylesheet = basename( (string) $stylesheet );

		if ( '' === $stylesheet || '.' === $stylesheet || '..' === $stylesheet ) {
			return;
		}

		$root      = get_theme_root();
		$directory = $root . '/' . $stylesheet;

		if ( is_dir( $directory ) && Filesystem_Helper::is_inside( $directory, $root ) ) {
			Filesystem_Helper::delete_directory( $directory );
		}
	}

	/**
	 * Deactivate and delete a plugin by basename.
	 *
	 * @param string $filename Plugin basename.
	 * @return void
	 * @throws \RuntimeException When deletion fails.
	 */
	public function delete_plugin_by_file( $filename ) {
		if ( Tools_Runner::is_protected_plugin( $filename ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';

		deactivate_plugins( $filename, true );

		$result = delete_plugins( array( $filename ) );

		if ( is_wp_error( $result ) ) {
			throw new \RuntimeException( wp_kses_post( $result->get_error_message() ) );
		}
	}
}
