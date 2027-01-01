<?php
/**
 * Tests of pitches, assignments and the calendar.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Assignments\AssignmentClock;

/**
 * From the idea to the published article.
 */
final class AssignmentsTest extends NewsroomTestCase {

	private static function point( array $row, array $more = array() ): array {
		return $more + array(
			'assignment_id' => $row['id'],
			'version'       => $row['version'],
		);
	}

	public function test_an_idea_becomes_an_article(): void {
		$this->open_session( $this->reporter );
		$pitch = $this->run_action(
			'assignments.submit_pitch',
			array(
				'title'      => 'Why is the bridge late?',
				'section_id' => $this->section_id,
			)
		);
		self::assertSame( array( 'pitched', array( 'withdraw' ) ), array( $pitch['status'], $pitch['allowed_actions'] ) );
		self::assertSame( 'permission_denied', $this->run_refused( 'assignments.accept_pitch', self::point( $pitch ) )->error_code );

		$this->open_session( $this->editor );
		self::assertSame( array( 'assignments.pitches' => array( $pitch['id'] ) ), $this->read_inbox() );
		$due        = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
		$assignment = $this->run_action( 'assignments.accept_pitch', self::point( $pitch, array( 'due_at' => $due . 'Z' ) ) );
		self::assertSame( 'accepted', $assignment['status'] );
		self::assertSame( array( 'assignments.pitch_decided' ), self::list_messages( $this->reporter ) );
		self::assertSame( array(), self::list_messages( $this->editor ) );
		$article = $this->read( $assignment['article_id'] );
		self::assertSame( array( $this->reporter->ID, 'Why is the bridge late?', $this->section_id, $due ), array( $article['author_id'], $article['headline'], $article['main_section_id'], $article['due_at'] ) );

		$this->act( 'articles.update_article', $article['id'], array( 'content' => '<p>Because of rain.</p>' ) );
		$this->act( 'articles.publish_article', $article['id'] );
		self::assertSame( 'completed', self::read_rows( 'assignments' )[0]['status'] );
	}

