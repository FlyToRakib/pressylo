<?php
/**
 * Articles for the sitemaps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Seo;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the table of the articles, because WordPress does not know which ones search engines may see.
 */
final class SitemapRepository extends Repository {

	/**
	 * What search engines may see. The same rules as in PageDescriber.
	 */
	private const OPEN = "post_status = 'publish' AND needs_review = 0 AND ( embargo_until IS NULL OR embargo_until <= %s ) AND search_settings NOT LIKE %s AND search_settings NOT LIKE %s";

	/**
	 * Some articles, the oldest first.
	 *
	 * @param int       $limit           Most of them.
	 * @param int       $offset          How many are left out.
	 * @param list<int> $hidden_sections Sections that are not shown.
	 * @param bool      $has_sponsored   Whether sponsored ones are shown.
	 * @return list<array<string, mixed>>
	 */
	public function find_open( int $limit, int $offset, array $hidden_sections, bool $has_sponsored ): array {
		list( $where, $values ) = $this->write_condition( $hidden_sections, $has_sponsored );
		return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT id, published_at, updated_public_at FROM %i WHERE {$where} ORDER BY id LIMIT %d OFFSET %d", array( $this->get_full_table_name(), ...$values, $limit, $offset ) ) );
	}

	/**
	 * How many there are.
	 *
	 * @param list<int> $hidden_sections Sections that are not shown.
	 * @param bool      $has_sponsored   Whether sponsored ones are shown.
	 */
	public function count_open( array $hidden_sections, bool $has_sponsored ): int {
		list( $where, $values ) = $this->write_condition( $hidden_sections, $has_sponsored );
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE {$where}", array( $this->get_full_table_name(), ...$values ) );
	}

	/**
	 * Sections or topics with enough articles.
	 *
	 * @param string $taxonomy Sections or topics.
	 * @param int    $least    Fewest articles.
	 * @param int    $limit    Most of them.
	 * @param int    $offset   How many are left out.
	 * @return list<array{id: int, published_at: string}> With the moment of the newest article.
	 */
	public function find_full_terms( string $taxonomy, int $least, int $limit, int $offset ): array {
		global $wpdb;
		$rows = $this->database->select_rows( 'SELECT t.term_id, MAX( t.published_at ) AS published_at FROM %i t JOIN %i x ON x.term_id = t.term_id AND x.taxonomy = %s GROUP BY t.term_id HAVING COUNT(*) >= %d ORDER BY t.term_id LIMIT %d OFFSET %d', array( $this->database->get_table( 'article_terms' ), $wpdb->term_taxonomy, $taxonomy, $least, $limit, $offset ) );
		return array_map(
			static fn( array $row ): array => array(
				'id'           => (int) $row['term_id'],
				'published_at' => (string) $row['published_at'],
			),
			$rows
		);
	}

	/**
	 * How many sections or topics have enough articles.
	 *
	 * @param string $taxonomy Sections or topics.
	 * @param int    $least    Fewest articles.
	 */
	public function count_full_terms( string $taxonomy, int $least ): int {
		global $wpdb;
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM ( SELECT t.term_id FROM %i t JOIN %i x ON x.term_id = t.term_id AND x.taxonomy = %s GROUP BY t.term_id HAVING COUNT(*) >= %d ) AS full_terms', array( $this->database->get_table( 'article_terms' ), $wpdb->term_taxonomy, $taxonomy, $least ) );
	}

	/**
	 * The condition and its values.
	 *
	 * @param list<int> $hidden_sections Sections that are not shown.
	 * @param bool      $has_sponsored   Whether sponsored ones are shown.
	 * @return array{string, list<mixed>}
	 */
	private function write_condition( array $hidden_sections, bool $has_sponsored ): array {
		$where  = self::OPEN . ( $has_sponsored ? '' : ' AND is_sponsored = 0' );
		$values = array( gmdate( 'Y-m-d H:i:s' ), '%"is_hidden":true%', '%"original_url":"http%' );
		if ( $hidden_sections ) {
			$where .= ' AND main_section_id NOT IN ( ' . Database::list_placeholders( count( $hidden_sections ) ) . ' )';
			$values = array( ...$values, ...$hidden_sections );
		}
		return array( $where, $values );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'article_details';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                => 'int',
			'published_at'      => 'text',
			'updated_public_at' => 'text',
		);
	}
}
