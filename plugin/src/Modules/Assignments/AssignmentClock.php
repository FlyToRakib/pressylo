<?php
/**
 * Watches the deadlines of assignments.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remembers until when it has looked. So nothing is told twice, and nothing is
 * forgotten when the website slept for an hour.
 */
final class AssignmentClock {

	private const LAST_LOOK = 'pressylo_assignments_last_look';

	private const LEAD_SECONDS = 2 * HOUR_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param AssignmentRepository $assignments All of them.
	 */
	public function __construct( private readonly AssignmentRepository $assignments ) {
	}

	/**
	 * Looks at everything since the last time, at most a day back.
	 */
	public function run(): void {
		$now  = time();
		$last = max( $now - DAY_IN_SECONDS, min( $now, (int) get_option( self::LAST_LOOK, $now - MINUTE_IN_SECONDS ) ) );
		update_option( self::LAST_LOOK, $now, false );
		foreach ( array(
			'assignment_deadline_approached' => self::LEAD_SECONDS,
			'assignment_deadline_missed'     => 0,
		) as $event => $lead ) {
			foreach ( $this->assignments->find_due_without_article( $last + $lead, $now + $lead ) as $row ) {
				Events::send( $event, Assignments::describe_event( $row ), Actor::for_system() );
			}
		}
	}
}
