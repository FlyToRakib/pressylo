<?php
/**
 * A font as the typesetter uses it.
 *
 * @package Pressylo\Text
 */

declare( strict_types=1 );

namespace Pressylo\Text\Font;

use Pressylo\Text\Shaping\Face;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One font file and its shaping face, which is made when it is needed.
 */
final class Font {

	/**
	 * The font file.
	 *
	 * @var TrueType
	 */
	public TrueType $file;

	/**
	 * A short name that is unique in its set.
	 *
	 * @var string
	 */
	public string $resource;

	/**
	 * The shaping face, made when first shaped with.
	 *
	 * @var Face|null
	 */
	private ?Face $face = null;

	/**
	 * Constructor.
	 *
	 * @param TrueType $file     Font file.
	 * @param string   $name     Short name.
	 */
	public function __construct( TrueType $file, string $name ) {
		$this->file     = $file;
		$this->resource = $name;
	}

	/**
	 * The shaping face.
	 *
	 * @return Face
	 */
	public function face(): Face {
		return $this->face ??= new Face( $this->file );
	}

	/**
	 * Font units to pixels at a size.
	 *
	 * @param float $size Size in pixels.
	 * @return float
	 */
	public function scale( float $size ): float {
		return $size / $this->file->units_per_em;
	}
}
