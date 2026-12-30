<?php
/**
 * Tells that a deadline is over.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleNotification;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Taxonomy\DeskRepository;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The writer and the head of the desk.
 */
final class DeadlineMissed extends ArticleNotification {

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords $records    Rows of articles.
	 * @param ArticleAccess  $access     Who may do what.
	 * @param Recipients     $recipients Finds people by their rights.
	 * @param DeskRepository $desks      Heads of the desks.
	 */
	public function __construct( ArticleRecords $records, ArticleAccess $access, Recipients $recipients, private readonly DeskRepository $desks ) {
		parent::__construct( $records, $access, $recipients );
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.deadline_missed';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A deadline was missed', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'deadline_missed';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id" and "due_at".
	 */
	public function describe( array $payload ): ?NewNotification {
		return empty( $payload['article_id'] ) ? null : $this->create( $payload['article_id'], "deadline_missed:{$payload['article_id']}:{$payload['due_at']}" );
	}

	/**
	 * The writer and the head of the desk.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		return array( ...$this->find_writer( $payload['article_id'] ), ...$this->desks->find_leads( $this->find_row( $payload['article_id'] )['desk_id'] ?? 0 ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A deadline is over', 'pressylo' ),
			'text'  => __( '"{headline}" is not done yet.', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'push' );
	}
}
