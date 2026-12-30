<?php
/**
 * Table of the photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\ArticleScopeFilter;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each card and size.
 */
final class PhotocardRepository extends Repository {

	/**
	 * Cards of an article.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_article( int $article_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d ORDER BY id LIMIT 100', array( $this->get_full_table_name(), $article_id ) ) );
	}

	/**
	 * Removes a card.
	 *
	 * @param int $id The card.
	 */
	public function forget( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * How many cards are older.
	 *
	 * @param string $before A moment.
	 */
	public function count_older( string $before ): int {
		return (int) $this->database->select_value( 'SELECT COUNT(*) FROM %i WHERE created_at < %s', array( $this->get_full_table_name(), $before ) );
	}

	/**
	 * Older cards.
	 *
	 * @param string $before A moment.
	 * @param int    $most   Most of them.
	 * @return list<array<string, mixed>>
	 */
	public function find_older( string $before, int $most ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE created_at < %s ORDER BY created_at LIMIT %d', array( $this->get_full_table_name(), $before, $most ) ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'article_id'   => 'article_id',
			'status'       => 'status',
			'size'         => 'size',
			'template_key' => 'template_key',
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
	 * The article decides who sees it. A card about several belongs to its maker.
	 *
	 * @param AccessScope $scope   What the person may see.
	 * @param string[]    $choices Conditions so far.
	 * @param list<mixed> $values  Values so far.
	 */
	protected function add_special_scope( AccessScope $scope, array &$choices, array &$values ): void {
		ArticleScopeFilter::add( $scope, $this->database->get_table( 'article_details' ), $choices, $values );
		$ids = $scope->get_ids( 'own' );
		if ( $ids ) {
			$choices[] = 'created_by IN (' . Database::list_placeholders( count( $ids ) ) . ')';
			array_push( $values, ...$ids );
		}
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'photocards';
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
			'template_key' => 'text',
			'size'         => 'text',
			'fields'       => 'json',
			'source_hash'  => 'text',
			'file_name'    => 'text',
			'status'       => 'text',
			'problem'      => 'text',
			'is_automatic' => 'bool',
			'is_edited'    => 'bool',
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
				template_key varchar(60) NOT NULL,
				size varchar(12) NOT NULL,
				fields text NOT NULL,
				source_hash char(40) NOT NULL,
				file_name varchar(60) NOT NULL,
				status varchar(12) NOT NULL,
				problem varchar(30) NOT NULL,
				is_automatic tinyint(1) NOT NULL,
				is_edited tinyint(1) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id,size),
				KEY status (status,id),
				KEY created_at (created_at)';
	}
}
