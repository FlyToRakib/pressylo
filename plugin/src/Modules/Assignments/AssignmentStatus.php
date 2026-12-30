<?php
/**
 * Where a pitch or an assignment is.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A pitch is an idea of a reporter. When it is accepted, it is an assignment.
 */
enum AssignmentStatus: string {
	case Pitched   = 'pitched';
	case Refused   = 'refused';
	case Offered   = 'offered';
	case Accepted  = 'accepted';
	case Declined  = 'declined';
	case Completed = 'completed';
	case Cancelled = 'cancelled';

	/**
	 * Those of a pitch. All others belong to assignments.
	 */
	public const PITCHES = array( self::Pitched, self::Refused );

	/**
	 * Whether somebody still works on it.
	 */
	public function is_open(): bool {
		return in_array( $this, array( self::Offered, self::Accepted ), true );
	}
}
