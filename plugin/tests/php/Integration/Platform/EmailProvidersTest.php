<?php
/**
 * Tests of services that send emails.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\EmailStatus;
use Pressylo\Platform\Mail\EmailSuppressionRepository;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Platform\Mail\WebsiteEmails;
use Pressylo\Tests\Integration\IntegrationTestCase;
use WP_REST_Request;

// phpcs:disable WordPress.PHP.DiscouragedPHPFunctions -- The services want emails and files in this form.

/**
 * Each one is asked in its own words. The services themselves are played here.
 */
final class EmailProvidersTest extends IntegrationTestCase {

	private const KEYS = array(
		'brevo'      => array( 'api_key' => 'brevo-key' ),
		'postmark'   => array( 'server_token' => 'postmark-key' ),
		'resend'     => array(
			'api_key'        => 'resend-key',
			'signing_secret' => 'whsec_c2VjcmV0IG9mIHRoZSB0ZXN0',
		),
		'sendgrid'   => array( 'api_key' => 'sendgrid-key' ),
		'mailgun'    => array(
			'api_key'     => 'mailgun-key',
			'domain'      => 'mail.example.org',
			'signing_key' => 'mailgun-signing',
		),
		'amazon_ses' => array(
			'region'            => 'eu-west-1',
			'access_key_id'     => 'AKIAEXAMPLE',
			'secret_access_key' => 'amazon-key',
		),
	);

	/**
	 * All requests.
	 *
	 * @var list<array{url: string, headers: array<string, string>, body: string}>
	 */
	private array $asked = array();

	/**
	 * Answers that differ from the usual ones, by a part of the address.
	 *
	 * @var array<string, array{0: int, 1: array<string, mixed>}|\WP_Error>
	 */
	private array $answers = array();

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
		$this->open_session( wp_get_current_user(), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
		update_option( 'pressylo_email_settings', array( 'from_address' => 'paper@example.org' ) );
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		delete_option( 'pressylo_email_settings' );
		parent::tearDown();
	}

	/**
	 * Answers like the services.
	 *
	 * @param mixed                $unused  Nothing.
	 * @param array<string, mixed> $request The request.
	 * @param string               $url     Its address.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function answer( mixed $unused, array $request, string $url ): array|\WP_Error {
		$this->asked[] = array(
			'url'     => $url,
			'headers' => $request['headers'],
			'body'    => (string) $request['body'],
		);
		$found         = array( 200, array() );
		foreach ( $this->answers + array(
			'/v3/scopes'    => array( 200, array( 'scopes' => array( 'mail.send' ) ) ),
			'/v3/mail/send' => array( 202, array() ),
			'/sendMail'     => array( 202, array() ),
			'/token'        => array(
				200,
				array(
					'access_token'  => 'key-' . count( $this->asked ),
					'refresh_token' => 'more',
					'expires_in'    => 3600,
				),
			),
		) as $part => $answer ) {
			if ( str_contains( $url, $part ) ) {
				$found = $answer;
				break;
			}
		}
		return $found instanceof \WP_Error ? $found : array(
			'headers'  => array(),
			'body'     => (string) wp_json_encode( $found[1] ),
			'response' => array(
				'code'    => $found[0],
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Connects a service.
	 *
	 * @param string $key Its key.
	 * @return array<string, mixed>
	 */
	private function connect( string $key ): array {
		$keys = array();
		foreach ( self::KEYS[ $key ] ?? array(
			'client_id'     => 'our-app',
			'client_secret' => 'app-secret',
		) as $name => $value ) {
			$keys[] = array(
				'name'  => $name,
				'value' => $value,
			);
		}
		return $this->run_action(
			'platform.connect_email_provider',
			array(
				'provider' => $key,
				'keys'     => $keys,
			)
		);
	}

	/**
	 * Connects a service, tests it and gives it a role.
	 *
	 * @param string $key  Its key.
	 * @param string $role The role.
	 */
	private function activate( string $key, string $role ): void {
		$this->connect( $key );
		$this->run_action( 'platform.send_test_email', array( 'provider' => $key ) );
		$this->run_action(
			'platform.activate_email_provider',
			array(
				'role'     => $role,
				'provider' => $key,
			)
		);
	}

