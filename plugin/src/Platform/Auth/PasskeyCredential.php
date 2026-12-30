<?php
/**
 * What is kept of a passkey.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing in here is secret: the private key never leaves the device.
 */
final readonly class PasskeyCredential {

	/**
	 * Creates the record.
	 *
	 * @param string $id                Name of the passkey, given by the device (binary).
	 * @param int    $algorithm         One of the constants of CosePublicKey.
	 * @param string $public_key        PEM text, or the 32 bytes of an Ed25519 key.
	 * @param int    $signature_counter Last known counter of the device. Many devices always send 0.
	 */
	public function __construct(
		public string $id,
		public int $algorithm,
		public string $public_key,
		public int $signature_counter
	) {
	}
}
