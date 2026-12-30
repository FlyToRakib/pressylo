<?php
/**
 * Devices of readers and what they want to hear about.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Push\PushSubscriptionRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They have no name. Only the browser knows whose device it is.
 */
final class ReaderDeviceRepository {

	/**
	 * What is needed.
	 *
	 * @param Database                   $database The database.
	 * @param PushSubscriptionRepository $devices  Protects the keys.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly PushSubscriptionRepository $devices,
	) {
	}

	/**
	 * Remembers a device with its choice. An older choice is replaced.
	 *
	 * @param string                             $endpoint       Address of the push service.
	 * @param string                             $key            Key of the browser, encoded.
	 * @param string                             $secret         Secret of the browser, encoded.
	 * @param bool                               $wants_breaking Breaking news.
	 * @param list<array{type: string, id: int}> $topics         Sections, topics and authors.
	 */
	public function save( string $endpoint, string $key, string $secret, bool $wants_breaking, array $topics ): void {
		$this->database->run_transaction(
			function () use ( $endpoint, $key, $secret, $wants_breaking, $topics ): void {
				$keys = $this->devices->seal( $key, $secret );
				$now  = gmdate( 'Y-m-d H:i:s' );
				$hash = hash( 'sha256', $endpoint );
				// A device of the staff can be one of a reader only after signing out.
				$this->database->execute(
					"INSERT INTO %i ( endpoint, endpoint_hash, keys_encrypted, audience, wants_breaking, language, last_seen_at ) VALUES ( %s, %s, %s, 'reader', %d, %s, %s )
					ON DUPLICATE KEY UPDATE user_id = NULL, session_id = '', keys_encrypted = %s, audience = 'reader', wants_breaking = %d, last_seen_at = %s",
					array( $this->get_table(), $endpoint, $hash, $keys, (int) $wants_breaking, get_locale(), $now, $keys, (int) $wants_breaking, $now )
				);
				$id = (int) $this->database->select_value( 'SELECT id FROM %i WHERE endpoint_hash = %s', array( $this->get_table(), $hash ) );
				$this->database->execute( 'DELETE FROM %i WHERE subscription_id = %d', array( $this->get_topics_table(), $id ) );
				if ( $topics ) {
					$this->database->insert_many(
						'push_subscription_topics',
						array_map(
							static fn( array $topic ): array => array(
								'subscription_id' => $id,
								'followed_type'   => $topic['type'],
								'followed_id'     => $topic['id'],
							),
							$topics
						)
					);
				}
			}
		);
	}

	/**
	 * Forgets a device by its address.
	 *
	 * @param string $endpoint Address of the push service.
	 */
	public function forget( string $endpoint ): void {
		$id = (int) $this->database->select_value( "SELECT id FROM %i WHERE endpoint_hash = %s AND audience = 'reader'", array( $this->get_table(), hash( 'sha256', $endpoint ) ) );
		if ( $id ) {
			$this->delete( array( $id ) );
		}
	}

	/**
	 * Deletes devices.
	 *
	 * @param list<int> $ids Their ids.
	 */
	public function delete( array $ids ): void {
		if ( $ids ) {
			$places = Database::list_placeholders( count( $ids ) );
			$this->database->execute( "DELETE FROM %i WHERE subscription_id IN ( {$places} )", array( $this->get_topics_table(), ...$ids ) );
			$this->database->execute( "DELETE FROM %i WHERE audience = 'reader' AND id IN ( {$places} )", array( $this->get_table(), ...$ids ) );
		}
	}

	/**
	 * A section, topic or author is gone.
	 *
	 * @param list<string> $types What it was.
	 * @param int          $id    Its number.
	 */
	public function forget_topic( array $types, int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE followed_id = %d AND followed_type IN ( ' . Database::list_placeholders( count( $types ), '%s' ) . ' )', array( $this->get_topics_table(), $id, ...$types ) );
	}

