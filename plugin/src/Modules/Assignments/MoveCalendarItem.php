<?php
/**
 * Gives something in the calendar another time.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Assignments;

use Pressylo\Modules\Articles\ArticleFields;
use Pressylo\Modules\Articles\ArticlePublisher;
use Pressylo\Modules\Articles\Articles;
use Pressylo\Modules\Articles\ArticleWriter;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A planned article, a deadline or an assignment.
 */
final class MoveCalendarItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param Assignments          $assignments Finds and changes them.
	 * @param Articles             $articles    Finds articles.
	 * @param ArticleWriter        $writer      Saves articles.
	 * @param ArticlePublisher     $publisher   Plans articles.
	 * @param AssignmentRepository $rows        Rows of the table.
	 */
	public function __construct(
		private readonly Assignments $assignments,
		private readonly Articles $articles,
		private readonly ArticleWriter $writer,
		private readonly ArticlePublisher $publisher,
		private readonly AssignmentRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'assignments.move_calendar_item',
			__( 'Move something in the calendar', 'pressylo' ),
			__( 'Changes the time of a planned article, or a deadline.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'kind'      => InputFields::choice( array( 'publication', 'deadline', 'assignment' ) ),
					'record_id' => InputFields::id(),
					'version'   => InputFields::id(),
					'moment'    => array( 'type' => 'string' ) + ArticleFields::moment(),
				)
			),
			InputFields::describe(
				array(
					'record_id' => array( 'type' => 'integer' ),
					'version'   => array( 'type' => 'integer' ),
					'moment'    => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not allowed or lies in the past.
	 */
	public function run( array $input, ActionContext $context ): array {
		$time   = (int) strtotime( $input['moment'] );
		$moment = gmdate( 'Y-m-d H:i:s', $time );
		$id     = $input['record_id'];
		if ( 'assignment' === $input['kind'] ) {
			$row = $this->assignments->find( $id, $context->actor, array( AssignmentStatus::Offered, AssignmentStatus::Accepted ) );
			$this->assignments->check_manager( $context->actor, $row );
			$version = $this->assignments->update( $row, $input['version'], array( 'due_at' => $moment ), $context, 'assignment_updated' )['lock_version'];
		} elseif ( 'deadline' === $input['kind'] ) {
			list( $post, $row ) = $this->articles->find_editable( $id, $context->actor );
			$context->record_change( $this->writer->save( $post, $row, $input['version'], array(), $context->actor, false, array( 'due_at' => $moment ) ) );
			$version    = $this->articles->find( $id, $context->actor )[1]['lock_version'];
			$assignment = $this->rows->find_open_for_article( $id );
			if ( $assignment ) {
				$this->assignments->update( $assignment, $assignment['lock_version'], array( 'due_at' => $moment ), $context, 'assignment_updated' );
			}
		} else {
			list( $post, $row ) = $this->articles->find_with( $id, 'publish_articles', $context->actor );
			if ( 'future' !== $post->post_status ) {
				throw new ActionException( 'wrong_state', esc_html__( 'This article is not planned any more.', 'pressylo' ), 409 );
			}
			if ( $time < time() + MINUTE_IN_SECONDS ) {
				throw ActionException::invalid_input( array( 'moment' => esc_html__( 'Please choose a time in the future.', 'pressylo' ) ) );
			}
			$context->record_change( $this->publisher->publish( $post, $row, $input['version'], $context->actor, $time ) );
			$context->raise_event( 'article_scheduled', array( 'article_id' => $id ) );
			$version = $this->articles->find( $id, $context->actor )[1]['lock_version'];
		}
		return array(
			'record_id' => $id,
			'version'   => $version,
			'moment'    => $moment,
		);
	}
}
