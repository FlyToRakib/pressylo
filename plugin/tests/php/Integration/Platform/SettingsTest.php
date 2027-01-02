<?php
/**
 * Settings, secrets, modules and health.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Auth\AccessTokenRepository;
use Pressylo\Platform\Auth\TokenPurpose;
use Pressylo\Platform\Crypto\EncryptionException;
use Pressylo\Platform\Crypto\EncryptionKey;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Crypto\RenewEncryptionJob;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Health\ServerHealth;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Mail\EmailSuppressionRepository;
use Pressylo\Platform\Settings\SettingsRepository;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * What the owner decides.
 */
final class SettingsTest extends IntegrationTestCase {

	public function test_settings_are_checked_and_secrets_never_leave(): void {
		$this->sign_in();
		self::assertSame( 'Hello', $this->run_action( 'platform.get_settings', array( 'section' => 'sample' ) )['values']->greeting );
		$answer = $this->run_action(
			'platform.update_settings',
			array(
				'section' => 'sample',
				'values'  => array(
					'is_loud' => true,
					'api_key' => 'sk-very-secret',
				),
			)
		);
		self::assertTrue( $answer['values']->is_loud );
		self::assertSame( array( 'api_key' ), $answer['set_secrets'] );
		self::assertStringNotContainsString( 'very-secret', (string) wp_json_encode( array( $answer, get_option( 'pressylo_sample_settings' ), self::read_rows( 'audit_log_entries' ) ) ) );
		self::assertSame( 'sk-very-secret', self::get( SettingsRepository::class )->get_secret( 'sample', 'api_key' ) );
		self::assertSame( 'invalid_input', $this->run_refused( 'platform.update_settings', array( 'section' => 'sample', 'values' => array( 'greeting' => str_repeat( 'x', 30 ) ) ) )->error_code ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		self::assertSame( 'not_found', $this->run_refused( 'platform.get_settings', array( 'section' => 'unknown' ) )->error_code );
		self::assertArrayNotHasKey( 'pressylo_sample_settings', wp_load_alloptions( true ), 'Not loaded on each page.' );
	}

	public function test_a_value_is_bound_to_its_place_and_its_key(): void {
		$encryptor = self::get( Encryptor::class );
		$encrypted = $encryptor->encrypt( 'Quelle: ক', 'tips' );
		self::assertMatchesRegularExpression( '/^p1\.[0-9a-f]{8}\.[\w-]+$/', $encrypted );
		self::assertSame( 'Quelle: ক', $encryptor->decrypt( $encrypted, 'tips' ) );
		self::assertNotSame( $encrypted, $encryptor->encrypt( 'Quelle: ক', 'tips' ) );
		foreach ( array( array( $encrypted, 'other' ), array( substr( $encrypted, 0, -4 ) . 'AAAA', 'tips' ), array( 'plain', 'tips' ) ) as list( $value, $purpose ) ) {
			try {
				$encryptor->decrypt( $value, $purpose );
				self::fail( $value );
			} catch ( EncryptionException $error ) {
				self::assertStringNotContainsString( 'Quelle', $error->getMessage() );
			}
		}
	}

	public function test_a_changed_key_is_noticed_and_never_replaced(): void {
		self::get( Encryptor::class )->encrypt( 'x', 'y' );
		$key = get_option( 'pressylo_encryption_key' );
		foreach ( array( bin2hex( random_bytes( 32 ) ), 'broken' ) as $wrong ) {
			update_option( 'pressylo_encryption_key', $wrong );
			self::assertNotSame( '', ( new EncryptionKey() )->find_problem() );
			try {
				( new EncryptionKey() )->get();
				self::fail( 'A wrong key was used.' );
			} catch ( EncryptionException ) {
				self::assertSame( $wrong, get_option( 'pressylo_encryption_key' ) );
			}
		}
		update_option( 'pressylo_encryption_key', $key );
		self::assertSame( '', ( new EncryptionKey() )->find_problem() );
	}

	public function test_a_key_is_replaced_and_nothing_is_lost(): void {
		$this->sign_in();
		$this->open_session( wp_get_current_user(), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
		$key         = self::get( EncryptionKey::class );
		$encryptor   = self::get( Encryptor::class );
		$suppression = self::get( EmailSuppressionRepository::class );
		$suppression->add( 'gone@example.com', EmailSuppressionRepository::BOUNCE );
		$token = self::get( AccessTokenRepository::class )->create( TokenPurpose::EmailChange, 'user', get_current_user_id(), array( 'email' => 'mira@example.com' ) );
		$this->run_action( 'platform.update_settings', array( 'section' => 'sample', 'values' => array( 'api_key' => 'sk-very-secret' ) ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		$old_name = $key->get_name();

		self::assertTrue( $this->run_action( 'platform.replace_encryption_key', array() )['is_being_replaced'] );
		self::assertNotSame( $old_name, $key->get_name() );
		self::assertSame( array( $old_name ), $key->get_old_names() );
		self::assertSame( 'key_is_being_replaced', $this->run_refused( 'platform.replace_encryption_key', array() )->error_code );
		self::assertSame( 'sk-very-secret', self::get( SettingsRepository::class )->get_secret( 'sample', 'api_key' ), 'The old key still opens it.' );

		self::get( JobRunner::class )->run_due( 20 );
		self::assertFalse( $key->is_being_replaced() );
		$stored = (string) wp_json_encode( array( get_option( 'pressylo_sample_settings' ), get_option( 'pressylo_fingerprint_key' ), self::read_rows( 'access_tokens' ) ) );
		self::assertStringNotContainsString( "p1.{$old_name}.", $stored );
		self::assertStringContainsString( 'p1.' . $key->get_name() . '.', $stored );

		// A day later the old key goes.
		update_option( 'pressylo_encryption_key_renewed', array( 'name' => $key->get_name(), 'at' => time() - 2 * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		self::get( JobRunner::class )->add_once( RenewEncryptionJob::KEY );
		self::get( JobRunner::class )->run_due( 20 );
		self::assertSame( array(), $key->get_old_names() );
		$fresh = new Encryptor( new EncryptionKey() );
		self::assertSame( $encryptor->hash_for_search( 'a', 'b' ), $fresh->hash_for_search( 'a', 'b' ), 'Links in old emails still work.' );
		self::assertSame( 'sk-very-secret', self::get( SettingsRepository::class )->get_secret( 'sample', 'api_key' ) );
		self::assertTrue( $suppression->is_blocked( 'gone@example.com' ) );
		self::assertNotNull( self::get( AccessTokenRepository::class )->find( TokenPurpose::EmailChange, $token ) );
	}

	public function test_a_damaged_value_does_not_stop_a_new_key(): void {
		$this->sign_in();
		$this->open_session( wp_get_current_user(), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
		$tokens   = self::get( AccessTokenRepository::class );
		$create   = static fn( string $email ): string => $tokens->create( TokenPurpose::EmailChange, 'user', get_current_user_id(), array( 'email' => $email ) );
		$database = self::get( Database::class );
		$create( 'first@example.com' );
		$database->execute( "UPDATE %i SET details_encrypted = CONCAT( details_encrypted, 'AAAA' )", array( $database->get_table( 'access_tokens' ) ) );
		$create( 'second@example.com' );
		$key  = self::get( EncryptionKey::class );
		$name = $key->get_name();
		$this->run_action( 'platform.replace_encryption_key', array() );
		self::get( JobRunner::class )->run_due( 20 );
		$values = array_column( self::read_rows( 'access_tokens' ), 'details_encrypted' );
		self::assertCount( 1, array_filter( $values, static fn( string $value ): bool => str_starts_with( $value, 'p1.' . $key->get_name() ) ) );
		self::assertSame( array( $name ), $key->get_old_names(), 'The damaged value still needs it.' );
		self::assertTrue( $key->is_being_replaced() );
		$key->delete_old();
	}

	public function test_modules_are_switched_with_what_they_need(): void {
		$this->sign_in();
		$set = fn( string $module, bool $is_enabled ): array => $this->run_action(
			'platform.set_module_state',
			array(
				'module'     => $module,
				'is_enabled' => $is_enabled,
			)
		);
		self::assertSame( 409, $this->run_refused( 'platform.set_module_state', array( 'module' => 'platform', 'is_enabled' => false ) )->http_status ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		self::assertNotContains( 'sample_upper', self::get( Database::class )->list_tables() );
		$set( 'sample_upper', true );
		self::assertContains( 'sample_upper', self::get( Database::class )->list_tables(), 'Its tables are made now.' );
		self::assertSame( 409, $this->run_refused( 'platform.set_module_state', array( 'module' => 'sample', 'is_enabled' => false ) )->http_status, 'The upper one needs it.' ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		$set( 'sample_upper', false );
		self::assertContains( 'sample_upper', self::get( Database::class )->list_tables(), 'Its data stays.' );
		self::assertCount( 2, self::read_rows( 'audit_log_entries' ) );
	}

	public function test_a_broken_module_does_not_stop_the_site(): void {
		$problems = self::get( ModuleRegistry::class )->get_problems();
		self::assertSame( 'extension_api', $problems['sample_old'] );
		self::assertStringContainsString( 'I do not work.', $problems['sample_broken'] );
		self::assertSame( 1, did_action( 'pressylo_loaded' ) );
	}

	public function test_health_names_problems(): void {
		$this->sign_in();
		update_option( 'pressylo_last_job_runs', array( 'minute' => time() - DAY_IN_SECONDS ) );
		$checks = array_column( $this->run_action( 'platform.get_health' )['checks'], 'problems', 'key' );
		self::assertSame( array(), $checks['platform.database'] );
		self::assertSame( array(), $checks['platform.encryption_key'] );
		self::assertCount( 1, $checks['platform.jobs'] );
		self::assertCount( 1, $checks['platform.encryption_key_place'] );
	}
	public function test_old_programs_are_named(): void {
		self::assertSame( '', ServerHealth::check_version( 'PHP', '8.3', '2027-12-31' ) );
		self::assertStringContainsString( 'PHP 8.3', ServerHealth::check_version( 'PHP', '8.3', '2028-01-01' ) );
		self::assertStringContainsString( 'MySQL 5.7', ServerHealth::check_version( 'MySQL', '5.7', '2026-01-01' ) );
		self::assertSame( '', ServerHealth::check_version( 'MariaDB', '12.1', '2026-01-01' ), 'We do not know it, so we say nothing.' );
		self::assertSame( '', ServerHealth::check_version( 'MySQL', '', '2026-01-01' ) );
	}

	public function test_language_and_time_are_checked_and_saved(): void {
		$this->sign_in();
		$before = $this->run_action( 'platform.get_regional_settings' );
		self::assertContains( 'Asia/Dhaka', $before['time_zones'] );
		self::assertArrayHasKey( 'time_zone', $this->run_refused( 'platform.update_regional_settings', array( 'time_zone' => 'Moon/Crater' ) )->details['field_errors'] );
		$after = $this->run_action(
			'platform.update_regional_settings',
			array(
				'time_zone'         => 'Asia/Dhaka',
				'date_format'       => 'Y-m-d',
				'first_day_of_week' => 6,
			)
		);
		self::assertSame( array( 'Asia/Dhaka', 'Y-m-d', 6 ), array( wp_timezone_string(), get_option( 'date_format' ), $after['first_day_of_week'] ) );
		self::assertSame( $before['language'], $after['language'] );
		foreach ( array(
			'timezone_string' => '',
			'date_format'     => $before['date_format'],
			'start_of_week'   => $before['first_day_of_week'],
		) as $option => $value ) {
			update_option( $option, $value );
		}
	}

	public function test_bangla_is_always_offered_and_only_saved_when_it_is_installed(): void {
		$this->sign_in();
		if ( in_array( 'bn_BD', get_available_languages(), true ) ) {
			self::markTestSkipped( 'WordPress has Bangla already.' );
		}
		self::assertContains( 'bn_BD', $this->run_action( 'platform.get_regional_settings' )['languages'] );
		$before = get_option( 'WPLANG' );
		$asked  = array();
		$block  = static function ( mixed $answer, array $options, string $url ) use ( &$asked ): array {
			$asked[] = (string) wp_parse_url( $url, PHP_URL_HOST );
			// Without an answer WordPress would also print a warning.
			return array(
				'headers'  => array(),
				'body'     => '',
				'response' => array(
					'code'    => 503,
					'message' => '',
				),
				'cookies'  => array(),
			);
		};
		delete_site_transient( 'available_translations' );
		add_filter( 'pre_http_request', $block, 10, 3 );
		try {
			self::assertArrayHasKey( 'language', $this->run_refused( 'platform.update_regional_settings', array( 'language' => 'bn_BD' ) )->details['field_errors'] );
			self::assertSame( array( 'api.wordpress.org' ), array_values( array_unique( $asked ) ) );
			$asked   = array();
			$account = array( 'display_name' => wp_get_current_user()->display_name );
			self::assertArrayHasKey( 'locale', $this->run_refused( 'accounts.update_own_account', $account + array( 'locale' => 'bn_BD' ) )->details['field_errors'] );
			self::assertNotSame( array(), $asked );
			$asked = array();
			self::assertArrayHasKey( 'locale', $this->run_refused( 'accounts.update_own_account', $account + array( 'locale' => 'fr_FR' ) )->details['field_errors'] );
			self::assertSame( array(), $asked, 'Only our own languages are fetched.' );
		} finally {
			remove_filter( 'pre_http_request', $block );
		}
		self::assertSame( $before, get_option( 'WPLANG' ) );
		self::assertSame( '', wp_get_current_user()->locale );
	}

	public function test_a_new_language_counts_at_once_and_stands_in_the_audit_log(): void {
		$this->sign_in();
		$before = $this->run_action( 'platform.get_regional_settings' )['language'];
		$add    = static fn( array $languages ): array => array( ...$languages, 'bn_BD' );
		add_filter( 'get_available_languages', $add );
		try {
			self::assertSame( 'bn_BD', $this->run_action( 'platform.update_regional_settings', array( 'language' => 'bn_BD' ) )['language'] );
			self::assertStringContainsString( 'bn_BD', (string) wp_json_encode( self::read_rows( 'audit_log_entries' ) ) );
			self::assertSame( $before, $this->run_action( 'platform.update_regional_settings', array( 'language' => $before ) )['language'] );
		} finally {
			remove_filter( 'get_available_languages', $add );
			update_option( 'WPLANG', 'en_US' === $before ? '' : $before );
			unset( $GLOBALS['locale'] );
		}
	}
}
