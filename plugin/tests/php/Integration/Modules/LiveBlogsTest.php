<?php
/**
 * Tests of live blogs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\LiveBlogs\LiveBlogView;
use Pressylo\Modules\LiveBlogs\LiveUpdateRepository;
use WP_REST_Request;

/**
 * Entries, and what browsers of readers get.
 */
final class LiveBlogsTest extends NewsroomTestCase {

	private function add_entry( int $article_id, array $input ): array {
		return $this->run_action( 'live_blogs.publish_live_update', array( 'article_id' => $article_id ) + $input );
	}

	/**
	 * What a browser gets, from the address that stands on the page.
	 */
	private static function read_live( int $article_id ): array {
		$key    = self::read_rows( 'live_blogs' )[0]['public_key'];
		$answer = rest_do_request( new \WP_REST_Request( 'GET', "/pressylo/v1/live/{$key}" ) );
		$path   = wp_upload_dir()['basedir'] . "/pressylo/public/live-{$key}.json";
		return array(
			'status'  => $answer->get_status(),
			'content' => (array) $answer->get_data(),
			'file'    => is_file( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null, // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the test.
			'state'   => pressylo_get_live_updates( $article_id ),
		);
	}

	public function test_an_entry_starts_the_live_blog_and_reaches_readers(): void {
		$id    = $this->publish( array( 'story_format' => 'live_blog' ) );
		$entry = $this->add_entry(
			$id,
			array(
				'headline'      => 'Polls are closed',
				'body'          => 'Counting begins. <script>alert(1)</script>',
				'is_key_moment' => true,
			)
		);
		$live  = self::read_live( $id );
		self::assertSame( 200, $live['status'] );
		self::assertSame( 'live', $live['content']['status'] );
		self::assertCount( 1, $live['file']['updates'] );
		self::assertStringContainsString( 'Polls are closed', $live['file']['updates'][0]['html'] );
		self::assertStringNotContainsString( '<script', $live['file']['updates'][0]['html'] );
		self::assertTrue( pressylo_get_article( $id )['is_live'] );

		$this->run_action(
			'live_blogs.remove_live_update',
			array(
				'live_update_id' => $entry['id'],
				'version'        => $entry['version'],
			)
		);
		self::assertSame( array(), self::read_live( $id )['file']['updates'] );
	}

	public function test_the_page_names_no_address_that_a_text_could_forge(): void {
		self::assertStringNotContainsString( 'data-live', (string) file_get_contents( dirname( PRESSYLO_FILE ) . '/assets/live-blog.js' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of our own.
	}

	public function test_nobody_can_guess_keys_for_long(): void {
		$this->wait_for_a_new_window();
		$status = array();
		for ( $count = 0; $count < 61; $count++ ) {
			$status[] = rest_do_request( new WP_REST_Request( 'GET', '/pressylo/v1/live/' . str_repeat( 'a', 24 ) ) )->get_status();
		}
		self::assertSame( array( 404, 404, 429 ), array( $status[0], $status[59], $status[60] ) );
	}

	public function test_a_change_keeps_what_is_not_sent(): void {
		$id    = $this->publish( array( 'story_format' => 'live_blog' ) );
		$entry = $this->add_entry(
			$id,
			array(
				'headline' => 'Polls are closed',
				'body'     => 'Counting begins.',
			)
		);
		$entry = $this->run_action(
			'live_blogs.update_live_update',
			array(
				'live_update_id' => $entry['id'],
				'version'        => $entry['version'],
				'headline'       => 'Polls are closed everywhere',
			)
		);
		self::assertSame( array( 'Polls are closed everywhere', 'Counting begins.' ), array( $entry['headline'], $entry['body'] ) );
	}

	public function test_an_entry_shows_a_video(): void {
		$id = $this->publish( array( 'story_format' => 'live_blog' ) );
		$this->add_entry( $id, array( 'video_url' => 'https://example.com/flood.mp4' ) );
		self::assertStringContainsString( '<video controls playsinline preload="metadata" src="https://example.com/flood.mp4">', self::read_live( $id )['file']['updates'][0]['html'] );
		$problem = $this->run_refused(
			'live_blogs.publish_live_update',
			array(
				'article_id' => $id,
				'video_url'  => 'javascript:alert(1)',
			)
		);
		self::assertArrayHasKey( 'video_url', $problem->details['field_errors'] );
	}

	public function test_the_pinned_entry_comes_first(): void {
		$id    = $this->publish( array( 'story_format' => 'live_blog' ) );
		$first = $this->add_entry( $id, array( 'body' => 'First' ) );
		$this->add_entry( $id, array( 'body' => 'Second' ) );
		self::assertStringContainsString( 'Second', self::read_live( $id )['file']['updates'][0]['html'] );
		$this->run_action(
			'live_blogs.pin_live_update',
			array(
				'live_update_id' => $first['id'],
				'version'        => $first['version'],
				'is_pinned'      => true,
			)
		);
		self::assertStringContainsString( 'First', self::read_live( $id )['file']['updates'][0]['html'] );
	}

	public function test_older_entries_are_on_another_page(): void {
		$id    = $this->publish( array( 'story_format' => 'live_blog' ) );
		$first = $this->add_entry(
			$id,
			array(
				'headline'      => 'It begins',
				'body'          => 'The first word',
				'is_key_moment' => true,
			)
		);
		$rows  = self::get( LiveUpdateRepository::class );
		for ( $number = 1; $number <= 100; $number++ ) {
			$rows->insert(
				array(
					'article_id'        => $id,
					'headline'          => '',
					'body'              => "Entry {$number}",
					'image_id'          => 0,
					'author_profile_id' => 0,
					'is_key_moment'     => false,
					'is_pinned'         => false,
					'published_at'      => gmdate( 'Y-m-d H:i:s', time() + $number ),
					'deleted_at'        => null,
				)
			);
		}
		$view  = self::get( LiveBlogView::class );
		$pages = array( $view->render( $id ), $view->render( $id, 2 ), $view->render( $id, 9 ) );
		self::assertStringNotContainsString( 'The first word', $pages[0] );
		self::assertStringContainsString( 'It begins', $pages[0], 'Key moments of all pages.' );
		self::assertStringContainsString( "entries=2#update-{$first['id']}\"", $pages[0] );
		self::assertStringContainsString( 'Older entries', $pages[0] );
		self::assertStringContainsString( 'The first word', $pages[1] );
		self::assertStringContainsString( 'Newer entries', $pages[1] );
		self::assertStringNotContainsString( 'data-revision', $pages[1] );
		self::assertSame( $pages[1], $pages[2] );
	}

	public function test_nobody_reads_the_live_blog_of_a_draft(): void {
		$this->open_session( $this->editor );
		$id = $this->write( array( 'story_format' => 'live_blog' ) )['id'];
		$this->add_entry( $id, array( 'body' => 'Not public yet' ) );
		$live = self::read_live( $id );
		self::assertSame( 404, $live['status'] );
		self::assertNull( $live['file'] );
		$this->open_limited_session( (int) wp_insert_term( 'Sport ' . bin2hex( random_bytes( 3 ) ), 'category' )['term_id'] );
		$history = array(
			'record_type' => 'live_blog',
			'record_id'   => $id,
		);
		self::assertSame( 'not_found', $this->run_refused( 'platform.list_record_history', $history )->error_code );
		$this->open_session( $this->editor );

		$this->act( 'articles.publish_article', $id );
		self::assertCount( 1, self::read_live( $id )['file']['updates'] );
		$this->act( 'articles.unpublish_article', $id );
		self::assertNull( self::read_live( $id )['file'] );
	}

	public function test_an_ended_live_blog_takes_no_entries(): void {
		$id = $this->publish( array( 'story_format' => 'live_blog' ) );
		$this->add_entry( $id, array( 'body' => 'It begins' ) );
		$this->run_action( 'live_blogs.end_live_blog', array( 'article_id' => $id ) );
		$refused = $this->run_refused(
			'live_blogs.publish_live_update',
			array(
				'article_id' => $id,
				'body'       => 'Too late',
			)
		);
		self::assertSame( 'wrong_state', $refused->error_code );
		self::assertFalse( pressylo_get_article( $id )['is_live'] );
		$this->run_action( 'live_blogs.start_live_blog', array( 'article_id' => $id ) );
		self::assertTrue( pressylo_get_article( $id )['is_live'] );
	}

	public function test_only_live_blogs_have_entries(): void {
		$id    = $this->publish();
		$input = array(
			'article_id' => $id,
			'body'       => 'Text',
		);
		self::assertSame( 'wrong_state', $this->run_refused( 'live_blogs.publish_live_update', $input )->error_code );
	}
}
