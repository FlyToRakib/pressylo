<?php
/**
 * Tests of the removal of places.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Unit\Modules;

use PHPUnit\Framework\TestCase;
use Pressylo\Modules\MediaLibrary\LocationRemover;

/**
 * A photo must never lead to a source.
 */
final class LocationRemoverTest extends TestCase {

	/**
	 * Latitude 23 degrees, 48 minutes, 37 seconds.
	 */
	private const LATITUDE = array( 23, 1, 48, 1, 37, 1 );

	/**
	 * Data of a photo: a camera name, and a table with the place.
	 */
	private static function create_photo_data( bool $is_little ): string {
		list( $short, $long ) = $is_little ? array( 'v', 'V' ) : array( 'n', 'N' );
		$entry                = static fn( int $tag, int $type, int $count, string $value ): string => pack( "{$short}2{$long}", $tag, $type, $count ) . $value;
		// Head 8, two entries and the end of the table 30, camera 8.
		$camera = pack( $long, 38 );
		$place  = pack( $long, 46 );
		return ( $is_little ? "II\x2A\x00" : "MM\x00\x2A" ) . pack( $long, 8 )
			. pack( $short, 2 ) . $entry( 0x010F, 2, 8, $camera ) . $entry( 0x8825, 4, 1, $place ) . pack( $long, 0 )
			. "Camera1\0"
			. pack( $short, 2 ) . $entry( 1, 2, 2, "N\0\0\0" ) . $entry( 2, 5, 3, pack( $long, 76 ) ) . pack( $long, 0 )
			. pack( "{$long}6", ...self::LATITUDE );
	}

	private static function clean( string $content, string $type ): string {
		$path = (string) tempnam( sys_get_temp_dir(), 'place' );
		file_put_contents( $path, $content );
		self::assertTrue( ( new LocationRemover() )->clean( $path, $type ) );
		$after = (string) file_get_contents( $path );
		unlink( $path );
		return $after;
	}

	public function test_a_photo_loses_only_the_place(): void {
		foreach ( array( true, false ) as $is_little ) {
			$latitude = pack( $is_little ? 'V6' : 'N6', ...self::LATITUDE );
			$photo    = "\xFF\xD8\xFF\xE1\x00\x70Exif\0\0" . self::create_photo_data( $is_little ) . "\xFF\xDAimage";
			self::assertStringContainsString( $latitude, $photo );
			$after = self::clean( $photo, 'image/jpeg' );
			self::assertStringNotContainsString( $latitude, $after );
			self::assertStringContainsString( 'Camera1', $after );
			self::assertStringEndsWith( "\xFF\xDAimage", $after );
			self::assertSame( strlen( $photo ), strlen( $after ) );
		}
	}

	public function test_the_place_in_the_text_goes_too(): void {
		$text  = '<rdf:Description exif:GPSLatitude="23,48.6N" dc:creator="Rina"><exif:GPSLongitude>90,24.7E</exif:GPSLongitude></rdf:Description>';
		$after = self::clean( "\xFF\xD8{$text}", 'image/jpeg' );
		self::assertStringNotContainsString( '23,48', $after );
		self::assertStringNotContainsString( '90,24', $after );
		self::assertStringContainsString( 'dc:creator="Rina"', $after );
		self::assertSame( strlen( $text ) + 2, strlen( $after ) );
	}

	public function test_a_png_loses_the_parts_with_camera_data(): void {
		$part  = static fn( string $name, string $data ): string => pack( 'N', strlen( $data ) ) . $name . $data . pack( 'N', crc32( $name . $data ) );
		$head  = "\x89PNG\r\n\x1A\n" . $part( 'IHDR', str_repeat( "\0", 13 ) );
		$image = $part( 'IDAT', 'image' ) . $part( 'IEND', '' );
		self::assertSame( $head . $image, self::clean( $head . $part( 'eXIf', self::create_photo_data( false ) ) . $part( 'iTXt', "XML:com.adobe.xmp\0place" ) . $image, 'image/png' ) );
	}

	public function test_a_video_loses_the_place(): void {
		$part  = static fn( string $name, string $data ): string => pack( 'N', 8 + strlen( $data ) ) . $name . $data;
		$video = $part( 'ftyp', 'qt  ' ) . $part( 'mdat', '+23.8103+090.4125/' ) . $part( 'moov', $part( "\xA9xyz", "\x00\x12\x15\xC7+23.8103+090.4125+012.3/" ) . $part( 'name', 'Demo' ) );
		$after = self::clean( $video, 'video/quicktime' );
		self::assertStringContainsString( '+00.0000+000.0000+000.0/', $after );
		self::assertStringContainsString( 'Demo', $after );
		// Pictures and sound are never touched, even when they look like a place.
		self::assertStringContainsString( 'mdat+23.8103+090.4125/', $after );
	}

	public function test_a_broken_file_does_no_harm(): void {
		$broken = "\xFF\xD8Exif\0\0II\x2A\x00\xFF\xFF\xFF\x7F";
		self::assertSame( $broken, self::clean( $broken, 'image/jpeg' ) );
		self::assertSame( 'short', self::clean( 'short', 'video/mp4' ) );
	}
}
