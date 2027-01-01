<?php
/**
 * Tests of the search module.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Seo\ArticleChecker;
use Pressylo\Modules\Seo\DataMistakes;
use Pressylo\Modules\Seo\IndexNow;
use Pressylo\Modules\Seo\LinkChecker;
use Pressylo\Modules\Seo\NewsSitemap;
use Pressylo\Modules\Seo\PageData;
use Pressylo\Modules\Seo\PageDescriber;
use Pressylo\Modules\Seo\PageDescription;
use Pressylo\Modules\Seo\PageProbe;
use Pressylo\Modules\Seo\PartnerFeedRepository;
use Pressylo\Modules\Seo\RedirectRepository;
use Pressylo\Modules\Seo\Redirects;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Settings\SettingsRepository;

/**
 * What search engines learn about the website.
 */
final class SeoTest extends NewsroomTestCase {

	private const TEXT = '<!-- wp:paragraph --><p>The river rose by two metres on 29 December 2026. Three villages were cut off, and boats brought food to the families there.</p><!-- /wp:paragraph -->';

	protected function clean(): void {
		parent::clean();
		self::get( SettingsRepository::class )->update(
			'search',
			array_fill_keys( array( 'has_index_now', 'has_llms_txt', 'checks_other_links' ), false ) + array(
				'refused_robots'       => array(),
				'news_name'            => '',
				'hidden_section_ids'   => array(),
				'quiet_section_ids'    => array(),
				'short_section_ids'    => array(),
				'is_sponsored_indexed' => true,
			)
		);
	}

	private function describe( int $id ): PageDescription {
		self::get( ArticleRecords::class )->forget( $id );
		return self::get( PageDescriber::class )->describe_article( get_post( $id ) );
	}

	/**
	 * Data about the article itself.
	 */
	private function get_data( int $id ): array {
		return self::get( PageData::class )->describe( $this->describe( $id ) )['@graph'][1];
	}

	public function test_an_article_describes_itself(): void {
		$id   = $this->publish(
			array(
				'headline' => 'River & flood',
				'content'  => self::TEXT,
			)
		);
		$page = $this->describe( $id );
		self::assertSame( 'River & flood', $page->title );
		self::assertSame( 'The river rose by two metres on 29 December 2026. Three villages were cut off, and boats brought food to the families there.', $page->description );
		self::assertSame( get_permalink( $id ), $page->url );
		self::assertTrue( $page->is_indexed );
		$data = $this->get_data( $id );
		self::assertSame( 'NewsArticle', $data['@type'] );
		self::assertSame( 'River & flood', $data['headline'] );
		self::assertNotEmpty( $data['author'][0]['name'] );
		self::assertSame( $data['datePublished'], $data['dateModified'] );
	}

	public function test_own_words_win(): void {
		$id   = $this->publish(
			array(
				'headline'        => 'River',
				'content'         => self::TEXT,
				'search_settings' => array(
					'title'       => 'Flood in the north',
					'description' => 'What we know.',
				),
			)
		);
		$page = $this->describe( $id );
		self::assertSame( array( 'Flood in the north', 'What we know.' ), array( $page->title, $page->description ) );
	}

	public function test_hidden_and_copied_articles_are_not_indexed(): void {
		$hidden = $this->publish(
			array(
				'headline'        => 'Hidden',
				'content'         => self::TEXT,
				'search_settings' => array( 'is_hidden' => true ),
			)
		);
		$copied = $this->publish(
			array(
				'headline'        => 'Copied',
				'content'         => self::TEXT,
				'search_settings' => array( 'original_url' => 'https://example.com/first' ),
			)
		);
		$open   = $this->publish(
			array(
				'headline' => 'Open',
				'content'  => self::TEXT,
			)
		);
		self::assertFalse( $this->describe( $hidden )->is_indexed );
		self::assertSame( 'https://example.com/first', $this->describe( $copied )->url );
		self::assertSame( 'https://example.com/first', $this->get_data( $copied )['isBasedOn'] );
		self::get( PreparedLists::class )->mark_as_old();
		$addresses = array_column( apply_filters( 'wp_sitemaps_posts_pre_url_list', null, 'post', 1 ), 'loc' );
		self::assertContains( get_permalink( $open ), $addresses );
		self::assertNotContains( get_permalink( $hidden ), $addresses );
		self::assertNotContains( get_permalink( $copied ), $addresses );
		$news = self::get( NewsSitemap::class )->write();
		self::assertStringContainsString( '<news:title>Open</news:title>', $news );
		self::assertStringNotContainsString( 'Hidden', $news );
		self::assertStringNotContainsString( 'Copied', $news );
		self::assertNotFalse( simplexml_load_string( $news ) );
	}

