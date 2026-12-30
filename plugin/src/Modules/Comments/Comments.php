<?php
/**
 * Rules for comments of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Comments;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Events\Events;
use WP_Comment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress does the work, so spam plugins go on working. This tells the rest of
 * the newspaper what has happened.
 */
final class Comments {

	/**
	 * On a comment that the editors want to show.
	 */
	public const HIGHLIGHT = 'pressylo_is_highlighted';

	/**
	 * What is needed.
	 *
	 * @param Database $database Transactions.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'             => $number,
			'state'          => $text,
			'text'           => $text,
			'author_name'    => $text,
			'author_email'   => $text,
			'is_reader'      => array( 'type' => 'boolean' ),
			'created_at'     => $text,
			'article_id'     => $number,
			'headline'       => $text,
			'url'            => $text,
			'answers_to'     => $text,
			'is_highlighted' => array( 'type' => 'boolean' ),
		);
	}

	/**
	 * One comment for the Newsroom.
	 *
	 * @param WP_Comment $comment The comment.
	 * @return array<string, mixed>
	 */
	public static function describe( WP_Comment $comment ): array {
		$parent = $comment->comment_parent ? get_comment( (int) $comment->comment_parent ) : null;
		return array(
			'id'             => (int) $comment->comment_ID,
			'state'          => self::get_state( $comment ),
			'text'           => wp_specialchars_decode( wp_strip_all_tags( $comment->comment_content ), ENT_QUOTES ),
			'author_name'    => wp_specialchars_decode( $comment->comment_author, ENT_QUOTES ),
			'author_email'   => $comment->comment_author_email,
			'is_reader'      => (int) $comment->user_id > 0,
			'created_at'     => Moment::format( $comment->comment_date_gmt ),
			'article_id'     => (int) $comment->comment_post_ID,
			'headline'       => wp_specialchars_decode( get_the_title( (int) $comment->comment_post_ID ), ENT_QUOTES ),
			'url'            => get_comment_link( $comment ),
			'answers_to'     => $parent instanceof WP_Comment ? wp_specialchars_decode( $parent->comment_author, ENT_QUOTES ) : '',
			'is_highlighted' => '1' === get_comment_meta( (int) $comment->comment_ID, self::HIGHLIGHT, true ),
		);
	}

	/**
	 * State of a comment.
	 *
	 * @param WP_Comment $comment The comment.
	 */
	public static function get_state( WP_Comment $comment ): string {
		$state = array_search( $comment->comment_approved, CommentRepository::STATES, true );
		return is_string( $state ) ? $state : 'trash';
	}

	/**
	 * Changes the state.
	 *
	 * @param WP_Comment $comment The comment.
	 * @param string     $state   One of CommentRepository::STATES.
	 * @throws ActionException When WordPress refuses it.
	 */
	public function set_state( WP_Comment $comment, string $state ): WP_Comment {
		$id = (int) $comment->comment_ID;
		if ( self::get_state( $comment ) === $state ) {
			return $comment;
		}
		$this->database->after_rollback( static fn() => clean_comment_cache( $id ) );
		// They remember how it was before, and tell spam plugins what was wrong.
		$is_done = match ( $state ) {
			'spam'  => wp_spam_comment( $id ),
			'trash' => wp_trash_comment( $id ),
			default => 'spam' === self::get_state( $comment ) ? wp_unspam_comment( $id ) && self::approve( $id ) : self::approve( $id ),
		};
		$new = get_comment( $id );
		if ( ! $is_done || ! $new instanceof WP_Comment ) {
			throw new ActionException( 'comment_not_saved', esc_html__( 'WordPress could not save this. Please try again.', 'pressylo' ), 409 );
		}
		return $new;
	}

	/**
	 * Makes a comment public.
	 *
	 * @param int $id Its number.
	 */
	private static function approve( int $id ): bool {
		return 'approved' === wp_get_comment_status( $id ) || true === wp_set_comment_status( $id, 'approve' );
	}

	/**
	 * Connects it with WordPress.
	 */
	public function start(): void {
		add_action( 'wp_insert_comment', fn( int $id, WP_Comment $comment ) => $this->announce( $comment, '' ), 10, 2 ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress decides their order.
		add_action( 'transition_comment_status', fn( mixed $new_state, mixed $old, WP_Comment $comment ) => $this->announce( $comment, (string) $old ), 10, 3 ); // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The comment knows its new state.
		// One line in the Newsroom instead of an email for each comment.
		add_filter( 'notify_moderator', '__return_false' );
		add_filter( 'notify_post_author', '__return_false' );
		add_filter( 'comment_class', $this->add_class( ... ), 10, 3 );
		add_filter( 'comment_text', $this->add_mark( ... ), 20, 2 );
	}

	/**
	 * Tells about a new or approved comment.
	 *
	 * @param WP_Comment $comment The comment.
	 * @param string     $old     State before, as WordPress calls it. Empty for a new one.
	 */
	private function announce( WP_Comment $comment, string $old ): void {
		$comment = get_comment( $comment->comment_ID );
		if ( ! $comment instanceof WP_Comment || ! in_array( $comment->comment_type, array( 'comment', '' ), true ) || ( '' !== $old && 'unapproved' !== $old && 'spam' !== $old ) ) {
			return;
		}
		$state = self::get_state( $comment );
		if ( 'approved' !== $state && ( 'waiting' !== $state || '' !== $old ) ) {
			return;
		}
		$parent  = $comment->comment_parent ? get_comment( (int) $comment->comment_parent ) : null;
		$payload = array(
			'comment_id'       => (int) $comment->comment_ID,
			'article_id'       => (int) $comment->comment_post_ID,
			'user_id'          => (int) $comment->user_id,
			'answered_user_id' => $parent instanceof WP_Comment ? (int) $parent->user_id : 0,
			'has_waited'       => '' !== $old,
		);
		$actor   = '' === $old && $comment->user_id ? Actor::for_user( (int) $comment->user_id, Surface::System ) : Actor::for_system();
		$this->database->after_commit( static fn() => Events::send( 'approved' === $state ? 'comment_approved' : 'comment_received', $payload, $actor ) );
	}

	/**
	 * A class for the theme.
	 *
	 * @param array<string> $classes Classes so far.
	 * @param mixed         $unused  Not used.
	 * @param mixed         $id      The comment.
	 * @return array<string>
	 */
	private function add_class( array $classes, mixed $unused, mixed $id ): array {
		return self::is_highlighted( (int) $id ) ? array( ...$classes, 'pressylo-highlighted-comment' ) : $classes;
	}

	/**
	 * Words above the comment.
	 *
	 * @param string $text    Finished HTML.
	 * @param mixed  $comment The comment.
	 */
	private function add_mark( string $text, mixed $comment ): string {
		if ( is_admin() || is_feed() || ! $comment instanceof WP_Comment || ! self::is_highlighted( (int) $comment->comment_ID ) ) {
			return $text;
		}
		return '<p class="pressylo-highlight">' . esc_html__( 'Chosen by the editors', 'pressylo' ) . "</p>\n{$text}";
	}

	/**
	 * Whether the editors want to show it.
	 *
	 * @param int $id The comment.
	 */
	private static function is_highlighted( int $id ): bool {
		return '1' === get_comment_meta( $id, self::HIGHLIGHT, true );
	}
}
