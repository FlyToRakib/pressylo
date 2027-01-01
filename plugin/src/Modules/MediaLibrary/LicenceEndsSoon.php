<?php
/**
 * Message: the licence of a file ends soon.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two weeks before, so there is time to buy it again or to change the picture.
 */
final class LicenceEndsSoon extends NotificationType {

	public const EVENT = 'media_licence_ending';

	/**
	 * What is needed.
	 *
	 * @param Recipients $recipients Finds people by their rights.
	 */
	public function __construct( private readonly Recipients $recipients ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'media_library.licence_ends_soon';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A licence ends soon', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return self::EVENT;
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "attachment_id", "title" and "ends_on".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"licence:{$payload['attachment_id']}:{$payload['ends_on']}",
			"media?item={$payload['attachment_id']}",
			array(
				'title'   => $payload['title'],
				'ends_on' => $payload['ends_on'],
			),
			'attachment',
			$payload['attachment_id']
		);
	}

	/**
	 * Everybody who looks after the library.
	 *
	 * @param array<string, mixed> $payload Not needed.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The same people for each file.
		return $this->recipients->find_with_permission( 'manage_media' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content "title" and "ends_on".
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A licence ends soon', 'pressylo' ),
			'text'  => __( 'The licence of "{title}" ends on {ends_on}. After that, no article should show it any more.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'title'   => __( 'Title of the file', 'pressylo' ),
			'ends_on' => __( 'Last day', 'pressylo' ),
		);
	}

	/**
	 * Permission without which nobody gets it.
	 */
	public function get_permission(): string {
		return 'manage_media';
	}
}
