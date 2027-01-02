<?php
/**
 * Removes the place from photos and videos.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A photo from a phone tells where it was taken. That can lead to a source, so
 * the place is overwritten in the file before anybody can download it. Picture
 * and sound stay exactly as they are, and so do camera, date and copyright.
 */
final class LocationRemover {

	/**
	 * The table with the place, in the first table of the photo's data.
	 */
	private const GPS_TABLE = 0x8825;

	/**
	 * Bytes of one value, by its type.
	 */
	private const VALUE_SIZES = array( 1, 1, 1, 2, 4, 8, 1, 1, 2, 4, 8, 4, 8 );

	/**
	 * The part of a video that describes it is never larger.
	 */
	private const MOST_BYTES = 134217728;

	/**
	 * Real files stay far below these. A file that somebody made to keep the server busy does not.
	 */
	private const MOST_PLACES  = 32;
	private const MOST_ENTRIES = 512;
	private const MOST_LENGTH  = 4096;
	private const MOST_PARTS   = 100000;

	/**
	 * Cleans a file.
	 *
	 * @param string $path Where it is.
	 * @param string $type Its type, e.g. "image/jpeg".
	 * @return bool False when it could not be read or written.
	 */
	public function clean( string $path, string $type ): bool {
		if ( 'image/png' === $type ) {
			return $this->change_file( $path, self::clean_png( ... ) );
		}
		if ( str_starts_with( $type, 'image/' ) ) {
			return $this->change_file( $path, self::clean_picture( ... ) );
		}
		if ( in_array( $type, array( 'video/mp4', 'video/quicktime', 'video/3gpp', 'video/3gpp2', 'video/x-m4v', 'audio/mpeg4', 'audio/mp4', 'audio/x-m4a' ), true ) ) {
			return $this->clean_video( $path );
		}
		return true;
	}

	/**
	 * Changes the content of a whole file.
	 *
	 * @param string                   $path   Where it is.
	 * @param callable(string): string $change Returns the new content.
	 */
	private function change_file( string $path, callable $change ): bool {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- A local file that was just uploaded.
		$before = file_get_contents( $path );
		if ( false === $before ) {
			return false;
		}
		$after = $change( $before );
		return $before === $after || false !== file_put_contents( $path, $after );
		// phpcs:enable
	}

	/**
	 * JPEG, WebP, AVIF and HEIC keep these data uncompressed, so they can be
	 * overwritten where they are.
	 *
	 * @param string $data Content of the file.
	 */
	private static function clean_picture( string $data ): string {
		preg_match_all( '/(?:Exif\x00\x00|EXIF.{4}|\x00{4})(?=II\x2A\x00|MM\x00\x2A)/s', $data, $found, PREG_OFFSET_CAPTURE );
		foreach ( array_slice( $found[0], 0, self::MOST_PLACES ) as list( $sign, $offset ) ) {
			self::clean_photo_data( $data, $offset + strlen( $sign ) );
		}
		return self::clean_text_data( $data );
	}

	/**
	 * PNG has a checksum for each part, so parts with such data are left out.
	 *
	 * @param string $data Content of the file.
	 */
	private static function clean_png( string $data ): string {
		$clean  = substr( $data, 0, 8 );
		$offset = 8;
		$length = strlen( $data );
		while ( $offset + 12 <= $length ) {
			$size = 12 + self::read_number( $data, $offset, 4, false );
			$name = substr( $data, $offset + 4, 4 );
			$part = substr( $data, $offset, $size );
			if ( 'eXIf' !== $name && ! ( in_array( $name, array( 'iTXt', 'zTXt', 'tEXt' ), true ) && ( str_starts_with( substr( $part, 8 ), 'XML:com.adobe.xmp' ) || str_starts_with( substr( $part, 8 ), 'Raw profile type' ) ) ) ) {
				$clean .= $part;
			}
			$offset += $size;
		}
		return $clean;
	}

	/**
	 * Overwrites the values of the place in the data of a photo.
	 *
	 * @param string $data Content of the file.
	 * @param int    $base Where these data begin. All places inside count from here.
	 */
	private static function clean_photo_data( string &$data, int $base ): void {
		$is_little = 'I' === $data[ $base ];
		$table     = self::read_number( $data, $base + 4, 4, $is_little );
		// The photo and its small preview have one table each.
		for ( $count = 0; $count < 5 && $table > 0; $count++ ) {
			$entries = self::read_number( $data, $base + $table, 2, $is_little );
			$most    = min( $entries, self::MOST_ENTRIES );
			for ( $entry = 0; $entry < $most; $entry++ ) {
				$place = $base + $table + 2 + $entry * 12;
				if ( self::GPS_TABLE === self::read_number( $data, $place, 2, $is_little ) ) {
					self::clean_place( $data, $base, self::read_number( $data, $place + 8, 4, $is_little ), $is_little );
					// A photo has one place.
					break;
				}
			}
			$table = self::read_number( $data, $base + $table + 2 + $entries * 12, 4, $is_little );
		}
	}

