<?php
/**
 * Action: confirm newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * With the link from the email.
 */
final class ConfirmSubscription extends Action {

	/**
	 * What is needed.
	 *
	 * @param Subscribers $subscribers Their rules.
	 */
	public function __construct( private readonly Subscribers $subscribers ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.confirm_subscription',
			__( 'Confirm newsletters', 'pressylo' ),
			__( 'A reader confirms with the link in the email.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'token' => InputFields::text( 100, 1 ) ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_public: true,
			calls_per_minute: 20
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the link is too old.
	 */
	public function run( array $input, ActionContext $context ): array {
		$found = $this->subscribers->confirm( $input['token'] );
		if ( ! $found ) {
			throw new ActionException( 'link_expired', esc_html__( 'This link does not work any more. Please sign up again.', 'pressylo' ), 410 );
		}
		$context->record_change( RecordChange::create( 'subscriber', $found['id'], __( 'A subscriber', 'pressylo' ), array(), array( 'status' => SubscriberRepository::ACTIVE ) ) );
		return array( 'is_done' => true );
	}
}
