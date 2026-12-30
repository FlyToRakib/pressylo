<?php
/**
 * What readers follow.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sections, topics and authors.
 */
final class ReaderFollowRepository {

	public const TYPES = array( 'section', 'topic', 'author' );

	private const TABLE = 'reader_follows';

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Follows something.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $type    One of TYPES.
	 * @param int    $id      Its number.
	 */
	public function add( int $user_id, string $type, int $id ): void {
		$this->database->execute( 'INSERT IGNORE INTO %i (user_id, followed_type, followed_id) VALUES (%d, %s, %d)', array( $this->get_table(), $user_id, $type, $id ) );
	}

	/**
	 * Ends it.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $type    One of TYPES.
	 * @param int    $id      Its number.
	 */
	public function remove( int $user_id, string $type, int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d AND followed_type = %s AND followed_id = %d', array( $this->get_table(), $user_id, $type, $id ) );
	}

	/**
	 * All that a person follows.
	 *
	 * @param int $user_id WordPress user.
	 * @return array{section: list<int>, topic: list<int>, author: list<int>}
	 */
	public function find_for( int $user_id ): array {
		$found = array(
			'section' => array(),
			'topic'   => array(),
			'author'  => array(),
		);
		foreach ( $this->database->select_rows( 'SELECT followed_type, followed_id FROM %i WHERE user_id = %d ORDER BY followed_id', array( $this->get_table(), $user_id ) ) as $row ) {
			if ( isset( $found[ $row['followed_type'] ] ) ) {
				$found[ $row['followed_type'] ][] = (int) $row['followed_id'];
			}
		}
		return $found;
	}

	/**
	 * Forgets a person.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * Forgets a section, topic or author that is gone.
	 *
	 * @param list<string> $types What it can be.
	 * @param int          $id    Its number.
	 */
	public function forget_item( array $types, int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE followed_id = %d AND followed_type IN (' . Database::list_placeholders( count( $types ), '%s' ) . ')', array( $this->get_table(), $id, ...$types ) );
	}

	/**
	 * Its full name.
	 */
	private function get_table(): string {
		return $this->database->get_table( self::TABLE );
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				user_id bigint(20) unsigned NOT NULL,
				followed_type varchar(10) NOT NULL,
				followed_id bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (user_id,followed_type,followed_id),
				KEY followed_id (followed_id)';
	}
}
