<?php
/**
 * An ad waits.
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
 * For those who approve ads.
 */
final class CreativeWaits extends NotificationType {

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository $campaigns  The campaigns.
	 * @param CreativeRepository $creatives  The creatives.
	 * @param Recipients         $recipients Finds people by their rights.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly CreativeRepository $creatives,
		private readonly Recipients $recipients,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'creative_waits';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'An ad waits for approval', 'pressylo' );
	}

	/**
	 * The event.
	 */
	public function get_event(): string {
		return 'creative_submitted';
	}

	/**
	 * What is remembered.
	 *
	 * @param array<string, mixed> $payload "creative_id" and "campaign_id".
	 */
	public function describe( array $payload ): ?NewNotification {
		$row = $this->campaigns->find( $payload['campaign_id'], AccessScope::everything() );
		return $row ? new NewNotification( "creative_waits:{$payload['creative_id']}", 'ads/creatives', array( 'campaign' => $row['name'] ), 'ad_creative', $payload['creative_id'] ) : null;
	}

	/**
	 * Everybody who may approve it.
	 *
	 * @param array<string, mixed> $payload As above.
	 * @return list<int>
	 */
	public function get_recipients( array $payload ): array {
		$row = $this->campaigns->find( $payload['campaign_id'], AccessScope::everything() );
		return $row ? $this->recipients->find_with_permission(
			'approve_creatives',
			array(
				'own'        => $row['sales_user_id'],
				'advertiser' => $row['advertiser_id'],
			)
		) : array();
	}

	/**
	 * Others may have done it.
	 */
	public function get_watched_record(): string {
		return 'ad_creative';
	}

	/**
	 * Whether nothing waits any more.
	 *
	 * @param int $record_id The record.
	 */
	public function is_done( int $record_id ): bool {
		return CreativeStatus::Waiting->value !== ( $this->creatives->find( $record_id, AccessScope::everything() )['review_status'] ?? '' );
	}

	/**
	 * The words.
	 *
	 * @param array<string, mixed> $content What was remembered.
	 * @return array{title: string, text: string}
	 */
	public function write( array $content ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The placeholders are filled in later.
		return array(
			'title' => __( 'An ad waits', 'pressylo' ),
			'text'  => __( 'An ad for "{campaign}" waits for approval.', 'pressylo' ),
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
	 * Others never get it.
	 */
	public function get_permission(): string {
		return 'approve_creatives';
	}
}
