<?php
/**
 * Tests of the setup.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Setup\Countries;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * Stopped, repeated and finished.
 */
final class SetupTest extends IntegrationTestCase {

	private const OPTIONS = array( 'timezone_string', 'date_format', 'time_format', 'start_of_week', 'wp_page_for_privacy_policy', 'pressylo_setup', 'pressylo_publication_settings' );

	/**
	 * Settings before the test.
	 *
	 * @var array<string, mixed>
	 */
	private array $before = array();

	protected function setUp(): void {
		parent::setUp();
		foreach ( self::OPTIONS as $name ) {
			$this->before[ $name ] = get_option( $name, null );
		}
		delete_option( 'pressylo_setup' );
		$this->open_session( $this->create_person( 'owner' ) );
	}

	protected function tearDown(): void {
		foreach ( $this->before as $name => $value ) {
			null === $value ? delete_option( $name ) : update_option( $name, $value );
		}
		parent::tearDown();
	}

	private function read_states( array $setup ): array {
		return array_column( $setup['steps'], 'state', 'key' );
	}

	public function test_each_step_is_remembered(): void {
		$setup = $this->run_action( 'platform.get_setup_progress' );
		self::assertSame( array( 'open' ), array_values( array_unique( $this->read_states( $setup ) ) ) );
		self::assertFalse( $setup['is_finished'] );

		$setup = $this->run_action(
			'platform.save_setup_step',
			array(
				'step'      => 'publication',
				'country'   => 'BD',
				'time_zone' => 'Europe/Paris',
			)
		);
		self::assertSame( 'done', $this->read_states( $setup )['publication'] );
		self::assertSame( 'Asia/Dhaka', get_option( 'timezone_string' ), 'Only a zone of the country.' );
		self::assertSame( 'g:i a', get_option( 'time_format' ) );

		$this->run_action( 'platform.save_setup_step', array( 'step' => 'kind', 'kind' => 'magazine' ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		$setup = $this->run_action( 'platform.save_setup_step', array( 'step' => 'kind', 'is_skipped' => true ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		self::assertSame( array( 'done', 'magazine' ), array( $this->read_states( $setup )['kind'], $setup['kind'] ) );
		$setup = $this->run_action( 'platform.save_setup_step', array( 'step' => 'team', 'is_skipped' => true ) ); // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
		self::assertSame( 'skipped', $this->read_states( $setup )['team'] );
	}

	public function test_pages_are_made_once_and_legal_ones_stay_drafts(): void {
		update_option( 'wp_page_for_privacy_policy', 0 );
		delete_option( 'pressylo_publication_settings' );
		$count  = static fn(): int => count(
			get_posts(
				array(
					'post_type'   => 'page',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
				)
			)
		);
		$before = $count();
		$setup  = $this->run_action( 'platform.finish_setup', array( 'has_pages' => true ) );
		self::assertTrue( $setup['is_finished'] );
		self::assertSame( $before + 6, $count() );
		$this->run_action( 'platform.finish_setup', array( 'has_pages' => true ) );
		self::assertSame( $before + 6, $count() );
		self::assertSame( 'draft', get_post_status( (int) get_option( 'wp_page_for_privacy_policy' ) ) );
		self::assertSame( array( 'team', 'contact', 'corrections' ), array_keys( pressylo_get_publication()['pages'] ) );
		foreach ( get_option( 'pressylo_setup' )['page_ids'] as $id ) {
			wp_delete_post( $id, true );
		}
	}

	public function test_drafts_can_be_chosen_as_pages_of_the_publication(): void {
		$id    = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_title'  => 'About the paper',
				'post_status' => 'draft',
			)
		);
		$pages = array_column( $this->run_action( 'platform.list_website_pages' )['pages'], 'title', 'id' );
		self::assertSame( 'About the paper (draft)', $pages[ $id ] );
	}

	public function test_next_steps_read_what_is_there(): void {
		$steps = array_column( $this->run_action( 'platform.get_setup_progress' )['next_steps'], 'is_done', 'key' );
		self::assertFalse( $steps['second_step'] );
		foreach ( array( 'article', 'email', 'people', 'privacy', 'search_console', 'newsletter', 'ads', 'backup' ) as $key ) {
			self::assertArrayHasKey( $key, $steps );
		}
		$this->run_action( 'platform.close_next_steps' );
		self::assertTrue( $this->run_action( 'platform.get_setup_progress' )['are_next_steps_closed'] );
	}

	public function test_only_who_may_change_settings_sees_it(): void {
		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertSame( 'permission_denied', $this->run_refused( 'platform.get_setup_progress' )->error_code );
	}

	public function test_every_country_has_a_time_zone(): void {
		$countries = Countries::get_all();
		self::assertSame( count( $countries ), count( array_unique( array_column( $countries, 'code' ) ) ) );
		foreach ( $countries as $country ) {
			self::assertNotEmpty( $country['time_zones'], $country['code'] );
		}
		self::assertFalse( Countries::has( 'QQ' ) );
	}
}
