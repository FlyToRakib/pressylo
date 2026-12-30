<?php
/**
 * The way that each article has gone.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleStage;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It stays with the article, also when the audit log is emptied.
 */
final class StageChangeRepository extends Repository {

	/**
	 * Adds a step.
	 *
	 * @param int          $article_id The article.
	 * @param ArticleStage $from       Where it was.
	 * @param ArticleStage $to         Where it is now.
	 * @param int          $user_id    Who did it.
	 * @param string       $reason     Why.
	 * @return int Its id.
	 */
	public function add( int $article_id, ArticleStage $from, ArticleStage $to, int $user_id, string $reason = '' ): int {
		return $this->insert(
			array(
				'article_id' => $article_id,
				'from_stage' => $from->value,
				'to_stage'   => $to->value,
				'user_id'    => $user_id,
				'reason'     => mb_substr( $reason, 0, 500 ),
			)
		);
	}

	/**
	 * Last steps of an article, the newest first.
	 *
	 * @param int $article_id The article.
	 * @param int $limit      Most steps.
	 * @return list<array<string, mixed>>
	 */
	public function get_for( int $article_id, int $limit ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d ORDER BY id DESC LIMIT %d', array( $this->get_full_table_name(), $article_id, $limit ) ) );
	}

	/**
	 * Why some articles were moved for the last time.
	 *
	 * @param list<int> $article_ids Articles.
	 * @return array<int, string> Reason by article.
	 */
	public function get_reasons( array $article_ids ): array {
		if ( ! $article_ids ) {
			return array();
		}
		$table = $this->get_full_table_name();
		$rows  = $this->database->select_rows( 'SELECT article_id, reason FROM %i WHERE id IN ( SELECT MAX( id ) FROM %i WHERE article_id IN (' . Database::list_placeholders( count( $article_ids ) ) . ') GROUP BY article_id )', array( $table, $table, ...$article_ids ) );
		return array_column( array_map( $this->convert_row( ... ), $rows ), 'reason', 'article_id' );
	}

	/**
	 * When each article came to the stage where it is now.
	 *
	 * @param list<int> $article_ids Articles.
	 * @return array<int, string> Moment by article.
	 */
	public function get_moments( array $article_ids ): array {
		if ( ! $article_ids ) {
			return array();
		}
		$rows    = $this->database->select_rows( 'SELECT article_id, MAX( created_at ) AS moment FROM %i WHERE article_id IN (' . Database::list_placeholders( count( $article_ids ) ) . ') GROUP BY article_id', array( $this->get_full_table_name(), ...$article_ids ) );
		$moments = array();
		foreach ( $rows as $row ) {
			$moments[ (int) $row['article_id'] ] = (string) $row['moment'];
		}
		return $moments;
	}

	/**
	 * Articles that came to a stage in a certain time and are still there.
	 *
	 * @param ArticleStage $stage The stage.
	 * @param string       $after After this moment.
	 * @param string       $until Until this moment.
	 * @return list<int>
	 */
	public function find_waiting( ArticleStage $stage, string $after, string $until ): array {
		$rows = $this->database->select_rows( 'SELECT DISTINCT c.article_id FROM %i c JOIN %i d ON d.id = c.article_id AND d.stage = c.to_stage WHERE c.to_stage = %s AND c.created_at > %s AND c.created_at <= %s LIMIT 500', array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $stage->value, $after, $until ) );
		return array_map( intval( ... ), array_column( $rows, 'article_id' ) );
	}

	/**
	 * An article was deleted.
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
		return 'stage_changes';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'         => 'int',
			'article_id' => 'int',
			'from_stage' => 'text',
			'to_stage'   => 'text',
			'user_id'    => 'int',
			'reason'     => 'text',
			'created_at' => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				from_stage varchar(20) NOT NULL,
				to_stage varchar(20) NOT NULL,
				user_id bigint(20) unsigned NOT NULL,
				reason varchar(500) NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id,id),
				KEY to_stage (to_stage,created_at)';
	}
}
