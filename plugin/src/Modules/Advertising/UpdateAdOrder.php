<?php
/**
 * Change an order.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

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
 * Part of advertising.
 */
final class UpdateAdOrder extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdOrders $orders The work.
	 */
	public function __construct( private readonly AdOrders $orders ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.update_ad_order',
			__( 'Change an order', 'pressylo' ),
			__( 'Changes an order. What is not sent stays as it is.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe(
				array(
					'order_id' => InputFields::id(),
					'version'  => InputFields::id(),
				) + InputFields::make_optional( array_diff_key( AdOrders::get_input_fields(), array( 'advertiser_id' => true ) ) ),
				array( 'order_id', 'version' )
			),
			InputFields::describe( AdOrders::get_all_fields() ),
			AuditGroup::Money
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was cancelled.
	 */
	public function run( array $input, ActionContext $context ): array {
		$order = $this->orders->find( $input['order_id'], $context->scope );
		if ( OrderStatus::Cancelled->value === $order['status'] ) {
			throw new ActionException( 'wrong_state', esc_html__( 'This order was cancelled.', 'pressylo' ), 409 );
		}
		return $this->orders->save( $input, $order, $context );
	}
}
