<?php
/**
 * Tests of AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Ai\AiText;
use Pressylo\Modules\Ai\ContentAdditions;
use ZipArchive;

/**
 * The service is only pretended. What counts is what we send, what we accept
 * and what we save.
 */
final class AiTest extends NewsroomTestCase {

	private const TEXT = '<!-- wp:paragraph --><p>The old bridge over the river opened again on Monday after three years of work. Mayor Karim Uddin cut a red ribbon while about two hundred people watched from both sides of the water.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>The city paid four million for the work. Cars may use it from Tuesday, and buses follow one week later when the new stops are ready.</p><!-- /wp:paragraph -->';

	/**
	 * What the service answers next. The last one stays.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $answers = array();

	/**
	 * What was sent.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $requests = array();

	/**
	 * Pages of the internet.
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
		delete_option( 'pressylo_ai_settings' );
		delete_option( 'pressylo_ai_archive_repair' );
		parent::tearDown();
	}

	/**
	 * Answers like the service, or like a website.
	 *
	 * @param mixed                $unused  Nothing.
	 * @param array<string, mixed> $request The request.
	 * @param string               $url     Its address.
	 * @return array<string, mixed>
	 */
	public function answer( mixed $unused, array $request, string $url ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassBeforeLastUsed -- The filter gives it.
		$code = 200;
		if ( str_starts_with( $url, 'https://api.anthropic.com/' ) ) {
			$this->requests[] = json_decode( $request['body'], true ) + array( 'key' => $request['headers']['x-api-key'] ?? '' );
			$answer           = count( $this->answers ) > 1 ? array_shift( $this->answers ) : ( $this->answers[0] ?? array() );
			$code             = $answer['code'] ?? 200;
			$body             = (string) wp_json_encode( $answer['body'] ?? self::say( 'Hello' ) );
		} else {
			$body = $this->pages[ $url ] ?? '';
			$code = isset( $this->pages[ $url ] ) ? 200 : 404;
		}
		return array(
			'response' => array(
				'code'    => $code,
				'message' => '',
			),
			'headers'  => array(),
			'body'     => $body,
			'cookies'  => array(),
		);
	}

	/**
	 * An answer with words.
	 *
	 * @param string $text The words.
	 * @return array<string, mixed>
	 */
	private static function say( string $text ): array {
		return array(
			'model'       => 'claude-sonnet-5-6',
			'stop_reason' => 'end_turn',
			'content'     => array(
				array(
					'type' => 'text',
					'text' => $text,
				),
			),
			'usage'       => array(
				'input_tokens'  => 1000,
				'output_tokens' => 100,
			),
		);
	}

	/**
	 * What the service will answer.
	 *
	 * @param array<string, mixed> ...$data Values, one for each question.
	 */
	private function expect( array ...$data ): void {
		$this->requests = array();
		$this->answers  = array_map( static fn( array $values ): array => array( 'body' => self::say( (string) wp_json_encode( $values ) ) ), $data );
	}

	/**
	 * The service wants to use a tool.
	 *
	 * @param string               $name  The tool.
	 * @param array<string, mixed> $input Its input.
	 * @return array<string, mixed>
	 */
	private static function use_tool( string $name, array $input ): array {
		return array(
			'body' => array(
				'stop_reason' => 'tool_use',
				'content'     => array(
					array(
						'type'  => 'tool_use',
						'id'    => 'call_' . $name,
						'name'  => $name,
						'input' => $input,
					),
				),
			) + self::say( '' ),
		);
	}

	/**
	 * Connects the service.
	 *
	 * @param array<string, mixed> $settings Decisions of the owner.
	 */
	private function connect( array $settings = array() ): void {
		$this->run_action(
			'ai.connect_ai_provider',
			array(
				'provider' => 'anthropic',
				'keys'     => array(
					array(
						'name'  => 'key',
						'value' => 'example-key',
					),
				),
			)
		);
		if ( $settings ) {
			$this->run_action(
				'platform.update_settings',
				array(
					'section' => 'ai',
					'values'  => $settings,
				)
			);
		}
		$this->requests = array();
	}

