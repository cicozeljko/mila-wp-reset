<?php
/**
 * Snapshot service layer.
 *
 * @package MilaWpReset
 */

namespace MilaWpReset\Services;

use MilaWpReset\Models\Snapshot_Repository;
use MilaWpReset\Utils\Value;

defined( 'ABSPATH' ) || exit;

/**
 * Application-facing API for snapshots.
 *
 * @phpstan-import-type Snapshot from Snapshot_Repository
 * @phpstan-import-type SnapshotListItem from Snapshot_Repository
 * @phpstan-import-type SnapshotCompare from Snapshot_Repository
 */
class Snapshot_Service {

	/**
	 * Snapshot repository.
	 *
	 * @var Snapshot_Repository
	 */
	private $repository;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repository = new Snapshot_Repository();
	}

	/**
	 * Create a snapshot.
	 *
	 * @param mixed $params Creation parameters.
	 * @return Snapshot Snapshot metadata.
	 */
	public function create( $params ) {
		$params = is_array( $params ) ? $params : array();
		$name   = Value::string( isset( $params['name'] ) ? $params['name'] : '' );
		$source = isset( $params['source'] ) ? sanitize_key( Value::string( $params['source'] ) ) : 'manual';

		return $this->repository->create( $name, $source );
	}

	/**
	 * List snapshots formatted for display, newest first.
	 *
	 * @return list<SnapshotListItem>
	 */
	public function get_list() {
		return $this->repository->get_formatted_list();
	}

	/**
	 * Delete a snapshot.
	 *
	 * @param string $id Snapshot ID.
	 * @return bool
	 */
	public function delete( $id ) {
		return $this->repository->delete( $id );
	}

	/**
	 * Delete several snapshots.
	 *
	 * @param mixed $ids Snapshot IDs.
	 * @return int Number of deleted snapshots.
	 * @throws \RuntimeException When no IDs are provided.
	 */
	public function bulk_delete( $ids ) {
		if ( ! is_array( $ids ) || empty( $ids ) ) {
			throw new \RuntimeException( wp_kses_post( __( 'No snapshots selected.', 'mila-wp-reset' ) ) );
		}

		$deleted = 0;
		foreach ( $ids as $id ) {
			$id = is_scalar( $id ) ? sanitize_text_field( (string) $id ) : '';
			if ( ! Snapshot_Repository::is_valid_id( $id ) ) {
				continue;
			}
			try {
				$this->repository->delete( $id );
				++$deleted;
			} catch ( \Throwable $e ) {
				continue;
			}
		}

		if ( 0 === $deleted ) {
			throw new \RuntimeException( wp_kses_post( __( 'No matching snapshots were found.', 'mila-wp-reset' ) ) );
		}

		return $deleted;
	}

	/**
	 * Restore a snapshot.
	 *
	 * @param string $id Snapshot ID.
	 * @return bool
	 */
	public function restore( $id ) {
		return $this->repository->restore( $id );
	}

	/**
	 * Compare a snapshot to the current database.
	 *
	 * @param string $id Snapshot ID.
	 * @return SnapshotCompare
	 */
	public function compare( $id ) {
		return $this->repository->compare( $id );
	}

	/**
	 * Export a snapshot as SQL.
	 *
	 * @param string $id Snapshot ID.
	 * @return array{filename:string,sql:string}
	 */
	public function export( $id ) {
		return $this->repository->export( $id );
	}

	/**
	 * Delete every snapshot.
	 *
	 * @return int
	 */
	public function delete_all() {
		return $this->repository->delete_all();
	}
}
