<?php
/**
 * What WordPress does not know about an article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each article, with the id of the article. Status, date, section
 * and author are copies, so every list of the Newsroom is one fast query.
 */
final class ArticleDetailsRepository extends Repository {

	/**
	 * How far back all headlines are searched, counted in ids. Older articles
	 * are found by the words that readers find, or as drafts.
	 */
	private const NEWEST = 5000;

	/**
	 * Most headlines that a search takes from drafts, and from the newest.
	 */
	private const MOST_RESULTS = 500;

	/**
	 * A topic with more articles is looked up article by article.
	 */
	private const LARGE_TOPIC = 2000;

	/**
	 * Changes copies without counting it as somebody's edit.
	 *
	 * @param int                  $id      The article.
	 * @param array<string, mixed> $values  Columns.
	 * @param bool                 $is_edit It was edited outside of the Newsroom, so whoever has it open there must be told.
	 */
	public function update_copies( int $id, array $values, bool $is_edit ): void {
		$this->database->update( $this->get_table_name(), $this->convert_values( $values ), 'id = %d', array( $id ) );
		if ( $is_edit ) {
			$this->database->execute( 'UPDATE %i SET lock_version = lock_version + 1 WHERE id = %d', array( $this->get_full_table_name(), $id ) );
		}
	}

	/**
	 * Gives everything that is not published to another person. The names above
	 * the articles stay.
	 *
	 * @param int $user_id     Who had it.
	 * @param int $new_user_id Who gets it.
	 * @return int How many.
	 */
	public function give_open_to( int $user_id, int $new_user_id ): int {
		global $wpdb;
		$rows = $this->database->select_rows(
			"SELECT id FROM %i WHERE author_id = %d AND post_status IN ( 'draft', 'pending', 'auto-draft' )",
			array( $this->get_full_table_name(), $user_id )
		);
		foreach ( $rows as $row ) {
			$this->database->execute( 'UPDATE %i SET post_author = %d WHERE ID = %d', array( $wpdb->posts, $new_user_id, $row['id'] ) );
			$this->database->execute( 'UPDATE %i SET author_id = %d WHERE id = %d', array( $this->get_full_table_name(), $new_user_id, $row['id'] ) );
			clean_post_cache( (int) $row['id'] );
		}
		return count( $rows );
	}

	/**
	 * When an article was changed for the last time.
	 *
	 * @return string In UTC. Empty when there is none.
	 */
	public function find_last_change(): string {
		return (string) $this->database->select_value( 'SELECT MAX( updated_at ) FROM %i', array( $this->get_full_table_name() ) );
	}

	/**
	 * WordPress gave all articles of a deleted account to somebody else.
	 *
	 * @param int $user_id     The deleted account.
	 * @param int $new_user_id Who has them now.
	 */
	public function follow_new_author( int $user_id, int $new_user_id ): void {
		$this->database->execute( 'UPDATE %i SET author_id = %d WHERE author_id = %d', array( $this->get_full_table_name(), $new_user_id, $user_id ) );
	}

	/**
	 * Articles from before Pressylo, the newest first.
	 *
	 * @param int $before_id Only with a smaller id.
	 * @param int $limit     Most articles.
	 * @return list<int>
	 */
	public function find_without_details( int $before_id, int $limit ): array {
		global $wpdb;
		$rows = $this->database->select_rows( "SELECT p.ID FROM %i p LEFT JOIN %i d ON d.id = p.ID WHERE p.post_type = 'post' AND p.post_status <> 'auto-draft' AND p.ID < %d AND d.id IS NULL ORDER BY p.ID DESC LIMIT %d", array( $wpdb->posts, $this->get_full_table_name(), $before_id, $limit ) );
		return array_map( intval( ... ), array_column( $rows, 'ID' ) );
	}

	/**
	 * Published articles whose time is over and that are still in the lists, or
	 * that should have left the website.
	 *
	 * @param int $limit Most articles.
	 * @return list<array<string, mixed>>
	 */
	public function find_expired( int $limit ): array {
		$rows = $this->database->select_rows( "SELECT d.* FROM %i d LEFT JOIN %i s ON s.article_id = d.id WHERE d.expires_at <= %s AND d.post_status = 'publish' AND ( s.article_id IS NOT NULL OR d.expiry_action = %s ) ORDER BY d.expires_at LIMIT %d", array( $this->get_full_table_name(), $this->database->get_table( 'article_search' ), gmdate( 'Y-m-d H:i:s' ), ExpiryAction::Unpublish->value, $limit ) );
		return array_map( $this->convert_row( ... ), $rows );
	}

	/**
	 * Planned articles whose time was more than a minute ago.
	 *
	 * @param int $limit Most articles.
	 * @return list<int>
	 */
	public function find_missed( int $limit ): array {
		$rows = $this->database->select_rows( "SELECT id FROM %i WHERE post_status = 'future' AND published_at <= %s ORDER BY published_at LIMIT %d", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', time() - MINUTE_IN_SECONDS ), $limit ) );
		return array_map( intval( ... ), array_column( $rows, 'id' ) );
	}

	/**
	 * Removes the row of a deleted article.
	 *
	 * @param int $id The article.
	 */
	public function forget( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'article_details';
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'ids'          => 'id',
			'stage'        => 'stage',
			'post_status'  => 'post_status',
			'section_id'   => 'main_section_id',
			'desk_id'      => 'desk_id',
			'author_id'    => 'author_id',
			'story_format' => 'story_format',
			'needs_review' => 'needs_review',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'updated'   => 'updated_at',
			'published' => 'published_at',
			'due'       => 'due_at',
		);
	}

