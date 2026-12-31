<?php
/**
 * People who get newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Also those who left: nobody may add them again with a list.
 */
final class SubscriberRepository {

	/**
	 * Counting more than these takes too long to do it for each look at the list.
	 */
	private const LARGE = 10000;

	private const LARGE_COUNTS = 'pressylo_large_newsletter_counts';

	public const UNCONFIRMED = 'unconfirmed';
	public const ACTIVE      = 'active';
	public const LEFT        = 'left';
	public const STOPPED     = 'stopped';
	public const STATES      = array( self::UNCONFIRMED, self::ACTIVE, self::LEFT, self::STOPPED );

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Name of an address in the table.
	 *
	 * @param string $email Email address.
	 */
	public static function get_hash( string $email ): string {
		return hash( 'sha256', strtolower( trim( $email ) ) );
	}

	/**
	 * Adds a person who is not known yet.
	 *
	 * @param string $email   Email address.
	 * @param string $name    Name, or empty.
	 * @param string $status  See the names above.
	 * @param string $consent What the person agreed to, or how.
	 * @param int    $user_id WordPress user, or 0.
	 */
	public function add( string $email, string $name, string $status, string $consent, int $user_id = 0 ): void {
		$now = gmdate( 'Y-m-d H:i:s' );
		$this->database->execute(
			'INSERT IGNORE INTO %i (email, email_hash, user_id, name, language, status, confirmed_at, consent_text, created_at) VALUES (%s, %s, %d, %s, %s, %s, %s, %s, %s)',
			array( $this->get_table(), strtolower( trim( $email ) ), self::get_hash( $email ), $user_id, $name, get_locale(), $status, self::ACTIVE === $status ? $now : null, $consent, $now )
		);
	}

	/**
	 * One person.
	 *
	 * @param int $id The subscriber.
	 * @return array{id: int, email: string, name: string, status: string}|null
	 */
	public function find( int $id ): ?array {
		return self::convert( $this->database->select_row( 'SELECT id, email, name, status FROM %i WHERE id = %d', array( $this->get_table(), $id ) ) );
	}

	/**
	 * One person by address.
	 *
	 * @param string $email Email address.
	 * @return array{id: int, email: string, name: string, status: string}|null
	 */
	public function find_by_email( string $email ): ?array {
		return self::convert( $this->database->select_row( 'SELECT id, email, name, status FROM %i WHERE email_hash = %s', array( $this->get_table(), self::get_hash( $email ) ) ) );
	}

	/**
	 * A row with its kinds.
	 *
	 * @param array<string, string|null>|null $row The row.
	 * @return array{id: int, email: string, name: string, status: string}|null
	 */
	private static function convert( ?array $row ): ?array {
		return $row ? array(
			'id'     => (int) $row['id'],
			'email'  => (string) $row['email'],
			'name'   => (string) $row['name'],
			'status' => (string) $row['status'],
		) : null;
	}

	/**
	 * Changes the state of a person.
	 *
	 * @param int    $id      The subscriber.
	 * @param string $status  New state.
	 * @param string $consent What the person agreed to now. Empty keeps the old words.
	 */
	public function set_status( int $id, string $status, string $consent = '' ): void {
		$changes = array( 'status' => $status );
		if ( self::ACTIVE === $status ) {
			$changes['confirmed_at'] = gmdate( 'Y-m-d H:i:s' );
		}
		if ( '' !== $consent ) {
			$changes['consent_text'] = $consent;
		}
		$this->database->update( 'subscribers', $changes, 'id = %d', array( $id ) );
	}

