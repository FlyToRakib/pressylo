<?php
/**
 * Campaigns.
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
 * What is shown when, where and how often.
 */
final class CampaignRepository extends Repository {

	/**
	 * Who sees which ones.
	 *
	 * @return array<string, string>
	 */
	protected function get_scope_columns(): array {
		return array(
			'own'        => 'sales_user_id',
			'advertiser' => 'advertiser_id',
		);
	}

	/**
	 * Filters of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_filters(): array {
		return array(
			'status'        => 'status',
			'advertiser_id' => 'advertiser_id',
			'order_id'      => 'order_id',
		);
	}

	/**
	 * Filters by the beginning of a text.
	 *
	 * @return array<string, string>
	 */
	protected function get_text_filters(): array {
		return array( 'search' => 'name' );
	}

	/**
	 * Orders of the list.
	 *
	 * @return array<string, string>
	 */
	protected function get_sorts(): array {
		return array(
			'id'   => 'id',
			'name' => 'name',
		);
	}

	/**
	 * Whether there has ever been a campaign.
	 */
	public function has_any(): bool {
		return null !== $this->database->select_value( 'SELECT id FROM %i LIMIT 1', array( $this->get_full_table_name() ) );
	}

	/**
	 * Campaigns that may show ads soon.
	 *
	 * @param int $hours How far ahead.
	 * @return list<array<string, mixed>>
	 */
	public function find_running( int $hours ): array {
		return array_map(
			$this->convert_row( ... ),
			$this->database->select_rows(
				'SELECT * FROM %i WHERE status = %s AND starts_at <= %s AND ( ends_at IS NULL OR ends_at > %s ) ORDER BY id LIMIT 1000',
				array( $this->get_full_table_name(), CampaignStatus::Running->value, gmdate( 'Y-m-d H:i:s', time() + $hours * HOUR_IN_SECONDS ), gmdate( 'Y-m-d H:i:s' ) )
			)
		);
	}

