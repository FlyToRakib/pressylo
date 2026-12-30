<?php
/**
 * Cancel an order.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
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
 * Part of advertising.
 */
final class CancelAdOrder extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdOrders           $orders    The work.
	 * @param AdOrderRepository  $rows      Saves it.
	 * @param CampaignRepository $running   Its campaigns.
	 * @param Campaigns          $campaigns Ends them.
	 */
	public function __construct(
		private readonly AdOrders $orders,
		private readonly AdOrderRepository $rows,
		private readonly CampaignRepository $running,
		private readonly Campaigns $campaigns,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.cancel_ad_order',
			__( 'Cancel an order', 'pressylo' ),
			__( 'Cancels an order and ends its campaigns. What was delivered can still be billed.', 'pressylo' ),
			ActionEffect::Write,
			'manage_campaigns',
			InputFields::describe(
				array(
					'order_id' => InputFields::id(),
					'version'  => InputFields::id(),
				)
			),
			InputFields::describe( AdOrders::get_all_fields() ),
			AuditGroup::Money,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was cancelled already.
	 */
	public function run( array $input, ActionContext $context ): array {
		$order = $this->orders->find( $input['order_id'], $context->scope );
		if ( OrderStatus::Cancelled->value === $order['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This order was cancelled.', 'pressylo' ), 409 );
		}
		$this->rows->update( $order['id'], array( 'status' => OrderStatus::Cancelled->value ), $input['version'] );
		$context->record_change( RecordChange::create( 'ad_order', $order['id'], $order['order_number'], array( 'status' => $order['status'] ), array( 'status' => OrderStatus::Cancelled->value ) ) );
		foreach ( $this->running->find_for_order( $order['id'] ) as $campaign ) {
			$this->campaigns->change_status( $campaign, $campaign['lock_version'], CampaignStatus::Ended, 'order', $context );
		}
		return $this->orders->describe( $this->orders->find( $order['id'], AccessScope::everything() ) );
	}
}
