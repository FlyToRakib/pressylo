<?php
/**
 * Polls.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Polls;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One question with its answers and how often each was chosen.
 */
final class PollRepository extends Repository {

	/**
	 * Answers of polls.
	 *
	 * @param list<int> $ids Polls.
	 * @return array<int, list<array{id: int, text: string, vote_count: int}>> By poll.
	 */
	public function find_options( array $ids ): array {
		$found = array_fill_keys( $ids, array() );
		if ( $ids ) {
			foreach ( $this->database->select_rows( 'SELECT id, poll_id, answer, vote_count FROM %i WHERE poll_id IN ( ' . Database::list_placeholders( count( $ids ) ) . ' ) ORDER BY poll_id, position', array( $this->database->get_table( 'poll_options' ), ...$ids ) ) as $row ) {
				$found[ (int) $row['poll_id'] ][] = array(
					'id'         => (int) $row['id'],
					'text'       => (string) $row['answer'],
					'vote_count' => (int) $row['vote_count'],
				);
			}
		}
		return $found;
	}

	/**
	 * Replaces the answers. Only before somebody has voted.
	 *
	 * @param int          $id      The poll.
	 * @param list<string> $answers In their order.
	 */
	public function save_options( int $id, array $answers ): void {
		$this->database->execute( 'DELETE FROM %i WHERE poll_id = %d', array( $this->database->get_table( 'poll_options' ), $id ) );
		$rows = array();
		foreach ( $answers as $position => $answer ) {
			$rows[] = array(
				'poll_id'  => $id,
				'answer'   => $answer,
				'position' => $position,
			);
		}
		$this->database->insert_many( 'poll_options', $rows );
	}

	/**
	 * The newest poll that is open.
	 *
	 * @return array<string, mixed>|null
	 */
	public function find_current(): ?array {
		$row = $this->database->select_row( "SELECT * FROM %i WHERE status = 'published' AND ( ends_at IS NULL OR ends_at > %s ) ORDER BY published_at DESC, id DESC LIMIT 1", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ) ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Counts a vote. The same visitor counts once.
	 *
	 * @param int    $id        The poll.
	 * @param int    $option_id The answer.
	 * @param string $voter     Mark of the visitor for today.
	 */
	public function vote( int $id, int $option_id, string $voter ): bool {
		$is_new = 1 === $this->database->execute( 'INSERT IGNORE INTO %i ( poll_id, voter_hash, voted_on ) VALUES ( %d, %s, %s )', array( $this->database->get_table( 'poll_votes' ), $id, $voter, gmdate( 'Y-m-d' ) ) );
		if ( $is_new ) {
			$this->database->execute( 'UPDATE %i SET vote_count = vote_count + 1 WHERE id = %d AND poll_id = %d', array( $this->database->get_table( 'poll_options' ), $option_id, $id ) );
		}
		return $is_new;
	}

	/**
	 * How many marks are older.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_old_marks( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE voted_on < %s', array( $this->database->get_table( 'poll_votes' ), substr( $before, 0, 10 ) ) );
	}

	/**
	 * Deletes old marks. The numbers stay.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   At most so many.
	 */
	public function delete_old_marks( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE voted_on < %s LIMIT %d', array( $this->database->get_table( 'poll_votes' ), substr( $before, 0, 10 ), $most ) );
	}

	/**
	 * Tables of the answers and of who has voted. A mark does not say what somebody chose.
	 *
	 * @return array<string, string>
	 */
	public static function get_more_tables(): array {
		return array(
			'poll_options' => '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				poll_id bigint(20) unsigned NOT NULL,
				answer varchar(200) NOT NULL,
				position tinyint(3) unsigned NOT NULL,
				vote_count int(10) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY poll_id (poll_id)',
			'poll_votes'   => '
				poll_id bigint(20) unsigned NOT NULL,
				voter_hash char(32) NOT NULL,
				voted_on date NOT NULL,
				PRIMARY KEY  (poll_id,voter_hash),
				KEY voted_on (voted_on)',
		);
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array( 'status' => 'status' );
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
	 * Words that are looked for in a column.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array( 'search' => 'question' );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'polls';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'question'     => 'text',
			'status'       => 'text',
			'ends_at'      => 'text',
			'published_at' => 'text',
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
				question varchar(300) NOT NULL,
				status varchar(20) NOT NULL,
				ends_at datetime NULL,
				published_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY status_published (status,published_at)';
	}
}
