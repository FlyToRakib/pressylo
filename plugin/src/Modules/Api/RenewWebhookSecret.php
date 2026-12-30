<?php
/**
 * Gives a webhook a new secret.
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
 * Messages are signed with both secrets for one day.
 */
final class RenewWebhookSecret extends Action {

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
			'api.renew_webhook_secret',
			__( 'Renew the secret of a webhook', 'pressylo' ),
			__( 'Makes a new secret. The old one is valid for 24 more hours.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe( array( 'webhook_id' => InputFields::id() ) ),
			InputFields::describe( array( 'secret' => array( 'type' => 'string' ) ) ),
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
	 * @throws ActionException When there is no such webhook.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row    = $this->webhooks->find( $input['webhook_id'] );
		$secret = $this->webhooks->renew_secret( $row );
		$context->record_change( RecordChange::create( 'webhook', $row['id'], $row['name'], array(), array( 'has_new_secret' => true ) ) );
		return array( 'secret' => $secret );
	}
}
