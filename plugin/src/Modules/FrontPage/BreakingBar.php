<?php
/**
 * The line with breaking news.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Platform\Cache\PreparedLists;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One to five items above every page. Each has an end, so nothing old stays.
 */
final class BreakingBar {

	public const MOST_ITEMS = 5;

	/**
	 * One headline after the other, all in one moving line, or nothing moves.
	 */
	public const MOTIONS = array( 'slide', 'scroll', 'still' );

	public const SPEEDS = array( 'slow', 'normal', 'fast' );

	/**
	 * How long a headline stays at least and at most before the next one comes.
	 */
	public const SECONDS = array( 3, 15 );

	private const OPTION = 'pressylo_breaking_bar';

	/**
	 * How long a breaking article stays when nobody says something else.
	 */
	private const HOURS = 3;

	/**
	 * What is needed.
	 *
	 * @param PublicArticles $articles Checks and describes articles.
	 * @param PreparedLists  $lists    What readers get.
	 */
	public function __construct(
		private readonly PublicArticles $articles,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * Everything that is saved.
	 *
	 * @return array{version: int, adds_articles: bool, motion: string, seconds: int, speed: string, has_dot: bool, items: list<array{text: string, url: string, article_id: int, ends_at: string|null}>}
	 */
	public function get(): array {
		$saved = get_option( self::OPTION );
		$saved = is_array( $saved ) ? $saved : array();
		$now   = gmdate( 'Y-m-d H:i:s' );
		return array(
			'version'       => (int) ( $saved['version'] ?? 0 ),
			'adds_articles' => (bool) ( $saved['adds_articles'] ?? true ),
			'motion'        => (string) ( $saved['motion'] ?? 'slide' ),
			'seconds'       => (int) ( $saved['seconds'] ?? 5 ),
			'speed'         => (string) ( $saved['speed'] ?? 'normal' ),
			'has_dot'       => (bool) ( $saved['has_dot'] ?? true ),
			'items'         => array_values( array_filter( (array) ( $saved['items'] ?? array() ), static fn( array $item ): bool => null === $item['ends_at'] || $item['ends_at'] > $now ) ),
		);
	}

	/**
	 * Saves it.
	 *
	 * @param array{version: int, adds_articles: bool, motion: string, seconds: int, speed: string, has_dot: bool, items: list<array{text: string, url: string, article_id: int, ends_at: string|null}>} $bar New content.
	 */
	public function save( array $bar ): void {
		++$bar['version'];
		update_option( self::OPTION, $bar, true );
		$this->lists->mark_as_old();
	}

	/**
	 * A breaking article was published: it comes first.
	 *
	 * @param int $article_id The article.
	 */
	public function add_article( int $article_id ): bool {
		$bar = $this->get();
		if ( ! $bar['adds_articles'] || in_array( $article_id, array_column( $bar['items'], 'article_id' ), true ) ) {
			return false;
		}
		array_unshift(
			$bar['items'],
			array(
				'text'       => '',
				'url'        => '',
				'article_id' => $article_id,
				'ends_at'    => gmdate( 'Y-m-d H:i:s', time() + self::HOURS * HOUR_IN_SECONDS ),
			)
		);
		$bar['items'] = array_slice( $bar['items'], 0, self::MOST_ITEMS );
		$this->save( $bar );
		return true;
	}

	/**
	 * How the line moves, for the theme.
	 *
	 * @return array{motion: string, seconds: int, speed: string, has_dot: bool}
	 */
	public function get_look(): array {
		$bar = $this->get();
		return array(
			'motion'  => $bar['motion'],
			'seconds' => $bar['seconds'],
			'speed'   => $bar['speed'],
			'has_dot' => $bar['has_dot'],
		);
	}

	/**
	 * Items as readers see them. An article that is not public any more is left out.
	 *
	 * @return list<array{id: string, text: string, url: string, article_id: int, ends_at: string}>
	 */
	public function get_public_items(): array {
		$items = array();
		foreach ( $this->get()['items'] as $item ) {
			$article = $item['article_id'] ? $this->articles->describe( $item['article_id'] ) : null;
			if ( $item['article_id'] && ! $article ) {
				continue;
			}
			$text    = '' === $item['text'] ? wp_strip_all_tags( $article['front_headline'] ?? '' ) : $item['text'];
			$items[] = array(
				'id'         => substr( md5( $text . $item['article_id'] ), 0, 10 ),
				'text'       => $text,
				'url'        => (string) ( $article['url'] ?? $item['url'] ),
				'article_id' => $item['article_id'],
				'ends_at'    => Moment::format( $item['ends_at'] ),
			);
		}
		return $items;
	}
}