	/**
	 * Adds newsletters to a person. What is active stays active.
	 *
	 * @param int       $id             The subscriber.
	 * @param list<int> $newsletter_ids The newsletters.
	 * @param string    $status         "unconfirmed" or "active".
	 */
	public function subscribe( int $id, array $newsletter_ids, string $status ): void {
		foreach ( $newsletter_ids as $newsletter_id ) {
			$this->database->execute(
				"INSERT INTO %i (newsletter_id, subscriber_id, status, waiting_issue_id, changed_at) VALUES (%d, %d, %s, 0, %s) ON DUPLICATE KEY UPDATE changed_at = IF( status = 'active', changed_at, VALUES( changed_at ) ), status = IF( status = 'active', status, VALUES( status ) )",
				array( $this->get_links_table(), $newsletter_id, $id, $status, gmdate( 'Y-m-d H:i:s' ) )
			);
		}
	}

	/**
	 * Makes everything active that waits for the person.
	 *
	 * @param int $id The subscriber.
	 * @return int How many newsletters.
	 */
	public function confirm( int $id ): int {
		return $this->database->execute( "UPDATE %i SET status = 'active', changed_at = %s WHERE subscriber_id = %d AND status = 'unconfirmed'", array( $this->get_links_table(), gmdate( 'Y-m-d H:i:s' ), $id ) );
	}

	/**
	 * Ends newsletters of a person.
	 *
	 * @param int $id            The subscriber.
	 * @param int $newsletter_id The newsletter. 0 for all.
	 * @return int How many newsletters.
	 */
	public function leave( int $id, int $newsletter_id ): int {
		$and   = $newsletter_id ? ' AND newsletter_id = %d' : '';
		$count = $this->database->execute( "UPDATE %i SET status = 'left', waiting_issue_id = 0, changed_at = %s WHERE subscriber_id = %d AND status <> 'left'{$and}", array( $this->get_links_table(), gmdate( 'Y-m-d H:i:s' ), $id, ...( $newsletter_id ? array( $newsletter_id ) : array() ) ) );
		if ( ! $this->find_newsletters( $id, true ) ) {
			$this->database->execute( "UPDATE %i SET status = 'left' WHERE id = %d AND status = 'active'", array( $this->get_table(), $id ) );
		}
		return $count;
	}

	/**
	 * Newsletters of a person.
	 *
	 * @param int  $id             The subscriber.
	 * @param bool $is_active_only Not those that wait or were ended.
	 * @return list<int>
	 */
	public function find_newsletters( int $id, bool $is_active_only ): array {
		$and = $is_active_only ? " AND status = 'active'" : '';
		return array_map( intval( ... ), array_column( $this->database->select_rows( "SELECT newsletter_id FROM %i WHERE subscriber_id = %d{$and} ORDER BY newsletter_id", array( $this->get_links_table(), $id ) ), 'newsletter_id' ) );
	}

	/**
	 * The next people who get an issue.
	 *
	 * @param int $newsletter_id The newsletter.
	 * @param int $after         Last subscriber who had his turn.
	 * @param int $limit         Most of them.
	 * @param int $issue_id      Only those who wait for this issue once more. 0 for all.
	 * @return list<array{id: int, email: string}>
	 */
	public function find_group( int $newsletter_id, int $after, int $limit, int $issue_id = 0 ): array {
		$and  = $issue_id ? ' AND l.waiting_issue_id = %d' : '';
		$rows = $this->database->select_rows(
			"SELECT s.id, s.email FROM %i l JOIN %i s ON s.id = l.subscriber_id WHERE l.newsletter_id = %d AND l.status = 'active' AND l.subscriber_id > %d{$and} AND s.status = 'active' ORDER BY l.subscriber_id LIMIT %d",
			array( $this->get_links_table(), $this->get_table(), $newsletter_id, $after, ...( $issue_id ? array( $issue_id ) : array() ), $limit )
		);
		return array_map(
			static fn( array $row ): array => array(
				'id'    => (int) $row['id'],
				'email' => (string) $row['email'],
			),
			$rows
		);
	}

