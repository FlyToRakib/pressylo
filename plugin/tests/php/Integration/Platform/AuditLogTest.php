<?php
/**
 * The audit log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\AuditLog;
use Pressylo\Platform\Audit\AuditLogReader;
use Pressylo\Platform\Audit\AuditLogRepository;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Platform\Jobs\RecurringJobs;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * What is written, who reads it, and how long it stays.
 */
final class AuditLogTest extends IntegrationTestCase {

	/**
	 * Adds an entry of an earlier day.
	 */
	private function add_old_entry( AuditGroup $group, int $days ): void {
		$database = self::get( Database::class );
		$database->run_transaction( fn() => self::get( AuditLog::class )->add_entries( Actor::for_system(), $group, 'sample.old', array( RecordChange::viewed( 'note', 1, 'Old' ) ) ) );
		$database->execute( 'UPDATE %i SET created_at = %s, address = %s WHERE action = %s ORDER BY id DESC LIMIT 1', array( $database->get_table( AuditLog::TABLE ), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), '192.0.2.7', 'sample.old' ) );
	}

	/**
	 * Actions in the log, oldest first.
	 */
	private static function read_actions(): array {
		return array_column( self::read_rows( 'audit_log_entries' ), 'action' );
	}

	public function test_changes_in_wordpress_are_written_down(): void {
		$user_id = $this->sign_in();
		$post_id = wp_insert_post(
			array(
				'post_title'   => 'New bridge opens',
				'post_content' => 'First text',
				'post_status'  => 'draft',
			)
		);
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => 'Second text',
				'post_status'  => 'publish',
			)
		);
		wp_update_post( array( 'ID' => $post_id ) );
		wp_trash_post( $post_id );
		wp_untrash_post( $post_id );
		wp_delete_post( $post_id, true );
		self::assertSame( array( 'wordpress.create_post', 'wordpress.update_post', 'wordpress.trash_post', 'wordpress.restore_post', 'wordpress.delete_post' ), self::read_actions() );

		$entry = self::read_rows( 'audit_log_entries' )[1];
		self::assertSame( array( 'editorial', (string) $user_id, 'wp_admin', 'New bridge opens' ), array( $entry['entry_group'], $entry['actor_id'], $entry['surface'], $entry['record_label'] ) );
		$changes = json_decode( $entry['changes'], true );
		self::assertSame( array( 'draft', 'publish' ), $changes['status'] );
		self::assertSame( array( null, 'changed' ), $changes['content'] );
		self::assertGreaterThan( 0, (int) $entry['revision_id'] );
	}

	public function test_people_settings_and_sign_ins_are_written_down(): void {
		$user_id = $this->sign_in();
		$user    = get_userdata( $user_id );
		wp_update_user(
			array(
				'ID'         => $user_id,
				'user_email' => 'new.address@example.com',
			)
		);
		$user->set_role( 'editor' );
		do_action( 'wp_login', $user->user_login, get_userdata( $user_id ) );
		wp_set_password( 'x', $user_id );
		$old_name = get_option( 'blogname' );
		update_option( 'blogname', 'The Daily Test' );
		update_option( 'blogname', $old_name );
		update_option( 'some_other_option', wp_rand() );
		self::assertSame( array( 'wordpress.update_user', 'wordpress.change_role', 'wordpress.sign_in', 'wordpress.update_option', 'wordpress.update_option' ), array_values( array_diff( self::read_actions(), array( 'wordpress.change_password' ) ) ) );
		self::assertStringNotContainsString( 'new.address', (string) wp_json_encode( self::read_rows( 'audit_log_entries' ) ) );
		self::assertSame( 'security', self::read_rows( 'audit_log_entries' )[2]['entry_group'] );
	}

	public function test_new_devices_forgotten_passwords_and_comments_are_written_down(): void {
		$user_id    = $this->sign_in();
		$user       = get_userdata( $user_id );
		$comment_id = (int) wp_insert_comment(
			array(
				'comment_post_ID'  => (int) wp_insert_post( array( 'post_title' => 'River' ) ),
				'comment_content'  => 'Thank you.',
				'comment_approved' => '0',
			)
		);
		$before     = count( self::read_actions() );
		wp_set_comment_status( $comment_id, 'approve' );
		do_action( 'after_password_reset', $user, 'x' );
		do_action(
			'pressylo_account_device_added',
			array(
				'user_id' => $user_id,
				'device'  => 'Firefox',
			),
			Actor::for_visitor()
		);
		self::assertSame( array( 'wordpress.decide_comment', 'wordpress.reset_password', 'wordpress.use_new_device' ), array_slice( self::read_actions(), $before ) );
		wp_set_current_user( 0 );
		wp_set_comment_status( $comment_id, 'hold' );
		self::assertCount( $before + 3, self::read_actions(), 'Only what a person decides.' );
	}

	public function test_long_values_are_shortened_and_secrets_are_hidden(): void {
		$change = RecordChange::create( 'note', 1, str_repeat( 'n', 300 ), array( 'secret' => 'old' ), array( 'secret' => 'new', 'text' => str_repeat( 'ক', 500 ), 'updated_at' => 'x' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		self::assertSame( array( '***', '***' ), $change->changes['secret'] );
		self::assertSame( 200, mb_strlen( $change->changes['text'][1] ) );
		self::assertSame( 190, mb_strlen( $change->record_label ) );
		self::assertArrayNotHasKey( 'updated_at', $change->changes );
	}

	public function test_the_log_and_the_history_of_a_record(): void {
		$this->sign_in();
		$id = $this->run_action(
			'sample.create_note',
			array(
				'section_id' => 3,
				'title'      => 'Watched',
			)
		)['id'];
		$this->add_old_entry( AuditGroup::Security, 3 );
		$list = $this->request( 'GET', 'platform/list-audit-log-entries' )->get_data();
		self::assertCount( 2, $list['items'] );
		self::assertSame( 'Create note', $list['items'][1]['action_label'] );
		self::assertCount( 1, $this->request( 'GET', 'platform/list-audit-log-entries', array( 'filter' => array( 'entry_group' => 'security' ) ) )->get_data()['items'] );
		self::assertCount( 1, $this->request( 'GET', 'platform/list-audit-log-entries', array( 'filter' => array( 'from' => wp_date( 'Y-m-d' ) ) ) )->get_data()['items'] );
		self::assertCount( 0, $this->request( 'GET', 'platform/list-audit-log-entries', array( 'filter' => array( 'to' => wp_date( 'Y-m-d', time() - 9 * DAY_IN_SECONDS ) ) ) )->get_data()['items'] );

		$history = $this->request(
			'GET',
			'platform/list-record-history',
			array(
				'record_type' => 'note',
				'record_id'   => $id,
			)
		)->get_data()['items'];
		self::assertSame( array( 'sample.create_note' ), array_column( $history, 'action' ) );
		self::assertArrayNotHasKey( 'address', $history[0] );
		self::assertSame(
			404,
			$this->request(
				'GET',
				'platform/list-record-history',
				array(
					'record_type' => 'unknown',
					'record_id'   => 1,
				)
			)->get_status()
		);
		$this->sign_in( 'editor' );
		self::assertSame( 403, $this->request( 'GET', 'platform/list-audit-log-entries' )->get_status() );
	}

	public function test_old_entries_go_at_night_and_one_line_stays(): void {
		$this->add_old_entry( AuditGroup::Security, 400 );
		$this->add_old_entry( AuditGroup::Security, 300 );
		$this->add_old_entry( AuditGroup::Money, 400 );
		self::get( RecurringJobs::class )->run( 'day' );
		self::get( JobRunner::class )->run_due( 10 );
		$rows = self::read_rows( 'audit_log_entries' );
		self::assertSame( array( 'sample.old', 'sample.old', 'platform.remove_old_data' ), array_column( $rows, 'action' ) );
		self::assertSame( array( null, 1 ), json_decode( $rows[2]['changes'], true )['removed'] );
		self::assertSame( array( '', '', '' ), array_column( $rows, 'address' ), 'Addresses go after 90 days.' );
	}

	public function test_recent_addresses_stay(): void {
		$this->add_old_entry( AuditGroup::Security, 100 );
		$this->add_old_entry( AuditGroup::Security, 80 );
		$last_id = self::get( AuditLogRepository::class )->empty_addresses( 0, gmdate( 'Y-m-d H:i:s', time() - 90 * DAY_IN_SECONDS ), 100 );
		$rows    = self::read_rows( 'audit_log_entries' );
		self::assertSame( array( '', '192.0.2.7' ), array_column( $rows, 'address' ) );
		self::assertSame( (int) $rows[0]['id'], $last_id );
	}
	public function test_one_action_on_many_records_is_one_line(): void {
		$this->sign_in();
		self::get( Database::class )->run_transaction(
			static fn() => self::get( AuditLog::class )->add_entries(
				Actor::for_system(),
				AuditGroup::Security,
				'sample.many',
				array( RecordChange::viewed( 'note', 1, 'One' ), RecordChange::viewed( 'note', 2, 'Two' ), RecordChange::viewed( 'note', 3, 'Three' ) )
			)
		);
		$list = $this->run_action( 'platform.list_audit_log_entries', array( 'filter' => array( 'action' => 'sample.many' ) ) )['items'];
		self::assertSame( array( 3 ), array_column( $list, 'line_count' ) );
		self::assertCount( 3, $this->run_action( 'platform.list_audit_log_entries', array( 'filter' => array( 'request_id' => $list[0]['request_id'] ) ) )['items'] );
		$one = $this->run_action(
			'platform.list_audit_log_entries',
			array(
				'filter' => array(
					'record_type' => 'note',
					'record_id'   => 2,
				),
			)
		)['items'];
		self::assertSame( array( 'Two' ), array_column( $one, 'record_label' ) );
	}

	public function test_the_log_can_be_saved_and_that_is_written_down(): void {
		$this->open_session( $this->create_person( 'newsroom_admin' ), true );
		$this->change_session( array( 'confirmed_at' => 0 ) );
		self::assertSame( 'step_up_required', $this->run_refused( 'platform.export_audit_log' )->error_code );
		$this->change_session( array( 'confirmed_at' => time() ) );
		$this->add_old_entry( AuditGroup::Security, 3 );
		$answer = $this->run_action( 'platform.export_audit_log' );
		self::assertContains( 'sample.old', array_column( $answer['items'], 'action' ) );
		self::assertSame( 0, $answer['next_before_id'] );
		self::assertContains( 'platform.export_audit_log', self::read_actions() );
		self::assertSame( array( 'entry_group' => array() ), self::get( AuditLogReader::class )->limit( array(), Actor::for_user( $this->create_person( 'reporter' )->ID, Surface::Newsroom ) ), 'Who may not open the log gets nothing of it.' );
		$this->open_session( $this->create_person( 'reader' ) );
		$this->run_refused(
			'platform.record_export',
			array(
				'name'       => 'Subscribers',
				'line_count' => 9,
			)
		);
	}
}
