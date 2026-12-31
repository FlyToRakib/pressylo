<?php
/**
 * Notices.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Classifieds;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Contact data goes away when a notice ends.
 */
final class ClassifiedRepository extends Repository {

	public const WAITING   = 'waiting';
	public const PUBLISHED = 'published';
	public const ENDED     = 'ended';
	public const STATES    = array( self::WAITING, self::PUBLISHED, self::ENDED );

	/**
	 * What readers see on a day, the newest first.
	 *
	 * @param string $today    The day.
	 * @param int    $limit    Most of them.
	 * @param int    $offset   How many are left out.
	 * @param string $category Only of this kind. Empty for all.
	 * @return list<array<string, mixed>>
	 */
	public function find_public( string $today, int $limit, int $offset = 0, string $category = '' ): array {
		$values = array( $this->get_full_table_name(), self::PUBLISHED, $today, $today );
		$more   = '';
		if ( '' !== $category ) {
			$more     = ' AND category = %s';
			$values[] = $category;
		}
		return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT * FROM %i WHERE status = %s AND starts_on <= %s AND ends_on >= %s{$more} ORDER BY starts_on DESC, id DESC LIMIT %d OFFSET %d", array( ...$values, $limit, $offset ) ) );
	}

	/**
	 * Public notices whose first day is today, and all whose last day is over.
	 *
	 * @param string $today The day.
	 * @param int    $most  Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_changing( string $today, int $most ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE ( status IN ( %s, %s ) AND ends_on < %s ) OR ( status = %s AND starts_on = %s ) ORDER BY ends_on, id LIMIT %d', array( $this->get_full_table_name(), self::WAITING, self::PUBLISHED, $today, self::PUBLISHED, $today, $most ) ) );
	}

	/**
	 * Notices with some words in their contact data.
	 *
	 * @param string $words E.g. an email address.
	 * @return list<array<string, mixed>>
	 */
	public function find_by_contact( string $words ): array {
		global $wpdb;
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE contact LIKE %s ORDER BY id', array( $this->get_full_table_name(), '%' . $wpdb->esc_like( $words ) . '%' ) ) );
	}

	/**
	 * Deletes one.
	 *
	 * @param int $id Its id.
	 */
	public function delete( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * How many ended before a moment.
	 *
	 * @param string $before The moment.
	 */
	public function count_older( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE status = %s AND updated_at < %s', array( $this->get_full_table_name(), self::ENDED, $before ) );
	}

	/**
	 * Deletes notices that ended before a moment.
	 *
	 * @param string $before The moment.
	 * @param int    $most   Most of them.
	 */
	public function delete_older( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE status = %s AND updated_at < %s LIMIT %d', array( $this->get_full_table_name(), self::ENDED, $before, $most ) );
	}

	/**
	 * What the list can be filtered by.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'   => 'status',
			'category' => 'category',
		);
	}

	/**
	 * Fields for a search.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array( 'search' => 'title' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'classifieds';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'category'     => 'text',
			'title'        => 'text',
			'body'         => 'text',
			'contact'      => 'text',
			'price_text'   => 'text',
			'status'       => 'text',
			'starts_on'    => 'text',
			'ends_on'      => 'text',
			'created_at'   => 'text',
			'created_by'   => 'int',
			'updated_at'   => 'text',
			'lock_version' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				category varchar(20) NOT NULL,
				title varchar(160) NOT NULL,
				body text NOT NULL,
				contact varchar(500) NOT NULL,
				price_text varchar(80) NOT NULL,
				status varchar(12) NOT NULL,
				starts_on date NOT NULL,
				ends_on date NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY status_category (status,category,ends_on)';
	}
}
