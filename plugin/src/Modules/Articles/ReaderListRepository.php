<?php
/**
 * Which articles readers find, and in which order.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only published articles that may be in lists. Each query uses one index, so
 * a million articles are as fast as a hundred.
 */
final class ReaderListRepository {

	/**
	 * Results of a search beyond this place are of no use to anybody.
	 */
	public const MOST_RESULTS = 500;

	/**
	 * Articles that are read word by word when the index cannot help.
	 */
	private const NEWEST = 5000;

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Newest articles.
	 *
	 * @param int    $limit  Most articles.
	 * @param int    $offset How many are left out.
	 * @param string $from   Published at this moment or later. Empty for all.
	 * @param string $until  Published before this moment. Empty for all.
	 * @return list<int>
	 */
	public function find_newest( int $limit, int $offset = 0, string $from = '', string $until = '' ): array {
		list( $condition, $values ) = self::write_period( $from, $until );
		return $this->select( "SELECT article_id FROM %i WHERE {$condition} ORDER BY published_at DESC, article_id DESC LIMIT %d OFFSET %d", array( $this->database->get_table( 'article_search' ), ...$values, $limit, $offset ) );
	}

	/**
	 * How many articles there are in a period.
	 *
	 * @param string $from  Published at this moment or later. Empty for all.
	 * @param string $until Published before this moment. Empty for all.
	 */
	public function count_all( string $from = '', string $until = '' ): int {
		list( $condition, $values ) = self::write_period( $from, $until );
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE {$condition}", array( $this->database->get_table( 'article_search' ), ...$values ) );
	}

	/**
	 * Newest articles of a section or topic.
	 *
	 * @param int $term_id Section with everything below it, or topic.
	 * @param int $limit   Most articles.
	 * @param int $offset  How many are left out.
	 * @return list<int>
	 */
	public function find_in_term( int $term_id, int $limit, int $offset = 0 ): array {
		return $this->select( 'SELECT article_id FROM %i WHERE term_id = %d ORDER BY published_at DESC, article_id DESC LIMIT %d OFFSET %d', array( $this->database->get_table( 'article_terms' ), $term_id, $limit, $offset ) );
	}

	/**
	 * How many articles a section or topic has.
	 *
	 * @param int $term_id Section or topic.
	 */
	public function count_in_term( int $term_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE term_id = %d', array( $this->database->get_table( 'article_terms' ), $term_id ) );
	}

	/**
	 * Newest articles in some formats.
	 *
	 * @param list<string> $formats Formats, e.g. "video".
	 * @param int          $limit   Most articles.
	 * @param int          $offset  How many are left out.
	 * @return list<int>
	 */
	public function find_by_format( array $formats, int $limit, int $offset = 0 ): array {
		return $this->select(
			'SELECT d.id AS article_id FROM %i d JOIN %i s ON s.article_id = d.id WHERE d.story_format IN (' . Database::list_placeholders( count( $formats ), '%s' ) . ") AND d.post_status = 'publish' ORDER BY d.published_at DESC, d.id DESC LIMIT %d OFFSET %d",
			array( $this->database->get_table( 'article_details' ), $this->database->get_table( 'article_search' ), ...$formats, $limit, $offset )
		);
	}

