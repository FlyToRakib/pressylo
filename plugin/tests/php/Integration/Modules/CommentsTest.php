<?php
/**
 * Tests of comments of readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Comments\CommentRules;
use Pressylo\Modules\Readers\ReaderMessages;
use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\ScopeType;
use WP_User;

/**
 * Who decides, who hears about it, and what stays hidden.
 */
final class CommentsTest extends NewsroomTestCase {

	/**
	 * Looks after comments.
	 *
	 * @var WP_User
	 */
	private WP_User $moderator;

	protected function setUp(): void {
		parent::setUp();
		self::delete_comments();
		$this->moderator = $this->create_person( 'community_moderator' );
	}

	protected function tearDown(): void {
		self::delete_comments();
		parent::tearDown();
	}

	/**
	 * WordPress has some from the beginning.
	 */
	private static function delete_comments(): void {
		$ids = get_comments(
			array(
				'fields' => 'ids',
				'status' => 'any',
			)
		);
		foreach ( array_merge( (array) $ids, (array) get_comments( array( 'fields' => 'ids', 'status' => 'trash' ) ), (array) get_comments( array( 'fields' => 'ids', 'status' => 'spam' ) ) ) as $id ) {
			wp_delete_comment( (int) $id, true );
		}
	}

	/**
	 * A comment as a visitor writes it.
	 *
	 * @param int                  $article_id The article.
	 * @param array<string, mixed> $more       Other values.
	 */
	private function write_comment( int $article_id, array $more = array() ): int {
		return (int) wp_insert_comment(
			$more + array(
				'comment_post_ID'      => $article_id,
				'comment_content'      => 'Thank you for this story.',
				'comment_author'       => 'Nila',
				'comment_author_email' => 'nila@example.com',
				'comment_approved'     => '0',
			)
		);
	}

	/**
	 * Numbers of the comments in one state.
	 *
	 * @param string $state The state.
	 * @return list<int>
	 */
	private function list_ids( string $state ): array {
		return array_column( $this->run_action( 'comments.list_comments', array( 'filter' => array( 'state' => $state ) ) )['items'], 'id' );
	}

	public function test_a_comment_goes_through_all_states(): void {
		$id    = $this->write_comment( $this->publish() );
		$input = array( 'comment_id' => $id );
		$this->open_session( $this->moderator );
		self::assertSame( array( $id ), $this->list_ids( 'waiting' ) );
		self::assertSame( 'comment_not_public', $this->run_refused( 'comments.highlight_comment', $input + array( 'is_highlighted' => true ) )->error_code );

		$this->run_action( 'comments.approve_comment', $input );
		self::assertSame( 'approved', wp_get_comment_status( $id ) );
		self::assertTrue( $this->run_action( 'comments.highlight_comment', $input + array( 'is_highlighted' => true ) )['is_highlighted'] );
		self::assertStringContainsString( 'Chosen by the editors', apply_filters( 'comment_text', 'Words', get_comment( $id ) ) );

		$this->run_action( 'comments.mark_comment_as_spam', $input );
		self::assertSame( array( $id ), $this->list_ids( 'spam' ) );
		$this->run_action( 'comments.approve_comment', $input );
		self::assertSame( array( $id ), $this->list_ids( 'approved' ) );
		$this->run_action( 'comments.trash_comment', $input );
		self::assertSame( array( $id ), $this->list_ids( 'trash' ) );
		$this->run_action( 'comments.approve_comment', $input );
		self::assertSame( array( $id ), $this->list_ids( 'approved' ) );
	}

	public function test_a_reader_hears_about_approval_and_answer(): void {
		$reader = $this->create_person( 'reader' );
		$id     = $this->write_comment( $this->publish(), array( 'user_id' => $reader->ID ) );
		self::get( ReaderMessages::class )->choose_email( $reader->ID, true );
		$this->open_session( $this->moderator );
		$answer = $this->run_action(
			'comments.reply_to_comment',
			array(
				'comment_id' => $id,
				'text'       => 'We ask the city. <script>alert(1)</script>',
			)
		);
		self::assertSame( array( 'approved', 'Nila' ), array( $answer['state'], $answer['answers_to'] ) );
		self::assertStringNotContainsString( '<script', get_comment( $answer['id'] )->comment_content ?? '' );

		$messages = self::get( ReaderMessages::class );
		self::assertSame( 2, $messages->count_new( $reader->ID ) );
		$items = $messages->read( $reader );
		self::assertSame( array( 'Mira Sen has answered you', 'Your comment is on the website' ), array_column( $items, 'title' ) );
		self::assertStringContainsString( "#comment-{$answer['id']}", $items[0]['url'] );
		self::assertSame( 0, $messages->count_new( $reader->ID ) );
	}

	public function test_moderators_get_one_message_in_an_hour(): void {
		$article = $this->publish();
		$this->write_comment( $article );
		$this->write_comment( $article );
		$this->open_session( $this->moderator );
		$titles = array_column( $this->run_action( 'platform.list_notifications' )['items'], 'title' );
		self::assertSame( array( 'Comments of readers wait' ), $titles );
	}

	public function test_an_editor_of_another_section_sees_nothing(): void {
		$id     = $this->write_comment( $this->publish() );
		$editor = $this->create_person( 'community_moderator' );
		self::get( RoleAssignmentRepository::class )->save( $editor, array( new RoleAssignment( 'community_moderator', ScopeType::Section, array( $this->section_id + 1000 ) ) ) );
		$this->open_session( $editor );
		self::assertSame( array(), $this->list_ids( 'waiting' ) );
		self::assertSame( 'not_found', $this->run_refused( 'comments.approve_comment', array( 'comment_id' => $id ) )->error_code );
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'comments.list_comments' )->error_code );
	}

	public function test_words_are_changed_and_the_old_ones_stay_in_the_log(): void {
		$id = $this->write_comment( $this->publish(), array( 'comment_content' => 'Call 555 0100' ) );
		$this->open_session( $this->moderator );
		$this->run_action(
			'comments.edit_comment',
			array(
				'comment_id' => $id,
				'text'       => "Call them. It's \\ fine",
			)
		);
		self::assertSame( "Call them. It's \\ fine", get_comment( $id )->comment_content ?? '' );
		$entries = array_values( array_filter( self::read_rows( 'audit_log_entries' ), static fn( array $row ): bool => 'comments.edit_comment' === $row['action'] ) );
		self::assertStringContainsString( '555 0100', (string) wp_json_encode( $entries ) );
	}

	public function test_the_rules_are_those_of_wordpress(): void {
		$before = CommentRules::read();
		$this->open_session( $this->create_person( 'owner' ) );
		$this->run_action(
			'comments.update_comment_rules',
			array(
				'closes_after_days' => 14,
				'blocked_words'     => "casino\npoker",
				'needs_account'     => true,
			) + $before
		);
		self::assertSame( array( '1', '14', "casino\npoker", '1' ), array_map( strval( ... ), array( get_option( 'close_comments_for_old_posts' ), get_option( 'close_comments_days_old' ), get_option( 'disallowed_keys' ), get_option( 'comment_registration' ) ) ) );
		CommentRules::save( $before );
		self::assertSame( $before, CommentRules::read() );
	}
}
