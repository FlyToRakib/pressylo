<?php
/**
 * How long data is kept.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Core\Plugin;
use Pressylo\Extension\RetentionRule;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Retention\DataRetention;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * A shorter time waits for a week.
 */
final class DataRetentionTest extends IntegrationTestCase {

	/**
	 * Time of the security entries.
	 */
	private static function get_rule(): RetentionRule {
		$rule = Plugin::get_registries()->retention_rules->find( 'platform.audit_log_security' );
		self::assertInstanceOf( RetentionRule::class, $rule );
		return $rule;
	}

	/**
	 * Changes the time as the action does.
	 */
	private static function change( int $days ): void {
		self::get( Database::class )->run_transaction( static fn() => self::get( DataRetention::class )->update( self::get_rule(), $days ) );
	}

	public function test_a_longer_time_begins_now_and_a_shorter_one_in_a_week(): void {
		$retention = self::get( DataRetention::class );
		self::assertSame( 365, $retention->get( self::get_rule() )['days'] );
		self::change( 0 );
		self::assertSame( 0, $retention->get( self::get_rule() )['days'], 'For ever.' );
		self::change( 100 );
		$state = $retention->get( self::get_rule() );
		self::assertSame( array( 0, 100 ), array( $state['days'], $state['next_days'] ) );

		$stored = get_option( 'pressylo_retention' );

		$stored['platform.audit_log_security']['starts_at'] = gmdate( 'Y-m-d H:i:s', time() - 1 );
		update_option( 'pressylo_retention', $stored );
		self::assertSame(
			array(
				'days'      => 100,
				'next_days' => null,
				'starts_at' => null,
			),
			$retention->get( self::get_rule() )
		);
	}

	public function test_data_is_deleted_with_the_plugin_only_after_typing_the_name(): void {
		$this->open_session( $this->create_person( 'owner' ), true );
		$this->change_session( array( 'confirmed_at' => 0 ) );
		self::assertFalse( $this->run_action( 'platform.get_data_retention' )['is_data_deleted'] );
		$input = array( 'is_data_deleted' => true );
		self::assertSame( 'step_up_required', $this->run_refused( 'platform.set_uninstall_choice', $input )->error_code );
		$this->change_session( array( 'confirmed_at' => time() ) );
		self::assertArrayHasKey( 'typed_name', $this->run_refused( 'platform.set_uninstall_choice', $input )->details['field_errors'] );
		$input['typed_name'] = pressylo_get_publication()['name'];
		$this->run_action( 'platform.set_uninstall_choice', $input );
		self::assertTrue( $this->run_action( 'platform.get_data_retention' )['is_data_deleted'] );
		$this->run_action( 'platform.set_uninstall_choice', array( 'is_data_deleted' => false ) );
		self::assertFalse( get_option( 'pressylo_core' )['delete_data'] );
	}

	public function test_it_is_shown_and_protected(): void {
		$this->sign_in();
		$answer = $this->run_action(
			'platform.get_data_retention',
			array(
				'preview' => array(
					'key'  => 'platform.audit_log_security',
					'days' => 90,
				),
			)
		);
		self::assertSame( 0, $answer['due_count'] );
		self::assertContains( 'platform.audit_log_security', array_column( $answer['rules'], 'key' ) );
		self::assertSame(
			'step_up_required',
			$this->run_refused(
				'platform.update_data_retention',
				array(
					'key'  => 'platform.audit_log_security',
					'days' => 90,
				)
			)->error_code
		);
	}
}
