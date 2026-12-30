<?php
/**
 * Adds a webhook.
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
 * The answer shows its secret once.
 */
final class CreateWebhook extends Action {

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
			'api.create_webhook',
			__( 'Create a webhook', 'pressylo' ),
			__( 'Tells another program whenever something happens.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe( Webhooks::get_input_fields(), array( 'name', 'url', 'events' ) ),
			InputFields::describe( Webhooks::get_fields() + array( 'secret' => array( 'type' => 'string' ) ) ),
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
		list( $row, $secret ) = $this->webhooks->save( null, $input, 0, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'webhook', $row['id'], $row['name'], array(), array_intersect_key( $row, array_flip( array( 'url', 'events' ) ) ) ) );
		return Webhooks::describe( $row ) + array( 'secret' => $secret );
	}
}
