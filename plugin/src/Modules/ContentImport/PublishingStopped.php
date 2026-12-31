<?php
/**
 * A source sends far too much.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pressylo has pressed the stop button itself.
 */
final class PublishingStopped extends NotificationType {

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
		return 'content_import.publishing_stopped';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Publishing without a person was stopped', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'automatic_publishing_stopped';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "source_id" and "name".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"automatic_publishing_stopped:{$payload['source_id']}:" . gmdate( 'YmdH' ),
			"imports/{$payload['source_id']}",
			array( 'name' => $payload['name'] )
		);
	}

	/**
	 * Those who look after imports.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return $this->recipients->find_with_permission( 'manage_imports' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( '{name} may not publish by itself any more', 'pressylo' ),
			'text'  => __( 'It has sent far more articles than usual within one hour. From now on they only become drafts. Please look what has happened.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name' => __( 'Name of the source', 'pressylo' ),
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

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'manage_imports';
	}
}
