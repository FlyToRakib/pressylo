<?php
/**
 * Ads that can be shown now or soon.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Cache\PreparedLists;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same for every page, so it is made once for some minutes.
 */
final class AdCatalog {

	/**
	 * Campaigns that begin later are not in a page yet.
	 */
	public const HOURS_AHEAD = 24;

	private const SECONDS = 5 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository     $campaigns   Campaigns.
	 * @param CampaignSlotRepository $places      Their places.
	 * @param CreativeRepository     $creatives   Their ads.
	 * @param AdvertiserRepository   $advertisers Kinds of advertisers.
	 * @param AdSettings             $settings    What is refused.
	 * @param PreparedLists          $lists       Keeps it for some minutes.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly CampaignSlotRepository $places,
		private readonly CreativeRepository $creatives,
		private readonly AdvertiserRepository $advertisers,
		private readonly AdSettings $settings,
		private readonly PreparedLists $lists,
	) {
	}

	/**
	 * All of them.
	 *
	 * @return list<array{tier: string, advertiser_id: int, slot_keys: list<string>, targeting: array<string, list<int|string>>, data: array<string, mixed>}> The highest tier first. "data" is what the browser gets.
	 */
	public function get(): array {
		/**
		 * As made below.
		 *
		 * @var list<array{tier: string, advertiser_id: int, slot_keys: list<string>, targeting: array<string, list<int|string>>, data: array<string, mixed>}> $ads
		 */
		$ads = $this->lists->get( 'ads', self::SECONDS, $this->make( ... ) );
		return $ads;
	}

	/**
	 * Reads them.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function make(): array {
		$campaigns   = $this->campaigns->find_running( self::HOURS_AHEAD );
		$ids         = array_column( $campaigns, 'id' );
		$places      = $this->places->find_for_campaigns( $ids );
		$creatives   = $this->creatives->find_approved( $ids );
		$categories  = array_column( $this->advertisers->find_many( array_values( array_unique( array_filter( array_column( $campaigns, 'advertiser_id' ) ) ) ), AccessScope::everything() ), 'category', 'id' );
		$refused     = $this->settings->read()['refused_categories'];
		$attachments = array();
		foreach ( $creatives as $rows ) {
			array_push( $attachments, ...array_column( $rows, 'media_id' ), ...array_column( $rows, 'phone_media_id' ) );
		}
		_prime_post_caches( array_values( array_filter( $attachments ) ), false, true );
		$ads = array();
		foreach ( $campaigns as $campaign ) {
			$category = $categories[ $campaign['advertiser_id'] ] ?? '';
			$total    = array_sum( array_column( $creatives[ $campaign['id'] ], 'weight' ) );
			if ( in_array( $category, $refused, true ) ) {
				continue;
			}
			foreach ( $creatives[ $campaign['id'] ] as $creative ) {
				$ads[] = array(
					'tier'          => $campaign['priority_tier'],
					'advertiser_id' => $campaign['advertiser_id'],
					'slot_keys'     => $places[ $campaign['id'] ],
					'targeting'     => $campaign['targeting'],
					'data'          => array_filter(
						array(
							'id'         => $creative['id'],
							'campaign'   => $campaign['id'],
							'tier'       => PriorityTier::from( $campaign['priority_tier'] )->get_rank(),
							'from'       => (int) strtotime( $campaign['starts_at'] . ' UTC' ),
							'until'      => null === $campaign['ends_at'] ? 0 : (int) strtotime( $campaign['ends_at'] . ' UTC' ),
							'weight'     => max( 1, (int) round( 10 * $campaign['present_weight'] * $creative['weight'] / $total ) ),
							'most'       => $campaign['frequency_cap'],
							'days'       => $campaign['targeting']['days'] ?? array(),
							'hours'      => $campaign['targeting']['hours'] ?? array(),
							'advertiser' => $campaign['advertiser_id'],
							'category'   => AdvertiserCategory::General->value === $category ? '' : $category,
						) + self::describe_creative( $creative ),
						static fn( mixed $value ): bool => ! in_array( $value, array( '', 0, array() ), true )
					),
				);
			}
		}
		usort( $ads, static fn( array $a, array $b ): int => ( $a['data']['tier'] ?? 0 ) <=> ( $b['data']['tier'] ?? 0 ) );
		return $ads;
	}

	/**
	 * What the browser shows.
	 *
	 * @param array<string, mixed> $creative The ad.
	 * @return array<string, mixed>
	 */
	private static function describe_creative( array $creative ): array {
		$is_video = CreativeType::Video->value === $creative['creative_type'];
		return array(
			'type'       => $creative['creative_type'],
			'size'       => $creative['size'],
			'phoneSize'  => $creative['phone_size'],
			'image'      => $is_video ? '' : (string) wp_get_attachment_image_url( $creative['media_id'], CreativeType::Native->value === $creative['creative_type'] ? 'medium' : 'full' ),
			'phoneImage' => (string) wp_get_attachment_image_url( $creative['phone_media_id'], 'full' ),
			'video'      => $is_video ? (string) wp_get_attachment_url( $creative['media_id'] ) : '',
			'headline'   => $creative['headline'],
			'text'       => $creative['body'],
			'url'        => $creative['target_url'],
			'alt'        => $creative['alt_text'],
			'paidBy'     => $creative['paid_by'],
			'network'    => $creative['network_key'],
			'unit'       => $creative['network_unit'],
		);
	}
}
