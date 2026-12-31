<?php
/**
 * Who does what until when.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\PublicEvent;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Data\Migration;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\Notifications\NotificationRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pitches, assignments and the calendar. Always on.
 */
final class AssignmentsModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'assignments';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Assignments', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * It stands on the articles.
	 *
	 * @return string[]
	 */
	public function get_required_modules(): array {
		return array( 'articles' );
	}

	/**
	 * Its table.
	 *
	 * @return Migration[]
	 */
	public function get_migrations(): array {
		return array(
			new Migration( 'assignments_0001', array( 'assignments' => AssignmentRepository::get_table_definition() ) ),
			new Migration( 'assignments_0002', array( 'assignments' => AssignmentRepository::get_table_definition() ) ),
		);
	}

	/**
	 * Follows the article of an assignment.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		add_action(
			'pressylo_article_published',
			static function ( array $payload, Actor $actor ) use ( $container ): void {
				$rows = $container->get( AssignmentRepository::class );
				$row  = $rows->find_open_for_article( $payload['article_id'] );
				if ( $row ) {
					$rows->update( $row['id'], array( 'status' => AssignmentStatus::Completed->value ), $row['lock_version'] );
					Events::send(
						'assignment_completed',
						array(
							'assignment_id' => $row['id'],
							'article_id'    => $row['article_id'],
						),
						$actor
					);
				}
			},
			10,
			2
		);
		foreach ( array( 'pitch_decided', 'assignment_updated', 'assignment_completed' ) as $event ) {
			add_action( "pressylo_{$event}", static fn( array $payload ) => $container->get( NotificationRepository::class )->close( 'assignment', $payload['assignment_id'] ) );
		}
		// The other one of the two has still to answer.
		add_action( 'pressylo_assignment_answered', static fn( array $payload, Actor $actor ) => $container->get( NotificationRepository::class )->close( 'assignment', $payload['assignment_id'], '', $actor->user_id ), 10, 2 );
		add_filter( 'pressylo_hand_over_work', static fn( mixed $count, int $user_id, int $new_user_id ): int => (int) $count + $container->get( AssignmentRepository::class )->give_open_to( $user_id, $new_user_id ), 10, 3 );
		add_action( 'deleted_post', static fn( int $id ) => $container->get( AssignmentRepository::class )->forget_article( $id ) );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'submit_pitches', __( 'Suggest stories', 'pressylo' ), 'assignments', true ),
			new Permission( 'manage_assignments', __( 'Plan and give assignments', 'pressylo' ), 'assignments' ),
		);
		$registries->record_types->add(
			new RecordType(
				'assignment',
				__( 'Assignments', 'pressylo' ),
				'assignments',
				'access_newsroom',
				static function ( int $id ) use ( $container ): ?array {
					$row = $container->get( AssignmentRepository::class )->find( $id, AccessScope::everything() );
					return $row ? array(
						'own'     => $row['assignee_id'],
						'section' => $row['section_id'],
						'desk'    => $row['desk_id'],
					) : null;
				},
				static fn( Actor $actor, int $id ): bool => null !== $container->get( AssignmentRepository::class )->find( $id, $container->get( Assignments::class )->get_visible_scope( $actor ) )
			)
		);
		$registries->recurring_tasks->add( new RecurringTask( 'assignments.watch_deadlines', __( 'Watch deadlines of assignments', 'pressylo' ), 'assignments', 'minute', static fn() => $container->get( AssignmentClock::class )->run() ) );
		$registries->inbox_sources->add( $container->get( AssignmentInbox::class ), $container->get( PitchInbox::class ) );
		$registries->notification_types->add(
			$container->get( AssignmentGiven::class ),
			$container->get( AssignmentChanged::class ),
			$container->get( AssignmentAnswered::class ),
			$container->get( AssignmentDeadlineNear::class ),
			$container->get( AssignmentDeadlineMissed::class ),
			$container->get( PitchWaits::class ),
			$container->get( PitchDecided::class ),
		);
		$registries->public_events->add(
			new PublicEvent( 'assignment_created', __( 'An assignment was created', 'pressylo' ), 'assignments' ),
			new PublicEvent( 'assignment_completed', __( 'An assignment is done', 'pressylo' ), 'assignments' )
		);
		$registries->actions->add_classes(
			$container,
			ListAssignments::class,
			SubmitPitch::class,
			AcceptPitch::class,
			DeclinePitch::class,
			CreateAssignment::class,
			UpdateAssignment::class,
			AcceptAssignment::class,
			DeclineAssignment::class,
			CompleteAssignment::class,
			CancelAssignment::class,
			GetCalendar::class,
			MoveCalendarItem::class
		);
	}
}
