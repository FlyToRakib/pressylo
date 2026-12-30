<?php
/**
 * Action: give a news tip to somebody.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only to people who may see tips.
 */
final class AssignNewsTip extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsTips $tips   Their rules.
	 * @param Policy   $policy Rights.
	 */
	public function __construct(
		private readonly NewsTips $tips,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'news_tips.assign_news_tip',
			__( 'Give a news tip to somebody', 'pressylo' ),
			__( 'Says who looks after a news tip. Only people who may see tips can be chosen.', 'pressylo' ),
			ActionEffect::Write,
			'view_news_tips',
			InputFields::describe(
				array(
					'tip_id'  => InputFields::id(),
					'version' => InputFields::id(),
					'user_id' => InputFields::id(),
				)
			),
			InputFields::describe( NewsTips::get_fields() ),
			AuditGroup::Editorial,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When this person may not see tips.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->tips->find( $input['tip_id'] );
		if ( ! get_userdata( $input['user_id'] ) || ! $this->policy->can( Actor::for_user( $input['user_id'], Surface::Newsroom ), 'view_news_tips' ) ) {
			throw ActionException::invalid_input( array( 'user_id' => esc_html__( 'This person may not see news tips.', 'pressylo' ) ) );
		}
		$new = $this->tips->update(
			$old,
			$input['version'],
			array(
				'assigned_to' => $input['user_id'],
				'status'      => 'new' === $old['status'] ? 'open' : $old['status'],
			)
		);
		$context->record_change( RecordChange::create( 'news_tip', $new['id'], NewsTips::name( $new['id'] ), array( 'assigned_to' => $old['assigned_to'] ), array( 'assigned_to' => $new['assigned_to'] ) ) );
		return $this->tips->describe( $new );
	}
}
