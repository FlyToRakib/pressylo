<?php
/**
 * Numbers and income of advertising.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use DateTimeImmutable;
use Pressylo\Extension\EmailText;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\EmailTexts;
use Pressylo\Platform\Mail\Mailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Made from the sums of each day, never from single visits.
 */
final class AdReports {

	private const PARTS = array(
		'days'      => 'stat_on',
		'creatives' => 'creative_id',
		'slots'     => 'slot_key',
		'devices'   => 'device',
	);

	/**
	 * What is needed.
	 *
	 * @param AdStatRepository       $stats       Sums of each day.
	 * @param Campaigns              $campaigns   What was booked.
	 * @param CampaignRepository     $rows        Rows of campaigns.
	 * @param CreativeRepository     $creatives   Names of ads.
	 * @param AdSlots                $slots       Names of places.
	 * @param AdInvoiceRepository    $invoices    Income.
	 * @param AdvertiserRepository   $advertisers Who gets a report.
	 * @param Mailer                 $mailer      Sends it.
	 * @param CampaignSlotRepository $places      Where campaigns stand.
	 * @param AdSettings             $settings    Currency.
	 * @param EmailTexts             $texts       Words that the newspaper can change.
	 */
	public function __construct(
		private readonly AdStatRepository $stats,
		private readonly Campaigns $campaigns,
		private readonly CampaignRepository $rows,
		private readonly CreativeRepository $creatives,
		private readonly AdSlots $slots,
		private readonly AdInvoiceRepository $invoices,
		private readonly AdvertiserRepository $advertisers,
		private readonly Mailer $mailer,
		private readonly CampaignSlotRepository $places,
		private readonly AdSettings $settings,
		private readonly EmailTexts $texts,
	) {
	}

	/**
	 * Schema of a report.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$counts = array_fill_keys( array( 'loaded', 'viewable', 'clicks' ), array( 'type' => 'integer' ) );
		return array(
			'campaign'      => InputFields::describe( Campaigns::get_fields() ),
			'total'         => InputFields::describe( $counts ),
			'earned_amount' => array( 'type' => 'integer' ),
			'currency'      => array( 'type' => 'string' ),
		) + array_fill_keys(
			array_keys( self::PARTS ),
			InputFields::describe_list(
				array(
					'key'   => array( 'type' => 'string' ),
					'label' => array( 'type' => 'string' ),
				) + $counts
			)
		);
	}

	/**
	 * Report of a campaign.
	 *
	 * @param array<string, mixed> $campaign The campaign.
	 * @param string               $from     First day.
	 * @param string               $until    Last day.
	 * @return array<string, mixed>
	 */
	public function make( array $campaign, string $from, string $until ): array {
		$report = array( 'campaign' => $this->campaigns->describe( $campaign ) );
		$ads    = array();
		foreach ( $this->creatives->find_for_campaign( $campaign['id'] ) as $ad ) {
			$ads[ $ad['id'] ] = '' === $ad['headline'] ? CreativeType::from( $ad['creative_type'] )->get_label() . " {$ad['size']}" : $ad['headline'];
		}
		$devices = array(
			'phone'   => __( 'Phone', 'pressylo' ),
			'tablet'  => __( 'Tablet', 'pressylo' ),
			'desktop' => __( 'Computer', 'pressylo' ),
		);
		foreach ( self::PARTS as $part => $column ) {
			$report[ $part ] = array_map(
				fn( array $row ): array => $row + array(
					'label' => match ( $part ) {
						'creatives' => $ads[ (int) $row['key'] ] ?? $row['key'],
						'slots'     => $this->slots->find( $row['key'] )['name'] ?? $row['key'],
						'devices'   => $devices[ $row['key'] ] ?? $row['key'],
						default     => $row['key'],
					},
				),
				$this->stats->sum_campaign( $campaign['id'], $column, $from, $until )
			);
		}
		$report['total'] = array(
			'loaded'   => array_sum( array_column( $report['days'], 'loaded' ) ),
			'viewable' => array_sum( array_column( $report['days'], 'viewable' ) ),
			'clicks'   => array_sum( array_column( $report['days'], 'clicks' ) ),
		);
		return $report + array(
			'earned_amount' => self::get_earned_amount( $campaign, $report['total'], $from, $until ),
			'currency'      => $this->settings->read()['currency'],
		);
	}

	/**
	 * What a campaign brought in some days. A fixed price counts by days.
	 *
	 * @param array<string, mixed>                           $campaign The campaign.
	 * @param array{loaded: int, viewable: int, clicks: int} $total    What was delivered in these days.
	 * @param string                                         $from     First day.
	 * @param string                                         $until    Last day.
	 */
	private static function get_earned_amount( array $campaign, array $total, string $from, string $until ): int {
		if ( ! $campaign['advertiser_id'] ) {
			return 0;
		}
		if ( PriceModel::Fixed->value === $campaign['price_model'] ) {
			if ( null === $campaign['ends_at'] ) {
				return $campaign['unit_amount'];
			}
			$count = static fn( array $days ): int => max( 0, 1 + (int) round( ( strtotime( $days[1] ) - strtotime( $days[0] ) ) / DAY_IN_SECONDS ) );
			return (int) round( $campaign['unit_amount'] * $count( AdRooms::find_days( $campaign, $from, $until ) ) / $count( AdRooms::find_days( $campaign, '1970-01-01', '9999-12-31' ) ) );
		}
		return Campaigns::get_spent_amount(
			array(
				'delivered_impressions' => $total['viewable'],
				'delivered_clicks'      => $total['clicks'],
			) + $campaign
		);
	}

