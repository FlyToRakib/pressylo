<?php
/**
 * Marks my notifications as read.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Then no push and no email follows.
 */
final class MarkNotificationsRead extends Action {

	/**
	 * What is needed.
	 *
	 * @param NotificationRepository $notifications The messages.
	 */
	public function __construct( private readonly NotificationRepository $notifications ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.mark_notifications_read',
			__( 'Mark notifications as read', 'pressylo' ),
			__( 'Marks some or all of your notifications as read.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'ids' => InputFields::ids( 200 ) ), array() ),
			InputFields::describe( array( 'unread_count' => array( 'type' => 'integer' ) ) ),
			is_audited: false,
			is_interactive_only: true,
			is_about_own_account: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Which ones, or none for all.
	 * @param ActionContext        $context Who is asking.
	 * @return array{unread_count: int}
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->notifications->mark_read( $context->actor->user_id, $input['ids'] );
		return array( 'unread_count' => $this->notifications->count_unread( $context->actor->user_id ) );
	}
}
