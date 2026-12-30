<?php
/**
 * Which published article is in which list.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The lists of readers use only this table. It has an article in its section and in every section above.
 */
final class ArticleTermRepository extends Repository {

	/**
	 * Replaces the lists of an article.
	 *
	 * @param int       $article_id   The article.
	 * @param string    $published_at When it was published.
	 * @param list<int> $term_ids     Sections and topics. Empty when readers do not see it.
	 */
	public function save( int $article_id, string $published_at, array $term_ids ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		if ( $term_ids ) {
			$this->database->insert_many(
				$this->get_table_name(),
				array_map(
					static fn( int $term_id ): array => array(
						'term_id'      => $term_id,
						'published_at' => $published_at,
						'article_id'   => $article_id,
					),
					$term_ids
				)
			);
		}
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'article_terms';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'term_id'      => 'int',
			'published_at' => 'text',
			'article_id'   => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				term_id bigint(20) unsigned NOT NULL,
				published_at datetime NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (term_id,published_at,article_id),
				KEY article_id (article_id)';
	}
}
