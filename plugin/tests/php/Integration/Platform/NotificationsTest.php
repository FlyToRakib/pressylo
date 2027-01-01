<?php
/**
 * Tests of notifications.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use DateTimeImmutable;
use DateTimeZone;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Accounts\AccountMailer;
use Pressylo\Platform\Auth\KnownDevices;
use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Http\ServicePause;
use Pressylo\Platform\Notifications\DeliverySchedule;
use Pressylo\Platform\Notifications\DoneWork;
use Pressylo\Platform\Notifications\NotificationDeliverer;
use Pressylo\Platform\Push\PushMessageEncryptor;
use Pressylo\Tests\Integration\IntegrationTestCase;
use WP_User;

/**
 * Everybody hears what they must know: once, at the right time, and nobody else.
 */
final class NotificationsTest extends IntegrationTestCase {

	/**
	 * Requests to a push service.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $pushed = array();

	/**
	 * What the push service answers.
	 *
	 * @var int
	 */
	private int $push_status = 201;

	/**
	 * Who gets messages.
	 *
	 * @var WP_User
	 */
	private WP_User $user;

	protected function setUp(): void {
		parent::setUp();
		$this->user = $this->create_person( 'newsroom_admin' );
		$this->open_session( $this->user );
		self::get( ServicePause::class )->report_success( 'push-wordpress.org' );
		add_filter( 'pre_http_request', array( $this, 'answer_push' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer_push' ) );
		parent::tearDown();
	}

	/**
	 * Stands in for the push service.
	 */
	public function answer_push( mixed $unused, array $request, string $url ): array {
		$this->pushed[] = array( 'url' => $url ) + $request;
		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => $this->push_status,
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	private function add_device(): void {
		$this->run_action(
			'platform.add_staff_device',
			array(
				'endpoint' => 'https://wordpress.org/push/one',
				'key'      => Base64Url::encode( PushMessageEncryptor::read_point( PushMessageEncryptor::create_key() ) ),
				'secret'   => Base64Url::encode( random_bytes( 16 ) ),
			)
		);
	}

	private function report_problem(): void {
		Events::send(
			'service_needs_help',
			array(
				'check'   => 'sample.check',
				'label'   => 'Disk',
				'problem' => 'The disk is full.',
			),
			Actor::for_system()
		);
	}

	/**
	 * The message for this person. Others get their own.
	 */
	private function read_own_row(): array {
		$rows = array_filter( self::read_rows( 'notifications' ), fn( array $row ): bool => (int) $row['user_id'] === $this->user->ID );
		self::assertCount( 1, $rows );
		return reset( $rows );
	}

	private function deliver(): void {
		self::get( NotificationDeliverer::class )->deliver_due( static fn(): bool => false );
	}

	public function test_security_goes_everywhere_at_once_also_about_my_own_action(): void {
		$this->add_device();
		Events::send(
			'account_security_changed',
			array(
				'user_id' => $this->user->ID,
				'change'  => 'password_changed',
			),
			Actor::for_user( $this->user->ID, \Pressylo\Platform\Access\Surface::Newsroom )
		);
		$this->run_jobs();
		$this->run_jobs();
		self::assertSame( array( $this->user->user_email ), array_column( $this->emails, 'to' ) );
		self::assertSame( 'Your password was changed', $this->emails[0]['subject'] );
		self::assertCount( 1, $this->pushed );
		self::assertSame( 'aes128gcm', $this->pushed[0]['headers']['Content-Encoding'] );
		self::assertStringNotContainsString( 'password', $this->pushed[0]['body'] );
		self::assertSame( 'Your password was changed', $this->run_action( 'platform.list_notifications' )['items'][0]['title'] );
		self::assertStringContainsString(
			'cannot be switched off',
			(string) wp_json_encode(
				$this->run_refused(
					'platform.update_notification_preferences',
					array(
						'choices' => array(
							array(
								'type'    => 'accounts.security_changed',
								'channel' => 'email',
								'is_on'   => false,
							),
						),
					)
				)->details
			)
		);
	}

	public function test_the_same_event_makes_one_message_and_email_waits(): void {
		$this->report_problem();
		$this->report_problem();
		$items = $this->run_action( 'platform.list_notifications' )['items'];
		self::assertSame( array( 'Problem: Disk' ), array_column( $items, 'title' ) );
		self::assertSame( 1, ( (array) $this->run_action( 'platform.get_updates' )['counters'] )['notifications'] );
		$this->deliver();
		$this->run_jobs();
		self::assertCount( 0, $this->emails );
		$row = $this->read_own_row();
		self::assertGreaterThan( time() + 14 * 60, (int) $row['email_after'] );
		// Who has read it gets no email.
		self::assertSame( 0, $this->run_action( 'platform.mark_notifications_read', array( 'ids' => $items[0]['ids'] ) )['unread_count'] );
		self::assertNull( $this->read_own_row()['email_after'] );
	}

	public function test_only_those_who_may_know_hear_it(): void {
		$reporter = $this->create_person( 'reporter' );
		$this->report_problem();
		$ids = array_map( intval( ... ), array_column( self::read_rows( 'notifications' ), 'user_id' ) );
		self::assertContains( $this->user->ID, $ids );
		self::assertNotContains( $reporter->ID, $ids );
	}

	public function test_a_person_can_switch_it_off(): void {
		$answer = $this->run_action(
			'platform.update_notification_preferences',
			array(
				'choices'  => array(
					array(
						'type'    => 'platform.service_needs_help',
						'channel' => 'email',
						'is_on'   => false,
					),
				),
				'schedule' => array(
					'quiet_from'   => 20,
					'quiet_to'     => 6,
					'days_off'     => array( 5 ),
					'has_summary'  => true,
					'summary_hour' => 9,
				),
			)
		);
		self::assertSame( 20, $answer['schedule']['quiet_from'] );
		self::assertSame( array( 5 ), $answer['schedule']['days_off'] );
		self::assertSame( 87, strlen( $answer['push_key'] ) );
		$this->report_problem();
		self::assertNull( $this->read_own_row()['email_after'] );
	}

	public function test_a_device_ends_with_its_session(): void {
		$this->add_device();
		self::assertCount( 1, self::read_rows( 'push_subscriptions' ) );
		self::assertStringNotContainsString( 'secret', self::read_rows( 'push_subscriptions' )[0]['keys_encrypted'] );
		$this->run_action( 'accounts.end_own_session', array( 'session' => 'current' ) );
		Events::send( 'role_changed', array( 'user_id' => $this->user->ID ), Actor::for_system() );
		$this->deliver();
		self::assertCount( 0, $this->pushed );
		self::assertCount( 0, self::read_rows( 'push_subscriptions' ) );
	}

	public function test_a_session_begins_again_after_a_confirmation(): void {
		self::assertLessThanOrEqual( HOUR_IN_SECONDS, $this->run_action( 'platform.get_updates' )['session_seconds'] );
		$this->change_session( array( 'confirmed_at' => 0 ) );
		self::assertSame( 'step_up_required', $this->run_refused( 'accounts.extend_own_session' )->error_code );
		$this->change_session( array( 'confirmed_at' => time() ) );
		$this->run_action( 'accounts.extend_own_session' );
		self::assertGreaterThan( 11 * HOUR_IN_SECONDS, $this->run_action( 'platform.get_updates' )['session_seconds'] );
	}

	public function test_a_device_that_is_gone_is_forgotten(): void {
		$this->add_device();
		$this->push_status = 410;
		Events::send( 'role_changed', array( 'user_id' => $this->user->ID ), Actor::for_system() );
		$this->deliver();
		self::assertCount( 1, $this->pushed );
		self::assertCount( 0, self::read_rows( 'push_subscriptions' ) );
	}

	public function test_a_new_browser_is_told_but_not_the_first(): void {
		$_COOKIE['pressylo_device'] = str_repeat( 'a', 32 );
		KnownDevices::remember( $this->user->ID );
		KnownDevices::remember( $this->user->ID );
		self::assertCount( 0, self::read_rows( 'notifications' ) );
		$_COOKIE['pressylo_device'] = str_repeat( 'b', 32 );
		$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36 Edg/140.0';
		KnownDevices::remember( $this->user->ID );
		unset( $_COOKIE['pressylo_device'], $_SERVER['HTTP_USER_AGENT'] );
		self::assertStringContainsString( 'Edge on Windows', $this->run_action( 'platform.list_notifications' )['items'][0]['text'] );
	}

	public function test_words_can_be_changed(): void {
		$key = array(
			'type'     => 'accounts.role_changed',
			'channel'  => 'email',
			'language' => 'en_US',
		);
		$this->run_action(
			'platform.update_message_template',
			$key + array(
				'subject' => 'Hello {recipient_name}',
				'body'    => '<b>New role</b>',
			)
		);
		Events::send( 'role_changed', array( 'user_id' => $this->user->ID ), Actor::for_system() );
		$this->deliver();
		$this->run_jobs();
		self::assertSame( 'Hello Mira Sen', $this->emails[0]['subject'] );
		self::assertStringContainsString( 'New role', $this->emails[0]['message'] );
		self::assertFalse( $this->run_action( 'platform.update_message_template', $key )['is_changed'] );
		self::assertStringContainsString( '<html', $this->run_action( 'platform.preview_message_template', $key + array( 'subject' => 'Look' ) )['page'] );
	}

	public function test_words_of_an_invitation_can_be_changed_but_not_those_of_the_code(): void {
		$this->sign_in();
		$key   = array(
			'type'     => 'account_invitation',
			'channel'  => 'email',
			'language' => get_locale(),
		);
		$types = array_column( $this->run_action( 'platform.list_message_templates', array( 'language' => get_locale() ) )['items'], 'type' );
		self::assertContains( 'account_invitation', $types );
		self::assertNotContains( 'sign_in_code', $types );
		$this->run_action(
			'platform.update_message_template',
			$key + array(
				'subject' => 'Welcome to {publication_name}',
				'body'    => "Hello {username}.\n\nChoose a password.",
			)
		);
		$samples = self::get( AccountMailer::class )->get_samples( $this->user );
		self::assertSame( array( "Hello {$this->user->user_login}.", 'Choose a password.' ), $samples['account_invitation']['message']->lines );
		self::assertStringStartsWith( 'Welcome to ', $samples['account_invitation']['message']->subject );
		self::assertSame( 'invalid_input', $this->run_refused( 'platform.update_message_template', $key + array( 'subject' => 'Only a title' ) )->error_code );
		$this->run_action( 'platform.update_message_template', $key );
		self::assertSame( 'not_found', $this->run_refused( 'platform.update_message_template', array( 'channel' => 'app' ) + $key )->error_code );
	}

	public function test_quiet_hours_and_days_off(): void {
		$zone  = new DateTimeZone( 'Asia/Dhaka' );
		$write = static fn( int $time ): string => ( new DateTimeImmutable( "@$time" ) )->setTimezone( $zone )->format( 'D H:i' );
		$plain = new DeliverySchedule( 22, 7, array(), false, 8 );
		// 1 January 2026 is a Thursday.
		self::assertSame( 'Thu 12:00', $write( $plain->find_push_time( new DateTimeImmutable( '2026-01-01 12:00', $zone ) ) ) );
		self::assertSame( 'Fri 07:00', $write( $plain->find_push_time( new DateTimeImmutable( '2026-01-01 23:30', $zone ) ) ) );
		self::assertSame( 'Thu 07:00', $write( $plain->find_push_time( new DateTimeImmutable( '2026-01-01 03:00', $zone ) ) ) );
		self::assertSame( 'Thu 12:15', $write( $plain->find_email_time( new DateTimeImmutable( '2026-01-01 12:00', $zone ) ) ) );
		$summary = new DeliverySchedule( 22, 7, array( 5 ), true, 8 );
		self::assertSame( 'Sat 08:00', $write( $summary->find_email_time( new DateTimeImmutable( '2026-01-01 12:00', $zone ) ) ) );
		self::assertSame( 'Thu 08:00', $write( $summary->find_email_time( new DateTimeImmutable( '2026-01-01 05:00', $zone ) ) ) );
		$off = new DeliverySchedule( 22, 7, array( 5 ), false, 8 );
		self::assertSame( 'Sat 07:00', $write( $off->find_push_time( new DateTimeImmutable( '2026-01-02 10:00', $zone ) ) ) );
	}
	public function test_work_that_one_has_done_is_done_for_all(): void {
		$comment_id = (int) wp_insert_comment(
			array(
				'comment_post_ID'  => wp_insert_post(
					array(
						'post_title'  => 'New bridge opens',
						'post_status' => 'publish',
					)
				),
				'comment_content'  => 'Well done.',
				'comment_approved' => '0',
			)
		);
		Events::send(
			'comment_received',
			array(
				'comment_id' => $comment_id,
				'article_id' => 0,
			),
			Actor::for_system()
		);
		$count = fn(): int => count( array_filter( self::read_rows( 'notifications' ), fn( array $row ): bool => (int) $row['user_id'] === $this->user->ID && null === $row['read_at'] && null === $row['closed_at'] ) );
		self::get( DoneWork::class )->close();
		self::assertSame( 1, $count() );
		wp_set_comment_status( $comment_id, 'approve' );
		self::get( DoneWork::class )->close();
		self::assertSame( 0, $count() );
	}

	public function test_all_kinds_can_be_shown_by_role(): void {
		$answer = $this->run_action( 'platform.list_notification_types' );
		$types  = array_column( $answer['types'], null, 'type' );
		self::assertTrue( $types['accounts.security_changed']['is_required'] );
		self::assertNotContains( 'reporter', $types['comments.comments_wait']['roles'] );
		self::assertContains( 'reporter', array_column( $answer['roles'], 'key' ) );
	}
}
