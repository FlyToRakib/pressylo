<?php
/**
 * Ad networks and their accounts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Advertising;

use Pressylo\Extension\AdNetwork;
use Pressylo\Extension\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Google is connected in the same way as every network of an add-on.
 */
final class AdNetworks {

	private const OPTION = 'pressylo_ad_networks';

	/**
	 * All of them.
	 *
	 * @var Registry<AdNetwork>|null
	 */
	private ?Registry $networks = null;

	/**
	 * All of them.
	 *
	 * @return array<string, AdNetwork> By key.
	 */
	public function get_all(): array {
		if ( ! $this->networks ) {
			$this->networks = new Registry( AdNetwork::class );
			$this->networks->add( GoogleAds::describe_adsense(), GoogleAds::describe_ad_manager() );
			/**
			 * Adds another ad network.
			 *
			 * @since 1.0.0
			 *
			 * @param Registry<AdNetwork> $registry All networks.
			 */
			do_action( 'pressylo_register_ad_networks', $this->networks );
		}
		return $this->networks->get_all();
	}

	/**
	 * One of them.
	 *
	 * @param string $key Its key.
	 */
	public function find( string $key ): ?AdNetwork {
		return $this->get_all()[ $key ] ?? null;
	}

	/**
	 * Number of our account. Empty when it is not connected.
	 *
	 * @param string $key The network.
	 */
	public function get_account( string $key ): string {
		return $this->read()[ $key ] ?? '';
	}

	/**
	 * Whether any network is connected.
	 */
	public function has_account(): bool {
		return array() !== $this->read();
	}

	/**
	 * Saves the number of an account.
	 *
	 * @param string $key     The network.
	 * @param string $account Its number. Empty takes it away.
	 */
	public function save_account( string $key, string $account ): void {
		update_option( self::OPTION, array_filter( array( $key => $account ) + $this->read(), static fn( string $number ): bool => '' !== $number ) );
	}

	/**
	 * Lines that connected networks need in ads.txt.
	 *
	 * @return list<string>
	 */
	public function get_ads_txt_lines(): array {
		$lines = array();
		foreach ( $this->get_all() as $key => $network ) {
			$account = $this->get_account( $key );
			if ( '' !== $account && '' !== $network->ads_txt_line ) {
				$lines[] = sprintf( $network->ads_txt_line, $account );
			}
		}
		return $lines;
	}

	/**
	 * All accounts.
	 *
	 * @return array<string, string> By network.
	 */
	private function read(): array {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? array_filter( $saved, is_string( ... ) ) : array();
	}
}
