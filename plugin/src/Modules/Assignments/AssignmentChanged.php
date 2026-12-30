<?php
/**
 * Tells that an assignment is different now.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Changed or cancelled.
 */
final class AssignmentChanged extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.assignment_changed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Your assignment was changed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'assignment_updated';
	}

	/**
	 * Reporter and photographer.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->find_row( $payload );
		return $row ? array_values( array_filter( array( $row['assignee_id'], $row['photographer_id'] ) ) ) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return AssignmentStatus::Cancelled->value === ( $content['status'] ?? '' ) ? array(
			'title' => __( 'Your assignment was cancelled', 'pressylo' ),
			'text'  => __( '"{title}" is not needed any more.', 'pressylo' ),
		) : array(
			'title' => __( 'Your assignment was changed', 'pressylo' ),
			'text'  => __( 'Something is new at "{title}".', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push', 'email' );
	}
}
