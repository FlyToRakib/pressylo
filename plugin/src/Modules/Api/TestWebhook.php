<?php
/**
 * Sends a test.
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It waits for the answer, so a person sees at once whether it works.
 */
final class TestWebhook extends Action {

	/**
	 * What is needed.
	 *
	 * @param Webhooks       $webhooks Their rules.
	 * @param WebhookSender  $sender   Sends.
	 * @param WebhookMessage $message  What is said.
	 */
	public function __construct(
		private readonly Webhooks $webhooks,
		private readonly WebhookSender $sender,
		private readonly WebhookMessage $message,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.test_webhook',
			__( 'Send a test to a webhook', 'pressylo' ),
			__( 'Sends the event "webhook_tested" now.', 'pressylo' ),
			ActionEffect::Write,
			'manage_api',
			InputFields::describe( array( 'webhook_id' => InputFields::id() ) ),
			InputFields::describe(
				array(
					'is_ok'   => InputFields::flag(),
					'code'    => array( 'type' => 'integer' ),
					'problem' => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Security,
			is_audited: false,
			is_interactive_only: true,
			calls_per_minute: 10,
			saves_itself: true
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- The test is the same for everybody.
		list( $code, $problem ) = $this->sender->send( $this->webhooks->find( $input['webhook_id'] ), $this->message->create( 'webhook_tested', array() ) );
		return array(
			'is_ok'   => '' === $problem,
			'code'    => $code,
			'problem' => $problem,
		);
	}
}
