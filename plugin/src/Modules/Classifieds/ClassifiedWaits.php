<?php
/**
 * Message: a notice waits for approval.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * At most one in an hour.
 */
final class ClassifiedWaits extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds people.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'classifieds.classified_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A notice waits for approval', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'classified_submitted';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "classified_id".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification( 'classified_waits:' . gmdate( 'Y-m-d H' ), 'classifieds', array(), 'classified', $payload['classified_id'], 'classified_waits' );
	}

	/**
	 * Everybody who may approve it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'manage_classifieds' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A notice waits', 'pressylo' ),
			'text'  => __( 'Somebody has sent a notice for the classifieds.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array();
	}
}