	/**
	 * A draft with a real text.
	 *
	 * @param array<string, mixed> $input Other values.
	 * @return array<string, mixed>
	 */
	private function write_text( array $input = array() ): array {
		return $this->write(
			$input + array(
				'headline' => 'Bridge opens after three years',
				'content'  => self::TEXT,
			)
		);
	}

	public function test_the_key_is_checked_and_never_shown(): void {
		$this->answers = array(
			array(
				'code' => 401,
				'body' => array( 'error' => array( 'message' => 'invalid x-api-key' ) ),
			),
		);
		$wrong         = array(
			'provider' => 'anthropic',
			'keys'     => array(
				array(
					'name'  => 'key',
					'value' => 'wrong-key',
				),
			),
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'ai.connect_ai_provider', $wrong )->error_code );
		self::assertFalse( $this->run_action( 'ai.get_ai_state' )['is_connected'] );
		self::assertSame( 'ai_not_connected', $this->run_refused( 'ai.suggest_headlines', array( 'article_id' => $this->write_text()['id'] ) )->error_code );

		$this->answers = array();
		$this->connect();
		$all = (string) wp_json_encode( $this->run_action( 'ai.list_ai_providers' ) );
		self::assertStringNotContainsString( 'example-key', $all );
		self::assertStringNotContainsString( 'example-key', (string) wp_json_encode( self::read_rows( 'connected_accounts' ) ) );
		self::assertTrue( $this->run_action( 'ai.get_ai_state' )['is_connected'] );
		self::assertTrue( $this->run_action( 'ai.test_ai_provider' )['is_working'] );

