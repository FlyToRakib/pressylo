<?php
/**
 * Where a role is valid.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A role says what somebody may do. This says for which records.
 */
enum ScopeType: string {

	case All        = 'all';
	case Desk       = 'desk';
	case Section    = 'section';
	case Own        = 'own';
	case Advertiser = 'advertiser';

	/**
	 * Whether somebody has to choose which ones.
	 */
	public function needs_ids(): bool {
		return in_array( $this, array( self::Desk, self::Section, self::Advertiser ), true );
	}
}
