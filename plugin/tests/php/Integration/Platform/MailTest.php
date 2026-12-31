<?php
/**
 * Tests of sending emails.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use PHPMailer\PHPMailer\PHPMailer;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\EmailSettings;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * Nothing gets lost, nothing secret is kept, and no address is written to in vain.
 */
final class MailTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
		delete_option( 'pressylo_email_settings' );
		delete_option( 'pressylo_tested_mail_server' );
	}

	private function create_message( string $recipient = 'reader@example.org', bool $is_requested = false ): EmailMessage {
		return new EmailMessage( $recipient, 'sample', 'en_US', "Night\r\nBcc: other@example.org", array( 'The bridge is open again.' ), 'Read <it>', 'https://example.org/?a=1&b=2', array( 'Place' => 'Dhaka' ), $is_requested );
	}

	/**
	 * Lets the server refuse everything.
	 */
	private function refuse_with( string $reason ): void {
		remove_all_filters( 'pre_wp_mail' );
		add_filter(
			'pre_wp_mail',
			static function () use ( $reason ): bool {
				do_action( 'wp_mail_failed', new \WP_Error( 'wp_mail_failed', $reason ) );
				return false;
			}
		);
	}

	public function test_an_email_waits_and_is_sent_once(): void {
		self::get( Mailer::class )->queue( $this->create_message() );
		self::assertCount( 0, $this->emails );
		$this->run_jobs();
		$this->run_jobs();
		self::assertCount( 1, $this->emails );
		$email = $this->emails[0];
		self::assertSame( 'reader@example.org', $email['to'] );
		self::assertStringNotContainsString( "\n", $email['subject'] );
		self::assertStringContainsString( 'The bridge is open again.', $email['message'] );
		self::assertStringContainsString( 'Read &lt;it&gt;', $email['message'] );
		self::assertStringContainsString( 'Dhaka', $email['message'] );
		$row = self::read_rows( 'email_log_entries' )[0];
		self::assertSame( 'sent', $row['status'] );
		self::assertStringNotContainsString( 'reader@example.org', implode( ' ', $row ) );
		self::assertStringNotContainsString( 'The bridge', implode( ' ', $row ) );
		$entry = $this->run_action( 'platform.list_email_log_entries', array( 'filter' => array( 'recipient' => 'READER@example.org' ) ) )['items'][0];
		self::assertSame( 'reader@example.org', $entry['recipient'] );
		self::assertTrue( $entry['can_be_resent'] );
	}

	public function test_a_failure_is_tried_again_and_a_wrong_address_is_not(): void {
		$this->refuse_with( 'Could not connect' );
		self::get( Mailer::class )->queue( $this->create_message() );
		$this->run_jobs();
		$row = self::read_rows( 'email_log_entries' )[0];
		self::assertSame( array( 'queued', '1' ), array( $row['status'], (string) $row['attempts'] ) );
		self::assertGreaterThan( time() + 30, (int) $row['send_after'] );

		$this->refuse_with( '550 5.1.1 no such user' );
		self::get( Mailer::class )->queue( $this->create_message( 'gone@example.org' ) );
		$this->run_jobs();
		self::assertSame( 'failed', self::read_rows( 'email_log_entries' )[1]['status'] );
		self::assertCount( 1, self::read_rows( 'email_suppressions' ) );

		self::get( Mailer::class )->queue( $this->create_message( 'gone@example.org' ) );
		$this->run_jobs();
		self::assertSame( 'suppressed', self::read_rows( 'email_log_entries' )[2]['status'] );

		// Somebody has repaired it and tries once more.
		$this->run_action( 'platform.resend_email', array( 'id' => (int) self::read_rows( 'email_log_entries' )[2]['id'] ) );
		self::assertCount( 0, self::read_rows( 'email_suppressions' ) );
	}

	public function test_an_email_with_a_secret_is_not_kept(): void {
		self::get( Mailer::class )->send_now( $this->create_message( is_requested: true ) );
		$row = self::read_rows( 'email_log_entries' )[0];
		self::assertSame( array( 'sent', '' ), array( $row['status'], $row['content_encrypted'] ) );
		self::assertSame( 'email_cannot_be_resent', $this->run_refused( 'platform.resend_email', array( 'id' => (int) $row['id'] ) )->error_code );
	}

	public function test_a_test_email_goes_to_the_own_address(): void {
		$user = wp_get_current_user();
		self::assertSame( array( 'recipient' => $user->user_email ), $this->run_action( 'platform.send_test_email' ) );
		self::assertSame( $user->user_email, $this->emails[0]['to'] );
	}

	public function test_only_safe_mail_servers_are_accepted(): void {
		foreach (
			array(
				array( 'smtp_host' => '127.0.0.1' ),
				array(
					'smtp_host'       => 'wordpress.org',
					'smtp_encryption' => 'none',
				),
				array( 'smtp_host' => '10.0.0.4' ),
				array( 'smtp_host' => '' ),
			) as $values
		) {
			$error = $this->run_refused(
				'platform.update_settings',
				array(
					'section' => 'email',
					'values'  => $values + array( 'sending_method' => 'smtp' ),
				)
			);
			self::assertContains( $error->error_code, array( 'invalid_input', 'step_up_required' ), (string) wp_json_encode( $values ) );
		}
	}

	public function test_other_emails_use_our_server_only_when_wanted(): void {
		update_option(
			'pressylo_email_settings',
			array(
				'sending_method'  => 'smtp',
				'smtp_host'       => 'localhost',
				'smtp_encryption' => 'none',
			)
		);
		self::get( EmailSettings::class )->mark_server_as_tested();
		require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
		$mailer = new PHPMailer();
		do_action_ref_array( 'phpmailer_init', array( &$mailer ) );
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own names.
		self::assertSame( 'mail', $mailer->Mailer );
		update_option( 'pressylo_email_settings', array( 'is_for_all_emails' => true ) + (array) get_option( 'pressylo_email_settings' ) );
		do_action_ref_array( 'phpmailer_init', array( &$mailer ) );
		self::assertSame( array( 'smtp', 'localhost' ), array( $mailer->Mailer, $mailer->Host ) );
		// phpcs:enable
	}

	public function test_a_mail_server_is_used_only_after_a_test(): void {
		$server = array(
			'sending_method'  => 'smtp',
			'smtp_host'       => 'localhost',
			'smtp_encryption' => 'none',
		);
		update_option( 'pressylo_email_settings', $server );
		$settings = self::get( EmailSettings::class );
		self::assertFalse( $settings->uses_own_server() );
		self::assertTrue( $this->run_action( 'platform.list_email_providers' )['needs_server_test'] );
		$this->refuse_with( 'Could not connect' );
		self::assertSame( 'email_not_sent', $this->run_refused( 'platform.send_test_email' )->error_code );
		self::assertFalse( $settings->uses_own_server() );

		$settings->try_server( static fn() => self::assertTrue( $settings->uses_own_server() ) );
		self::assertTrue( $settings->uses_own_server() );
		// Other data need another test.
		update_option( 'pressylo_email_settings', array( 'smtp_port' => 2525 ) + $server );
		self::assertFalse( $settings->uses_own_server() );
	}

	public function test_every_email_can_be_seen_before(): void {
		$answer = $this->run_action( 'platform.preview_email' );
		$keys   = array_column( $answer['emails'], 'key' );
		self::assertContains( 'invoice', $keys );
		self::assertContains( 'newsletters.confirm_subscription', $keys );
		foreach ( $keys as $key ) {
			$page = $this->run_action( 'platform.preview_email', array( 'email' => $key ) )['page'];
			self::assertStringContainsString( 'prefers-color-scheme: dark', $page );
		}
		self::assertCount( 0, $this->emails );
		self::assertSame( 404, $this->run_refused( 'platform.preview_email', array( 'email' => 'unknown' ) )->http_status );
	}
}
