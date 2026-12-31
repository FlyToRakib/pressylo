<?php
/**
 * Numbers of each ad and day.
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
 * Kept for years, because advertisers and invoices need them. Days older than
 * 13 months become one row for each month.
 */
final class AdStatRepository extends Repository {

	/**
	 * Adds numbers.
	 *
	 * @param list<array{campaign_id: int, stat_on: string, creative_id: int, slot_key: string, device: string, loaded_count: int, viewable_count: int, click_count: int}> $rows Each combination once.
	 */
	public function add( array $rows ): void {
		foreach ( array_chunk( $rows, 200 ) as $part ) {
			$values = array();
			foreach ( $part as $row ) {
				array_push( $values, $row['campaign_id'], $row['stat_on'], $row['creative_id'], $row['slot_key'], $row['device'], $row['loaded_count'], $row['viewable_count'], $row['click_count'] );
			}
			$this->database->execute(
				'INSERT INTO %i ( campaign_id, stat_on, creative_id, slot_key, device, loaded_count, viewable_count, click_count ) VALUES ' . implode( ', ', array_fill( 0, count( $part ), '( %d, %s, %d, %s, %s, %d, %d, %d )' ) ) . ' ON DUPLICATE KEY UPDATE loaded_count = loaded_count + VALUES( loaded_count ), viewable_count = viewable_count + VALUES( viewable_count ), click_count = click_count + VALUES( click_count )',
				array( $this->get_full_table_name(), ...$values )
			);
		}
	}

	/**
	 * Numbers of a campaign.
	 *
	 * @param int    $campaign_id The campaign.
	 * @param string $column      "stat_on", "creative_id", "slot_key" or "device".
	 * @param string $from        First day.
	 * @param string $until       Last day.
	 * @return list<array{key: string, loaded: int, viewable: int, clicks: int}>
	 */
	public function sum_campaign( int $campaign_id, string $column, string $from, string $until ): array {
		return array_map(
			self::describe_sum( ... ),
			$this->database->select_rows( 'SELECT %i AS part, SUM(loaded_count) AS loaded, SUM(viewable_count) AS viewable, SUM(click_count) AS clicks FROM %i WHERE campaign_id = %d AND stat_on BETWEEN %s AND %s GROUP BY part ORDER BY part LIMIT 1000', array( $column, $this->get_full_table_name(), $campaign_id, $from, $until ) )
		);
	}

	/**
	 * Views of some campaigns on one day.
	 *
	 * @param list<int> $campaign_ids The campaigns.
	 * @param string    $day          The day.
	 * @return array<int, int> By campaign.
	 */
	public function count_viewable( array $campaign_ids, string $day ): array {
		if ( ! $campaign_ids ) {
			return array();
		}
		$rows  = $this->database->select_rows( 'SELECT campaign_id, SUM(viewable_count) AS viewable FROM %i WHERE campaign_id IN (' . Database::list_placeholders( count( $campaign_ids ) ) . ') AND stat_on = %s GROUP BY campaign_id', array( $this->get_full_table_name(), ...$campaign_ids, ...array( $day ) ) );
		$views = array();
		foreach ( $rows as $row ) {
			$views[ (int) $row['campaign_id'] ] = (int) $row['viewable'];
		}
		return $views;
	}

	/**
	 * How often each place is seen on a usual day.
	 *
	 * @param string $from  First day.
	 * @param string $until Last day.
	 * @return array<string, int> By place. A place that nobody saw is missing.
	 */
	public function get_usual_views( string $from, string $until ): array {
		$views = array();
		foreach ( $this->database->select_rows( 'SELECT slot_key, SUM(viewable_count) AS viewable, COUNT(DISTINCT stat_on) AS days FROM %i WHERE stat_on BETWEEN %s AND %s GROUP BY slot_key', array( $this->get_full_table_name(), $from, $until ) ) as $row ) {
			$views[ (string) $row['slot_key'] ] = intdiv( (int) $row['viewable'], max( 1, (int) $row['days'] ) );
		}
		return $views;
	}

