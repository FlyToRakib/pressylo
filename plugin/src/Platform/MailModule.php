<?php
/**
 * Emails: sending, log and settings.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use PHPMailer\PHPMailer\PHPMailer;
use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\HealthCheck;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\RetentionRule;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Mail\ActivateEmailProvider;
use Pressylo\Platform\Mail\CheckEmailDomain;
use Pressylo\Platform\Mail\ConnectEmailProvider;
use Pressylo\Platform\Mail\DisconnectEmailProvider;
use Pressylo\Platform\Mail\EmailAccounts;
use Pressylo\Platform\Mail\EmailEventRoute;
use Pressylo\Platform\Mail\EmailLogEntryRepository;
use Pressylo\Platform\Mail\EmailSettings;
use Pressylo\Platform\Mail\EmailSuppressionRepository;
use Pressylo\Platform\Mail\FinishEmailSignIn;
use Pressylo\Platform\Mail\ListEmailLogEntries;
use Pressylo\Platform\Mail\ListEmailProviders;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Platform\Mail\MailServer;
use Pressylo\Platform\Mail\PreviewEmail;
use Pressylo\Platform\Mail\ResendEmail;
use Pressylo\Platform\Mail\SendEmailsJob;
use Pressylo\Platform\Mail\SendTestEmail;
use Pressylo\Platform\Mail\WebsiteEmails;
use Pressylo\Platform\Privacy\PersonalData;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All emails of Pressylo go through here.
 */
final class MailModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'mail';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Emails', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration(
				'mail_0001',
				array(
					'email_log_entries'  => EmailLogEntryRepository::get_table_definition(),
					'email_suppressions' => EmailSuppressionRepository::get_table_definition(),
				)
			),
		);
	}

	/**
	 * Connects it with WordPress. Nothing is made before WordPress asks.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action( 'phpmailer_init', static fn( PHPMailer $mailer ) => $container->get( MailServer::class )->connect( $mailer ) );
		add_filter( 'pre_wp_mail', static fn( mixed $result ): mixed => $container->get( WebsiteEmails::class )->prepare( $result ) );
		add_action( 'rest_api_init', static fn() => $container->get( EmailEventRoute::class )->register() );
		PersonalData::register(
			'pressylo-emails',
			static fn(): string => __( 'Emails that were sent', 'pressylo' ),
			static fn( string $email ): array => $container->get( EmailLogEntryRepository::class )->find_personal_data( $email ),
			static fn( int $id ) => $container->get( EmailLogEntryRepository::class )->delete( $id )
		);
		add_action( 'deleted_user', static fn( int $user_id ) => $container->get( EmailLogEntryRepository::class )->forget_user( $user_id ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->settings_sections->add( new SettingsSection( EmailSettings::SECTION, __( 'Email', 'pressylo' ), 'mail', 'manage_settings', EmailSettings::get_schema(), EmailSettings::check( ... ), true ) );
		$registries->background_jobs->add( $container->get( SendEmailsJob::class ) );
		// Also finds emails whose turn has come and those of a stopped server.
		$registries->recurring_tasks->add(
			new RecurringTask(
				'mail.send_due_emails',
				__( 'Send waiting emails', 'pressylo' ),
				'mail',
				'minute',
				static function () use ( $container ): void {
					$container->get( Mailer::class )->send_due( self::stop_after( 15 ) );
				}
			)
		);
		$registries->encrypted_tables->add(
			new EncryptedTable(
				'email_log_entries',
				__( 'Email log', 'pressylo' ),
				'mail',
				array(
					'recipient_encrypted' => EmailLogEntryRepository::PURPOSE,
					'content_encrypted'   => EmailLogEntryRepository::PURPOSE,
				)
			)
		);
		$registries->retention_rules->add(
			new RetentionRule(
				'mail.email_log',
				__( 'Email log', 'pressylo' ),
				'mail',
				90,
				static fn( string $before ): int => $container->get( EmailLogEntryRepository::class )->count_older( $before ),
				static fn( string $before, int $limit ): int => $container->get( EmailLogEntryRepository::class )->delete_older( $before, $limit ),
				7
			)
		);
		$registries->health_checks->add(
			new HealthCheck(
				'mail.sending',
				__( 'Sending emails', 'pressylo' ),
				'mail',
				static function () use ( $container ): array {
					$states   = $container->get( EmailLogEntryRepository::class )->get_last_states( 5 );
					$problems = $container->get( EmailAccounts::class )->find_problems();
					if ( $states && ! in_array( 'sent', $states, true ) ) {
						$problems[] = __( 'The last emails could not be sent. Look at the email log and check the email settings.', 'pressylo' );
					}
					return $problems;
				}
			)
		);
		$registries->actions->add_classes( $container, ListEmailProviders::class, ConnectEmailProvider::class, FinishEmailSignIn::class, ActivateEmailProvider::class, DisconnectEmailProvider::class, SendTestEmail::class, PreviewEmail::class, CheckEmailDomain::class, ListEmailLogEntries::class, ResendEmail::class );
	}

	/**
	 * Tells when a time is over.
	 *
	 * @param int $seconds Most seconds.
	 * @return callable(): bool
	 */
	private static function stop_after( int $seconds ): callable {
		$ends_at = microtime( true ) + $seconds;
		return static fn(): bool => microtime( true ) >= $ends_at;
	}
}
