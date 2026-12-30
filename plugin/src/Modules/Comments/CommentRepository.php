<?php
/**
 * Finds comments of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Modules\Articles\ArticleScopeFilter;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Data\Database;
use WP_Comment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are the comments of WordPress. Its own query cannot leave out articles
 * that a person may not see, so this one asks the table.
 */
final class CommentRepository {

	/**
	 * States, as the app calls them, and as WordPress saves them.
	 */
	public const STATES = array(
		'waiting'  => '0',
		'approved' => '1',
		'spam'     => 'spam',
		'trash'    => 'trash',
	);

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Comments that a person may see, the newest first.
	 *
	 * @param AccessScope $scope      What the person may see.
	 * @param string      $state      One of STATES. Empty for those that are public or wait.
	 * @param int         $article_id Only of this article. 0 for all.
	 * @param string      $search     Words in the text, or the beginning of a name or email address.
	 * @param int         $before     Only smaller numbers. 0 for the first page.
	 * @param int         $limit      Most of them.
	 * @return list<int>
	 */
	public function find_page( AccessScope $scope, string $state, int $article_id, string $search, int $before, int $limit ): array {
		global $wpdb;
		$conditions = array( "comment_type IN ( 'comment', '' )", '' === $state ? "comment_approved IN ( '0', '1' )" : 'comment_approved = %s' );
		$values     = '' === $state ? array() : array( self::STATES[ $state ] );
		if ( $article_id > 0 ) {
			$conditions[] = 'comment_post_ID = %d';
			$values[]     = $article_id;
		}
		if ( $before > 0 ) {
			$conditions[] = 'comment_ID < %d';
			$values[]     = $before;
		}
		if ( '' !== $search ) {
			$start        = $wpdb->esc_like( $search ) . '%';
			$conditions[] = '( comment_author LIKE %s OR comment_author_email LIKE %s OR comment_content LIKE %s )';
			array_push( $values, $start, $start, "%{$start}" );
		}
		$this->add_scope( $scope, $conditions, $values );
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT comment_ID FROM %i WHERE ' . implode( ' AND ', $conditions ) . ' ORDER BY comment_ID DESC LIMIT %d', array( $wpdb->comments, ...$values, $limit ) ), 'comment_ID' ) );
	}

	/**
	 * How many wait, at most 100.
	 *
	 * @param AccessScope $scope What the person may see.
	 */
	public function count_waiting( AccessScope $scope ): int {
		return count( $this->find_page( $scope, 'waiting', 0, '', 0, 100 ) );
	}

	/**
	 * A comment that a person may change.
	 *
	 * @param int         $id    Its number.
	 * @param AccessScope $scope What the person may see.
	 * @throws ActionException When there is none.
	 */
	public function find( int $id, AccessScope $scope ): WP_Comment {
		global $wpdb;
		$conditions = array( "comment_type IN ( 'comment', '' )", 'comment_ID = %d' );
		$values     = array( $id );
		$this->add_scope( $scope, $conditions, $values );
		$found   = $this->database->select_value( 'SELECT comment_ID FROM %i WHERE ' . implode( ' AND ', $conditions ), array( $wpdb->comments, ...$values ) );
		$comment = $found ? get_comment( $id ) : null;
		return $comment instanceof WP_Comment ? $comment : throw ActionException::not_found();
	}

	/**
	 * Leaves out what a person may not see.
	 *
	 * @param AccessScope  $scope      What the person may see.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	private function add_scope( AccessScope $scope, array &$conditions, array &$values ): void {
		if ( $scope->is_everything ) {
			return;
		}
		$choices = array();
		ArticleScopeFilter::add( $scope, $this->database->get_table( 'article_details' ), $choices, $values, 'comment_post_ID' );
		$conditions[] = $choices ? '( ' . implode( ' OR ', $choices ) . ' )' : '1 = 0';
	}
}
