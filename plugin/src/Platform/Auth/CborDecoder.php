<?php
/**
 * Reads CBOR, the binary format in which devices describe a passkey.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the part of RFC 8949 that passkeys are allowed to use: whole numbers,
 * bytes, text, lists, maps, true, false and null, all with a stated length.
 * Everything else is refused, because the data comes from a stranger.
 */
final class CborDecoder {

	private const MAXIMUM_DEPTH = 8;

	private const TYPE_UNSIGNED = 0;
	private const TYPE_NEGATIVE = 1;
	private const TYPE_BYTES    = 2;
	private const TYPE_TEXT     = 3;
	private const TYPE_LIST     = 4;
	private const TYPE_MAP      = 5;
	private const TYPE_SIMPLE   = 7;

	/**
	 * Place of the next byte.
	 *
	 * @var int
	 */
	private int $position;

	/**
	 * Starts reading.
	 *
	 * @param string $bytes    Binary data.
	 * @param int    $position Where the value starts.
	 */
	private function __construct( private readonly string $bytes, int $position ) {
		$this->position = $position;
	}

	/**
	 * Reads one value that fills the data completely.
	 *
	 * @param string $bytes Binary data.
	 * @return mixed
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	public static function decode( string $bytes ): mixed {
		list( $value, $end ) = self::decode_at( $bytes, 0 );
		if ( strlen( $bytes ) !== $end ) {
			throw new PasskeyVerificationException( 'CBOR: data after the end.' );
		}
		return $value;
	}

	/**
	 * Reads one value and says where it ends.
	 *
	 * @param string $bytes    Binary data.
	 * @param int    $position Where the value starts.
	 * @return array{0: mixed, 1: int} The value, and the place after it.
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	public static function decode_at( string $bytes, int $position ): array {
		$decoder = new self( $bytes, $position );
		$value   = $decoder->read_value( 0 );
		return array( $value, $decoder->position );
	}

	/**
	 * Reads the next value.
	 *
	 * @param int $depth How many lists and maps are open.
	 * @return mixed
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private function read_value( int $depth ): mixed {
		if ( $depth > self::MAXIMUM_DEPTH ) {
			throw new PasskeyVerificationException( 'CBOR: too many levels.' );
		}
		$first_byte = ord( $this->read_bytes( 1 ) );
		$type       = $first_byte >> 5;
		$argument   = $this->read_argument( $first_byte & 0x1f );

		switch ( $type ) {
			case self::TYPE_UNSIGNED:
				return $argument;
			case self::TYPE_NEGATIVE:
				return -1 - $argument;
			case self::TYPE_BYTES:
				return $this->read_bytes( $argument );
			case self::TYPE_TEXT:
				$text = $this->read_bytes( $argument );
				if ( 1 !== preg_match( '//u', $text ) ) {
					throw new PasskeyVerificationException( 'CBOR: text is not UTF-8.' );
				}
				return $text;
			case self::TYPE_LIST:
				$list = array();
				for ( $index = 0; $index < $argument; $index++ ) {
					$list[] = $this->read_value( $depth + 1 );
				}
				return $list;
			case self::TYPE_MAP:
				return $this->read_map( $argument, $depth );
			case self::TYPE_SIMPLE:
				return match ( $first_byte & 0x1f ) {
					20      => false,
					21      => true,
					22      => null,
					default => throw new PasskeyVerificationException( 'CBOR: this kind of value is not allowed.' ),
				};
			default:
				throw new PasskeyVerificationException( 'CBOR: this kind of value is not allowed.' );
		}
	}

	/**
	 * Reads the number that belongs to the first byte: a value or a length.
	 *
	 * @param int $short_argument Last five bits of the first byte.
	 * @return int
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private function read_argument( int $short_argument ): int {
		if ( $short_argument < 24 ) {
			return $short_argument;
		}
		$byte_count = array(
			24 => 1,
			25 => 2,
			26 => 4,
			27 => 8,
		)[ $short_argument ] ?? null;
		if ( null === $byte_count ) {
			throw new PasskeyVerificationException( 'CBOR: a value without a length is not allowed.' );
		}
		$argument = 0;
		foreach ( str_split( $this->read_bytes( $byte_count ) ) as $byte ) {
			if ( $argument > PHP_INT_MAX >> 8 ) {
				throw new PasskeyVerificationException( 'CBOR: number too large.' );
			}
			$argument = ( $argument << 8 ) | ord( $byte );
		}
		return $argument;
	}

	/**
	 * Reads a map. Keys are numbers or text, and none appears twice.
	 *
	 * @param int $entry_count Number of entries.
	 * @param int $depth       How many lists and maps are open.
	 * @return array<int|string, mixed>
	 * @throws PasskeyVerificationException When it is not valid.
	 */
	private function read_map( int $entry_count, int $depth ): array {
		$map = array();
		for ( $index = 0; $index < $entry_count; $index++ ) {
			$key = $this->read_value( $depth + 1 );
			if ( ! is_int( $key ) && ! is_string( $key ) ) {
				throw new PasskeyVerificationException( 'CBOR: this kind of key is not allowed.' );
			}
			if ( array_key_exists( $key, $map ) ) {
				throw new PasskeyVerificationException( 'CBOR: a key appears twice.' );
			}
			$map[ $key ] = $this->read_value( $depth + 1 );
		}
		return $map;
	}

	/**
	 * Takes the next bytes.
	 *
	 * @param int $length How many.
	 * @return string
	 * @throws PasskeyVerificationException When there are fewer.
	 */
	private function read_bytes( int $length ): string {
		if ( $length > strlen( $this->bytes ) - $this->position ) {
			throw new PasskeyVerificationException( 'CBOR: the data ends too early.' );
		}
		$bytes           = substr( $this->bytes, $this->position, $length );
		$this->position += $length;
		return $bytes;
	}
}
