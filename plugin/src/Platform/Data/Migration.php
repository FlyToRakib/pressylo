<?php
/**
 * One step that changes the database.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A step only adds. It can run again without harm.
 */
final readonly class Migration {

	/**
	 * One step.
	 *
	 * @param string                         $key    Unique name, e.g. "articles_0001".
	 * @param array<string, string>          $tables Columns and indexes by table, in the form of dbDelta().
	 * @param (Closure(Database): void)|null $run   Changes of data, after the tables are complete.
	 */
	public function __construct(
		public string $key,
		public array $tables,
		public ?Closure $run = null,
	) {
	}

	/**
	 * Names of the columns and indexes that a table must have.
	 *
	 * @param string $definition Columns and indexes, one in each line.
	 * @return array{columns: list<string>, indexes: list<string>}
	 */
	public static function read_parts( string $definition ): array {
		$parts = array(
			'columns' => array(),
			'indexes' => array(),
		);
		foreach ( explode( "\n", $definition ) as $line ) {
			if ( 1 === preg_match( '/^\s*PRIMARY KEY/', $line ) ) {
				$parts['indexes'][] = 'PRIMARY';
			} elseif ( 1 === preg_match( '/^\s*(?:UNIQUE |FULLTEXT )?KEY (\w+)/', $line, $found ) ) {
				$parts['indexes'][] = $found[1];
			} elseif ( 1 === preg_match( '/^\s*(\w+) /', $line, $found ) ) {
				$parts['columns'][] = $found[1];
			}
		}
		return $parts;
	}
}
