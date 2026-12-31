<?php
/**
 * All networks where articles can be posted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\Registry;
use Pressylo\Extension\SocialNetwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those of an add-on work like our own.
 */
final class SocialNetworks {

	/**
	 * All of them.
	 *
	 * @var Registry<SocialNetwork>|null
	 */
	private ?Registry $networks = null;

	/**
	 * What is needed.
	 *
	 * @param SocialClient $client Sends requests.
	 */
	public function __construct( private readonly SocialClient $client ) {
	}

	/**
	 * All of them.
	 *
	 * @return array<string, SocialNetwork> By key.
	 */
	public function get_all(): array {
		if ( ! $this->networks ) {
			$this->networks = new Registry( SocialNetwork::class );
			$this->networks->add( new FacebookPage( $this->client ), new XProfile( $this->client ), new TelegramChannel( $this->client ), new LinkedInPage( $this->client ) );
			/**
			 * Adds another social network.
			 *
			 * @since 1.0.0
			 *
			 * @param Registry<SocialNetwork> $registry All networks.
			 */
			do_action( 'pressylo_register_social_networks', $this->networks );
		}
		return $this->networks->get_all();
	}

	/**
	 * One of them.
	 *
	 * @param string $key Its key.
	 */
	public function find( string $key ): ?SocialNetwork {
		return $this->get_all()[ $key ] ?? null;
	}
}
