<?php
/**
 * Reminds of the deadline of an assignment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two hours before. As soon as there is an article, its own deadline counts.
 */
final class AssignmentDeadlineNear extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.deadline_near';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'The deadline of an assignment is near', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'assignment_deadline_approached';
	}

	/**
	 * Everybody who works on it.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->find_row( $payload );
		return $row ? Assignments::find_workers( $row ) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'The deadline is near', 'pressylo' ),
			'text'  => __( '"{title}" must be done within two hours.', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push' );
	}
}
