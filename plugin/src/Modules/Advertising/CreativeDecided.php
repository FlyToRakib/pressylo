<?php
/**
 * An ad was approved or refused.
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
 * For the advertiser and the seller.
 */
final class CreativeDecided extends NotificationType {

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
		return 'creative_decided';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An ad was approved or refused', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'creative_decided';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "creative_id", "campaign_id" and "is_approved".
	 */
	public function describe( array $payload ): ?NewNotification {
		$row = $this->campaigns->find( $payload['campaign_id'], AccessScope::everything() );
		return $row ? new NewNotification(
			"creative_decided:{$payload['creative_id']}:" . gmdate( 'YmdHi' ),
			"ads/campaigns/{$row['id']}",
			array(
				'campaign'    => $row['name'],
				'is_approved' => $payload['is_approved'],
			),
			'ad_campaign',
			$row['id']
		) : null;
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
			'view_own_campaigns',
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
	public function write( array $content ): array {
		return array(
			'title' => empty( $content['is_approved'] ) ? __( 'An ad was refused', 'pressylo' ) : __( 'An ad was approved', 'pressylo' ),
			'text'  => empty( $content['is_approved'] ) ? __( 'An ad for "{campaign}" was refused. Open it to see why.', 'pressylo' ) : __( 'An ad for "{campaign}" was approved.', 'pressylo' ),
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
		return 'view_own_campaigns';
	}
}
