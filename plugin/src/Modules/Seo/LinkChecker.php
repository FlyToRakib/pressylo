<?php
/**
 * Tries the links in articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Http\HttpClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A few each hour, the newest articles first. Other websites are only asked
 * when the owner wants it.
 */
final class LinkChecker {

	private const PLACE    = 'pressylo_link_check';
	private const ARTICLES = 50;
	private const LINKS    = 40;
	/**
	 * At the same time.
	 */
	private const TOGETHER = 10;
	private const SECONDS  = 25;
	private const WAIT     = 8;
	/**
	 * Of one article.
	 */
	private const MOST_LINKS = 50;

	/**
	 * What is needed.
	 *
	 * @param CheckedLinkRepository   $links    What was tried.
	 * @param SearchProblemRepository $problems Lists articles.
	 * @param SearchSettings          $settings Whether other websites are asked.
	 * @param HttpClient              $http     Asks.
	 */
	public function __construct(
		private readonly CheckedLinkRepository $links,
		private readonly SearchProblemRepository $problems,
		private readonly SearchSettings $settings,
		private readonly HttpClient $http,
	) {
	}

	/**
	 * One round. Runs every hour.
	 */
	public function run(): void {
		$ends  = time() + self::SECONDS;
		$again = $this->links->find_failed( gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ), self::LINKS / 2 );
		$urls  = $again;
		$place = (int) get_option( self::PLACE, 0 );
		$rows  = $this->problems->find_before( $place > 0 ? $place : PHP_INT_MAX, self::ARTICLES );
		$since = gmdate( 'Y-m-d H:i:s', time() - MONTH_IN_SECONDS );
		$place = 0;
		foreach ( $rows as $row ) {
			$found = $this->leave_out_others( self::find_links( (string) get_post_field( 'post_content', $row['id'] ) ) );
			$urls  = array_values( array_unique( array( ...$urls, ...array_diff( $found, $this->links->find_known( $found, $since ) ) ) ) );
			$place = $row['id'];
			if ( count( $urls ) >= self::LINKS ) {
				break;
			}
		}
		// Through all of them it begins with the newest again.
		update_option( self::PLACE, $place, false );
		foreach ( array_chunk( array_slice( $urls, 0, 2 * self::LINKS ), self::TOGETHER ) as $part ) {
			if ( time() >= $ends ) {
				return;
			}
			$this->ask( $part, $again );
		}
	}

	/**
	 * Forgets addresses that no article uses any more.
	 */
	public function clean_up(): void {
		$this->links->clean_up( gmdate( 'Y-m-d H:i:s', time() - 6 * MONTH_IN_SECONDS ) );
	}

	/**
	 * Asks for some addresses at the same time.
	 *
	 * @param list<string> $urls  Addresses.
	 * @param list<string> $again Those that have failed before.
	 */
	private function ask( array $urls, array $again ): void {
		$answers = $this->http->request_many(
			'links',
			array_map(
				static fn( string $url ): array => array(
					// Some servers know no "HEAD". The second time we ask like a browser.
					'method'  => in_array( $url, $again, true ) ? 'GET' : 'HEAD',
					'url'     => $url,
					'headers' => in_array( $url, $again, true ) ? array( 'Range' => 'bytes=0-1023' ) : array(),
					'body'    => '',
				),
				$urls
			),
			self::WAIT
		);
		foreach ( $urls as $number => $url ) {
			$answer = $answers[ $number ] ?? null;
			// No answer or a refusal says nothing about the page. Only "not found" does.
			$this->links->save( $url, is_array( $answer ) && in_array( $answer['status'], array( 404, 410 ), true ) );
		}
	}

	/**
	 * Without the owner's wish only our own addresses stay.
	 *
	 * @param list<string> $urls Addresses.
	 * @return list<string>
	 */
	private function leave_out_others( array $urls ): array {
		$own = trailingslashit( home_url() );
		return $this->settings->read()['checks_other_links'] ? $urls : array_values( array_filter( $urls, static fn( string $url ): bool => str_starts_with( $url, $own ) ) );
	}

	/**
	 * Addresses in a text, without what stands behind "#".
	 *
	 * @param string $content Text of an article.
	 * @return list<string>
	 */
	public static function find_links( string $content ): array {
		preg_match_all( '~<a\s[^>]*?href="(https://[^"#]+)~i', $content, $found );
		return array_slice( array_values( array_unique( array_map( static fn( string $url ): string => html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ), $found[1] ) ) ), 0, self::MOST_LINKS );
	}
}
