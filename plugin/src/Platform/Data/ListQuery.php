<?php
/**
 * What a list shows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Data;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Crypto\Base64Url;
use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filters, order and position. The position is a cursor, not a page number:
 * the last page of a million rows is as quick as the first one.
 */
final readonly class ListQuery {

	public const MOST_ROWS = 100;

	/**
	 * One request of a list.
	 *
	 * @param array<string, mixed> $filters       Value or list of values by filter.
	 * @param string               $sort          Name of the order.
	 * @param bool                 $is_descending Largest first.
	 * @param int                  $limit         Most rows.
	 * @param string               $cursor        Position from the page before, or empty.
	 * @param list<string>         $fields        Fields that are wanted. Empty for all.
	 */
	public function __construct(
		public array $filters = array(),
		public string $sort = 'id',
		public bool $is_descending = true,
		public int $limit = 50,
		public string $cursor = '',
		public array $fields = array(),
	) {
	}

	/**
	 * Input fields that every list action shares: filter, sort, cursor, limit
	 * and fields.
	 *
	 * @param array<string, array<string, mixed>> $filters Schemas of the filters.
	 * @param list<string>                        $sorts   Orders it offers. "-" in front means largest first. The first one is used when nobody asks.
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_schema_fields( array $filters = array(), array $sorts = array( '-id' ) ): array {
		return array(
			'filter' => array(
				'type'       => 'object',
				'properties' => $filters,
				'default'    => array(),
			),
			'sort'   => array(
				'type'    => 'string',
				'enum'    => $sorts,
				'default' => $sorts[0],
			),
			'limit'  => array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => self::MOST_ROWS,
				'default' => 50,
			),
			'cursor' => array(
				'type'      => 'string',
				'maxLength' => 500,
				'default'   => '',
			),
			'fields' => array(
				'type'     => 'array',
				'items'    => array(
					'type'      => 'string',
					'maxLength' => 60,
				),
				'maxItems' => 50,
				'default'  => array(),
			),
		);
	}

	/**
	 * Makes a query from the input of an action.
	 *
	 * @param array<string, mixed> $input Checked input with the fields above.
	 * @throws ActionException When somebody changed the cursor.
	 */
	public static function from_input( array $input ): self {
		$sort  = (string) $input['sort'];
		$query = new self(
			array_filter( (array) $input['filter'], static fn( mixed $value ): bool => null !== $value && '' !== $value ),
			ltrim( $sort, '-' ),
			str_starts_with( $sort, '-' ),
			(int) $input['limit'],
			(string) ( $input['cursor'] ?? '' ),
			array_values( (array) ( $input['fields'] ?? array() ) ),
		);
		try {
			$query->read_cursor();
		} catch ( InvalidArgumentException ) {
			throw ActionException::invalid_input( array( 'cursor' => esc_html__( 'This page does not exist.', 'pressylo' ) ) );
		}
		return $query;
	}

	/**
	 * Position after a row.
	 *
	 * @param string $sort_value Its value in the sorted column.
	 * @param int    $id         Its id.
	 */
	public static function create_cursor( string $sort_value, int $id ): string {
		return Base64Url::encode( (string) wp_json_encode( array( $sort_value, $id ) ) );
	}

	/**
	 * Reads the position.
	 *
	 * @return array{0: string, 1: int}|null Null on the first page.
	 * @throws InvalidArgumentException When somebody changed it.
	 */
	public function read_cursor(): ?array {
		if ( '' === $this->cursor ) {
			return null;
		}
		$parts = json_decode( Base64Url::decode( $this->cursor ) ?? '', true );
		if ( ! is_array( $parts ) || ! is_string( $parts[0] ?? null ) || ! is_int( $parts[1] ?? null ) ) {
			throw new InvalidArgumentException( 'cursor' );
		}
		return array( $parts[0], $parts[1] );
	}
}