	/**
	 * Remembers or forgets that people wait for an issue once more.
	 *
	 * @param int       $newsletter_id The newsletter.
	 * @param list<int> $ids           The subscribers.
	 * @param int       $issue_id      The issue. 0 to forget it.
	 * @return int How many were changed.
	 */
	public function set_waiting( int $newsletter_id, array $ids, int $issue_id ): int {
		return $ids ? $this->database->execute( 'UPDATE %i SET waiting_issue_id = %d WHERE newsletter_id = %d AND subscriber_id IN ( ' . Database::list_placeholders( count( $ids ) ) . ' )', array( $this->get_links_table(), $issue_id, $newsletter_id, ...$ids ) ) : 0;
	}

	/**
	 * How many people get each newsletter.
	 *
	 * @param bool $may_be_older For a list: large numbers may be ten minutes old.
	 * @return array<int, int> By newsletter.
	 */
	public function count_by_newsletter( bool $may_be_older = false ): array {
		$known = $may_be_older ? get_transient( self::LARGE_COUNTS ) : false;
		if ( is_array( $known ) ) {
			return $known;
		}
		$rows   = $this->database->select_rows( "SELECT l.newsletter_id, COUNT(*) AS people FROM %i l JOIN %i s ON s.id = l.subscriber_id WHERE l.status = 'active' AND s.status = 'active' GROUP BY l.newsletter_id", array( $this->get_links_table(), $this->get_table() ) );
		$counts = array();
		foreach ( $rows as $row ) {
			$counts[ (int) $row['newsletter_id'] ] = (int) $row['people'];
		}
		if ( $counts && max( $counts ) > self::LARGE ) {
			set_transient( self::LARGE_COUNTS, $counts, 10 * MINUTE_IN_SECONDS );
		}
		return $counts;
	}

	/**
	 * How many people there are in each state.
	 *
	 * @return array<string, int>
	 */
	public function count_by_status(): array {
		$rows   = $this->database->select_rows( 'SELECT status, COUNT(*) AS people FROM %i GROUP BY status', array( $this->get_table() ) );
		$counts = array_fill_keys( self::STATES, 0 );
		foreach ( $rows as $row ) {
			$counts[ (string) $row['status'] ] = (int) $row['people'];
		}
		return $counts;
	}

	/**
	 * A page of the list, the newest first.
	 *
	 * @param array{search?: string, status?: string, newsletter_id?: int} $filter Beginning of the address or name, state and newsletter.
	 * @param int                                                          $before People with a smaller number. 0 for the first page.
	 * @param int                                                          $limit  Most of them.
	 * @return list<array{id: int, email: string, name: string, status: string, created_at: string, confirmed_at: string, consent_text: string, newsletter_ids: list<int>}>
	 */
	public function find_page( array $filter, int $before, int $limit ): array {
		$where  = '1 = 1';
		$values = array( $this->get_table() );
		if ( ( $filter['status'] ?? '' ) !== '' ) {
			$where   .= ' AND s.status = %s';
			$values[] = $filter['status'];
		}
		if ( ( $filter['newsletter_id'] ?? 0 ) > 0 ) {
			$where .= " AND EXISTS ( SELECT 1 FROM %i l WHERE l.subscriber_id = s.id AND l.newsletter_id = %d AND l.status = 'active' )";
			array_push( $values, $this->get_links_table(), $filter['newsletter_id'] );
		}
		$search = trim( $filter['search'] ?? '' );
		if ( '' !== $search ) {
			$where .= ' AND ( s.email LIKE %s OR s.name LIKE %s )';
			$like   = $this->database->escape_like( $search ) . '%';
			array_push( $values, $like, $like );
		}
		if ( $before ) {
			$where   .= ' AND s.id < %d';
			$values[] = $before;
		}
		$rows  = $this->database->select_rows( "SELECT s.* FROM %i s WHERE {$where} ORDER BY s.id DESC LIMIT %d", array( ...$values, $limit ) );
		$ids   = array_map( intval( ... ), array_column( $rows, 'id' ) );
		$links = array();
		foreach ( $ids ? $this->database->select_rows( 'SELECT subscriber_id, newsletter_id FROM %i WHERE subscriber_id IN ( ' . Database::list_placeholders( count( $ids ) ) . " ) AND status = 'active' ORDER BY newsletter_id", array( $this->get_links_table(), ...$ids ) ) : array() as $link ) {
			$links[ (int) $link['subscriber_id'] ][] = (int) $link['newsletter_id'];
		}
		return array_map(
			static fn( array $row ): array => array(
				'id'             => (int) $row['id'],
				'email'          => (string) $row['email'],
				'name'           => (string) $row['name'],
				'status'         => (string) $row['status'],
				'created_at'     => Moment::format( $row['created_at'] ),
				'confirmed_at'   => Moment::format( $row['confirmed_at'] ),
				'consent_text'   => (string) $row['consent_text'],
				'newsletter_ids' => $links[ (int) $row['id'] ] ?? array(),
			),
			$rows
		);
	}

