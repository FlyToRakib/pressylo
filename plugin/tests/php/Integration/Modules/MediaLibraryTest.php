<?php
/**
 * Tests of the media library.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\MediaLibrary\MediaUseRepository;
use Pressylo\Modules\MediaLibrary\WebsitePictures;
use Pressylo\Tests\Integration\IntegrationTestCase;

/**
 * The archive is for everybody, changes are only for those who may.
 */
final class MediaLibraryTest extends IntegrationTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->sign_in();
	}

	private function list_ids( array $filter ): array {
		return array_column( $this->run_action( 'media_library.list_media', array( 'filter' => $filter ) )['items'], 'id' );
	}

	public function test_a_picture_is_found_by_its_credit(): void {
		$first  = self::create_picture( 'Boats' );
		$second = self::create_picture( 'Bridge' );
		$name   = 'Agency' . bin2hex( random_bytes( 4 ) );
		$items  = $this->run_action(
			'media_library.update_media',
			array(
				'attachment_ids'  => array( $first ),
				'credit'          => $name,
				'alt_text'        => 'Two boats on a river',
				'licence'         => 'agency',
				'licence_ends_on' => '2030-01-31',
				'collections'     => array( 'Floods & rivers' ),
			)
		)['items'];
		self::assertSame( array( $name, 'Two boats on a river', '2030-01-31', 60 ), array( $items[0]['credit'], $items[0]['alt_text'], $items[0]['licence_ends_on'], $items[0]['width'] ) );
		self::assertSame( array( $first ), $this->list_ids( array( 'search' => substr( $name, 0, 10 ) ) ) );
		self::assertSame( array( $second ), $this->list_ids( array( 'has_credit' => false ) ) );
		$collection = array_column( $this->run_action( 'media_library.list_media_collections' )['items'], 'id', 'name' )['Floods & rivers'];
		self::assertSame( array( $first ), $this->list_ids( array( 'collection_id' => $collection ) ) );
	}

	public function test_a_part_becomes_a_new_picture(): void {
		$id   = self::create_picture( 'Boats' );
		$part = $this->run_action(
			'media_library.crop_media',
			array(
				'attachment_id' => $id,
				'x'             => 10,
				'y'             => 5,
				'width'         => 30,
				'height'        => 20,
			)
		);
		self::assertSame( array( 30, 20, 'Boats' ), array( $part['width'], $part['height'], $part['title'] ) );
		self::assertNotSame( $id, $part['id'] );
		$error = $this->run_refused(
			'media_library.crop_media',
			array(
				'attachment_id' => $id,
				'x'             => 50,
				'y'             => 5,
				'width'         => 30,
				'height'        => 20,
			)
		);
		self::assertSame( 'invalid_input', $error->error_code );
	}

	public function test_a_new_file_appears_in_all_articles(): void {
		$old       = self::create_picture( 'Boats' );
		$new       = self::create_picture( 'Boats, brighter' );
		$old_url   = (string) wp_get_attachment_url( $old );
		$old_path  = (string) get_attached_file( $old );
		$new_url   = (string) wp_get_attachment_url( $new );
		$article   = $this->run_action( 'articles.create_article', array( 'headline' => 'Boats' ) );
		$reference = array(
			'article_id' => $article['id'],
			'version'    => $article['version'],
		);
		$this->run_action( 'articles.update_article', $reference + array( 'content' => "<!-- wp:image {\"id\":{$old}} -->\n<figure class=\"wp-block-image\"><img src=\"{$old_url}\" alt=\"\" class=\"wp-image-{$old}\"/></figure>\n<!-- /wp:image -->" ) );
		$file = $this->run_action(
			'media_library.replace_media',
			array(
				'attachment_id'  => $old,
				'replacement_id' => $new,
			)
		);
		self::assertSame( array( $old, 'Boats', $new_url ), array( $file['id'], $file['title'], $file['url'] ) );
		self::assertNull( get_post( $new ) );
		$this->run_jobs();
		$content = get_post( $article['id'] )->post_content ?? '';
		self::assertStringContainsString( $new_url, $content );
		self::assertStringNotContainsString( $old_url, $content );
		self::assertFileExists( $old_path );
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET run_after = %s', $wpdb->prefix . 'pressylo_background_jobs', '2020-01-01 00:00:00' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The test does not wait for a day.
		$this->run_jobs();
		self::assertFileDoesNotExist( $old_path );
		self::assertFileExists( (string) get_attached_file( $old ) );
	}

	public function test_nobody_swaps_the_picture_of_a_published_article(): void {
		$reporter = $this->create_person( 'reporter' );
		$this->open_session( $reporter );
		$old   = self::create_picture( 'Boats' );
		$new   = self::create_picture( 'Something else' );
		$draft = wp_insert_post(
			array(
				'post_title'   => 'Boats',
				'post_content' => 'Boats.',
				'post_author'  => 1,
			)
		);
		self::get( MediaUseRepository::class )->save( $draft, array( $old ) );
		$swap = array(
			'attachment_id'  => $old,
			'replacement_id' => $new,
		);
		self::assertSame( 'media_in_use', $this->run_refused( 'media_library.replace_media', $swap )->error_code );
		self::assertSame( array(), $this->run_action( 'media_library.get_media_uses', array( 'attachment_id' => $old ) )['items'], 'The draft stays a secret.' );
		wp_delete_post( $draft, true );
	}

	public function test_a_photo_gets_light_files_for_the_website(): void {
		if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			self::markTestSkipped( 'This server cannot write WebP.' );
		}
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
		if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			self::markTestSkipped( 'This server cannot write WebP.' );
		}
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

	public function test_a_file_in_an_article_stays(): void {
		$id = self::create_picture( 'Boats' );
		self::get( MediaUseRepository::class )->save( 77, array( $id ) );
		self::assertSame( 'media_in_use', $this->run_refused( 'media_library.delete_media', array( 'attachment_ids' => array( $id ) ) )->error_code );
		self::get( MediaUseRepository::class )->save( 77, array() );
		self::assertSame( 1, $this->run_action( 'media_library.delete_media', array( 'attachment_ids' => array( $id ) ) )['deleted_count'] );
		self::assertNull( get_post( $id ) );
		self::assertSame( array(), self::read_rows( 'media_details' ) );
	}

	public function test_a_reporter_changes_only_own_files(): void {
		$other = self::create_picture( 'Boats' );
		$this->open_session( $this->create_person( 'reporter' ) );
		$own = self::create_picture( 'Bridge' );
		self::assertSame( array( $own, $other ), $this->list_ids( array() ) );
		$change = static fn( int $id ): array => array(
			'attachment_ids' => array( $id ),
			'credit'         => 'Mira Sen',
		);
		self::assertSame( 'Mira Sen', $this->run_action( 'media_library.update_media', $change( $own ) )['items'][0]['credit'] );
		self::assertSame( 'not_found', $this->run_refused( 'media_library.update_media', $change( $other ) )->error_code );
	}
}
