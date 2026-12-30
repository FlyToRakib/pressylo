<?php
/**
 * Tests of polls.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Polls\Polls;
use Pressylo\Platform\Access\VisitorAddress;
use Pressylo\Platform\Limits\RateLimiter;

/**
 * One vote for each visitor, and honest numbers.
 */
final class PollsTest extends NewsroomTestCase {

	private function create( bool $is_published = true ): array {
		$poll = $this->run_action(
			'polls.create_poll',
			array(
				'question' => 'Tea or coffee?',
				'answers'  => array( 'Tea', 'Coffee', 'Tea' ),
			)
		);
		self::assertSame( array( 'Tea', 'Coffee' ), array_column( $poll['options'], 'text' ) );
		return $is_published ? $this->run_action(
			'polls.publish_poll',
			array(
				'poll_id' => $poll['id'],
				'version' => $poll['version'],
			)
		) : $poll;
	}

	/**
	 * Votes with a browser.
	 *
	 * @param array<string, mixed> $poll    The poll.
	 * @param int                  $number  Which answer.
	 * @param string               $browser What the browser calls itself.
	 * @return array{int, mixed}
	 */
	private function vote( array $poll, int $number, string $browser ): array {
		$_SERVER['HTTP_USER_AGENT'] = $browser;
		$answer                     = $this->post(
			'polls/vote-in-poll',
			array(
				'poll_id'   => $poll['id'],
				'option_id' => $poll['options'][ $number ]['id'],
			)
		);
		unset( $_SERVER['HTTP_USER_AGENT'] );
		return $answer;
	}

	public function test_everybody_votes_once(): void {
		$this->sign_in();
		$draft          = $this->create( false );
		list( $status ) = $this->vote( $draft, 0, 'One' );
		self::assertSame( 409, $status );

		$this->sign_in();
		$poll = $this->create();
		$this->vote( $poll, 0, 'One' );
		$this->vote( $poll, 1, 'One' );
		$this->vote( $poll, 0, 'Two' );
		list( $status, $result ) = $this->vote( $poll, 1, 'Three' );
		self::assertSame( 200, $status );
		self::assertSame( 3, $result['vote_count'] );
		self::assertSame( array( 67, 33 ), array_column( $result['options'], 'percent' ) );
	}

	public function test_one_connection_cannot_vote_all_day(): void {
		$this->sign_in();
		$poll = $this->create();
		for ( $number = 1; $number <= 50; $number++ ) {
			self::get( RateLimiter::class )->count( "poll:{$poll['id']}:" . RateLimiter::get_connection( VisitorAddress::read() ), 50, DAY_IN_SECONDS );
		}
		list( $status ) = $this->vote( $poll, 0, 'One more' );
		self::assertSame( 429, $status );
	}

	public function test_nobody_changes_the_question_after_a_vote(): void {
		$this->sign_in();
		$person = wp_get_current_user();
		$poll   = $this->create();
		$this->vote( $poll, 0, 'One' );
		$this->open_session( $person );
		$input = array(
			'poll_id'  => $poll['id'],
			'version'  => $poll['version'],
			'question' => 'Do you hate tea?',
			'answers'  => array( 'Tea', 'Coffee' ),
		);
		self::assertSame( 'poll_has_votes', $this->run_refused( 'polls.update_poll', $input )->error_code );
		$changed = $this->run_action(
			'polls.update_poll',
			array(
				'question' => 'Tea or coffee?',
				'ends_at'  => gmdate( 'Y-m-d\TH:i:s\Z', time() - 60 ),
			) + $input
		);
		self::assertFalse( $changed['is_open'] );
		list( $status ) = $this->vote( $poll, 0, 'Two' );
		self::assertSame( 409, $status );
	}

	public function test_a_page_shows_the_newest_open_one(): void {
		$this->sign_in();
		$poll = $this->create();
		ob_start();
		do_action( 'pressylo_poll' );
		$html = (string) ob_get_clean();
		self::assertStringContainsString( "data-poll=\"{$poll['id']}\"", $html );
		self::assertStringContainsString( 'not representative', $html );
		self::assertNull( self::get( Polls::class )->find_public( $this->create( false )['id'] ) );
	}
}
