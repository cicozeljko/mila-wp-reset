<?php
/**
 * Saved tool collections and their optional schedules.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Utils\Time_Formatter;
use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * CRUD and execution for collections of tools.
 *
 * @phpstan-type Collection array{id:string,name:string,created:int,creator_id:int,tasks:list<string>,periodicity:string}
 */
class Collections_Service {

	/**
	 * Valid schedule values.
	 *
	 * @return string[]
	 */
	public static function allowed_schedules() {
		return array( 'on-demand', 'daily', 'weekly', 'monthly' );
	}

	/**
	 * Validate a collection ID.
	 *
	 * @param string $id Collection ID.
	 * @return bool
	 */
	public static function is_valid_id( $id ) {
		return is_string( $id ) && 1 === preg_match( '/^[a-f0-9]{12}$/', $id );
	}

	/**
	 * Get all collections.
	 *
	 * @return list<Collection>
	 */
	public function get_all() {
		$raw = get_option( Settings::OPTION_COLLECTIONS, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$collections = array();
		foreach ( $raw as $collection ) {
			if ( ! is_array( $collection ) ) {
				continue;
			}
			$id = Value::string( isset( $collection['id'] ) ? $collection['id'] : '' );
			if ( ! self::is_valid_id( $id ) ) {
				continue;
			}
			$periodicity = Value::string( isset( $collection['periodicity'] ) ? $collection['periodicity'] : 'on-demand', 'on-demand' );
			if ( ! in_array( $periodicity, self::allowed_schedules(), true ) ) {
				$periodicity = 'on-demand';
			}
			$collections[] = array(
				'id'          => $id,
				'name'        => Value::string( isset( $collection['name'] ) ? $collection['name'] : '' ),
				'created'     => Value::int( isset( $collection['created'] ) ? $collection['created'] : 0 ),
				'creator_id'  => Value::int( isset( $collection['creator_id'] ) ? $collection['creator_id'] : 0 ),
				'tasks'       => Value::string_list( isset( $collection['tasks'] ) ? $collection['tasks'] : array() ),
				'periodicity' => $periodicity,
			);
		}

		return $collections;
	}

	/**
	 * Get collections formatted for the UI, newest first.
	 *
	 * @return list<array{id:string,name:string,created:int,created_ago:string,tasks:list<string>,tasks_names:list<string>,periodicity:string,schedule_label:string}>
	 */
	public function get_formatted_list() {
		$available = Tools_Catalog::get_collection_tasks();
		$list      = array();

		foreach ( $this->get_all() as $collection ) {
			$task_names = array();
			foreach ( $collection['tasks'] as $task ) {
				$task_names[] = isset( $available[ $task ] ) ? $available[ $task ] : $task;
			}

			$list[] = array(
				'id'             => $collection['id'],
				'name'           => $collection['name'],
				'created'        => $collection['created'],
				'created_ago'    => Time_Formatter::ago( $collection['created'] ),
				'tasks'          => $collection['tasks'],
				'tasks_names'    => $task_names,
				'periodicity'    => $collection['periodicity'],
				'schedule_label' => $this->schedule_label( $collection['periodicity'] ),
			);
		}

		return array_reverse( $list );
	}

	/**
	 * Human readable schedule label.
	 *
	 * @param string $periodicity Schedule slug.
	 * @return string
	 */
	private function schedule_label( $periodicity ) {
		$labels = array(
			'on-demand' => __( 'On demand', 'mila-wp-reset' ),
			'daily'     => __( 'Daily', 'mila-wp-reset' ),
			'weekly'    => __( 'Weekly', 'mila-wp-reset' ),
			'monthly'   => __( 'Monthly', 'mila-wp-reset' ),
		);

		return isset( $labels[ $periodicity ] ) ? $labels[ $periodicity ] : $labels['on-demand'];
	}

	/**
	 * Find a collection by ID.
	 *
	 * @param string $id Collection ID.
	 * @return Collection|null
	 */
	public function get_by_id( $id ) {
		if ( ! self::is_valid_id( $id ) ) {
			return null;
		}

		foreach ( $this->get_all() as $collection ) {
			if ( $collection['id'] === $id ) {
				return $collection;
			}
		}

		return null;
	}

	/**
	 * Persist collections.
	 *
	 * @param list<Collection> $collections Collections.
	 * @return void
	 */
	private function save_all( $collections ) {
		update_option( Settings::OPTION_COLLECTIONS, array_values( $collections ), false );
	}

	/**
	 * Generate a unique collection ID.
	 *
	 * @return string
	 */
	private function generate_id() {
		$existing = array();
		foreach ( $this->get_all() as $collection ) {
			$existing[] = $collection['id'];
		}

		do {
			$id = bin2hex( random_bytes( 6 ) );
		} while ( in_array( $id, $existing, true ) );

		return $id;
	}

	/**
	 * Create a collection.
	 *
	 * @param mixed $params Raw collection data.
	 * @return Collection Saved collection.
	 * @throws \RuntimeException When data is invalid.
	 */
	public function create( $params ) {
		$params = is_array( $params ) ? $params : array();

		$name = isset( $params['name'] ) && is_scalar( $params['name'] ) ? sanitize_text_field( (string) $params['name'] ) : '';
		$name = trim( $name );

		if ( '' === $name ) {
			throw new \RuntimeException( wp_kses_post( __( 'Please enter a collection name.', 'mila-wp-reset' ) ) );
		}

		if ( strlen( $name ) > 200 ) {
			$name = substr( $name, 0, 200 );
		}

		$available = Tools_Catalog::get_collection_tasks();
		$raw_tasks = isset( $params['tasks'] ) && is_array( $params['tasks'] ) ? $params['tasks'] : array();
		$tasks     = array();

		foreach ( $raw_tasks as $task ) {
			if ( ! is_scalar( $task ) ) {
				continue;
			}
			$key = sanitize_key( (string) $task );
			if ( isset( $available[ $key ] ) && ! in_array( $key, $tasks, true ) ) {
				$tasks[] = $key;
			}
		}

		if ( empty( $tasks ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'Select at least one tool for the collection.', 'mila-wp-reset' ) ) );
		}

