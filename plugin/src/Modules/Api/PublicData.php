<?php
/**
 * Public articles as data.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\PublicArticles;
use Pressylo\Modules\Authors\PublicAuthors;
use Pressylo\Modules\Taxonomy\Terms;
use WP_Post;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What readers see on the website, for programs. Nothing here is secret.
 */
final class PublicData {

	/**
	 * What is needed.
	 *
	 * @param PublicArticles $articles Only what is public.
	 * @param PublicAuthors  $authors  Their pages.
	 */
	public function __construct(
		private readonly PublicArticles $articles,
		private readonly PublicAuthors $authors,
	) {
	}

	/**
	 * An article without its text.
	 *
	 * @param int $id The article.
	 * @return array<string, mixed>|null Null when readers may not see it, or only with a password.
	 */
	public function describe_article( int $id ): ?array {
		$article = '' === (string) get_post_field( 'post_password', $id ) ? $this->articles->describe( $id ) : null;
		if ( ! $article ) {
			return null;
		}
		$topics = get_the_terms( $id, Terms::TOPIC );
		return array_intersect_key( $article, array_flip( array( 'id', 'url', 'headline', 'standfirst', 'kicker', 'format', 'label', 'is_breaking', 'is_sponsored', 'is_retracted', 'is_ai_labelled', 'section', 'published_at', 'updated_at', 'word_count', 'reading_minutes', 'dateline', 'language', 'place', 'source' ) ) ) + array(
			'topics'  => array_map( self::describe_term( ... ), is_array( $topics ) ? array_values( $topics ) : array() ),
			'authors' => array_map(
				static fn( array $author ): array => array(
					'id'          => $author['id'],
					'name'        => $author['name'],
					'url'         => $author['url'],
					'credit_role' => $author['credit_role'],
				),
				$this->articles->get_byline( $id )
			),
			'image'   => $this->describe_image( $article['image_id'] ),
		);
	}

	/**
	 * An article with its text.
	 *
	 * @param int $id The article.
	 * @return array<string, mixed>|null Null when readers may not see it.
	 */
	public function describe_whole_article( int $id ): ?array {
		$article = $this->describe_article( $id );
		$post    = get_post( $id );
		if ( ! $article || ! $post instanceof WP_Post ) {
			return null;
		}
		// A withdrawn article keeps its address, but not its text.
		$text = $article['is_retracted'] ? '' : $post->post_content;
		return $article + array( 'content_html' => trim( wp_kses_post( has_blocks( $text ) ? do_blocks( $text ) : wpautop( $text ) ) ) );
	}

	/**
	 * Several articles in their order.
	 *
	 * @param list<int> $ids Articles.
	 * @return list<array<string, mixed>>
	 */
	public function describe_articles( array $ids ): array {
		$this->articles->prime( $ids );
		return array_values( array_filter( array_map( $this->describe_article( ... ), $ids ) ) );
	}

	/**
	 * A picture.
	 *
	 * @param int $id The file.
	 * @return array<string, mixed>|null
	 */
	public function describe_image( int $id ): ?array {
		$file = $id ? wp_get_attachment_image_src( $id, 'large' ) : false;
		return $file ? array(
			'url'    => (string) $file[0],
			'width'  => (int) $file[1],
			'height' => (int) $file[2],
			'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		) + $this->articles->get_image_credit( $id ) : null;
	}

	/**
	 * A section or topic.
	 *
	 * @param WP_Term $term The term.
	 * @return array{id: int, name: string, url: string}
	 */
	public static function describe_term( WP_Term $term ): array {
		$url = get_term_link( $term );
		return array(
			'id'   => $term->term_id,
			'name' => Terms::get_name( $term ),
			'url'  => is_string( $url ) ? $url : '',
		);
	}

	/**
	 * All public authors.
	 *
	 * @param int $limit Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function list_authors( int $limit ): array {
		return array_map(
			fn( array $author ): array => array_intersect_key( $author, array_flip( array( 'id', 'name', 'url', 'job_title', 'biography', 'expertise' ) ) ) + array( 'photo' => $this->describe_image( $author['photo_id'] ) ),
			$this->authors->find_all( $limit )
		);
	}
}
