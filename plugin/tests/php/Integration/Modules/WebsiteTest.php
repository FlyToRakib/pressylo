<?php
/**
 * Tests of what themes get from the plugin.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use PHPUnit\Framework\Attributes\DataProvider;
use Pressylo\Modules\Articles\AddArticleDetailsJob;
use Pressylo\Modules\Articles\AddressStyle;
use Pressylo\Modules\Articles\AddressWords;
use Pressylo\Modules\Articles\ArticleDisplay;
use Pressylo\Modules\Articles\EditorialSettings;
use Pressylo\Modules\Articles\OutsideContent;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\SiteAddresses;
use Pressylo\Modules\FrontPage\SampleNewspaper;
use Pressylo\Platform\Settings\SettingsRepository;

/**
 * Lists, addresses, look and sample newspaper.
 */
final class WebsiteTest extends NewsroomTestCase {

	/**
	 * Filters before the test. Addresses add some.
	 *
	 * @var array<string, \WP_Hook>
	 */
	private array $filters;

	/**
	 * How articles are addressed before the test.
	 *
	 * @var string
	 */
	private string $pattern;

	protected function setUp(): void {
		parent::setUp();
		$this->filters = array_map( static fn( \WP_Hook $hook ): \WP_Hook => clone $hook, $GLOBALS['wp_filter'] );
		$this->pattern = (string) get_option( 'permalink_structure' );
	}

	protected function tearDown(): void {
		$GLOBALS['wp_filter'] = $this->filters;
		$GLOBALS['wp_rewrite']->set_permalink_structure( $this->pattern );
		$GLOBALS['wp_rewrite']->set_tag_base( '' );
		remove_theme_mods();
		parent::tearDown();
	}

	/**
	 * Headlines and the words in their address.
	 *
	 * @return array<string, array{string, string}>
	 */
	public static function headlines(): array {
		return array(
			'small words go'    => array( 'The bridge to the island is open', 'bridge-island-open' ),
			'too few words'     => array( 'On the road', 'on-the-road' ),
			'accents'           => array( 'Café Zürich reopens today', 'cafe-zurich-reopens-today' ),
			'at most six words' => array( 'One two three four five six seven eight', 'one-two-three-four-five-six' ),
			'Bangla'            => array( 'গোপালগঞ্জ মসজিদে মাইকিং', 'gopalgonj-mosjide-maiking' ),
			'only signs'        => array( '…!?', '' ),
		);
	}

	public function test_paid_links_are_marked(): void {
		$write = static fn( string $link ): string => "<!-- wp:paragraph --><p>{$link}</p><!-- /wp:paragraph -->";
		$print = static function ( int $id ): string {
			$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As WordPress does it on the page of an article.
			setup_postdata( $GLOBALS['post'] );
			return (string) apply_filters( 'the_content', get_post( $id )->post_content );
		};
		$id    = $this->publish( array( 'content' => $write( '<a href="https://shop.example.com/" rel="nofollow" class="pressylo-paid-link">Shop</a> <a href="https://example.com/">Free</a>' ) ) );
		self::assertTrue( self::get( PublicArticles::class )->describe( $id )['has_paid_links'] );
		$text = $print( $id );
		self::assertStringContainsString( 'rel="nofollow sponsored"', $text );
		self::assertSame( 1, substr_count( $text, 'sponsored' ) );

		$id = $this->publish(
			array(
				'content'      => $write( '<a href="https://example.com/">Buy</a> <a href="' . home_url( '/about/' ) . '">We</a>' ),
				'is_sponsored' => true,
			)
		);
		self::assertSame( 1, substr_count( $print( $id ), 'rel="sponsored"' ) );
		wp_reset_postdata();
	}

	#[DataProvider( 'headlines' )]
	public function test_chooses_words_for_the_address( string $headline, string $expected ): void {
		self::assertSame( $expected, AddressWords::create( $headline ) );
	}