	/**
	 * Removes one person and everything about them.
	 *
	 * @param int $id The subscriber.
	 */
	public function forget( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE subscriber_id = %d', array( $this->get_links_table(), $id ) );
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_table(), $id ) );
	}

	/**
	 * Removes the readers of a newsletter from it.
	 *
	 * @param int $newsletter_id The newsletter.
	 */
	public function forget_newsletter( int $newsletter_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE newsletter_id = %d', array( $this->get_links_table(), $newsletter_id ) );
	}

	/**
	 * Wishes that nobody confirmed.
	 *
	 * @param string $before Made before this moment.
	 */
	public function count_unconfirmed( string $before ): int {
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE status = 'unconfirmed' AND changed_at < %s", array( $this->get_links_table(), $before ) );
	}

	/**
	 * Removes wishes that nobody confirmed.
	 *
	 * @param string $before Made before this moment.
	 * @param int    $limit  Most of them.
	 * @return int How many.
	 */
	public function delete_unconfirmed( string $before, int $limit ): int {
		$ids = array_map( intval( ... ), array_column( $this->database->select_rows( "SELECT subscriber_id FROM %i WHERE status = 'unconfirmed' AND changed_at < %s LIMIT %d", array( $this->get_links_table(), $before, $limit ) ), 'subscriber_id' ) );
		if ( ! $ids ) {
			return 0;
		}
		$places = Database::list_placeholders( count( $ids ) );
		$count  = $this->database->execute( "DELETE FROM %i WHERE status = 'unconfirmed' AND changed_at < %s AND subscriber_id IN ( {$places} )", array( $this->get_links_table(), $before, ...$ids ) );
		$this->database->execute( "DELETE s FROM %i s WHERE s.id IN ( {$places} ) AND s.status = 'unconfirmed' AND NOT EXISTS ( SELECT 1 FROM %i l WHERE l.subscriber_id = s.id )", array( $this->get_table(), ...$ids, $this->get_links_table() ) );
		return $count;
	}

	/**
	 * Table with people.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'subscribers' );
	}

	/**
	 * Table with what they get.
	 */
	private function get_links_table(): string {
		return $this->database->get_table( 'subscriptions' );
	}

	/**
	 * Definitions of both tables.
	 *
	 * @return array<string, string>
	 */
	public static function get_table_definitions(): array {
		return array(
			'subscribers'   => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				email varchar(190) NOT NULL,
				email_hash char(64) NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				name varchar(120) NOT NULL,
				language varchar(20) NOT NULL,
				status varchar(20) NOT NULL,
				confirmed_at datetime NULL,
				consent_text varchar(500) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY email_hash (email_hash),
				KEY status_id (status,id),
				KEY email (email)',
			'subscriptions' => '
				newsletter_id bigint(20) unsigned NOT NULL,
				subscriber_id bigint(20) unsigned NOT NULL,
				status varchar(20) NOT NULL,
				waiting_issue_id bigint(20) unsigned NOT NULL,
				changed_at datetime NOT NULL,
				PRIMARY KEY  (newsletter_id,subscriber_id),
				KEY newsletter_status (newsletter_id,status,subscriber_id),
				KEY subscriber (subscriber_id),
				KEY status_changed (status,changed_at)',
		);
	}
}
