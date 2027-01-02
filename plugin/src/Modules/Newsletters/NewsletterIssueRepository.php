<?php
/**
 * Issues of newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What was written, and how far the sending is.
 */
final class NewsletterIssueRepository extends Repository {

	public const DRAFT     = 'draft';
	public const SCHEDULED = 'scheduled';
	public const SENDING   = 'sending';
	public const SENT      = 'sent';
	public const STOPPED   = 'stopped';
	public const STATES    = array( self::DRAFT, self::SCHEDULED, self::SENDING, self::SENT, self::STOPPED );

	/**
	 * Issues that must go out now.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_due(): array {
		$now = gmdate( 'Y-m-d H:i:s' );
		return array_map(
			$this->convert_row( ... ),
			$this->database->select_rows( "SELECT * FROM %i WHERE ( status = 'scheduled' AND send_at <= %s ) OR ( status = 'sending' AND ( retry_at IS NULL OR retry_at <= %s ) ) ORDER BY send_at, id LIMIT 20", array( $this->get_full_table_name(), $now, $now ) )
		);
	}

	/**
	 * The newest one, whatever its state.
	 *
	 * @param int $newsletter_id The newsletter.
	 * @return array<string, mixed>|null
	 */
	public function find_newest( int $newsletter_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE newsletter_id = %d ORDER BY id DESC LIMIT 1', array( $this->get_full_table_name(), $newsletter_id ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Changes the state, if it is still the old one.
	 *
	 * @param int                                  $id      The issue.
	 * @param string                               $old     State that was read.
	 * @param array<string, int|float|string|null> $changes What is new.
	 */
	public function move_state( int $id, string $old, array $changes ): bool {
		return 1 === $this->database->update( $this->get_table_name(), $changes, 'id = %d AND status = %s', array( $id, $old ) );
	}

	/**
	 * Takes the next group of people. Only one process gets it, and nobody
	 * gets an issue twice, even when the server stops in the middle.
	 *
	 * @param int $id   The issue.
	 * @param int $old  Last subscriber before.
	 * @param int $last Last subscriber of the group.
	 * @param int $seconds So long no other process goes on with the issue.
	 */
	public function take_group( int $id, int $old, int $last, int $seconds ): bool {
		return 1 === $this->database->execute( "UPDATE %i SET last_subscriber_id = %d, retry_at = %s WHERE id = %d AND status = 'sending' AND last_subscriber_id = %d", array( $this->get_full_table_name(), $last, gmdate( 'Y-m-d H:i:s', time() + $seconds ), $id, $old ) );
	}

	/**
	 * Adds to a number.
	 *
	 * @param int    $id     The issue.
	 * @param string $column "sent_count", "failed_count", "open_count" or "click_count".
	 * @param int    $count  How many more.
	 */
	public function add( int $id, string $column, int $count ): void {
		if ( $count > 0 ) {
			$this->database->execute( 'UPDATE %i SET %i = %i + %d WHERE id = %d', array( $this->get_full_table_name(), $column, $column, $count, $id ) );
		}
	}

	/**
	 * Removes one, or all of a newsletter.
	 *
	 * @param string $column "id" or "newsletter_id".
	 * @param int    $id     Its number.
	 */
	public function forget( string $column, int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE %i = %d', array( $this->get_full_table_name(), $column, $id ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'newsletter_id' => 'newsletter_id',
			'status'        => 'status',
		);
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
		return 'newsletter_issues';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                 => 'int',
			'newsletter_id'      => 'int',
			'subject'            => 'text',
			'introduction'       => 'text',
			'article_ids'        => 'json',
			'status'             => 'text',
			'send_at'            => 'text',
			'started_at'         => 'text',
			'finished_at'        => 'text',
			'html'               => 'text',
			'plain_text'         => 'text',
			'total_count'        => 'int',
			'sent_count'         => 'int',
			'failed_count'       => 'int',
			'open_count'         => 'int',
			'click_count'        => 'int',
			'last_subscriber_id' => 'int',
			'retry_count'        => 'int',
			'retry_at'           => 'text',
			'ad_id'              => 'int',
			'problem'            => 'text',
			'created_at'         => 'text',
			'created_by'         => 'int',
			'updated_at'         => 'text',
			'lock_version'       => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				newsletter_id bigint(20) unsigned NOT NULL,
				subject varchar(200) NOT NULL,
				introduction text NOT NULL,
				article_ids text NOT NULL,
				status varchar(20) NOT NULL,
				send_at datetime NULL,
				started_at datetime NULL,
				finished_at datetime NULL,
				html longtext NOT NULL,
				plain_text longtext NOT NULL,
				total_count int(10) unsigned NOT NULL,
				sent_count int(10) unsigned NOT NULL,
				failed_count int(10) unsigned NOT NULL,
				open_count int(10) unsigned NOT NULL,
				click_count int(10) unsigned NOT NULL,
				last_subscriber_id bigint(20) unsigned NOT NULL,
				retry_count smallint(5) unsigned NOT NULL,
				retry_at datetime NULL,
				ad_id bigint(20) unsigned NOT NULL,
				problem varchar(300) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY newsletter_status (newsletter_id,status,send_at),
				KEY status_send (status,send_at)';
	}
}
