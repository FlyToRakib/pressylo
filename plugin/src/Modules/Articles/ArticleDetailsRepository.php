<?php
/**
 * What WordPress does not know about an article.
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
 * One row for each article, with the id of the article. Status, date, section
 * and author are copies, so every list of the Newsroom is one fast query.
 */
final class ArticleDetailsRepository extends Repository {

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
	 * Articles from before Pressylo.
	 *
	 * @param int $after_id Only with a larger id.
	 * @param int $limit    Most articles.
	 * @return list<int>
	 */
	public function find_without_details( int $after_id, int $limit ): array {
		global $wpdb;
		$rows = $this->database->select_rows( "SELECT p.ID FROM %i p LEFT JOIN %i d ON d.id = p.ID WHERE p.post_type = 'post' AND p.post_status <> 'auto-draft' AND p.ID > %d AND d.id IS NULL ORDER BY p.ID LIMIT %d", array( $wpdb->posts, $this->get_full_table_name(), $after_id, $limit ) );
		return array_map( intval( ... ), array_column( $rows, 'ID' ) );
	}

	/**
	 * Published articles whose time is over.
	 *
	 * @param int $limit Most articles.
	 * @return list<array<string, mixed>>
	 */
	public function find_expired( int $limit ): array {
		$rows = $this->database->select_rows( "SELECT * FROM %i WHERE expires_at <= %s AND post_status = 'publish' ORDER BY expires_at LIMIT %d", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ), $limit ) );
		return array_map( $this->convert_row( ... ), $rows );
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
			$conditions[] = 'id IN ( SELECT r.object_id FROM %i r JOIN %i t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE t.term_id = %d )';
			array_push( $values, $wpdb->term_relationships, $wpdb->term_taxonomy, $wanted );
			return true;
		}
		if ( 'published_from' === $filter || 'published_until' === $filter ) {
			$conditions[] = 'published_from' === $filter ? 'published_at >= %s' : 'published_at <= %s';
			$values[]     = $wanted;
			return true;
		}
		if ( 'is_in_trash' === $filter ) {
			$conditions[] = $wanted ? "post_status = 'trash'" : "post_status <> 'trash'";
			return true;
		}
		return false;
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
			'source_name'       => 'text',
			'front_headline'    => 'text',
			'social_headline'   => 'text',
			'label'             => 'text',
			'word_count'        => 'int',
			'push_mode'         => 'text',
			'ai_use'            => 'text',
			'ai_fields'         => 'json',
			'needs_review'      => 'bool',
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
				source_name varchar(190) NOT NULL,
				front_headline varchar(300) NOT NULL,
				social_headline varchar(300) NOT NULL,
				label varchar(20) NOT NULL,
				word_count int(10) unsigned NOT NULL,
				push_mode varchar(20) NOT NULL,
				ai_use varchar(20) NOT NULL,
				ai_fields text NOT NULL,
				needs_review tinyint(1) NOT NULL,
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
				KEY section_published (main_section_id,post_status,published_at),
				KEY author_updated (author_id,updated_at),
				KEY desk_updated (desk_id,updated_at),
				KEY updated_at (updated_at),
				KEY review_published (needs_review,published_at),
				KEY embargo_until (embargo_until),
				KEY expires_at (expires_at)';
	}
}
