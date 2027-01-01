<?php
/**
 * Tells that an assignment is late.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As soon as there is an article, its own deadline counts.
 */
final class AssignmentDeadlineMissed extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.deadline_missed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'The deadline of an assignment was missed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'assignment_deadline_missed';
	}

	/**
	 * Everybody who works on it, whoever asked, and the head of the desk.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->find_row( $payload );
		return $row ? array( ...Assignments::find_workers( $row ), $row['created_by'], ...$this->desks->find_leads( $row['desk_id'] ) ) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A deadline is over', 'pressylo' ),
			'text'  => __( '"{title}" is not done yet.', 'pressylo' ),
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
