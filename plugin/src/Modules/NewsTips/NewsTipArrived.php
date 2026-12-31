<?php
/**
 * Message: a news tip has come.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It says nothing about its content. At most one in an hour.
 */
final class NewsTipArrived extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param Recipients        $recipients Finds people.
	 * @param NewsTipRepository $tips       The tips.
	 */
	public function __construct( private readonly Recipients $recipients, private readonly NewsTipRepository $tips ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'news_tips.news_tip_arrived';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A news tip has come', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'news_tip_received';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "tip_id".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification( 'news_tip_arrived:' . gmdate( 'Y-m-d H' ), 'tips', array(), 'news_tip', $payload['tip_id'], 'news_tip_arrived' );
	}

	/**
	 * Everybody who may see tips.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'view_news_tips' );
	}

	/**
	 * Others may have done it.
	 */
	public function get_watched_record(): string {
		return 'news_tip';
	}

	/**
	 * Whether nothing waits any more.
	 *
	 * @param int $record_id The record.
	 */
	public function is_done( int $record_id ): bool {
		return 0 === $this->tips->count( AccessScope::everything(), array( 'status' => 'new' ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A new tip', 'pressylo' ),
			'text'  => __( 'Open the news tips to read it.', 'pressylo' ),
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

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'view_news_tips';
	}
}
