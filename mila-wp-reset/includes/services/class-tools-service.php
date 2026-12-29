<?php
/**
 * Service layer for partial-reset tools.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Models\Tools_Counter;
use MilaWpReset\Models\Tools_Runner;

defined( 'ABSPATH' ) || exit;

/**
 * Validates tool requests, enforces capabilities and delegates to counter/runner models.
 */
class Tools_Service {

	/**
	 * Count items for a single tool.
	 *
	 * @param string               $task Task slug.
	 * @param array<string, mixed> $args Optional arguments.
	 * @return int
	 * @throws \RuntimeException When the task is unknown or invalid.
	 */
	public function count( $task, $args = array() ) {
		$definition = Tools_Catalog::get_task( $task );

		if ( ! $definition ) {
			throw new \RuntimeException( wp_kses_post( __( 'Unknown tool.', 'mila-wp-reset' ) ) );
		}

		if ( empty( $definition['countable'] ) ) {
			return 0;
		}

		return ( new Tools_Counter() )->count( $task, $args );
	}

	/**
	 * Count all countable tools in a single pass.
	 *
	 * @param array<string, mixed> $args Optional arguments (keep_active_theme).
	 * @return array<string, int>
	 */
	public function counts( $args = array() ) {
		$counter = new Tools_Counter();
		$counts  = array();

		foreach ( Tools_Catalog::get_flat() as $task => $definition ) {
			if ( empty( $definition['countable'] ) ) {
				continue;
			}

			try {
				$counts[ $task ] = $counter->count( $task, $args );
			} catch ( \Throwable $e ) {
				$counts[ $task ] = 0;
			}
		}

		return $counts;
	}

	/**
	 * Execute a tool after validating it and checking capabilities.
	 *
	 * @param string               $task Task slug.
	 * @param array<string, mixed> $args Optional arguments.
	 * @return array{action:string,affected:int}
	 * @throws \RuntimeException When the tool cannot run.
	 */
	public function run( $task, $args = array() ) {
		$definition = Tools_Catalog::get_task( $task );

		if ( ! $definition ) {
			throw new \RuntimeException( wp_kses_post( __( 'Unknown tool.', 'mila-wp-reset' ) ) );
		}

		$this->assert_capability( $task );

		$result = ( new Tools_Runner() )->run( $task, $args );

		Settings::log(
			sprintf(
				/* translators: 1: tool title, 2: number of affected items. */
				__( 'Ran "%1$s" - affected items: %2$d.', 'mila-wp-reset' ),
				$definition['title'],
				isset( $result['affected'] ) ? (int) $result['affected'] : 0
			),
			'success'
		);

		return $result;
	}

	/**
	 * Capability required to run a tool as a logged-in user.
	 *
	 * @param string $task Task slug.
	 * @return string
	 */
	public static function required_capability( $task ) {
		switch ( $task ) {
			case 'plugins-files':
				return 'delete_plugins';
			case 'themes-files':
				return 'delete_themes';
			case 'users':
				return 'delete_users';
			case 'user-roles':
				return 'promote_users';
			default:
				return 'manage_options';
		}
	}

	/**
	 * Check the additional capability required by destructive tools.
	 *
	 * @param string $task Task slug.
	 * @return void
	 * @throws \RuntimeException When the current user lacks the capability.
	 */
	private function assert_capability( $task ) {
		// Scheduled collections run through WP-Cron without a logged-in user.
		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return;
		}

		if ( ! current_user_can( self::required_capability( $task ) ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'You do not have permission to run this tool.', 'mila-wp-reset' ) ) );
		}
	}
}
