<?php
/**
 * Tests of photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\MediaLibrary\MediaLicence;
use Pressylo\Modules\Photocards\BrandShareImage;
use Pressylo\Modules\Photocards\CardDesign;
use Pressylo\Modules\Photocards\CardSize;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Settings\SettingsRepository;

/**
 * Cards by themselves, cards of people, and what happens when an article changes.
 */
final class PhotocardsTest extends NewsroomTestCase {

	/**
	 * Cards of an article.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	private function list_cards( int $article_id ): array {
		$this->open_session( $this->editor );
		return $this->run_action( 'photocards.list_photocards', array( 'filter' => array( 'article_id' => $article_id ) ) )['items'];
	}

	/**
	 * Where the file of a card lies.
	 *
	 * @param array<string, mixed> $card The card.
	 */
	private static function find_file( array $card ): string {
		$uploads = wp_upload_dir( null, false );
		return str_replace( set_url_scheme( $uploads['baseurl'] ), $uploads['basedir'], $card['url'] );
	}

	public function test_a_new_article_gets_its_card_by_itself(): void {
		$id = $this->publish( array( 'headline' => 'A bridge opens' ) );
		$this->run_jobs();
		$cards = $this->list_cards( $id );
		self::assertCount( 1, $cards );
		self::assertSame( array( 'ready', 'square', 'no_photo', true ), array( $cards[0]['status'], $cards[0]['size'], $cards[0]['template_key'], $cards[0]['is_automatic'] ) );
		$size = getimagesize( self::find_file( $cards[0] ) );
		self::assertIsArray( $size );
		self::assertSame( array( 1080, 1080 ), array( $size[0], $size[1] ) );

		self::get( SettingsRepository::class )->update( 'photocards', array( 'is_automatic' => false ) );
		$quiet = $this->publish();
		$this->run_jobs();
		self::assertSame( array(), $this->list_cards( $quiet ) );
	}

	public function test_a_change_renews_automatic_cards_and_only_marks_those_of_people(): void {
		$id = $this->publish( array( 'headline' => 'A bridge opens' ) );
		$this->run_jobs();
		$own    = $this->run_action(
			'photocards.create_photocard',
			array(
				'article_id' => $id,
				'sizes'      => array( 'story' ),
				'fields'     => array( 'label' => 'Look here' ),
			)
		)['photocards'][0];
		$before = array_column( $this->list_cards( $id ), null, 'size' );
		$this->act( 'articles.update_article', $id, array( 'headline' => 'A bridge opens at last' ) );
		$this->run_jobs();
		$after = array_column( $this->list_cards( $id ), null, 'size' );
		self::assertSame( 'ready', $after['square']['status'] );
		self::assertNotSame( $before['square']['url'], $after['square']['url'] );
		self::assertFileDoesNotExist( self::find_file( $before['square'] ) );
		self::assertSame( 'outdated', $after['story']['status'] );
		self::assertSame( $own['url'], $after['story']['url'] );
	}

	public function test_the_file_goes_with_the_article(): void {
		$id = $this->publish();
		$this->run_jobs();
		$card = $this->list_cards( $id )[0];
		self::assertFileExists( self::find_file( $card ) );
		$this->act( 'articles.unpublish_article', $id );
		self::assertFileDoesNotExist( self::find_file( $card ) );
		self::assertSame( array( 'waiting', '' ), array( $this->list_cards( $id )[0]['status'], $this->list_cards( $id )[0]['url'] ) );

		$this->act( 'articles.publish_article', $id );
		$this->run_jobs();
		self::assertSame( array( 'ready' ), array_column( $this->list_cards( $id ), 'status' ) );
		wp_delete_post( $id, true );
		self::assertSame( array(), $this->read_rows( 'photocards' ) );
	}

	public function test_a_card_of_a_draft_can_only_be_looked_at(): void {
		$this->open_session( $this->editor );
		$id      = $this->write( array( 'headline' => 'Not yet public' ) )['id'];
		$preview = $this->run_action( 'photocards.preview_photocard', array( 'article_id' => $id ) );
		self::assertStringStartsWith( 'data:image/', $preview['image'] );
		$card = $this->run_action( 'photocards.create_photocard', array( 'article_id' => $id ) )['photocards'][0];
		self::assertSame( array( 'waiting', '' ), array( $card['status'], $card['url'] ) );
	}

	public function test_people_see_what_is_wrong(): void {
		$id      = $this->publish();
		$preview = $this->run_action(
			'photocards.preview_photocard',
			array(
				'article_id'   => $id,
				'template_key' => 'quote',
			)
		);
		self::assertSame( '', $preview['image'] );
		self::assertStringContainsString( 'who said it', $preview['problem'] );
		$preview = $this->run_action(
			'photocards.preview_photocard',
			array(
				'article_id'   => $id,
				'template_key' => 'breaking',
				'fields'       => array( 'headline' => str_repeat( 'A very long headline ', 14 ) ),
			)
		);
		self::assertStringContainsString( 'too long', $preview['problem'] );
	}

