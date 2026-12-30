<?php
/**
 * A step of automations: calls a webhook.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\AutomationStep;
use Pressylo\Modules\Automations\StepContext;
use Pressylo\Modules\Automations\StepSkipped;
use Pressylo\Platform\Access\AccessScope;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The message has the name of the event, or "automation_time" when the clock
 * has begun it.
 */
final class CallWebhook extends AutomationStep {

	/**
	 * What is needed.
	 *
	 * @param WebhookRepository $webhooks All webhooks.
	 * @param WebhookMessage    $message  What is said.
	 * @param Webhooks          $rules    Sends later.
	 */
	public function __construct(
		private readonly WebhookRepository $webhooks,
		private readonly WebhookMessage $message,
		private readonly Webhooks $rules,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'call_webhook';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Call a webhook', 'pressylo' );
	}

	/**
	 * What the maker must be allowed to do.
	 */
	public function get_permission(): string {
		return 'manage_automations';
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array{label: string, kind: string, help?: string, choices?: list<array{value: string, label: string}>, is_required?: bool}>
	 */
	public function get_fields(): array {
		return array(
			'webhook' => array(
				'label'       => __( 'Webhook', 'pressylo' ),
				'kind'        => 'choice',
				'choices'     => array_map(
					static fn( array $row ): array => array(
						'value' => (string) $row['id'],
						'label' => $row['name'],
					),
					$this->webhooks->find_all()
				),
				'is_required' => true,
			),
		);
	}

	/**
	 * Does it.
	 *
	 * @param StepContext          $context  What has happened.
	 * @param array<string, mixed> $settings By name of the field.
	 * @return string One sentence about the result.
	 * @throws StepSkipped When the webhook is off.
	 */
	public function run( StepContext $context, array $settings ): string {
		$row = $this->webhooks->find( (int) $settings['webhook'], AccessScope::everything() );
		if ( ! $row || 'active' !== $row['status'] ) {
			throw new StepSkipped( esc_html__( 'This webhook is off.', 'pressylo' ) );
		}
		$this->rules->add( $row['id'], $this->message->create( '' === $context->event ? 'automation_time' : $context->event, $context->article_id ? array( 'article_id' => $context->article_id ) : array() ) );
		return __( 'The message is on its way.', 'pressylo' );
	}
}