	/**
	 * What people see about a service.
	 *
	 * @param string $key Its key.
	 * @return array<string, mixed>
	 */
	private function describe( string $key ): array {
		return array_column( $this->run_action( 'platform.list_email_providers' )['providers'], null, 'key' )[ $key ];
	}

	/**
	 * An email to a reader.
	 */
	private function queue(): void {
		self::get( Mailer::class )->queue( new EmailMessage( 'reader@example.org', 'sample', 'en_US', 'Night', array( 'The bridge is open again.' ) ) );
		$this->run_jobs();
	}

	/**
	 * A message of a service.
	 *
	 * @param string                $key     The service.
	 * @param array<string, mixed>|list<array<string, mixed>> $message The message.
	 * @param array<string, string> $headers Its headers.
	 */
	private function report( string $key, array $message, array $headers = array() ): int {
		$request = new WP_REST_Request( 'POST', substr( (string) strstr( $this->describe( $key )['event_url'], '/pressylo/v1/' ), 0 ) );
		$request->set_body( (string) wp_json_encode( $message ) );
		foreach ( $headers as $name => $value ) {
			$request->set_header( $name, $value );
		}
		return rest_do_request( $request )->get_status();
	}

	public function test_every_service_with_a_key_sends(): void {
		$proofs = array(
			'brevo'      => array( 'api.brevo.com/v3/smtp/email', 'api-key', 'brevo-key' ),
			'postmark'   => array( 'api.postmarkapp.com/email', 'X-Postmark-Server-Token', 'postmark-key' ),
			'resend'     => array( 'api.resend.com/emails', 'Authorization', 'Bearer resend-key' ),
			'sendgrid'   => array( 'api.sendgrid.com/v3/mail/send', 'Authorization', 'Bearer sendgrid-key' ),
			'mailgun'    => array( 'api.mailgun.net/v3/mail.example.org/messages', 'Authorization', 'Basic ' . base64_encode( 'api:mailgun-key' ) ),
			'amazon_ses' => array( 'email.eu-west-1.amazonaws.com/v2/email/outbound-emails', 'Authorization', '/eu-west-1/ses/aws4_request, SignedHeaders=content-type;host;x-amz-date, Signature=' ),
		);
		foreach ( $proofs as $key => list( $address, $header, $value ) ) {
			$this->connect( $key );
			self::assertFalse( $this->describe( $key )['is_tested'] );
			$wanted = array(
				'role'     => 'main',
				'provider' => $key,
			);
			self::assertSame( 'email_not_tested', $this->run_refused( 'platform.activate_email_provider', $wanted )->error_code );
			$this->run_action( 'platform.send_test_email', array( 'provider' => $key ) );
			$last = $this->asked[ count( $this->asked ) - 1 ];
			self::assertStringContainsString( $address, $last['url'] );
			self::assertStringContainsString( $value, $last['headers'][ $header ] );
			$body = json_decode( $last['body'], true );
			$text = 'amazon_ses' === $key ? (string) base64_decode( $body['Content']['Raw']['Data'], true ) : $last['body'];
			self::assertStringContainsString( 'paper@example.org', $text, $key );
			self::assertStringContainsString( wp_get_current_user()->user_email, $text, $key );
			$this->run_action( 'platform.activate_email_provider', $wanted );
			self::assertSame( $key, $this->run_action( 'platform.list_email_providers' )['main'] );
		}
		self::assertCount( 0, $this->emails );
		$rows = (string) wp_json_encode( self::read_rows( 'connected_accounts' ) ) . wp_json_encode( $this->run_action( 'platform.list_email_providers' ) );
		foreach ( array( 'brevo-key', 'postmark-key', 'amazon-key', 'mailgun-signing' ) as $secret ) {
			self::assertStringNotContainsString( $secret, $rows );
		}
	}

