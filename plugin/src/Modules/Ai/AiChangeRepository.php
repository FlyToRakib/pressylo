<?php
/**
 * What AI has filled in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use DateTimeImmutable;
use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the value from before, so one click brings it back.
 */
final class AiChangeRepository extends Repository {

	/**
	 * A headline is left out of the daily work: only a person changes what a person has written.
	 */
	private const REPAIRABLE = " WHERE p.check_key IN ( 'description', 'image_words', 'links', 'topics', 'key_points', 'headings', %s ) AND NOT EXISTS ( SELECT 1 FROM %i AS c WHERE c.article_id = p.article_id AND c.task = 'seo_repair' )";

	/**
	 * Changes of an article that still count, the newest first.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	public function get_for( int $article_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d AND undone_at IS NULL ORDER BY id DESC LIMIT 20', array( $this->get_full_table_name(), $article_id ) ) );
	}

	/**
	 * How many articles were repaired by themselves today.
	 */
	public function count_today(): int {
		$today = new DateTimeImmutable( 'today', wp_timezone() );
		return (int) $this->database->select_value( "SELECT COUNT(*) FROM %i WHERE created_at >= %s AND is_automatic = 1 AND task = 'seo_repair'", array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', $today->getTimestamp() ) ) );
	}

	/**
	 * Remembers that AI had nothing to add, so nobody pays for it twice.
	 *
	 * @param int    $article_id The article.
	 * @param AiTask $task       What was tried.
	 */
	public function add_attempt( int $article_id, AiTask $task ): void {
		$this->insert(
			array(
				'article_id'   => $article_id,
				'task'         => $task->value,
				'old_values'   => array(),
				'new_values'   => array(),
				'is_automatic' => true,
				'undone_at'    => gmdate( 'Y-m-d H:i:s' ),
			),
			0
		);
	}

	/**
	 * Public articles with something that AI can repair, the newest first.
	 *
	 * @param int  $limit        Most of them.
	 * @param bool $is_automatic Whether no person has asked for it.
	 * @return list<int>
	 */
	public function find_repairable( int $limit, bool $is_automatic ): array {
		return array_map( intval( ... ), array_column( $this->database->select_rows( 'SELECT DISTINCT p.article_id FROM %i AS p' . self::REPAIRABLE . ' ORDER BY p.article_id DESC LIMIT %d', array( $this->database->get_table( 'search_problems' ), $is_automatic ? '' : 'headline', $this->get_full_table_name(), $limit ) ), 'article_id' ) );
	}

	/**
	 * How many there are.
	 */
	public function count_repairable(): int {
		return (int) $this->database->select_value( 'SELECT COUNT( DISTINCT p.article_id ) FROM %i AS p' . self::REPAIRABLE, array( $this->database->get_table( 'search_problems' ), 'headline', $this->get_full_table_name() ) );
	}

	/**
	 * How many old ones there are.
	 *
	 * @param string $before Moment in UTC.
	 */
	public function count_old( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Deletes old ones.
	 *
	 * @param string $before Moment in UTC.
	 * @param int    $most   How many at once.
	 */
	public function delete_old( string $before, int $most ): int {
		return $this->database->execute( 'DELETE FROM %i WHERE created_at < %s ORDER BY id LIMIT %d', array( $this->get_full_table_name(), $before, $most ) );
	}

	/**
	 * Removes everything about an article.
	 *
	 * @param int $article_id The article.
	 */
	public function forget( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ai_changes';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'article_id'   => 'int',
			'task'         => 'text',
			'old_values'   => 'json',
			'new_values'   => 'json',
			'is_automatic' => 'bool',
			'undone_at'    => 'text',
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
				article_id bigint(20) unsigned NOT NULL,
				task varchar(30) NOT NULL,
				old_values longtext NOT NULL,
				new_values longtext NOT NULL,
				is_automatic tinyint(1) NOT NULL,
				undone_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id),
				KEY created_at (created_at)';
	}
}
