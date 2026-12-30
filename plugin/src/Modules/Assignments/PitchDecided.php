<?php
/**
 * Tells what became of an idea.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For whoever sent it.
 */
final class PitchDecided extends AssignmentNotification {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'assignments.pitch_decided';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Your pitch was decided', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'pitch_decided';
	}

	/**
	 * Whoever sent it.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->find_row( $payload );
		return $row ? array( $row['created_by'] ) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return AssignmentStatus::Refused->value === ( $content['status'] ?? '' ) ? array(
			'title' => __( 'Your pitch was declined', 'pressylo' ),
			'text'  => __( '"{title}" will not be done. Open it to see the reason.', 'pressylo' ),
		) : array(
			'title' => __( 'Your pitch was accepted', 'pressylo' ),
			'text'  => __( 'You can begin with "{title}".', 'pressylo' ),
		);
	}
}
