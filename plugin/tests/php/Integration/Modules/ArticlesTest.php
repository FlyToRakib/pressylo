<?php
/**
 * Tests of writing and publishing.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Core\Plugin;
use Pressylo\Modules\Articles\ArticleClock;
use Pressylo\Modules\Articles\PreviewPage;
use Pressylo\Modules\Articles\StoryFormat;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\JobRunner;
use Pressylo\Tests\Integration\IntegrationTestCase;
use WP_Query;

/**
 * From the first word to the trash.
 */
final class ArticlesTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
	}

	private function write( array $input = array() ): array {
		return $this->run_action(
			'articles.create_article',
			$input + array(
				'headline' => 'Ferry returns to the river',
				'content'  => '<!-- wp:paragraph --><p>The ferry sails again.</p><!-- /wp:paragraph -->',
			)
		);
	}

	private static function refer( array $article ): array {
		return array(
			'article_id' => $article['id'],
			'version'    => $article['version'],
		);
	}

	private function publish( array $article ): array {
		return $this->run_action( 'articles.publish_article', self::refer( $article ) );
	}

	private static function count_listed( int $id ): int {
		return count( array_filter( self::read_rows( 'article_search' ), static fn( array $row ): bool => (int) $row['article_id'] === $id ) );
	}

	private static function create_term( string $name, string $taxonomy, int $parent_id = 0 ): int {
		return (int) wp_insert_term( $name . ' ' . bin2hex( random_bytes( 3 ) ), $taxonomy, array( 'parent' => $parent_id ) )['term_id'];
	}

	public function test_an_empty_article_can_be_saved_and_thrown_away(): void {
		$article = $this->run_action( 'articles.create_article' );
		$article = $this->run_action(
			'articles.update_article',
			array(
				'article_id' => $article['id'],
				'version'    => $article['version'],
				'kicker'     => 'Ferries',
			)
		);
		self::assertSame( array( '', 'Ferries' ), array( $article['headline'], $article['kicker'] ) );
		$this->run_action(
			'articles.trash_article',
			array(
				'article_id' => $article['id'],
				'version'    => $article['version'],
			)
		);
		self::assertSame( 'trash', get_post_status( $article['id'] ) );
	}

	public function test_an_article_is_written_published_and_taken_back(): void {
		$world   = self::create_term( 'World', 'category' );
		$asia    = self::create_term( 'Asia', 'category', $world );
		$topic   = self::create_term( 'Rivers', 'post_tag' );
		$article = $this->write(
			array(
				'main_section_id' => $asia,
				'topic_ids'       => array( $topic ),
				'kicker'          => 'Transport',
				'story_format'    => 'interview',
				'format_fields'   => array( 'person_name' => 'Rina Das' ),
			)
		);
		self::assertSame( array( 'draft', 'writing', $asia, 4, '' ), array( $article['status'], $article['stage'], $article['main_section_id'], $article['word_count'], $article['url'] ) );
		self::assertSame( array( 'Mira Sen' ), $article['author_names'] );
		self::assertSame( 0, self::count_listed( $article['id'] ) );

		$article = $this->publish( $article );
		self::assertSame( array( 'publish', 'published' ), array( $article['status'], $article['stage'] ) );
		self::assertNotSame( '', $article['url'] );
		$terms = array_map( intval( ... ), array_column( self::read_rows( 'article_terms' ), 'term_id' ) );
		self::assertEqualsCanonicalizing( array( $world, $asia, $topic ), array_values( array_diff( $terms, array( (int) get_option( 'default_category' ) ) ) ) );
		self::assertSame( 1, self::count_listed( $article['id'] ) );

		$article = $this->run_action( 'articles.unpublish_article', self::refer( $article ) + array( 'reason' => 'A mistake' ) );
		self::assertSame( array( 'draft', 'writing' ), array( $article['status'], $article['stage'] ) );
		self::assertSame( array(), self::read_rows( 'article_terms' ) );
		$history = $this->run_action(
			'platform.list_record_history',
			array(
				'record_type' => 'post',
				'record_id'   => $article['id'],
			)
		);
		self::assertCount( 3, $history['items'] );
	}

	public function test_an_empty_article_is_not_published(): void {
		$article = $this->write(
			array(
				'headline' => '',
				'content'  => '<!-- wp:paragraph --><p></p><!-- /wp:paragraph -->',
			)
		);
		$error   = $this->run_refused( 'articles.publish_article', self::refer( $article ) );
		self::assertSame( array( 'headline', 'content' ), array_keys( $error->details['field_errors'] ) );
	}

	public function test_two_people_never_overwrite_each_other(): void {
		$article = $this->write();
		$this->run_action( 'articles.update_article', self::refer( $article ) + array( 'headline' => 'Ferry is back' ) );
		self::assertSame( 'edit_conflict', $this->run_refused( 'articles.update_article', self::refer( $article ) + array( 'headline' => 'Another one' ) )->error_code );
		// Somebody uses wp-admin.
		$article = $this->run_action( 'articles.get_article', array( 'article_id' => $article['id'] ) );
		wp_update_post(
			array(
				'ID'         => $article['id'],
				'post_title' => 'From wp-admin',
			)
		);
		self::assertSame( 'edit_conflict', $this->run_refused( 'articles.update_article', self::refer( $article ) + array( 'headline' => 'Another one' ) )->error_code );
		self::assertSame( 'From wp-admin', get_the_title( $article['id'] ) );
	}

	public function test_versions_are_kept_compared_and_restored(): void {
		$article = $this->write();
		$article = $this->run_action( 'articles.update_article', self::refer( $article ) + array( 'content' => '<p>Second text.</p>' ) );
		$saved   = $this->run_action( 'articles.autosave_article', self::refer( $article ) + array( 'content' => '<p>Third text.</p>' ) );
		$list    = $this->run_action( 'articles.list_revisions', array( 'article_id' => $article['id'] ) )['items'];
		self::assertCount( 2, $list, 'Saving while writing makes no version.' );
		$both = $this->run_action(
			'articles.compare_revisions',
			array(
				'article_id'       => $article['id'],
				'from_revision_id' => $list[1]['id'],
			)
		);
		self::assertStringContainsString( 'sails again', $both['from']['content'] );
		self::assertStringContainsString( 'Third', $both['to']['content'] );
		$article = $this->run_action(
			'articles.restore_revision',
			array(
				'article_id'  => $article['id'],
				'version'     => $saved['version'],
				'revision_id' => $list[1]['id'],
			)
		);
		self::assertStringContainsString( 'sails again', $article['content'] );
	}

	public function test_what_is_typed_in_a_published_article_waits(): void {
		$article = $this->publish( $this->write() );
		$saved   = $this->run_action( 'articles.autosave_article', self::refer( $article ) + array( 'content' => '<p>Not yet.</p>' ) );
		self::assertGreaterThan( 0, $saved['autosave_id'] );
		self::assertStringContainsString( 'sails again', (string) get_post( $article['id'] )?->post_content );
		self::assertSame( $article['version'], $saved['version'] );
	}

	public function test_the_main_video_has_a_caption_and_a_credit(): void {
		$article = $this->write(
			array(
				'lead_media' => array(
					'kind'    => 'video',
					'url'     => 'https://example.com/ferry.mp4',
					'caption' => 'The ferry leaves',
					'credit'  => 'River TV',
				),
			)
		);
		$media   = pressylo_get_lead_media( $this->publish( $article )['id'] );
		self::assertStringContainsString( '<video', $media['player_html'] );
		self::assertSame( array( 'The ferry leaves', 'River TV' ), array( $media['caption'], $media['credit'] ) );
	}

	public function test_a_plan_and_an_embargo(): void {
		$article = $this->write( array( 'embargo_until' => gmdate( 'c', time() + 2 * HOUR_IN_SECONDS ) ) );
		self::assertSame( 'under_embargo', $this->run_refused( 'articles.publish_article', self::refer( $article ) )->error_code );
		$plan = static fn( int $hours ): array => self::refer( $article ) + array( 'publish_at' => gmdate( 'c', time() + $hours * HOUR_IN_SECONDS ) );
		self::assertSame( 'under_embargo', $this->run_refused( 'articles.schedule_article', $plan( 1 ) )->error_code );
		self::assertArrayHasKey( 'publish_at', $this->run_refused( 'articles.schedule_article', $plan( -1 ) )->details['field_errors'] );
		$article = $this->run_action( 'articles.schedule_article', $plan( 3 ) );
		self::assertSame( array( 'future', 'scheduled' ), array( $article['status'], $article['stage'] ) );
		$later = array( 'embargo_until' => gmdate( 'c', time() + 5 * HOUR_IN_SECONDS ) );
		self::assertArrayHasKey( 'embargo_until', $this->run_refused( 'articles.update_article', self::refer( $article ) + $later )->details['field_errors'] );
		// Nobody gets around it, not even an administrator in wp-admin.
		wp_update_post(
			array(
				'ID'            => $article['id'],
				'post_status'   => 'publish',
				'edit_date'     => true,
				'post_date'     => current_time( 'mysql' ),
				'post_date_gmt' => current_time( 'mysql', true ),
			)
		);
		self::assertSame( 'pending', get_post_status( $article['id'] ) );
	}

	public function test_the_clock_publishes_and_ends(): void {
		$article  = $this->write( array( 'expires_at' => gmdate( 'c', time() + HOUR_IN_SECONDS ) ) );
		$article  = $this->run_action( 'articles.schedule_article', self::refer( $article ) + array( 'publish_at' => gmdate( 'c', time() + 600 ) ) );
		$database = self::get( Database::class );
		$past     = gmdate( 'Y-m-d H:i:s', time() - 600 );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- WordPress itself refuses a moment that is over.
		$wpdb->update( $wpdb->posts, array( 'post_date_gmt' => $past ), array( 'ID' => $article['id'] ) );
		clean_post_cache( $article['id'] );
		$database->update( 'article_details', array( 'published_at' => $past ), 'id = %d', array( $article['id'] ) );
		self::get( ArticleClock::class )->run();
		self::assertSame( 'publish', get_post_status( $article['id'] ) );
		self::assertSame( 1, self::count_listed( $article['id'] ) );
		$database->update( 'article_details', array( 'expires_at' => $past ), 'id = %d', array( $article['id'] ) );
		self::get( ArticleClock::class )->run();
		self::assertSame( 0, self::count_listed( $article['id'] ) );
		self::assertSame( 'publish', get_post_status( $article['id'] ), 'Its address still works.' );
	}

	public function test_lists_and_the_search(): void {
		$word   = 'Word' . bin2hex( random_bytes( 4 ) );
		$draft  = $this->write( array( 'headline' => "{$word} in a draft" ) );
		$public = $this->publish( $this->write( array( 'content' => "<p>Here is {$word} inside.</p>" ) ) );
		$thrown = $this->write( array( 'headline' => "{$word} thrown away" ) );
		$this->run_action( 'articles.trash_article', self::refer( $thrown ) );
		$list = fn( array $filter ): array => array_column( $this->run_action( 'articles.list_articles', array( 'filter' => $filter ) )['items'], 'id' );
		self::assertEqualsCanonicalizing( array( $draft['id'], $public['id'] ), $list( array( 'search' => $word ) ) );
		self::assertSame( array( $public['id'] ), $list( array( 'post_status' => 'publish' ) ) );
		self::assertSame( array( $thrown['id'] ), $list( array( 'is_in_trash' => true ) ) );
		self::assertSame( array( $draft['id'] ), $list( array( 'search' => (string) $draft['id'] ) ) );
	}

	public function test_ready_views_of_the_list(): void {
		$late   = $this->write(
			array(
				'headline' => 'Late',
				'due_at'   => gmdate( 'c', time() - HOUR_IN_SECONDS ),
			)
		);
		$soon   = $this->write(
			array(
				'headline' => 'Soon',
				'due_at'   => gmdate( 'c', time() + HOUR_IN_SECONDS ),
			)
		);
		$public = $this->publish( $this->write( array( 'headline' => 'Public' ) ) );
		$list   = fn( array $filter ): array => array_column( $this->run_action( 'articles.list_articles', array( 'filter' => $filter ) )['items'], 'id' );
		self::assertSame( array( $late['id'] ), $list( array( 'is_late' => true ) ) );
		self::assertEqualsCanonicalizing( array( $late['id'], $soon['id'] ), $list( array( 'has_deadline' => true ) ) );
		self::assertSame( array(), $list( array( 'needs_edit' => true ) ) );
		self::assertContains( $public['id'], $list( array( 'is_own' => true ) ) );
		update_option( 'timezone_string', 'Asia/Dhaka' );
		$today  = wp_date( 'Y-m-d' );
		$filter = array(
			'published_from'  => $today,
			'published_until' => $today,
			'post_status'     => 'publish',
		);
		self::assertSame( array( $public['id'] ), $list( $filter ) );
		$this->open_session( $this->create_person( 'editor_in_chief' ), true );
		self::assertSame( array(), $list( array( 'is_own' => true ) ) );
	}

	public function test_an_add_on_adds_a_kind_of_story(): void {
		add_filter( 'pressylo_story_formats', static fn(): array => array( 'obituary' => 'Obituary' ) );
		self::assertContains( 'obituary', StoryFormat::list_keys() );
		self::assertSame( 'Obituary', StoryFormat::name( 'obituary' ) );
		self::assertSame( 'Interview', StoryFormat::name( 'interview' ) );
		remove_all_filters( 'pressylo_story_formats' );
		self::assertSame( '', StoryFormat::name( 'obituary' ) );
	}

	public function test_breaking_news_in_one_step(): void {
		$section = (int) wp_insert_term( 'Traffic', 'category' )['term_id'];
		$article = $this->run_action(
			'articles.publish_breaking_news',
			array(
				'headline'        => 'The bridge is closed',
				'text'            => 'Police closed the bridge this morning.',
				'main_section_id' => $section,
			)
		);
		self::assertSame( 'publish', $article['status'] );
		self::assertTrue( $article['is_breaking'] );
		self::assertSame( 'breaking', $article['story_format'] );
		self::assertSame( $section, $article['main_section_id'] );
		self::assertStringContainsString( '<!-- wp:paragraph -->', $article['content'] );
	}

	public function test_the_trash(): void {
		$article = $this->publish( $this->write() );
		self::assertSame( 'wrong_state', $this->run_refused( 'articles.delete_article', array( 'article_id' => $article['id'] ) )->error_code );
		$this->run_action( 'articles.trash_article', self::refer( $article ) );
		self::assertSame( 0, self::count_listed( $article['id'] ) );
		$article = $this->run_action( 'articles.get_article', array( 'article_id' => $article['id'] ) );
		self::assertSame( 'in_trash', $this->run_refused( 'articles.update_article', self::refer( $article ) + array( 'headline' => 'X' ) )->error_code );
		$article = $this->run_action( 'articles.restore_article', self::refer( $article ) );
		self::assertSame( 'draft', $article['status'] );
		$this->run_action( 'articles.trash_article', self::refer( $article ) );
		$this->run_action( 'articles.delete_article', array( 'article_id' => $article['id'] ) );
		self::assertNull( get_post( $article['id'] ) );
		foreach ( array( 'article_details', 'article_bylines', 'article_terms' ) as $table ) {
			self::assertSame( array(), self::read_rows( $table ), $table );
		}
	}

	public function test_a_copy_has_the_same_author_and_no_times(): void {
		$guest   = $this->run_action( 'authors.create_author_profile', array( 'display_name' => 'Nora Lind' ) );
		$article = $this->write(
			array(
				'bylines'    => array(
					array(
						'author_profile_id' => $guest['id'],
						'credit_role'       => 'reporter',
					),
				),
				'expires_at' => gmdate( 'c', time() + HOUR_IN_SECONDS ),
			)
		);
		$copy    = $this->run_action( 'articles.duplicate_article', array( 'article_id' => $article['id'] ) );
		self::assertSame( array( array( 'Nora Lind' ), null, 'draft' ), array( $copy['author_names'], $copy['expires_at'], $copy['status'] ) );
		self::assertStringContainsString( 'sails again', $copy['content'] );
	}

	public function test_a_link_shows_only_one_draft(): void {
		$article = $this->write();
		$link    = $this->run_action( 'articles.create_preview_link', array( 'article_id' => $article['id'] ) );
		self::assertStringContainsString( 'pressylo_preview=', $link['url'] );
		self::assertStringNotContainsString( substr( $link['url'], -64 ), (string) wp_json_encode( self::read_rows( 'preview_links' ) ) );
		$links = $this->run_action( 'articles.list_preview_links', array( 'article_id' => $article['id'] ) )['items'];
		self::assertCount( 1, $links );
		$this->run_action(
			'articles.revoke_preview_link',
			array(
				'article_id'      => $article['id'],
				'preview_link_id' => $links[0]['id'],
			)
		);
		self::assertSame( array(), $this->run_action( 'articles.list_preview_links', array( 'article_id' => $article['id'] ) )['items'] );
	}

	public function test_no_link_shows_an_article_under_embargo(): void {
		$article = $this->write();
		$link    = $this->run_action( 'articles.create_preview_link', array( 'article_id' => $article['id'] ) );
		$user    = get_current_user_id();
		$open    = static function () use ( $link ): int {
			$_GET['pressylo_preview'] = substr( $link['url'], -64 );
			PreviewPage::register( Plugin::get_container() );
			$GLOBALS['wp_the_query'] = new WP_Query();
			$GLOBALS['wp_the_query']->query( array( 'p' => (int) ( wp_parse_args( (string) wp_parse_url( $link['url'], PHP_URL_QUERY ) )['p'] ) ) );
			remove_all_filters( 'posts_results' );
			unset( $_GET['pressylo_preview'] );
			return count( array_filter( $GLOBALS['wp_the_query']->posts, static fn( object $post ): bool => 'publish' === $post->post_status ) );
		};
		wp_set_current_user( 0 );
		self::assertSame( 1, $open() );
		wp_set_current_user( $user );
		$this->run_action( 'articles.update_article', self::refer( $article ) + array( 'embargo_until' => gmdate( 'c', time() + HOUR_IN_SECONDS ) ) );
		self::assertSame( 'under_embargo', $this->run_refused( 'articles.create_preview_link', array( 'article_id' => $article['id'] ) )->error_code );
		wp_set_current_user( 0 );
		self::assertSame( 0, $open() );
	}

	public function test_an_old_article_gets_its_details(): void {
		$article = $this->publish( $this->write() );
		self::get( Database::class )->execute( 'DELETE FROM %i', array( self::get( Database::class )->get_table( 'article_details' ) ) );
		self::assertSame( 'published', $this->run_action( 'articles.get_article', array( 'article_id' => $article['id'] ) )['stage'], 'It works before the job comes.' );
		self::get( JobRunner::class )->add_once( 'articles.add_article_details' );
		$this->run_jobs();
		self::assertContains( (string) $article['id'], array_map( strval( ... ), array_column( self::read_rows( 'article_details' ), 'id' ) ) );
	}

	public function test_a_section_that_moves_takes_its_articles_along(): void {
		$world = self::create_term( 'World', 'category' );
		$asia  = self::create_term( 'Asia', 'category' );
		$this->publish( $this->write( array( 'main_section_id' => $asia ) ) );
		wp_update_term( $asia, 'category', array( 'parent' => $world ) );
		$this->run_jobs();
		self::assertContains( $world, array_map( intval( ... ), array_column( self::read_rows( 'article_terms' ), 'term_id' ) ) );
	}
}
