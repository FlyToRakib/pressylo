<?php
/**
 * Lists webhooks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\PublicEvent;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Events\Events;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With all events that can be chosen.
 */
final class ListWebhooks extends Action {

	/**
	 * What is needed.
	 *
	 * @param WebhookRepository   $webhooks   All webhooks.
	 * @param ExtensionRegistries $registries Events.
	 */
	public function __construct(
		private readonly WebhookRepository $webhooks,
		private readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.list_webhooks',
			__( 'List webhooks', 'pressylo' ),
			__( 'Lists the addresses that get messages, without their secrets.', 'pressylo' ),
			ActionEffect::Read,
			'manage_api',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'webhooks' => InputFields::describe_list( Webhooks::get_fields() ),
					'events'   => InputFields::describe_list(
						array(
							'key'   => array( 'type' => 'string' ),
							'label' => array( 'type' => 'string' ),
						)
					),
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return array(
			'webhooks' => array_map( Webhooks::describe( ... ), $this->webhooks->find_all() ),
			'events'   => array_map(
				static fn( PublicEvent $event ): array => array(
					'key'   => $event->key,
					'label' => $event->label,
				),
				array_values( $this->registries->public_events->get_all() )
			),
		);
	}
}