	/**
	 * The next devices for a message.
	 *
	 * @param PushAudience $audience Who gets it.
	 * @param int          $after    Last device before.
	 * @param int          $most     At most so many.
	 * @return list<array{id: int, endpoint: string, key: string, secret: string}>
	 */
	public function find_group( PushAudience $audience, int $after, int $most ): array {
		list( $where, $values ) = $this->describe( $audience );
		return array_map(
			$this->devices->open( ... ),
			$this->database->select_rows( "SELECT s.id, s.endpoint, s.keys_encrypted FROM %i s WHERE {$where} AND s.id > %d ORDER BY s.id LIMIT %d", array( $this->get_table(), ...$values, $after, $most ) )
		);
	}

	/**
	 * How many devices a message would reach.
	 *
	 * @param PushAudience $audience Who gets it.
	 */
	public function count( PushAudience $audience ): int {
		list( $where, $values ) = $this->describe( $audience );
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i s WHERE {$where}", array( $this->get_table(), ...$values ) );
	}

	/**
	 * The question for the database.
	 *
	 * @param PushAudience $audience Who gets it.
	 * @return array{0: string, 1: list<int|string>}
	 */
	private function describe( PushAudience $audience ): array {
		$where  = "s.audience = 'reader'";
		$values = array();
		if ( PushAudience::BREAKING === $audience->kind ) {
			return array( "{$where} AND s.wants_breaking = 1", $values );
		}
		if ( PushAudience::FOLLOWERS === $audience->kind ) {
			$parts  = array();
			$values = array( $this->get_topics_table() );
			foreach ( array_filter( $audience->topics ) as $type => $ids ) {
				$parts[] = '( t.followed_type = %s AND t.followed_id IN ( ' . Database::list_placeholders( count( $ids ) ) . ' ) )';
				array_push( $values, $type, ...$ids );
			}
			$where .= ' AND s.id IN ( SELECT t.subscription_id FROM %i t WHERE ' . ( $parts ? implode( ' OR ', $parts ) : '1 = 0' ) . ' )';
			if ( $audience->is_without_breaking ) {
				$where .= ' AND s.wants_breaking = 0';
			}
		}
		if ( $audience->most_a_day > 0 ) {
			$where .= ' AND ( s.sent_on IS NULL OR s.sent_on <> %s OR s.sent_count < %d )';
			array_push( $values, (string) wp_date( 'Y-m-d' ), $audience->most_a_day );
		}
		return array( $where, $values );
	}

	/**
	 * Counts a message for the limit of the day.
	 *
	 * @param list<int> $ids Devices that got it.
	 */
	public function mark_sent( array $ids ): void {
		if ( $ids ) {
			$today = wp_date( 'Y-m-d' );
			$this->database->execute( 'UPDATE %i SET sent_count = IF( sent_on = %s, sent_count + 1, 1 ), sent_on = %s WHERE id IN ( ' . Database::list_placeholders( count( $ids ) ) . ' )', array( $this->get_table(), $today, $today, ...$ids ) );
		}
	}

	/**
	 * Devices that nobody has used since.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_unused( string $before ): int {
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE audience = 'reader' AND last_seen_at < %s", array( $this->get_table(), $before ) );
	}

	/**
	 * Deletes them.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   At most so many.
	 */
	public function delete_unused( string $before, int $most ): int {
		$ids = array_map( intval( ... ), array_column( $this->database->select_rows( "SELECT id FROM %i WHERE audience = 'reader' AND last_seen_at < %s ORDER BY id LIMIT %d", array( $this->get_table(), $before, $most ) ), 'id' ) );
		$this->delete( $ids );
		return count( $ids );
	}

	/**
	 * Table of the devices.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'push_subscriptions' );
	}

	/**
	 * Table of what they follow.
	 */
	private function get_topics_table(): string {
		return $this->database->get_table( 'push_subscription_topics' );
	}

	/**
	 * Definition of that table.
	 */
	public static function get_table_definition(): string {
		return '
				subscription_id bigint(20) unsigned NOT NULL,
				followed_type varchar(10) NOT NULL,
				followed_id bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (followed_type,followed_id,subscription_id),
				KEY subscription_id (subscription_id)';
	}
}