	public function test_a_section_can_be_kept_out(): void {
		$id = $this->publish(
			array(
				'headline' => 'Test',
				'content'  => self::TEXT,
			)
		);
		self::get( SettingsRepository::class )->update( 'search', array( 'hidden_section_ids' => array( $this->section_id ) ) );
		self::assertFalse( $this->describe( $id )->is_indexed );
		self::get( SettingsRepository::class )->update(
			'search',
			array(
				'hidden_section_ids' => array(),
				'quiet_section_ids'  => array( $this->section_id ),
			)
		);
		self::assertSame( 'none', $this->describe( $id )->excerpt_rule );
	}

	public function test_each_format_has_its_type(): void {
		$review = $this->get_data(
			$this->publish(
				array(
					'headline'      => 'Film',
					'content'       => self::TEXT,
					'story_format'  => 'review',
					'format_fields' => array(
						'reviewed_item' => 'The River',
						'rating'        => 4,
					),
				)
			)
		);
		self::assertSame( array( 'ReviewNewsArticle', 'The River', 4 ), array( $review['@type'], $review['itemReviewed']['name'], (int) $review['reviewRating']['ratingValue'] ) );
		$check = $this->get_data(
			$this->publish(
				array(
					'headline'      => 'Fact',
					'content'       => self::TEXT,
					'story_format'  => 'fact_check',
					'format_fields' => array(
						'claim'   => 'The dam broke',
						'verdict' => 'false',
					),
				)
			)
		);
		self::assertSame( array( 'The dam broke', 1 ), array( $check['review']['claimReviewed'], $check['review']['reviewRating']['ratingValue'] ) );
		$opinion = $this->get_data(
			$this->publish(
				array(
					'headline'     => 'Opinion',
					'content'      => self::TEXT,
					'story_format' => 'opinion',
				)
			)
		);
		self::assertSame( 'OpinionNewsArticle', $opinion['@type'] );
		$live = $this->publish(
			array(
				'headline'     => 'Live',
				'content'      => self::TEXT,
				'story_format' => 'live_blog',
			)
		);
		self::assertSame( 'NewsArticle', $this->get_data( $live )['@type'] );
	}

	public function test_robots_follow_the_choice(): void {
		self::get( SettingsRepository::class )->update( 'search', array( 'refused_robots' => array( 'GPTBot', 'CCBot' ) ) );
		$text = apply_filters( 'robots_txt', "User-agent: *\nDisallow: /wp-admin/\n", true );
		self::assertStringContainsString( "User-agent: GPTBot\nUser-agent: CCBot\nDisallow: /\n", $text );
		self::assertStringContainsString( 'Sitemap: ' . home_url( '/news-sitemap.xml' ), $text );
		self::assertMatchesRegularExpression( '~^User-agent: \\*\nDisallow: \\S*newsroom~', $text );
	}

