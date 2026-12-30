<?php
/**
 * Tells somebody about a new assignment.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reporter and photographer.
 */
final class AssignmentGiven extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.assignment_given';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'You have an assignment', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'assignment_created';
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
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'You have an assignment', 'pressylo' ),
			'text'  => __( '"{title}". Please say whether you can do it.', 'pressylo' ),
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