	public function test_an_address_has_section_number_and_words(): void {
		$addresses = self::get( SiteAddresses::class );
		$addresses->change_style( AddressStyle::SectionNumberWords );
		$addresses->register();
		$section = get_term( $this->section_id, 'category' );
		self::assertInstanceOf( \WP_Term::class, $section );
		$id    = $this->publish();
		$words = get_post_field( 'post_name', $id );

		self::assertStringStartsWith( 'new-bridge-opens', $words );
		self::assertSame( home_url( "/{$section->slug}/{$id}/{$words}/" ), get_permalink( $id ) );
		self::assertSame( home_url( "/{$section->slug}/" ), get_category_link( $section ) );
		self::assertSame( home_url( "/{$section->slug}/{$id}/{$words}/" ), pressylo_get_article( $id )['url'] );
		$short = home_url( "/{$section->slug}/{$id}" );
		self::assertSame( $short, wp_get_shortlink( $id ) );
		$links = array_column( pressylo_get_share_links( $id ), 'url', 'network' );
		self::assertStringEndsWith( rawurlencode( $short ), $links['whatsapp'] );
		self::assertStringContainsString( rawurlencode( get_permalink( $id ) ), $links['facebook'] );
	}

	public function test_the_second_page_of_a_section_is_not_an_article(): void {
		$addresses = self::get( SiteAddresses::class );
		$addresses->change_style( AddressStyle::SectionNumberWords );
		$addresses->register();
		$ask = static fn( array $wanted ): array => apply_filters( 'request', $wanted );
		self::assertEquals(
			array(
				'category_name' => 'country/north',
				'paged'         => '2',
			),
			$ask(
				array(
					'category_name' => 'country/north/page',
					'p'             => '2',
				)
			)
		);
		self::assertSame(
			array( 'p' => '2' ),
			$ask(
				array(
					'category_name' => 'country/north',
					'p'             => '2',
					'name'          => 'new-bridge',
				)
			)
		);
	}

