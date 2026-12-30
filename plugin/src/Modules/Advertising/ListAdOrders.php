<?php
/**
 * Show orders.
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
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class ListAdOrders extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdOrders          $orders The work.
	 * @param AdOrderRepository $rows   The orders.
	 */
	public function __construct(
		private readonly AdOrders $orders,
		private readonly AdOrderRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.list_ad_orders',
			__( 'Show orders', 'pressylo' ),
			__( 'Lists what was sold to advertisers.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'status'        => InputFields::choice( array_column( OrderStatus::cases(), 'value' ) ),
						'advertiser_id' => InputFields::id(),
						'search'        => InputFields::text( 100 ),
					)
				),
				array()
			),
			InputFields::describe_page( AdOrders::get_fields() )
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
		$page = $this->rows->list( $context->scope, ListQuery::from_input( $input ) );
		$rows = array_column( $this->orders->describe_many( $page->rows ), null, 'id' );
		return $page->to_output( static fn( array $row ): array => $rows[ $row['id'] ] );
	}
}