	public function test_an_old_address_leads_on_in_one_step(): void {
		$this->open_session( $this->create_person( 'owner' ) );
		$first = $this->run_action(
			'seo.create_redirect',
			array(
				'path'   => home_url( '/old/' ),
				'target' => '/newer',
			)
		);
		self::assertSame( array( '/old', '/newer', 301 ), array( $first['path'], $first['target'], $first['status_code'] ) );
		// The target moves, too. Both lead to the newest address.
		$this->run_action(
			'seo.create_redirect',
			array(
				'path'   => '/newer',
				'target' => '/newest',
			)
		);
		$rows = array_column( $this->run_action( 'seo.list_redirects' )['items'], 'target', 'path' );
		self::assertSame( '/newest', $rows['/old'] );
		self::assertSame(
			'invalid_input',
			$this->run_refused(
				'seo.create_redirect',
				array(
					'path'   => '/newest',
					'target' => '/old',
				)
			)->error_code
		);
		self::assertSame(
			'invalid_input',
			$this->run_refused(
				'seo.create_redirect',
				array(
					'path'   => 'https://example.com/a',
					'target' => '/b',
				)
			)->error_code
		);
		self::assertSame(
			'invalid_input',
			$this->run_refused(
				'seo.create_redirect',
				array(
					'path'   => '/c',
					'target' => 'javascript:alert(1)',
				)
			)->error_code
		);
	}

	public function test_a_page_that_moves_takes_its_readers_along(): void {
		$this->open_session( $this->create_person( 'owner' ) );
		$GLOBALS['wp_rewrite']->set_permalink_structure( '/%category%/%post_id%/' );
		// Topics learn their address only when they are registered.
		create_initial_taxonomies();
		$path   = static fn( string $url ): string => Redirects::read_path( $url );
		$leads  = fn(): array => array_column( $this->run_action( 'seo.list_redirects', array( 'limit' => 100 ) )['items'], 'target', 'path' );
		$topics = array();
		foreach ( array( 'Harbour', 'Port' ) as $name ) {
			$topics[] = $this->run_action( 'taxonomy.create_topic', array( 'name' => $name . wp_rand() ) )['id'];
		}
		$first = $path( get_term_link( $topics[0] ) );
		wp_update_term( $topics[0], Terms::TOPIC, array( 'slug' => 'harbour-news-' . wp_rand() ) );
		clean_term_cache( $topics[0] );
		$second = $path( get_term_link( $topics[0] ) );
		self::assertSame( $second, $path( $leads()[ $first ] ) );
		$this->run_action(
			'taxonomy.merge_topics',
			array(
				'topic_ids'      => array( $topics[0] ),
				'replacement_id' => $topics[1],
			)
		);
		$this->run_jobs();
		$target = $path( get_term_link( $topics[1] ) );
		self::assertSame( array( $target, $target ), array( $path( $leads()[ $first ] ), $path( $leads()[ $second ] ) ), 'One step, never a chain.' );

		$author = $this->run_action( 'authors.create_author_profile', array( 'display_name' => 'Mira Sen ' . wp_rand() ) );
		$this->run_action(
			'authors.update_author_profile',
			array(
				'author_profile_id' => $author['id'],
				'version'           => $author['version'],
				'slug'              => 'mira-' . wp_rand(),
			)
		);
		self::assertArrayHasKey( $path( PublicAuthors::get_url( $author['slug'] ) ), $leads() );
	}

	public function test_a_removed_article_is_gone_until_it_comes_back(): void {
		$pattern = (string) get_option( 'permalink_structure' );
		$GLOBALS['wp_rewrite']->set_permalink_structure( '/%category%/%post_id%/' );
		$id   = $this->publish(
			array(
				'headline' => 'Gone',
				'content'  => self::TEXT,
			)
		);
		$path = Redirects::read_path( get_permalink( $id ) );
		$this->act( 'articles.unpublish_article', $id );
		self::assertSame( 410, self::get( RedirectRepository::class )->find_by_path( $path )['status_code'] );
		$this->act( 'articles.publish_article', $id );
		self::assertNull( self::get( RedirectRepository::class )->find_by_path( $path ) );
		$GLOBALS['wp_rewrite']->set_permalink_structure( $pattern );
	}