	/**
	 * Schema of the income.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_income_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'currency'    => $text,
			'net_amount'  => $number,
			'tax_amount'  => $number,
			'paid_amount' => $number,
			'open_amount' => $number,
		) + array_fill_keys(
			array( 'months', 'advertisers', 'kinds', 'places', 'sellers' ),
			InputFields::describe_list(
				array(
					'key'        => $text,
					'label'      => $text,
					'net_amount' => $number,
				)
			)
		);
	}

	/**
	 * Income of some days, without tax. Only invoices in one currency.
	 *
	 * @param string    $from      First day.
	 * @param string    $until     Last day.
	 * @param string    $currency  Which currency.
	 * @param list<int> $sales_ids Only of these salespeople. Empty for all.
	 * @return array<string, mixed>
	 */
	public function make_income( string $from, string $until, string $currency, array $sales_ids ): array {
		$income = array_fill_keys( array( 'net_amount', 'tax_amount', 'paid_amount', 'open_amount' ), 0 );
		$parts  = array(
			'months'      => array(),
			'advertisers' => array(),
			'kinds'       => array(),
			'places'      => array(),
			'sellers'     => array(),
		);
		$add    = static function ( string $part, string $key, string $label, int $amount ) use ( &$parts ): void {
			$parts[ $part ][ $key ] ??= array(
				'key'        => $key,
				'label'      => $label,
				'net_amount' => 0,
			);

			$parts[ $part ][ $key ]['net_amount'] += $amount;
		};
		$rows   = array_filter( $this->invoices->find_issued( $from, $until, $sales_ids ), static fn( array $row ): bool => $row['currency'] === $currency );
		$shares = $this->find_shares( array_values( array_unique( array_filter( array_merge( ...array_map( static fn( array $row ): array => array_column( $row['invoice_lines'], 'campaign_id' ), array_values( $rows ) ) ) ) ) ) );
		cache_users( array_values( array_unique( array_filter( array_column( $rows, 'sales_user_id' ) ) ) ) );
		foreach ( $rows as $row ) {
			$net                    = $row['net_amount'] - $row['discount_amount'];
			$income['net_amount']  += $net;
			$income['tax_amount']  += $row['tax_amount'];
			$income['paid_amount'] += $row['paid_amount'];
			$income['open_amount'] += AdInvoices::get_open_amount( $row );
			$add( 'months', substr( $row['issued_on'], 0, 7 ), substr( $row['issued_on'], 0, 7 ), $net );
			$add( 'advertisers', (string) $row['advertiser_id'], (string) $row['parties']['to']['name'], $net );
			$seller = $row['sales_user_id'] ? get_userdata( $row['sales_user_id'] ) : false;
			$add( 'sellers', (string) $row['sales_user_id'], $seller ? $seller->display_name : __( 'Nobody', 'pressylo' ), $net );
			foreach ( $row['invoice_lines'] as $line ) {
				$kind = OrderLineType::from( $line['line_type'] );
				$add( 'kinds', $kind->value, $kind->get_label(), $line['amount'] );
				foreach ( self::split( $line['amount'], $shares[ $line['campaign_id'] ?? 0 ] ?? array() ) as $key => $amount ) {
					$add( 'places', (string) $key, $this->slots->find( (string) $key )['name'] ?? (string) $key, $amount );
				}
			}
		}
		return array( 'currency' => $currency ) + $income + array_map(
			static function ( array $rows ): array {
				ksort( $rows );
				return array_values( $rows );
			},
			$parts
		);
	}

	/**
	 * Which part of a campaign each place has: by views, or equal parts.
	 *
	 * @param list<int> $campaign_ids The campaigns.
	 * @return array<int, array<string, int>> Weights by campaign and place.
	 */
	private function find_shares( array $campaign_ids ): array {
		$views  = $this->stats->count_places( $campaign_ids );
		$shares = array();
		foreach ( $this->places->find_for_campaigns( $campaign_ids ) as $id => $keys ) {
			$shares[ $id ] = array_sum( $views[ $id ] ?? array() ) ? $views[ $id ] : array_fill_keys( $keys, 1 );
		}
		return $shares;
	}

	/**
	 * Splits an amount without losing a hundredth.
	 *
	 * @param int                $amount  The amount.
	 * @param array<string, int> $weights Parts by key.
	 * @return array<string, int>
	 */
	private static function split( int $amount, array $weights ): array {
		$parts = array();
		$open  = array_sum( $weights );
		foreach ( $weights as $key => $weight ) {
			$parts[ $key ] = $open ? (int) round( $amount * $weight / $open ) : 0;
			$amount       -= $parts[ $key ];
			$open         -= $weight;
		}
		return $parts;
	}

