<?php
/**
 * Links by which somebody outside reads a draft.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only a hash of each link is kept, so nobody can read them in the database.
 */
final class PreviewLinkRepository extends Repository {

	/**
	 * Links of an article that still work.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	public function get_for( int $article_id ): array {
		$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d AND revoked_at IS NULL AND expires_at > %s ORDER BY id DESC LIMIT 100', array( $this->get_full_table_name(), $article_id, gmdate( 'Y-m-d H:i:s' ) ) );
		return array_map( $this->convert_row( ... ), $rows );
	}

	/**
	 * The article of a link that still works. 0 for none.
	 *
	 * @param string $token The secret of the link.
	 */
	public function find_article( string $token ): int {
		return (int) $this->database->select_value( 'SELECT article_id FROM %i WHERE token_hash = %s AND revoked_at IS NULL AND expires_at > %s', array( $this->get_full_table_name(), hash( 'sha256', $token ), gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Ends a link.
	 *
	 * @param int $id         The link.
	 * @param int $article_id Its article.
	 */
	public function revoke( int $id, int $article_id ): bool {
		return 1 === $this->database->update( $this->get_table_name(), array( 'revoked_at' => gmdate( 'Y-m-d H:i:s' ) ), 'id = %d AND article_id = %d AND revoked_at IS NULL', array( $id, $article_id ) );
	}

	/**
	 * Removes links that are over.
	 */
	public function delete_old(): void {
		$this->database->execute( 'DELETE FROM %i WHERE expires_at < %s LIMIT 1000', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', time() - MONTH_IN_SECONDS ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'preview_links';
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
			'token_hash' => 'text',
			'expires_at' => 'text',
			'revoked_at' => 'text',
			'created_at' => 'text',
			'created_by' => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				token_hash char(64) NOT NULL,
				expires_at datetime NOT NULL,
				revoked_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY token_hash (token_hash),
				KEY article_id (article_id),
				KEY expires_at (expires_at)';
	}
}
