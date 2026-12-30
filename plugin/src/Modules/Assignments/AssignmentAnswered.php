<?php
/**
 * Tells whether somebody does it.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For whoever asked, and the head of the desk.
 */
final class AssignmentAnswered extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.assignment_answered';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Somebody answers an assignment', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'assignment_answered';
	}

	/**
	 * Whoever asked, and the head of the desk.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->find_row( $payload );
		return $row ? array( $row['created_by'], ...$this->desks->find_leads( $row['desk_id'] ) ) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return AssignmentStatus::Accepted->value === ( $content['status'] ?? AssignmentStatus::Accepted->value ) ? array(
			'title' => __( 'An assignment was accepted', 'pressylo' ),
			'text'  => __( '"{title}" is under way.', 'pressylo' ),
		) : array(
			'title' => __( 'An assignment was declined', 'pressylo' ),
			'text'  => __( 'Somebody else must do "{title}".', 'pressylo' ),
		);
	}
}
