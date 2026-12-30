<?php
/**
 * Settings, secrets, modules and health.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Crypto\EncryptionException;
use Pressylo\Platform\Crypto\EncryptionKey;
use Pressylo\Platform\Crypto\Encryptor;
use Pressylo\Platform\Data\Database;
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
		delete_option( 'pressylo_last_job_runs' );
		$checks = array_column( $this->run_action( 'platform.get_health' )['checks'], 'problems', 'key' );
		self::assertSame( array(), $checks['platform.database'] );
		self::assertSame( array(), $checks['platform.encryption_key'] );
		self::assertCount( 1, $checks['platform.jobs'] );
		self::assertCount( 1, $checks['platform.encryption_key_place'] );
	}
}
