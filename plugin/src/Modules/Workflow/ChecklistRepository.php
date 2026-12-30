<?php
/**
 * What was ticked for each article.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only what a person ticks. The rest is found out.
 */
final class ChecklistRepository extends Repository {

	/**
	 * What is ticked for an article.
	 *
	 * @param int $article_id The article.
	 * @return array<array-key, int> Person by item.
	 */
	public function get_for( int $article_id ): array {
		$rows   = $this->database->select_rows( 'SELECT item_key, checked_by FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		$people = array();
		foreach ( $rows as $row ) {
			$people[ (string) $row['item_key'] ] = (int) $row['checked_by'];
		}
		return $people;
	}

	/**
	 * Ticks an item, or takes the tick away.
	 *
	 * @param int    $article_id The article.
	 * @param string $key        The item.
	 * @param bool   $is_checked Whether it is done.
	 * @param int    $user_id    Who says so.
	 */
	public function save( int $article_id, string $key, bool $is_checked, int $user_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d AND item_key = %s', array( $this->get_full_table_name(), $article_id, $key ) );
		if ( $is_checked ) {
			$this->insert(
				array(
					'article_id' => $article_id,
					'item_key'   => $key,
					'checked_by' => $user_id,
					'checked_at' => gmdate( 'Y-m-d H:i:s' ),
				)
			);
		}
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
		return 'checklist_items';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'article_id' => 'int',
			'item_key'   => 'text',
			'checked_by' => 'int',
			'checked_at' => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				article_id bigint(20) unsigned NOT NULL,
				item_key varchar(40) NOT NULL,
				checked_by bigint(20) unsigned NOT NULL,
				checked_at datetime NOT NULL,
				PRIMARY KEY  (article_id,item_key)';
	}
}
