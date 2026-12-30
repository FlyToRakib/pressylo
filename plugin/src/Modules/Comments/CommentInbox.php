<?php
/**
 * Inbox: comments that wait.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Extension\InboxItem;
use Pressylo\Extension\InboxSource;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One line, however many there are.
 */
final class CommentInbox implements InboxSource {

	/**
	 * What is needed.
	 *
	 * @param CommentRepository $comments Finds them.
	 * @param Policy            $policy   Rights and limits.
	 */
	public function __construct(
		private readonly CommentRepository $comments,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'comments.waiting';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Comments to approve', 'pressylo' );
	}

	/**
	 * How many wait.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int {
		$scope = $this->policy->get_scope( $actor, 'moderate_comments' );
		return $scope->is_empty() ? 0 : $this->comments->count_waiting( $scope );
	}

	/**
	 * What waits.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array {
		$scope = $this->policy->get_scope( $actor, 'moderate_comments' );
		$ids   = $scope->is_empty() ? array() : $this->comments->find_page( $scope, 'waiting', 0, '', 0, $limit );
		$items = array();
		foreach ( array_filter( array_map( get_comment( ... ), $ids ) ) as $comment ) {
			$about   = Comments::describe( $comment );
			$items[] = new InboxItem( $about['id'], wp_html_excerpt( $about['text'], 120, '…' ), 'comments?state=waiting', (string) $comment->comment_date_gmt, 0, $about['headline'], $about['author_name'] );
		}
		return $items;
	}
}
