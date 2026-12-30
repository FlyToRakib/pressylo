<?php
/**
 * Suggested changes of published articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\ArticleScopeFilter;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They wait until somebody with the right decides.
 */
final class PendingEditRepository extends Repository {

	public const WAITING  = 'waiting';
	public const ACCEPTED = 'accepted';
	public const REJECTED = 'rejected';

	/**
	 * Suggestions for an article that nobody has decided.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>> Without the texts.
	 */
	public function get_waiting_for( int $article_id ): array {
		$rows = $this->database->select_rows( 'SELECT id, article_id, note, base_version, created_by, created_at, lock_version FROM %i WHERE article_id = %d AND status = %s ORDER BY id LIMIT 100', array( $this->get_full_table_name(), $article_id, self::WAITING ) );
		return array_map( $this->convert_row( ... ), $rows );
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
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'     => 'status',
			'article_id' => 'article_id',
		);
	}

	/**
	 * The article decides who sees it.
	 *
	 * @param AccessScope $scope   What the person may see.
	 * @param string[]    $choices Conditions so far.
	 * @param list<mixed> $values  Values so far.
	 */
	protected function add_special_scope( AccessScope $scope, array &$choices, array &$values ): void {
		ArticleScopeFilter::add( $scope, $this->database->get_table( 'article_details' ), $choices, $values );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'pending_edits';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'              => 'int',
			'article_id'      => 'int',
			'changes'         => 'json',
			'note'            => 'text',
			'base_version'    => 'int',
			'status'          => 'text',
			'decided_by'      => 'int',
			'decision_reason' => 'text',
			'created_at'      => 'text',
			'created_by'      => 'int',
			'updated_at'      => 'text',
			'lock_version'    => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				changes longtext NOT NULL,
				note varchar(500) NOT NULL,
				base_version int(10) unsigned NOT NULL,
				status varchar(20) NOT NULL,
				decided_by bigint(20) unsigned NOT NULL,
				decision_reason varchar(500) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id,status),
				KEY status (status,id)';
	}
}
