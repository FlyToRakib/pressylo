<?php
/**
 * Open an order.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class GetAdOrder extends Action {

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
			'advertising.get_ad_order',
			__( 'Open an order', 'pressylo' ),
			__( 'Shows an order with its lines and what was billed.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				array(
					'order_id' => InputFields::id(),
				)
			),
			InputFields::describe( AdOrders::get_all_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->orders->describe( $this->orders->find( $input['order_id'], $context->scope ) );
	}
}
