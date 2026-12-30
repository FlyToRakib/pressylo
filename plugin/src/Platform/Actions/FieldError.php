<?php
/**
 * What is wrong with one field, in words for people.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress names a wrong field like "bylines[0][display_name]" inside the
 * message. Here the path stands apart, so the app can mark the field.
 */
final class FieldError {

	/**
	 * One mistake.
	 *
	 * @param string $path    E.g. "bylines.0.display_name".
	 * @param string $message Escaped, for people.
	 */
	private function __construct(
		public readonly string $path,
		public readonly string $message,
	) {}

	/**
	 * Finds the exact place of a mistake.
	 *
	 * @param mixed                $value  The refused value.
	 * @param array<string, mixed> $schema Its schema.
	 * @param string               $path   Where it is.
	 * @param WP_Error             $error  What WordPress says about all of it.
	 */
	public static function find( mixed $value, array $schema, string $path, WP_Error $error ): self {
		foreach ( is_array( $value ) ? $value : array() as $name => $item ) {
			$inner_path   = "$path." . mb_substr( (string) $name, 0, 100 );
			$inner_schema = $schema['properties'][ $name ] ?? $schema['items'] ?? null;
			if ( null === $inner_schema ) {
				if ( isset( $schema['properties'] ) ) {
					return new self( $inner_path, esc_html__( 'This field does not exist.', 'pressylo' ) );
				}
				continue;
			}
			$result = rest_validate_value_from_schema( $item, $inner_schema, (string) $name );
			if ( $result instanceof WP_Error ) {
				return self::find( $item, $inner_schema, $inner_path, $result );
			}
		}
		foreach ( is_array( $value ) ? $schema['required'] ?? array() : array() as $name ) {
			if ( ! array_key_exists( $name, $value ) ) {
				return new self( "$path.$name", esc_html__( 'This field is needed.', 'pressylo' ) );
			}
		}
		return new self( $path, esc_html( self::describe( (string) $error->get_error_code(), $value, $schema, $error->get_error_message() ) ) );
	}

	/**
	 * The words for a mistake.
	 *
	 * @param string               $code    Code of WordPress.
	 * @param mixed                $value   The refused value.
	 * @param array<string, mixed> $schema  Its schema.
	 * @param string               $message Message of WordPress, for rare mistakes.
	 */
	private static function describe( string $code, mixed $value, array $schema, string $message ): string {
		return match ( $code ) {
			'rest_too_short'       => '' === $value
				? __( 'Please fill in this field.', 'pressylo' )
				/* translators: %d: number of characters. */
				: sprintf( _n( 'Please write at least %d character.', 'Please write at least %d characters.', (int) $schema['minLength'], 'pressylo' ), (int) $schema['minLength'] ),
			/* translators: %d: number of characters. */
			'rest_too_long'        => sprintf( _n( 'This is too long. At most %d character is allowed.', 'This is too long. At most %d characters are allowed.', (int) $schema['maxLength'], 'pressylo' ), (int) $schema['maxLength'] ),
			/* translators: %d: number of entries. */
			'rest_too_many_items'  => sprintf( _n( 'At most %d entry is allowed.', 'At most %d entries are allowed.', (int) $schema['maxItems'], 'pressylo' ), (int) $schema['maxItems'] ),
			'rest_too_few_items'   => __( 'Please choose something.', 'pressylo' ),
			'rest_duplicate_items' => __( 'Something is in the list twice.', 'pressylo' ),
			'rest_invalid_email'   => __( 'This is not an email address.', 'pressylo' ),
			'rest_invalid_date'    => __( 'This day does not exist.', 'pressylo' ),
			'rest_not_in_enum'     => __( 'Please choose one of the given values.', 'pressylo' ),
			'rest_out_of_bounds'   => self::describe_bounds( $schema ),
			'rest_invalid_pattern' => __( 'This is not written in the right form.', 'pressylo' ),
			'rest_invalid_type'    => __( 'This value does not fit here.', 'pressylo' ),
			default                => $message,
		};
	}

	/**
	 * Which numbers are allowed.
	 *
	 * @param array<string, mixed> $schema Schema of a number.
	 */
	private static function describe_bounds( array $schema ): string {
		if ( ! isset( $schema['maximum'] ) ) {
			/* translators: %s: a number. */
			return sprintf( __( 'The smallest allowed number is %s.', 'pressylo' ), number_format_i18n( $schema['minimum'] ?? 0 ) );
		}
		if ( ! isset( $schema['minimum'] ) ) {
			/* translators: %s: a number. */
			return sprintf( __( 'The largest allowed number is %s.', 'pressylo' ), number_format_i18n( $schema['maximum'] ) );
		}
		/* translators: 1: smallest number, 2: largest number. */
		return sprintf( __( 'Please write a number from %1$s to %2$s.', 'pressylo' ), number_format_i18n( $schema['minimum'] ), number_format_i18n( $schema['maximum'] ) );
	}
}
