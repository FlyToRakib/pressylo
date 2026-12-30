<?php
/**
 * State of a campaign.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A running campaign shows ads only between its dates.
 */
enum CampaignStatus: string {
	case Draft   = 'draft';
	case Running = 'running';
	case Paused  = 'paused';
	case Ended   = 'ended';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Draft   => __( 'Draft', 'pressylo' ),
			self::Running => __( 'Running', 'pressylo' ),
			self::Paused  => __( 'Paused', 'pressylo' ),
			self::Ended   => __( 'Ended', 'pressylo' ),
		};
	}
}
