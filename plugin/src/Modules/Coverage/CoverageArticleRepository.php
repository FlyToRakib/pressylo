<?php
/**
 * Articles of special coverage.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Coverage;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In the order in which readers should read them.
 */
final class CoverageArticleRepository extends Repository {

	/**
	 * Articles of a package in their order.
	 *
	 * @param int $package_id The package.
	 * @return list<int>
	 */
	public function find_articles( int $package_id ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT article_id FROM %i WHERE package_id = %d ORDER BY position, id LIMIT %d', array( $this->get_full_table_name(), $package_id, CoveragePackages::MOST_ARTICLES ) ), 'article_id' ) );
	}

	/**
	 * Packages of an article.
	 *
	 * @param int $article_id The article.
	 * @return list<int>
	 */
	public function find_packages( int $article_id ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT package_id FROM %i WHERE article_id = %d ORDER BY id DESC LIMIT 20', array( $this->get_full_table_name(), $article_id ) ), 'package_id' ) );
	}

	/**
	 * How many articles each of these packages has.
	 *
	 * @param list<int> $package_ids Packages.
	 * @return array<int, int>
	 */
	public function count_in( array $package_ids ): array {
		if ( ! $package_ids ) {
			return array();
		}
		$rows   = $this->database->select_rows( 'SELECT package_id, COUNT(*) AS number FROM %i WHERE package_id IN (' . Database::list_placeholders( count( $package_ids ) ) . ') GROUP BY package_id', array( $this->get_full_table_name(), ...$package_ids ) );
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ (int) $row['package_id'] ] = (int) $row['number'];
		}
		return $counts;
	}

	/**
	 * Puts these articles in place of the former ones.
	 *
	 * @param int       $package_id  The package.
	 * @param list<int> $article_ids In their order.
	 */
	public function replace( int $package_id, array $article_ids ): void {
		$this->database->execute( 'DELETE FROM %i WHERE package_id = %d', array( $this->get_full_table_name(), $package_id ) );
		if ( $article_ids ) {
			$this->database->insert_many(
				$this->get_table_name(),
				array_map(
					static fn( int $id, int $position ): array => array(
						'package_id' => $package_id,
						'article_id' => $id,
						'position'   => $position,
					),
					$article_ids,
					array_keys( $article_ids )
				)
			);
		}
	}

	/**
	 * An article was deleted.
	 *
	 * @param int $article_id The article.
	 */
	public function forget_article( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'coverage_articles';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'         => 'int',
			'package_id' => 'int',
			'article_id' => 'int',
			'position'   => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				package_id bigint(20) unsigned NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				position smallint(5) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY package_article (package_id,article_id),
				KEY article_id (article_id)';
	}
}
