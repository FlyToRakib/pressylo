<?php
/**
 * Tells about a new idea.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For everybody who plans in the section.
 */
final class PitchWaits extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.pitch_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Somebody suggests a story', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'pitch_submitted';
	}

	/**
	 * Everybody who plans in the section, and the head of the desk.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->find_row( $payload );
		return $row ? $this->recipients->find_with_permission(
			'manage_assignments',
			array(
				'own'     => 0,
				'section' => $row['section_id'],
				'desk'    => $row['desk_id'],
			)
		) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'Somebody suggests a story', 'pressylo' ),
			'text'  => __( '"{title}"', 'pressylo' ),
		);
	}
}
