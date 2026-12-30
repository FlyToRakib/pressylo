<?php
/**
 * Tells that a colleague writes to somebody.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\ArticleNotification;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For those who are mentioned, and for who is answered.
 */
final class MentionedInComment extends ArticleNotification {

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords             $records    Rows of articles.
	 * @param ArticleAccess              $access     Who may do what.
	 * @param Recipients                 $recipients Finds people by their rights.
	 * @param EditorialCommentRepository $comments   Finds who is answered.
	 */
	public function __construct( ArticleRecords $records, ArticleAccess $access, Recipients $recipients, private readonly EditorialCommentRepository $comments ) {
		parent::__construct( $records, $access, $recipients );
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'workflow.mentioned_in_comment';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A colleague mentions or answers you', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'editorial_comment_created';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "article_id", "comment_id", "parent_id" and "mentioned_user_ids".
	 */
	public function describe( array $payload ): ?NewNotification {
		return $this->create( $payload['article_id'], "comment:{$payload['comment_id']}" );
	}

	/**
	 * Mentioned people, and whoever began the talk.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$parent = $payload['parent_id'] ? $this->comments->find( $payload['parent_id'], AccessScope::everything() ) : null;
		$people = array( ...$payload['mentioned_user_ids'], ...( $parent ? array( $parent['created_by'] ) : array() ) );
		$row    = $this->find_row( $payload['article_id'] );
		// Who may not see the article does not hear about it either.
		return array_values( array_filter( $people, fn( int $id ): bool => $row && $this->access->get_visible_scope( Actor::for_user( $id, Surface::System ) )->contains( ArticleAccess::get_record_scope( $row ) ) ) );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A colleague writes to you', 'pressylo' ),
			'text'  => __( 'There is a comment for you at "{headline}".', 'pressylo' ),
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