	public function test_missing_addresses_are_counted(): void {
		$rows = self::get( RedirectRepository::class );
		$rows->add_missing( '/lost' );
		$rows->add_missing( '/lost' );
		$rows->add_missing( '/other' );
		self::assertSame( 2, $rows->find_by_path( '/lost' )['hit_count'] );
		$rows->keep_missing( 1 );
		self::assertNull( $rows->find_by_path( '/other' ) );
		self::assertNotNull( $rows->find_by_path( '/lost' ) );
	}

	public function test_an_article_is_checked_and_repaired(): void {
		$this->open_session( $this->editor );
		$wrong = self::TEXT . '<!-- wp:heading {"level":4} --><h4 class="wp-block-heading">The dam</h4><!-- /wp:heading -->' . str_repeat( self::TEXT, 4 );
		$id    = $this->publish(
			array(
				'headline' => 'River',
				'content'  => $wrong,
			)
		);
		$view  = $this->run_action( 'seo.check_article_seo', array( 'article_id' => $id ) );
		self::assertContains( 'headings', array_column( $view['problems'], 'key' ) );
		self::assertContains( 'image', array_column( $view['problems'], 'key' ) );
		self::assertContains( 'topics', array_column( $view['problems'], 'key' ) );
		self::assertSame( str_word_count( wp_strip_all_tags( $wrong ) ) >= 400, in_array( 'key_points', array_column( $view['problems'], 'key' ), true ) );
		self::get( ArticleChecker::class )->run();
		self::assertGreaterThan( 0, array_column( $this->run_action( 'seo.get_search_health' )['checks'], 'article_count', 'key' )['headings'] );
		self::assertContains( $id, array_column( $this->run_action( 'seo.list_search_problems', array( 'filter' => array( 'check' => 'headings' ) ) )['items'], 'article_id' ) );
		$view = $this->run_action(
			'seo.repair_article_seo',
			array(
				'article_id' => $id,
				'version'    => $view['version'],
			)
		);
		self::assertNotContains( 'headings', array_column( $view['problems'], 'key' ) );
		self::assertStringContainsString( '<h2 class="wp-block-heading">The dam</h2>', get_post( $id )->post_content );
	}

	public function test_a_partner_has_an_own_address(): void {
		$this->open_session( $this->create_person( 'owner' ) );
		$feed = $this->run_action( 'seo.create_partner_feed', array( 'name' => 'News app' ) );
		$key  = basename( $feed['url'] );
		self::assertSame( $feed['id'], self::get( PartnerFeedRepository::class )->find_by_key( $key )['id'] );
		self::assertStringNotContainsString( $key, (string) wp_json_encode( self::read_rows( 'partner_feeds' ) ) );
		$this->run_action( 'seo.delete_partner_feed', array( 'feed_id' => $feed['id'] ) );
		self::assertNull( self::get( PartnerFeedRepository::class )->find_by_key( $key ) );
	}

	public function test_index_now_hears_only_about_news(): void {
		self::get( SettingsRepository::class )->update( 'search', array( 'has_index_now' => true ) );
		$id      = $this->publish(
			array(
				'headline' => 'News',
				'content'  => self::TEXT,
			)
		);
		$waiting = static fn(): array => array_column( self::read_rows( 'index_now_addresses' ), 'url' );
		self::assertSame( array( get_permalink( $id ) ), $waiting() );
		$sent    = array();
		$answer  = static function ( mixed $unused, array $request, string $url ) use ( &$sent ): array {
			$sent[] = array( $url, json_decode( $request['body'], true ) );
			return array(
				'response' => array( 'code' => 202 ),
				'headers'  => array(),
				'body'     => '',
			);
		};
		add_filter( 'pre_http_request', $answer, 10, 3 );
		self::get( IndexNow::class )->send();
		remove_filter( 'pre_http_request', $answer );
		self::assertSame( array( get_permalink( $id ) ), $sent[0][1]['urlList'] );
		self::assertSame( array(), $waiting() );
		// A changed comma is no news.
		$this->act( 'articles.update_article', $id, array( 'content' => self::TEXT . self::TEXT ) );
		self::assertSame( array(), $waiting() );
	}