	public function test_only_a_photo_with_a_licence_is_used(): void {
		$id      = $this->publish();
		$picture = self::create_picture( 'River' );
		set_post_thumbnail( $id, $picture );
		foreach ( array(
			array( 'no_photo', array( 'credit' => 'Rana' ) ),
			array( 'standard', array( 'licence' => 'own' ) ),
			array( 'no_photo', array( 'licence_ends_on' => '2020-01-01' ) ),
		) as list( $design, $rights ) ) {
			$this->run_action( 'media_library.update_media', array( 'attachment_ids' => array( $picture ) ) + $rights );
			self::assertSame( $design, $this->run_action( 'photocards.create_photocard', array( 'article_id' => $id ) )['photocards'][0]['template_key'] );
		}
	}

	public function test_some_licences_want_the_name_on_the_card(): void {
		self::assertTrue( MediaLicence::CreativeCommons->needs_credit() );
		self::assertFalse( MediaLicence::Own->needs_credit() );
	}

	public function test_top_stories_stand_on_one_card(): void {
		$ids   = array( $this->publish( array( 'headline' => 'First' ) ), $this->publish( array( 'headline' => 'Second' ) ) );
		$cards = $this->run_action(
			'photocards.create_top_stories_cards',
			array(
				'article_ids'   => $ids,
				'with_articles' => true,
			)
		)['photocards'];
		self::assertSame( array( 0, ...$ids ), array_column( $cards, 'article_id' ) );
		self::assertSame( array( 'ready', 'ready', 'ready' ), array_column( $cards, 'status' ) );
	}

	public function test_a_newspaper_has_own_templates(): void {
		$this->sign_in();
		$template = $this->run_action(
			'photocards.create_photocard_template',
			array(
				'name'     => 'Sport',
				'design'   => 'no_photo',
				'settings' => array( 'color' => '#ffe000' ),
			)
		);
		self::assertTrue( $template['is_own'] );
		$standard = $this->run_action(
			'photocards.update_photocard_template',
			array(
				'template_key' => 'no_photo',
				'version'      => 0,
				'is_active'    => false,
			)
		);
		self::assertSame( array( false, 1 ), array( $standard['is_active'], $standard['version'] ) );
		$id = $this->publish();
		$this->run_jobs();
		self::assertSame( array( $template['template_key'] ), array_column( $this->list_cards( $id ), 'template_key' ) );
	}

	public function test_every_design_can_be_drawn_in_every_size(): void {
		$this->open_session( $this->editor );
		$picture = self::create_picture( 'River' );
		$fields  = array(
			'headline'        => 'সংসদে নতুন বাজেট পাস',
			'photo_id'        => $picture,
			'second_photo_id' => $picture,
			'portrait_id'     => $picture,
			'person_name'     => 'Rehana Akter',
			'person_role'     => 'Economist',
			'number'          => '42%',
			'sponsor'         => 'River Bank',
			'article_ids'     => array( $this->publish(), $this->publish() ),
		);
		foreach ( CardDesign::cases() as $design ) {
			foreach ( CardSize::cases() as $size ) {
				$card = $this->run_action(
					'photocards.preview_photocard',
					array(
						'template_key' => $design->value,
						'size'         => $size->value,
						'fields'       => $fields,
					)
				);
				self::assertSame( '', $card['problem'], "{$design->value} {$size->value}" );
			}
		}
	}

	public function test_a_wide_card_becomes_the_picture_of_shared_links(): void {
		self::get( SettingsRepository::class )->update(
			'photocards',
			array(
				'sizes'          => array( 'wide' ),
				'is_share_image' => true,
			)
		);
		$id = $this->publish();
		$this->run_jobs();
		$image = apply_filters( 'pressylo_share_image', null, $id );
		self::assertIsArray( $image );
		self::assertSame( array( 1200, 630 ), array( $image['width'], $image['height'] ) );
	}

