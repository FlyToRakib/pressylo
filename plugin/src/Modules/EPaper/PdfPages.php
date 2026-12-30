<?php
/**
 * Makes pictures from the pages of a PDF.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\EPaper;

use Imagick;
use ImagickException;
use Pressylo\Platform\Data\PublicFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With ImageMagick, if the server has it and allows PDF. Without it, readers
 * open the PDF itself, or somebody adds the pages as pictures.
 */
final readonly class PdfPages {

	private const LARGE = 1700;
	private const SMALL = 420;

	/**
	 * What is needed.
	 *
	 * @param PublicFiles $files Keeps the pictures.
	 */
	public function __construct( private PublicFiles $files ) {
	}

	/**
	 * Whether this server can read a PDF.
	 */
	public static function can_read(): bool {
		return class_exists( Imagick::class ) && (bool) Imagick::queryFormats( 'PDF' );
	}

	/**
	 * How many pages a file has. 0 when it cannot be read.
	 *
	 * @param string $path The PDF.
	 */
	public function count( string $path ): int {
		try {
			$pdf = new Imagick();
			$pdf->pingImage( $path );
			return min( EpaperPageRepository::MOST, $pdf->getNumberImages() );
		} catch ( ImagickException ) {
			return 0;
		}
	}

	/**
	 * Draws one page in two sizes.
	 *
	 * @param string $path   The PDF.
	 * @param int    $number Its number, beginning with 1.
	 * @return array{image_id: int, file_name: string, width: int, height: int, title: string}|null Null when it cannot be read.
	 */
	public function draw( string $path, int $number ): ?array {
		try {
			$pdf = new Imagick();
			$pdf->setResolution( 160, 160 );
			$pdf->readImage( $path . '[' . ( $number - 1 ) . ']' );
			$pdf->setImageBackgroundColor( 'white' );
			$page = $pdf->mergeImageLayers( Imagick::LAYERMETHOD_FLATTEN );
			$page->transformImageColorspace( Imagick::COLORSPACE_SRGB );
			$page->stripImage();
			$page->setImageFormat( 'jpeg' );
			$page->setImageCompressionQuality( 80 );
			if ( $page->getImageWidth() > self::LARGE ) {
				$page->resizeImage( self::LARGE, 0, Imagick::FILTER_LANCZOS, 1 );
			}
			$name  = 'epaper-' . strtolower( wp_generate_password( 20, false ) );
			$large = $this->files->write_picture( $name, 'jpg', $page->getImageBlob() );
			$size  = array( $page->getImageWidth(), $page->getImageHeight() );
			$page->resizeImage( self::SMALL, 0, Imagick::FILTER_LANCZOS, 1 );
			$small = $this->files->write_picture( "{$name}-small", 'jpg', $page->getImageBlob() );
			return '' === $large || '' === $small ? null : array(
				'image_id'  => 0,
				'file_name' => $large,
				'width'     => $size[0],
				'height'    => $size[1],
				'title'     => '',
			);
		} catch ( ImagickException ) {
			return null;
		}
	}

	/**
	 * Name of the small picture.
	 *
	 * @param string $file_name Name of the large one.
	 */
	public static function get_small( string $file_name ): string {
		return str_replace( '.jpg', '-small.jpg', $file_name );
	}

	/**
	 * Takes both pictures of a page away.
	 *
	 * @param array<string, mixed> $page The page.
	 */
	public function remove( array $page ): void {
		if ( '' !== $page['file_name'] ) {
			$this->files->remove_picture( $page['file_name'] );
			$this->files->remove_picture( self::get_small( $page['file_name'] ) );
		}
	}
}
