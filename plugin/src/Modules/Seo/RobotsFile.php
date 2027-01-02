<?php
/**
 * Rules for robots.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Platform\Http\SiteRoot;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The file robots.txt is a request, not a lock. WordPress writes the file, and a real
 * file on the server wins.
 */
final class RobotsFile {

	/**
	 * What is needed.
	 *
	 * @param SearchSettings  $settings Robots that are refused.
	 * @param NewsroomAddress $newsroom Address of the Newsroom.
	 * @param PublicPages     $pages    Address of the reader area.
	 * @param NewsSitemap     $news     Files with the newest articles.
	 */
	public function __construct(
		private readonly SearchSettings $settings,
		private readonly NewsroomAddress $newsroom,
		private readonly PublicPages $pages,
		private readonly NewsSitemap $news,
	) {
	}

	/**
	 * Adds our rules.
	 *
	 * @param string $text      What WordPress has written.
	 * @param bool   $is_public Whether the website may be found at all.
	 */
	public function add_rules( string $text, bool $is_public ): string {
		if ( ! $is_public ) {
			return $text;
		}
		$closed = array( self::get_path( $this->newsroom->get_url() ), self::get_path( home_url( '/?s=' ) ) );
		if ( '' !== $this->pages->get_url( 'account' ) ) {
			$closed[] = self::get_path( $this->pages->get_url( 'account' ) );
		}
		$rules  = implode( '', array_map( static fn( string $path ): string => "Disallow: {$path}\n", $closed ) );
		$text   = (string) preg_replace( '/^User-agent: \*\R/m', '$0' . $rules, $text, 1, $count );
		$text   = $count ? $text : "User-agent: *\n{$rules}\n{$text}";
		$robots = $this->settings->read()['refused_robots'];
		if ( $robots ) {
			$text .= "\n" . implode( '', array_map( static fn( string $robot ): string => "User-agent: {$robot}\n", $robots ) ) . "Disallow: /\n";
		}
		return rtrim( $text ) . "\n\n" . implode( '', array_map( static fn( string $url ): string => "Sitemap: {$url}\n", $this->news->list_urls() ) );
	}

	/**
	 * What keeps robots from reading our rules.
	 *
	 * @return list<string>
	 */
	public static function find_problems(): array {
		$problems = array();
		if ( ! get_option( 'blog_public' ) ) {
			$problems[] = __( 'WordPress asks search engines to stay away. Switch it off under Settings, Reading, when the newspaper is ready.', 'pressylo' );
		}
		if ( is_file( SiteRoot::get_path( 'robots.txt' ) ) ) {
			$problems[] = __( 'There is a file robots.txt on the server. Robots read only that one, and your choice in the Newsroom does nothing. Delete the file, or write the rules there.', 'pressylo' );
		}
		return $problems;
	}

	/**
	 * Address without the domain.
	 *
	 * @param string $url Full address.
	 */
	private static function get_path( string $url ): string {
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		return (string) wp_parse_url( $url, PHP_URL_PATH ) . ( '' === $query ? '' : "?{$query}" );
	}
}