	/**
	 * Campaigns of a company that were not over before a moment.
	 *
	 * @param int    $advertiser_id The company.
	 * @param string $moment        In UTC.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_advertiser( int $advertiser_id, string $moment ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE advertiser_id = %d AND status <> %s AND ( stopped_at IS NULL OR stopped_at >= %s ) ORDER BY id LIMIT 200', array( $this->get_full_table_name(), $advertiser_id, CampaignStatus::Draft->value, $moment ) ) );
	}

	/**
	 * Campaigns of an order that have not ended.
	 *
	 * @param int $order_id The order.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_order( int $order_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE order_id = %d AND status <> %s', array( $this->get_full_table_name(), $order_id, CampaignStatus::Ended->value ) ) );
	}

	/**
	 * Running campaigns whose last day is over.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function find_over(): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE status IN ( %s, %s ) AND ends_at <= %s ORDER BY id LIMIT 100', array( $this->get_full_table_name(), CampaignStatus::Running->value, CampaignStatus::Paused->value, gmdate( 'Y-m-d H:i:s' ) ) ) );
	}

	/**
	 * Campaigns that were stopped a short time ago. Pages that are open or in a
	 * cache still know them.
	 *
	 * @param int $days How long ago at most.
	 * @return list<int>
	 */
	public function find_stopped( int $days ): array {
		return array_map( static fn( array $row ): int => (int) $row['id'], $this->database->select_rows( 'SELECT id FROM %i WHERE stopped_at > %s AND status <> %s ORDER BY id LIMIT 2000', array( $this->get_full_table_name(), gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ), CampaignStatus::Running->value ) ) );
	}

	/**
	 * Connects campaigns with an order. Others of this order become free.
	 *
	 * @param int       $order_id     The order.
	 * @param list<int> $campaign_ids Its campaigns.
	 */
	public function connect_order( int $order_id, array $campaign_ids ): void {
		$this->database->execute( 'UPDATE %i SET order_id = 0 WHERE order_id = %d', array( $this->get_full_table_name(), $order_id ) );
		if ( $campaign_ids ) {
			$this->database->execute( 'UPDATE %i SET order_id = %d WHERE id IN (' . Database::list_placeholders( count( $campaign_ids ) ) . ')', array( $this->get_full_table_name(), $order_id, ...$campaign_ids ) );
		}
	}

	/**
	 * Adds what was counted.
	 *
	 * @param int $id          The campaign.
	 * @param int $impressions Seen.
	 * @param int $clicks      Clicked.
	 */
	public function add_delivery( int $id, int $impressions, int $clicks ): void {
		$this->database->execute( 'UPDATE %i SET delivered_impressions = delivered_impressions + %d, delivered_clicks = delivered_clicks + %d WHERE id = %d', array( $this->get_full_table_name(), $impressions, $clicks, $id ) );
	}

	/**
	 * Weight of this hour. It is no change that people make.
	 *
	 * @param int $id     The campaign.
	 * @param int $weight The weight.
	 */
	public function set_present_weight( int $id, int $weight ): void {
		$this->database->execute( 'UPDATE %i SET present_weight = %d WHERE id = %d', array( $this->get_full_table_name(), $weight, $id ) );
	}

	/**
	 * Gives them to another salesperson.
	 *
	 * @param int $advertiser_id The advertiser.
	 * @param int $user_id       The new salesperson.
	 */
	public function change_sales_person( int $advertiser_id, int $user_id ): void {
		$this->database->execute( 'UPDATE %i SET sales_user_id = %d WHERE advertiser_id = %d', array( $this->get_full_table_name(), $user_id, $advertiser_id ) );
	}

	/**
	 * Name of the table.
	 */
	protected function get_table_name(): string {
		return 'ad_campaigns';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'                    => 'int',
			'name'                  => 'text',
			'advertiser_id'         => 'int',
			'order_id'              => 'int',
			'sales_user_id'         => 'int',
			'status'                => 'text',
			'priority_tier'         => 'text',
			'price_model'           => 'text',
			'unit_amount'           => 'int',
			'starts_at'             => 'text',
			'ends_at'               => 'text',
			'impression_goal'       => 'int',
			'click_goal'            => 'int',
			'budget_amount'         => 'int',
			'daily_limit'           => 'int',
			'is_even'               => 'bool',
			'weight'                => 'int',
			'present_weight'        => 'int',
			'frequency_cap'         => 'int',
			'targeting'             => 'json',
			'delivered_impressions' => 'int',
			'delivered_clicks'      => 'int',
			'stopped_at'            => 'text',
			'stop_reason'           => 'text',
			'created_at'            => 'text',
			'created_by'            => 'int',
			'updated_at'            => 'text',
			'lock_version'          => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				name varchar(190) NOT NULL,
				advertiser_id bigint(20) unsigned NOT NULL,
				order_id bigint(20) unsigned NOT NULL,
				sales_user_id bigint(20) unsigned NOT NULL,
				status varchar(10) NOT NULL,
				priority_tier varchar(12) NOT NULL,
				price_model varchar(10) NOT NULL,
				unit_amount bigint(20) NOT NULL,
				starts_at datetime NOT NULL,
				ends_at datetime NULL,
				impression_goal bigint(20) unsigned NOT NULL,
				click_goal bigint(20) unsigned NOT NULL,
				budget_amount bigint(20) NOT NULL,
				daily_limit bigint(20) unsigned NOT NULL,
				is_even tinyint(1) NOT NULL,
				weight smallint(5) unsigned NOT NULL,
				present_weight smallint(5) unsigned NOT NULL,
				frequency_cap smallint(5) unsigned NOT NULL,
				targeting text NOT NULL,
				delivered_impressions bigint(20) unsigned NOT NULL,
				delivered_clicks bigint(20) unsigned NOT NULL,
				stopped_at datetime NULL,
				stop_reason varchar(20) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY name (name),
				KEY status (status,starts_at),
				KEY advertiser_id (advertiser_id,status),
				KEY order_id (order_id),
				KEY sales_user_id (sales_user_id,status),
				KEY stopped_at (stopped_at)';
	}
}
