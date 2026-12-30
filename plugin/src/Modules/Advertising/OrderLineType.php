<?php
/**
 * What can be sold.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A new way to earn is a new case here, never a new table.
 */
enum OrderLineType: string {
	case Campaign         = 'campaign';
	case SponsoredArticle = 'sponsored_article';
	case Newsletter       = 'newsletter';
	case Photocard        = 'photocard';
	case Notice           = 'notice';
	case Other            = 'other';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Campaign         => __( 'Ads on the website', 'pressylo' ),
			self::SponsoredArticle => __( 'Sponsored article', 'pressylo' ),
			self::Newsletter       => __( 'Ad in the newsletter', 'pressylo' ),
			self::Photocard        => __( 'Sponsor of photocards', 'pressylo' ),
			self::Notice           => __( 'Classified or notice', 'pressylo' ),
			self::Other            => __( 'Something else', 'pressylo' ),
		};
	}
}
