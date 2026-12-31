<?php
/**
 * Message: the open work of a colleague is mine now.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One message for everything.
 */
final class WorkHandedOver extends NotificationType {

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'accounts.work_handed_over';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'I got the open work of a colleague', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'work_handed_over';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "user_id", "new_user_id" and "count".
	 */
	public function describe( array $payload ): NewNotification {
		$content = array(
			'name'  => (string) get_the_author_meta( 'display_name', $payload['user_id'] ),
			'count' => $payload['count'],
		);
		return new NewNotification( 'work:' . wp_generate_uuid4(), 'articles', $content, 'user', $payload['new_user_id'] );
	}

	/**
	 * The person who goes on with it.
	 *
	 * @param array<string, mixed> $payload What the event tells.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( $payload['new_user_id'] );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content "name" and "count".
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array {
		return array(
			/* translators: %s: name of a person. */
			'title' => sprintf( __( 'The open work of %s is yours now', 'pressylo' ), $content['name'] ),
			/* translators: %s: number of things. */
			'text'  => sprintf( _n( '%s thing: articles, assignments or news tips. You find it in your lists.', '%s things: articles, assignments or news tips. You find them in your lists.', $content['count'], 'pressylo' ), number_format_i18n( $content['count'] ) ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name'  => __( 'Name of the person', 'pressylo' ),
			'count' => __( 'Number of things', 'pressylo' ),
		);
	}
}
