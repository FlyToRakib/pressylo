<?php
/**
 * Deletes a webhook.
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
 * Messages that wait are deleted with it.
 */
final class DeleteWebhook extends Action {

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
			'api.delete_webhook',
			__( 'Delete a webhook', 'pressylo' ),
			__( 'The address gets no messages any more.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_api',
			InputFields::describe( array( 'webhook_id' => InputFields::id() ) ),
			InputFields::describe( array( 'webhook_id' => InputFields::id() ) ),
			AuditGroup::Security,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such webhook.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->webhooks->find( $input['webhook_id'] );
		$this->webhooks->delete( $row['id'] );
		$context->record_change( RecordChange::create( 'webhook', $row['id'], $row['name'], array( 'url' => $row['url'] ), array() ) );
		return array( 'webhook_id' => $row['id'] );
	}
}
