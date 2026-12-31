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
	 * The second step for a word that is not frequent and not rare.
	 */
	private const NEWEST_MORE = 20000;

	/**
	 * With so many results nobody needs the older ones.
	 */
	private const ENOUGH_RESULTS = 200;

	/**
	 * With fewer results in the newest articles a word is rare, and the index
	 * answers fast.
	 */
	private const RARE = 25;

	/**
	 * Lists are counted up to here. Readers only see whether there is an older
	 * page, and counting a million articles takes half a second.
	 */
	private const MOST_COUNTED = 10000;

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
	 * When the newest article was published.
	 *
	 * @return string In UTC. Empty when there is none.
	 */
	public function find_last_day(): string {
		return (string) $this->database->select_value( 'SELECT MAX( published_at ) FROM %i', array( $this->database->get_table( 'article_search' ) ) );
	}

	/**
	 * How many articles there are in a period, up to 10,000.
	 *
	 * @param string $from  Published at this moment or later. Empty for all.
	 * @param string $until Published before this moment. Empty for all.
	 */
	public function count_all( string $from = '', string $until = '' ): int {
		list( $condition, $values ) = self::write_period( $from, $until );
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM ( SELECT article_id FROM %i WHERE {$condition} LIMIT %d ) AS counted", array( $this->database->get_table( 'article_search' ), ...$values, self::MOST_COUNTED ) );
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
	 * How many articles a section or topic has, up to 10,000.
	 *
	 * @param int $term_id Section or topic.
	 */
	public function count_in_term( int $term_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM ( SELECT article_id FROM %i WHERE term_id = %d LIMIT %d ) AS counted', array( $this->database->get_table( 'article_terms' ), $term_id, self::MOST_COUNTED ) );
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
	 * How many articles there are in some formats, up to 10,000.
	 *
	 * @param list<string> $formats Formats.
	 */
	public function count_by_format( array $formats ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM ( SELECT id FROM %i WHERE story_format IN (' . Database::list_placeholders( count( $formats ), '%s' ) . ") AND post_status = 'publish' LIMIT %d ) AS counted", array( $this->database->get_table( 'article_details' ), ...$formats, self::MOST_COUNTED ) );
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
	 * Articles with all words, newest first. A frequent word is slow in every
	 * full-text index, but the newest articles already have enough results.
	 *
	 * @param list<string> $words      Words with three letters or more.
	 * @param int          $section_id Only in this section. 0 for all.
	 * @param string       $from       Published at this moment or later. Empty for all.
	 * @param string       $until      Published before this moment. Empty for all.
	 * @return list<int>
	 */
	public function search( array $words, int $section_id = 0, string $from = '', string $until = '' ): array {
		foreach ( array( self::NEWEST, self::NEWEST_MORE ) as $newest ) {
			$found = $this->search_in_newest( $words, $section_id, $from, $until, $newest, true );
			if ( count( $found ) >= self::ENOUGH_RESULTS ) {
				return $found;
			}
			if ( count( $found ) < self::RARE ) {
				break;
			}
		}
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
	 * Words in the newest articles, read one by one. For short words, which the
	 * index does not know, and for frequent ones.
	 *
	 * @param list<string> $words      Words.
	 * @param int          $section_id Only in this section. 0 for all.
	 * @param string       $from       Published at this moment or later. Empty for all.
	 * @param string       $until      Published before this moment. Empty for all.
	 * @param int          $newest     How many articles are read.
	 * @param bool         $is_start   Whether a word of the article must begin with it.
	 * @return list<int>
	 */
	public function search_in_newest( array $words, int $section_id = 0, string $from = '', string $until = '', int $newest = self::NEWEST, bool $is_start = false ): array {
		global $wpdb;
		list( $condition, $values ) = self::write_period( $from, $until );
		$join                       = '';
		$tables                     = array( $this->database->get_table( 'article_search' ) );
		if ( $section_id > 0 ) {
			$join      = ' JOIN %i t ON t.article_id = s.article_id AND t.term_id = %d';
			$tables[]  = $this->database->get_table( 'article_terms' );
			$tables[]  = $section_id;
			$condition = str_replace( 'published_at', 's.published_at', $condition );
		}
		$likes  = implode( ' AND ', array_fill( 0, count( $words ), $is_start ? "CONCAT( ' ', search_text ) LIKE %s" : 'search_text LIKE %s' ) );
		$values = array( ...$tables, ...$values, $newest, ...array_map( static fn( string $word ): string => ( $is_start ? '% ' : '%' ) . $wpdb->esc_like( $word ) . '%', $words ), self::MOST_RESULTS );
		return $this->select( "SELECT article_id FROM ( SELECT s.article_id, s.published_at, s.search_text FROM %i s{$join} WHERE {$condition} ORDER BY s.published_at DESC LIMIT %d ) AS newest WHERE {$likes} ORDER BY published_at DESC, article_id DESC LIMIT %d", $values );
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
