<?php
/**
 * What readers save and follow.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Articles\ReaderListRepository;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\ActionException;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everybody who is signed in has one, people of the staff too.
 */
final class ReaderShelf {

	public const MOST_SAVED    = 1000;
	public const MOST_FOLLOWED = 100;

	/**
	 * How far the list "For you" goes back.
	 */
	private const MOST_NEW = 200;

	/**
	 * What is needed.
	 *
	 * @param SavedArticleRepository $saved    Saved articles.
	 * @param ReaderFollowRepository $follows  What they follow.
	 * @param ReaderListRepository   $lists    Lists of articles.
	 * @param PublicArticles         $articles What the public may see.
	 * @param PublicAuthors          $authors  Profiles.
	 */
	public function __construct(
		private readonly SavedArticleRepository $saved,
		private readonly ReaderFollowRepository $follows,
		private readonly ReaderListRepository $lists,
		private readonly PublicArticles $articles,
		private readonly PublicAuthors $authors,
	) {
	}

	/**
	 * Saves an article for later.
	 *
	 * @param int $user_id    WordPress user.
	 * @param int $article_id The article.
	 * @throws ActionException When it is not public or there are too many.
	 */
	public function save( int $user_id, int $article_id ): void {
		if ( ! $this->articles->describe( $article_id ) ) {
			throw ActionException::not_found();
		}
		if ( $this->saved->count_for( $user_id ) >= self::MOST_SAVED ) {
			/* translators: %d: a number. */
			throw new ActionException( 'too_many', esc_html( sprintf( __( 'You can save %d articles. Please remove some first.', 'pressylo' ), self::MOST_SAVED ) ), 409 );
		}
		$this->saved->add( $user_id, $article_id );
	}

	/**
	 * Follows something.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $type    "section", "topic" or "author".
	 * @param int    $id      Its number.
	 * @throws ActionException When it does not exist or there are too many.
	 */
	public function follow( int $user_id, string $type, int $id ): void {
		if ( array() === $this->describe_item( $type, $id ) ) {
			throw ActionException::not_found();
		}
		if ( array_sum( array_map( count( ... ), $this->follows->find_for( $user_id ) ) ) >= self::MOST_FOLLOWED ) {
			/* translators: %d: a number. */
			throw new ActionException( 'too_many', esc_html( sprintf( __( 'You can follow %d things. Please end some first.', 'pressylo' ), self::MOST_FOLLOWED ) ), 409 );
		}
		$this->follows->add( $user_id, $type, $id );
	}

	/**
	 * Name and address of something that can be followed.
	 *
	 * @param string $type "section", "topic" or "author".
	 * @param int    $id   Its number.
	 * @return array{type: string, id: int, name: string, url: string}|array{}
	 */
	public function describe_item( string $type, int $id ): array {
		if ( 'author' === $type ) {
			$author = $this->authors->find( $id );
			return $author ? array(
				'type' => $type,
				'id'   => $id,
				'name' => (string) $author['name'],
				'url'  => (string) $author['url'],
			) : array();
		}
		$term = get_term( $id, 'section' === $type ? Terms::SECTION : Terms::TOPIC );
		$url  = $term instanceof WP_Term ? get_term_link( $term ) : '';
		return $term instanceof WP_Term ? array(
			'type' => $type,
			'id'   => $id,
			'name' => Terms::get_name( $term ),
			'url'  => is_string( $url ) ? $url : '',
		) : array();
	}

	/**
	 * All that somebody follows, with names.
	 *
	 * @param int $user_id WordPress user.
	 * @return list<array{type: string, id: int, name: string, url: string}>
	 */
	public function list_followed( int $user_id ): array {
		$follows = $this->follows->find_for( $user_id );
		_prime_term_caches( array( ...$follows['section'], ...$follows['topic'] ), false );
		$this->authors->prime( $follows['author'] );
		$items = array();
		foreach ( $follows as $type => $ids ) {
			foreach ( $ids as $id ) {
				$item = $this->describe_item( $type, $id );
				if ( $item ) {
					$items[] = $item;
				}
			}
		}
		return $items;
	}

	/**
	 * Saved articles that are still public.
	 *
	 * @param int $user_id WordPress user.
	 * @param int $page    Number of the page.
	 * @param int $size    Articles on a page.
	 * @return array{ids: list<int>, has_more: bool}
	 */
	public function list_saved( int $user_id, int $page, int $size ): array {
		$ids = $this->saved->find_for( $user_id, $size + 1, ( $page - 1 ) * $size );
		$this->articles->prime( $ids );
		return array(
			'ids'      => array_values( array_filter( array_slice( $ids, 0, $size ), fn( int $id ): bool => null !== $this->articles->describe( $id ) ) ),
			'has_more' => count( $ids ) > $size,
		);
	}

	/**
	 * Newest articles of everything that somebody follows.
	 *
	 * @param int $user_id WordPress user.
	 * @param int $page    Number of the page.
	 * @param int $size    Articles on a page.
	 * @return array{ids: list<int>, has_more: bool}
	 */
	public function list_new( int $user_id, int $page, int $size ): array {
		$follows = $this->follows->find_for( $user_id );
		$offset  = ( $page - 1 ) * $size;
		$ids     = $offset >= self::MOST_NEW ? array() : $this->lists->find_followed( array( ...$follows['section'], ...$follows['topic'] ), $follows['author'], $size + 1, $offset );
		return array(
			'ids'      => $this->articles->keep_listed( array_slice( $ids, 0, $size ) ),
			'has_more' => count( $ids ) > $size && $offset + $size < self::MOST_NEW,
		);
	}

	/**
	 * What the script marks on a page.
	 *
	 * @param int       $user_id     WordPress user.
	 * @param list<int> $article_ids Articles with a button.
	 * @return array{saved: list<int>, follows: array{section: list<int>, topic: list<int>, author: list<int>}}
	 */
	public function describe_marks( int $user_id, array $article_ids ): array {
		return array(
			'saved'   => $this->saved->keep_saved( $user_id, $article_ids ),
			'follows' => $this->follows->find_for( $user_id ),
		);
	}
}
