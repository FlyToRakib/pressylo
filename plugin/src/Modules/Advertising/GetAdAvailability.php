<?php
/**
 * Show free places.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Part of advertising.
 */
final class GetAdAvailability extends Action {

	private const MOST_DAYS = 100;

	/**
	 * What is needed.
	 *
	 * @param CampaignSlotRepository $places      What is booked.
	 * @param AdSlots                $slots       All places.
	 * @param Advertisers            $advertisers Names.
	 * @param AdRooms                $rooms       Finds days with too much.
	 */
	public function __construct(
		private readonly CampaignSlotRepository $places,
		private readonly AdSlots $slots,
		private readonly Advertisers $advertisers,
		private readonly AdRooms $rooms,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'advertising.get_ad_availability',
			__( 'Show free places', 'pressylo' ),
			__( 'Shows which campaigns hold which place in some days, and where more is sold than there is room for.', 'pressylo' ),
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
							'first_day'       => array( 'type' => 'string' ),
							'last_day'        => array( 'type' => 'string' ),
						)
					),
					'rooms'    => InputFields::describe_list(
						array(
							'slot_key'        => array( 'type' => 'string' ),
							'usual_views'     => array( 'type' => array( 'integer', 'null' ) ),
							'overbooked_days' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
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
	 * @throws ActionException When the days are wrong.
	 */
	public function run( array $input, ActionContext $context ): array {
		$days = ( strtotime( $input['until'] ) - strtotime( $input['from'] ) ) / DAY_IN_SECONDS;
		if ( $days < 0 || $days >= self::MOST_DAYS ) {
			/* translators: %d: number of days. */
			throw ActionException::invalid_input( array( 'until' => esc_html( sprintf( __( 'Please choose a time of at most %d days.', 'pressylo' ), self::MOST_DAYS ) ) ) );
		}
		$rows  = $this->places->find_bookings( array_keys( $this->slots->get_all() ), get_gmt_from_date( "{$input['from']} 00:00:00" ), get_gmt_from_date( "{$input['until']} 23:59:59" ) );
		$names = $this->advertisers->get_names( array_column( $rows, 'advertiser_id' ) );
		// AI only has to know what is taken. Who our customers are leaves the house to nobody.
		$is_for_ai = in_array( $context->actor->surface, array( Surface::Ai, Surface::Mcp ), true );
		return array(
			'bookings' => array_map(
				static fn( array $row ): array => array_combine( array( 'first_day', 'last_day' ), AdRooms::find_days( $row, $input['from'], $input['until'] ) ) + array(
					'slot_key'        => $row['slot_key'],
					'campaign_id'     => $row['id'],
					'name'            => $is_for_ai ? '' : $row['name'],
					'advertiser_name' => $is_for_ai ? '' : $names[ $row['advertiser_id'] ] ?? '',
					'status'          => $row['status'],
					'starts_at'       => $row['starts_at'],
					'ends_at'         => $row['ends_at'],
				),
				$rows
			),
			'rooms'    => $this->rooms->find( $this->slots->get_all(), $rows, $input['from'], $input['until'] ),
		);
	}
}