	/**
	 * Sends the numbers of the last month to advertisers who want them.
	 */
	public function send_monthly(): void {
		$first = new DateTimeImmutable( 'first day of last month', wp_timezone() );
		$from  = $first->format( 'Y-m-01' );
		$until = $first->format( 'Y-m-t' );
		$after = '';
		do {
			$page = $this->advertisers->list(
				AccessScope::everything(),
				new ListQuery(
					array(
						'gets_report' => true,
						'is_active'   => true,
					),
					'id',
					false,
					100,
					$after
				)
			);
			foreach ( $page->rows as $advertiser ) {
				$this->send_report( $advertiser, $from, $until, (string) wp_date( 'F Y', $first->getTimestamp() ) );
			}
			$after = $page->next_cursor ?? '';
		} while ( '' !== $after );
	}

	/**
	 * Words that the newspaper can change.
	 */
	public static function get_text(): EmailText {
		return new EmailText(
			'ad_report',
			__( 'Monthly report for an advertiser', 'pressylo' ),
			'advertising',
			static fn(): array => array(
				'title' => __( 'Your ads in {month}', 'pressylo' ),
				'text'  => __( 'This is how often your ads were seen and clicked. A view counts when at least half of the ad was visible for one second.', 'pressylo' ),
			),
			array( 'month' => __( 'Month, e.g. "June 2026"', 'pressylo' ) )
		);
	}

	/**
	 * The month of one campaign in a few lines: numbers, goal and places.
	 *
	 * @param array<string, mixed>                                              $campaign The campaign.
	 * @param list<array{key: string, loaded: int, viewable: int, clicks: int}> $days     Its days.
	 * @param string                                                            $from     First day.
	 * @param string                                                            $until    Last day.
	 * @return array<string, string>
	 */
	private function write_facts( array $campaign, array $days, string $from, string $until ): array {
		$views  = array_sum( array_column( $days, 'viewable' ) );
		$clicks = array_sum( array_column( $days, 'clicks' ) );
		$name   = $campaign['name'];
		/* translators: 1: number of views, 2: number of clicks, 3: a share, e.g. "0.8". */
		$facts = array( $name => sprintf( __( '%1$s views, %2$s clicks (%3$s%%)', 'pressylo' ), number_format_i18n( $views ), number_format_i18n( $clicks ), number_format_i18n( $views ? $clicks * 100 / $views : 0, 2 ) ) );
		foreach ( array(
			'impression_goal' => 'delivered_impressions',
			'click_goal'      => 'delivered_clicks',
		) as $goal => $delivered ) {
			if ( $campaign[ $goal ] ) {
				/* translators: %s: name of a campaign. */
				$label = sprintf( 'click_goal' === $goal ? __( '%s: clicks of the goal', 'pressylo' ) : __( '%s: views of the goal', 'pressylo' ), $name );
				/* translators: 1: number so far, 2: number that was booked, 3: a share, e.g. "64". */
				$facts[ $label ] = sprintf( __( '%1$s of %2$s (%3$s%%)', 'pressylo' ), number_format_i18n( $campaign[ $delivered ] ), number_format_i18n( $campaign[ $goal ] ), number_format_i18n( floor( $campaign[ $delivered ] * 100 / $campaign[ $goal ] ) ) );
			}
		}
		$places = $this->stats->sum_campaign( $campaign['id'], self::PARTS['slots'], $from, $until );
		if ( count( $places ) > 1 ) {
			usort( $places, static fn( array $one, array $other ): int => $other['viewable'] <=> $one['viewable'] );
			/* translators: %s: name of a campaign. */
			$facts[ sprintf( __( '%s: views by place', 'pressylo' ), $name ) ] = implode( ', ', array_map( fn( array $place ): string => ( $this->slots->find( $place['key'] )['name'] ?? $place['key'] ) . ' ' . number_format_i18n( $place['viewable'] ), $places ) );
		}
		return $facts;
	}

	/**
	 * Sends one report. Nothing when no ad was seen.
	 *
	 * @param array<string, mixed> $advertiser The company.
	 * @param string               $from       First day.
	 * @param string               $until      Last day.
	 * @param string               $month      As people read it.
	 */
	private function send_report( array $advertiser, string $from, string $until, string $month ): void {
		$facts = array();
		foreach ( $this->rows->find_for_advertiser( $advertiser['id'], "{$from} 00:00:00" ) as $campaign ) {
			$days = $this->stats->sum_campaign( $campaign['id'], 'stat_on', $from, $until );
			if ( $days ) {
				$facts += $this->write_facts( $campaign, $days, $from, $until );
			}
		}
		if ( ! $facts || ! is_email( $advertiser['email'] ) ) {
			return;
		}
		$words = $this->texts->write( 'ad_report', get_locale(), array( 'month' => $month ) );
		$this->mailer->queue(
			new EmailMessage(
				$advertiser['email'],
				'ad_report',
				get_locale(),
				$words['subject'],
				$words['lines'],
				facts: $facts,
				record_type: 'advertiser',
				record_id: $advertiser['id']
			)
		);
	}
}
