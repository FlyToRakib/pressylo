<?php
/**
 * Newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a newsletter is about, and when it comes.
 */
final class NewsletterRepository extends Repository {

	/**
	 * All of them, by name.
	 *
	 * @param bool $is_active_only Only those that readers may choose.
	 * @return list<array<string, mixed>>
	 */
	public function find_all( bool $is_active_only = false ): array {
		$and = $is_active_only ? ' WHERE is_active = 1' : '';
		return array_map( $this->convert_row( ... ), $this->database->select_rows( "SELECT * FROM %i{$and} ORDER BY name, id LIMIT 100", array( $this->get_full_table_name() ) ) );
	}

	/**
	 * One by the last part of its address.
	 *
	 * @param string $slug Part of the address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_slug( string $slug ): ?array {
		$row = $this->database->select_row( 'SELECT * FROM %i WHERE slug = %s', array( $this->get_full_table_name(), $slug ) );
		return $row ? $this->convert_row( $row ) : null;
	}

	/**
	 * Those whose time has come.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_due(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE is_active = 1 AND next_issue_at <= %s ORDER BY next_issue_at LIMIT 20', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s' ) ) ) );
	}

	/**
	 * Sets the next time, if nobody else has done it.
	 *
	 * @param int    $id   The newsletter.
	 * @param string $old  Time that was found.
	 * @param string $next New time.
	 */
	public function move_time( int $id, string $old, string $next ): bool {
		return 1 === $this->database->execute( 'UPDATE %i SET next_issue_at = %s WHERE id = %d AND next_issue_at = %s', array( $this->get_full_table_name(), $next, $id, $old ) );
	}

	/**
	 * Removes one.
	 *
	 * @param int $id The newsletter.
	 */
	public function forget( int $id ): void {
		$this->database->execute( 'DELETE FROM %i WHERE id = %d', array( $this->get_full_table_name(), $id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'newsletters';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'            => 'int',
			'name'          => 'text',
			'slug'          => 'text',
			'description'   => 'text',
			'design'        => 'text',
			'is_scheduled'  => 'bool',
			'schedule'      => 'json',
			'fill_rule'     => 'json',
			'is_automatic'  => 'bool',
			'counts_opens'  => 'bool',
			'is_active'     => 'bool',
			'next_issue_at' => 'text',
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
				name varchar(120) NOT NULL,
				slug varchar(120) NOT NULL,
				description varchar(300) NOT NULL,
				design varchar(20) NOT NULL,
				is_scheduled tinyint(1) NOT NULL,
				schedule text NOT NULL,
				fill_rule text NOT NULL,
				is_automatic tinyint(1) NOT NULL,
				counts_opens tinyint(1) NOT NULL,
				is_active tinyint(1) NOT NULL,
				next_issue_at datetime NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY slug (slug),
				KEY active_next (is_active,next_issue_at)';
	}
}
