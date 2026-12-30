<?php
/**
 * Articles that editors have put into a zone.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

use Pressylo\Extension\Definition;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They belong to one version of a page.
 */
final class FrontPagePlacementRepository extends Repository {

	/**
	 * Articles of a version by zone.
	 *
	 * @param int $version_id The version.
	 * @return array<string, list<array{article_id: int, headline: string, pinned_until: string|null}>>
	 */
	public function find_for_version( int $version_id ): array {
		$zones = array();
		foreach ( $this->database->select_rows( 'SELECT * FROM %i WHERE version_id = %d ORDER BY zone_key, position', array( $this->get_full_table_name(), $version_id ) ) as $row ) {
			$zones[ (string) $row['zone_key'] ][] = array(
				'article_id'   => (int) $row['article_id'],
				'headline'     => (string) $row['headline'],
				'pinned_until' => $row['pinned_until'],
			);
		}
		return $zones;
	}

	/**
	 * Puts these articles in place of the former ones.
	 *
	 * @param int                                                                                             $version_id The version.
	 * @param array<string, list<array{article_id: int, headline: string, pinned_until: string|null}>> $zones      Articles by zone.
	 */
	public function replace( int $version_id, array $zones ): void {
		$this->database->execute( 'DELETE FROM %i WHERE version_id = %d', array( $this->get_full_table_name(), $version_id ) );
		$rows = array();
		foreach ( $zones as $zone_key => $articles ) {
			foreach ( $articles as $position => $article ) {
				$rows[] = $this->convert_values(
					array(
						'version_id' => $version_id,
						'zone_key'   => (string) $zone_key,
						'position'   => $position,
					) + $article
				);
			}
		}
		if ( $rows ) {
			$this->database->insert_many( $this->get_table_name(), $rows );
		}
	}

	/**
	 * An article was deleted.
	 *
	 * @param int $article_id The article.
	 */
	public function forget_article( int $article_id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE article_id = %d', array( $this->get_full_table_name(), $article_id ) );
	}

	/**
	 * Whether a pinned article left a live page since a moment.
	 *
	 * @param string $since In UTC.
	 */
	public function has_pin_ended_since( string $since ): bool {
		return null !== $this->database->select_value( 'SELECT p.id FROM %i v JOIN %i p ON p.version_id = v.id WHERE v.status = %s AND p.pinned_until > %s AND p.pinned_until <= %s LIMIT 1', array( $this->database->get_table( 'front_page_versions' ), $this->get_full_table_name(), FrontPageStatus::Live->value, $since, gmdate( 'Y-m-d H:i:s' ) ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'front_page_placements';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'           => 'int',
			'version_id'   => 'int',
			'zone_key'     => 'text',
			'position'     => 'int',
			'article_id'   => 'int',
			'headline'     => 'text',
			'pinned_until' => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				version_id bigint(20) unsigned NOT NULL,
				zone_key varchar(60) NOT NULL,
				position smallint(5) unsigned NOT NULL,
				article_id bigint(20) unsigned NOT NULL,
				headline varchar(255) NOT NULL,
				pinned_until datetime NULL,
				PRIMARY KEY  (id),
				KEY version_id (version_id,zone_key,position),
				KEY article_id (article_id)';
	}
}
