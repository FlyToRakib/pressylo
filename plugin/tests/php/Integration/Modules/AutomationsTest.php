<?php
/**
 * Tests of automations.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use DateTimeImmutable;
use DateTimeZone;
use Pressylo\Modules\Automations\AutomationRunner;
use Pressylo\Platform\Jobs\WeekPlan;
use WP_User;

/**
 * When this happens, do that.
 */
final class AutomationsTest extends NewsroomTestCase {

	/**
	 * Makes the automations.
	 *
	 * @var WP_User
	 */
	private WP_User $owner;

	protected function setUp(): void {
		parent::setUp();
		$this->owner = $this->create_person( 'owner' );
	}

	protected function tearDown(): void {
		delete_option( 'pressylo_automation_events' );
		parent::tearDown();
	}

	/**
	 * Settings in the form of the action.
	 *
	 * @param array<string, string> $values By name.
	 * @return list<array{name: string, value: string}>
	 */
	private static function pack( array $values ): array {
		return array_map(
			static fn( string $name, string $value ): array => array(
				'name'  => $name,
				'value' => $value,
			),
			array_keys( $values ),
			$values
		);
	}

	/**
	 * Settings of the step that makes an assignment.
	 *
	 * @param string $title Its title.
	 * @return array{title: string, people: string}
	 */
	private function describe_work( string $title ): array {
		return array(
			'title'  => $title,
			'people' => (string) $this->reporter->ID,
		);
	}

	/**
	 * Creates an automation.
	 *
	 * @param array<string, mixed>                  $input Its fields.
	 * @param array<string, array<string, string>> $steps Settings by name of the step.
	 * @return array<string, mixed>
	 */
	private function create( array $input, array $steps ): array {
		$this->open_session( $this->owner );
		$list = array();
		foreach ( $steps as $step => $settings ) {
			$list[] = array(
				'step'     => $step,
				'settings' => self::pack( $settings ),
			);
		}
		return $this->run_action(
			'automations.create_automation',
			$input + array(
				'name'  => 'Try',
				'steps' => $list,
			)
		);
	}

