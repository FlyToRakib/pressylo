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
	 * Money in the smallest unit. More than this is a typing mistake.
	 */
	public const MOST_MONEY = 1000000000000;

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
	 * A page of a list.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields of a row.
	 * @return array<string, mixed>
	 */
	public static function describe_page( array $fields ): array {
		return ListPage::get_schema( self::describe( $fields ) );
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
	 * An amount.
	 *
	 * @param int $least The smallest one.
	 * @return array<string, mixed>
	 */
	public static function money( int $least = 1 ): array {
		return array(
			'type'    => 'integer',
			'minimum' => $least,
			'maximum' => self::MOST_MONEY,
		);
	}

	/**
	 * A percentage in hundredths, so 1250 is 12.5 %.
	 *
	 * @return array<string, mixed>
	 */
	public static function percentage(): array {
		return array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 10000,
		);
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
	 * A month.
	 *
	 * @return array<string, mixed>
	 */
	public static function month(): array {
		return array(
			'type'      => 'string',
			'pattern'   => '^\\d{4}-(0[1-9]|1[0-2])$',
			'maxLength' => 7,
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

	/**
	 * Fields of an answer that are all of one type.
	 *
	 * @param list<string>        $names Fields.
	 * @param string|list<string> $type Their type.
	 * @return array<string, array<string, mixed>>
	 */
	public static function answer( array $names, string|array $type ): array {
		return array_fill_keys( $names, array( 'type' => $type ) );
	}
}
