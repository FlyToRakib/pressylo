<?php
/**
 * A network where a person signs in to connect an account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Modules\SocialPublishing\SocialException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its keys are renewed again and again.
 */
interface SocialSignIn extends SocialNetwork {

	/**
	 * Address where a person signs in.
	 *
	 * @param string $client_id Of the app.
	 * @param string $return_to Where the network sends the person afterwards.
	 * @param string $state     Comes back unchanged.
	 * @param string $verifier  Secret of this sign-in.
	 */
	public function get_sign_in_url( string $client_id, string $return_to, string $state, string $verifier ): string;

	/**
	 * Turns the code of a sign-in into keys.
	 *
	 * @param array<string, string> $keys      What the person entered.
	 * @param string                $code      From the network.
	 * @param string                $return_to As in the address.
	 * @param string                $verifier  As in the address.
	 * @return array<string, string> Keys for check().
	 * @throws SocialException When the network refuses it.
	 */
	public function finish_sign_in( array $keys, string $code, string $return_to, string $verifier ): array;

	/**
	 * Fresh keys for old ones. "renew_at" tells when it is time.
	 *
	 * @param array<string, string> $keys The old ones.
	 * @return array<string, string>
	 * @throws SocialException When the network refuses it.
	 */
	public function renew( array $keys ): array;
}
