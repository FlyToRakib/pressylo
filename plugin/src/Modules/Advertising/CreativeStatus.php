<?php
/**
 * Whether an ad was checked.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only approved ones reach readers.
 */
enum CreativeStatus: string {
	case Waiting  = 'waiting';
	case Approved = 'approved';
	case Rejected = 'rejected';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Waiting  => __( 'Waits for approval', 'pressylo' ),
			self::Approved => __( 'Approved', 'pressylo' ),
			self::Rejected => __( 'Rejected', 'pressylo' ),
		};
	}
}
