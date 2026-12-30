<?php
/**
 * Action: make an assignment of a news tip.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\EditConflictException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only the words of the person who does it are taken over. So the contact of the reader stays here.
 */
final class TurnTipIntoAssignment extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsTips     $tips    Their rules.
	 * @param ActionRunner $actions Makes the assignment.
	 */
	public function __construct(
		private readonly NewsTips $tips,
		private readonly ActionRunner $actions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'news_tips.turn_tip_into_assignment',
			__( 'Make an assignment of a news tip', 'pressylo' ),
			__( 'Asks a reporter to look into a news tip. The assignment gets only the words that you write.', 'pressylo' ),
			ActionEffect::Write,
			'view_news_tips',
			InputFields::describe(
				array(
					'tip_id'      => InputFields::id(),
					'version'     => InputFields::id(),
					'title'       => InputFields::text( 300, 1 ),
					'brief'       => InputFields::text( 10000 ),
					'assignee_id' => InputFields::id(),
				),
				array( 'tip_id', 'version', 'title', 'assignee_id' )
			),
			InputFields::describe( NewsTips::get_fields() ),
			AuditGroup::Editorial,
			is_interactive_only: true,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is one already, or it is not allowed.
	 * @throws EditConflictException When somebody else has changed it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->tips->find( $input['tip_id'] );
		if ( $old['assignment_id'] ) {
			throw new ActionException( 'has_assignment', esc_html__( 'There is an assignment for this tip already.', 'pressylo' ), 409 );
		}
		if ( $old['lock_version'] !== $input['version'] ) {
			throw new EditConflictException( $old ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Data for the app, not text of a page.
		}
		$assignment = $this->actions->run(
			'assignments.create_assignment',
			array(
				'title'       => $input['title'],
				'brief'       => $input['brief'] ?? '',
				'assignee_id' => $input['assignee_id'],
			),
			$context->actor
		);
		$new        = $this->tips->update(
			$old,
			$input['version'],
			array(
				'assignment_id' => $assignment['id'],
				'status'        => 'used',
			)
		);
		$context->record_change( RecordChange::create( 'news_tip', $new['id'], NewsTips::name( $new['id'] ), array( 'assignment_id' => 0 ), array( 'assignment_id' => $new['assignment_id'] ) ) );
		return $this->tips->describe( $new );
	}
}
