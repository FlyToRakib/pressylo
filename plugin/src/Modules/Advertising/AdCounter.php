<?php
/**
 * Adds views and clicks to campaigns.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Modules\Analytics\VisitProcessor;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Limits\RateLimiter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Believes only what is possible: the campaign runs, the ad belongs to the
 * place, and nobody clicks the same ad twice.
 */
final class AdCounter {

	/**
	 * Pages that are open longer than this count no more.
	 */
	private const OPEN_SECONDS = DAY_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param CreativeRepository     $creatives The ads.
	 * @param CampaignRepository     $campaigns Their campaigns.
	 * @param CampaignSlotRepository $places    Where they may stand.
	 * @param AdStatRepository       $stats     Numbers of each day.
	 * @param RateLimiter            $limiter   Remembers clicks of today, without a name.
	 */
	public function __construct(
		private readonly CreativeRepository $creatives,
		private readonly CampaignRepository $campaigns,
		private readonly CampaignSlotRepository $places,
		private readonly AdStatRepository $stats,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Adds the messages of some pages.
	 *
	 * @param list<array<string, mixed>> $visits Of VisitProcessor.
	 */
	public function count( array $visits ): void {
		$ids = array();
		foreach ( $visits as $visit ) {
			array_push( $ids, ...array_column( $visit['payload']['ads'] ?? array(), 'id' ) );
		}
		if ( ! $ids ) {
			return;
		}
		$creatives = array_column( $this->creatives->find_many( array_values( array_unique( $ids ) ), AccessScope::everything() ), null, 'id' );
		$campaigns = array_column( $this->campaigns->find_many( array_values( array_unique( array_column( $creatives, 'campaign_id' ) ) ), AccessScope::everything() ), null, 'id' );
		$places    = $this->places->find_for_campaigns( array_keys( $campaigns ) );
		$rows      = array();
		$seen      = array();
		foreach ( $visits as $number => $visit ) {
			$day = get_date_from_gmt( $visit['received_at'], 'Y-m-d' );
			foreach ( $visit['payload']['ads'] ?? array() as $ad ) {
				$campaign = $campaigns[ $creatives[ $ad['id'] ]['campaign_id'] ?? 0 ] ?? null;
				$is_click = 'click' === $ad['what'];
				// On one page an ad is seen once in each place. A person clicks it once.
				$mark = $is_click ? "{$visit['visitor_day_hash']}:{$ad['id']}" : "{$number}:{$ad['id']}:{$ad['slot']}:{$ad['what']}";
				if ( ! $campaign || ! in_array( $ad['slot'], $places[ $campaign['id'] ], true ) || ! self::could_run( $campaign, $visit['received_at'] ) || isset( $seen[ $mark ] ) ) {
					continue;
				}
				$seen[ $mark ] = true;
				$column        = match ( $ad['what'] ) {
					'loaded'   => 'loaded_count',
					'viewable' => 'viewable_count',
					default    => 'click_count',
				};
				if ( $is_click && $this->limiter->count( "ad_click:{$mark}", 1, DAY_IN_SECONDS ) > 0 ) {
					continue;
				}
				$key            = "{$campaign['id']}:{$day}:{$ad['id']}:{$ad['slot']}:{$ad['device']}";
				$rows[ $key ] ??= array(
					'campaign_id'    => (int) $campaign['id'],
					'stat_on'        => $day,
					'creative_id'    => (int) $ad['id'],
					'slot_key'       => (string) $ad['slot'],
					'device'         => (string) $ad['device'],
					'loaded_count'   => 0,
					'viewable_count' => 0,
					'click_count'    => 0,
				);
				++$rows[ $key ][ $column ];
			}
		}
		$this->save( array_values( $rows ) );
	}

	/**
	 * Adds numbers of an ad in an email.
	 *
	 * @param array<string, mixed> $creative The ad.
	 * @param string               $slot_key Its place.
	 * @param int                  $sent     Emails with it.
	 * @param int                  $clicks   Clicks.
	 */
	public function add_from_email( array $creative, string $slot_key, int $sent, int $clicks ): void {
		$this->save(
			array(
				array(
					'campaign_id'    => (int) $creative['campaign_id'],
					'stat_on'        => (string) wp_date( 'Y-m-d' ),
					'creative_id'    => (int) $creative['id'],
					'slot_key'       => $slot_key,
					'device'         => 'email',
					'loaded_count'   => $sent,
					// Nobody can tell whether an ad in an email was seen.
					'viewable_count' => 0,
					'click_count'    => $clicks,
				),
			)
		);
	}

	/**
	 * Saves the sums.
	 *
	 * @param list<array{campaign_id: int, stat_on: string, creative_id: int, slot_key: string, device: string, loaded_count: int, viewable_count: int, click_count: int}> $rows Numbers.
	 */
	private function save( array $rows ): void {
		$this->stats->add( $rows );
		$sums = array();
		foreach ( $rows as $row ) {
			$sums[ $row['campaign_id'] ][0] = ( $sums[ $row['campaign_id'] ][0] ?? 0 ) + $row['viewable_count'];
			$sums[ $row['campaign_id'] ][1] = ( $sums[ $row['campaign_id'] ][1] ?? 0 ) + $row['click_count'];
		}
		ksort( $sums );
		foreach ( $sums as $id => list( $views, $clicks ) ) {
			$this->campaigns->add_delivery( $id, $views, $clicks );
		}
	}

	/**
	 * Whether a campaign could be seen at a moment. Pages that were open when it
	 * was stopped still report for a while.
	 *
	 * @param array<string, mixed> $campaign The campaign.
	 * @param string               $moment   In UTC.
	 */
	private static function could_run( array $campaign, string $moment ): bool {
		$limit = gmdate( 'Y-m-d H:i:s', (int) strtotime( "{$moment} UTC" ) - self::OPEN_SECONDS );
		return CampaignStatus::Draft->value !== $campaign['status'] && $campaign['starts_at'] <= $moment && ( null === $campaign['ends_at'] || $campaign['ends_at'] > $limit ) && ( null === $campaign['stopped_at'] || $campaign['stopped_at'] > $limit );
	}
}
