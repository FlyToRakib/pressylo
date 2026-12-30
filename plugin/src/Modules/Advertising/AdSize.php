<?php
/**
 * Width and height of an ad.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Written like "300x250".
 */
final readonly class AdSize {

	/**
	 * Sizes that agencies deliver.
	 */
	public const STANDARD = array( '970x250', '970x90', '728x90', '300x600', '300x250', '336x280', '160x600', '320x100', '320x50', '300x50' );

	private const LEAST_WIDTH  = 50;
	private const LEAST_HEIGHT = 20;
	private const MOST_WIDTH   = 1280;
	private const MOST_HEIGHT  = 600;

	/**
	 * A size.
	 *
	 * @param int $width  In pixels.
	 * @param int $height In pixels.
	 */
	public function __construct( public int $width, public int $height ) {
	}

	/**
	 * Reads it. Null when it is no possible size.
	 *
	 * @param string $text E.g. "300x250".
	 */
	public static function read( string $text ): ?self {
		if ( 1 !== preg_match( '/^(\d{2,4})x(\d{2,3})$/D', $text, $found ) ) {
			return null;
		}
		$size = new self( (int) $found[1], (int) $found[2] );
		return $size->width >= self::LEAST_WIDTH && $size->height >= self::LEAST_HEIGHT && $size->width <= self::MOST_WIDTH && $size->height <= self::MOST_HEIGHT ? $size : null;
	}

	/**
	 * Whether it has room in another one.
	 *
	 * @param self $place The largest possible size.
	 */
	public function fits_into( self $place ): bool {
		return $this->width <= $place->width && $this->height <= $place->height;
	}

	/**
	 * As text.
	 */
	public function write(): string {
		return "{$this->width}x{$this->height}";
	}
}
