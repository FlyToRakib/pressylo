<?php
/**
 * Looks whether finished pages are really kept.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Opens the front page twice and the Newsroom once, like a reader.
 */
final class TestSiteCache extends Action {

	/**
	 * What is needed.
	 *
	 * @param HttpClient      $client   Opens pages.
	 * @param NewsroomAddress $newsroom Where the Newsroom is.
	 */
	public function __construct(
		private readonly HttpClient $client,
		private readonly NewsroomAddress $newsroom,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.test_site_cache',
			__( 'Test the cache', 'pressylo' ),
			__( 'Opens the front page twice and the Newsroom once, and tells which cache answered.', 'pressylo' ),
			ActionEffect::Read,
			'manage_cache',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'network'             => InputFields::choice( array( 'kept', 'not_kept', 'none' ) ),
					'server'              => InputFields::choice( array( 'kept', 'not_kept' ) ),
					'is_newsroom_private' => InputFields::flag(),
					'milliseconds'        => array( 'type' => 'integer' ),
				)
			),
			is_interactive_only: true,
			calls_per_minute: 5,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the website does not answer.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Nothing is asked.
		try {
			$this->open( home_url( '/' ) );
			$started  = microtime( true );
			$second   = $this->open( home_url( '/' ) );
			$duration = (int) round( 1000 * ( microtime( true ) - $started ) );
			$newsroom = $this->open( $this->newsroom->get_url( 'login' ) );
		} catch ( OutsideRequestException $error ) {
			throw new ActionException( 'no_answer', esc_html( $error->getMessage() ), 502 );
		}
		$network = $second['headers']['cf-cache-status'] ?? '';
		return array(
			'network'             => match ( true ) {
				'' === $network => 'none',
				self::is_hit( $network ) => 'kept',
				default => 'not_kept',
			},
			'server'              => self::is_hit( $second['headers']['x-litespeed-cache'] ?? '' ) || 1 === preg_match( self::SIGNATURES, substr( $second['body'], -2000 ) ) ? 'kept' : 'not_kept',
			'is_newsroom_private' => 1 === preg_match( '/no-store|private.*no-cache/', $newsroom['headers']['cache-control'] ?? '' ) && ! self::is_hit( $newsroom['headers']['cf-cache-status'] ?? '' ) && ! self::is_hit( $newsroom['headers']['x-litespeed-cache'] ?? '' ),
			'milliseconds'        => $duration,
		);
	}

	/**
	 * What the plugins write at the end of a page that they have kept.
	 */
	private const SIGNATURES = '/WP-Super-Cache|WP Fastest Cache|W3 Total Cache|WP-Optimize/';

	/**
	 * Opens a page of this website like a reader.
	 *
	 * @param string $url Address.
	 * @return array{status: int, headers: array<string, string>, body: string}
	 */
	private function open( string $url ): array {
		return $this->client->request( 'own_website', 'GET', $url, allows_own_network: true );
	}

	/**
	 * Whether a cache says that it had the page.
	 *
	 * @param string $answer E.g. "HIT".
	 */
	private static function is_hit( string $answer ): bool {
		return in_array( strtolower( explode( ',', $answer )[0] ), array( 'hit', 'stale', 'updating', 'revalidated' ), true );
	}
}
