<?php
/**
 * Articles that AI writes or translates.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each step is saved, so a stop loses nothing.
 */
final class AiDraftRepository extends Repository {

	/**
	 * What AI knows about an article.
	 *
	 * @param int $article_id The article.
	 * @return array<string, mixed>|null
	 */
	public function find_for( int $article_id ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
		return $row ? $this->convert_row( $row ) : null;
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
		return 'ai_drafts';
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
			'kind'         => 'text',
			'input'        => 'json',
			'work'         => 'json',
			'claims'       => 'json',
			'open_count'   => 'int',
			'step'         => 'text',
			'status'       => 'text',
			'problem'      => 'text',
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
				kind varchar(20) NOT NULL,
				input longtext NOT NULL,
				work longtext NOT NULL,
				claims longtext NOT NULL,
				open_count int(10) unsigned NOT NULL,
				step varchar(20) NOT NULL,
				status varchar(12) NOT NULL,
				problem varchar(400) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY article_id (article_id),
				KEY status (status)';
	}
}
