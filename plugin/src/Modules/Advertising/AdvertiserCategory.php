<?php
/**
 * What an advertiser sells.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two of the same kind never stand on one page. The publication can refuse kinds.
 */
enum AdvertiserCategory: string {
	case General    = 'general';
	case Food       = 'food';
	case Retail     = 'retail';
	case Fashion    = 'fashion';
	case Vehicles   = 'vehicles';
	case Property   = 'property';
	case Finance    = 'finance';
	case Telecom    = 'telecom';
	case Technology = 'technology';
	case Health     = 'health';
	case Education  = 'education';
	case Travel     = 'travel';
	case Culture    = 'culture';
	case Jobs       = 'jobs';
	case Government = 'government';
	case Politics   = 'politics';
	case Charity    = 'charity';
	case Alcohol    = 'alcohol';
	case Gambling   = 'gambling';
	case Dating     = 'dating';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::General    => __( 'Something else', 'pressylo' ),
			self::Food       => __( 'Food and drink', 'pressylo' ),
			self::Retail     => __( 'Shops', 'pressylo' ),
			self::Fashion    => __( 'Fashion and beauty', 'pressylo' ),
			self::Vehicles   => __( 'Cars and transport', 'pressylo' ),
			self::Property   => __( 'Houses and land', 'pressylo' ),
			self::Finance    => __( 'Banks and insurance', 'pressylo' ),
			self::Telecom    => __( 'Telephone and internet', 'pressylo' ),
			self::Technology => __( 'Technology', 'pressylo' ),
			self::Health     => _x( 'Health', 'section of a newspaper', 'pressylo' ),
			self::Education  => __( 'Education', 'pressylo' ),
			self::Travel     => __( 'Travel', 'pressylo' ),
			self::Culture    => __( 'Culture and events', 'pressylo' ),
			self::Jobs       => __( 'Jobs', 'pressylo' ),
			self::Government => __( 'Government and offices', 'pressylo' ),
			self::Politics   => __( 'Politics', 'pressylo' ),
			self::Charity    => __( 'Charity', 'pressylo' ),
			self::Alcohol    => __( 'Alcohol', 'pressylo' ),
			self::Gambling   => __( 'Gambling', 'pressylo' ),
			self::Dating     => __( 'Dating', 'pressylo' ),
		};
	}
}
