<?php
/**
 * Rules of every action.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * Permission, input, transaction, audit log, events and repeated requests.
 */
final class ActionRunnerTest extends IntegrationTestCase {

	private const NOTE = array(
		'section_id' => 1,
		'title'      => 'A note',
	);

	public function test_strangers_and_people_without_permission_are_refused(): void {
		self::assertSame( 401, $this->run_refused( 'sample.create_note', self::NOTE )->http_status );
		$this->sign_in( 'editor' );
		$error = $this->run_refused( 'sample.create_note', array( 'wrong' => 1 ) );
		self::assertSame( 'permission_denied', $error->error_code );
		self::assertSame( array(), $error->details, 'Fields are not explained to them.' );
		self::assertSame( 'not_found', $this->run_refused( 'sample.does_not_exist' )->error_code );
		self::assertSame( array(), self::read_rows( 'sample_notes' ) );
	}

	public function test_a_change_its_entry_and_its_event_belong_together(): void {
		$user_id = $this->sign_in();
		$heard   = array();
		$listen  = static function ( array $payload, Actor $actor ) use ( &$heard ): void {
			$heard[] = array( $payload['note_id'], $actor->user_id );
		};
		add_action( 'pressylo_sample_note_created', $listen, 10, 2 );
		$id = $this->run_action( 'sample.create_note', self::NOTE )['id'];
		self::assertSame( array( array( $id, $user_id ) ), $heard );

		$entry = self::read_rows( 'audit_log_entries' )[0];
		self::assertSame( array( 'editorial', (string) $user_id, 'Mira Sen', 'newsroom', 'sample.create_note', 'note', (string) $id, 'A note' ), array( $entry['entry_group'], $entry['actor_id'], $entry['actor_name'], $entry['surface'], $entry['action'], $entry['record_type'], $entry['record_id'], $entry['record_label'] ) );
		self::assertSame( array( null, 'A note' ), json_decode( $entry['changes'], true )['title'] );

		$error = $this->run_refused( 'sample.create_note', array( 'title' => 'fail' ) + self::NOTE );
		remove_action( 'pressylo_sample_note_created', $listen );
		self::assertSame( 'unexpected_error', $error->error_code );
		self::assertStringNotContainsString( 'secret detail', $error->getMessage() );
		self::assertMatchesRegularExpression( '/^[0-9A-F]{4}-[0-9A-F]{4}$/', $error->details['reference'] );
		self::assertCount( 1, self::read_rows( 'sample_notes' ), 'Nothing of the failed one stays.' );
		self::assertCount( 1, self::read_rows( 'audit_log_entries' ) );
		self::assertCount( 1, $heard );
	}

	public function test_wrong_fields_are_named_with_their_place(): void {
		$this->sign_in();
		$fields = $this->run_refused(
			'sample.create_note',
			array(
				'title'   => '',
				'unknown' => 1,
				'links'   => array( array( 'label' => 'ok' ), array( 'label' => 'too long' ) ),
			)
		)->details['field_errors'];
		self::assertSame( array( 'unknown', 'section_id', 'title', 'links.1.label' ), array_keys( $fields ) );
	}

	public function test_a_repeated_request_is_done_once(): void {
		$this->sign_in();
		$first = $this->run_action( 'sample.create_note', self::NOTE, 'key-1' );
		self::assertSame( $first, $this->run_action( 'sample.create_note', self::NOTE, 'key-1' ) );
		self::assertCount( 1, self::read_rows( 'sample_notes' ) );
		self::assertStringNotContainsString( (string) $first['id'] . '}', self::read_rows( 'idempotency_keys' )[0]['result_encrypted'] );
		$this->expectExceptionMessage( 'This request was already sent with other data.' );
		$this->run_action( 'sample.create_note', array( 'title' => 'Other' ) + self::NOTE, 'key-1' );
	}

	public function test_an_older_version_does_not_replace_a_newer_one(): void {
		$this->sign_in();
		$id     = $this->run_action( 'sample.create_note', self::NOTE )['id'];
		$change = array(
			'id'           => $id,
			'title'        => 'First',
			'lock_version' => 1,
		);
		$this->run_action( 'sample.update_note', $change );
		$error = $this->run_refused( 'sample.update_note', array( 'title' => 'Second' ) + $change );
		self::assertSame( 'edit_conflict', $error->error_code );
		self::assertSame( 2, $error->details['current_version'] );
		self::assertSame( 'First', $error->details['current']->title );
		self::assertSame( 'not_found', $this->run_refused( 'sample.update_note', array( 'id' => 999999 ) + $change )->error_code );
	}

	public function test_dangerous_actions_need_a_person_and_a_second_look(): void {
		$user_id = $this->sign_in();
		self::assertSame( 'step_up_required', $this->run_refused( 'sample.delete_notes' )->error_code );
		self::assertSame( 'interactive_only', $this->run_refused( 'sample.delete_notes', array(), Actor::for_user( $user_id, Surface::Api ) )->error_code );
	}

	public function test_visitors_have_a_limit(): void {
		for ( $call = 1; $call <= 3; $call++ ) {
			self::assertSame( 'Hello', $this->run_action( 'sample.say_hello' )['text'] );
		}
		$error = $this->run_refused( 'sample.say_hello' );
		self::assertSame( 429, $error->http_status );
		self::assertGreaterThan( 0, $error->details['retry_after'] );
	}

	public function test_a_broken_action_does_not_stop_the_others(): void {
		$actions = \Pressylo\Core\Plugin::get_registries()->actions;
		self::assertArrayHasKey( 'sample.create_note', $actions->get_all() );
		self::assertStringContainsString( 'needs a group in the audit log', implode( ' ', $actions->get_problems() ) );
		self::assertCount( 1, $actions->get_problems(), implode( ' ', $actions->get_problems() ) );
		self::assertFalse( self::get( ActionRunner::class )->is_running() );
	}

	public function test_abilities_have_the_same_names_and_checks(): void {
		$abilities = array_filter( array_keys( wp_get_abilities() ), static fn( string $name ): bool => str_starts_with( $name, 'pressylo/' ) );
		self::assertContains( 'pressylo/create-note', $abilities );
		self::assertNotContains( 'pressylo/delete-notes', $abilities, 'Only for people.' );
		self::assertNotContains( 'pressylo/update-settings', $abilities );

		$ability = wp_get_ability( 'pressylo/create-note' );
		self::assertNotNull( $ability );
		self::assertFalse( $ability->get_meta()['show_in_rest'] );
		self::assertInstanceOf( \WP_Error::class, $ability->execute( self::NOTE ) );
		$this->sign_in();
		self::assertIsInt( $ability->execute( self::NOTE )['id'] );
		self::assertSame( 'mcp', self::read_rows( 'audit_log_entries' )[0]['surface'] );
	}
}
