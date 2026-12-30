<?php
/**
 * Tests of push messages for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Platform\Crypto\Base64Url;
use Pressylo\Platform\Push\PushMessageEncryptor;

/**
 * Who gets a message, how often, and what never leaves the website.
 */
final class WebPushTest extends NewsroomTestCase {

	private const SERVICE = 'https://fcm.googleapis.com/fcm/send/';

	/**
	 * Devices that got something, by the last part of their address.
	 *
	 * @var list<string>
	 */
	private array $reached = array();

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
		// The same hour of the day, whenever this runs.
		$this->set_quiet_time( false );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		delete_option( 'pressylo_web_push_settings' );
		parent::tearDown();
	}

	/**
	 * Answers like a push service. A device called "gone" does not exist.
	 *
	 * @param mixed                $unused  Nothing.
	 * @param array<string, mixed> $request The request.
	 * @param string               $url     Its address.
	 * @return array<string, mixed>
	 */
	public function answer( mixed $unused, array $request, string $url ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- WordPress decides their order.
		$name            = basename( $url );
		$this->reached[] = $name;
		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => 'gone' === $name ? 410 : 201,
				'message' => '',
			),
			'cookies'  => array(),
		);
	}

	private function set_quiet_time( bool $is_quiet, int $most_a_day = 5 ): void {
		$hour = (int) wp_date( 'G' );
		update_option(
			'pressylo_web_push_settings',
			array(
				'quiet_from' => $hour,
				'quiet_to'   => $is_quiet ? ( $hour + 2 ) % 24 : $hour,
				'most_a_day' => $most_a_day,
			)
		);
	}

	/**
	 * A browser that wants messages.
	 *
	 * @param string               $name  Last part of its address.
	 * @param array<string, mixed> $input Its choice.
	 */
	private function connect( string $name, array $input ): int {
		$person         = wp_get_current_user();
		list( $status ) = $this->post(
			'web-push/subscribe-to-push',
			$input + array(
				'endpoint'       => self::SERVICE . $name,
				'key'            => Base64Url::encode( PushMessageEncryptor::read_point( PushMessageEncryptor::create_key() ) ),
				'secret'         => Base64Url::encode( random_bytes( 16 ) ),
				'wants_breaking' => false,
				'topics'         => array(),
			)
		);
		$this->open_session( $person );
		return $status;
	}

	private static function follow( int $section_id ): array {
		return array(
			array(
				'type' => 'section',
				'id'   => $section_id,
			),
		);
	}

	public function test_an_article_reaches_each_device_once(): void {
		self::assertSame( 200, $this->connect( 'follower', array( 'topics' => self::follow( $this->section_id ) ) ) );
		$this->connect(
			'both',
			array(
				'topics'         => self::follow( $this->section_id ),
				'wants_breaking' => true,
			)
		);
		$this->connect( 'breaking', array( 'wants_breaking' => true ) );
		$this->connect( 'gone', array( 'topics' => self::follow( $this->section_id ) ) );
		self::assertCount( 4, self::read_rows( 'push_subscriptions' ) );

		$this->publish( array( 'is_breaking' => true ) );
		$this->run_jobs();
		sort( $this->reached );
		self::assertSame( array( 'both', 'breaking', 'follower', 'gone' ), $this->reached );
		self::assertCount( 3, self::read_rows( 'push_subscriptions' ) );
		$messages = array_column( $this->run_action( 'web_push.list_push_messages' )['items'], 'sent_count', 'audience' );
		ksort( $messages );
		self::assertSame(
			array(
				'breaking'  => 2,
				'followers' => 1,
			),
			$messages
		);
	}

	public function test_nothing_is_sent_at_night_or_too_often(): void {
		$this->set_quiet_time( false, 1 );
		$this->connect( 'follower', array( 'topics' => self::follow( $this->section_id ) ) );
		$this->publish();
		$this->run_jobs();
		$this->publish();
		$this->run_jobs();
		self::assertSame( array( 'follower' ), $this->reached );

		$this->set_quiet_time( true, 5 );
		$this->publish();
		$this->run_jobs();
		self::assertSame( array( 'follower' ), $this->reached );
		$words = array(
			'audience' => 'everyone',
			'title'    => 'Hello',
			'text'     => 'Our new front page is here.',
		);
		self::assertSame( 'quiet_time', $this->run_refused( 'web_push.send_push_message', $words )->error_code );
	}

	public function test_a_withdrawn_or_silent_article_is_not_sent(): void {
		$this->connect( 'follower', array( 'topics' => self::follow( $this->section_id ) ) );
		$this->publish( array( 'push_mode' => 'off' ) );
		$article = $this->publish();
		wp_update_post(
			array(
				'ID'          => $article,
				'post_status' => 'draft',
			)
		);
		$this->run_jobs();
		self::assertSame( array(), $this->reached );
		self::assertSame( 'stopped', self::read_rows( 'push_messages' )[0]['status'] );
	}

	public function test_only_services_of_browsers_and_own_pages(): void {
		self::assertSame( 422, $this->connect( 'x', array( 'endpoint' => 'https://example.com/push/x' ) ) );
		$words = array(
			'audience' => 'everyone',
			'title'    => 'Hello',
			'text'     => 'Look here.',
			'url'      => 'https://example.com/',
		);
		self::assertArrayHasKey( 'url', $this->run_refused( 'web_push.send_push_message', $words )->details['field_errors'] ?? array() );
		$this->connect( 'reader', array( 'wants_breaking' => true ) );
		$this->run_action( 'web_push.send_push_message', array( 'url' => '' ) + $words );
		$this->run_jobs();
		self::assertSame( array( 'reader' ), $this->reached );
		$this->post( 'web-push/unsubscribe-from-push', array( 'endpoint' => self::SERVICE . 'reader' ) );
		self::assertCount( 0, self::read_rows( 'push_subscriptions' ) );
	}
}
