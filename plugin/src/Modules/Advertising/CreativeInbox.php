<?php
/**
 * Ads that wait for approval.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\InboxItem;
use Pressylo\Extension\InboxSource;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Accounts\StaffAccounts;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For everybody who approves ads.
 */
final class CreativeInbox implements InboxSource {

	/**
	 * What is needed.
	 *
	 * @param CreativeRepository $rows      The ads.
	 * @param CampaignRepository $campaigns Their campaigns.
	 * @param Policy             $policy    Rights and limits.
	 */
	public function __construct(
		private readonly CreativeRepository $rows,
		private readonly CampaignRepository $campaigns,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'advertising.creatives';
	}

	/**
	 * Heading of the group.
	 */
	public function get_label(): string {
		return __( 'Ads to approve', 'pressylo' );
	}

	/**
	 * How many wait.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function count( Actor $actor ): int {
		$scope = $this->policy->get_scope( $actor, 'approve_creatives' );
		return $scope->is_empty() ? 0 : $this->rows->count( $scope, array( 'review_status' => CreativeStatus::Waiting->value ) );
	}

	/**
	 * What waits.
	 *
	 * @param Actor $actor Who is asking.
	 * @param int   $limit Most items.
	 * @return list<InboxItem>
	 */
	public function list( Actor $actor, int $limit ): array {
		$scope = $this->policy->get_scope( $actor, 'approve_creatives' );
		$rows  = $scope->is_empty() ? array() : $this->rows->list( $scope, new ListQuery( array( 'review_status' => CreativeStatus::Waiting->value ), 'id', false, $limit ) )->rows;
		$names = array_column( $this->campaigns->find_many( array_values( array_unique( array_column( $rows, 'campaign_id' ) ) ), AccessScope::everything() ), 'name', 'id' );
		return array_map(
			static fn( array $row ): InboxItem => new InboxItem( $row['id'], '' === $row['headline'] ? CreativeType::from( $row['creative_type'] )->get_label() . " {$row['size']}" : $row['headline'], "ads/creatives?item={$row['id']}", $row['created_at'], $row['lock_version'], $names[ $row['campaign_id'] ] ?? '', StaffAccounts::get_name( $row['created_by'] ) ),
			$rows
		);
	}
}
