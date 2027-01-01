<?php
/**
 * Tests of clearing finished pages.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Extension\PageCacheProvider;
use Pressylo\Platform\PageCache\Cloudflare;
use Pressylo\Platform\PageCache\PageCacheCleaner;
use Pressylo\Platform\PageCache\PageCaches;
use Pressylo\Tests\Integration\Modules\NewsroomTestCase;

/**
 * Exactly the right pages, in the right order, and the key stays secret.
 */
final class PageCacheTest extends NewsroomTestCase {

	private const TOKEN = 'abcdefghijabcdefghijabcdefghij1234567890';

	private const ZONE = '0123456789abcdef0123456789abcdef';

	/**
	 * What Cloudflare was asked.
	 *
	 * @var list<array{method: string, path: string, body: array<string, mixed>, token: string}>
	 */
	private array $asked = array();

	/**
	 * Status of the answers to requests that clear marks.
	 *
	 * @var int
	 */
	private int $mark_status = 200;

	protected function setUp(): void {
		parent::setUp();
		// What earlier tests left behind.
		self::get( PageCacheCleaner::class )->finish();
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		delete_option( 'pressylo_is_cloudflare_connected' );
		delete_option( 'pressylo_cleared_pages' );
		parent::tearDown();
	}

	/**
	 * Answers like Cloudflare.
	 */
	public function answer( mixed $unused, array $request, string $url ): array {
		$path          = (string) preg_replace( '~^https://api\.cloudflare\.com/client/v4~', '', $url );
		$body          = json_decode( (string) $request['body'], true ) ?? array();
		$this->asked[] = array(
			'method' => $request['method'],
			'path'   => $path,
			'body'   => $body,
			'token'  => $request['headers']['Authorization'],
		);
		$rules         = array_map( static fn( int $number ): array => array( 'id' => "rule{$number}" ), range( 0, count( array_filter( $this->asked, static fn( array $one ): bool => 'POST' === $one['method'] && str_ends_with( $one['path'], '/rules' ) ) ) ) );
		$status        = isset( $body['tags'] ) ? $this->mark_status : 200;
		$result        = match ( true ) {
			str_starts_with( $path, '/zones?' ) => array(
				array(
					'id'   => self::ZONE,
					'name' => 'example.org',
				),
			),
			str_contains( $path, '/rulesets/' ) => array(
				'id'    => 'set1',
				'rules' => $rules,
			),
			default => array( 'id' => self::ZONE ),
		};
		return array(
			'headers'  => array(),
			'body'     => wp_json_encode(
				array(
					'success' => 200 === $status,
					'result'  => $result,
				)
			),
			'response' => array(
				'code'    => $status,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	private function connect(): void {
		self::get( Cloudflare::class )->connect( self::TOKEN, $this->editor->ID );
		$this->asked = array();
	}

	public function test_cloudflare_is_connected_and_disconnected(): void {
		self::get( Cloudflare::class )->connect( self::TOKEN, $this->editor->ID );
		$rules = array_values( array_filter( $this->asked, static fn( array $one ): bool => str_ends_with( $one['path'], '/rules' ) ) );
		self::assertCount( 2, $rules );
		self::assertSame( 'bypass_by_default', $rules[0]['body']['action_parameters']['edge_ttl']['mode'] );
		self::assertStringContainsString( 'and not lower(http.request.uri.path.extension) in {"css" "js" ', $rules[0]['body']['expression'] );
		self::assertFalse( $rules[1]['body']['action_parameters']['cache'] );
		self::assertStringContainsString( '"/newsroom"', $rules[1]['body']['expression'] );

		$row = self::read_rows( 'connected_accounts' )[0];
		self::assertStringNotContainsString( self::TOKEN, implode( ' ', $row ) );
		self::assertSame( '7890', self::get( Cloudflare::class )->describe()['key_end'] );
		self::assertTrue( self::get( Cloudflare::class )->describe()['has_rules'] );

		$this->asked = array();
		self::get( Cloudflare::class )->disconnect();
		// The first rule belongs to the owner.
		self::assertSame( array( 'rule1', 'rule2' ), array_map( static fn( array $one ): string => basename( $one['path'] ), $this->asked ) );
		self::assertFalse( self::get( Cloudflare::class )->is_connected() );
		self::assertCount( 0, self::read_rows( 'connected_accounts' ) );
	}

	public function test_an_article_clears_exactly_its_pages(): void {
		$this->connect();
		$id = $this->publish( array( 'main_section_id' => $this->section_id ) );
		self::get( PageCacheCleaner::class )->finish();
		self::assertCount( 0, $this->asked );
		$this->run_jobs();
		$marks = $this->asked[0]['body']['tags'];
		self::assertContains( "pressylo-article-{$id}", $marks );
		self::assertContains( "pressylo-section-{$this->section_id}", $marks );
		self::assertContains( 'pressylo-front', $marks );
		self::assertSame( 'done', self::get( PageCacheCleaner::class )->get_log()[0]['network'] );
	}

	public function test_addresses_are_cleared_when_marks_are_used_up(): void {
		$this->connect();
		$this->mark_status = 429;
		$id                = $this->publish();
		self::get( PageCacheCleaner::class )->finish();
		$this->run_jobs();
		$files = $this->asked[1]['body']['files'];
		self::assertContains( get_permalink( $id ), $files );
		self::assertContains( home_url( '/' ), $files );
	}

	public function test_a_plugin_is_cleared_before_the_answer(): void {
		$plugin = new class() implements PageCacheProvider {

			/**
			 * What was cleared.
			 *
			 * @var list<string>
			 */
			public array $cleared = array();

			public function get_key(): string {
				return 'sample';
			}

			public function get_label(): string {
				return 'Sample';
			}

			public function is_active(): bool {
				return true;
			}

			public function find_problem(): string {
				return '';
			}

			public function mark_page( array $marks ): void {
			}

			public function set_lifetime( int $seconds ): void {
			}

			public function keep_private(): void {
			}

			public function clear_marks( array $marks ): bool {
				return false;
			}

			public function clear_addresses( array $addresses ): void {
				$this->cleared = array( ...$this->cleared, ...$addresses );
			}

			public function clear_all(): void {
				$this->cleared[] = 'all';
			}
		};
		$caches = self::get( PageCaches::class );
		$caches->get_active_plugins();
		( new \ReflectionProperty( $caches, 'plugins' ) )->getValue( $caches )->add( $plugin );
		$id = $this->publish();
		self::assertContains( get_permalink( $id ), $plugin->cleared );
		self::assertNotContains( 'all', $plugin->cleared );
		do_action( 'switch_theme' );
		self::assertContains( 'all', $plugin->cleared );
		self::get( PageCacheCleaner::class )->finish();
		( new \ReflectionProperty( $caches, 'plugins' ) )->setValue( $caches, null );
	}

	public function test_only_own_addresses_are_cleared(): void {
		$this->sign_in();
		self::assertSame( 'invalid_input', $this->run_refused( 'platform.clear_site_cache', array( 'url' => 'https://example.net/' ) )->error_code );
		$status = $this->run_action( 'platform.clear_site_cache' );
		self::assertSame( array(), $status['networks'] );
	}
}
