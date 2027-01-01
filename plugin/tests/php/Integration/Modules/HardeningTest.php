<?php
/**
 * Tests of ways around the rules that somebody could try.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Ai\ActionTools;
use Pressylo\Modules\Articles\BlockText;
use Pressylo\Modules\ContentImport\ImportedItemRepository;
use Pressylo\Modules\Mcp\McpConnectionRepository;
use Pressylo\Modules\MediaLibrary\LocationRemover;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Auth\UserSessionRepository;
use WP_REST_Request;

/**
 * Each of these once worked for the wrong person.
 */
final class HardeningTest extends NewsroomTestCase {

	public function test_an_article_with_a_password_stays_closed(): void {
		$id = $this->publish( array( 'standfirst' => 'Hidden words' ) );
		wp_update_post(
			array(
				'ID'            => $id,
				'post_password' => 'pw',
			)
		);
		$this->sign_out();
		self::assertSame( 404, $this->request( 'GET', "public/articles/{$id}" )->get_status() );
		self::assertSame( '', pressylo_get_article( $id )['standfirst'] ?? '' );
	}

	public function test_nobody_takes_the_address_of_somebody_else(): void {
		$reader = $this->create_person( 'reader' );
		wp_set_current_user( $reader->ID );
		$request = new WP_REST_Request( 'POST', '/wp/v2/users/me' );
		$request->set_body_params( array( 'email' => 'somebody-else@example.com' ) );
		self::assertSame( 403, rest_do_request( $request )->get_status() );
		self::assertSame( $reader->user_email, get_userdata( $reader->ID )->user_email );
		$request->set_body_params( array( 'email' => $reader->user_email ) );
		self::assertSame( 200, rest_do_request( $request )->get_status() );
	}

	public function test_only_the_staff_is_shown_to_those_who_manage_people(): void {
		$reader = $this->create_person( 'reader' );
		$this->sign_in();
		self::assertSame( 'not_found', $this->run_refused( 'accounts.get_staff_account', array( 'user_id' => $reader->ID ) )->error_code );
		self::assertSame( $this->editor->ID, $this->run_action( 'accounts.get_staff_account', array( 'user_id' => $this->editor->ID ) )['id'] );
	}

	public function test_ai_finds_no_addresses_of_people(): void {
		$this->create_person( 'reporter' );
		$admin = $this->sign_in();
		$input = array( 'text' => 'example' );
		self::assertStringContainsString( '@', (string) wp_json_encode( $this->run_action( 'platform.search_records', $input ) ) );
		$found = self::get( ActionTools::class )->use(
			'read_data',
			array(
				'action' => 'platform.search_records',
				'input'  => $input,
			),
			Actor::for_user( $admin, Surface::Mcp ),
			'app',
			'Test'
		);
		self::assertStringNotContainsString( '@', (string) wp_json_encode( $found ) );
	}

	public function test_keys_end_when_an_account_is_in_the_wrong_hands(): void {
		$now = gmdate( 'Y-m-d H:i:s' );
		$id  = self::get( McpConnectionRepository::class )->insert(
			array(
				'user_id'          => $this->editor->ID,
				'client_id'        => 'x',
				'client_name'      => 'Test',
				'client_host'      => 'example.com',
				'redirect_uri'     => 'https://example.com/',
				'may_save_drafts'  => false,
				'may_publish'      => false,
				'code_hash'        => '',
				'code_challenge'   => '',
				'token_hash'       => hash( 'sha256', 'x' ),
				'token_expires_at' => $now,
				'expires_at'       => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
			),
			$this->editor->ID
		);
		self::get( UserSessionRepository::class )->end_all_with_programs( $this->editor->ID );
		self::assertNotNull( self::get( McpConnectionRepository::class )->find( $id, AccessScope::everything() )['revoked_at'] ?? null );
	}

	public function test_a_photo_cannot_keep_the_server_busy(): void {
		$tiff = "MM\x00\x2A\x00\x00\x00\x08\xFD\xE8" . str_repeat( "\x88\x25\x00\x04\x00\x00\x00\x01\x00\x00\x00\x0A", 65000 ) . "\x00\x00\x00\x00";
		$file = wp_tempnam( 'photo' );
		file_put_contents( $file, "\xFF\xD8" . str_repeat( "Exif\x00\x00{$tiff}", 2 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A test.
		$began = microtime( true );
		self::assertTrue( ( new LocationRemover() )->clean( $file, 'image/jpeg' ) );
		self::assertLessThan( 5, microtime( true ) - $began );
		wp_delete_file( $file );
	}

	public function test_text_of_others_brings_no_blocks(): void {
		$made = BlockText::create( '<p>Hi <!-<!-- x -->- wp:rss {"feedURL":"https://example.com"} /--> there</p>' );
		self::assertStringNotContainsString( 'wp:rss', $made );
		self::assertStringContainsString( 'there', $made );
	}

	public function test_an_item_that_stops_the_server_is_not_tried_for_ever(): void {
		$items = self::get( ImportedItemRepository::class );
		$id    = $items->add(
			array(
				'source_id'       => 1,
				'item_hash'       => hash( 'sha256', 'heavy' ),
				'title'           => 'Heavy',
				'original_url'    => '',
				'url_hash'        => '',
				'payload'         => array(),
				'article_id'      => 0,
				'article_version' => 0,
				'status'          => 'received',
				'wait_reason'     => '',
			),
			0
		);
		for ( $turn = 1; $turn <= 3; $turn++ ) {
			self::assertSame( $id, $items->take_next()['id'] ?? 0 );
			global $wpdb;
			$wpdb->update( $wpdb->prefix . 'pressylo_imported_items', array( 'updated_at' => '2020-01-01 00:00:00' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The server stopped long ago.
			$items->free_lost();
		}
		$item = $items->find( $id, AccessScope::everything() );
		self::assertSame( 'waiting', $item['status'] ?? '' );
		self::assertNotSame( '', $item['wait_reason'] ?? '' );
	}

	public function test_a_picture_in_a_page_is_not_deleted(): void {
		$this->sign_in();
		$id    = self::create_picture( 'The river' );
		$page  = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_title'   => 'About us',
				'post_status'  => 'publish',
				'post_content' => '<img src="' . wp_get_attachment_url( $id ) . '">',
			)
		);
		$input = array( 'attachment_ids' => array( $id ) );
		self::assertSame( 'media_in_use', $this->run_refused( 'media_library.delete_media', $input )->error_code );
		wp_delete_post( (int) $page, true );
		self::assertSame( 1, $this->run_action( 'media_library.delete_media', $input )['deleted_count'] );
	}
}
