<?php
/**
 * What is shown when and where.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use DateTimeImmutable;
use DateTimeZone;
use Pressylo\Modules\Analytics\VisitCounting;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A campaign goes from draft over running and paused to its end. Then it stays
 * as it is, because an invoice may depend on it.
 */
final class Campaigns {

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository     $campaigns   The campaigns.
	 * @param CampaignSlotRepository $places      Where they are shown.
	 * @param CreativeRepository     $creatives   Their ads.
	 * @param Advertisers            $advertisers Who pays.
	 * @param AdSlots                $slots       All places.
	 * @param VisitCounting          $counting    Whether views and clicks are counted.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly CampaignSlotRepository $places,
		private readonly CreativeRepository $creatives,
		private readonly Advertisers $advertisers,
		private readonly AdSlots $slots,
		private readonly VisitCounting $counting,
	) {
	}

	/**
	 * A campaign.
	 *
	 * @param int         $id    Its id.
	 * @param AccessScope $scope What the person may see.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id, AccessScope $scope ): array {
		return $this->campaigns->find( $id, $scope ) ?? throw ActionException::not_found();
	}

	/**
	 * Fields that a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		$number = static fn( int $most, int $usual = 0 ): array => array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => $most,
			'default' => $usual,
		);
		$moment = array(
			'type'      => 'string',
			'maxLength' => 20,
			'default'   => '',
		);
		return array(
			'name'            => InputFields::text( 190, 1 ),
			'advertiser_id'   => InputFields::id( 0 ),
			'priority_tier'   => array( 'default' => PriorityTier::Standard->value ) + InputFields::choice( array_column( PriorityTier::cases(), 'value' ) ),
			'price_model'     => array( 'default' => PriceModel::Fixed->value ) + InputFields::choice( array_column( PriceModel::cases(), 'value' ) ),
			'unit_amount'     => $number( 100000000000 ),
			'starts_at'       => $moment,
			'ends_at'         => $moment,
			'impression_goal' => $number( 1000000000 ),
			'click_goal'      => $number( 1000000000 ),
			'budget_amount'   => $number( 100000000000 ),
			'daily_limit'     => $number( 100000000 ),
			'is_even'         => array( 'default' => true ) + InputFields::flag(),
			'weight'          => array( 'minimum' => 1 ) + $number( 100, 10 ),
			'frequency_cap'   => $number( 50 ),
			'targeting'       => Targeting::describe(),
			'slot_keys'       => array(
				'type'        => 'array',
				'items'       => InputFields::text( 60, 1 ),
				'maxItems'    => 50,
				'uniqueItems' => true,
				'default'     => array(),
			),
		);
	}

	/**
	 * Checks what a person filled in.
	 *
	 * @param array<string, mixed> $input   Fields of get_input_fields(). What is missing stays.
	 * @param array<string, mixed> $before  The campaign, or the usual values of a new one.
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed> Values for the table.
	 * @throws ActionException When something is wrong.
	 */
	public function read( array $input, array $before, ActionContext $context ): array {
		$values = array_intersect_key( $input, array_diff_key( self::get_input_fields(), array( 'slot_keys' => true ) ) );
		if ( isset( $values['name'] ) ) {
			$values['name'] = sanitize_text_field( $values['name'] );
			if ( '' === $values['name'] ) {
				throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
			}
		}
		foreach ( array( 'starts_at', 'ends_at' ) as $field ) {
			if ( isset( $values[ $field ] ) ) {
				$values[ $field ] = self::read_moment( $values[ $field ], $field );
			}
		}
		if ( array_key_exists( 'starts_at', $values ) && null === $values['starts_at'] ) {
			$values['starts_at'] = gmdate( 'Y-m-d H:i:s' );
		}
		if ( isset( $values['targeting'] ) ) {
			$values['targeting'] = Targeting::clean( $values['targeting'] );
		}
		$after = $values + $before;
		if ( null !== $after['ends_at'] && $after['ends_at'] <= $after['starts_at'] ) {
			throw ActionException::invalid_input( array( 'ends_at' => esc_html__( 'The end must be after the start.', 'pressylo' ) ) );
		}
		$tier    = PriorityTier::from( $after['priority_tier'] );
		$is_sold = in_array( $tier, array( PriorityTier::Sponsorship, PriorityTier::Standard ), true );
		if ( $is_sold && ! $after['advertiser_id'] ) {
			throw ActionException::invalid_input( array( 'advertiser_id' => esc_html__( 'Please choose who pays for it.', 'pressylo' ) ) );
		}
		if ( ! $is_sold && ! $context->scope->is_everything ) {
			throw ActionException::invalid_input( array( 'priority_tier' => esc_html__( 'Only the advertising manager can do this.', 'pressylo' ) ) );
		}
		if ( isset( $values['advertiser_id'] ) && $values['advertiser_id'] ) {
			$values['sales_user_id'] = $this->advertisers->find( $values['advertiser_id'], $context->scope )['sales_user_id'];
		}
		return $values;
	}

	/**
	 * A moment in UTC as the app sends it.
	 *
	 * @param string $text  E.g. "2027-01-15 08:00:00". Empty for none.
	 * @param string $field Its name.
	 * @throws ActionException When it is no moment.
	 */
	private static function read_moment( string $text, string $field ): ?string {
		if ( '' === $text ) {
			return null;
		}
		// Forms send it with a T in the middle and a Z at the end.
		$text   = rtrim( str_replace( 'T', ' ', $text ), 'Z' );
		$moment = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $text, new DateTimeZone( 'UTC' ) );
		if ( ! $moment || $moment->format( 'Y-m-d H:i:s' ) !== $text ) {
			throw ActionException::invalid_input( array( $field => esc_html__( 'Please enter day and time.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A name from the code.
		}
		return $text;
	}

	/**
	 * Saves the places of a campaign.
	 *
	 * @param array<string, mixed> $row  The campaign.
	 * @param list<string>         $keys Places.
	 * @throws ActionException When one does not exist or is sold already.
	 */
	public function save_places( array $row, array $keys ): void {
		$slots = $this->slots->get_all();
		foreach ( $keys as $key ) {
			if ( ! isset( $slots[ $key ] ) ) {
				throw ActionException::invalid_input( array( 'slot_keys' => esc_html__( 'One of these places does not exist any more.', 'pressylo' ) ) );
			}
		}
		$this->places->replace( $row['id'], $keys );
		$this->check_bookings( $row, $keys );
	}

	/**
	 * Two people cannot sell a place for one advertiser twice.
	 *
	 * @param array<string, mixed> $row  The campaign with its new dates.
	 * @param list<string>         $keys Its places.
	 * @throws ActionException When somebody else has it.
	 */
	public function check_bookings( array $row, array $keys ): void {
		if ( ! $row['advertiser_id'] || CampaignStatus::Ended->value === $row['status'] ) {
			return;
		}
		$slots    = $this->slots->get_all();
		$alone    = array_values( array_filter( $keys, static fn( string $key ): bool => $slots[ $key ]['is_exclusive'] ?? false ) );
		$bookings = $this->places->find_bookings( $alone, $row['starts_at'], $row['ends_at'] ?? '2099-12-31 00:00:00' );
		foreach ( $bookings as $booking ) {
			if ( $booking['id'] !== $row['id'] && $booking['advertiser_id'] !== $row['advertiser_id'] ) {
				/* translators: 1: name of a place, 2: name of a campaign. */
				throw ActionException::invalid_input( array( 'slot_keys' => esc_html( sprintf( __( '"%1$s" belongs to one advertiser at a time, and "%2$s" has it in these days.', 'pressylo' ), $slots[ $booking['slot_key'] ]['name'], $booking['name'] ) ) ) );
			}
		}
	}

	/**
	 * What still keeps a campaign from running.
	 *
	 * @param array<string, mixed> $row The campaign.
	 * @return list<string> Sentences. Empty when it can start.
	 */
	public function find_problems( array $row ): array {
		$problems = array();
		$keys     = $this->places->find_for_campaigns( array( $row['id'] ) )[ $row['id'] ];
		$ready    = $this->creatives->find_approved( array( $row['id'] ) )[ $row['id'] ];
		$slots    = $this->slots->get_all();
		if ( ! array_filter( $keys, static fn( string $key ): bool => $slots[ $key ]['is_active'] ?? false ) ) {
			$problems[] = __( 'Choose at least one place that is in use.', 'pressylo' );
		}
		if ( ! $ready ) {
			$problems[] = __( 'It has no approved ad yet.', 'pressylo' );
		}
		if ( null !== $row['ends_at'] && $row['ends_at'] <= gmdate( 'Y-m-d H:i:s' ) ) {
			$problems[] = __( 'Its last day is over.', 'pressylo' );
		}
		if ( ( PriceModel::Fixed->value !== $row['price_model'] || $row['impression_goal'] || $row['click_goal'] || $row['daily_limit'] ) && ! $this->counting->is_on() ) {
			$problems[] = __( 'It needs counted views or clicks, but counting is off. Switch it on in the settings, or sell it for a fixed price without a goal.', 'pressylo' );
		}
		if ( PriceModel::Fixed->value !== $row['price_model'] && ! $row['impression_goal'] && ! $row['click_goal'] && ! $row['budget_amount'] && null === $row['ends_at'] ) {
			$problems[] = __( 'Enter an end, a goal or a budget.', 'pressylo' );
		}
		return $problems;
	}

	/**
	 * Changes the state of a campaign.
	 *
	 * @param array<string, mixed> $row     The campaign.
	 * @param int                  $version What the person has seen.
	 * @param CampaignStatus       $status  The new state.
	 * @param string               $reason  Why it ended: "person", "date", "goal", "budget" or "order".
	 * @param ActionContext        $context Who wants it.
	 * @return array<string, mixed> What describe() says.
	 */
	public function change_status( array $row, int $version, CampaignStatus $status, string $reason, ActionContext $context ): array {
		$is_running = CampaignStatus::Running === $status;
		$changes    = array(
			'status'      => $status->value,
			'stopped_at'  => $is_running ? null : gmdate( 'Y-m-d H:i:s' ),
			'stop_reason' => $is_running ? '' : $reason,
		);
		$this->campaigns->update( $row['id'], $changes, $version );
		$context->record_change( RecordChange::create( 'ad_campaign', $row['id'], $row['name'], array( 'status' => $row['status'] ), array( 'status' => $status->value ) ) );
		$event = match ( $status ) {
			CampaignStatus::Running => 'campaign_started',
			CampaignStatus::Ended   => 'campaign_ended',
			default                 => 'campaign_paused',
		};
		$context->raise_event(
			$event,
			array(
				'campaign_id' => $row['id'],
				'reason'      => $reason,
			)
		);
		return $this->describe( $this->find( $row['id'], AccessScope::everything() ) );
	}

	/**
	 * Schema of a campaign.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'                    => $number,
			'version'               => $number,
			'status'                => InputFields::choice( array_column( CampaignStatus::cases(), 'value' ) ),
			'is_waiting_for_start'  => InputFields::flag(),
			'stop_reason'           => $text,
			'advertiser_name'       => $text,
			'order_id'              => $number,
			'delivered_impressions' => $number,
			'delivered_clicks'      => $number,
			'percent'               => array( 'type' => array( 'integer', 'null' ) ),
			'creative_counts'       => InputFields::describe( array_fill_keys( array_column( CreativeStatus::cases(), 'value' ), $number ) ),
			'problems'              => array(
				'type'  => 'array',
				'items' => $text,
			),
			'ends_at'               => array( 'type' => array( 'string', 'null' ) ),
			'targeting'             => InputFields::describe( array_map( static fn( array $field ): array => array_diff_key( $field, array( 'default' => true ) ), Targeting::describe()['properties'] ) ),
		) + InputFields::make_optional( self::get_input_fields() );
	}

	/**
	 * What people see of one campaign.
	 *
	 * @param array<string, mixed> $row The campaign.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		return array( 'problems' => CampaignStatus::Ended->value === $row['status'] ? array() : $this->find_problems( $row ) ) + $this->describe_many( array( $row ) )[0];
	}

	/**
	 * What people see of several campaigns.
	 *
	 * @param list<array<string, mixed>> $rows The campaigns.
	 * @return list<array<string, mixed>>
	 */
	public function describe_many( array $rows ): array {
		$ids    = array_column( $rows, 'id' );
		$keys   = $this->places->find_for_campaigns( $ids );
		$counts = $this->creatives->count_for_campaigns( $ids );
		$names  = $this->advertisers->get_names( array_column( $rows, 'advertiser_id' ) );
		$empty  = array_fill_keys( array_keys( Targeting::describe()['properties'] ), array() );
		return array_map(
			static fn( array $row ): array => array(
				'version'              => $row['lock_version'],
				'is_waiting_for_start' => CampaignStatus::Running->value === $row['status'] && $row['starts_at'] > gmdate( 'Y-m-d H:i:s' ),
				'advertiser_name'      => $names[ $row['advertiser_id'] ] ?? '',
				'percent'              => self::get_percent( $row ),
				'creative_counts'      => $counts[ $row['id'] ],
				'problems'             => array(),
				'targeting'            => $row['targeting'] + $empty,
				'slot_keys'            => $keys[ $row['id'] ],
			) + array_intersect_key( $row, self::get_fields() ),
			$rows
		);
	}

	/**
	 * Why a campaign ends now.
	 *
	 * @param array<string, mixed> $row The campaign.
	 * @return string "goal", "date" or "person".
	 */
	public static function find_end_reason( array $row ): string {
		return match ( true ) {
			100 === self::get_percent( $row )                                    => 'goal',
			null !== $row['ends_at'] && $row['ends_at'] <= gmdate( 'Y-m-d H:i:s' ) => 'date',
			default                                                             => 'person',
		};
	}

	/**
	 * How much of the goal was delivered. Null without a goal.
	 *
	 * @param array<string, mixed> $row The campaign.
	 */
	public static function get_percent( array $row ): ?int {
		$parts = array();
		if ( $row['impression_goal'] ) {
			$parts[] = $row['delivered_impressions'] / $row['impression_goal'];
		}
		if ( $row['click_goal'] ) {
			$parts[] = $row['delivered_clicks'] / $row['click_goal'];
		}
		if ( $row['budget_amount'] && PriceModel::Fixed->value !== $row['price_model'] ) {
			$parts[] = self::get_spent_amount( $row ) / $row['budget_amount'];
		}
		return $parts ? min( 100, (int) floor( 100 * max( $parts ) ) ) : null;
	}

	/**
	 * What the delivered views or clicks cost, in hundredths.
	 *
	 * @param array<string, mixed> $row The campaign.
	 */
	public static function get_spent_amount( array $row ): int {
		return match ( PriceModel::from( $row['price_model'] ) ) {
			PriceModel::Cpm   => intdiv( $row['delivered_impressions'] * $row['unit_amount'], 1000 ),
			PriceModel::Cpc   => $row['delivered_clicks'] * $row['unit_amount'],
			PriceModel::Fixed => $row['unit_amount'],
		};
	}
}
