<?php
/**
 * A message about a pitch or an assignment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Extension\NotificationType;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Finds the row and the people. Each kind says who gets it and the words.
 */
abstract class AssignmentNotification extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param AssignmentRepository $rows       Rows of the table.
	 * @param Recipients           $recipients Finds people by their rights.
	 * @param DeskRepository       $desks      Heads of the desks.
	 */
	public function __construct(
		protected readonly AssignmentRepository $rows,
		protected readonly Recipients $recipients,
		protected readonly DeskRepository $desks,
	) {
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "assignment_id", "status", "status_before" and "version".
	 */
	public function describe( array $payload ): ?NewNotification {
		$row = $this->find_row( $payload );
		if ( ! $row ) {
			return null;
		}
		$is_pitch = in_array( AssignmentStatus::from( $row['status'] ), AssignmentStatus::PITCHES, true );
		return new NewNotification(
			"assignment:{$row['id']}:{$payload['version']}:{$this->get_key()}",
			( $is_pitch ? 'pitches' : 'assignments' ) . "?item={$row['id']}",
			array(
				'title'  => $row['title'],
				'status' => $payload['status'],
			),
			'assignment',
			$row['id']
		);
	}

	/**
	 * The row that an event is about.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return array<string, mixed>|null
	 */
	protected function find_row( array $payload ): ?array {
		return $this->rows->find( (int) $payload['assignment_id'], AccessScope::everything() );
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array( 'title' => __( 'Title of the story', 'pressylo' ) );
	}
}
