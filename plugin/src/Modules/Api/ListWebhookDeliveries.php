<?php
/**
 * Lists what was sent.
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
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the answer of the other side, but only its number.
 */
final class ListWebhookDeliveries extends Action {

	/**
	 * What is needed.
	 *
	 * @param WebhookDeliveryRepository $deliveries What was sent.
	 */
	public function __construct( private readonly WebhookDeliveryRepository $deliveries ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'api.list_webhook_deliveries',
			__( 'List messages of webhooks', 'pressylo' ),
			__( 'Lists what was sent in the last 30 days.', 'pressylo' ),
			ActionEffect::Read,
			'manage_api',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'webhook_id' => InputFields::id(),
						'status'     => InputFields::choice( array( 'waiting', 'done', 'failed' ) ),
					)
				),
				array()
			),
			InputFields::describe_page( self::get_fields() ),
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
		return $this->deliveries->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output(
			static fn( array $row ): array => array(
				'id'            => $row['id'],
				'webhook_id'    => $row['webhook_id'],
				'event'         => $row['event'],
				'status'        => $row['status'],
				'attempt_count' => $row['attempt_count'],
				'response_code' => $row['response_code'],
				'problem'       => $row['problem'],
				'message'       => (string) wp_json_encode( $row['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
				'next_try_at'   => Moment::format( $row['next_try_at'] ),
				'created_at'    => Moment::format( $row['created_at'] ),
			)
		);
	}

	/**
	 * Fields of one message.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'            => $number,
			'webhook_id'    => $number,
			'event'         => $text,
			'status'        => InputFields::choice( array( 'waiting', 'done', 'failed' ) ),
			'attempt_count' => $number,
			'response_code' => $number,
			'problem'       => $text,
			'message'       => $text,
			'next_try_at'   => $text,
			'created_at'    => $text,
		);
	}
}
