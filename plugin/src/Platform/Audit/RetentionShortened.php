<?php
/**
 * Message: data will be kept for a shorter time.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Audit;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All owners hear of it, so nobody can quietly wipe traces.
 */
final class RetentionShortened extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds them.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'platform.retention_shortened';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Data is kept for a shorter time', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'data_retention_shortened';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "key", "label", "days", "due_count" and "user_id".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"retention:{$payload['key']}:" . gmdate( 'YmdHi' ),
			'settings/data-retention',
			array(
				'label' => $payload['label'],
				'days'  => number_format_i18n( $payload['days'] ),
				'count' => number_format_i18n( $payload['due_count'] ),
				'name'  => (string) get_the_author_meta( 'display_name', $payload['user_id'] ),
			)
		);
	}

	/**
	 * The owners.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_owners();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			'title' => __( '{label}: kept for only {days} days', 'pressylo' ),
			'text'  => __( '{name} has made the time shorter. In 7 days, {count} entries will be removed. Until then it can be changed back.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'label' => __( 'Kind of data', 'pressylo' ),
			'days'  => __( 'Number of days', 'pressylo' ),
			'count' => __( 'Number of entries', 'pressylo' ),
			'name'  => __( 'Name of the person', 'pressylo' ),
		);
	}

	/**
	 * On at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'email' );
	}

	/**
	 * Also for the owner who did it, and never switched off.
	 */
	public function is_required(): bool {
		return true;
	}
}
