<?php
/**
 * Reads the answer of an outside API.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The owner tells once where each field lies.
 */
final class JsonReader {

	private const MOST_ITEMS = 100;

	/**
	 * Entries of an answer.
	 *
	 * @param string               $text  Answer of the server.
	 * @param array<string, mixed> $rules Rules of the source: "list_path" and "paths".
	 * @return list<array<string, mixed>> Fields of ImportFields.
	 * @throws OutsideRequestException When there is no list.
	 */
	public static function read( string $text, array $rules ): array {
		$list = self::find( json_decode( $text, true, 32 ), (string) ( $rules['list_path'] ?? '' ) );
		if ( ! is_array( $list ) || ! array_is_list( $list ) ) {
			throw new OutsideRequestException( esc_html__( 'There is no list of articles in the answer. Please check where the list lies.', 'pressylo' ) );
		}
		$entries = array();
		foreach ( array_slice( $list, 0, self::MOST_ITEMS ) as $entry ) {
			$entries[] = self::read_entry( $entry, $rules['paths'] ?? array() );
		}
		return array_values( array_filter( $entries, static fn( array $entry ): bool => isset( $entry['external_id'] ) ) );
	}

	/**
	 * One entry.
	 *
	 * @param mixed                 $entry Any data.
	 * @param array<string, string> $paths Where each field lies.
	 * @return array<string, mixed>
	 */
	private static function read_entry( mixed $entry, array $paths ): array {
		$data = array();
		foreach ( ImportFields::MAPPED as $field ) {
			$path  = $paths[ $field ] ?? '';
			$value = self::find( $entry, '' === $path ? $field : $path );
			if ( 'topics' === $field ) {
				$words = array_filter( is_array( $value ) ? $value : explode( ',', is_string( $value ) ? $value : '' ), is_string( ... ) );
				$words = array_values( array_filter( array_map( static fn( string $word ): string => mb_substr( trim( $word ), 0, 100 ), $words ) ) );
				$data += $words ? array( 'topics' => array_slice( $words, 0, 20 ) ) : array();
			} elseif ( 'published_at' === $field ) {
				$time  = is_int( $value ) ? $value : strtotime( is_string( $value ) ? $value : '' );
				$data += $time ? array( 'published_at' => gmdate( DATE_ATOM, $time ) ) : array();
			} elseif ( is_string( $value ) || is_int( $value ) ) {
				$most  = ImportFields::get()[ $field ]['maxLength'] ?? 100;
				$data += '' === trim( (string) $value ) ? array() : array( $field => mb_substr( trim( (string) $value ), 0, $most ) );
			}
		}
		return $data;
	}

	/**
	 * A value inside of data.
	 *
	 * @param mixed  $data Any data.
	 * @param string $path E.g. "data.items" or "images.0.url". Empty for all.
	 */
	private static function find( mixed $data, string $path ): mixed {
		foreach ( '' === $path ? array() : explode( '.', $path ) as $name ) {
			$data = is_array( $data ) ? ( $data[ $name ] ?? null ) : null;
		}
		return $data;
	}
}
