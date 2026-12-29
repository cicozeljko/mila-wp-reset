<?php
/**
 * Cron scheduling for automated snapshots and recurring collections.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin cron schedules and handles scheduled runs.
 *
 * @phpstan-type ScheduleConfig array{enabled:bool,hourly:array{enabled:bool,mode:string,from:string,to:string},daily:array{enabled:bool,mode:string,time:string,exclude:list<string>},weekly:array{enabled:bool,mode:string,day:string},monthly:array{enabled:bool,mode:string}}
 */
class Automation_Service {

	/**
	 * Singleton instance.
	 *
	 * @var Automation_Service|null
	 */
	private static $instance = null;

	/**
	 * Day names used by weekly and daily options.
	 *
	 * @return string[]
	 */
	public static function days() {
		return array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
	}

	/**
	 * Get the singleton instance.
	 *
	 * @return Automation_Service
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- custom 30-day interval defined below.
	}

	/**
	 * Register the 30-day monthly cron schedule.
	 *
	 * @param array<string, mixed> $schedules Existing schedules.
	 * @return array<string, mixed>
	 */
	public function add_cron_schedules( $schedules ) {
		if ( ! isset( $schedules['mwr_monthly'] ) ) {
			$schedules['mwr_monthly'] = array(
				'interval' => 30 * DAY_IN_SECONDS,
				'display'  => __( 'Once every 30 days (Mila WP Reset)', 'mila-wp-reset' ),
			);
		}

		return $schedules;
	}

	/**
	 * Register cron action hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		foreach ( $this->snapshot_hooks() as $hook ) {
			add_action( $hook, array( $this, 'run_automated_snapshot' ), 10, 1 );
		}

		add_action( 'mwr_run_scheduled_collection', array( $this, 'run_scheduled_collection' ), 10, 1 );
	}

	/**
	 * Map snapshot frequencies to cron hook names.
	 *
	 * @return array<string, string>
	 */
	private function snapshot_hooks() {
		return array(
			'hourly'  => 'mwr_auto_snapshot_hourly',
			'daily'   => 'mwr_auto_snapshot_daily',
			'weekly'  => 'mwr_auto_snapshot_weekly',
			'monthly' => 'mwr_auto_snapshot_monthly',
		);
	}

	/**
	 * Default automated snapshot configuration.
	 *
	 * @return ScheduleConfig
	 */
	public static function defaults() {
		return array(
			'enabled' => false,
			'hourly'  => array(
				'enabled' => false,
				'mode'    => 'from_now',
				'from'    => '',
				'to'      => '',
			),
			'daily'   => array(
				'enabled' => false,
				'mode'    => 'from_now',
				'time'    => '',
				'exclude' => array(),
			),
			'weekly'  => array(
				'enabled' => false,
				'mode'    => 'from_now',
				'day'     => '',
			),
			'monthly' => array(
				'enabled' => false,
				'mode'    => 'from_today',
			),
		);
	}