	public function test_the_open_work_of_somebody_who_leaves_goes_on(): void {
		$this->open_session( $this->reporter );
		$open   = $this->write();
		$public = $this->publish();
		$this->open_session( $this->editor );
		$this->run_action(
			'assignments.create_assignment',
			array(
				'title'       => 'The new market',
				'section_id'  => $this->section_id,
				'assignee_id' => $this->reporter->ID,
			)
		);
		$colleague = $this->create_person( 'reporter' );
		$this->open_session( $this->create_person( 'owner' ), true );
		$people = array(
			'user_id'     => $this->reporter->ID,
			'new_user_id' => $this->reporter->ID,
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'accounts.hand_over_work', $people )->error_code );
		self::assertSame( array( 'count' => 2 ), $this->run_action( 'accounts.hand_over_work', array( 'new_user_id' => $colleague->ID ) + $people ) );
		self::assertSame( $colleague->ID, (int) get_post_field( 'post_author', $open['id'] ) );
		self::assertNotSame( $colleague->ID, (int) get_post_field( 'post_author', $public ) );
		self::assertSame( $colleague->ID, (int) self::read_rows( 'assignments' )[0]['assignee_id'] );
		self::assertContains( 'accounts.work_handed_over', self::list_messages( $colleague ) );
		$history = $this->run_action(
			'platform.list_record_history',
			array(
				'record_type' => 'user',
				'record_id'   => $this->reporter->ID,
			)
		)['items'];
		self::assertSame( 'accounts.hand_over_work', $history[0]['action'] );
	}

	public function test_a_person_is_asked_and_may_say_no(): void {
		$this->open_session( $this->editor );
		$assignment = $this->run_action(
			'assignments.create_assignment',
			array(
				'title'       => 'Council meeting',
				'assignee_id' => $this->reporter->ID,
				'section_id'  => $this->section_id,
			)
		);
		self::assertSame( array( 'offered', 0 ), array( $assignment['status'], $assignment['article_id'] ) );
		self::assertSame( 'permission_denied', $this->run_refused( 'assignments.accept_assignment', self::point( $assignment ) )->error_code );

		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertSame( 'not_found', $this->run_refused( 'assignments.accept_assignment', self::point( $assignment ) )->error_code );
		self::assertSame( array(), $this->read_inbox() );

		$this->open_session( $this->reporter );
		self::assertSame( array( 'assignments.assignment_given' ), self::list_messages( $this->reporter ) );
		self::assertSame( array( 'assignments.offers' => array( $assignment['id'] ) ), $this->read_inbox() );
		$assignment = $this->run_action( 'assignments.decline_assignment', self::point( $assignment, array( 'reason' => 'I am on holiday.' ) ) );
		self::assertSame( array( 'declined', 'I am on holiday.' ), array( $assignment['status'], $assignment['decision_reason'] ) );
		self::assertSame( array( 'assignments.assignment_answered' ), self::list_messages( $this->editor ) );
		self::assertSame( 'wrong_state', $this->run_refused( 'assignments.accept_assignment', self::point( $assignment ) )->error_code );
	}

	public function test_reporter_and_photographer_answer_each_for_themselves(): void {
		$photographer = $this->create_person( 'photo_editor', '', false );
		$this->open_session( $this->editor );
		$assignment = $this->run_action(
			'assignments.create_assignment',
			array(
				'title'           => 'Storm at the coast',
				'assignee_id'     => $this->reporter->ID,
				'photographer_id' => $photographer->ID,
				'section_id'      => $this->section_id,
			)
		);
		$this->open_session( $photographer );
		self::assertSame( array( 'assignments.offers' => array( $assignment['id'] ) ), $this->read_inbox() );
		$assignment = $this->run_action( 'assignments.accept_assignment', self::point( $assignment ) );
		self::assertSame( array( 'offered', 'accepted', 0, array() ), array( $assignment['status'], $assignment['photographer_answer'], $assignment['article_id'], $assignment['allowed_actions'] ) );
		self::assertSame( array(), $this->read_inbox() );
		self::assertSame( 'wrong_state', $this->run_refused( 'assignments.decline_assignment', self::point( $assignment, array( 'reason' => 'No' ) ) )->error_code );
		self::assertSame( array( 'assignments.assignment_given' ), self::list_messages( $this->reporter ), 'The reporter is still asked.' );

		$this->open_session( $this->reporter );
		$assignment = $this->run_action( 'assignments.accept_assignment', self::point( $assignment ) );
		self::assertSame( array( 'accepted', 'accepted' ), array( $assignment['status'], $assignment['photographer_answer'] ) );
		self::assertGreaterThan( 0, $assignment['article_id'] );

		$other = $this->create_person( 'photo_editor', '', false );
		$this->open_session( $this->editor );
		$assignment = $this->run_action( 'assignments.update_assignment', self::point( $assignment, array( 'photographer_id' => $other->ID ) ) );
		self::assertSame( array( 'accepted', '' ), array( $assignment['status'], $assignment['photographer_answer'] ), 'The reporter goes on.' );
		$this->open_session( $other );
		$assignment = $this->run_action( 'assignments.decline_assignment', self::point( $assignment, array( 'reason' => 'My camera is broken.' ) ) );
		self::assertSame( array( 'accepted', 'declined', 'My camera is broken.' ), array( $assignment['status'], $assignment['photographer_answer'], $assignment['decision_reason'] ) );
	}

	public function test_deadlines_without_an_article_are_told_once(): void {
		$this->open_session( $this->editor );
		foreach ( array( -20, 2 * HOUR_IN_SECONDS - 20 ) as $seconds ) {
			$this->run_action(
				'assignments.create_assignment',
				array(
					'title'       => 'Council meeting',
					'assignee_id' => $this->reporter->ID,
					'section_id'  => $this->section_id,
					'due_at'      => gmdate( 'c', time() + $seconds ),
				)
			);
		}
		self::get( AssignmentClock::class )->run();
		self::get( AssignmentClock::class )->run();
		self::assertEqualsCanonicalizing( array( 'assignments.assignment_given', 'assignments.assignment_given', 'assignments.deadline_missed', 'assignments.deadline_near' ), self::list_messages( $this->reporter ) );
		self::assertSame( array( 'assignments.deadline_missed' ), self::list_messages( $this->editor ) );
	}

	public function test_an_assignment_changes_and_is_cancelled(): void {
		$this->open_session( $this->editor );
		$photographer = $this->create_person( 'photo_editor', '', false );
		$assignment   = $this->run_action(
			'assignments.create_assignment',
			array(
				'title'           => 'Pictures of the harbour',
				'photographer_id' => $photographer->ID,
			)
		);
		$this->open_session( $photographer );
		$assignment = $this->run_action( 'assignments.accept_assignment', self::point( $assignment ) );
		self::assertSame( array( 'accepted', 0 ), array( $assignment['status'], $assignment['article_id'] ), 'Pictures need no text.' );
		$this->open_session( $this->editor );
		$assignment = $this->run_action( 'assignments.update_assignment', self::point( $assignment, array( 'place_name' => 'North harbour' ) ) );
		self::assertSame( array( 'accepted', 'North harbour' ), array( $assignment['status'], $assignment['place_name'] ) );
		$this->run_action( 'assignments.cancel_assignment', self::point( $assignment, array( 'reason' => 'Fog' ) ) );
		self::assertSame( array( 'assignments.assignment_changed' ), self::list_messages( $photographer ), 'The older message is gone.' );
		$list = static fn( string $state ): array => array(
			'filter' => array(
				'kind'  => 'assignment',
				'state' => $state,
			),
		);
		self::assertCount( 0, $this->run_action( 'assignments.list_assignments', $list( 'open' ) )['items'] );
		self::assertCount( 1, $this->run_action( 'assignments.list_assignments', $list( 'closed' ) )['items'] );
	}

	public function test_the_calendar_shows_and_moves(): void {
		$this->open_session( $this->editor );
		$soon    = gmdate( 'c', time() + HOUR_IN_SECONDS );
		$later   = gmdate( 'c', time() + 2 * DAY_IN_SECONDS );
		$planned = $this->write()['id'];
		$this->act( 'articles.schedule_article', $planned, array( 'publish_at' => $soon ) );
		$due   = $this->write( array( 'due_at' => $soon ) )['id'];
		$work  = $this->run_action(
			'assignments.create_assignment',
			array(
				'title'       => 'Council meeting',
				'assignee_id' => $this->reporter->ID,
				'due_at'      => $soon,
			)
		)['id'];
		$span  = array(
			'from'  => gmdate( 'c' ),
			'until' => gmdate( 'c', time() + 7 * DAY_IN_SECONDS ),
		);
		$items = $this->run_action( 'assignments.get_calendar', $span )['items'];
		self::assertEqualsCanonicalizing( array( "publication {$planned}", "deadline {$due}", "assignment {$work}" ), array_map( static fn( array $item ): string => "{$item['kind']} {$item['record_id']}", $items ) );
		foreach ( $items as $item ) {
			self::assertTrue( $item['may_move'], $item['kind'] );
			$this->run_action( 'assignments.move_calendar_item', array( 'moment' => $later ) + array_intersect_key( $item, array_flip( array( 'kind', 'record_id', 'version' ) ) ) );
		}
		$moments = array_unique( array_column( $this->run_action( 'assignments.get_calendar', $span )['items'], 'moment' ) );
		self::assertSame( array( gmdate( 'Y-m-d H:i:s', (int) strtotime( $later ) ) ), array_values( $moments ) );

		$this->open_session( $this->reporter );
		$items = $this->run_action( 'assignments.get_calendar', $span )['items'];
		self::assertSame( array( array( $work ), array( false ) ), array( array_column( $items, 'record_id' ), array_column( $items, 'may_move' ) ), 'Only what belongs to the reporter.' );
	}
}
