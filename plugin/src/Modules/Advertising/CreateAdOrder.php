<?php
/**
 * Add an order.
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
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class CreateAdOrder extends Action {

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
			'advertising.create_ad_order',
			__( 'Add an order', 'pressylo' ),
			__( 'Writes down what was sold to an advertiser.', 'pressylo' ),
			ActionEffect::Write,
			'manage_own_orders',
			InputFields::describe( AdOrders::get_input_fields(), array( 'advertiser_id' ) ),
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
	 */
	public function run( array $input, ActionContext $context ): array {
		return $this->orders->save( $input, null, $context );
	}
}
