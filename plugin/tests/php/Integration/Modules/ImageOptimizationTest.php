<?php
/**
 * Tests of image optimization.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\ImageOptimization\ImageConverter;
use Pressylo\Modules\ImageOptimization\ImageSettings;
use Pressylo\Modules\ImageOptimization\ImageWork;
use Pressylo\Modules\MediaLibrary\MediaFiles;
use Pressylo\Modules\MediaLibrary\WebsitePictures;
use Pressylo\Platform\Settings\SettingsRepository;

/**
 * Light files for new and older images.
 */
final class ImageOptimizationTest extends NewsroomTestCase {

	protected function setUp(): void {
		parent::setUp();
		if ( ! ImageConverter::can_write() ) {
			self::markTestSkipped( 'This server cannot write WebP.' );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		// The work goes through the whole library, also through what other tests have left.
		foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound -- Short.
			wp_delete_attachment( $id, true );
		}
		$this->sign_in();
	}

	/**
	 * Changes settings of the module.
	 *
	 * @param array<string, mixed> $values New values.
	 */
	private function set( array $values ): void {
		self::get( SettingsRepository::class )->update( ImageSettings::SECTION, $values );
	}

	/**
	 * Makes a photo with many details.
	 *
	 * @param string $name Its name, if another one must be the same.
	 */
	private function add_photo( string $name = '' ): int {
		$image = imagecreatetruecolor( 1600, 900 );
		self::assertNotFalse( $image );
		for ( $line = 0; $line < 900; $line += 6 ) {
			imageline( $image, 0, $line, 1599, 899 - $line, $line * 7919 % 0xffffff );
		}
		$file = wp_upload_bits( ( '' === $name ? 'river-' . bin2hex( random_bytes( 4 ) ) : $name ) . '.jpg', null, '' );
		imagejpeg( $image, $file['file'], 92 );
		return $this->add_file( $file['file'], 'image/jpeg' );
	}

