<?php
/**
 * Messages for people.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each person and event.
 */
final class NotificationRepository {

	private const OPEN = 'user_id = %d AND closed_at IS NULL';

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Adds a message. The same event does nothing the second time.
	 *
	 * @param int             $user_id      Who gets it.
	 * @param string          $type         Its type.
	 * @param NewNotification $notification What happened.
	 * @param int|null        $push_after   Unix time, or null for no push.
	 * @param int|null        $email_after  Unix time, or null for no email.
	 */
	public function add( int $user_id, string $type, NewNotification $notification, ?int $push_after, ?int $email_after ): void {
		$this->database->execute(
			'INSERT IGNORE INTO %i ( user_id, type, event_key, record_type, record_id, content, path, group_key, push_after, email_after, created_at ) VALUES ( %d, %s, %s, %s, %d, %s, %s, %s, NULLIF( %d, 0 ), NULLIF( %d, 0 ), %s )',
			array(
				$this->get_table(),
				$user_id,
				$type,
				$notification->event_key,
				$notification->record_type,
				$notification->record_id,
				(string) wp_json_encode( (object) $notification->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
				$notification->path,
				$notification->group_key,
				(int) $push_after,
				(int) $email_after,
				gmdate( 'Y-m-d H:i:s' ),
			)
		);
	}

	/**
	 * Takes messages whose time has come. Each one is given to one process only.
	 *
	 * @param Channel $channel Push or email.
	 * @param int     $limit   Most messages.
	 * @return list<array<string, mixed>>
	 */
	public function claim_due( Channel $channel, int $limit ): array {
		$column  = "{$channel->value}_after";
		$claimed = array();
		foreach ( $this->database->select_rows( "SELECT * FROM %i WHERE {$column} <= %d ORDER BY {$column}, id LIMIT %d", array( $this->get_table(), time(), $limit ) ) as $row ) {
			if ( 1 === $this->database->execute( "UPDATE %i SET {$column} = NULL WHERE id = %d AND {$column} = %d", array( $this->get_table(), $row['id'], $row[ $column ] ) ) ) {
				$claimed[] = self::convert( $row );
			}
		}
		return $claimed;
	}

	/**
	 * Lets a push message wait for another try.
	 *
	 * @param int $id         Message.
	 * @param int $push_after Unix time.
	 */
	public function push_again( int $id, int $push_after ): void {
		$this->database->execute( 'UPDATE %i SET push_after = %d WHERE id = %d', array( $this->get_table(), $push_after, $id ) );
	}

	/**
	 * Messages of a person, the newest first.
	 *
	 * @param int  $user_id        Person.
	 * @param bool $is_unread_only Whether read ones are left out.
	 * @param int  $before_id      Only older ones, or 0.
	 * @param int  $limit          Most rows.
	 * @return list<array<string, mixed>>
	 */
	public function get_for( int $user_id, bool $is_unread_only, int $before_id, int $limit ): array {
		$condition = self::OPEN . ( $is_unread_only ? ' AND read_at IS NULL' : '' );
		return array_map( self::convert( ... ), $this->database->select_rows( "SELECT * FROM %i WHERE {$condition} AND id < %d ORDER BY id DESC LIMIT %d", array( $this->get_table(), $user_id, $before_id > 0 ? $before_id : PHP_INT_MAX, $limit ) ) );
	}

	/**
	 * How many a person has not read, at most 100.
	 *
	 * @param int $user_id Person.
	 */
	public function count_unread( int $user_id ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM ( SELECT id FROM %i WHERE ' . self::OPEN . ' AND read_at IS NULL LIMIT 100 ) unread', array( $this->get_table(), $user_id ) );
	}

	/**
	 * Marks messages of a person as read. Then no push and email follows.
	 *
	 * @param int       $user_id Person.
	 * @param list<int> $ids     Messages, or empty for all.
	 */
	public function mark_read( int $user_id, array $ids ): int {
		$query  = 'UPDATE %i SET read_at = %s, push_after = NULL, email_after = NULL WHERE user_id = %d AND read_at IS NULL';
		$values = array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $user_id );
		if ( $ids ) {
			$query .= ' AND id IN (' . Database::list_placeholders( count( $ids ) ) . ')';
			array_push( $values, ...$ids );
		}
		return $this->database->execute( $query, $values );
	}

	/**
	 * Takes open messages back, because the work is done: done by one is done
	 * for all.
	 *
	 * @param string $record_type What they are about.
	 * @param int    $record_id   Its id.
	 * @param string $type        Only this type, or empty.
	 * @param int    $user_id     Only for this person, or 0.
	 */
	public function close( string $record_type, int $record_id, string $type = '', int $user_id = 0 ): void {
		$this->database->execute( 'UPDATE %i SET closed_at = %s, push_after = NULL, email_after = NULL WHERE record_type = %s AND record_id = %d AND closed_at IS NULL AND read_at IS NULL AND ( %s = %s OR type = %s ) AND ( %d = 0 OR user_id = %d )', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $record_type, $record_id, $type, '', $type, $user_id, $user_id ) );
	}

	/**
	 * Records that people still have unread messages about.
	 *
	 * @param string $type        Type of the messages.
	 * @param string $record_type Kind of record.
	 * @return list<int>
	 */
	public function find_open_records( string $type, string $record_type ): array {
		return array_map( 'intval', array_column( $this->database->select_rows( 'SELECT DISTINCT record_id FROM %i WHERE record_type = %s AND type = %s AND closed_at IS NULL AND read_at IS NULL LIMIT 200', array( $this->get_table(), $record_type, $type ) ), 'record_id' ) );
	}

	/**
	 * Takes one message back, e.g. because the person lost the right.
	 *
	 * @param int $id Message.
	 */
	public function close_one( int $id ): void {
		$this->database->execute( 'UPDATE %i SET closed_at = %s, push_after = NULL, email_after = NULL WHERE id = %d', array( $this->get_table(), gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * How many entries are older.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_older( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_table(), $before ) );
	}

	/**
	 * Deletes older entries.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $limit  Most entries.
	 */
	public function delete_older( string $before, int $limit ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s ORDER BY created_at LIMIT %d', array( $this->get_table(), $before, $limit ) );
	}

	/**
	 * Forgets a person whose account is deleted.
	 *
	 * @param int $user_id Account.
	 */
	public function forget_user( int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->get_table(), $user_id ) );
	}

	/**
	 * A row with the right types.
	 *
	 * @param array<string, mixed> $row From the database.
	 * @return array<string, mixed>
	 */
	private static function convert( array $row ): array {
		$content = json_decode( (string) $row['content'], true );
		return array(
			'id'        => (int) $row['id'],
			'user_id'   => (int) $row['user_id'],
			'record_id' => (int) $row['record_id'],
			'content'   => is_array( $content ) ? $content : array(),
		) + $row;
	}

	/**
	 * Name of the table.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'notifications' );
	}
}
