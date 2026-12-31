<?php
/**
 * Show the price list.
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
 * Prices of places and of everything else that is sold.
 */
final class GetRateCard extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdSlots    $slots    Places with their usual price.
	 * @param AdSettings $settings All other prices.
	 */
	public function __construct(
		private readonly AdSlots $slots,
		private readonly AdSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_rate_card',
			__( 'Show the price list', 'pressylo' ),
			__( 'Shows prices of ads, sponsored articles, notices and other products, with discounts.', 'pressylo' ),
			ActionEffect::Read,
			'manage_own_orders',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'currency'  => array( 'type' => 'string' ),
					'prices'    => InputFields::describe_list( AdSettings::get_price_fields() ),
					'discounts' => InputFields::describe_list( AdSettings::get_discount_fields() ),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Every seller has the same prices.
		$settings = $this->settings->read();
		$places   = array_filter( $this->slots->get_all(), static fn( array $slot ): bool => $slot['is_active'] && $slot['rate_amount'] > 0 );
		return array(
			'currency'  => $settings['currency'],
			'prices'    => array(
				...array_values(
					array_map(
						static fn( array $slot ): array => array(
							'line_type'   => OrderLineType::Campaign->value,
							'label'       => $slot['name'],
							'price_model' => $slot['rate_model'],
							'unit_amount' => $slot['rate_amount'],
						),
						$places
					)
				),
				...$settings['prices'],
			),
			'discounts' => $settings['discounts'],
		);
	}
}
