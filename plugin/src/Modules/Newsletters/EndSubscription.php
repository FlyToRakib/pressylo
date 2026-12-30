<?php
/**
 * Action: leave a newsletter.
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
 * With the link that stands in every issue.
 */
final class EndSubscription extends Action {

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
			'newsletters.end_subscription',
			__( 'Leave a newsletter', 'pressylo' ),
			__( 'A reader leaves one newsletter or all of them, with the link in an email.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'token'         => InputFields::text( 100, 1 ),
					'is_everything' => array( 'default' => false ) + InputFields::flag(),
				),
				array( 'token' )
			),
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
	 * @throws ActionException When the link is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$id = $this->subscribers->leave( $input['token'], $input['is_everything'] );
		if ( ! $id ) {
			throw new ActionException( 'link_expired', esc_html__( 'This link does not work. Please use the one in the newest issue.', 'pressylo' ), 410 );
		}
		$context->record_change( RecordChange::create( 'subscriber', $id, __( 'A subscriber', 'pressylo' ), array(), array( 'status' => SubscriberRepository::LEFT ) ) );
		return array( 'is_done' => true );
	}
}
