<?php
/**
 * Finds articles in the search of the Newsroom.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Extension\SearchProvider;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only those that the person sees.
 */
final class ArticleSearch implements SearchProvider {

	/**
	 * What is needed.
	 *
	 * @param Articles $articles Finds articles.
	 */
	public function __construct( private readonly Articles $articles ) {
	}

	/**
	 * Type of the records.
	 */
	public function get_key(): string {
		return 'post';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Articles', 'pressylo' );
	}

	/**
	 * Finds articles.
	 *
	 * @param string $text  What was typed.
	 * @param Actor  $actor Who is searching.
	 * @param int    $limit Most results.
	 * @return list<array{record_id: int, title: string, subtitle: string, route: string}>
	 */
	public function find( string $text, Actor $actor, int $limit ): array {
		$query = ListQuery::from_input(
			array(
				'filter' => array(
					'search'      => $text,
					'is_in_trash' => false,
				),
				'sort'   => '-updated',
				'limit'  => $limit,
			)
		);
		return array_map(
			static fn( array $article ): array => array(
				'record_id' => $article['id'],
				'title'     => '' === $article['headline'] ? __( 'Without headline', 'pressylo' ) : $article['headline'],
				'subtitle'  => implode( ' · ', array_filter( array( ( ArticleStage::tryFrom( $article['stage'] ) ?? ArticleStage::Writing )->get_label(), $article['section_name'] ) ) ),
				'route'     => "/articles/{$article['id']}",
			),
			$this->articles->describe_all( $this->articles->list( $actor, $query )->rows )
		);
	}
}
