<?php
/**
 * One page of a list.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rows and where the next page starts.
 */
final readonly class ListPage {

	/**
	 * One page.
	 *
	 * @param list<array<string, mixed>> $rows        The rows.
	 * @param string|null                $next_cursor Null on the last page.
	 * @param list<string>               $fields      Fields that are wanted. Empty for all.
	 */
	public function __construct( public array $rows, public ?string $next_cursor, private array $fields = array() ) {
	}

	/**
	 * The page as an action returns it.
	 *
	 * @param callable(array<string, mixed>): array<string, mixed> $describe Turns a row into what may be shown.
	 * @return array{items: list<array<string, mixed>>, next_cursor: string|null}
	 */
	public function to_output( callable $describe ): array {
		return array(
			'items'       => array_map( fn( array $row ): array => $this->fields ? array_intersect_key( $describe( $row ), array_flip( array( 'id', ...$this->fields ) ) ) : $describe( $row ), $this->rows ),
			'next_cursor' => $this->next_cursor,
		);
	}

	/**
	 * Schema of to_output().
	 *
	 * @param array<string, mixed> $item_schema Schema of one item.
	 * @return array<string, mixed>
	 */
	public static function get_schema( array $item_schema ): array {
		// The person chooses which fields come.
		unset( $item_schema['required'] );
		return array(
			'type'       => 'object',
			'properties' => array(
				'items'       => array(
					'type'  => 'array',
					'items' => $item_schema,
				),
				'next_cursor' => array( 'type' => array( 'string', 'null' ) ),
			),
			'required'   => array( 'items', 'next_cursor' ),
		);
	}
}
