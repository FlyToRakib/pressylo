<?php
/**
 * Tests of webhooks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Api\WebhookSender;
use Pressylo\Platform\Data\Database;

/**
 * Other programs are told at once, with a signature, and nothing is lost.
 */
final class WebhooksTest extends NewsroomTestCase {

	private const URL = 'https://example.com/hook';

	/**
	 * What was sent.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $sent = array();

	/**
	 * How the other side answers.
	 *
	 * @var int
	 */
	private int $code = 200;

	protected function setUp(): void {
		parent::setUp();
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		parent::tearDown();
	}

	/**
	 * Answers like the other program.
	 *
	 * @param mixed                $unused  Nothing.
	 * @param array<string, mixed> $request The request.
	 * @param string               $url     Its address.
	 * @return array<string, mixed>
	 */
	public function answer( mixed $unused, array $request, string $url ): array {
		if ( self::URL === $url ) {
			$this->sent[] = $request;
		}
		return array(
			'response' => array(
				'code'    => self::URL === $url ? $this->code : 200,
				'message' => '',
			),
			'headers'  => array(),
			'body'     => '',
			'cookies'  => array(),
		);
	}

	private function create(): array {
		$this->open_session( $this->create_person( 'owner' ), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
		return $this->run_action(
			'api.create_webhook',
			array(
				'name'   => 'Zapier',
				'url'    => self::URL,
				'events' => array( 'article_published' ),
			)
		);
	}

	/**
	 * Lets the waiting messages go, also those that wait for another try.
	 */
	private function send(): void {
		$database = self::get( Database::class );
		$database->execute( "UPDATE %i SET next_try_at = '2020-01-01 00:00:00' WHERE status = 'waiting'", array( $database->get_table( 'webhook_deliveries' ) ) );
		self::get( WebhookSender::class )->send_waiting( static fn(): bool => false );
	}

	/**
	 * Whether a message has a correct signature.
	 *
	 * @param array<string, mixed> $request What was sent.
	 * @param string               $secret  The secret.
	 */
	private static function is_signed( array $request, string $secret ): bool {
		self::assertSame( 1, preg_match( '/^t=(\d+),(.+)$/', $request['headers']['Pressylo-Signature'], $parts ) );
		return in_array( 'v1=' . hash_hmac( 'sha256', "{$parts[1]}.{$request['body']}", $secret ), explode( ',', $parts[2] ), true );
	}

	public function test_a_published_article_is_told(): void {
		$hook = $this->create();
		self::assertStringNotContainsString( $hook['secret'], (string) wp_json_encode( self::read_rows( 'webhooks' ) ) );
		$id = $this->publish();
		self::assertCount( 0, $this->sent, 'Nobody waits for another server.' );
		$this->send();
		self::assertCount( 1, $this->sent );
		self::assertTrue( self::is_signed( $this->sent[0], $hook['secret'] ) );
		$message = json_decode( $this->sent[0]['body'], true );
		self::assertSame( array( 'article_published', $id, 'New bridge opens' ), array( $message['event'], $message['data']['article']['id'], $message['data']['article']['headline'] ) );
		self::assertSame( $message['delivery_id'], $this->sent[0]['headers']['Pressylo-Delivery'] );
		$this->send();
		self::assertCount( 1, $this->sent );
	}

	public function test_a_refused_message_is_tried_again_and_then_somebody_is_told(): void {
		$hook       = $this->create();
		$owner      = wp_get_current_user();
		$this->code = 404;
		$this->publish();
		for ( $try = 0; $try < 10; $try++ ) {
			$this->send();
		}
		self::assertCount( 8, $this->sent );
		self::assertCount( 1, array_unique( array_map( static fn( array $request ): string => $request['headers']['Pressylo-Delivery'], $this->sent ) ) );
		$row = self::read_rows( 'webhook_deliveries' )[0];
		self::assertSame( array( 'failed', '404' ), array( $row['status'], (string) $row['response_code'] ) );
		self::assertContains( 'api.webhook_failed', self::list_messages( $owner ) );

		$this->code = 200;
		$this->open_session( $owner, true );
		$this->run_action( 'api.resend_webhook_delivery', array( 'delivery_id' => (int) $row['id'] ) );
		$this->send();
		self::assertCount( 9, $this->sent );
		self::assertSame( 'done', $this->run_action( 'api.list_webhook_deliveries', array( 'filter' => array( 'webhook_id' => $hook['id'] ) ) )['items'][0]['status'] );
	}

	public function test_a_new_secret_and_the_old_one_for_a_day(): void {
		$hook = $this->create();
		$new  = $this->run_action( 'api.renew_webhook_secret', array( 'webhook_id' => $hook['id'] ) )['secret'];
		self::assertTrue( $this->run_action( 'api.test_webhook', array( 'webhook_id' => $hook['id'] ) )['is_ok'] );
		self::assertTrue( self::is_signed( $this->sent[0], $hook['secret'] ) );
		self::assertTrue( self::is_signed( $this->sent[0], $new ) );
	}

	public function test_only_safe_addresses_and_known_events(): void {
		$this->create();
		$error = $this->run_refused(
			'api.create_webhook',
			array(
				'name'   => 'Bad',
				'url'    => 'http://localhost/hook',
				'events' => array( 'no_such_event' ),
			)
		);
		self::assertSame( array( 'url', 'events' ), array_keys( $error->details['field_errors'] ) );
	}

	public function test_a_paused_webhook_gets_nothing(): void {
		$hook = $this->create();
		$this->run_action(
			'api.update_webhook',
			array(
				'webhook_id' => $hook['id'],
				'version'    => $hook['version'],
				'status'     => 'paused',
			)
		);
		$this->publish();
		self::assertCount( 0, self::read_rows( 'webhook_deliveries' ) );
	}
}
