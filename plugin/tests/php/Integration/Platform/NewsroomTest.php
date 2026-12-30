<?php
/**
 * Tests of brand, search, saved views and preferences.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Platform\Newsroom\NewsroomStart;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * What the Newsroom itself keeps.
 */
final class NewsroomTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		delete_option( 'pressylo_brand' );
		$this->open_session( $this->create_person( 'newsroom_admin' ) );
	}

	public function test_brand_is_saved_and_an_unreadable_color_is_refused(): void {
		self::assertSame( '#b80000', $this->run_action( 'platform.get_brand' )['accent_color'] );
		$error = $this->run_refused( 'platform.update_brand', array( 'accent_color' => '#ffee00' ) );
		self::assertSame( 'invalid_input', $error->error_code );
		self::assertSame( '#0b5394', $this->run_action( 'platform.update_brand', array( 'accent_color' => '#0b5394' ) )['accent_color'] );
		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertSame( 'permission_denied', $this->run_refused( 'platform.update_brand', array( 'accent_color' => '#0b5394' ) )->error_code );
	}

	public function test_preferences_belong_to_one_person(): void {
		self::assertSame( 'dark', $this->run_action( 'platform.update_own_preferences', array( 'color_mode' => 'dark' ) )['color_mode'] );
		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertSame( 'light', $this->run_action( 'platform.update_own_preferences', array( 'color_mode' => 'light' ) )['color_mode'] );
	}

	public function test_views_are_private_unless_they_are_shared(): void {
		$view = array(
			'screen'  => 'people',
			'name'    => 'Sports',
			'filters' => array( 'search' => 'sport' ),
		);
		$id   = $this->run_action( 'platform.save_view', $view )['id'];
		self::assertCount( 1, $this->run_action( 'platform.list_saved_views', array( 'screen' => 'people' ) )['items'] );
		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertCount( 0, $this->run_action( 'platform.list_saved_views', array( 'screen' => 'people' ) )['items'] );
		self::assertSame( 'not_found', $this->run_refused( 'platform.delete_saved_view', array( 'id' => $id ) )->error_code );
	}

	public function test_search_finds_people_only_for_those_who_manage_them(): void {
		$this->create_person( 'reporter', is_signed_out: false );
		$find = fn(): string => (string) wp_json_encode( $this->run_action( 'platform.search_records', array( 'text' => 'Mira' ) ) );
		self::assertStringContainsString( 'Mira Sen', $find() );
		$this->open_session( $this->create_person( 'reporter' ) );
		self::assertStringNotContainsString( 'Mira Sen', $find() );
	}

	public function test_the_app_starts_with_what_it_needs_and_strangers_learn_nothing(): void {
		$start = self::get( NewsroomStart::class )->describe_app();
		self::assertSame( get_current_user_id(), $start['account']['id'] );
		self::assertContains( 'email', array_column( $start['settings_sections'], 'key' ) );
		$sign_in = self::get( NewsroomStart::class )->describe_sign_in( '', '' );
		foreach ( array( 'account', 'modules', 'settings_sections', 'request_key' ) as $name ) {
			self::assertArrayNotHasKey( $name, $sign_in );
		}
	}

	public function test_no_page_takes_the_address_of_the_newsroom(): void {
		$id = wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Newsroom',
			)
		);
		self::assertNotSame( self::get( NewsroomAddress::class )->get_base(), get_post( $id )->post_name );
		wp_delete_post( $id, true );
	}
}
