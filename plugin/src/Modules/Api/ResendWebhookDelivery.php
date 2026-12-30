<?php
/**
 * Sends a message again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Jobs\JobRunner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the same number, so the other side knows it.
 */
final class ResendWebhookDelivery extends Action {

	/**
	 * What is needed.
	 *
	 * @param WebhookDeliveryRepository $deliveries What was sent.
	 * @param JobRunner                 $jobs       The background.
	 */
	public function __construct(
		private readonly WebhookDeliveryRepository $deliveries,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.resend_webhook_delivery',
			__( 'Send a message of a webhook again', 'pressylo' ),
			__( 'Tries a message again now.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe( array( 'delivery_id' => InputFields::id() ) ),
			InputFields::describe( array( 'delivery_id' => InputFields::id() ) ),
			AuditGroup::Security,
			is_audited: false,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such message.
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may do it.
		$row = $this->deliveries->find( $input['delivery_id'], AccessScope::everything() ) ?? throw ActionException::not_found();
		$this->deliveries->update(
			$row['id'],
			array(
				'status'        => 'waiting',
				'attempt_count' => 0,
				'next_try_at'   => gmdate( 'Y-m-d H:i:s' ),
			),
			$row['lock_version']
		);
		$this->jobs->add_once( SendWebhooksJob::KEY );
		return array( 'delivery_id' => $row['id'] );
	}
}
