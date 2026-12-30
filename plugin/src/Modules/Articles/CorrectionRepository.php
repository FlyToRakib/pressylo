<?php
/**
 * Public corrections of articles.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are never changed and never removed as long as the article exists.
 */
final class CorrectionRepository extends Repository {

	/**
	 * Newest correction of a kind.
	 *
	 * @param int            $article_id The article.
	 * @param CorrectionKind $kind       Its kind.
	 * @return array<string, mixed>|null
	 */
	public function find_newest( int $article_id, CorrectionKind $kind ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE article_id = %d AND correction_type = %s ORDER BY published_at DESC, id DESC LIMIT 1', array( $this->get_full_table_name(), $article_id, $kind->value ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * All corrections of an article, newest first.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_article( int $article_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d ORDER BY published_at DESC, id DESC LIMIT 20', array( $this->get_full_table_name(), $article_id ) ) );
	}

	/**
	 * Corrections of public articles, the newest first.
	 *
	 * @param int $limit  Most of them.
	 * @param int $offset How many are left out.
	 * @return list<array<string, mixed>>
	 */
	public function find_newest_public( int $limit, int $offset ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT c.* FROM %i c JOIN %i d ON d.id = c.article_id AND d.post_status = 'publish' ORDER BY c.published_at DESC, c.id DESC LIMIT %d OFFSET %d", array( $this->get_full_table_name(), $this->database->get_table( 'article_details' ), $limit, $offset ) ) );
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
			'article_id'      => 'article_id',
			'correction_type' => 'correction_type',
		);
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array( 'published' => 'published_at' );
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
		return 'corrections';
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
			'correction_type' => 'text',
			'body'            => 'text',
			'approved_by'     => 'int',
			'published_at'    => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				correction_type varchar(20) NOT NULL,
				body text NOT NULL,
				approved_by bigint(20) unsigned NOT NULL,
				published_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY article_id (article_id,published_at),
				KEY published_at (published_at)';
	}
}
