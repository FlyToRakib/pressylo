<?php
/**
 * Push messages for readers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\WebPush;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each message, never one for each reader.
 */
final class PushMessageRepository extends Repository {

	public const SENDING = 'sending';
	public const SENT    = 'sent';
	public const STOPPED = 'stopped';
	public const STATES  = array( self::SENDING, self::SENT, self::STOPPED );

	/**
	 * Messages that are going out, breaking news first.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_open(): array {
		return array_map(
			$this->convert_row( ... ),
			$this->database->select_rows( "SELECT * FROM %i WHERE status = 'sending' ORDER BY ( audience = 'breaking' ) DESC, id LIMIT 20", array( $this->get_full_table_name() ) )
		);
	}

	/**
	 * Message of an article to a group of readers.
	 *
	 * @param int    $article_id The article.
	 * @param string $audience   Who gets it.
	 * @return array<string, mixed>|null
	 */
	public function find_for( int $article_id, string $audience ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE article_id = %d AND audience = %s', array( $this->get_full_table_name(), $article_id, $audience ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Takes the next group of devices. Only one process gets it.
	 *
	 * @param int $id   The message.
	 * @param int $old  Last device before.
	 * @param int $last Last device of the group.
	 */
	public function take_group( int $id, int $old, int $last ): bool {
		return 1 === $this->database->execute( "UPDATE %i SET last_subscription_id = %d WHERE id = %d AND status = 'sending' AND last_subscription_id = %d", array( $this->get_full_table_name(), $last, $id, $old ) );
	}

	/**
	 * Ends a message.
	 *
	 * @param int    $id      The message.
	 * @param string $status  How it ended.
	 * @param string $problem Why it was stopped.
	 */
	public function finish( int $id, string $status, string $problem = '' ): void {
		$this->database->update(
			$this->get_table_name(),
			array(
				'status'      => $status,
				'finished_at' => gmdate( 'Y-m-d H:i:s' ),
				'problem'     => $problem,
			),
			'id = %d AND status = %s',
			array( $id, self::SENDING )
		);
	}

	/**
	 * Adds to a number.
	 *
	 * @param int    $id     The message.
	 * @param string $column "sent_count" or "click_count".
	 * @param int    $count  How many more.
	 */
	public function add( int $id, string $column, int $count ): void {
		if ( $count > 0 ) {
			$this->database->execute( 'UPDATE %i SET %i = %i + %d WHERE id = %d', array( $this->get_full_table_name(), $column, $column, $count, $id ) );
		}
	}

	/**
	 * How many messages of a kind were made since a moment.
	 *
	 * @param string $audience Who gets it.
	 * @param string $since    Moment in UTC.
	 */
	public function count_since( string $audience, string $since ): int {
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE audience = %s AND created_at >= %s AND status <> 'stopped'", array( $this->get_full_table_name(), $audience, $since ) );
	}

	/**
	 * Removes messages of an article that is gone.
	 *
	 * @param int $article_id The article.
	 */
	public function forget_article( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * How many are older.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_older( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Removes old ones.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   At most so many.
	 */
	public function delete_older( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s ORDER BY id LIMIT %d', array( $this->get_full_table_name(), $before, $most ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'audience' => 'audience' );
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'id' => 'id' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'push_messages';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                   => 'int',
			'article_id'           => 'int',
			'title'                => 'text',
			'body'                 => 'text',
			'target_url'           => 'text',
			'audience'             => 'text',
			'status'               => 'text',
			'finished_at'          => 'text',
			'sent_count'           => 'int',
			'click_count'          => 'int',
			'last_subscription_id' => 'int',
			'problem'              => 'text',
			'created_at'           => 'text',
			'created_by'           => 'int',
			'updated_at'           => 'text',
			'lock_version'         => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned DEFAULT NULL,
				title varchar(200) NOT NULL,
				body varchar(300) NOT NULL,
				target_url varchar(500) NOT NULL,
				audience varchar(20) NOT NULL,
				status varchar(20) NOT NULL,
				finished_at datetime NULL,
				sent_count int(10) unsigned NOT NULL,
				click_count int(10) unsigned NOT NULL,
				last_subscription_id bigint(20) unsigned NOT NULL,
				problem varchar(300) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY article_audience (article_id,audience),
				KEY status_id (status,id)';
	}
}