	public function test_the_months_of_all_articles_are_remembered(): void {
		$this->publish();
		$block = array(
			'blockName'    => 'core/archives',
			'attrs'        => array(),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
		$first = render_block( $block );
		self::assertStringContainsString( '<li>', $first );
		$before = $GLOBALS['wpdb']->num_queries;
		self::assertSame( $first, render_block( $block ) );
		self::assertLessThanOrEqual( $before + 2, $GLOBALS['wpdb']->num_queries );
	}

	public function test_an_older_month_comes_and_goes_at_once(): void {
		$this->publish();
		$read = static fn(): string => render_block(
			array(
				'blockName'    => 'core/archives',
				'attrs'        => array(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$old  = (string) get_month_link( 2019, 3 );
		self::assertStringNotContainsString( esc_url( $old ), $read() );

		$id = wp_insert_post(
			array(
				'post_title'   => 'An old bridge',
				'post_content' => 'It was opened long ago.',
				'post_status'  => 'publish',
				'post_date'    => '2019-03-05 10:00:00',
			)
		);
		self::assertStringContainsString( esc_url( $old ), $read() );

		wp_update_post(
			array(
				'ID'            => $id,
				'post_date'     => '2018-07-05 10:00:00',
				'post_date_gmt' => '2018-07-05 10:00:00',
				'edit_date'     => true,
			)
		);
		self::assertStringNotContainsString( esc_url( $old ), $read() );
		self::assertStringContainsString( esc_url( (string) get_month_link( 2018, 7 ) ), $read() );

		wp_delete_post( $id, true );
		self::assertStringNotContainsString( esc_url( (string) get_month_link( 2018, 7 ) ), $read() );
	}

	public function test_years_of_the_archive_are_written_in_the_script_of_the_site(): void {
		$write = static fn(): string => get_archives_link( 'https://example.com/date/2026/10/', 'October 2026', 'html', '', '&nbsp;(12)&#8217;' );
		self::assertStringContainsString( "<a href='https://example.com/date/2026/10/'>October 2026</a>&nbsp;(12)", $write() );
		add_filter( 'pre_determine_locale', static fn(): string => 'bn_BD' );
		self::assertStringContainsString( "<a href='https://example.com/date/2026/10/'>October ২০২৬</a>&nbsp;(১২)&#8217;", $write() );
	}

	public function test_readers_get_only_what_is_public(): void {
		$id = $this->publish();
		self::assertSame( array( $id ), pressylo_get_latest_articles() );
		self::assertSame( array( $id ), pressylo_get_latest_articles( array( 'section_id' => $this->section_id ) ) );
		self::assertSame( 'New bridge opens', pressylo_get_article( $id )['headline'] );
		self::assertSame( array( $id ), pressylo_get_front_page()['zones']['lead_story']['articles'] ?? array() );
		self::assertNotSame( array(), pressylo_get_byline( $id ) );

		$this->act( 'articles.unpublish_article', $id );
		self::assertSame( array(), pressylo_get_latest_articles() );
		self::assertSame( array(), pressylo_get_article( $id ) );
		self::assertArrayNotHasKey( 'lead_story', pressylo_get_front_page()['zones'] );
	}

	public function test_pages_of_an_older_newspaper_work_before_everything_is_prepared(): void {
		global $wpdb;
		$writer = $this->create_person( 'reporter' );
		$now    = gmdate( 'Y-m-d H:i:s' );
		// As before Pressylo: no hook tells about it.
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- See above.
			$wpdb->posts,
			array(
				'post_author'       => $writer->ID,
				'post_title'        => 'An old bridge',
				'post_name'         => 'an-old-bridge',
				'post_content'      => 'It stood here before.',
				'post_status'       => 'publish',
				'post_type'         => 'post',
				'post_date'         => $now,
				'post_date_gmt'     => $now,
				'post_modified'     => $now,
				'post_modified_gmt' => $now,
			)
		);
		$id = (int) $wpdb->insert_id;
		try {
			delete_option( 'pressylo_old_articles_prepared' );
			self::assertSame( array( $id ), $this->open_author_page( $writer ), 'WordPress answers until then.' );
			self::assertSame( array(), $this->open_author_page( $this->create_person( 'reporter' ) ), 'An account without articles stays unknown.' );
			AddArticleDetailsJob::remember_finished();
			self::assertSame( array(), $this->open_author_page( $writer ), 'Everything is prepared, so there is no such author.' );
		} finally {
			wp_delete_post( $id, true );
			AddArticleDetailsJob::remember_finished();
		}
	}

	/**
	 * Articles on the page of an account.
	 *
	 * @return list<int>
	 */
	private function open_author_page( \WP_User $user ): array {
		return $this->open_list( array( 'author' => $user->ID ) );
	}

	/**
	 * Articles of a list for readers.
	 *
	 * @param array<string, mixed> $wanted As WordPress reads it from the address.
	 * @return list<int>
	 */
	private function open_list( array $wanted ): array {
		$before                  = $GLOBALS['wp_the_query'];
		$query                   = new \WP_Query();
		$GLOBALS['wp_the_query'] = $query;
		try {
			$query->query( $wanted );
			return array_map( static fn( \WP_Post $post ): int => $post->ID, array_values( $query->posts ) );
		} finally {
			$GLOBALS['wp_the_query'] = $before;
		}
	}

	public function test_no_article_stands_twice_on_the_front_page(): void {
		for ( $number = 1; $number <= 12; $number++ ) {
			$this->publish( array( 'headline' => "Story {$number}" ) );
		}
		$ids = array_merge( ...array_values( array_column( pressylo_get_front_page()['zones'], 'articles' ) ) );
		self::assertCount( 12, $ids );
		self::assertSame( $ids, array_values( array_unique( $ids ) ) );
	}

	public function test_headings_get_a_place_to_jump_to(): void {
		$html = ArticleDisplay::add_heading_ids( '<h2>The way</h2><p>Text</p><h2>The way</h2><h2 id="own">Own</h2>' );
		self::assertSame( 3, preg_match_all( '/<h2[^>]* id="([^"]+)"/', $html, $found ) );
		self::assertCount( 3, array_unique( $found[1] ) );
		self::assertContains( 'own', $found[1] );
	}

	public function test_the_look_is_checked_and_saved(): void {
		$this->sign_in();
		self::assertSame( '#b80000', strtolower( pressylo_get_brand()['accent_color'] ) );
		$saved = $this->run_action( 'front_page.update_appearance', array( 'values' => array( 'accent_color' => '#0b4f9e' ) ) );
		self::assertSame( '#0b4f9e', ( (array) $saved['values'] )['accent_color'] );
		self::assertSame( '#0b4f9e', pressylo_get_brand()['accent_color'] );
		self::assertSame( 'invalid_input', $this->run_refused( 'front_page.update_appearance', array( 'values' => array( 'accent_color' => '#ffff00' ) ) )->error_code );
		self::assertSame( 'invalid_input', $this->run_refused( 'front_page.update_appearance', array( 'values' => array( 'masthead_style' => 'upside_down' ) ) )->error_code );
	}

	public function test_the_title_of_an_article_has_three_sizes(): void {
		$this->sign_in();
		self::assertStringContainsString( '--pressylo-daily-title-size:' . PRESSYLO_DAILY_TITLE_SIZES['normal'] . ';', pressylo_daily_write_variables() );
		foreach ( PRESSYLO_DAILY_TITLE_SIZES as $name => $size ) {
			$this->run_action( 'front_page.update_appearance', array( 'values' => array( 'article_title_size' => $name ) ) );
			self::assertStringContainsString( "--pressylo-daily-title-size:{$size};", pressylo_daily_write_variables() );
		}
		self::assertSame( 'invalid_input', $this->run_refused( 'front_page.update_appearance', array( 'values' => array( 'article_title_size' => 'huge' ) ) )->error_code );
	}

	public function test_the_sample_newspaper_comes_and_goes(): void {
		$this->publish();
		$before   = self::find_all_articles();
		$pictures = array_sum( (array) wp_count_attachments() );
		$sample   = self::get( SampleNewspaper::class );
		$total    = $sample->count_articles();
		for ( $number = 0; $number < $total; $number++ ) {
			$sample->add_article( $number );
		}
		$sample->add_article( 0 );
		self::assertSame( $total + count( $before ), (int) wp_count_posts()->publish );
		$zones = pressylo_get_front_page()['zones'];
		foreach ( array( 'lead_story', 'top_stories', 'latest', 'live_now', 'section_row_1', 'video', 'audio', 'opinion', 'in_depth' ) as $zone ) {
			self::assertNotSame( array(), $zones[ $zone ]['articles'] ?? array(), $zone );
		}
		$rounds = 0;
		while ( $sample->remove( 50 ) > 0 && $rounds < 20 ) {
			++$rounds;
		}
		self::assertSame( $before, self::find_all_articles() );
		self::assertSame( $pictures, array_sum( (array) wp_count_attachments() ) );
	}

	public function test_a_fact_check_says_its_result(): void {
		$id      = $this->publish(
			array(
				'story_format'  => 'fact_check',
				'format_fields' => array(
					'claim'   => 'The bridge fell',
					'verdict' => 'mostly_false',
				),
			)
		);
		$article = pressylo_get_article( $id );
		self::assertSame( 'Mostly false', $article['verdict'] );
		self::assertSame( 'The bridge fell', $article['format_fields']['claim'] );
		self::assertSame( '', pressylo_get_article( $this->publish() )['verdict'] );
	}


	public function test_an_exclusive_article_has_a_label(): void {
		self::assertSame( 'Exclusive', pressylo_get_article( $this->publish( array( 'is_exclusive' => true ) ) )['label'] );
	}

	public function test_outside_content_waits_for_a_click(): void {
		$frame = '<iframe src="https://www.youtube.com/embed/abc"></iframe>';
		$url   = 'https://www.youtube.com/watch?v=abc';
		self::assertSame( $frame, apply_filters( 'embed_oembed_html', $frame, $url, array(), 0 ) );
		self::get( SettingsRepository::class )->update( EditorialSettings::SECTION, array( 'loads_outside_after_click' => true ) );
		$box = (string) apply_filters( 'embed_oembed_html', $frame, $url, array(), 0 );
		self::assertStringContainsString( 'Load from YouTube', $box );
		self::assertStringContainsString( "<template>{$frame}</template>", $box );
		self::assertStringContainsString( $url, $box );
		// What loads nothing stays, and so does our own content.
		self::assertSame( '<a href="https://example.com/">Text</a>', OutsideContent::wrap( '<a href="https://example.com/">Text</a>', 'https://example.com/' ) );
		self::assertSame( $frame, OutsideContent::wrap( $frame, home_url( '/article/' ) ) );
	}

	public function test_a_search_can_have_days(): void {
		$id  = $this->publish();
		$ask = fn( array $days ): array => $this->open_list( array( 's' => 'bridge' ) + $days );
		$day = static fn( string $when ): string => (string) wp_date( 'Y-m-d', strtotime( $when ) );
		self::assertSame( array( $id ), $ask( array() ) );
		self::assertSame(
			array( $id ),
			$ask(
				array(
					'from_day'  => $day( '-1 day' ),
					'until_day' => $day( '+1 day' ),
				)
			)
		);
		self::assertSame( array(), $ask( array( 'until_day' => $day( '-2 days' ) ) ) );
		self::assertSame( array(), $ask( array( 'from_day' => $day( '+2 days' ) ) ) );
		self::assertSame( array( $id ), $ask( array( 'from_day' => 'nonsense' ) ) );
	}

	/**
	 * All public articles.
	 *
	 * @return int[]
	 */
	private static function find_all_articles(): array {
		return get_posts(
			array(
				'fields'      => 'ids',
				'numberposts' => -1,
			)
		);
	}
}
