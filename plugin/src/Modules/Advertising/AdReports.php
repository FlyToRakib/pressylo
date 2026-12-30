<?php
/**
 * Numbers and income of advertising.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use DateTimeImmutable;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;
use Pressylo\Platform\Mail\EmailMessage;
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
	 * @param AdStatRepository     $stats       Sums of each day.
	 * @param Campaigns            $campaigns   What was booked.
	 * @param CampaignRepository   $rows        Rows of campaigns.
	 * @param CreativeRepository   $creatives   Names of ads.
	 * @param AdSlots              $slots       Names of places.
	 * @param AdInvoiceRepository  $invoices    Income.
	 * @param AdvertiserRepository $advertisers Who gets a report.
	 * @param Mailer               $mailer      Sends it.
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
			'campaign' => InputFields::describe( Campaigns::get_fields() ),
			'total'    => InputFields::describe( $counts ),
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
		return $report;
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
			array( 'months', 'advertisers', 'kinds' ),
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
		);
		$add    = static function ( string $part, string $key, string $label, int $amount ) use ( &$parts ): void {
			$parts[ $part ][ $key ] ??= array(
				'key'        => $key,
				'label'      => $label,
				'net_amount' => 0,
			);

			$parts[ $part ][ $key ]['net_amount'] += $amount;
		};
		foreach ( $this->invoices->find_issued( $from, $until, $sales_ids ) as $row ) {
			if ( $row['currency'] !== $currency ) {
				continue;
			}
			$net                    = $row['net_amount'] - $row['discount_amount'];
			$income['net_amount']  += $net;
			$income['tax_amount']  += $row['tax_amount'];
			$income['paid_amount'] += $row['paid_amount'];
			$income['open_amount'] += AdInvoices::get_open_amount( $row );
			$add( 'months', substr( $row['issued_on'], 0, 7 ), substr( $row['issued_on'], 0, 7 ), $net );
			$add( 'advertisers', (string) $row['advertiser_id'], (string) $row['parties']['to']['name'], $net );
			foreach ( $row['invoice_lines'] as $line ) {
				$kind = OrderLineType::from( $line['line_type'] );
				$add( 'kinds', $kind->value, $kind->get_label(), $line['amount'] );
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
				/* translators: 1: number of views, 2: number of clicks. */
				$facts[ $campaign['name'] ] = sprintf( __( '%1$s views, %2$s clicks', 'pressylo' ), number_format_i18n( array_sum( array_column( $days, 'viewable' ) ) ), number_format_i18n( array_sum( array_column( $days, 'clicks' ) ) ) );
			}
		}
		if ( ! $facts || ! is_email( $advertiser['email'] ) ) {
			return;
		}
		$this->mailer->queue(
			new EmailMessage(
				$advertiser['email'],
				'ad_report',
				get_locale(),
				/* translators: %s: a month, e.g. "June 2026". */
				sprintf( __( 'Your ads in %s', 'pressylo' ), $month ),
				array( __( 'This is how often your ads were seen and clicked. A view counts when at least half of the ad was visible for one second.', 'pressylo' ) ),
				facts: $facts,
				record_type: 'advertiser',
				record_id: $advertiser['id']
			)
		);
	}
}
