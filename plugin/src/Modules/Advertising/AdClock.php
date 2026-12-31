<?php
/**
 * What happens to campaigns by itself.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Events\Events;
use Pressylo\Platform\PageCache\ChangedPages;
use Pressylo\Platform\PageCache\PageCacheCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every minute it ends campaigns, every hour it looks whether they are on plan.
 */
final class AdClock {

	/**
	 * Less than this part of the plan is reported.
	 */
	private const LEAST_PART = 0.7;

	/**
	 * So many days before its end a campaign is announced.
	 */
	private const DAYS_BEFORE_END = 3;

	/**
	 * Numbers of each day stay for so many months, then only sums of months.
	 */
	private const KEPT_MONTHS = 13;

	private const LAST_MONTH = 'pressylo_ad_reports_month';

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository  $campaigns All campaigns.
	 * @param ActionRunner        $actions   Ends them, with a line in the audit log.
	 * @param AdStopList          $stops     Tells browsers.
	 * @param PageCacheCleaner    $cleaner   Pages in a cache.
	 * @param AdReports           $reports   Reports by email.
	 * @param AdInvoiceRepository $invoices  What was not paid.
	 * @param AdStatRepository    $stats     Numbers of each day.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly ActionRunner $actions,
		private readonly AdStopList $stops,
		private readonly PageCacheCleaner $cleaner,
		private readonly AdReports $reports,
		private readonly AdInvoiceRepository $invoices,
		private readonly AdStatRepository $stats,
	) {
	}

	/**
	 * Ends what is over or has reached its goal.
	 */
	public function run_minute(): void {
		$running = $this->campaigns->find_running( 0 );
		$over    = array_filter( $running, static fn( array $row ): bool => 100 === Campaigns::get_percent( $row ) );
		foreach ( array( ...$this->campaigns->find_over(), ...$over ) as $row ) {
			try {
				$this->actions->run(
					'advertising.end_campaign',
					array(
						'campaign_id' => $row['id'],
						'version'     => $row['lock_version'],
					),
					Actor::for_system()
				);
			} catch ( ActionException ) {
				// Somebody changed it in this moment. The next minute looks again.
				continue;
			}
		}
		$this->stops->write();
	}

	/**
	 * Changes weights, tells who is late, and prepares pages for campaigns that
	 * begin tomorrow.
	 */
	public function run_hour(): void {
		$now    = time();
		$begins = false;
		foreach ( $this->campaigns->find_running( AdCatalog::HOURS_AHEAD ) as $row ) {
			$start  = (int) strtotime( "{$row['starts_at']} UTC" );
			$begins = $begins || $start > $now + ( AdCatalog::HOURS_AHEAD - 2 ) * HOUR_IN_SECONDS;
			$part   = self::get_part_of_plan( $row, $now );
			if ( null === $part || $start > $now ) {
				continue;
			}
			// Ahead of the plan it is shown less often, behind it more often.
			$weight = $row['is_even'] ? (int) round( $row['weight'] * max( 0.2, min( 5, 1 / max( 0.2, $part ) ) ) ) : $row['weight'];
			if ( max( 1, $weight ) !== $row['present_weight'] ) {
				$this->campaigns->set_present_weight( $row['id'], max( 1, $weight ) );
			}
			if ( $part < self::LEAST_PART && $now - $start > 0.25 * ( (int) strtotime( "{$row['ends_at']} UTC" ) - $start ) ) {
				Events::send(
					'campaign_behind_plan',
					array(
						'campaign_id' => $row['id'],
						'percent'     => (int) round( 100 * $part ),
					),
					Actor::for_system()
				);
			}
		}
		if ( $begins ) {
			$this->cleaner->clear( new ChangedPages( is_all: true ) );
		}
	}

	/**
	 * Tells what ends soon and what was not paid, and sends reports once a month.
	 */
	public function run_day(): void {
		$this->stats->join_oldest_month( gmdate( 'Y-m-01', (int) strtotime( gmdate( 'Y-m-01' ) . ' -' . self::KEPT_MONTHS . ' months UTC' ) ) );
		$soon = gmdate( 'Y-m-d H:i:s', time() + self::DAYS_BEFORE_END * DAY_IN_SECONDS );
		foreach ( $this->campaigns->find_running( 0 ) as $row ) {
			if ( null !== $row['ends_at'] && $row['ends_at'] <= $soon ) {
				Events::send( 'campaign_ends_soon', array( 'campaign_id' => $row['id'] ), Actor::for_system() );
			}
		}
		foreach ( $this->invoices->find_due( gmdate( 'Y-m-d', (int) strtotime( current_time( 'Y-m-d' ) . ' UTC' ) - DAY_IN_SECONDS ) ) as $row ) {
			Events::send( 'invoice_overdue', array( 'invoice_id' => $row['id'] ), Actor::for_system() );
		}
		$month = current_time( 'Y-m' );
		$last  = get_option( self::LAST_MONTH, '' );
		if ( $last !== $month ) {
			update_option( self::LAST_MONTH, $month, false );
			if ( '' !== $last ) {
				$this->reports->send_monthly();
			}
		}
	}

	/**
	 * Delivered compared with what should have been delivered by now.
	 *
	 * @param array<string, mixed> $row The campaign.
	 * @param int                  $now Seconds.
	 * @return float|null 1 is exactly on plan. Null without goal or end.
	 */
	private static function get_part_of_plan( array $row, int $now ): ?float {
		$start = (int) strtotime( "{$row['starts_at']} UTC" );
		$end   = null === $row['ends_at'] ? 0 : (int) strtotime( "{$row['ends_at']} UTC" );
		$goal  = $row['impression_goal'] ? $row['impression_goal'] : $row['click_goal'];
		if ( ! $goal || $end <= $start ) {
			return null;
		}
		$expected = $goal * min( 1, max( 1, $now - $start ) / ( $end - $start ) );
		return ( $row['impression_goal'] ? $row['delivered_impressions'] : $row['delivered_clicks'] ) / max( 1, $expected );
	}
}
