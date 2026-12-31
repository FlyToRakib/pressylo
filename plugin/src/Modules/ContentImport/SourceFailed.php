<?php
/**
 * A source does not answer.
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
 * After five visits in a row without an answer.
 */
final class SourceFailed extends NotificationType {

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
		return 'content_import.source_failed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A source of articles does not answer', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'import_source_failed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "source_id", "name" and "reason".
	 */
	public function describe( array $payload ): NewNotification {
		return new NewNotification(
			"import_source_failed:{$payload['source_id']}:" . gmdate( 'Ymd' ),
			"imports/{$payload['source_id']}",
			array(
				'name'   => $payload['name'],
				'reason' => $payload['reason'],
			)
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
			'title' => __( 'No articles from {name}', 'pressylo' ),
			'text'  => __( '{reason} We go on trying.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'name'   => __( 'Name of the source', 'pressylo' ),
			'reason' => __( 'What went wrong', 'pressylo' ),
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
