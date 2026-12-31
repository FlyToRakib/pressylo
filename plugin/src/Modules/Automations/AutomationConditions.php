<?php
/**
 * When an automation holds for an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Automations;

use Pressylo\Modules\Authors\ArticleBylineRepository;
use Pressylo\Modules\Articles\ArticleLanguage;
use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Modules\Taxonomy\Terms;
use Pressylo\Platform\Actions\InputFields;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A fixed list of fields. All conditions must be right.
 */
final class AutomationConditions {

	public const FIELDS = array( 'section', 'topic', 'author', 'format', 'language', 'is_breaking', 'is_written_by_ai', 'stage' );
	public const MOST   = 3;

	/**
	 * What is needed.
	 *
	 * @param ArticleRecords          $records Fields of articles.
	 * @param ArticleBylineRepository $bylines Who has written it.
	 */
	public function __construct(
		private readonly ArticleRecords $records,
		private readonly ArticleBylineRepository $bylines,
	) {
	}

	/**
	 * Schema of one condition.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		return array(
			'type'     => 'array',
			'maxItems' => self::MOST,
			'items'    => InputFields::describe(
				array(
					'field'  => InputFields::choice( self::FIELDS ),
					// One of them is enough. "yes" or "no" for a question.
					'values' => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 50,
						'items'    => InputFields::text( 60, 1 ),
					),
				)
			),
		);
	}

	/**
	 * Whether all of them are right.
	 *
	 * @param list<array{field: string, values: list<string>}> $conditions The conditions.
	 * @param int                                              $article_id The article.
	 */
	public function are_met( array $conditions, int $article_id ): bool {
		if ( ! $conditions ) {
			return true;
		}
		$post = get_post( $article_id );
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		foreach ( $conditions as $condition ) {
			if ( ! array_intersect( $condition['values'], $this->read_field( $condition['field'], $post ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Values of an article.
	 *
	 * @param string  $field One of FIELDS.
	 * @param WP_Post $post  The article.
	 * @return string[]
	 */
	private function read_field( string $field, WP_Post $post ): array {
		$row   = $this->records->get( $post );
		$terms = static function ( string $taxonomy ) use ( $post ): array {
			$ids = wp_get_post_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
			return is_array( $ids ) ? array_map( strval( ... ), $ids ) : array();
		};
		return match ( $field ) {
			'section'          => array_values( array_unique( array_merge( $terms( Terms::SECTION ), ...array_map( static fn( string $id ): array => array_map( strval( ... ), get_ancestors( (int) $id, Terms::SECTION, 'taxonomy' ) ), $terms( Terms::SECTION ) ) ) ) ),
			'topic'            => $terms( Terms::TOPIC ),
			'author'           => array_map( static fn( array $byline ): string => (string) $byline['author_profile_id'], $this->bylines->get_for( array( $post->ID ) )[ $post->ID ] ?? array() ),
			'format'           => array( (string) $row['story_format'] ),
			'language'         => array( ArticleLanguage::get_short_code( (string) $row['language'] ) ),
			'is_breaking'      => array( $row['is_breaking'] ? 'yes' : 'no' ),
			'is_written_by_ai' => array( 'none' === $row['ai_use'] ? 'no' : 'yes' ),
			'stage'            => array( (string) $row['stage'] ),
			default            => array(),
		};
	}
}
