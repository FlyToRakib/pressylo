<?php
/**
 * Designs of a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What stands where. Colors and small choices belong to a template.
 */
enum CardDesign: string {
	case Standard   = 'standard';
	case Breaking   = 'breaking';
	case Quote      = 'quote';
	case Opinion    = 'opinion';
	case TwoPhotos  = 'two_photos';
	case Number     = 'number';
	case Live       = 'live';
	case Coverage   = 'coverage';
	case NoPhoto    = 'no_photo';
	case TopStories = 'top_stories';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Standard   => __( 'Standard', 'pressylo' ),
			self::Breaking   => __( 'Breaking', 'pressylo' ),
			self::Quote      => __( 'Quote', 'pressylo' ),
			self::Opinion    => __( 'Opinion', 'pressylo' ),
			self::TwoPhotos  => __( 'Two photos', 'pressylo' ),
			self::Number     => __( 'Number of the day', 'pressylo' ),
			self::Live       => __( 'Live', 'pressylo' ),
			self::Coverage   => __( 'Special coverage', 'pressylo' ),
			self::NoPhoto    => __( 'Without photo', 'pressylo' ),
			self::TopStories => __( 'Top stories', 'pressylo' ),
		};
	}

	/**
	 * Words in its colored area. The section stands there when this is empty.
	 */
	public function get_mark(): string {
		return match ( $this ) {
			self::Breaking => _x( 'Breaking', 'on a photocard', 'pressylo' ),
			self::Opinion  => _x( 'Opinion', 'on a photocard', 'pressylo' ),
			self::Number   => _x( 'Number of the day', 'on a photocard', 'pressylo' ),
			self::Live     => _x( 'Live', 'on a photocard', 'pressylo' ),
			default        => '',
		};
	}

	/**
	 * Whether its ground is dark.
	 */
	public function is_dark(): bool {
		return in_array( $this, array( self::Breaking, self::Opinion, self::Number, self::Live, self::Coverage ), true );
	}

	/**
	 * Whether it shows nothing without a photo.
	 */
	public function needs_photo(): bool {
		return in_array( $this, array( self::Standard, self::Breaking, self::TwoPhotos, self::Live, self::Coverage ), true );
	}
}
