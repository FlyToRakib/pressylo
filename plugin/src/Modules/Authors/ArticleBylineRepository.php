<?php
/**
 * Who made which article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Authors;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each person and role.
 */
final class ArticleBylineRepository extends Repository {

	/**
	 * Counting more than these takes too long to do it each time.
	 */
	private const LARGE = 10000;

	private const LARGE_COUNTS = 'pressylo_large_author_counts';

	/**
	 * Bylines of some articles, in their order.
	 *
	 * @param list<int> $article_ids Articles.
	 * @return array<int, list<array{author_profile_id: int, credit_role: string, display_name: string, slug: string, user_id: int}>> By article.
	 */
	public function get_for( array $article_ids ): array {
		if ( ! $article_ids ) {
			return array();
		}
		$bylines = array();
		$rows    = $this->database->select_rows(
			'SELECT b.article_id, b.author_profile_id, b.credit_role, p.display_name, p.slug, p.user_id FROM %i b JOIN %i p ON p.id = b.author_profile_id WHERE b.article_id IN (' . Database::list_placeholders( count( $article_ids ) ) . ') ORDER BY b.article_id, b.position, b.id',
			array( $this->get_full_table_name(), $this->database->get_table( 'author_profiles' ), ...$article_ids )
		);
		foreach ( $rows as $row ) {
			$bylines[ (int) $row['article_id'] ][] = array(
				'author_profile_id' => (int) $row['author_profile_id'],
				'credit_role'       => (string) $row['credit_role'],
				'display_name'      => (string) $row['display_name'],
				'slug'              => (string) $row['slug'],
				'user_id'           => (int) $row['user_id'],
			);
		}
		return $bylines;
	}

	/**
	 * Replaces the bylines of an article.
	 *
	 * @param int                                                      $article_id The article.
	 * @param list<array{author_profile_id: int, credit_role: string}> $bylines    In their order. Empty when the article is deleted.
	 */
	public function save( int $article_id, array $bylines ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		if ( ! $bylines ) {
			return;
		}
		$rows = array();
		foreach ( $bylines as $position => $byline ) {
			$rows[] = array(
				'article_id'        => $article_id,
				'author_profile_id' => $byline['author_profile_id'],
				'credit_role'       => $byline['credit_role'],
				'position'          => $position,
			);
		}
		$this->database->insert_many( $this->get_table_name(), $rows );
	}

	/**
	 * Gives all articles of one profile to another one. Where both are named
	 * with the same role, one is enough.
	 *
	 * @param int $from Old profile.
	 * @param int $to   New profile.
	 */
	public function move( int $from, int $to ): void {
		$this->database->execute( 'UPDATE IGNORE %i SET author_profile_id = %d WHERE author_profile_id = %d', array( $this->get_full_table_name(), $to, $from ) );
		$this->database->execute( 'DELETE FROM %i WHERE author_profile_id = %d', array( $this->get_full_table_name(), $from ) );
		delete_transient( self::LARGE_COUNTS );
	}

	/**
	 * How many articles name some profiles. Large numbers are up to an hour old.
	 *
	 * @param list<int> $profile_ids Profiles.
	 * @return array<int, int> By profile.
	 */
	public function count_articles( array $profile_ids ): array {
		if ( ! $profile_ids ) {
			return array();
		}
		$known   = get_transient( self::LARGE_COUNTS );
		$counts  = array_intersect_key( is_array( $known ) ? $known : array(), array_flip( $profile_ids ) );
		$missing = array_values( array_diff( $profile_ids, array_keys( $counts ) ) );
		if ( ! $missing ) {
			return $counts;
		}
		$large = array();
		$rows  = $this->database->select_rows( 'SELECT author_profile_id, COUNT(DISTINCT article_id) AS number FROM %i WHERE author_profile_id IN (' . Database::list_placeholders( count( $missing ) ) . ') GROUP BY author_profile_id', array( $this->get_full_table_name(), ...$missing ) );
		foreach ( $rows as $row ) {
			$id            = (int) $row['author_profile_id'];
			$counts[ $id ] = (int) $row['number'];
			if ( $counts[ $id ] > self::LARGE ) {
				$large[ $id ] = $counts[ $id ];
			}
		}
		if ( $large ) {
			set_transient( self::LARGE_COUNTS, $large + ( is_array( $known ) ? $known : array() ), HOUR_IN_SECONDS );
		}
		return $counts;
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'article_bylines';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                => 'int',
			'article_id'        => 'int',
			'author_profile_id' => 'int',
			'credit_role'       => 'text',
			'position'          => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				author_profile_id bigint(20) unsigned NOT NULL,
				credit_role varchar(20) NOT NULL,
				position smallint(5) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY article_author (article_id,author_profile_id,credit_role),
				KEY author_article (author_profile_id,article_id)';
	}
}