	/**
	 * Views of campaigns by place, since they began.
	 *
	 * @param list<int> $campaign_ids The campaigns.
	 * @return array<int, array<string, int>> By campaign and place.
	 */
	public function count_places( array $campaign_ids ): array {
		$views = array();
		foreach ( array_chunk( $campaign_ids, 500 ) as $ids ) {
			$rows = $this->database->select_rows( 'SELECT campaign_id, slot_key, SUM(viewable_count) AS viewable FROM %i WHERE campaign_id IN (' . Database::list_placeholders( count( $ids ) ) . ') GROUP BY campaign_id, slot_key', array( $this->get_full_table_name(), ...$ids ) );
			foreach ( $rows as $row ) {
				$views[ (int) $row['campaign_id'] ][ (string) $row['slot_key'] ] = (int) $row['viewable'];
			}
		}
		return $views;
	}

	/**
	 * Makes one row of all days of the oldest month, so the table stays small.
	 * An ended month keeps its sums, by ad, place and device.
	 *
	 * @param string $before Only days before this one, the first of a month.
	 * @return bool Whether there was one.
	 */
	public function join_oldest_month( string $before ): bool {
		$table  = $this->get_full_table_name();
		$oldest = $this->database->select_value( 'SELECT MIN( stat_on ) FROM %i WHERE stat_on < %s AND DAYOFMONTH( stat_on ) > 1', array( $table, $before ) );
		if ( null === $oldest ) {
			return false;
		}
		$first = substr( (string) $oldest, 0, 8 ) . '01';
		$last  = gmdate( 'Y-m-t', (int) strtotime( "{$first} UTC" ) );
		$this->database->run_transaction(
			function () use ( $table, $first, $last ): void {
				$this->database->execute(
					'INSERT INTO %i ( campaign_id, stat_on, creative_id, slot_key, device, loaded_count, viewable_count, click_count ) SELECT * FROM ( SELECT campaign_id AS a, %s AS b, creative_id AS c, slot_key AS e, device AS f, SUM(loaded_count) AS g, SUM(viewable_count) AS h, SUM(click_count) AS i FROM %i WHERE stat_on > %s AND stat_on <= %s GROUP BY campaign_id, creative_id, slot_key, device ) old ON DUPLICATE KEY UPDATE loaded_count = loaded_count + VALUES( loaded_count ), viewable_count = viewable_count + VALUES( viewable_count ), click_count = click_count + VALUES( click_count )',
					array( $table, $first, $table, $first, $last )
				);
				$this->database->execute( 'DELETE FROM %i WHERE stat_on > %s AND stat_on <= %s', array( $table, $first, $last ) );
			}
		);
		return true;
	}

	/**
	 * One line of a report.
	 *
	 * @param array<string, string|null> $row From the table.
	 * @return array{key: string, loaded: int, viewable: int, clicks: int}
	 */
	private static function describe_sum( array $row ): array {
		return array(
			'key'      => (string) $row['part'],
			'loaded'   => (int) $row['loaded'],
			'viewable' => (int) $row['viewable'],
			'clicks'   => (int) $row['clicks'],
		);
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_daily_stats';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'campaign_id'    => 'int',
			'stat_on'        => 'text',
			'creative_id'    => 'int',
			'slot_key'       => 'text',
			'device'         => 'text',
			'loaded_count'   => 'int',
			'viewable_count' => 'int',
			'click_count'    => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				campaign_id bigint(20) unsigned NOT NULL,
				stat_on date NOT NULL,
				creative_id bigint(20) unsigned NOT NULL,
				slot_key varchar(60) NOT NULL,
				device varchar(10) NOT NULL,
				loaded_count int(10) unsigned NOT NULL,
				viewable_count int(10) unsigned NOT NULL,
				click_count int(10) unsigned NOT NULL,
				PRIMARY KEY  (campaign_id,stat_on,creative_id,slot_key,device),
				KEY stat_on (stat_on,slot_key)';
	}
}
