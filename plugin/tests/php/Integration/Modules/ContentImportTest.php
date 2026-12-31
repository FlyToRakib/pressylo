<?php
/**
 * Tests of the import.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Articles\BlockText;
use Pressylo\Modules\ContentImport\FeedReader;
use Pressylo\Modules\ContentImport\JsonReader;
use Pressylo\Modules\ContentImport\SensitiveWords;
use Pressylo\Modules\ContentImport\TextOverlap;

/**
 * What comes from outside becomes a draft, and goes online only after every check.
 */
final class ContentImportTest extends NewsroomTestCase {

	private const TEXT = 'The market by the river sells fish, rice and fruit every morning. Traders come by boat long before the sun rises. They say that the new landing place makes their work easier, because nobody has to carry baskets through the mud. The council wants to add lamps and a roof next spring. Many families in the village live from this market and look forward to the change.';

	/**
	 * Answers of other servers by address.
	 *
	 * @var array<string, string>
	 */
	private array $pages = array();

	protected function setUp(): void {
		parent::setUp();
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
		$this->open_session( $this->create_person( 'owner' ), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		parent::tearDown();
	}

	/**
	 * Answers like other servers.
	 *
	 * @param mixed                $unused  Nothing.
	 * @param array<string, mixed> $request The request.
	 * @param string               $url     Its address.
	 * @return array<string, mixed>
	 */
	public function answer( mixed $unused, array $request, string $url ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassBeforeLastUsed -- The filter gives it.
		return array(
			'response' => array(
				'code'    => isset( $this->pages[ $url ] ) ? 200 : 404,
				'message' => '',
			),
			'headers'  => array(),
			'body'     => $this->pages[ $url ] ?? '',
			'cookies'  => array(),
		);
	}

	private function create_source( array $input = array(), bool $is_trusted = false ): array {
		$source = $this->run_action(
			'content_import.create_import_source',
			$input + array(
				'source_type' => 'app',
				'name'        => 'City desk app',
				'rights'      => 'own',
				'rules'       => array( 'section_id' => $this->section_id ),
			)
		);
		return $is_trusted ? $this->run_action(
			'content_import.trust_import_source',
			array(
				'source_id'  => $source['id'],
				'version'    => $source['version'],
				'is_trusted' => true,
			)
		) + $source : $source;
	}

	/**
	 * Sends an article and waits for the background.
	 *
	 * @param array<string, mixed> $source The source.
	 * @param array<string, mixed> $input  Other values.
	 * @return array<string, mixed> The item afterwards.
	 */
	private function submit( array $source, array $input = array() ): array {
		$item = $this->run_action(
			'content_import.submit_item',
			$input + array(
				'source_id'   => $source['id'],
				'external_id' => 'a-1',
				'headline'    => 'A roof for the river market',
				'body'        => '<p>' . self::TEXT . '</p>',
				'source_urls' => array( 'https://example.com/council' ),
			)
		);
		$this->run_jobs();
		return $this->run_action( 'content_import.get_submitted_item', array( 'item_id' => $item['id'] ) );
	}

	public function test_an_article_becomes_a_draft_once(): void {
		$source = $this->create_source();
		$item   = $this->submit( $source );
		self::assertSame( 'draft', $item['status'], $item['wait_reason'] );
		$article = $this->read( $item['article_id'] );
		self::assertSame( array( 'A roof for the river market', 'draft' ), array( $article['headline'], get_post_status( $item['article_id'] ) ) );
		self::assertStringContainsString( '<!-- wp:paragraph -->', get_post( $item['article_id'] )->post_content );
		self::assertSame( $item['id'], $this->submit( $source )['id'] );
		self::assertCount( 1, self::read_rows( 'imported_items' ) );
	}

	public function test_a_trusted_source_publishes_and_the_article_waits_for_a_look(): void {
		$source = $this->create_source( array(), true );
		$item   = $this->submit( $source );
		self::assertSame( 'published', $item['status'], $item['wait_reason'] );
		self::assertSame( 'publish', get_post_status( $item['article_id'] ) );
		self::assertTrue( $this->read( $item['article_id'] )['needs_review'] );

		$again = $this->submit(
			$source,
			array(
				'external_id' => 'a-2',
				'headline'    => 'A roof for the river market soon',
			)
		);
		self::assertSame( 'waiting', $again['status'] );
		self::assertSame( 'draft', get_post_status( $again['article_id'] ) );
	}

	public function test_a_copy_names_its_original_and_disturbs_no_reader(): void {
		$item    = $this->submit( $this->create_source( array(), true ), array( 'original_url' => 'https://example.com/story' ) );
		$article = $this->read( $item['article_id'] );
		self::assertSame( 'https://example.com/story', ( (array) $article['search_settings'] )['original_url'] );
		self::assertSame( 'off', $article['push_mode'] );
	}

	public function test_editors_of_the_section_hear_of_what_waits(): void {
		$owner  = wp_get_current_user();
		$other  = $this->open_limited_session( $this->create_other_section() );
		$editor = $this->open_limited_session( $this->section_id );
		$this->open_session( $owner, true );
		$this->change_session( array( 'confirmed_at' => time() ) );
		$item = $this->submit( $this->create_source( array(), true ), array( 'body' => 'Only a few words.' ) );
		self::assertSame( 'waiting', $item['status'] );
		self::assertContains( 'content_import.item_waits', self::list_messages( $editor ) );
		self::assertNotContains( 'content_import.item_waits', self::list_messages( $other ) );
	}

	public function test_every_check_can_stop_an_article(): void {
		$source = $this->create_source( array( 'hourly_limit' => 100 ), true );
		$cases  = array(
			'short'     => array( 'body' => 'Only a few words.' ),
			'no source' => array( 'source_urls' => array() ),
			'sensitive' => array( 'body' => self::TEXT . ' Then came the news of a murder.' ),
			'by ai'     => array( 'is_ai_written' => true ),
		);
		foreach ( $cases as $name => $input ) {
			$item = $this->submit(
				$source,
				$input + array(
					'external_id' => $name,
					'headline'    => ucfirst( $name ) . ' ' . md5( $name ),
				)
			);
			self::assertSame( 'waiting', $item['status'], $name );
			self::assertNotSame( '', $item['wait_reason'], $name );
			self::assertSame( 'draft', get_post_status( $item['article_id'] ), $name );
		}
		$taken = $this->run_action( 'content_import.accept_imported_item', array( 'item_id' => $item['id'] ) );
		self::assertSame( 'draft', $taken['status'] );
		self::assertSame( 'skipped', $this->run_action( 'content_import.skip_imported_item', array( 'item_id' => $item['id'] ) )['status'] );
	}

	public function test_limits_and_the_stop_button(): void {
		$source = $this->create_source( array( 'hourly_limit' => 1 ), true );
		self::assertSame( 'published', $this->submit( $source )['status'] );
		$second = $this->submit(
			$source,
			array(
				'external_id' => 'a-2',
				'headline'    => 'Children plant hundreds of trees',
			)
		);
		self::assertSame( 'waiting', $second['status'] );
		self::assertSame( 1, $this->run_action( 'content_import.stop_automatic_publishing' )['stopped_count'] );
		self::assertFalse( $this->run_action( 'content_import.list_import_sources' )['sources'][0]['is_trusted'] );
	}

	public function test_texts_of_others_are_only_ideas(): void {
		$source = $this->create_source( array( 'rights' => 'facts_only' ) );
		$item   = $this->submit( $source, array( 'original_url' => 'https://example.com/story' ) );
		self::assertSame( array( 'idea', 0 ), array( $item['status'], $item['article_id'] ) );
		$taken = $this->run_action( 'content_import.accept_imported_item', array( 'item_id' => $item['id'] ) );
		$text  = get_post( $taken['article_id'] )->post_content;
		self::assertStringContainsString( 'https://example.com/story', $text );
		self::assertStringNotContainsString( 'landing place', $text );
		$error = $this->run_refused(
			'content_import.trust_import_source',
			array(
				'source_id'  => $source['id'],
				'version'    => $source['version'],
				'is_trusted' => true,
			)
		);
		self::assertSame( 'no_rights', $error->error_code );
	}

	public function test_a_feed_is_read(): void {
		$url                 = 'https://example.com/feed.xml';
		$day                 = gmdate( DATE_RSS );
		$this->pages[ $url ] = '<?xml version="1.0"?><rss version="2.0"><channel><title>Agency</title>'
			. "<item><guid>n1</guid><title>Boats race on the lake</title><link>https://example.com/n1</link><pubDate>{$day}</pubDate><description>&lt;p&gt;Forty boats.&lt;/p&gt;</description></item>"
			. "<item><guid>n2</guid><title>Horoscope of the week</title><link>https://example.com/n2</link><pubDate>{$day}</pubDate><description>Stars.</description></item>"
			. '<item><guid>n3</guid><title>Very old</title><link>https://example.com/n3</link><pubDate>Mon, 01 Jan 2024 10:00:00 +0000</pubDate><description>Old.</description></item></channel></rss>';
		$source              = $this->create_source(
			array(
				'source_type' => 'feed',
				'url'         => $url,
				'rights'      => 'licensed',
				'rules'       => array( 'refused_words' => array( 'horoscope' ) ),
			)
		);
		$this->run_action( 'content_import.run_import_source', array( 'source_id' => $source['id'] ) );
		$this->run_jobs();
		$items = $this->run_action( 'content_import.list_imported_items' )['items'];
		self::assertSame( array( array( 'Boats race on the lake', 'draft' ) ), array_map( static fn( array $item ): array => array( $item['title'], $item['status'] ), $items ) );

		$this->pages = array();
		$answer      = $this->run_action( 'content_import.run_import_source', array( 'source_id' => $source['id'] ) );
		self::assertNotSame( '', $answer['problem'] );
	}

	public function test_a_key_of_an_app_can_only_send(): void {
		$this->create_source();
		self::assertSame( array( 'submit_items' ), $this->run_action( 'api.list_api_keys' )['keys'][0]['permissions'] );
	}

	public function test_readers_understand_different_data(): void {
		$feed = FeedReader::read( '<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom"><title>A</title><entry><id>x1</id><title>Hello</title><link href="https://example.com/x1"/><updated>2026-01-01T10:00:00Z</updated><content type="html">&lt;p&gt;Text&lt;/p&gt;</content></entry></feed>' );
		self::assertSame( array( 'x1', 'Hello' ), array( $feed[0]['external_id'], $feed[0]['headline'] ) );
		$json = JsonReader::read(
			'{"data":{"items":[{"nr":7,"texts":{"title":"Hello"},"content":"Text","tags":"a, b"},{"texts":{}}]}}',
			array(
				'list_path' => 'data.items',
				'paths'     => array(
					'external_id' => 'nr',
					'headline'    => 'texts.title',
					'body'        => 'content',
					'topics'      => 'tags',
				),
			)
		);
		self::assertCount( 1, $json );
		self::assertSame( array( '7', 'Hello', 'Text', array( 'a', 'b' ) ), array( $json[0]['external_id'], $json[0]['headline'], $json[0]['body'], $json[0]['topics'] ) );
	}

	public function test_only_safe_text_becomes_blocks(): void {
		$blocks = BlockText::create( '<h2>Title</h2><p onclick="x()">One <strong>two</strong><script>bad()</script></p><ul><li>Three</li></ul><iframe src="https://example.com"></iframe>[gallery]' );
		self::assertSame( array( 'core/heading', 'core/paragraph', 'core/list' ), array_values( array_filter( array_column( parse_blocks( $blocks ), 'blockName' ) ) ) );
		foreach ( array( 'onclick', 'bad()', 'iframe', 'gallery' ) as $word ) {
			self::assertStringNotContainsString( $word, $blocks );
		}
		self::assertCount( 2, array_filter( array_column( parse_blocks( BlockText::create( "One.\n\nTwo." ) ), 'blockName' ) ) );
	}

	public function test_copies_and_sensitive_words(): void {
		self::assertGreaterThan( 0.9, TextOverlap::measure( '<p>' . self::TEXT . '</p>', self::TEXT ) );
		self::assertSame( 0.0, TextOverlap::measure( '<p>Something completely different happened today in the hills near the old town.</p>', self::TEXT ) );
		self::assertSame( 0.0, TextOverlap::measure( '<blockquote><p>' . self::TEXT . '</p></blockquote><p>He said it in the hall.</p>', self::TEXT ) );
		self::assertSame( '', SensitiveWords::find( self::TEXT ) );
		self::assertSame( 'murder', SensitiveWords::find( 'A Murder in the city' ) );
	}

	public function test_an_editor_of_another_section_sees_no_imported_article(): void {
		$source = $this->create_source();
		$item   = $this->submit( $source );
		self::assertGreaterThan( 0, $item['article_id'] );
		$this->open_limited_session( $this->create_other_section() );
		self::assertSame( array(), $this->run_action( 'content_import.list_imported_items' )['items'] );
		self::assertSame( 'not_found', $this->run_refused( 'content_import.skip_imported_item', array( 'item_id' => $item['id'] ) )->error_code );
		self::assertSame( 'not_found', $this->run_refused( 'content_import.accept_imported_item', array( 'item_id' => $item['id'] ) )->error_code );
		$this->open_limited_session( $this->section_id );
		self::assertSame( array( $item['id'] ), array_column( $this->run_action( 'content_import.list_imported_items' )['items'], 'id' ) );
	}
}
