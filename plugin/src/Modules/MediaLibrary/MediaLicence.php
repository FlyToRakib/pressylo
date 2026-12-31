<?php
/**
 * How the newspaper may use a picture.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing chosen means that nobody has looked yet.
 */
enum MediaLicence: string {
	case Unknown         = '';
	case Own             = 'own';
	case Agency          = 'agency';
	case Permission      = 'permission';
	case PressPhoto      = 'press_photo';
	case CreativeCommons = 'creative_commons';
	case PublicDomain    = 'public_domain';

	/**
	 * Whether the photographer has to be named wherever the picture stands.
	 */
	public function needs_credit(): bool {
		return in_array( $this, array( self::Agency, self::Permission, self::PressPhoto, self::CreativeCommons ), true );
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Unknown         => __( 'Not known', 'pressylo' ),
			self::Own             => __( 'Our own', 'pressylo' ),
			self::Agency          => __( 'Agency', 'pressylo' ),
			self::Permission      => __( 'With permission of the owner', 'pressylo' ),
			self::PressPhoto      => __( 'Press photo', 'pressylo' ),
			self::CreativeCommons => __( 'Creative Commons', 'pressylo' ),
			self::PublicDomain    => __( 'Public domain', 'pressylo' ),
		};
	}
}
