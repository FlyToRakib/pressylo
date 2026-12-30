<?php
/**
 * A change of an AI app waits for a person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the person whose app it is hears of it.
 */
final class ChangeWaits extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param ChangeRequestRepository $requests What waits.
	 * @param ChangeRequests          $changes  Describes it.
	 */
	public function __construct(
		private readonly ChangeRequestRepository $requests,
		private readonly ChangeRequests $changes,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'ai.change_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A change of an AI app waits for you', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'change_request_created';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "request_id" and "user_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		$row = $this->requests->find_own( $payload['request_id'], $payload['user_id'] );
		return $row ? new NewNotification(
			"ai.change:{$row['id']}",
			'/changes',
			array(
				'app'    => $row['origin_name'],
				'change' => $this->changes->describe( $row )['label'],
			)
		) : null;
	}

	/**
	 * The person.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( (int) $payload['user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( '{app} wants to change something', 'pressylo' ),
			'text'  => __( '{change}. It happens only when you say yes.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'app'    => __( 'Name of the app', 'pressylo' ),
			'change' => __( 'What it wants to do', 'pressylo' ),
		);
	}
}