	public function test_index_now_hears_about_pages_sections_and_coverage(): void {
		self::get( SettingsRepository::class )->update( 'search', array( 'has_index_now' => true ) );
		$this->open_session( $this->create_person( 'owner' ) );
		$waiting = static fn(): array => array_column( self::read_rows( 'index_now_addresses' ), 'url' );
		$empty   = static fn() => self::get( Database::class )->execute( 'DELETE FROM %i', array( self::get( Database::class )->get_table( 'index_now_addresses' ) ) );
		$page    = array(
			'post_type'   => 'page',
			'post_title'  => 'About us',
			'post_status' => 'draft',
		);
		$id      = (int) wp_insert_post( $page );
		self::assertSame( array(), $waiting() );
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => 'publish',
			)
		);
		self::assertSame( array( get_permalink( $id ) ), $waiting() );

		$ids = array_map( fn( int $number ): int => $this->publish( array( 'headline' => "News {$number}" ) ), range( 1, PageDescriber::LEAST_ARTICLES ) );
		$empty();
		wp_update_term( $this->section_id, Terms::SECTION, array( 'description' => 'Everything about the city.' ) );
		self::assertSame( array( get_term_link( $this->section_id ) ), $waiting() );
		wp_update_term( $this->create_other_section(), Terms::SECTION, array( 'description' => 'Empty.' ) );
		self::assertCount( 1, $waiting(), 'Nobody looks for an empty section.' );

		$empty();
		$package = $this->run_action( 'coverage.create_coverage_package', array( 'title' => 'Election' ) );
		$change  = fn( array $package, string $action, array $more = array() ): array => $this->run_action(
			"coverage.{$action}",
			array(
				'coverage_id' => $package['id'],
				'version'     => $package['version'],
			) + $more
		);
		$package = $change( $package, 'update_coverage_package', array( 'article_ids' => $ids ) );
		self::assertSame( array(), $waiting() );
		$package = $change( $package, 'publish_coverage_package' );
		self::assertCount( 1, $waiting() );
		self::assertStringContainsString( $package['slug'], $waiting()[0] );
	}

	public function test_a_section_can_have_short_texts_in_results(): void {
		$id = $this->publish(
			array(
				'headline' => 'News',
				'content'  => self::TEXT,
			)
		);
		self::assertSame( 'normal', $this->describe( $id )->excerpt_rule );
		self::get( SettingsRepository::class )->update( 'search', array( 'short_section_ids' => array( $this->section_id ) ) );
		self::assertSame( 'short', $this->describe( $id )->excerpt_rule );
		self::get( SettingsRepository::class )->update( 'search', array( 'quiet_section_ids' => array( $this->section_id ) ) );
		self::assertSame( 'none', $this->describe( $id )->excerpt_rule );
	}

	public function test_an_article_that_has_everything_has_no_problem(): void {
		$this->open_session( $this->create_person( 'owner' ) );
		$picture = self::create_picture( 'The bridge over the river' );
		update_post_meta( $picture, '_wp_attachment_image_alt', 'Cars cross the new bridge' );
		$meta           = (array) wp_get_attachment_metadata( $picture );
		$meta['width']  = 1600;
		$meta['height'] = 900;
		wp_update_attachment_metadata( $picture, $meta );
		$topics = array_map( fn( string $name ): int => $this->run_action( 'taxonomy.create_topic', array( 'name' => $name . wp_rand() ) )['id'], array( 'Bridge', 'River', 'Traffic' ) );
		$other  = $this->publish( array( 'headline' => 'The old ferry stops after thirty years' ) );
		$this->open_session( $this->create_person( 'owner' ) );
		$link = '<!-- wp:paragraph --><p>The <a href="' . esc_url( (string) get_permalink( $other ) ) . '">old ferry</a> stops in May.</p><!-- /wp:paragraph -->';
		$id   = $this->write(
			array(
				'headline'      => 'The new bridge over the river opens for cars in April',
				'standfirst'    => 'After three years of work, the first cars may cross the river on the twelfth of April. The ferry stops in May.',
				'content'       => str_repeat( self::TEXT, 4 ) . $link,
				'main_image_id' => $picture,
				'topic_ids'     => $topics,
			)
		)['id'];
		$this->act( 'articles.publish_article', $id );
		$view = $this->run_action( 'seo.check_article_seo', array( 'article_id' => $id ) );
		self::assertSame( array(), array_column( $view['problems'], 'text', 'key' ) );
	}

	public function test_robots_txt_names_every_news_file(): void {
		$robots = (string) apply_filters( 'robots_txt', "User-agent: *\n", true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A filter of WordPress.
		self::assertStringContainsString( 'Sitemap: ' . NewsSitemap::get_url(), $robots );
		self::assertSame( array( NewsSitemap::get_url() ), self::get( NewsSitemap::class )->list_urls() );
	}

	public function test_a_link_is_broken_after_two_tries(): void {
		$id      = $this->publish( array( 'content' => self::TEXT . '<!-- wp:paragraph --><p><a href="https://example.com/away">Report</a></p><!-- /wp:paragraph -->' ) );
		$asked   = 0;
		$answer  = static function ( mixed $unused, array $request, string $url ) use ( &$asked ): array {
			$asked += (int) str_contains( $url, 'example.com/away' );
			return array(
				'response' => array( 'code' => 404 ),
				'headers'  => array(),
				'body'     => '',
			);
		};
		$checker = self::get( LinkChecker::class );
		$find    = function () use ( $id ): array {
			$this->open_session( $this->editor );
			return array_column( $this->run_action( 'seo.check_article_seo', array( 'article_id' => $id ) )['problems'], 'key' );
		};
		add_filter( 'pre_http_request', $answer, 10, 3 );
		$checker->run();
		self::assertSame( 0, $asked );
		self::get( SettingsRepository::class )->update( 'search', array( 'checks_other_links' => true ) );
		delete_option( 'pressylo_link_check' );
		$checker->run();
		self::assertSame( 1, $asked );
		self::assertNotContains( 'broken_links', $find() );
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET checked_at = %s', "{$wpdb->prefix}pressylo_checked_links", gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Two days have passed.
		$checker->run();
		remove_filter( 'pre_http_request', $answer );
		self::assertSame( 2, $asked );
		self::assertContains( 'broken_links', $find() );
	}

	public function test_an_unreadable_sitemap_and_slow_pages_are_reported(): void {
		$result = static fn( bool $is_ok, float $seconds ): array => array(
			'is_ok'   => $is_ok,
			'seconds' => $seconds,
		);
		update_option(
			'pressylo_page_probe',
			array(
				'front'   => $result( true, 0.2 ),
				'sitemap' => $result( false, 0.1 ),
				'article' => $result( true, 3.4 ),
			)
		);
		self::assertCount( 1, PageProbe::find_problems() );
		self::assertStringContainsString( '3.4', PageProbe::find_slow_pages()[0] );
		// A server that cannot open its own pages says nothing about them.
		update_option( 'pressylo_page_probe', array( 'sitemap' => $result( false, 0.1 ) ) );
		self::assertSame( array(), PageProbe::find_problems() );
		delete_option( 'pressylo_page_probe' );
	}

	public function test_mistakes_in_the_data_are_found(): void {
		$data = $this->get_data( $this->publish( array( 'content' => self::TEXT ) ) );
		self::assertSame( '', DataMistakes::find( $data ) );
		self::assertNotSame( '', DataMistakes::find( array( 'headline' => '' ) + $data ) );
		self::assertNotSame( '', DataMistakes::find( array( 'datePublished' => '2026-12-29' ) + $data ) );
		self::assertNotSame( '', DataMistakes::find( array( 'author' => array( array( 'name' => '' ) ) ) + $data ) );
	}
}
