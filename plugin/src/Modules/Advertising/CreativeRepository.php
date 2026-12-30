<?php
/**
 * The ads themselves.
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
 * Fields only, never code of an advertiser.
 */
final class CreativeRepository extends Repository {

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
			'id'            => 'id',
			'campaign_id'   => 'campaign_id',
			'review_status' => 'review_status',
		);
	}

	/**
	 * Approved ads of some campaigns.
	 *
	 * @param list<int> $campaign_ids The campaigns.
	 * @return array<int, list<array<string, mixed>>> By campaign.
	 */
	public function find_approved( array $campaign_ids ): array {
		$found = array_fill_keys( $campaign_ids, array() );
		if ( $campaign_ids ) {
			$rows = $this->database->select_rows( 'SELECT * FROM %i WHERE campaign_id IN (' . Database::list_placeholders( count( $campaign_ids ) ) . ') AND review_status = %s ORDER BY id', array( $this->get_full_table_name(), ...$campaign_ids, ...array( CreativeStatus::Approved->value ) ) );
			foreach ( array_map( $this->convert_row( ... ), $rows ) as $row ) {
				$found[ $row['campaign_id'] ][] = $row;
			}
		}
		return $found;
	}

	/**
	 * How many ads each campaign has.
	 *
	 * @param list<int> $campaign_ids The campaigns.
	 * @return array<int, array<string, int>> By campaign and state.
	 */
	public function count_for_campaigns( array $campaign_ids ): array {
		$counts = array_fill_keys( $campaign_ids, array_fill_keys( array_column( CreativeStatus::cases(), 'value' ), 0 ) );
		if ( $campaign_ids ) {
			$rows = $this->database->select_rows( 'SELECT campaign_id, review_status, COUNT(*) AS amount FROM %i WHERE campaign_id IN (' . Database::list_placeholders( count( $campaign_ids ) ) . ') GROUP BY campaign_id, review_status', array( $this->get_full_table_name(), ...$campaign_ids ) );
			foreach ( $rows as $row ) {
				$counts[ (int) $row['campaign_id'] ][ (string) $row['review_status'] ] = (int) $row['amount'];
			}
		}
		return $counts;
	}

	/**
	 * Whether a file is part of an ad of a campaign that has not ended.
	 *
	 * @param int $media_id The file.
	 */
	public function uses_media( int $media_id ): bool {
		return null !== $this->database->select_value( 'SELECT a.id FROM %i a JOIN %i c ON c.id = a.campaign_id WHERE ( a.media_id = %d OR a.phone_media_id = %d ) AND c.status <> %s LIMIT 1', array( $this->get_full_table_name(), $this->database->get_table( 'ad_campaigns' ), $media_id, $media_id, CampaignStatus::Ended->value ) );
	}

	/**
	 * All ads of a campaign.
	 *
	 * @param int $campaign_id The campaign.
	 * @return list<array<string, mixed>>
	 */
	public function find_for_campaign( int $campaign_id ): array {
		return array_map( $this->convert_row( ... ), $this->database->select_rows( 'SELECT * FROM %i WHERE campaign_id = %d ORDER BY id LIMIT 500', array( $this->get_full_table_name(), $campaign_id ) ) );
	}

	/**
	 * Remembers whether the page behind an ad could be opened.
	 *
	 * @param int    $id      The ad.
	 * @param string $problem Empty for none.
	 */
	public function set_link_problem( int $id, string $problem ): void {
		$this->database->execute( 'UPDATE %i SET link_problem = %s WHERE id = %d', array( $this->get_full_table_name(), $problem, $id ) );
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
		return 'ad_creatives';
	}

	/**
	 * Kinds of the columns.
	 *
	 * @return array<string, 'int'|'float'|'bool'|'json'|'text'>
	 */
	protected function get_columns(): array {
		return array(
			'id'             => 'int',
			'campaign_id'    => 'int',
			'advertiser_id'  => 'int',
			'sales_user_id'  => 'int',
			'creative_type'  => 'text',
			'size'           => 'text',
			'media_id'       => 'int',
			'phone_size'     => 'text',
			'phone_media_id' => 'int',
			'headline'       => 'text',
			'body'           => 'text',
			'target_url'     => 'text',
			'alt_text'       => 'text',
			'paid_by'        => 'text',
			'network_key'    => 'text',
			'network_unit'   => 'text',
			'weight'         => 'int',
			'review_status'  => 'text',
			'review_note'    => 'text',
			'link_problem'   => 'text',
			'created_at'     => 'text',
			'created_by'     => 'int',
			'updated_at'     => 'text',
			'lock_version'   => 'int',
		);
	}

	/**
	 * Definition of the table.
	 */
	public static function get_table_definition(): string {
		return '
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				campaign_id bigint(20) unsigned NOT NULL,
				advertiser_id bigint(20) unsigned NOT NULL,
				sales_user_id bigint(20) unsigned NOT NULL,
				creative_type varchar(10) NOT NULL,
				size varchar(10) NOT NULL,
				media_id bigint(20) unsigned NOT NULL,
				phone_size varchar(10) NOT NULL,
				phone_media_id bigint(20) unsigned NOT NULL,
				headline varchar(120) NOT NULL,
				body varchar(300) NOT NULL,
				target_url varchar(1000) NOT NULL,
				alt_text varchar(300) NOT NULL,
				paid_by varchar(190) NOT NULL,
				network_key varchar(40) NOT NULL,
				network_unit varchar(120) NOT NULL,
				weight smallint(5) unsigned NOT NULL,
				review_status varchar(10) NOT NULL,
				review_note varchar(500) NOT NULL,
				link_problem varchar(190) NOT NULL,
				created_at datetime NOT NULL,
				created_by bigint(20) unsigned NOT NULL,
				updated_at datetime NOT NULL,
				lock_version int(10) unsigned NOT NULL,
				PRIMARY KEY  (id),
				KEY campaign_id (campaign_id,review_status),
				KEY review_status (review_status),
				KEY advertiser_id (advertiser_id),
				KEY sales_user_id (sales_user_id),
				KEY media_id (media_id),
				KEY phone_media_id (phone_media_id)';
	}
}
