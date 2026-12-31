<?php
/**
 * A campaign is seen too little.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Notifications\NewNotification;
use Pressylo\Platform\Notifications\Recipients;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For those whose campaign it is.
 */
final class CampaignBehindPlan extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository $campaigns  The campaigns.
	 * @param Recipients         $recipients Finds people by their rights.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly Recipients $recipients,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'campaign_behind_plan';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'A campaign is seen too little', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'campaign_behind_plan';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "campaign_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		$row = $this->campaigns->find( $payload['campaign_id'], AccessScope::everything() );
		return $row ? new NewNotification( "campaign_behind_plan:{$payload['campaign_id']}:" . gmdate( 'Y-W' ), "ads/campaigns/{$row['id']}", array( 'campaign' => $row['name'] ), 'ad_campaign', $row['id'] ) : null;
	}

	/**
	 * Whose campaign it is.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->campaigns->find( $payload['campaign_id'], AccessScope::everything() );
		return $row ? $this->recipients->find_with_permission(
			'view_ad_reports',
			array(
				'own'        => $row['sales_user_id'],
				'advertiser' => $row['advertiser_id'],
			)
		) : array();
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'A campaign is behind its plan', 'pressylo' ),
			'text'  => __( '"{campaign}" is seen less often than planned. Add places, or let it run longer.', 'pressylo' ),
		);
	}

	/**
	 * What the words may use.
	 *
	 * @return array<string, string>
	 */
	public function get_placeholders(): array {
		return array(
			'campaign' => __( 'Name of the campaign', 'pressylo' ),
		);
	}

	/**
	 * Channels that are on at first.
	 *
	 * @return list<string>
	 */
	public function get_start_channels(): array {
		return array( 'email' );
	}

	/**
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'view_ad_reports';
	}
}