	/**
	 * How many articles there are in some formats.
	 *
	 * @param list<string> $formats Formats.
	 */
	public function count_by_format( array $formats ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE story_format IN (' . Database::list_placeholders( count( $formats ), '%s' ) . ") AND post_status = 'publish'", array( $this->database->get_table( 'article_details' ), ...$formats ) );
	}

	/**
	 * Newest articles of an author.
	 *
	 * @param int $profile_id Profile of the author.
	 * @param int $limit      Most articles.
	 * @param int $offset     How many are left out.
	 * @return list<int>
	 */
	public function find_by_author( int $profile_id, int $limit, int $offset = 0 ): array {
		return $this->select( 'SELECT DISTINCT s.article_id, s.published_at FROM %i b JOIN %i s ON s.article_id = b.article_id WHERE b.author_profile_id = %d ORDER BY s.published_at DESC, s.article_id DESC LIMIT %d OFFSET %d', array( $this->database->get_table( 'article_bylines' ), $this->database->get_table( 'article_search' ), $profile_id, $limit, $offset ) );
	}

	/**
	 * Newest articles of several sections, topics and authors together. The
	 * newest of each are read with an index, so a hundred of them stay fast.
	 *
	 * @param list<int> $term_ids    Sections and topics.
	 * @param list<int> $profile_ids Profiles of authors.
	 * @param int       $limit       Most articles.
	 * @param int       $offset      How many are left out.
	 * @return list<int>
	 */
	public function find_followed( array $term_ids, array $profile_ids, int $limit, int $offset = 0 ): array {
		$parts  = array();
		$values = array();
		foreach ( $term_ids as $term_id ) {
			$parts[] = '( SELECT article_id, published_at FROM %i WHERE term_id = %d ORDER BY published_at DESC, article_id DESC LIMIT %d )';
			array_push( $values, $this->database->get_table( 'article_terms' ), $term_id, $limit + $offset );
		}
		foreach ( $profile_ids as $profile_id ) {
			$parts[] = '( SELECT DISTINCT s.article_id, s.published_at FROM %i b JOIN %i s ON s.article_id = b.article_id WHERE b.author_profile_id = %d ORDER BY s.published_at DESC, s.article_id DESC LIMIT %d )';
			array_push( $values, $this->database->get_table( 'article_bylines' ), $this->database->get_table( 'article_search' ), $profile_id, $limit + $offset );
		}
		return $parts ? $this->select( implode( ' UNION ', $parts ) . ' ORDER BY published_at DESC, article_id DESC LIMIT %d OFFSET %d', array( ...$values, $limit, $offset ) ) : array();
	}

	/**
	 * How many articles an author has.
	 *
	 * @param int $profile_id Profile of the author.
	 */
	public function count_by_author( int $profile_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT( DISTINCT b.article_id ) FROM %i b JOIN %i s ON s.article_id = b.article_id WHERE b.author_profile_id = %d', array( $this->database->get_table( 'article_bylines' ), $this->database->get_table( 'article_search' ), $profile_id ) );
	}

	/**
	 * Articles with all words, newest first.
	 *
	 * @param list<string> $words      Words with three letters or more.
	 * @param int          $section_id Only in this section. 0 for all.
	 * @param string       $from       Published at this moment or later. Empty for all.
	 * @param string       $until      Published before this moment. Empty for all.
	 * @return list<int>
	 */
	public function search( array $words, int $section_id = 0, string $from = '', string $until = '' ): array {
		list( $condition, $values ) = self::write_period( $from, $until );
		$query                      = implode( ' ', array_map( static fn( string $word ): string => "+{$word}*", $words ) );
		$tables                     = array( $this->database->get_table( 'article_search' ) );
		$join                       = '';
		if ( $section_id > 0 ) {
			$join     = ' JOIN %i t ON t.article_id = s.article_id AND t.term_id = %d';
			$tables[] = $this->database->get_table( 'article_terms' );
			$tables[] = $section_id;
		}
		$condition = str_replace( 'published_at', 's.published_at', $condition );
		return $this->select( "SELECT s.article_id FROM %i s{$join} WHERE MATCH(s.search_text) AGAINST (%s IN BOOLEAN MODE) AND {$condition} ORDER BY s.published_at DESC, s.article_id DESC LIMIT %d", array( ...$tables, $query, ...$values, self::MOST_RESULTS ) );
	}

	/**
	 * Short words, which the index does not know, in the newest articles.
	 *
	 * @param list<string> $words      Words.
	 * @param int          $section_id Only in this section. 0 for all.
	 * @param string       $from       Published at this moment or later. Empty for all.
	 * @return list<int>
	 */
	public function search_in_newest( array $words, int $section_id = 0, string $from = '' ): array {
		global $wpdb;
		list( $condition, $values ) = self::write_period( $from, '' );
		$join                       = '';
		$tables                     = array( $this->database->get_table( 'article_search' ) );
		if ( $section_id > 0 ) {
			$join      = ' JOIN %i t ON t.article_id = s.article_id AND t.term_id = %d';
			$tables[]  = $this->database->get_table( 'article_terms' );
			$tables[]  = $section_id;
			$condition = str_replace( 'published_at', 's.published_at', $condition );
		}
		$likes  = implode( ' AND ', array_fill( 0, count( $words ), 'search_text LIKE %s' ) );
		$values = array( ...$tables, ...$values, self::NEWEST, ...array_map( static fn( string $word ): string => '%' . $wpdb->esc_like( $word ) . '%', $words ), self::MOST_RESULTS );
		return $this->select( "SELECT article_id FROM ( SELECT s.article_id, s.published_at, s.search_text FROM %i s{$join} WHERE {$condition} ORDER BY s.published_at DESC LIMIT %d ) AS newest WHERE {$likes} ORDER BY published_at DESC, article_id DESC LIMIT %d", $values );
	}

	/**
	 * How many articles each of some sections has.
	 *
	 * @param list<int> $term_ids Sections.
	 * @return array<int, int> By section, the largest first.
	 */
	public function count_in_terms( array $term_ids ): array {
		if ( ! $term_ids ) {
			return array();
		}
		$rows   = $this->database->select_rows( 'SELECT term_id, COUNT(*) AS number FROM %i WHERE term_id IN (' . Database::list_placeholders( count( $term_ids ) ) . ') GROUP BY term_id ORDER BY number DESC, term_id', array( $this->database->get_table( 'article_terms' ), ...$term_ids ) );
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ (int) $row['term_id'] ] = (int) $row['number'];
		}
		return $counts;
	}

	/**
	 * Topics with the most new articles.
	 *
	 * @param string $from  Published since then.
	 * @param int    $limit Most topics.
	 * @return array<int, int> Number of articles by topic.
	 */
	public function find_busy_topics( string $from, int $limit ): array {
		global $wpdb;
		$rows = $this->database->select_rows( "SELECT t.term_id, COUNT(*) AS number FROM %i s JOIN %i t ON t.article_id = s.article_id JOIN %i x ON x.term_id = t.term_id AND x.taxonomy = 'post_tag' WHERE s.published_at >= %s GROUP BY t.term_id ORDER BY number DESC, t.term_id DESC LIMIT %d", array( $this->database->get_table( 'article_search' ), $this->database->get_table( 'article_terms' ), $wpdb->term_taxonomy, $from, $limit ) );
		$all  = array();
		foreach ( $rows as $row ) {
			$all[ (int) $row['term_id'] ] = (int) $row['number'];
		}
		return $all;
	}

	/**
	 * Condition for a period.
	 *
	 * @param string $from  First moment, or empty.
	 * @param string $until First moment after it, or empty.
	 * @return array{string, list<string>}
	 */
	private static function write_period( string $from, string $until ): array {
		$conditions = array( '1 = 1' );
		$values     = array();
		if ( '' !== $from ) {
			$conditions[] = 'published_at >= %s';
			$values[]     = $from;
		}
		if ( '' !== $until ) {
			$conditions[] = 'published_at < %s';
			$values[]     = $until;
		}
		return array( implode( ' AND ', $conditions ), $values );
	}

	/**
	 * Ids of articles.
	 *
	 * @param string      $query  The query.
	 * @param list<mixed> $values Its values.
	 * @return list<int>
	 */
	private function select( string $query, array $values ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( $query, $values ), 'article_id' ) );
	}
}