	public function test_a_wrong_key_is_not_saved(): void {
		$this->answers = array( '/v3/account' => array( 401, array( 'message' => 'Key not found' ) ) );
		$error         = $this->run_refused(
			'platform.connect_email_provider',
			array(
				'provider' => 'brevo',
				'keys'     => array(
					array(
						'name'  => 'api_key',
						'value' => 'wrong',
					),
				),
			)
		);
		self::assertStringContainsString( 'Key not found', $error->details['field_errors']['keys'] );
		self::assertFalse( $this->describe( 'brevo' )['is_connected'] );
	}

	public function test_the_reserve_only_stands_in_when_nothing_was_sent(): void {
		$this->activate( 'brevo', 'main' );
		$this->activate( 'postmark', 'reserve' );
		$this->asked   = array();
		$this->answers = array( 'api.brevo.com' => array( 402, array( 'message' => 'No credits' ) ) );
		$this->queue();
		self::assertStringContainsString( 'postmarkapp', $this->asked[1]['url'] );
		self::assertSame( 'sent', array_column( self::read_rows( 'email_log_entries' ), 'status' )[2] );
		self::assertTrue( $this->describe( 'brevo' )['is_working'] );

		$this->asked   = array();
		$this->answers = array( 'api.brevo.com' => new \WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' ) );
		$this->queue();
		self::assertCount( 1, $this->asked );
		self::assertSame( 'failed', array_column( self::read_rows( 'email_log_entries' ), 'status' )[3] );

		$this->answers = array( 'api.brevo.com' => array( 401, array( 'message' => 'Key not found' ) ) );
		$this->queue();
		self::assertSame( 'sent', array_column( self::read_rows( 'email_log_entries' ), 'status' )[4] );
		self::assertFalse( $this->describe( 'brevo' )['is_working'] );
		$this->run_action( 'platform.disconnect_email_provider', array( 'provider' => 'brevo' ) );
		$list = $this->run_action( 'platform.list_email_providers' );
		self::assertSame( array( '', 'postmark' ), array( $list['main'], $list['reserve'] ) );
	}

	public function test_newsletters_have_a_way_of_their_own(): void {
		$this->activate( 'postmark', 'newsletter' );
		$this->asked = array();
		self::assertSame(
			array( EmailStatus::Sent ),
			self::get( Mailer::class )->send_newsletter(
				array(
					array(
						'address' => 'reader@example.org',
						'html'    => '<p>News</p>',
						'text'    => 'News',
						'headers' => array( 'List-Unsubscribe' => '<https://example.org/leave>' ),
					),
				),
				'Today'
			)
		);
		$body = json_decode( $this->asked[0]['body'], true );
		self::assertSame( array( 'broadcast', 'List-Unsubscribe' ), array( $body['MessageStream'], $body['Headers'][0]['Name'] ) );
		$this->queue();
		self::assertCount( 1, $this->asked );
		self::assertCount( 1, $this->emails );
	}

	public function test_a_mailbox_is_connected_by_signing_in(): void {
		foreach ( array(
			'google_workspace' => 'gmail.googleapis.com',
			'microsoft_365'    => 'graph.microsoft.com',
		) as $key => $host ) {
			$url = $this->connect( $key )['sign_in_url'];
			parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
			self::assertSame( array( 'our-app', 'S256' ), array( $query['client_id'], $query['code_challenge_method'] ) );
			self::assertFalse( $this->describe( $key )['is_connected'] );
			$answer = array(
				'state' => $query['state'],
				'code'  => 'their-code',
			);
			self::assertSame( 'invalid_input', $this->run_refused( 'platform.finish_email_sign_in', array( 'state' => 'other' ) + $answer )->error_code );
			$this->run_action( 'platform.finish_email_sign_in', $answer );
			self::assertSame( 'invalid_input', $this->run_refused( 'platform.finish_email_sign_in', $answer )->error_code );
			$this->run_action( 'platform.send_test_email', array( 'provider' => $key ) );
			$last = $this->asked[ count( $this->asked ) - 1 ];
			self::assertStringContainsString( $host, $last['url'] );
			self::assertStringStartsWith( 'Bearer key-', $last['headers']['Authorization'] );
		}
	}

	public function test_returned_emails_and_complaints_stop_an_address(): void {
		$this->activate( 'brevo', 'main' );
		$this->queue();
		$bounce = array(
			'event' => 'hard_bounce',
			'email' => 'reader@example.org',
		);
		self::assertSame( 200, $this->report( 'brevo', $bounce ) );
		self::assertSame( 'bounced', array_column( self::read_rows( 'email_log_entries' ), 'status' )[1] );
		$this->queue();
		self::assertSame( 'suppressed', array_column( self::read_rows( 'email_log_entries' ), 'status' )[2] );
		$request = new WP_REST_Request( 'POST', '/pressylo/v1/public/email-events/brevo/' . str_repeat( 'a', 40 ) );
		$request->set_body( (string) wp_json_encode( $bounce ) );
		self::assertSame( 403, rest_do_request( $request )->get_status() );
	}

	public function test_a_message_without_the_right_signature_is_refused(): void {
		$this->connect( 'resend' );
		$message = array(
			'type' => 'email.complained',
			'data' => array( 'to' => array( 'angry@example.org' ) ),
		);
		$headers = array(
			'svix-id'        => 'msg_1',
			'svix-timestamp' => (string) time(),
			'svix-signature' => 'v1,wrong',
		);
		self::assertSame( 403, $this->report( 'resend', $message, $headers ) );
		$headers['svix-signature'] = 'v1,old v1,' . base64_encode( hash_hmac( 'sha256', "msg_1.{$headers['svix-timestamp']}." . wp_json_encode( $message ), 'secret of the test', true ) );
		self::assertSame( 200, $this->report( 'resend', $message, $headers ) );

		$this->connect( 'mailgun' );
		$message = array(
			'signature'  => array(
				'timestamp' => (string) time(),
				'token'     => 'once',
				'signature' => 'wrong',
			),
			'event-data' => array(
				'event'     => 'failed',
				'severity'  => 'permanent',
				'recipient' => 'gone@example.org',
			),
		);
		self::assertSame( 403, $this->report( 'mailgun', $message ) );
		$message['signature']['signature'] = hash_hmac( 'sha256', $message['signature']['timestamp'] . 'once', 'mailgun-signing' );
		self::assertSame( 200, $this->report( 'mailgun', $message ) );
		$list = self::get( EmailSuppressionRepository::class );
		self::assertTrue( $list->is_blocked( 'angry@example.org' ) );
		self::assertTrue( $list->is_blocked( 'gone@example.org' ) );
	}

	public function test_emails_of_other_plugins_use_it_only_when_wanted(): void {
		$this->activate( 'resend', 'main' );
		$this->asked = array();
		$file        = (string) wp_tempnam( 'bill.txt' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A file for this test.
		file_put_contents( $file, 'Paid.' );
		remove_all_filters( 'pre_wp_mail' );
		$prepare = static fn( mixed $result ): mixed => self::get( WebsiteEmails::class )->prepare( $result );
		add_filter( 'pre_wp_mail', $prepare );
		$send    = static fn(): bool => wp_mail( 'buyer@example.org', 'Your bill', 'Thank you.', array( 'Reply-To: shop@example.org', 'Cc: office@example.org' ), array( $file ) );
		$send();
		self::assertCount( 0, $this->asked );
		update_option(
			'pressylo_email_settings',
			array(
				'from_address'      => 'paper@example.org',
				'is_for_all_emails' => true,
			)
		);
		self::assertTrue( $send() );
		remove_filter( 'pre_wp_mail', $prepare );
		self::get( WebsiteEmails::class )->prepare( true );
		wp_delete_file( $file );
		$body = json_decode( $this->asked[0]['body'], true );
		self::assertSame( array( array( 'buyer@example.org' ), array( 'office@example.org' ), 'shop@example.org', 'Thank you.', base64_encode( 'Paid.' ) ), array( $body['to'], $body['cc'], $body['reply_to'], trim( $body['text'] ), $body['attachments'][0]['content'] ) );
		self::assertStringContainsString( '<paper@example.org>', $body['from'] );
	}
}