	public function test_only_own_photos_get_the_watermark_and_lose_it_again(): void {
		$this->open_session( $this->editor );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$make  = static function (): int {
			$image = imagecreatetruecolor( 1600, 900 );
			self::assertNotFalse( $image );
			$file = wp_upload_bits( 'field-' . bin2hex( random_bytes( 4 ) ) . '.jpg', null, '' );
			imagefill( $image, 0, 0, 0x204060 );
			imagejpeg( $image, $file['file'] );
			$id = wp_insert_attachment(
				array(
					'post_title'     => 'Field',
					'post_mime_type' => 'image/jpeg',
				),
				$file['file']
			);
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
			return $id;
		};
		$read  = static function ( int $id ): array {
			$folder = dirname( (string) get_attached_file( $id ) );
			return array_map( static fn( array $size ): string => (string) md5_file( "{$folder}/{$size['file']}" ), wp_get_attachment_metadata( $id )['sizes'] ) + array( 'full' => (string) md5_file( (string) get_attached_file( $id ) ) );
		};
		$brand = self::get( Brand::class );
		$old   = $brand->read()['watermark'];
		$brand->save(
			array(
				'watermark' => array(
					'kind'             => 'text',
					'is_on_own_photos' => true,
				) + $old,
			)
		);
		$ours   = $make();
		$others = $make();
		$first  = $read( $ours );
		$agency = $read( $others );
		foreach ( array(
			'own'    => $ours,
			'agency' => $others,
		) as $licence => $id ) {
			$this->run_action(
				'media_library.update_media',
				array(
					'attachment_ids' => array( $id ),
					'licence'        => $licence,
				)
			);
		}
		$this->run_jobs();
		$now = $read( $ours );
		self::assertNotSame( $first['large'], $now['large'] );
		foreach ( array( 'full', 'medium' ) as $name ) {
			self::assertSame( $first[ $name ], $now[ $name ], $name );
		}
		self::assertSame( $agency, $read( $others ) );
		$sources = (string) wp_get_attachment_image_srcset( $ours, 'large' );
		self::assertStringNotContainsString( wp_basename( (string) get_attached_file( $ours ) ) . ' ', $sources );

		// Sizes were cut again. Every one gets the mark once.
		wp_update_attachment_metadata( $ours, apply_filters( 'wp_generate_attachment_metadata', wp_get_attachment_metadata( $ours ), $ours, 'update' ) );
		$this->run_jobs();
		self::assertSame( $now, $read( $ours ) );

		$brand->save( array( 'watermark' => $old ) );
		$this->run_jobs();
		self::assertSame( $first['large'], $read( $ours )['large'] );
		self::assertSame( '', get_post_meta( $ours, '_pressylo_watermark', true ) );
	}

	public function test_a_card_about_several_belongs_to_its_maker(): void {
		$ids  = array( $this->publish( array( 'headline' => 'First' ) ), $this->publish( array( 'headline' => 'Second' ) ) );
		$card = $this->run_action( 'photocards.create_top_stories_cards', array( 'article_ids' => $ids ) )['photocards'][0];
		$this->open_limited_session( $this->create_other_section() );
		self::assertSame( 'not_found', $this->run_refused( 'photocards.get_photocard', array( 'photocard_id' => $card['id'] ) )->error_code );
		$history = array(
			'record_type' => 'photocard',
			'record_id'   => $card['id'],
		);
		self::assertSame( 'not_found', $this->run_refused( 'platform.list_record_history', $history )->error_code, 'Its history tells the headlines, too.' );
		$this->open_session( $this->editor );
		self::assertNotEmpty( $this->run_action( 'platform.list_record_history', $history )['items'] );
	}

	public function test_cards_come_early_and_only_for_chosen_kinds(): void {
		self::get( SettingsRepository::class )->update(
			'photocards',
			array(
				'is_early'      => true,
				'story_formats' => array( 'interview' ),
			)
		);
		$plan = function ( string $format ): int {
			$this->open_session( $this->editor );
			$article = $this->write( array( 'story_format' => $format ) );
			$this->act( 'articles.schedule_article', $article['id'], array( 'publish_at' => gmdate( 'Y-m-d\TH:i:s\Z', time() + DAY_IN_SECONDS ) ) );
			$this->run_jobs();
			return $article['id'];
		};
		self::assertSame( array(), $this->list_cards( $plan( 'standard' ) ) );
		self::assertCount( 1, $this->list_cards( $plan( 'interview' ) ) );
	}

	public function test_a_template_has_own_places_and_colors(): void {
		$this->sign_in();
		$picture = self::create_picture( 'River' );
		$this->run_action(
			'media_library.update_media',
			array(
				'attachment_ids' => array( $picture ),
				'licence'        => 'own',
			)
		);
		$draw   = fn( array $settings ): string => $this->run_action(
			'photocards.preview_photocard',
			array(
				'template_key' => $this->run_action(
					'photocards.create_photocard_template',
					array(
						'name'     => 'Own',
						'design'   => 'standard',
						'settings' => $settings,
					)
				)['template_key'],
				'size'         => 'square',
				'fields'       => array(
					'headline' => 'A bridge opens',
					'photo_id' => $picture,
				),
			)
		)['image'];
		$images = array_map(
			$draw,
			array(
				array(),
				array( 'text_place' => 'above' ),
				array( 'logo_place' => 'end' ),
				array( 'ground' => '#10263b' ),
				array(
					'corner'      => 'text',
					'corner_text' => 'Every day at six',
				),
			)
		);
		self::assertCount( 5, array_unique( $images ) );
	}
	public function test_shared_pages_without_a_photo_get_a_picture_of_the_brand(): void {
		$this->sign_in();
		$name  = get_option( 'blogname' );
		$maker = self::get( BrandShareImage::class );
		$maker->renew();
		$first = $maker->find();
		self::assertIsArray( $first );
		$maker->renew();
		self::assertSame( $first, $maker->find(), 'Nothing has changed.' );
		update_option( 'blogname', 'The Other Paper' );
		$maker->renew();
		$second = $maker->find();
		self::assertNotSame( $first['url'], $second['url'] ?? '' );
		$path = str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $second['url'] ?? '' );
		self::assertSame( array( 1200, 630 ), array_slice( (array) getimagesize( $path ), 0, 2 ) );
		update_option( 'blogname', $name );
	}
}