		foreach ( $tasks as $task ) {
			if ( ! current_user_can( Tools_Service::required_capability( $task ) ) ) {
				throw new \RuntimeException( wp_kses_post( __( 'You do not have permission to add one or more selected tools to a collection.', 'mila-wp-reset' ) ) );
			}
		}

		$periodicity = isset( $params['periodicity'] ) && is_scalar( $params['periodicity'] ) ? sanitize_key( (string) $params['periodicity'] ) : 'on-demand';

		if ( in_array( $periodicity, array( 'ondemand', 'on_demand' ), true ) ) {
			$periodicity = 'on-demand';
		}

		if ( ! in_array( $periodicity, self::allowed_schedules(), true ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'Invalid collection schedule.', 'mila-wp-reset' ) ) );
		}

		$collection = array(
			'id'          => $this->generate_id(),
			'name'        => $name,
			'created'     => time(),
			'creator_id'  => get_current_user_id(),
			'tasks'       => $tasks,
			'periodicity' => $periodicity,
		);

		$all   = $this->get_all();
		$all[] = $collection;
		$this->save_all( $all );

		Automation_Service::instance()->schedule_collection( $collection );

		Settings::log(
			sprintf(
				/* translators: %s: collection name. */
				__( 'Created collection "%s".', 'mila-wp-reset' ),
				$name
			),
			'success'
		);

		return $collection;
	}

	/**
	 * Delete a collection and unschedule it.
	 *
	 * @param string $id Collection ID.
	 * @return bool
	 * @throws \RuntimeException When the collection does not exist.
	 */
	public function delete( $id ) {
		$collection = $this->get_by_id( $id );

		if ( ! $collection ) {
			throw new \RuntimeException( wp_kses_post( __( 'Collection not found.', 'mila-wp-reset' ) ) );
		}

		$remaining = array();
		foreach ( $this->get_all() as $item ) {
			if ( $item['id'] !== $id ) {
				$remaining[] = $item;
			}
		}

		$this->save_all( $remaining );
		Automation_Service::instance()->unschedule_collection( $id );

		Settings::log(
			sprintf(
				/* translators: %s: collection name. */
				__( 'Deleted collection "%s".', 'mila-wp-reset' ),
				$collection['name']
			),
			'info'
		);

		return true;
	}

	/**
	 * Delete several collections.
	 *
	 * @param mixed $ids Collection IDs.
	 * @return int Number of deleted collections.
	 * @throws \RuntimeException When no IDs are provided.
	 */
	public function bulk_delete( $ids ) {
		if ( ! is_array( $ids ) || empty( $ids ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'No collections selected.', 'mila-wp-reset' ) ) );
		}

		$deleted = 0;
		foreach ( $ids as $id ) {
			$id = is_scalar( $id ) ? sanitize_text_field( (string) $id ) : '';
			if ( ! self::is_valid_id( $id ) ) {
				continue;
			}
			try {
				$this->delete( $id );
				++$deleted;
			} catch ( \Throwable $e ) {
				continue;
			}
		}

		if ( 0 === $deleted ) {
			throw new \RuntimeException( wp_kses_post( __( 'No matching collections were found.', 'mila-wp-reset' ) ) );
		}

		return $deleted;
	}

	/**
	 * Check whether the creator of a collection may still run all of its tools.
	 *
	 * @param array<string, mixed> $collection Collection data.
	 * @return bool
	 */
	public function creator_can_run( $collection ) {
		$creator_id = Value::int( isset( $collection['creator_id'] ) ? $collection['creator_id'] : 0 );
		$tasks      = isset( $collection['tasks'] ) && is_array( $collection['tasks'] ) ? $collection['tasks'] : array();

		if ( $creator_id <= 0 || empty( $tasks ) ) {
			return false;
		}

		if ( ! user_can( $creator_id, 'manage_options' ) ) {
			return false;
		}

		foreach ( $tasks as $task ) {
			if ( ! is_string( $task ) || ! user_can( $creator_id, Tools_Service::required_capability( $task ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Run every tool in a collection.
	 *
	 * @param string $id Collection ID.
	 * @return array{action:string,ran:int}
	 * @throws \RuntimeException When the collection cannot run.
	 */
	public function run( $id ) {
		$collection = $this->get_by_id( $id );

		if ( ! $collection ) {
			throw new \RuntimeException( wp_kses_post( __( 'Collection not found.', 'mila-wp-reset' ) ) );
		}

		$tasks = $collection['tasks'];

		if ( empty( $tasks ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'This collection has no tools to run.', 'mila-wp-reset' ) ) );
		}

		$tools     = new Tools_Service();
		$available = Tools_Catalog::get_collection_tasks();
		$action    = 'keep';
		$ran       = 0;

		foreach ( $tasks as $task ) {
			if ( ! isset( $available[ $task ] ) ) {
				continue;
			}

			try {
				$result = $tools->run( $task, array() );
			} catch ( \Throwable $e ) {
				throw new \RuntimeException(
					wp_kses_post(
						sprintf(
						/* translators: 1: tool title, 2: error message. */
							__( 'Collection stopped at "%1$s": %2$s', 'mila-wp-reset' ),
							$available[ $task ],
							$e->getMessage()
						)
					)
				);
			}

			++$ran;

			if ( isset( $result['action'] ) && 'reload' === $result['action'] ) {
				$action = 'reload';
			}
		}

		Settings::log(
			sprintf(
				/* translators: 1: collection name, 2: number of tools. */
				__( 'Ran collection "%1$s" (%2$d tools).', 'mila-wp-reset' ),
				$collection['name'],
				$ran
			),
			'success'
		);

		return array(
			'action' => $action,
			'ran'    => $ran,
		);
	}
}
