<?php
/**
 * A mailbox where a person signs in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Extension;

use Pressylo\Platform\Mail\MailFailure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its keys are renewed again and again.
 */
abstract class EmailSignIn extends EmailProvider {

	/**
	 * Address where a person signs in.
	 *
	 * @param array<string, string> $keys What the person entered.
	 */
	abstract protected function get_sign_in_address( array $keys ): string;

	/**
	 * Address that gives out keys.
	 *
	 * @param array<string, string> $keys What the person entered.
	 */
	abstract protected function get_key_address( array $keys ): string;

	/**
	 * What we want to be allowed.
	 */
	abstract protected function get_rights(): string;

	/**
	 * More values for the sign-in.
	 *
	 * @return array<string, string>
	 */
	protected function get_sign_in_values(): array {
		return array();
	}

	/**
	 * What a person enters.
	 *
	 * @return array{client_id: array{label: string, help: string, is_secret: bool}, client_secret: array{label: string, help: string, is_secret: bool}}
	 */
	public function get_fields(): array {
		return array(
			'client_id'     => array(
				'label'     => 'Client ID',
				'help'      => '',
				'is_secret' => false,
			),
			'client_secret' => array(
				'label'     => 'Client Secret',
				'help'      => '',
				'is_secret' => true,
			),
		);
	}

	/**
	 * The person has signed in, so the keys are right.
	 *
	 * @param array<string, string> $keys By name of the field.
	 */
	public function check( array $keys ): void {
	}

	/**
	 * Address where a person signs in.
	 *
	 * @param array<string, string> $keys      What the person entered.
	 * @param string                $return_to Where the person comes back to.
	 * @param string                $state     Comes back unchanged.
	 * @param string                $verifier  Secret of this sign-in.
	 */
	final public function get_sign_in_url( array $keys, string $return_to, string $state, string $verifier ): string {
		return $this->get_sign_in_address( $keys ) . '?' . http_build_query(
			array(
				'response_type'         => 'code',
				'client_id'             => $keys['client_id'],
				'redirect_uri'          => $return_to,
				'scope'                 => $this->get_rights(),
				'state'                 => $state,
				'code_challenge'        => rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required by OAuth 2.0.
				'code_challenge_method' => 'S256',
			) + $this->get_sign_in_values(),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}

	/**
	 * Turns the code of a sign-in into keys.
	 *
	 * @param array<string, string> $keys      What the person entered.
	 * @param string                $code      From the service.
	 * @param string                $return_to As in the address.
	 * @param string                $verifier  As in the address.
	 * @return array<string, string>
	 */
	final public function finish_sign_in( array $keys, string $code, string $return_to, string $verifier ): array {
		return $this->fetch_keys(
			$keys,
			array(
				'grant_type'    => 'authorization_code',
				'code'          => $code,
				'redirect_uri'  => $return_to,
				'code_verifier' => $verifier,
			)
		);
	}

	/**
	 * Fresh keys for old ones. "renew_at" tells when it is time.
	 *
	 * @param array<string, string> $keys The old ones.
	 * @return array<string, string>
	 */
	final public function renew( array $keys ): array {
		return $this->fetch_keys(
			$keys,
			array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $keys['refresh_token'] ?? '',
			)
		);
	}

	/**
	 * Asks for keys.
	 *
	 * @param array<string, string> $keys   What is known.
	 * @param array<string, string> $values What the service wants to know.
	 * @return array<string, string>
	 * @throws MailFailure When it refuses.
	 */
	private function fetch_keys( array $keys, array $values ): array {
		$answer = $this->ask(
			'POST',
			$this->get_key_address( $keys ),
			array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
			http_build_query(
				$values + array(
					'client_id'     => $keys['client_id'],
					'client_secret' => $keys['client_secret'],
				)
			)
		);
		$body   = $answer['body'];
		// Some give a new one each time, some keep the first.
		$refresh = (string) ( $body['refresh_token'] ?? $keys['refresh_token'] ?? '' );
		if ( empty( $body['access_token'] ) || '' === $refresh ) {
			throw $this->refuse( $answer['status'], $body['error_description'] ?? $body['error'] ?? '', is_key_wrong: $answer['status'] < 500 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
		return array(
			'access_token'  => (string) $body['access_token'],
			'refresh_token' => $refresh,
			'renew_at'      => (string) ( time() + (int) ( $body['expires_in'] ?? HOUR_IN_SECONDS ) - 5 * MINUTE_IN_SECONDS ),
		) + $keys;
	}
}
