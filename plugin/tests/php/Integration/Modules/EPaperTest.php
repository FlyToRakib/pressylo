<?php
/**
 * Tests of the e-paper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\EPaper\EpaperPage;
use Pressylo\Modules\EPaper\PdfPages;
use Pressylo\Modules\EPaper\PublicEpaper;
use Pressylo\Platform\Data\PublicFiles;
use WP_REST_Request;

/**
 * An edition from pictures and one from a PDF.
 */
final class EPaperTest extends NewsroomTestCase {

	protected function setUp(): void {
		parent::setUp();
		$this->open_session( $this->editor );
	}

	/**
	 * A small PDF with empty pages in the media library.
	 *
	 * @param int $count Pages.
	 */
	private function create_pdf( int $count ): int {
		$objects = array( '<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Count ' . $count . ' /Kids [' . implode( ' ', array_map( static fn( int $number ): string => "{$number} 0 R", range( 3, $count + 2 ) ) ) . '] >>' );
		for ( $page = 0; $page < $count; $page++ ) {
			$objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 400] >>';
		}
		$text   = "%PDF-1.4\n";
		$places = array();
		foreach ( $objects as $index => $content ) {
			$places[] = strlen( $text );
			$text    .= ( $index + 1 ) . " 0 obj\n{$content}\nendobj\n";
		}
		$start = strlen( $text );
		$text .= 'xref' . "\n0 " . ( count( $objects ) + 1 ) . "\n0000000000 65535 f \n" . implode( '', array_map( static fn( int $place ): string => sprintf( "%010d 00000 n \n", $place ), $places ) );
		$text .= 'trailer << /Size ' . ( count( $objects ) + 1 ) . " /Root 1 0 R >>\nstartxref\n{$start}\n%%EOF\n";
		$file  = wp_upload_bits( 'newspaper.pdf', null, $text );
		$id    = wp_insert_attachment(
			array(
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'Newspaper',
			),
			$file['file']
		);
		self::assertIsInt( $id );
		return $id;
	}

	private function change( string $action, array $edition, array $more = array() ): array {
		return $this->run_action(
			"epaper.{$action}",
			array(
				'edition_id' => $edition['id'],
				'version'    => $edition['version'],
			) + $more
		);
	}

	public function test_an_edition_from_pictures_reaches_readers(): void {
		$first   = self::create_picture( 'Page one' );
		$second  = self::create_picture( 'Page two' );
		$edition = $this->run_action(
			'epaper.create_epaper_edition',
			array(
				'edition_on' => '2026-12-30',
				'pages'      => array( array( 'image_id' => $first ), array( 'image_id' => $second ) ),
			)
		);
		self::assertSame( array( $first, $second ), array_column( $edition['pages'], 'image_id' ) );
		self::assertSame( array(), pressylo_get_epaper_editions() );

		// The second page comes first and gets a name.
		$edition = $this->change(
			'update_epaper_edition',
			$edition,
			array(
				'pages' => array(
					array(
						'page_id' => $edition['pages'][1]['page_id'],
						'title'   => 'Sport',
					),
					array( 'page_id' => $edition['pages'][0]['page_id'] ),
				),
			)
		);
		self::assertSame( array( $second, $first ), array_column( $edition['pages'], 'image_id' ) );

		$edition = $this->change( 'publish_epaper_edition', $edition );
		$found   = self::get( PublicEpaper::class )->find( '2026-12-30' );
		self::assertSame( array( 'Sport', '' ), array_column( $found['pages'], 'title' ) );
		self::assertSame( 2, pressylo_get_epaper_editions()[0]['page_count'] );
		$page = self::get( EpaperPage::class );
		self::assertCount( 1, $page->open( '', 1 )->data['editions'] );
		self::assertCount( 1, $page->open( '2026-12', 1 )->data['editions'] );
		self::assertNull( $page->open( '2026-11', 1 ) );
		self::assertNull( $page->open( '2026-12-31', 1 ) );

		wp_delete_attachment( $first, true );
		self::assertCount( 1, self::get( PublicEpaper::class )->find( '2026-12-30' )['pages'] );

		$this->change( 'unpublish_epaper_edition', $edition );
		self::assertNull( self::get( PublicEpaper::class )->find( '2026-12-30' ) );
	}

	public function test_a_day_has_several_editions_only_with_names(): void {
		$this->run_action( 'epaper.create_epaper_edition', array( 'edition_on' => '2026-12-30' ) );
		self::assertArrayHasKey( 'edition_name', $this->run_refused( 'epaper.create_epaper_edition', array( 'edition_on' => '2026-12-30' ) )->details['field_errors'] );
		$city = $this->run_action(
			'epaper.create_epaper_edition',
			array(
				'edition_on'   => '2026-12-30',
				'edition_name' => 'City',
			)
		);
		self::assertStringContainsString( '2026-12-30-city', $city['url'] );
		$refused = $this->run_refused(
			'epaper.publish_epaper_edition',
			array(
				'edition_id' => $city['id'],
				'version'    => $city['version'],
			)
		);
		self::assertSame( 'edition_empty', $refused->error_code );
	}

	public function test_a_pdf_becomes_pages_or_says_why_not(): void {
		$edition = $this->run_action(
			'epaper.create_epaper_edition',
			array(
				'edition_on' => '2026-12-29',
				'file_id'    => $this->create_pdf( 2 ),
			)
		);
		self::assertSame( 'waiting', $edition['pdf_state'] );
		$this->run_jobs();
		$edition = $this->run_action( 'epaper.get_epaper_edition', array( 'edition_id' => $edition['id'] ) );
		if ( 'finished' !== $edition['pdf_state'] ) {
			// Many servers have no program for it.
			self::assertSame( 'failed', $edition['pdf_state'] );
			self::assertNotSame( '', $edition['problem'] );
			$edition = $this->change( 'publish_epaper_edition', $edition );
			self::assertStringEndsWith( '.pdf', self::get( PublicEpaper::class )->find( '2026-12-29' )['pdf_url'] );
			return;
		}
		self::assertCount( 2, $edition['pages'] );
		$name = basename( str_replace( '-small', '', $edition['pages'][0]['preview_url'] ) );
		$path = self::get( PublicFiles::class )->get_picture_path( $name );
		self::assertFileExists( $path );
		self::assertFileExists( str_replace( $name, PdfPages::get_small( $name ), $path ) );
		$this->run_action( 'epaper.delete_epaper_edition', array( 'edition_id' => $edition['id'] ) );
		self::assertFileDoesNotExist( $path );
	}

	public function test_a_reporter_makes_no_edition(): void {
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'epaper.create_epaper_edition', array( 'edition_on' => '2026-12-30' ) )->error_code );
	}

	public function test_strangers_do_not_find_an_edition_before_its_time(): void {
		$list  = function (): array {
			wp_set_current_user( 0 );
			$found = array_column( (array) rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/media' ) )->get_data(), 'id' );
			$this->open_session( $this->editor );
			return $found;
		};
		$pdf   = $this->create_pdf( 1 );
		$image = self::create_picture( 'Page one' );
		self::assertContains( $pdf, $list() );
		$edition = $this->run_action(
			'epaper.create_epaper_edition',
			array(
				'edition_on' => '2026-12-29',
				'file_id'    => $pdf,
				'pages'      => array( array( 'image_id' => $image ) ),
			)
		);
		self::assertSame( array(), array_intersect( array( $pdf, $image ), $list() ) );
		$edition = $this->change( 'publish_epaper_edition', $edition );
		self::assertContains( $pdf, $list() );
		self::assertMatchesRegularExpression( '/^[a-z0-9]{16}-river(-\d+)?\.png$/', wp_basename( (string) get_attached_file( $image ) ) );
		self::assertFileExists( (string) get_attached_file( $image ) );
		$this->change( 'unpublish_epaper_edition', $edition );
		self::assertNotContains( $pdf, $list() );
		self::assertMatchesRegularExpression( '/^today-[a-z0-9]{16}\.pdf$/', apply_filters( 'wp_handle_upload_prefilter', array( 'name' => 'today.pdf' ) )['name'] );
	}
}
