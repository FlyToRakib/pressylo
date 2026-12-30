<?php
/**
 * Action: follow something no more.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the person who is signed in.
 */
final class UnfollowItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderFollowRepository $follows What they follow.
	 */
	public function __construct( private readonly ReaderFollowRepository $follows ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.unfollow_item',
			__( 'Unfollow', 'pressylo' ),
			__( 'Its new articles leave the own list "For you".', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'type' => InputFields::choice( ReaderFollowRepository::TYPES ),
					'id'   => InputFields::id(),
				)
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_audited: false,
			calls_per_minute: 60,
			is_interactive_only: true,
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->follows->remove( $context->actor->user_id, $input['type'], $input['id'] );
		return array( 'is_done' => true );
	}
}
