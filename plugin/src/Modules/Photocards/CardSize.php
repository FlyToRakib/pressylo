<?php
/**
 * Sizes of a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As the social networks show them.
 */
enum CardSize: string {
	case Square   = 'square';
	case Portrait = 'portrait';
	case Story    = 'story';
	case Wide     = 'wide';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Square   => __( 'Square', 'pressylo' ),
			self::Portrait => __( 'Upright', 'pressylo' ),
			self::Story    => __( 'Story', 'pressylo' ),
			self::Wide     => __( 'Wide', 'pressylo' ),
		};
	}

	/**
	 * Width in pixels.
	 */
	public function get_width(): int {
		return self::Wide === $this ? 1200 : 1080;
	}

	/**
	 * Height in pixels.
	 */
	public function get_height(): int {
		return match ( $this ) {
			self::Square   => 1080,
			self::Portrait => 1350,
			self::Story    => 1920,
			self::Wide     => 630,
		};
	}
}