	/**
	 * What automations did.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function list_runs(): array {
		$this->open_session( $this->owner );
		return $this->run_action( 'automations.list_automation_runs' )['items'];
	}

	public function test_an_event_starts_the_steps_once(): void {
		$this->create(
			array(
				'event'      => 'article_published',
				'conditions' => array(
					array(
						'field'  => 'section',
						'values' => array( (string) $this->section_id ),
					),
				),
			),
			array(
				'notify_people'     => array(
					'people' => (string) $this->reporter->ID,
					'title'  => 'Look: {headline}',
				),
				'create_assignment' => $this->describe_work( 'Photos for {headline}' ),
			)
		);
		$id = $this->publish( array( 'headline' => 'A bridge opens' ) );
		$this->run_jobs();
		$this->act( 'articles.unpublish_article', $id );
		$this->act( 'articles.publish_article', $id );
		$this->run_jobs();
		$runs = $this->list_runs();
		self::assertCount( 1, $runs );
		self::assertSame( array( 'done', $id ), array( $runs[0]['status'], $runs[0]['article_id'] ) );
		self::assertSame( array( 'done', 'done' ), array_column( $runs[0]['results'], 'status' ), (string) wp_json_encode( $runs[0]['results'] ) );
		self::assertContains( 'Photos for A bridge opens', array_column( $this->read_rows( 'assignments' ), 'title' ) );
		$this->open_session( $this->reporter );
		self::assertContains( 'Look: A bridge opens', array_column( $this->run_action( 'platform.list_notifications' )['items'], 'title' ) );
	}

	public function test_conditions_leave_others_out(): void {
		$this->create(
			array(
				'event'      => 'article_published',
				'conditions' => array(
					array(
						'field'  => 'is_breaking',
						'values' => array( 'yes' ),
					),
				),
			),
			array( 'create_assignment' => $this->describe_work( 'Never' ) )
		);
		$this->publish();
		$this->run_jobs();
		self::assertSame( array(), $this->list_runs() );
	}

	public function test_what_an_automation_does_starts_no_other_one(): void {
		$this->create( array( 'event' => 'assignment_created' ), array( 'create_assignment' => $this->describe_work( 'Again' ) ) );
		$this->run_action(
			'assignments.create_assignment',
			array(
				'title'       => 'First',
				'assignee_id' => $this->reporter->ID,
			)
		);
		$this->run_jobs();
		$this->run_jobs();
		self::assertCount( 1, $this->list_runs() );
	}

	public function test_it_stops_when_its_maker_loses_the_right(): void {
		$automation = $this->create( array( 'event' => 'article_published' ), array( 'create_assignment' => $this->describe_work( 'Never' ) ) );
		$this->owner->set_role( 'subscriber' );
		$this->publish();
		$this->run_jobs();
		$this->open_session( $this->create_person( 'owner' ) );
		$row = $this->run_action( 'automations.list_automations' )['automations'][0];
		self::assertFalse( $row['is_active'] );
		self::assertNotSame( '', $row['pause_reason'] );
		self::assertSame( $automation['id'], $row['id'] );
	}

	public function test_wrong_input_is_refused(): void {
		$this->open_session( $this->owner );
		$step = array(
			'step'     => 'create_photocard',
			'settings' => self::pack( array( 'size' => 'square' ) ),
		);
		foreach ( array(
			array( 'event' => 'account_locked' ),
			array( 'event' => 'assignment_created' ),
			array(
				'event' => 'article_published',
				'steps' => array(
					array(
						'step'     => 'create_photocard',
						'settings' => self::pack( array( 'size' => 'round' ) ),
					),
				),
			),
		) as $wrong ) {
			self::assertSame(
				'invalid_input',
				$this->run_refused(
					'automations.create_automation',
					$wrong + array(
						'name'  => 'Try',
						'steps' => array( $step ),
					)
				)->error_code
			);
		}
	}

	public function test_a_time_comes_every_day_and_only_once(): void {
		$this->create(
			array(
				'event'    => '',
				'schedule' => array( 'time' => '06:30' ),
			),
			array( 'create_assignment' => $this->describe_work( 'Plan of {date}' ) )
		);
		global $wpdb;
		$wpdb->query( "UPDATE {$wpdb->prefix}pressylo_automations SET next_run_at = '2026-01-01 00:30:00'" ); // phpcs:ignore WordPress.DB -- A test looks at its own table.
		$runner = self::get( AutomationRunner::class );
		$runner->run_minute();
		$runner->run_minute();
		$this->run_jobs();
		$runs = $this->list_runs();
		self::assertCount( 1, $runs );
		self::assertSame( 'done', $runs[0]['status'] );
	}

	public function test_the_next_time_is_right(): void {
		$zone = new DateTimeZone( 'Asia/Dhaka' );
		// A Thursday.
		$now = new DateTimeImmutable( '2026-12-31 08:00', $zone );
		self::assertSame( '2027-01-01 01:00:00', WeekPlan::find_next( array( 'time' => '07:00' ), $now ) );
		self::assertSame( '2026-12-31 03:00:00', WeekPlan::find_next( array( 'time' => '09:00' ), $now ) );
		self::assertSame(
			'2027-01-04 01:00:00',
			WeekPlan::find_next(
				array(
					'time'    => '07:00',
					'days'    => 'once_a_week',
					'weekday' => 1,
				),
				$now
			)
		);
	}

	public function test_an_automation_tells_nothing_about_other_sections(): void {
		$this->owner = $this->open_limited_session( $this->create_other_section(), 'owner' );
		$this->create(
			array( 'event' => 'article_created' ),
			array(
				'notify_people' => array(
					'people' => (string) $this->owner->ID,
					'title'  => 'Look: {headline}',
				),
			)
		);
		$this->open_session( $this->editor );
		$this->write( array( 'headline' => 'A secret plan' ) );
		$this->run_jobs();
		$runs = $this->list_runs();
		self::assertSame( array( 'skipped' ), array_column( $runs, 'status' ) );
		self::assertSame( array( '' ), array_column( $runs, 'headline' ) );
		self::assertNotContains( 'Look: A secret plan', array_column( $this->run_action( 'platform.list_notifications' )['items'], 'title' ) );
	}
}