	/**
	 * Overwrites every value of the table with the place.
	 *
	 * @param string $data      Content of the file.
	 * @param int    $base      Where the data of the photo begin.
	 * @param int    $table     Where the table begins, from there.
	 * @param bool   $is_little Order of the bytes in numbers.
	 */
	private static function clean_place( string &$data, int $base, int $table, bool $is_little ): void {
		$entries = min( 64, self::read_number( $data, $base + $table, 2, $is_little ) );
		for ( $entry = 0; $entry < $entries; $entry++ ) {
			$place = $base + $table + 2 + $entry * 12;
			$size  = ( self::VALUE_SIZES[ self::read_number( $data, $place + 2, 2, $is_little ) ] ?? 1 ) * self::read_number( $data, $place + 4, 4, $is_little );
			if ( $size <= 4 ) {
				self::overwrite( $data, $place + 8, 4 );
			} else {
				self::overwrite( $data, $base + self::read_number( $data, $place + 8, 4, $is_little ), $size );
			}
		}
	}

	/**
	 * Editing programs write the place once more as text.
	 *
	 * @param string $data Content of the file.
	 */
	private static function clean_text_data( string $data ): string {
		if ( ! str_contains( $data, 'exif:GPS' ) ) {
			return $data;
		}
		$blank = static fn( array $found ): string => $found[1] . str_repeat( ' ', strlen( $found[3] ) ) . $found[4];
		$data  = preg_replace_callback( '/(exif:GPS\w{1,40}\s{0,9}=\s{0,9}(["\']))([^"\']{0,200})(\2)/', $blank, $data ) ?? $data;
		return preg_replace_callback( '/(<exif:GPS(\w{1,40})[^>]{0,200}>)([^<]{0,200})(<\/exif:GPS\2>)/', $blank, $data ) ?? $data;
	}

	/**
	 * A video has a part "moov" that describes it. Only this is read.
	 *
	 * @param string $path Where it is.
	 */
	private function clean_video( string $path ): bool {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- A local file that is too large for the memory.
		$file = fopen( $path, 'r+b' );
		if ( ! $file ) {
			return false;
		}
		$end    = (int) ( fstat( $file )['size'] ?? 0 );
		$offset = 0;
		$is_ok  = true;
		$parts  = 0;
		while ( $offset + 8 <= $end && 0 === fseek( $file, $offset ) ) {
			$head = (string) fread( $file, 16 );
			$size = self::read_number( $head, 0, 4, false );
			if ( 1 === $size ) {
				$size = self::read_number( $head, 8, 8, false );
			}
			$size = 0 === $size ? $end - $offset : $size;
			if ( $size < 8 ) {
				break;
			}
			if ( 'moov' === substr( $head, 4, 4 ) || 'meta' === substr( $head, 4, 4 ) ) {
				$is_ok = $size <= self::MOST_BYTES && $this->clean_video_part( $file, $offset, $size );
			}
			$is_ok = $is_ok && ++$parts < self::MOST_PARTS;
			if ( ! $is_ok ) {
				break;
			}
			$offset += $size;
		}
		fclose( $file );
		// phpcs:enable
		return $is_ok;
	}

	/**
	 * Overwrites places such as "+23.8103+090.4125/" with zeros.
	 *
	 * @param resource    $file   The open video.
	 * @param int         $offset Where the part begins.
	 * @param int<1, max> $size   How long it is.
	 */
	private function clean_video_part( $file, int $offset, int $size ): bool {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- See above.
		fseek( $file, $offset );
		$before = (string) stream_get_contents( $file, $size );
		$after  = (string) preg_replace_callback( '/[+-]\d{2,6}(?:\.\d+)?[+-]\d{3,7}(?:\.\d+)?(?:[+-]\d+(?:\.\d+)?)?\//', static fn( array $found ): string => (string) preg_replace( '/\d/', '0', $found[0] ), $before );
		$after  = (string) preg_replace( '/loci(?=\x00{4})/', 'free', $after );
		if ( $before === $after ) {
			return true;
		}
		fseek( $file, $offset );
		return strlen( $after ) === strlen( $before ) && strlen( $after ) === fwrite( $file, $after );
		// phpcs:enable
	}

	/**
	 * Reads a number. 0 when the file ends before.
	 *
	 * @param string $data      Content.
	 * @param int    $offset    Where it is.
	 * @param int    $size      Its bytes: 2, 4 or 8.
	 * @param bool   $is_little Order of the bytes.
	 */
	private static function read_number( string $data, int $offset, int $size, bool $is_little ): int {
		if ( $offset < 0 || $offset + $size > strlen( $data ) ) {
			return 0;
		}
		$format = array(
			2 => array( 'n', 'v' ),
			4 => array( 'N', 'V' ),
			8 => array( 'J', 'P' ),
		)[ $size ][ (int) $is_little ];
		return (int) ( unpack( $format, $data, $offset )[1] ?? 0 );
	}

	/**
	 * Writes zeros, never behind the end of the file. A value of a place is short.
	 *
	 * @param string $data   Content.
	 * @param int    $offset Where.
	 * @param int    $size   How many.
	 */
	private static function overwrite( string &$data, int $offset, int $size ): void {
		$last = min( strlen( $data ), $offset + min( self::MOST_LENGTH, $size ) );
		for ( $place = max( 0, $offset ); $place < $last; $place++ ) {
			$data[ $place ] = "\0";
		}
	}
}
