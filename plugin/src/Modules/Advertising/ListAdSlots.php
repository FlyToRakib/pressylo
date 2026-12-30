<?php
/**
 * Show places for ads.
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
final class ListAdSlots extends Action {

	/**
	 * What is needed.
	 *
	 * @param AdSlots    $slots    All places.
	 * @param AdSettings $settings Currency of the prices.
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
			'advertising.list_ad_slots',
			__( 'Show places for ads', 'pressylo' ),
			__( 'Lists all places for ads with their sizes and prices.', 'pressylo' ),
			ActionEffect::Read,
			'view_own_campaigns',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'slots'          => InputFields::describe_list( AdSlots::get_fields() ),
					'standard_sizes' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'currency'       => array( 'type' => 'string' ),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Everybody gets all of them.
		return array(
			'slots'          => array_values( $this->slots->get_all() ),
			'standard_sizes' => AdSize::STANDARD,
			'currency'       => $this->settings->read()['currency'],
		);
	}
}
