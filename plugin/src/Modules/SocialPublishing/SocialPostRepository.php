<?php
/**
 * Table of the posts in social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\ArticleScopeFilter;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One row for each article and account, so nothing is posted twice.
 */
final class SocialPostRepository extends Repository {

	/**
	 * Posts of an article.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_article( int $article_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE article_id = %d ORDER BY id LIMIT 100', array( $this->get_full_table_name(), $article_id ) ) );
	}

	/**
	 * Takes the next post whose time has come. Nobody else gets it.
	 *
	 * @return array<string, mixed>|null
	 */
	public function take_next(): ?array {
		$now = gmdate( 'Y-m-d H:i:s' );
		$ids = array_column( $this->database->select_rows( 'SELECT id FROM %i WHERE status = %s AND send_at <= %s ORDER BY send_at, id LIMIT 20', array( $this->get_full_table_name(), SocialPostStatus::Waiting->value, $now ) ), 'id' );
		foreach ( $ids as $id ) {
			$taken = $this->database->execute( 'UPDATE %i SET status = %s, attempts = attempts + 1, updated_at = %s, lock_version = lock_version + 1 WHERE id = %d AND status = %s', array( $this->get_full_table_name(), SocialPostStatus::Sending->value, $now, $id, SocialPostStatus::Waiting->value ) );
			if ( 1 === $taken ) {
				return $this->find( (int) $id, AccessScope::everything() );
			}
		}
		return null;
	}

	/**
	 * Adds to a number.
	 *
	 * @param int    $id     The post.
	 * @param string $column "visit_count".
	 * @param int    $count  How many more.
	 */
	public function add( int $id, string $column, int $count ): void {
		if ( $count > 0 ) {
			$this->database->execute( 'UPDATE %i SET %i = %i + %d WHERE id = %d', array( $this->get_full_table_name(), $column, $column, $count, $id ) );
		}
	}

	/**
	 * Whether something is due.
	 */
	public function has_due(): bool {
		return null !== $this->database->select_value( 'SELECT id FROM %i WHERE status = %s AND send_at <= %s LIMIT 1', array( $this->get_full_table_name(), SocialPostStatus::Waiting->value, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Posts whose sending was cut off.
	 *
	 * @param string $before Begun before this moment.
	 * @return list<array<string, mixed>>
	 */
	public function find_stuck( string $before ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE status = %s AND updated_at < %s LIMIT 50', array( $this->get_full_table_name(), SocialPostStatus::Sending->value, $before ) ) );
	}

	/**
	 * Removes everything about an article or an account.
	 *
	 * @param string $column "article_id" or "account_id".
	 * @param int    $id     Its id.
	 */
	public function forget_all( string $column, int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE %i = %d', array( $this->get_full_table_name(), $column, $id ) );
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'article_id' => 'article_id',
			'account_id' => 'account_id',
			'network'    => 'network',
			'status'     => 'status',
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
		return 'social_posts';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'article_id'    => 'int',
			'account_id'    => 'int',
			'network'       => 'text',
			'text'          => 'text',
			'image'         => 'text',
			'photocard_id'  => 'int',
			'status'        => 'text',
			'send_at'       => 'text',
			'attempts'      => 'int',
			'sent_at'       => 'text',
			'sent_headline' => 'text',
			'is_outdated'   => 'bool',
			'remote_id'     => 'text',
			'remote_url'    => 'text',
			'problem'       => 'text',
			'visit_count'   => 'int',
			'created_at'    => 'text',
			'created_by'    => 'int',
			'updated_at'    => 'text',
			'lock_version'  => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				article_id bigint(20) unsigned NOT NULL,
				account_id bigint(20) unsigned NOT NULL,
				network varchar(50) NOT NULL,
				text text NOT NULL,
				image varchar(10) NOT NULL,
				photocard_id bigint(20) unsigned NOT NULL,
				status varchar(12) NOT NULL,
				send_at datetime NULL,
				attempts int(10) unsigned NOT NULL,
				sent_at datetime NULL,
				sent_headline text NOT NULL,
				is_outdated tinyint(1) NOT NULL,
				remote_id varchar(190) NOT NULL,
				remote_url varchar(500) NOT NULL,
				problem text NOT NULL,
				visit_count bigint(20) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY article_account (article_id,account_id),
				KEY status_send_at (status,send_at)';
	}
}
