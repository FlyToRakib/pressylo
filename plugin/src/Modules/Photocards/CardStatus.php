<?php
/**
 * States of a photocard.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only a finished card has a file.
 */
enum CardStatus: string {
	case Waiting  = 'waiting';
	case Ready    = 'ready';
	case Outdated = 'outdated';
	case Failed   = 'failed';

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return match ( $this ) {
			self::Waiting  => __( 'Waits for the article', 'pressylo' ),
			self::Ready    => __( 'Ready', 'pressylo' ),
			self::Outdated => __( 'The article has changed', 'pressylo' ),
			self::Failed   => __( 'Needs a person', 'pressylo' ),
		};
	}
}
