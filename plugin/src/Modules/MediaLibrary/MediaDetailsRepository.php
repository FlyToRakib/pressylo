<?php
/**
 * What WordPress does not know about a file.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each file of the media library.
 */
final class MediaDetailsRepository extends Repository {

	/**
	 * Details of some files that the person may see.
	 *
	 * @param list<int>   $attachment_ids Files.
	 * @param AccessScope $scope          Which ones the person may see.
	 * @return array<int, array<string, mixed>> By file.
	 */
	public function find_by_attachments( array $attachment_ids, AccessScope $scope ): array {
		if ( ! $attachment_ids ) {
			return array();
		}
		$conditions = array( 'attachment_id IN (' . Database::list_placeholders( count( $attachment_ids ) ) . ')' );
		$values     = $attachment_ids;
		$this->add_scope( $scope, $conditions, $values );
		$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE ' . implode( ' AND ', $conditions ), array( $this->get_full_table_name(), ...$values ) );
		return array_column( array_map( $this->convert_row( ... ), $rows ), null, 'attachment_id' );
	}

	/**
	 * Makes or changes the details of a file.
	 *
	 * @param int                  $attachment_id The file.
	 * @param array<string, mixed> $values        Columns.
	 */
	public function save( int $attachment_id, array $values ): void {
		$row = $this->convert_values( $values );
		if ( 0 === $this->database->update( $this->get_table_name(), $row, 'attachment_id = %d', array( $attachment_id ) ) && ! $this->has( $attachment_id ) ) {
			$this->insert(
				$values + array(
					'attachment_id'   => $attachment_id,
					'media_type'      => 'document',
					'uploaded_by'     => 0,
					'credit'          => '',
					'source_name'     => '',
					'licence'         => '',
					'licence_ends_on' => null,
					'focal_x'         => 50,
					'focal_y'         => 50,
					'search_text'     => '',
				)
			);
		}
	}

	/**
	 * Whether a file has details.
	 *
	 * @param int $attachment_id The file.
	 */
	public function has( int $attachment_id ): bool {
		return null !== $this->database->select_value( 'SELECT id FROM %i WHERE attachment_id = %d', array( $this->get_full_table_name(), $attachment_id ) );
	}

	/**
	 * Files from before Pressylo.
	 *
	 * @param int $after_id Only with a larger id.
	 * @param int $limit    Most files.
	 * @return list<int>
	 */
	public function find_without_details( int $after_id, int $limit ): array {
		global $wpdb;
		$rows = $this->database->select_rows( "SELECT p.ID FROM %i p LEFT JOIN %i d ON d.attachment_id = p.ID WHERE p.post_type = 'attachment' AND p.ID > %d AND d.id IS NULL ORDER BY p.ID LIMIT %d", array( $wpdb->posts, $this->get_full_table_name(), $after_id, $limit ) );
		return array_map( intval( ... ), array_column( $rows, 'ID' ) );
	}

	/**
	 * Files whose licence ends on one day.
	 *
	 * @param string $day   Year, month and day.
	 * @param int    $limit Most files.
	 * @return list<int>
	 */
	public function find_ending_on( string $day, int $limit ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT attachment_id FROM %i WHERE licence_ends_on = %s LIMIT %d', array( $this->get_full_table_name(), $day, $limit ) ), 'attachment_id' ) );
	}

	/**
	 * The next picture with one licence, or with a note of its own.
	 *
	 * @param string $licence  The licence. Empty: only those with the note.
	 * @param string $meta_key Name of the note.
	 * @param int    $after_id Only with a larger id.
	 * @return int 0 when there is none.
	 */
	public function find_own_or_marked( string $licence, string $meta_key, int $after_id ): int {
		global $wpdb;
		$rows = $this->database->select_rows( "SELECT p.ID FROM %i p LEFT JOIN %i d ON d.attachment_id = p.ID AND d.licence = %s AND d.licence <> '' LEFT JOIN %i m ON m.post_id = p.ID AND m.meta_key = %s WHERE p.post_type = 'attachment' AND p.ID > %d AND ( d.id IS NOT NULL OR m.meta_id IS NOT NULL ) ORDER BY p.ID LIMIT 1", array( $wpdb->posts, $this->get_full_table_name(), $licence, $wpdb->postmeta, $meta_key, $after_id ) );
		return (int) ( $rows[0]['ID'] ?? 0 );
	}

