<?php
/**
 * How addresses of articles look.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Articles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All but the first contain the number of the article. It alone finds the
 * article, so an address works for ever.
 */
enum AddressStyle: string {
	case WordPress          = 'wordpress'; // phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- A value, not the name.
	case SectionNumberWords = 'section_number_words';
	case SectionNumber      = 'section_number';
	case OwnScript          = 'own_script';

	/**
	 * The pattern in the words of WordPress. Empty when WordPress decides alone.
	 */
	public function get_pattern(): string {
		return match ( $this ) {
			self::WordPress     => '',
			self::SectionNumber => '/%category%/%post_id%/',
			default             => '/%category%/%post_id%/%postname%/',
		};
	}
}
