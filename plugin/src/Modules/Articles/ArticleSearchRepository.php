<?php
/**
 * Words of the published articles.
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
 * Title, short text, content and names, without any code.
 */
final class ArticleSearchRepository extends Repository {

	/**
	 * Replaces the words of an article.
	 *
	 * @param int    $article_id   The article.
	 * @param string $published_at When it was published.
	 * @param string $search_text  Empty when readers do not see it.
	 */
	public function save( int $article_id, string $published_at, string $search_text ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		if ( '' !== $search_text ) {
			$this->database->insert_many(
				$this->get_table_name(),
				array(
					array(
						'article_id'   => $article_id,
						'published_at' => $published_at,
						'search_text'  => $search_text,
					),
				)
			);
		}
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'article_search';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'article_id'   => 'int',
			'published_at' => 'text',
			'search_text'  => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				article_id bigint(20) unsigned NOT NULL,
				published_at datetime NOT NULL,
				search_text longtext NOT NULL,
				PRIMARY KEY  (article_id),
				KEY published_at (published_at,article_id),
				FULLTEXT KEY search_text (search_text)';
	}
}
