<?php
/**
 * Kinds of ads.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * None of them is code of the advertiser.
 */
enum CreativeType: string {
	case Image   = 'image';
	case Text    = 'text';
	case Native  = 'native';
	case Video   = 'video';
	case Network = 'network';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Image   => __( 'Picture', 'pressylo' ),
			self::Text    => __( 'Text', 'pressylo' ),
			self::Native  => __( 'Picture with text', 'pressylo' ),
			self::Video   => __( 'Video', 'pressylo' ),
			self::Network => __( 'Ad network', 'pressylo' ),
		};
	}
}
