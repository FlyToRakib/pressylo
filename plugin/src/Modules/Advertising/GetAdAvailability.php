<?php
/**
 * Show free places.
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
final class GetAdAvailability extends Action {

	/**
	 * What is needed.
	 *
	 * @param CampaignSlotRepository $places      What is booked.
	 * @param AdSlots                $slots       All places.
	 * @param Advertisers            $advertisers Names.
	 */
	public function __construct(
		private readonly CampaignSlotRepository $places,
		private readonly AdSlots $slots,
		private readonly Advertisers $advertisers,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_ad_availability',
			__( 'Show free places', 'pressylo' ),
			__( 'Shows which campaigns hold which place in some days.', 'pressylo' ),
			ActionEffect::Read,
			'manage_own_orders',
			InputFields::describe(
				array(
					'from'  => InputFields::day(),
					'until' => InputFields::day(),
				)
			),
			InputFields::describe(
				array(
					'bookings' => InputFields::describe_list(
						array(
							'slot_key'        => array( 'type' => 'string' ),
							'campaign_id'     => array( 'type' => 'integer' ),
							'name'            => array( 'type' => 'string' ),
							'advertiser_name' => array( 'type' => 'string' ),
							'status'          => InputFields::choice( array_column( CampaignStatus::cases(), 'value' ) ),
							'starts_at'       => array( 'type' => 'string' ),
							'ends_at'         => array( 'type' => array( 'string', 'null' ) ),
						)
					),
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Every seller must see what is taken.
		$rows  = $this->places->find_bookings( array_keys( $this->slots->get_all() ), get_gmt_from_date( "{$input['from']} 00:00:00" ), get_gmt_from_date( "{$input['until']} 23:59:59" ) );
		$names = $this->advertisers->get_names( array_column( $rows, 'advertiser_id' ) );
		return array(
			'bookings' => array_map(
				static fn( array $row ): array => array(
					'slot_key'        => $row['slot_key'],
					'campaign_id'     => $row['id'],
					'name'            => $row['name'],
					'advertiser_name' => $names[ $row['advertiser_id'] ] ?? '',
					'status'          => $row['status'],
					'starts_at'       => $row['starts_at'],
					'ends_at'         => $row['ends_at'],
				),
				$rows
			),
		);
	}
}