	/**
	 * A draft is not published, and many articles have no deadline.
	 *
	 * @return list<string>
	 */
	protected function get_empty_sorts(): array {
		return array( 'published', 'due' );
	}

	/**
	 * Where an article belongs.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array(
			'own'     => 'author_id',
			'section' => 'main_section_id',
			'desk'    => 'desk_id',
		);
	}

	/**
	 * Condition for lists of WordPress: what is published, and what somebody
	 * may see.
	 *
	 * @param AccessScope $scope What the person may see.
	 * @return string With " AND " in front.
	 */
	public function write_list_limit( AccessScope $scope ): string {
		global $wpdb;
		$conditions = array();
		$values     = array( $wpdb->posts, $wpdb->posts, $wpdb->posts, $this->get_full_table_name() );
		$this->add_scope( $scope, $conditions, $values );
		$query = " AND ( %i.post_type <> 'post' OR %i.post_status = 'publish' OR %i.ID IN ( SELECT id FROM %i WHERE " . implode( ' AND ', $conditions ) . ' ) )';
		return (string) $wpdb->prepare( $query, $values ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Only placeholders.
	}

	/**
	 * Search by words, topics and days.
	 *
	 * @param string       $filter     Name of the filter.
	 * @param mixed        $wanted     What is wanted.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	protected function add_special_filter( string $filter, mixed $wanted, array &$conditions, array &$values ): bool {
		global $wpdb;
		if ( 'topic_id' === $filter ) {
			$this->add_topic( (int) $wanted, $conditions, $values );
			return true;
		}
		$comparisons = array(
			'published_from'  => 'published_at >= %s',
			'published_until' => 'published_at <= %s',
			'due_from'        => 'due_at >= %s',
			'due_until'       => 'due_at <= %s',
			'not_author_id'   => 'author_id <> %d',
		);
		if ( isset( $comparisons[ $filter ] ) ) {
			$conditions[] = $comparisons[ $filter ];
			$values[]     = $wanted;
			return true;
		}
		if ( 'search' === $filter ) {
			$this->add_search( trim( (string) $wanted ), $conditions, $values );
			return true;
		}
		if ( 'is_in_trash' === $filter ) {
			$conditions[] = $wanted ? "post_status = 'trash'" : "post_status <> 'trash'";
			return true;
		}
		return false;
	}

	/**
	 * Articles of a topic. The numbers of a small one are read first. For a
	 * large one the newest articles are looked through, because one in some
	 * hundred has it. One query for both would read the whole table.
	 *
	 * @param int          $topic_id   The topic.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	private function add_topic( int $topic_id, array &$conditions, array &$values ): void {
		global $wpdb;
		$key  = (int) $this->database->select_value( 'SELECT term_taxonomy_id FROM %i WHERE term_id = %d', array( $wpdb->term_taxonomy, $topic_id ) );
		$rows = $this->database->select_rows( 'SELECT object_id FROM %i WHERE term_taxonomy_id = %d ORDER BY object_id DESC LIMIT %d', array( $wpdb->term_relationships, $key, self::LARGE_TOPIC + 1 ) );
		if ( count( $rows ) <= self::LARGE_TOPIC ) {
			self::add_ids( array_map( intval( ... ), array_column( $rows, 'object_id' ) ), $conditions, $values );
			return;
		}
		$conditions[] = '( SELECT COUNT(*) FROM %i r WHERE r.object_id = %i.id AND r.term_taxonomy_id = %d ) > 0';
		array_push( $values, $wpdb->term_relationships, $this->get_full_table_name(), $key );
	}

	/**
	 * Only these articles.
	 *
	 * @param list<int>    $ids        Their numbers.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	private static function add_ids( array $ids, array &$conditions, array &$values ): void {
		$conditions[] = $ids ? 'id IN (' . Database::list_placeholders( count( $ids ) ) . ')' : '1 = 0';
		array_push( $values, ...$ids );
	}

	/**
	 * Finds a number, words in headlines of drafts and of the newest articles,
	 * and words of all published articles. Each question has its own index.
	 *
	 * @param string       $text       What was typed.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	private function add_search( string $text, array &$conditions, array &$values ): void {
		global $wpdb;
		$newest = (int) $this->database->select_value( 'SELECT MAX( ID ) FROM %i', array( $wpdb->posts ) );
		$part   = '%' . $wpdb->esc_like( $text ) . '%';
		$rows   = $this->database->select_rows(
			"( SELECT ID FROM %i WHERE post_type = 'post' AND post_status IN ( 'draft', 'pending', 'future', 'private', 'trash' ) AND post_title LIKE %s ORDER BY ID DESC LIMIT %d ) UNION ( SELECT ID FROM %i WHERE post_type = 'post' AND ID > %d AND post_title LIKE %s ORDER BY ID DESC LIMIT %d )",
			array( $wpdb->posts, $part, self::MOST_RESULTS, $wpdb->posts, $newest - self::NEWEST, $part, self::MOST_RESULTS )
		);
		$ids    = array_map( intval( ... ), array_column( $rows, 'ID' ) );
		// The index has no words with less than three letters.
		$parts = preg_split( '/[^\p{L}\p{M}\p{N}]+/u', $text );
		$words = array_values( array_filter( $parts ? $parts : array(), static fn( string $word ): bool => mb_strlen( $word ) > 2 ) );
		if ( $words ) {
			array_push( $ids, ...( new ReaderListRepository( $this->database ) )->search( $words ) );
		}
		if ( ctype_digit( $text ) ) {
			$ids[] = (int) $text;
		}
		self::add_ids( array_values( array_unique( $ids ) ), $conditions, $values );
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                => 'int',
			'stage'             => 'text',
			'story_format'      => 'text',
			'main_section_id'   => 'int',
			'desk_id'           => 'int',
			'post_status'       => 'text',
			'published_at'      => 'text',
			'author_id'         => 'int',
			'priority'          => 'int',
			'due_at'            => 'text',
			'embargo_until'     => 'text',
			'expires_at'        => 'text',
			'expiry_action'     => 'text',
			'is_breaking'       => 'bool',
			'is_exclusive'      => 'bool',
			'is_sponsored'      => 'bool',
			'sponsor_id'        => 'int',
			'ad_mode'           => 'text',
			'has_paid_links'    => 'bool',
			'lead_media'        => 'json',
			'format_fields'     => 'json',
			'search_settings'   => 'json',
			'related_ids'       => 'json',
			'place_name'        => 'text',
			'kicker'            => 'text',
			'dateline'          => 'text',
			'language'          => 'text',
			'source_name'       => 'text',
			'front_headline'    => 'text',
			'social_headline'   => 'text',
			'label'             => 'text',
			'word_count'        => 'int',
			'push_mode'         => 'text',
			'push_text'         => 'text',
			'ai_use'            => 'text',
			'ai_fields'         => 'json',
			'needs_review'      => 'bool',
			'review_limits'     => 'text',
			'reviewed_by'       => 'int',
			'reviewed_at'       => 'text',
			'updated_public_at' => 'text',
			'retracted_at'      => 'text',
			'created_at'        => 'text',
			'updated_at'        => 'text',
			'lock_version'      => 'int',
		);
	}

	/**
	 * Definition of the table. Each index also contains the id, because that is
	 * the primary key.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL,
				stage varchar(20) NOT NULL,
				story_format varchar(20) NOT NULL,
				main_section_id bigint(20) unsigned NOT NULL,
				desk_id bigint(20) unsigned NOT NULL,
				post_status varchar(20) NOT NULL,
				published_at datetime NULL,
				author_id bigint(20) unsigned NOT NULL,
				priority tinyint(3) unsigned NOT NULL,
				due_at datetime NULL,
				embargo_until datetime NULL,
				expires_at datetime NULL,
				expiry_action varchar(20) NOT NULL,
				is_breaking tinyint(1) NOT NULL,
				is_exclusive tinyint(1) NOT NULL,
				is_sponsored tinyint(1) NOT NULL,
				sponsor_id bigint(20) unsigned NOT NULL,
				ad_mode varchar(20) NOT NULL,
				has_paid_links tinyint(1) NOT NULL,
				lead_media text NOT NULL,
				format_fields text NOT NULL,
				search_settings text NOT NULL,
				related_ids text NOT NULL,
				place_name varchar(190) NOT NULL,
				kicker varchar(190) NOT NULL,
				dateline varchar(190) NOT NULL,
				language varchar(20) NOT NULL,
				source_name varchar(190) NOT NULL,
				front_headline varchar(300) NOT NULL,
				social_headline varchar(300) NOT NULL,
				label varchar(20) NOT NULL,
				word_count int(10) unsigned NOT NULL,
				push_mode varchar(20) NOT NULL,
				push_text varchar(150) NOT NULL,
				ai_use varchar(20) NOT NULL,
				ai_fields text NOT NULL,
				needs_review tinyint(1) NOT NULL,
				review_limits varchar(10) NOT NULL,
				reviewed_by bigint(20) unsigned NOT NULL,
				reviewed_at datetime NULL,
				updated_public_at datetime NULL,
				retracted_at datetime NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY stage_due (stage,due_at),
				KEY status_published (post_status,published_at),
				KEY format_published (story_format,post_status,published_at),
				KEY section_published (main_section_id,post_status,published_at),
				KEY author_updated (author_id,updated_at),
				KEY desk_updated (desk_id,updated_at),
				KEY updated_at (updated_at),
				KEY published_at (published_at),
				KEY review_published (needs_review,published_at),
				KEY embargo_until (embargo_until),
				KEY expires_at (expires_at)';
	}
}
