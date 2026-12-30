<?php
/**
 * What the ad team sees of networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accounts, and the file in which they stand for everybody to read.
 */
final class AdNetworkFacts {

	/**
	 * What is needed.
	 *
	 * @param AdNetworks $networks All networks.
	 * @param AdsTxt     $file     The file ads.txt.
	 */
	public function __construct(
		private readonly AdNetworks $networks,
		private readonly AdsTxt $file,
	) {
	}

	/**
	 * Everything.
	 *
	 * @return array{networks: list<array<string, string>>, ads_txt: array<string, mixed>}
	 */
	public function describe(): array {
		$networks = array();
		foreach ( $this->networks->get_all() as $key => $network ) {
			$networks[] = array(
				'key'           => $key,
				'label'         => $network->label,
				'account'       => $this->networks->get_account( $key ),
				'account_label' => $network->account_label,
				'account_help'  => $network->account_help,
				'unit_label'    => $network->unit_label,
				'unit_help'     => $network->unit_help,
			);
		}
		return array(
			'networks' => $networks,
			'ads_txt'  => array(
				'own_text' => $this->file->get_own_text(),
				'text'     => $this->file->get_text(),
				'url'      => home_url( '/ads.txt' ),
				'problems' => $this->file->find_problems(),
			),
		);
	}
}
