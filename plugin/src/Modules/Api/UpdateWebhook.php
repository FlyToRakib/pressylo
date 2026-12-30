<?php
/**
 * Changes a webhook.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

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
 * What is not sent stays as it is.
 */
final class UpdateWebhook extends Action {

	/**
	 * What is needed.
	 *
	 * @param Webhooks $webhooks Their rules.
	 */
	public function __construct( private readonly Webhooks $webhooks ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.update_webhook',
			__( 'Change a webhook', 'pressylo' ),
			__( 'Changes the address or the events, or switches it off.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe(
				array(
					'webhook_id' => InputFields::id(),
					'version'    => InputFields::id(),
				) + Webhooks::get_input_fields(),
				array( 'webhook_id', 'version' )
			),
			InputFields::describe( Webhooks::get_fields() ),
			AuditGroup::Security,
			is_interactive_only: true,
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When something is wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old         = $this->webhooks->find( $input['webhook_id'] );
		list( $row ) = $this->webhooks->save( $old, $input, $input['version'], $context->actor->user_id );
		$shown       = array_flip( array( 'name', 'url', 'events', 'status' ) );
		$context->record_change( RecordChange::create( 'webhook', $row['id'], $row['name'], array_intersect_key( $old, $shown ), array_intersect_key( $row, $shown ) ) );
		return Webhooks::describe( $row );
	}
}
