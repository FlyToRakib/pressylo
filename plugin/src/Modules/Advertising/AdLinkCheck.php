<?php
/**
 * Looks whether pages behind ads open.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Once a day, for ads that are shown now.
 */
final class AdLinkCheck {

	private const MOST    = 100;
	private const SECONDS = 60;

	/**
	 * What is needed.
	 *
	 * @param CampaignRepository $campaigns What is running.
	 * @param CreativeRepository $creatives The ads.
	 * @param HttpClient         $http      Opens the pages.
	 */
	public function __construct(
		private readonly CampaignRepository $campaigns,
		private readonly CreativeRepository $creatives,
		private readonly HttpClient $http,
	) {
	}

	/**
	 * Looks at them.
	 */
	public function run(): void {
		$ads  = array_merge( ...array_values( $this->creatives->find_approved( array_column( $this->campaigns->find_running( 0 ), 'id' ) ) ) );
		$end  = time() + self::SECONDS;
		$seen = array();
		shuffle( $ads );
		foreach ( $ads as $ad ) {
			$url = $ad['target_url'];
			if ( '' === $url || time() > $end || count( $seen ) >= self::MOST ) {
				continue;
			}
			$seen[ $url ] ??= $this->find_problem( $url );
			if ( $seen[ $url ] !== $ad['link_problem'] ) {
				$this->creatives->set_link_problem( $ad['id'], $seen[ $url ] );
			}
		}
	}

	/**
	 * Why a page does not open. Pages that refuse only programs are fine.
	 *
	 * @param string $url Its address.
	 */
	private function find_problem( string $url ): string {
		try {
			// One pause for each website, so a broken one does not stop the others.
			$status = $this->http->request( 'ad_link_' . substr( md5( (string) wp_parse_url( $url, PHP_URL_HOST ) ), 0, 12 ), 'GET', $url, most_seconds: 5, most_bytes: 1000 )['status'];
		} catch ( OutsideRequestException ) {
			return __( 'The page does not answer.', 'pressylo' );
		}
		return match ( true ) {
			404 === $status, 410 === $status => __( 'The page does not exist.', 'pressylo' ),
			$status >= 500                   => __( 'The website of the advertiser has a problem.', 'pressylo' ),
			default                          => '',
		};
	}
}
