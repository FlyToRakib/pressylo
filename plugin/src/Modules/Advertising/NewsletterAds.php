<?php
/**
 * Ads in newsletters.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Limits\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only own ads: networks do not allow theirs in emails. A click goes over an
 * address of ours, because no script runs in an email.
 */
final class NewsletterAds {

	private const SLOT           = 'newsletter_inline';
	private const REST_NAMESPACE = 'pressylo/v1';
	private const PATH           = '/public/ad-click';

	/**
	 * An email is not a page of the website, so an ad for some pages stays out.
	 */
	private const PAGE_RULES = array( 'section_ids', 'topic_ids', 'pages' );

	/**
	 * What is needed.
	 *
	 * @param AdCatalog          $catalog   Ads that may be shown now.
	 * @param AdSlots            $slots     Places.
	 * @param AdSettings         $settings  The word above an ad.
	 * @param CreativeRepository $creatives All ads.
	 * @param AdCounter          $counter   Counts.
	 * @param RateLimiter        $limiter   Remembers clicks.
	 */
	public function __construct(
		private readonly AdCatalog $catalog,
		private readonly AdSlots $slots,
		private readonly AdSettings $settings,
		private readonly CreativeRepository $creatives,
		private readonly AdCounter $counter,
		private readonly RateLimiter $limiter,
	) {
	}

	/**
	 * Adds the address for clicks.
	 */
	public function register(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			self::PATH . '/(?P<creative_id>[0-9]{1,18})/(?P<token>[0-9a-f]{20})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => $this->follow( ... ),
				'permission_callback' => '__return_true', // Public endpoint: the token belongs to one ad.
				'args'                => array( 'token' => array( 'type' => 'string' ) ),
			)
		);
	}

	/**
	 * Chooses an ad for an issue.
	 *
	 * @return array{id: int, label: string, headline: string, text: string, url: string, image_url: string, alt: string, width: int, height: int}|array{} Empty without one.
	 */
	public function choose(): array {
		$slot = $this->slots->find( self::SLOT );
		$now  = time();
		if ( ! $slot || ! $slot['is_active'] ) {
			return array();
		}
		$found = array();
		$tier  = null;
		foreach ( $this->catalog->get() as $ad ) {
			$data = $ad['data'];
			$fits = in_array( self::SLOT, $ad['slot_keys'], true )
				&& in_array( $data['type'], array( CreativeType::Image->value, CreativeType::Native->value, CreativeType::Text->value ), true )
				&& ! array_intersect_key( $ad['targeting'], array_flip( self::PAGE_RULES ) )
				&& ( $data['from'] ?? 0 ) <= $now
				&& ( ! isset( $data['until'] ) || $data['until'] > $now );
			if ( $fits && ( null === $tier || $tier === $ad['tier'] ) ) {
				// The list begins with the highest tier.
				$tier    = $ad['tier'];
				$found[] = $data;
			}
		}
		if ( ! $found ) {
			return array();
		}
		$place = wp_rand( 1, (int) array_sum( array_column( $found, 'weight' ) ) );
		$ad    = $found[0];
		foreach ( $found as $ad ) {
			$place -= $ad['weight'];
			if ( $place <= 0 ) {
				break;
			}
		}
		$size = AdSize::read( $ad['size'] ?? '' );
		/* translators: %s: name of a person, party or company. */
		$paid_by = isset( $ad['paidBy'] ) ? ' · ' . sprintf( __( 'Paid for by %s', 'pressylo' ), $ad['paidBy'] ) : '';
		return array(
			'id'        => (int) $ad['id'],
			'label'     => $this->settings->get_label() . $paid_by,
			'headline'  => (string) ( $ad['headline'] ?? '' ),
			'text'      => (string) ( $ad['text'] ?? '' ),
			'url'       => rest_url( self::REST_NAMESPACE . self::PATH . "/{$ad['id']}/" . self::sign( (int) $ad['id'] ) ),
			'image_url' => (string) ( $ad['image'] ?? '' ),
			'alt'       => (string) ( $ad['alt'] ?? '' ),
			'width'     => $size->width ?? 0,
			'height'    => $size->height ?? 0,
		);
	}

	/**
	 * Signature of an ad.
	 *
	 * @param int $creative_id The ad.
	 */
	private static function sign( int $creative_id ): string {
		return substr( hash_hmac( 'sha256', "pressylo_ad_click|{$creative_id}", wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * Leads to the advertiser. The address comes only from what was saved.
	 *
	 * @param WP_REST_Request $request From a reader.
	 * @phpstan-param WP_REST_Request<array{creative_id: string, token: string}> $request
	 */
	private function follow( WP_REST_Request $request ): WP_REST_Response {
		$params   = $request->get_url_params();
		$id       = (int) $params['creative_id'];
		$creative = hash_equals( self::sign( $id ), (string) $params['token'] ) ? $this->creatives->find( $id, AccessScope::everything() ) : null;
		if ( ! $creative || CreativeStatus::Approved->value !== $creative['review_status'] || '' === $creative['target_url'] ) {
			return new WP_REST_Response( null, 302, array( 'Location' => home_url( '/' ) ) );
		}
		if ( 0 === $this->limiter->count( "ad_click:{$id}:" . RateLimiter::get_connection( Actor::for_visitor()->address ), 1, DAY_IN_SECONDS ) ) {
			$this->counter->add_from_email( $creative, self::SLOT, 0, 1 );
		}
		return new WP_REST_Response(
			null,
			302,
			array(
				'Location'      => $creative['target_url'],
				'Cache-Control' => 'no-store',
				'X-Robots-Tag'  => 'noindex, nofollow',
			)
		);
	}

	/**
	 * Counts the emails with an ad.
	 *
	 * @param array<string, mixed> $issue "ad_id" and "sent_count".
	 */
	public function count_sent( array $issue ): void {
		$creative = $issue['ad_id'] > 0 ? $this->creatives->find( $issue['ad_id'], AccessScope::everything() ) : null;
		if ( $creative && $issue['sent_count'] > 0 ) {
			$this->counter->add_from_email( $creative, self::SLOT, $issue['sent_count'], 0 );
		}
	}
}