		$this->run_action( 'ai.disconnect_ai_provider' );
		self::assertFalse( $this->run_action( 'ai.get_ai_state' )['is_connected'] );
	}

	public function test_help_with_writing_changes_nothing(): void {
		$this->connect(
			array(
				'house_style' => 'Write numbers up to twelve as words.',
				'word_rules'  => array(
					array(
						'use'   => 'climate crisis',
						'avoid' => 'climate change',
					),
				),
			)
		);
		$article = $this->write_text();
		$this->expect( array( 'headlines' => array( 'Old bridge carries cars again', '<b>Bridge</b> is back', '' ) ) );
		$found = $this->run_action( 'ai.suggest_headlines', array( 'article_id' => $article['id'] ) );
		self::assertSame( array( 'Old bridge carries cars again', 'Bridge is back' ), $found['headlines'] );
		$sent = $this->requests[0];
		self::assertSame( 'example-key', $sent['key'] );
		self::assertArrayNotHasKey( 'temperature', $sent );
		$text = (string) wp_json_encode( $sent );
		self::assertStringContainsString( 'cut a red ribbon', $text );
		self::assertStringContainsString( 'Write numbers up to twelve as words.', $text );
		self::assertStringContainsString( 'climate crisis', $text );
		self::assertSame( $article['headline'], $this->read( $article['id'] )['headline'] );
		self::assertSame( $article['version'], $this->read( $article['id'] )['version'] );

		$usage = $this->run_action( 'ai.get_ai_usage' );
		self::assertGreaterThan( 0, $usage['spent'] );
		self::assertSame( 20.0, $usage['limit'] );

		// An answer in the wrong form is asked for once more, then we say so.
		$this->expect( array( 'something' => 'else' ) );
		self::assertSame( 'ai_unusable', $this->run_refused( 'ai.suggest_headlines', array( 'article_id' => $article['id'] ) )->error_code );
		self::assertCount( 2, $this->requests );
	}

	public function test_limits_and_embargo_hold(): void {
		$this->connect( array( 'levels' => array( 'writing_help' => 'off' ) ) );
		$id = $this->write_text()['id'];
		self::assertSame( 'ai_off', $this->run_refused( 'ai.suggest_headlines', array( 'article_id' => $id ) )->error_code );
		self::assertNotContains( 'writing_help', $this->run_action( 'ai.get_ai_state' )['tasks'] );

		$secret = $this->write_text( array( 'embargo_until' => gmdate( 'Y-m-d\TH:i:s\Z', time() + DAY_IN_SECONDS ) ) )['id'];
		$this->run_refused( 'ai.prepare_article', array( 'article_id' => $secret ) );
		self::assertSame( array(), $this->requests, 'A text under embargo was sent.' );

		$this->run_action(
			'platform.update_settings',
			array(
				'section' => 'ai',
				'values'  => array( 'monthly_limit' => 0.001 ),
			)
		);
		$this->expect( array( 'social_headline' => 'A' ) + array_fill_keys( array( 'facebook', 'x', 'push_text', 'newsletter' ), 'B' ) );
		$this->run_action( 'ai.write_social_texts', array( 'article_id' => $id ) );
		self::assertSame( 'ai_limit', $this->run_refused( 'ai.write_social_texts', array( 'article_id' => $id ) )->error_code );
		self::assertCount( 1, $this->requests );
	}

	public function test_suggestions_are_real_and_can_be_undone(): void {
		$this->connect();
		$old     = $this->publish( array( 'headline' => 'Bridge closes for repairs' ) );
		$topic   = (int) wp_insert_term( 'Traffic ' . bin2hex( random_bytes( 3 ) ), 'post_tag' )['term_id'];
		$article = $this->write_text(
			array(
				'main_section_id' => $this->section_id,
				'content'         => str_repeat( self::TEXT, 5 ),
			)
		);
		$this->expect(
			array(
				'topic_ids'          => array( $topic, 999999 ),
				'slug'               => 'Bridge Opens Again',
				'search_title'       => 'City bridge open for cars again',
				'search_description' => 'The bridge over the river is open again after three years. Cars may use it from Tuesday, buses follow a week later.',
				'front_headline'     => 'The bridge is back',
				'social_headline'    => 'Finally: the bridge is back',
				'push_text'          => 'Cars may use it from Tuesday.',
				'ad_mode'            => 'all',
				'key_points'         => array( 'Cars may use the bridge from Tuesday.', 'The city paid four million.' ),
				'links'              => array(
					array(
						'article_id' => $old,
						'words'      => 'three years of work',
					),
					array(
						'article_id' => 999999,
						'words'      => 'red ribbon',
					),
					array(
						'article_id' => $old,
						'words'      => 'words that are not there',
					),
				),
				'new_topics'         => array( 'Bridges', strtoupper( (string) get_term( $topic )->name ) ),
				'photo_words'        => 'bridge river',
				'sensitive_reason'   => '',
			)
		);
		$photo = self::create_file( 'bridge.png', 'image/png', (string) base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A picture of one point.
		$found = $this->run_action( 'ai.prepare_article', array( 'article_id' => $article['id'] ) );
		self::assertSame( array( $photo ), array_column( $found['photos'], 'id' ) );
		self::assertArrayNotHasKey( 'main_image_id', $found['values'], 'Only a person chooses the picture.' );
		self::assertSame( array( $topic ), $found['values']['topic_ids'] );
		self::assertSame( 'bridge-opens-again', $found['values']['slug'] );
		self::assertCount( 1, $found['values']['links'] );
		self::assertArrayNotHasKey( 'ad_mode', $found['values'] );
		self::assertSame( array( 'Bridges' ), $found['new_topics'] );
		self::assertSame( array(), $this->read( $article['id'] )['topics'], 'A suggestion was saved by itself.' );

		$saved = $this->run_action(
			'ai.accept_suggestions',
			array(
				'article_id' => $article['id'],
				'version'    => $article['version'],
				'task'       => 'preparation',
				'values'     => $found['values'],
			)
		);
		self::assertSame( array( $topic ), array_column( $saved['topics'], 'id' ) );
		self::assertSame( 'assisted', $saved['ai_use'] );
		self::assertStringContainsString( '<!-- wp:pressylo/key-points', $saved['content'] );
		self::assertStringContainsString( 'three years of work</a>', $saved['content'] );
		self::assertSame( 'City bridge open for cars again', ( (array) $saved['search_settings'] )['title'] );

		// What a person changes later stays, the rest goes back.
		$changed = $this->run_action(
			'articles.update_article',
			array(
				'article_id'     => $article['id'],
				'version'        => $saved['version'],
				'front_headline' => 'My own words',
			)
		);
		$work    = $this->run_action( 'ai.get_ai_work', array( 'article_id' => $article['id'] ) );
		self::assertCount( 1, $work['changes'] );
		$back = $this->run_action(
			'ai.undo_ai_change',
			array(
				'article_id' => $article['id'],
				'version'    => $changed['version'],
				'change_id'  => $work['changes'][0]['id'],
			)
		);
		self::assertSame( 'My own words', $back['front_headline'] );
		self::assertSame( array(), $back['topics'] );
		self::assertSame( '', ( (array) $back['search_settings'] )['title'] ?? '' );
		self::assertSame( $article['content'], $back['content'] );
		self::assertSame( array(), $this->run_action( 'ai.get_ai_work', array( 'article_id' => $article['id'] ) )['changes'] );
	}

	public function test_key_points_go_whatever_language_their_heading_has(): void {
		$points = array( 'Cars paid $1 (or more) before.', 'Is it open? Yes.' );
		$box    = ContentAdditions::write_key_points( $points, 'en' );
		self::assertStringContainsString( '>Key points</h3>', $box );
		$other = str_replace( '>Key points<', '>মূল কথা<', $box );
		self::assertSame( self::TEXT, ContentAdditions::remove_key_points( "{$box}\n\n" . self::TEXT, $points ) );
		self::assertSame( self::TEXT, ContentAdditions::remove_key_points( "{$other}\n\n" . self::TEXT, $points ) );
		self::assertSame( $other, ContentAdditions::remove_key_points( $other, array( 'Another sentence.' ) ), 'A box that a person has changed was removed.' );
	}

	public function test_quotation_marks_of_a_quote_stay(): void {
		self::assertSame( 'Bridge opens', AiText::shorten( '"Bridge opens"', 50 ) );
		self::assertSame( '"Open" is what the mayor said', AiText::shorten( '"Open" is what the mayor said', 50 ) );
		self::assertSame( '"Open" and "free"', AiText::shorten( '"Open" and "free"', 50 ) );
	}

	public function test_a_whole_article_needs_facts_and_a_person(): void {
		$this->connect();
		$this->pages['https://example.com/bridge'] = '<html><head><title>City news</title></head><body><nav>Menu</nav><article><p>The bridge opened on Monday. It cost four million.</p></article></body></html>';
		$this->expect(
			array(
				'facts'         => array(
					array(
						'text'   => 'The bridge opened on Monday.',
						'source' => 1,
					),
					array(
						'text'   => 'Invented.',
						'source' => 7,
					),
				),
				'found_sources' => array(),
			),
			array(
				'headline'   => 'Bridge opens',
				'standfirst' => 'Cars can cross the river again.',
				'parts'      => array(
					array(
						'kind' => 'paragraph',
						'text' => 'The bridge opened on Monday. <script>alert(1)</script>',
					),
					array(
						'kind' => 'heading',
						'text' => 'What comes next',
					),
					array(
						'kind' => 'paragraph',
						'text' => 'About nine hundred people came to see it.',
					),
				),
			),
			array(
				'claims' => array(
					array(
						'text'   => 'About nine hundred people came to see it.',
						'reason' => 'No source gives this number.',
					),
				),
			)
		);
		$id = $this->run_action(
			'ai.write_article',
			array(
				'topic'   => 'The bridge is open',
				'sources' => array( 'https://example.com/bridge' ),
			)
		)['article_id'];
		$this->run_jobs();
		$work = $this->run_action( 'ai.get_ai_work', array( 'article_id' => $id ) );
		self::assertSame( array( 'finished', '' ), array( $work['status'], $work['problem'] ) );
		self::assertStringNotContainsString( 'Menu', (string) wp_json_encode( $this->requests[0] ) );
		self::assertStringNotContainsString( 'Invented.', (string) wp_json_encode( $this->requests[1] ), 'A fact without a source was used.' );
		$article = $this->read( $id );
		self::assertSame( array( 'Bridge opens', 'written', 'writing' ), array( $article['headline'], $article['ai_use'], $article['stage'] ) );
		self::assertStringContainsString( '<h2 class="wp-block-heading">What comes next</h2>', $article['content'] );
		self::assertStringNotContainsString( '<script', $article['content'] );
		self::assertCount( 1, $work['claims'] );

		$refused = $this->run_refused( 'articles.publish_article', $this->refer( $id ) );
		self::assertStringContainsString( 'must be checked by a person', (string) wp_json_encode( array( $refused->getMessage(), $refused->details ) ) );
		$this->run_action(
			'ai.confirm_ai_claim',
			array(
				'article_id' => $id,
				'number'     => $work['claims'][0]['number'],
			)
		);
		self::assertSame( 'published', $this->run_action( 'articles.publish_article', $this->refer( $id ) )['stage'] );
	}

	public function test_a_stopped_draft_goes_on_where_it_was(): void {
		$this->connect();
		$this->expect(
			array(
				'facts'         => array(),
				'found_sources' => array(),
			)
		);
		$this->answers[] = array(
			'code' => 400,
			'body' => array( 'error' => array( 'message' => 'Something is wrong.' ) ),
		);
		$id              = $this->run_action(
			'ai.write_article',
			array(
				'topic'    => 'The bridge is open',
				'material' => 'The bridge opened on Monday.',
			)
		)['article_id'];
		$this->run_jobs();
		$work = $this->run_action( 'ai.get_ai_work', array( 'article_id' => $id ) );
		self::assertSame( 'failed', $work['status'] );
		self::assertStringContainsString( 'Something is wrong.', $work['problem'] );
		$count = count( $this->requests );

		$this->expect(
			array(
				'headline'   => 'Bridge opens',
				'standfirst' => 'Cars can cross the river again.',
				'parts'      => array(
					array(
						'kind' => 'paragraph',
						'text' => 'The bridge is open.',
					),
				),
			)
		);
		$this->run_action( 'ai.continue_ai_draft', array( 'article_id' => $id ) );
		$this->run_jobs();
		self::assertGreaterThan( 1, $count );
		$work = $this->run_action( 'ai.get_ai_work', array( 'article_id' => $id ) );
		self::assertSame( 'finished', $work['status'] );
		self::assertSame( 'Written without sources. Check every fact.', $work['claims'][0]['reason'] );
	}

	public function test_a_translation_keeps_the_form(): void {
		$this->connect();
		$source = $this->write_text( array( 'standfirst' => 'Cars can cross the river again.' ) );
		$texts  = array( 'Le pont rouvre', 'Les voitures passent de nouveau.', '<p>Premier paragraphe.</p>', '<p>Second paragraphe.</p>' );
		$this->expect(
			array(
				'texts' => array_map(
					static fn( int $number, string $text ): array => array(
						'number' => $number,
						'text'   => $text,
					),
					array_keys( $texts ),
					$texts
				),
			)
		);
		$id = $this->run_action(
			'ai.translate_article',
			array(
				'article_id' => $source['id'],
				'language'   => 'French',
			)
		)['article_id'];
		$this->run_jobs();
		$article = $this->read( $id );
		self::assertSame( array( 'Le pont rouvre', 'Les voitures passent de nouveau.' ), array( $article['headline'], $article['standfirst'] ) );
		self::assertSame( '<!-- wp:paragraph --><p>Premier paragraphe.</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>Second paragraphe.</p><!-- /wp:paragraph -->', preg_replace( '/\n+/', '', $article['content'] ) );
		self::assertSame( self::TEXT, preg_replace( '/\n+/', '', $this->read( $source['id'] )['content'] ) );
	}

	public function test_automatic_work_fills_only_what_is_empty(): void {
		$this->connect(
			array(
				'levels' => array(
					'preparation'    => 'automatic',
					'sensitive_news' => 'automatic',
				),
			)
		);
		$article = $this->write_text( array( 'front_headline' => 'My own words' ) );
		$this->expect(
			array(
				'main_section_id'    => 0,
				'topic_ids'          => array(),
				'slug'               => 'bridge-opens',
				'search_title'       => '',
				'search_description' => 'The bridge over the river is open again after three years of work.',
				'ad_mode'            => 'own_only',
				'new_topics'         => array(),
				'photo_words'        => '',
				'sensitive_reason'   => 'People were hurt.',
			)
		);
		$this->act( 'workflow.send_to_stage', $article['id'] );
		$this->run_jobs();
		$after = $this->read( $article['id'] );
		self::assertSame( array( 'My own words', 'own_only' ), array( $after['front_headline'], $after['ad_mode'] ) );
		self::assertStringStartsWith( 'The bridge over', ( (array) $after['search_settings'] )['description'] );
		$schema = (string) wp_json_encode( $this->requests[0]['output_config']['format'] );
		self::assertStringNotContainsString( 'front_headline', $schema );
		self::assertStringNotContainsString( 'push_text', $schema, 'A task was done that is not automatic.' );
		self::assertTrue( $this->run_action( 'ai.get_ai_work', array( 'article_id' => $article['id'] ) )['changes'][0]['is_automatic'] );
	}

	public function test_the_assistant_only_prepares_changes(): void {
		$this->connect();
		$article       = $this->write_text();
		$this->answers = array(
			self::use_tool( 'find_actions', array( 'words' => 'change article' ) ),
			self::use_tool(
				'read_data',
				array(
					'action' => 'articles.get_article',
					'input'  => (string) wp_json_encode( array( 'article_id' => $article['id'] ) ),
				)
			),
			self::use_tool(
				'read_data',
				array(
					'action' => 'accounts.list_staff_accounts',
					'input'  => '{}',
				)
			),
			self::use_tool(
				'prepare_change',
				array(
					'action' => 'articles.update_article',
					'input'  => (string) wp_json_encode(
						array(
							'article_id' => $article['id'],
							'version'    => $article['version'],
							'headline'   => 'The bridge is back',
						)
					),
					'reason' => 'A shorter headline.',
				)
			),
			array( 'body' => self::say( 'I have prepared the new headline.' ) ),
		);
		$answer        = $this->run_action( 'ai.ask_assistant', array( 'question' => 'Please make the headline shorter.' ) );
		self::assertSame( 'I have prepared the new headline.', $answer['text'] );
		self::assertCount( 1, $answer['changes'] );
		self::assertSame( $article['headline'], $this->read( $article['id'] )['headline'], 'The assistant changed something by itself.' );
		$sent = (string) wp_json_encode( $this->requests );
		self::assertStringContainsString( 'articles.update_article', $sent );
		self::assertStringContainsString( 'There is no such action for this person', $sent, 'The assistant can read data about people.' );
		self::assertStringNotContainsString( '@example.', $sent, 'An email address was sent.' );

		$change = $answer['changes'][0]['id'];
		$owner  = wp_get_current_user();
		$this->open_session( $this->create_person( 'owner' ), true );
		$this->run_refused( 'ai.confirm_change_request', array( 'change_id' => $change ) );
		$this->open_session( $owner, true );
		self::assertSame( 'done', $this->run_action( 'ai.confirm_change_request', array( 'change_id' => $change ) )['status'] );
		self::assertSame( 'The bridge is back', $this->read( $article['id'] )['headline'] );
		$this->run_refused( 'ai.confirm_change_request', array( 'change_id' => $change ) );
	}

	public function test_old_articles_are_repaired_once(): void {
		$this->connect();
		$id = $this->publish(
			array(
				'headline'   => 'Bridge opens',
				'standfirst' => '',
				'content'    => '<!-- wp:paragraph --><p>Open again.</p><!-- /wp:paragraph -->' . str_repeat( '<!-- wp:list --><ul class="wp-block-list"><!-- wp:list-item --><li>A stop of the bus</li><!-- /wp:list-item --></ul><!-- /wp:list -->', 30 ),
			)
		);
		global $wpdb;
		$wpdb->replace( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prefix . 'pressylo_search_problems',
			array(
				'article_id' => $id,
				'check_key'  => 'description',
				'found_at'   => gmdate( 'Y-m-d H:i:s' ),
			)
		);
		$this->open_session( $this->create_person( 'owner' ), true );
		$plan = $this->run_action( 'ai.get_archive_repair' );
		self::assertGreaterThanOrEqual( 1, $plan['article_count'] );
		self::assertGreaterThan( 0, $plan['cost'] );
		$this->expect(
			array(
				'search_title'       => '',
				'search_description' => 'The bridge is open again for cars and buses. These are the stops.',
				'topic_ids'          => array(),
				'new_topics'         => array(),
				'photo_words'        => '',
				'sensitive_reason'   => '',
			)
		);
		$this->run_action( 'ai.start_archive_repair', array( 'most_articles' => 1 ) );
		$this->run_jobs();
		self::assertFalse( $this->run_action( 'ai.get_archive_repair' )['is_running'] );
		$count = count( $this->requests );
		self::assertGreaterThan( 0, $count );
		$this->run_action( 'ai.start_archive_repair', array( 'most_articles' => 50 ) );
		$this->run_jobs();
		$sent = array_filter( $this->requests, static fn( array $request ): bool => str_contains( (string) wp_json_encode( $request ), 'A stop of the bus' ) );
		self::assertCount( 1, $sent, 'An article was repaired twice.' );
	}

	/**
	 * A file of the library.
	 *
	 * @param string $name    Its name.
	 * @param string $kind    Its type.
	 * @param string $content What is in it.
	 */
	private static function create_file( string $name, string $kind, string $content ): int {
		$file = wp_upload_bits( $name, null, $content );
		self::assertFalse( $file['error'] );
		$id = wp_insert_attachment(
			array(
				'post_title'     => $name,
				'post_mime_type' => $kind,
				'post_status'    => 'inherit',
			),
			$file['file'],
			0,
			true
		);
		self::assertIsInt( $id );
		return $id;
	}

	public function test_ai_reads_files_of_the_library(): void {
		$this->connect();
		$path = wp_tempnam( 'report.docx' );
		$zip  = new ZipArchive();
		$zip->open( $path, ZipArchive::OVERWRITE );
		$zip->addFromString( 'word/document.xml', '<w:document><w:p><w:t>The roof costs forty thousand &amp; more.</w:t></w:p></w:document>' );
		$zip->close();
		$word = self::create_file( 'report.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of this test.
		$pdf  = self::create_file( 'council.pdf', 'application/pdf', '%PDF-1.4 example' );
		$this->expect(
			array(
				'facts'         => array(
					array(
						'text'   => 'The roof costs forty thousand.',
						'source' => 1,
					),
				),
				'found_sources' => array(),
			),
			array(
				'headline'   => 'A roof for the market',
				'standfirst' => 'It costs forty thousand.',
				'parts'      => array(
					array(
						'kind' => 'paragraph',
						'text' => 'The roof costs forty thousand.',
					),
				),
			),
			array( 'claims' => array() )
		);
		$id = $this->run_action(
			'ai.write_article',
			array(
				'topic'    => 'A roof',
				'language' => 'fr',
				'file_ids' => array( $word, $pdf ),
			)
		)['article_id'];
		$this->run_jobs();
		$work = $this->run_action( 'ai.get_ai_work', array( 'article_id' => $id ) );
		self::assertSame( array( 'finished', '' ), array( $work['status'], $work['problem'] ) );
		$sent = (string) wp_json_encode( $this->requests, JSON_UNESCAPED_SLASHES );
		self::assertStringContainsString( 'The roof costs forty thousand & more.', $sent );
		self::assertStringContainsString( base64_encode( '%PDF-1.4 example' ), $sent ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- As it is sent.
		self::assertSame( 'fr', $this->read( $id )['language'] );
		self::assertArrayHasKey(
			'file_ids',
			$this->run_refused(
				'ai.write_article',
				array(
					'topic'    => 'A roof',
					'file_ids' => array( self::create_picture( 'River' ) ),
				)
			)->details['field_errors']
		);
	}

	public function test_ai_writes_an_imported_article(): void {
		$this->connect();
		$source = $this->run_action(
			'content_import.create_import_source',
			array(
				'source_type' => 'app',
				'name'        => 'City desk app',
				'rights'      => 'own',
				// Goes on by itself, so nobody else may have worked on it.
				'result_mode' => 'approval',
				'rules'       => array( 'section_id' => $this->section_id ),
			)
		);
		$this->expect(
			array(
				'facts'         => array(),
				'found_sources' => array(),
			),
			array(
				'headline'   => 'A roof for the market',
				'standfirst' => 'It costs forty thousand.',
				'parts'      => array(
					array(
						'kind' => 'paragraph',
						'text' => 'The roof costs forty thousand.',
					),
				),
			)
		);
		$item = $this->run_action(
			'content_import.submit_item',
			array(
				'source_id'   => $source['id'],
				'external_id' => 'm-1',
				'material'    => 'The roof costs forty thousand.',
				'instruction' => 'Write a news article.',
			)
		);
		$this->run_jobs();
		$this->run_jobs();
		$item = $this->run_action( 'content_import.get_submitted_item', array( 'item_id' => $item['id'] ) );
		self::assertSame( 'draft', $item['status'], $item['wait_reason'] );
		$article = $this->read( $item['article_id'] );
		self::assertSame( array( 'A roof for the market', 'written' ), array( $article['headline'], $article['ai_use'] ) );
		self::assertStringContainsString( 'forty thousand', $article['content'] );
	}

	public function test_ai_writes_the_words_of_a_newsletter(): void {
		$this->connect();
		$id = $this->publish( array( 'headline' => 'Bridge opens' ) );
		$this->expect(
			array(
				'subject'      => 'The bridge is open',
				'introduction' => 'Cars can cross the river again.',
			)
		);
		self::assertSame(
			array(
				'subject'      => 'The bridge is open',
				'introduction' => 'Cars can cross the river again.',
			),
			$this->run_action( 'ai.write_newsletter_text', array( 'article_ids' => array( $id ) ) )
		);
		$draft = $this->write_text();
		self::assertSame( 'ai_no_text', $this->run_refused( 'ai.write_newsletter_text', array( 'article_ids' => array( $draft['id'] ) ) )->error_code );
	}

	public function test_quotes_stand_in_the_article(): void {
		$this->connect();
		$article = $this->write_text( array( 'content' => '<!-- wp:paragraph --><p>“We waited ten years for this day,” said Rehana Akter, a teacher.</p><!-- /wp:paragraph -->' ) );
		$quote   = static fn( string $text, string $name = 'Rehana Akter' ): array => array(
			'text' => $text,
			'name' => $name,
			'role' => 'a teacher',
		);
		$this->expect( array( 'quotes' => array( $quote( '“We waited ten years for this day”' ), $quote( 'This is the best bridge of the world' ), $quote( 'We waited ten years', 'Karim Uddin' ) ) ) );
		self::assertSame( array( $quote( 'We waited ten years for this day' ) ), $this->run_action( 'ai.suggest_quotes', array( 'article_id' => $article['id'] ) )['quotes'] );
	}
}