	/**
	 * Removes the details of a deleted file.
	 *
	 * @param int $attachment_id The file.
	 */
	public function forget( int $attachment_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE attachment_id = %d', array( $this->get_full_table_name(), $attachment_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'media_details';
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'ids'           => 'attachment_id',
			'attachment_id' => 'attachment_id',
			'media_type'    => 'media_type',
			'uploaded_by'   => 'uploaded_by',
			'licence'       => 'licence',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'uploaded' => 'attachment_id' );
	}

	/**
	 * Somebody can be limited to own files.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array( 'own' => 'uploaded_by' );
	}

	/**
	 * Search, collection and missing credit.
	 *
	 * @param string       $filter     Name of the filter.
	 * @param mixed        $wanted     What is wanted.
	 * @param list<string> $conditions Conditions so far.
	 * @param list<mixed>  $values     Values so far.
	 */
	protected function add_special_filter( string $filter, mixed $wanted, array &$conditions, array &$values ): bool {
		global $wpdb;
		if ( 'has_credit' === $filter ) {
			$conditions[] = $wanted ? "credit <> ''" : "credit = ''";
			return true;
		}
		if ( 'collection_id' === $filter ) {
			$conditions[] = 'attachment_id IN ( SELECT r.object_id FROM %i r JOIN %i t ON t.term_taxonomy_id = r.term_taxonomy_id WHERE t.term_id = %d )';
			array_push( $values, $wpdb->term_relationships, $wpdb->term_taxonomy, $wanted );
			return true;
		}
		if ( 'search' !== $filter ) {
			return false;
		}
		// The index has no words with less than three letters.
		$words = array_filter( preg_split( '/[^\p{L}\p{M}\p{N}]+/u', (string) $wanted ) ?: array(), static fn( string $word ): bool => mb_strlen( $word ) > 2 ); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Short and clear.
		if ( $words ) {
			$conditions[] = 'MATCH(search_text) AGAINST (%s IN BOOLEAN MODE)';
			$values[]     = implode( ' ', array_map( static fn( string $word ): string => "+{$word}*", $words ) );
		} else {
			$conditions[] = 'search_text LIKE %s';
			$values[]     = '%' . $wpdb->esc_like( trim( (string) $wanted ) ) . '%';
		}
		return true;
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'              => 'int',
			'attachment_id'   => 'int',
			'media_type'      => 'text',
			'uploaded_by'     => 'int',
			'credit'          => 'text',
			'source_name'     => 'text',
			'licence'         => 'text',
			'licence_ends_on' => 'text',
			'focal_x'         => 'int',
			'focal_y'         => 'int',
			'search_text'     => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				attachment_id bigint(20) unsigned NOT NULL,
				media_type varchar(20) NOT NULL,
				uploaded_by bigint(20) unsigned NOT NULL,
				credit varchar(200) NOT NULL,
				source_name varchar(200) NOT NULL,
				licence varchar(20) NOT NULL,
				licence_ends_on date NULL,
				focal_x tinyint(3) unsigned NOT NULL,
				focal_y tinyint(3) unsigned NOT NULL,
				search_text text NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY attachment_id (attachment_id),
				KEY type_attachment (media_type,attachment_id),
				KEY person_attachment (uploaded_by,attachment_id),
				KEY licence_ends_on (licence_ends_on),
				FULLTEXT KEY search_text (search_text)';
	}
}