	/**
	 * Adds a file to the library.
	 *
	 * @param string $path Where it is.
	 * @param string $type Its type.
	 */
	private function add_file( string $path, string $type ): int {
		$id = wp_insert_attachment(
			array(
				'post_title'     => 'River',
				'post_mime_type' => $type,
			),
			$path
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $path ) );
		return $id;
	}

	/**
	 * Path of each file of a photo.
	 *
	 * @param int $id The photo.
	 * @return array<string, string>
	 */
	private static function list_files( int $id ): array {
		$folder = dirname( (string) get_attached_file( $id ) );
		return array_map( static fn( array $size ): string => "{$folder}/{$size['file']}", wp_get_attachment_metadata( $id )['sizes'] );
	}

	public function test_a_photo_gets_light_files_for_the_website(): void {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$image = imagecreatetruecolor( 1600, 900 );
		self::assertNotFalse( $image );
		$file = wp_upload_bits( 'river-' . bin2hex( random_bytes( 4 ) ) . '.jpg', null, '' );
		imagejpeg( $image, $file['file'] );
		$id = wp_insert_attachment(
			array(
				'post_title'     => 'River',
				'post_mime_type' => 'image/jpeg',
			),
			$file['file']
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
		self::assertSame( $file['file'], get_attached_file( $id ), 'The photo itself stays.' );
		$sizes = wp_get_attachment_metadata( $id )['sizes'];
		foreach ( array(
			'large'               => 'image/webp',
			'thumbnail'           => 'image/webp',
			'medium'              => 'image/jpeg',
			'pressylo-wide'       => 'image/jpeg',
			WebsitePictures::POST => 'image/jpeg',
		) as $name => $type ) {
			self::assertSame( $type, $sizes[ $name ]['mime-type'], $name );
			self::assertSame( $type, wp_get_image_mime( dirname( $file['file'] ) . "/{$sizes[ $name ]['file']}" ), $name );
		}
		self::assertSame( WebsitePictures::POST, WebsitePictures::find_post_size( $id ) );
		$sources = (string) wp_get_attachment_image_srcset( $id, 'large' );
		self::assertStringContainsString( $sizes['large']['file'], $sources );
		self::assertStringNotContainsString( $sizes[ WebsitePictures::POST ]['file'], $sources );
		$folder = dirname( $file['file'] );
		self::assertSame( pathinfo( $file['file'], PATHINFO_FILENAME ) . '-1.webp', wp_unique_filename( $folder, pathinfo( $file['file'], PATHINFO_FILENAME ) . '.webp' ) );
	}

	public function test_a_png_gets_light_files_until_it_is_a_logo(): void {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$image = imagecreatetruecolor( 1400, 800 );
		self::assertNotFalse( $image );
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		imagefill( $image, 0, 0, (int) imagecolorallocatealpha( $image, 0, 0, 0, 127 ) );
		$file = wp_upload_bits( 'sign-' . bin2hex( random_bytes( 4 ) ) . '.png', null, '' );
		imagepng( $image, $file['file'] );
		$before = md5_file( $file['file'] );
		$id     = wp_insert_attachment(
			array(
				'post_title'     => 'Sign',
				'post_mime_type' => 'image/png',
			),
			$file['file']
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
		$folder = dirname( $file['file'] );
		$types  = static fn(): array => array_map( static fn( array $size ): string => (string) wp_get_image_mime( "{$folder}/{$size['file']}" ), wp_get_attachment_metadata( $id )['sizes'] );
		$found  = $types();
		self::assertSame( array( 'image/webp', 'image/png', 'image/png' ), array( $found['large'], $found['medium'], $found[ WebsitePictures::POST ] ) );
		$light = "{$folder}/" . wp_get_attachment_metadata( $id )['sizes']['large']['file'];
		$clear = imagecreatefromwebp( $light );
		self::assertNotFalse( $clear );
		self::assertSame( 127, imagecolorsforindex( $clear, (int) imagecolorat( $clear, 5, 5 ) )['alpha'], 'What was clear stays clear.' );
		self::assertStringNotContainsString( wp_basename( $file['file'] ), (string) wp_get_attachment_image_srcset( $id, 'full' ) );

		$old = (int) get_theme_mod( 'custom_logo' );
		set_theme_mod( 'custom_logo', $id );
		self::assertSame( array( 'image/png' ), array_values( array_unique( $types() ) ) );
		self::assertSame( array_keys( $found ), array_keys( array_intersect_key( $found, $types() ) ) );
		self::assertFileExists( $light, 'An article may show it.' );
		self::assertSame( $before, md5_file( $file['file'] ) );
		$old ? set_theme_mod( 'custom_logo', $old ) : remove_theme_mod( 'custom_logo' );
		wp_delete_attachment( $id, true );
		self::assertFileDoesNotExist( $light );
	}

	public function test_the_owner_decides_about_quality_and_new_images(): void {
		$bytes = array();
		foreach ( array( 'smaller', 'balanced', 'best' ) as $quality ) {
			$this->set( array( 'quality' => $quality ) );
			$bytes[] = filesize( self::list_files( $this->add_photo() )['large'] );
		}
		self::assertTrue( $bytes[0] < $bytes[1] && $bytes[1] < $bytes[2] );
		self::assertTrue( apply_filters( 'pressylo_newsroom_start', array() )['shrinks_photos'] );

		$this->set(
			array(
				'is_on_upload'     => false,
				'is_shrunk_before' => false,
			)
		);
		self::assertSame( 'image/jpeg', wp_get_image_mime( self::list_files( $this->add_photo() )['large'] ) );
		self::assertFalse( apply_filters( 'pressylo_newsroom_start', array() )['shrinks_photos'] );
	}

	public function test_an_older_image_gets_light_files_and_old_articles_use_them(): void {
		$this->set( array( 'is_on_upload' => false ) );
		$id     = $this->add_photo();
		$files  = self::list_files( $id );
		$main   = (string) get_attached_file( $id );
		$before = array_map( md5_file( ... ), $files + array( 'main' => $main ) );
		$url    = (string) wp_get_attachment_image_url( $id, 'large' );

		$work = $this->run_action( 'image_optimization.get_image_work' );
		self::assertSame( array( 'new', 1 ), array( $work['state'], $work['total_count'] ) );
		self::assertSame( 'running', $this->run_action( 'image_optimization.start_image_work' )['state'] );
		$this->run_jobs();
		$work = $this->run_action( 'image_optimization.get_image_work' );
		self::assertSame( array( 'finished', 1, 1, 0 ), array( $work['state'], $work['checked_count'], $work['optimized_count'], $work['skipped_count'] ) );

		$now = self::list_files( $id );
		self::assertSame( array( 'image/webp', 'image/jpeg' ), array( wp_get_image_mime( $now['large'] ), wp_get_image_mime( $now[ WebsitePictures::POST ] ) ) );
		self::assertSame( $before, array_map( md5_file( ... ), $files + array( 'main' => $main ) ), 'Nothing that was there has changed.' );

		// "Replace a file" finds the old address in a text and names the new file of the same size.
		$other = MediaFiles::read( $this->add_photo() );
		$paths = MediaFiles::read( $id )->map_to( $other );
		$old   = array_values( array_filter( array_keys( $paths ), static fn( string $path ): bool => str_ends_with( $files['large'], $path ) ) );
		self::assertCount( 1, $old );
		self::assertStringContainsString( '-1024x576.', $paths[ $old[0] ] );

		// An article from before, without width and height, as the editor writes it.
		$html = wp_filter_content_tags( "<img src=\"{$url}\" alt=\"\" class=\"wp-image-{$id}\"/>", 'the_content' );
		self::assertStringContainsString( 'width="1024"', $html );
		self::assertMatchesRegularExpression( '/srcset="[^"]*' . preg_quote( wp_basename( $now['large'] ), '/' ) . ' 1024w/', $html );
		self::assertSame( 1, substr_count( $html, wp_basename( $files['large'] ) ), 'Only as the address for very old browsers.' );

		$this->run_action( 'image_optimization.start_image_work' );
		$this->run_jobs();
		$work = $this->run_action( 'image_optimization.get_image_work' );
		self::assertSame( array( 2, 1 ), array( $work['checked_count'], $work['optimized_count'] ), 'The first one is ready already.' );

		wp_delete_attachment( $id, true );
		foreach ( array( ...$files, ...$now, $main ) as $file ) {
			self::assertFileDoesNotExist( $file );
		}
	}

	public function test_what_cannot_be_optimized_stays_as_it_was(): void {
		$this->set( array( 'is_on_upload' => false ) );
		$logo   = $this->add_photo();
		$broken = $this->add_photo();
		file_put_contents( (string) get_attached_file( $broken ), str_repeat( 'No photo. ', 50 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- A test.
		$name = 'twin-' . bin2hex( random_bytes( 4 ) );
		$twin = $this->add_photo( $name );
		$file = dirname( (string) get_attached_file( $twin ) ) . "/{$name}.png";
		copy( (string) get_attached_file( $twin ), $file );
		$good   = $this->add_photo();
		$before = array_map( wp_get_attachment_metadata( ... ), array( $logo, $broken, $twin ) );
		$old    = get_option( 'site_icon' );
		update_option( 'site_icon', $logo );

		$this->run_action( 'image_optimization.start_image_work' );
		$this->run_jobs();
		$work = $this->run_action( 'image_optimization.get_image_work' );
		self::assertSame( array( 'finished', 4, 1, 2 ), array( $work['state'], $work['checked_count'], $work['optimized_count'], $work['skipped_count'] ) );
		self::assertSame( $before, array_map( wp_get_attachment_metadata( ... ), array( $logo, $broken, $twin ) ) );
		self::assertSame( 'image/webp', wp_get_image_mime( self::list_files( $good )['large'] ) );
		update_option( 'site_icon', $old );
		wp_delete_file( $file );
	}

	public function test_a_pause_stops_it_and_it_goes_on_later(): void {
		$this->set( array( 'is_on_upload' => false ) );
		$first  = $this->add_photo();
		$second = $this->add_photo();
		$this->run_action( 'image_optimization.start_image_work' );
		self::assertSame( 'paused', $this->run_action( 'image_optimization.pause_image_work' )['state'] );
		$this->run_jobs();
		self::assertSame( 0, $this->run_action( 'image_optimization.get_image_work' )['checked_count'] );

		// The server was stopped two times by the newest image.
		$work = self::get( ImageWork::class );
		$work->add_try();
		$work->add_try();
		self::assertSame( 'running', $this->run_action( 'image_optimization.start_image_work' )['state'] );
		$this->run_jobs();
		self::assertSame( array( 2, 1, 1 ), array_values( array_intersect_key( $work->describe(), array_flip( array( 'checked_count', 'optimized_count', 'skipped_count' ) ) ) ) );
		self::assertSame( array( 'image/jpeg', 'image/webp' ), array( wp_get_image_mime( self::list_files( $second )['large'] ), wp_get_image_mime( self::list_files( $first )['large'] ) ) );
	}

	public function test_only_who_may_change_settings_starts_it(): void {
		$this->open_session( $this->editor );
		foreach ( array( 'get', 'start', 'pause' ) as $verb ) {
			self::assertSame( 403, $this->run_refused( "image_optimization.{$verb}_image_work" )->http_status );
		}
	}
}