	/**
	 * Get the sanitized automated snapshot configuration.
	 *
	 * @return ScheduleConfig
	 */
	public function get_config() {
		$saved = get_option( Settings::OPTION_AUTOMATED, array() );

		return self::sanitize_config( is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Sanitize automated snapshot configuration.
	 *
	 * @param mixed $input Raw configuration.
	 * @return ScheduleConfig
	 */
	public static function sanitize_config( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$days     = self::days();

		$hourly_in  = isset( $input['hourly'] ) && is_array( $input['hourly'] ) ? $input['hourly'] : array();
		$daily_in   = isset( $input['daily'] ) && is_array( $input['daily'] ) ? $input['daily'] : array();
		$weekly_in  = isset( $input['weekly'] ) && is_array( $input['weekly'] ) ? $input['weekly'] : array();
		$monthly_in = isset( $input['monthly'] ) && is_array( $input['monthly'] ) ? $input['monthly'] : array();

		$hourly_modes  = array( 'from_now', 'next_hour', 'window' );
		$daily_modes   = array( 'from_now', 'midnight', 'at' );
		$weekly_modes  = array( 'from_now', 'on' );
		$monthly_modes = array( 'from_today', 'first_day' );

		$hourly_mode  = isset( $hourly_in['mode'] ) && is_scalar( $hourly_in['mode'] ) ? sanitize_key( (string) $hourly_in['mode'] ) : $defaults['hourly']['mode'];
		$daily_mode   = isset( $daily_in['mode'] ) && is_scalar( $daily_in['mode'] ) ? sanitize_key( (string) $daily_in['mode'] ) : $defaults['daily']['mode'];
		$weekly_mode  = isset( $weekly_in['mode'] ) && is_scalar( $weekly_in['mode'] ) ? sanitize_key( (string) $weekly_in['mode'] ) : $defaults['weekly']['mode'];
		$monthly_mode = isset( $monthly_in['mode'] ) && is_scalar( $monthly_in['mode'] ) ? sanitize_key( (string) $monthly_in['mode'] ) : $defaults['monthly']['mode'];

		$exclude = array();
		if ( isset( $daily_in['exclude'] ) && is_array( $daily_in['exclude'] ) ) {
			foreach ( $daily_in['exclude'] as $day ) {
				$day = is_scalar( $day ) ? sanitize_text_field( (string) $day ) : '';
				if ( in_array( $day, $days, true ) ) {
					$exclude[] = $day;
				}
			}
		}

		$weekly_day = isset( $weekly_in['day'] ) && is_scalar( $weekly_in['day'] ) ? sanitize_text_field( (string) $weekly_in['day'] ) : '';

		return array(
			'enabled' => ! empty( $input['enabled'] ),
			'hourly'  => array(
				'enabled' => ! empty( $hourly_in['enabled'] ),
				'mode'    => in_array( $hourly_mode, $hourly_modes, true ) ? $hourly_mode : 'from_now',
				'from'    => self::sanitize_time( isset( $hourly_in['from'] ) ? $hourly_in['from'] : '' ),
				'to'      => self::sanitize_time( isset( $hourly_in['to'] ) ? $hourly_in['to'] : '' ),
			),
			'daily'   => array(
				'enabled' => ! empty( $daily_in['enabled'] ),
				'mode'    => in_array( $daily_mode, $daily_modes, true ) ? $daily_mode : 'from_now',
				'time'    => self::sanitize_time( isset( $daily_in['time'] ) ? $daily_in['time'] : '' ),
				'exclude' => array_values( array_unique( $exclude ) ),
			),
			'weekly'  => array(
				'enabled' => ! empty( $weekly_in['enabled'] ),
				'mode'    => in_array( $weekly_mode, $weekly_modes, true ) ? $weekly_mode : 'from_now',
				'day'     => in_array( $weekly_day, $days, true ) ? $weekly_day : '',
			),
			'monthly' => array(
				'enabled' => ! empty( $monthly_in['enabled'] ),
				'mode'    => in_array( $monthly_mode, $monthly_modes, true ) ? $monthly_mode : 'from_today',
			),
		);
	}

	/**
	 * Validate an HH:MM time string.
	 *
	 * @param mixed $value Raw time.
	 * @return string HH:MM or empty string.
	 */
	private static function sanitize_time( $value ) {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';

		if ( 1 === preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $value ) ) {
			return $value;
		}

		return '';
	}

	/**
	 * Save configuration and reschedule cron events.
	 *
	 * @param mixed $input Raw configuration.
	 * @return ScheduleConfig Saved configuration.
	 */
	public function save_config( $input ) {
		$config = self::sanitize_config( $input );
		update_option( Settings::OPTION_AUTOMATED, $config, false );
		$this->reschedule_automated_snapshots();

		Settings::log(
			$config['enabled'] ? __( 'Updated the automated snapshot schedule (enabled).', 'mila-wp-reset' ) : __( 'Updated the automated snapshot schedule (disabled).', 'mila-wp-reset' ),
			'info'
		);

		return $config;
	}

	/**
	 * Clear and recreate automated snapshot cron events.
	 *
	 * @return void
	 */
	public function reschedule_automated_snapshots() {
		$config = $this->get_config();
		$active = ! empty( $config['enabled'] );

		foreach ( $this->snapshot_hooks() as $frequency => $hook ) {
			wp_clear_scheduled_hook( $hook );

			if ( ! $active || empty( $config[ $frequency ]['enabled'] ) ) {
				continue;
			}

			$first      = $this->get_first_run_timestamp( $frequency, $config );
			$recurrence = 'monthly' === $frequency ? 'mwr_monthly' : $frequency;
			$result     = wp_schedule_event( $first, $recurrence, $hook, array( $frequency ) );

			if ( is_wp_error( $result ) ) {
				Settings::log(
					sprintf(
						/* translators: %s: error message. */
						__( 'Could not schedule automated snapshots: %s', 'mila-wp-reset' ),
						Value::string( $result->get_error_message() )
					),
					'error'
				);
			}
		}
	}

	/**
	 * Compute the first run timestamp for a snapshot frequency.
	 *
	 * @param string         $frequency hourly|daily|weekly|monthly.
	 * @param ScheduleConfig $config    Sanitized configuration.
	 * @return int Unix timestamp.
	 */
	public function get_first_run_timestamp( $frequency, $config ) {
		$now   = time();
		$local = new \DateTimeImmutable( 'now', wp_timezone() );

		switch ( $frequency ) {
			case 'hourly':
				$hourly = $config['hourly'];
				if ( 'next_hour' === $hourly['mode'] ) {
					$next = $local->modify( '+1 hour' );
					$next = $next->setTime( (int) $next->format( 'G' ), 0, 0 );
					$ts   = $next->getTimestamp();

					return $ts > $now ? $ts : $now + HOUR_IN_SECONDS;
				}

				return $now + HOUR_IN_SECONDS;

			case 'daily':
				$daily = $config['daily'];
				if ( 'midnight' === $daily['mode'] ) {
					return $local->modify( 'tomorrow' )->setTime( 0, 0, 0 )->getTimestamp();
				}
				if ( 'at' === $daily['mode'] && '' !== $daily['time'] ) {
					$parts     = array_map( 'intval', explode( ':', $daily['time'] ) );
					$candidate = $local->setTime( $parts[0], $parts[1], 0 );
					if ( $candidate->getTimestamp() <= $now ) {
						$candidate = $candidate->modify( '+1 day' );
					}

					return $candidate->getTimestamp();
				}

				return $now + DAY_IN_SECONDS;

			case 'weekly':
				$weekly = $config['weekly'];
				if ( 'on' === $weekly['mode'] && '' !== $weekly['day'] ) {
					$map = array_flip( self::days() );
					if ( isset( $map[ $weekly['day'] ] ) ) {
						$target = (int) $map[ $weekly['day'] ] + 1;
					} else {
						return $now + WEEK_IN_SECONDS;
					}
					$today = (int) $local->format( 'N' );
					$diff  = ( $target - $today + 7 ) % 7;
					if ( 0 === $diff ) {
						$diff = 7;
					}

					return $local->setTime( 0, 0, 0 )->modify( '+' . $diff . ' days' )->getTimestamp();
				}

				return $now + WEEK_IN_SECONDS;

			case 'monthly':
				$monthly = $config['monthly'];
				if ( 'first_day' === $monthly['mode'] ) {
					return $local->modify( 'first day of next month' )->setTime( 0, 0, 0 )->getTimestamp();
				}

				return $now + ( 30 * DAY_IN_SECONDS );
		}

		return $now + HOUR_IN_SECONDS;
	}

	/**
	 * Cron callback: create an automated snapshot for a frequency.
	 *
	 * @param string $frequency hourly|daily|weekly|monthly.
	 * @return void
	 */
	public function run_automated_snapshot( $frequency = '' ) {
		$config = $this->get_config();

		if ( empty( $config['enabled'] ) || '' === $frequency || empty( $config[ $frequency ]['enabled'] ) ) {
			return;
		}

		$local = new \DateTimeImmutable( 'now', wp_timezone() );

		if ( 'daily' === $frequency ) {
			$today = $local->format( 'l' );
			if ( in_array( $today, $config['daily']['exclude'], true ) ) {
				return;
			}
		}

		if ( 'hourly' === $frequency && 'window' === $config['hourly']['mode'] ) {
			$from = $config['hourly']['from'];
			$to   = $config['hourly']['to'];

			if ( '' !== $from && '' !== $to ) {
				$current_hour = (int) $local->format( 'G' );
				$from_hour    = (int) substr( $from, 0, 2 );
				$to_hour      = (int) substr( $to, 0, 2 );

				if ( $from_hour <= $to_hour ) {
					if ( $current_hour < $from_hour || $current_hour > $to_hour ) {
						return;
					}
				} elseif ( $current_hour < $from_hour && $current_hour > $to_hour ) {
					return;
				}
			}
		}

		try {
			$name = sprintf(
				/* translators: 1: frequency, 2: site date and time. */
				__( 'Auto snapshot (%1$s) - %2$s', 'mila-wp-reset' ),
				$frequency,
				wp_date( 'Y-m-d H:i' )
			);

			( new Snapshot_Service() )->create(
				array(
					'name'   => $name,
					'source' => 'auto',
				)
			);
		} catch ( \Throwable $e ) {
			Settings::log(
				sprintf(
					/* translators: %s: error message. */
					__( 'Automated snapshot failed: %s', 'mila-wp-reset' ),
					$e->getMessage()
				),
				'error'
			);
		}
	}

	/**
	 * Schedule a collection according to its periodicity.
	 *
	 * @param array<string, mixed> $collection Collection data.
	 * @return void
	 */
	public function schedule_collection( $collection ) {
		$id          = Value::string( isset( $collection['id'] ) ? $collection['id'] : '' );
		$periodicity = Value::string( isset( $collection['periodicity'] ) ? $collection['periodicity'] : '' );
		if ( '' === $id || '' === $periodicity ) {
			return;
		}

		$this->unschedule_collection( $id );

		$map = array(
			'daily'   => array( DAY_IN_SECONDS, 'daily' ),
			'weekly'  => array( WEEK_IN_SECONDS, 'weekly' ),
			'monthly' => array( 30 * DAY_IN_SECONDS, 'mwr_monthly' ),
		);

		if ( ! isset( $map[ $periodicity ] ) ) {
			return;
		}

		list( $interval, $recurrence ) = $map[ $periodicity ];
		wp_schedule_event( time() + $interval, $recurrence, 'mwr_run_scheduled_collection', array( $id ) );
	}

	/**
	 * Remove the scheduled event of a collection.
	 *
	 * @param string $id Collection ID.
	 * @return void
	 */
	public function unschedule_collection( $id ) {
		wp_clear_scheduled_hook( 'mwr_run_scheduled_collection', array( $id ) );
	}

	/**
	 * Cron callback: run a scheduled collection.
	 *
	 * @param string $id Collection ID.
	 * @return void
	 */
	public function run_scheduled_collection( $id ) {
		$collections = new Collections_Service();
		$collection  = $collections->get_by_id( $id );

		if ( ! $collection ) {
			$this->unschedule_collection( $id );
			return;
		}

		if ( ! $collections->creator_can_run( $collection ) ) {
			Settings::log(
				sprintf(
					/* translators: %s: collection name. */
					__( 'Scheduled collection "%s" was skipped because its creator no longer has the required permissions.', 'mila-wp-reset' ),
					isset( $collection['name'] ) ? $collection['name'] : $id
				),
				'warning'
			);
			return;
		}

		try {
			$collections->run( $id );
		} catch ( \Throwable $e ) {
			Settings::log(
				sprintf(
					/* translators: %s: error message. */
					__( 'Scheduled collection failed: %s', 'mila-wp-reset' ),
					$e->getMessage()
				),
				'error'
			);
		}
	}

	/**
	 * Rebuild every plugin cron event from current options.
	 *
	 * @return void
	 */
	public function sync_schedules() {
		$this->reschedule_automated_snapshots();

		wp_clear_scheduled_hook( 'mwr_run_scheduled_collection' );

		foreach ( ( new Collections_Service() )->get_all() as $collection ) {
			$this->schedule_collection( $collection );
		}
	}

	/**
	 * Remove every plugin cron event.
	 *
	 * @return void
	 */
	public function clear_all_schedules() {
		foreach ( $this->snapshot_hooks() as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}

		wp_clear_scheduled_hook( 'mwr_run_scheduled_collection' );
	}
}
