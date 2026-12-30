<?php
/**
 * Checks the input of an action.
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
 * Uses the schema rules of WordPress. Unknown fields are refused, so nobody
 * can write a column that the action does not offer.
 */
final class InputValidator {

	private const MOST_DEPTH = 8;

	/**
	 * Checks and cleans the input.
	 *
	 * @param array<string, mixed> $input  What was sent.
	 * @param array<string, mixed> $schema JSON Schema of an object.
	 * @return array<string, mixed> With defaults filled in.
	 * @throws ActionException When something is wrong.
	 */
	public function validate( array $input, array $schema ): array {
		if ( $this->is_too_deep( $input ) ) {
			throw ActionException::invalid_input( array( '' => esc_html__( 'The data is nested too deeply.', 'pressylo' ) ) );
		}
		$properties = is_array( $schema['properties'] ?? null ) ? $schema['properties'] : array();
		$required   = is_array( $schema['required'] ?? null ) ? $schema['required'] : array();
		$errors     = array();
		$checked    = array();
		foreach ( array_diff( array_keys( $input ), array_keys( $properties ) ) as $unknown ) {
			$errors[ mb_substr( (string) $unknown, 0, 100 ) ] = esc_html__( 'This field does not exist.', 'pressylo' );
		}
		foreach ( $properties as $name => $field_schema ) {
			if ( ! array_key_exists( $name, $input ) ) {
				if ( array_key_exists( 'default', $field_schema ) ) {
					$checked[ $name ] = $field_schema['default'];
				} elseif ( in_array( $name, $required, true ) ) {
					$errors[ $name ] = esc_html__( 'This field is needed.', 'pressylo' );
				}
				continue;
			}
			$field_schema = self::refuse_unknown_fields( $field_schema );
			$result       = rest_validate_value_from_schema( $input[ $name ], $field_schema, $name );
			$value        = true === $result ? rest_sanitize_value_from_schema( $input[ $name ], $field_schema, $name ) : $result;
			if ( $value instanceof WP_Error ) {
				$wrong                  = FieldError::find( $input[ $name ], $field_schema, (string) $name, $value );
				$errors[ $wrong->path ] = $wrong->message;
			} elseif ( self::has_impossible_day( $value, $field_schema ) ) {
				$errors[ $name ] = esc_html__( 'This day does not exist.', 'pressylo' );
			} else {
				$checked[ $name ] = self::add_defaults( self::clean_text( $value ), $field_schema );
			}
		}
		if ( $errors ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above, one by one.
			throw ActionException::invalid_input( $errors );
		}
		return $checked;
	}

	/**
	 * Whether there is a day like 30 February. WordPress does not check the
	 * format "date", and MySQL would store zeros.
	 *
	 * @param mixed                $value  Checked value.
	 * @param array<string, mixed> $schema Its schema.
	 */
	private static function has_impossible_day( mixed $value, array $schema ): bool {
		if ( is_string( $value ) ) {
			return 'date' === ( $schema['format'] ?? '' ) && ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $found ) || ! checkdate( (int) $found[2], (int) $found[3], (int) $found[1] ) );
		}
		foreach ( is_array( $value ) ? $value : array() as $name => $item ) {
			if ( self::has_impossible_day( $item, $schema['items'] ?? $schema['properties'][ $name ] ?? array() ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Adds "no other fields" to every object inside.
	 *
	 * @param array<string, mixed> $schema Part of a schema.
	 * @return array<string, mixed>
	 */
	private static function refuse_unknown_fields( array $schema ): array {
		if ( isset( $schema['properties'] ) ) {
			$schema += array( 'additionalProperties' => false );
			foreach ( $schema['properties'] as $name => $field_schema ) {
				$schema['properties'][ $name ] = self::refuse_unknown_fields( $field_schema );
			}
		}
		if ( isset( $schema['items'] ) ) {
			$schema['items'] = self::refuse_unknown_fields( $schema['items'] );
		}
		return $schema;
	}

	/**
	 * Fills in what is missing in the entries of lists. A single object stays as
	 * it was sent, because there a missing field can mean "do not change it".
	 *
	 * @param mixed                $value    Checked value.
	 * @param array<string, mixed> $schema   Its schema.
	 * @param bool                 $is_entry Whether it is an entry of a list.
	 */
	private static function add_defaults( mixed $value, array $schema, bool $is_entry = false ): mixed {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		if ( isset( $schema['items'] ) ) {
			return array_map( static fn( mixed $item ): mixed => self::add_defaults( $item, $schema['items'], true ), $value );
		}
		foreach ( $schema['properties'] ?? array() as $name => $field_schema ) {
			if ( array_key_exists( $name, $value ) ) {
				$value[ $name ] = self::add_defaults( $value[ $name ], $field_schema, $is_entry );
			} elseif ( $is_entry && array_key_exists( 'default', $field_schema ) ) {
				$value[ $name ] = $field_schema['default'];
			}
		}
		return $value;
	}

	/**
	 * Removes invalid letters and control signs from all texts. Texts are
	 * escaped where they are shown.
	 *
	 * @param mixed $value Any value.
	 */
	private static function clean_text( mixed $value ): mixed {
		if ( is_array( $value ) ) {
			return array_map( self::clean_text( ... ), $value );
		}
		return is_string( $value ) ? trim( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', wp_check_invalid_utf8( $value ) ) ) : $value;
	}

	/**
	 * Whether lists are nested deeper than any form needs.
	 *
	 * @param array<int|string, mixed> $value A list.
	 * @param int                      $depth Its depth.
	 */
	private function is_too_deep( array $value, int $depth = 1 ): bool {
		foreach ( $value as $item ) {
			if ( is_array( $item ) && ( $depth >= self::MOST_DEPTH || $this->is_too_deep( $item, $depth + 1 ) ) ) {
				return true;
			}
		}
		return false;
	}
}
