<?php
/**
 * Pieces that schemas of actions are made of.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Pressylo\Platform\Data\ListPage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Schemas that many actions share.
 */
final class InputFields {

	/**
	 * An object.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields.
	 * @param list<string>|null                   $needed Fields that are needed, or null for all.
	 * @return array<string, mixed>
	 */
	public static function describe( array $fields, ?array $needed = null ): array {
		return array(
			'type'       => 'object',
			'properties' => $fields,
			'required'   => $needed ?? array_keys( $fields ),
		);
	}

	/**
	 * A list of objects.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields.
	 * @return array<string, mixed>
	 */
	public static function describe_list( array $fields ): array {
		return array(
			'type'  => 'array',
			'items' => self::describe( $fields ),
		);
	}

	/**
	 * A page of a list whose rows always have all fields.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields of a row.
	 * @return array<string, mixed>
	 */
	public static function describe_page( array $fields ): array {
		$row    = self::describe( $fields );
		$schema = ListPage::get_schema( $row );

		$schema['properties']['items']['items'] = $row;
		return $schema;
	}

	/**
	 * An id.
	 *
	 * @param int $least 0 when it may be empty.
	 * @return array<string, mixed>
	 */
	public static function id( int $least = 1 ): array {
		return array(
			'type'    => 'integer',
			'minimum' => $least,
		) + ( $least ? array() : array( 'default' => 0 ) );
	}

	/**
	 * Several ids.
	 *
	 * @param int $most  How many at most.
	 * @param int $least How many at least.
	 * @return array<string, mixed>
	 */
	public static function ids( int $most, int $least = 0 ): array {
		return array(
			'type'     => 'array',
			'items'    => self::id(),
			'minItems' => $least,
			'maxItems' => $most,
		) + ( $least ? array() : array( 'default' => array() ) );
	}

	/**
	 * A day.
	 *
	 * @return array<string, mixed>
	 */
	public static function day(): array {
		return array(
			'type'      => 'string',
			'format'    => 'date',
			'pattern'   => '^\\d{4}-\\d{2}-\\d{2}$',
			'maxLength' => 10,
		);
	}

	/**
	 * A text.
	 *
	 * @param int $most  How long at most.
	 * @param int $least How long at least.
	 * @return array<string, mixed>
	 */
	public static function text( int $most, int $least = 0 ): array {
		return array(
			'type'      => 'string',
			'minLength' => $least,
			'maxLength' => $most,
		) + ( $least ? array() : array( 'default' => '' ) );
	}

	/**
	 * Fields of a record that is changed. What is not sent stays as it is, so
	 * it must not be filled in with something empty.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields of a new record.
	 * @return array<string, array<string, mixed>>
	 */
	public static function make_optional( array $fields ): array {
		return array_map( static fn( array $field ): array => array_diff_key( $field, array( 'default' => true ) ), $fields );
	}

	/**
	 * One of several words.
	 *
	 * @param list<string> $words All of them.
	 * @return array<string, mixed>
	 */
	public static function choice( array $words ): array {
		return array(
			'type'      => 'string',
			'enum'      => $words,
			'maxLength' => 40,
		);
	}

	/**
	 * Yes or no.
	 *
	 * @return array<string, mixed>
	 */
	public static function flag(): array {
		return array(
			'type'    => 'boolean',
			'default' => false,
		);
	}
}
