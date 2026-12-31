<?php
/**
 * Which campaign may use which place.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\Definition;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Places are named by their key, because a theme brings its own.
 */
final class CampaignSlotRepository extends Repository {

	/**
	 * Places of some campaigns.
	 *
	 * @param list<int> $campaign_ids The campaigns.
	 * @return array<int, list<string>> Keys of places by campaign.
	 */
	public function find_for_campaigns( array $campaign_ids ): array {
		$found = array_fill_keys( $campaign_ids, array() );
		if ( $campaign_ids ) {
			$rows = $this->database->select_rows( 'SELECT campaign_id, slot_key FROM %i WHERE campaign_id IN (' . Database::list_placeholders( count( $campaign_ids ) ) . ') ORDER BY slot_key', array( $this->get_full_table_name(), ...$campaign_ids ) );
			foreach ( $rows as $row ) {
				$found[ (int) $row['campaign_id'] ][] = (string) $row['slot_key'];
			}
		}
		return $found;
	}

	/**
	 * Saves the places of a campaign.
	 *
	 * @param int          $campaign_id The campaign.
	 * @param list<string> $keys        Its places.
	 */
	public function replace( int $campaign_id, array $keys ): void {
		$this->database->execute( 'DELETE FROM %i WHERE campaign_id = %d', array( $this->get_full_table_name(), $campaign_id ) );
		if ( $keys ) {
			$this->database->insert_many(
				$this->get_table_name(),
				array_map(
					static fn( string $key ): array => array(
						'campaign_id' => $campaign_id,
						'slot_key'    => $key,
					),
					$keys
				)
			);
		}
	}

	/**
	 * Campaigns that hold a place during some days.
	 *
	 * @param list<string> $keys   Places.
	 * @param string       $begins First moment in UTC.
	 * @param string       $ends   Last moment in UTC.
	 * @return list<array{slot_key: string, id: int, name: string, status: string, advertiser_id: int, priority_tier: string, starts_at: string, ends_at: string|null, impression_goal: int, delivered_impressions: int}>
	 */
	public function find_bookings( array $keys, string $begins, string $ends ): array {
		if ( ! $keys ) {
			return array();
		}
		$rows = $this->database->select_rows(
			'SELECT s.slot_key, c.id, c.name, c.status, c.advertiser_id, c.priority_tier, c.starts_at, c.ends_at, c.impression_goal, c.delivered_impressions FROM %i s JOIN %i c ON c.id = s.campaign_id WHERE s.slot_key IN (' . Database::list_placeholders( count( $keys ), '%s' ) . ') AND c.status <> %s AND c.priority_tier IN ( %s, %s ) AND c.starts_at < %s AND ( c.ends_at IS NULL OR c.ends_at > %s ) ORDER BY c.starts_at, c.id LIMIT 2000',
			array( $this->get_full_table_name(), $this->database->get_table( 'ad_campaigns' ), ...$keys, ...array( CampaignStatus::Ended->value, PriorityTier::Sponsorship->value, PriorityTier::Standard->value, $ends, $begins ) )
		);
		return array_map(
			static fn( array $row ): array => array(
				'slot_key'              => (string) $row['slot_key'],
				'id'                    => (int) $row['id'],
				'name'                  => (string) $row['name'],
				'status'                => (string) $row['status'],
				'advertiser_id'         => (int) $row['advertiser_id'],
				'priority_tier'         => (string) $row['priority_tier'],
				'starts_at'             => (string) $row['starts_at'],
				'ends_at'               => null === $row['ends_at'] ? null : (string) $row['ends_at'],
				'impression_goal'       => (int) $row['impression_goal'],
				'delivered_impressions' => (int) $row['delivered_impressions'],
			),
			$rows
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_campaign_slots';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'campaign_id' => 'int',
			'slot_key'    => 'text',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				campaign_id bigint(20) unsigned NOT NULL,
				slot_key varchar(60) NOT NULL,
				PRIMARY KEY  (campaign_id,slot_key),
				KEY slot_key (slot_key)';
	}
}
