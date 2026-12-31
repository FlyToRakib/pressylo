<?php
/**
 * A profile on X.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\SocialSignIn;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API v2. A person signs in at X once. The keys are renewed every two hours.
 */
final class XProfile implements SocialSignIn {

	private const API         = 'https://api.x.com/2';
	private const SIGN_IN     = 'https://x.com/i/oauth2/authorize';
	private const RIGHTS      = 'tweet.read tweet.write users.read media offline.access';
	private const TEXT_LIMIT  = 280;
	private const LINK_LENGTH = 23;
	private const IMAGE_BYTES = 5 * MB_IN_BYTES;

	/**
	 * What is needed.
	 *
	 * @param SocialClient $client Sends requests.
	 */
	public function __construct( private readonly SocialClient $client ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'x_profile';
	}

	/**
	 * Name of the network.
	 */
	public function get_label(): string {
		return 'X';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool}>
	 */
	public function get_fields(): array {
		return array(
			'client_id'     => array(
				'label'     => 'Client ID',
				'help'      => __( 'From your app in the developer console of X, under OAuth 2.0. The kind of app is "Web App".', 'pressylo' ),
				'is_secret' => false,
			),
			'client_secret' => array(
				'label'     => 'Client Secret',
				'help'      => __( 'X charges money for each post, and much more for a post with a link. That is why our posts there have no link. Look at its prices first.', 'pressylo' ),
				'is_secret' => true,
			),
		);
	}

	/**
	 * Most characters of a text.
	 */
	public function get_text_limit(): int {
		return self::TEXT_LIMIT;
	}

	/**
	 * Characters of a text. Links count 23, letters of most scripts 1, others 2.
	 *
	 * @param string $text The text.
	 */
	public function count_text( string $text ): int {
		$links = 0;
		$text  = (string) preg_replace( '#https?://\S+#u', '', $text, -1, $links );
		$whole = mb_strlen( $text );
		return $links * self::LINK_LENGTH + 2 * $whole - (int) preg_match_all( '/[\x{0}-\x{10FF}\x{2000}-\x{200D}\x{2010}-\x{201F}\x{2032}-\x{2037}]/u', $text );
	}

	/**
	 * Address where a person signs in.
	 *
	 * @param string $client_id Of the app.
	 * @param string $return_to Where X sends the person afterwards.
	 * @param string $state     Comes back unchanged.
	 * @param string $verifier  Secret of this sign-in.
	 */
	public function get_sign_in_url( string $client_id, string $return_to, string $state, string $verifier ): string {
		return self::SIGN_IN . '?' . http_build_query(
			array(
				'response_type'         => 'code',
				'client_id'             => $client_id,
				'redirect_uri'          => $return_to,
				'scope'                 => self::RIGHTS,
				'state'                 => $state,
				'code_challenge'        => rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required by OAuth 2.0.
				'code_challenge_method' => 'S256',
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}

	/**
	 * Turns the code of a sign-in into keys.
	 *
	 * @param array<string, string> $keys      "client_id" and "client_secret".
	 * @param string                $code      From X.
	 * @param string                $return_to As in the address.
	 * @param string                $verifier  As in the address.
	 * @return array<string, string> Keys for check().
	 */
	public function finish_sign_in( array $keys, string $code, string $return_to, string $verifier ): array {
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
	 * Fresh keys for old ones. The old ones do not work afterwards.
	 *
	 * @param array<string, string> $keys The old ones.
	 * @return array<string, string>
	 */
	public function renew( array $keys ): array {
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
	 * @param array<string, string> $keys   Of the app.
	 * @param array<string, string> $values What X wants to know.
	 * @return array<string, string>
	 * @throws SocialException When X refuses them.
	 */
	private function fetch_keys( array $keys, array $values ): array {
		$answer = $this->client->ask(
			$this->get_key(),
			'POST',
			self::API . '/oauth2/token',
			array(
				'Authorization' => 'Basic ' . base64_encode( rawurlencode( $keys['client_id'] ) . ':' . rawurlencode( $keys['client_secret'] ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required by HTTP.
				'Content-Type'  => 'application/x-www-form-urlencoded',
			),
			http_build_query( $values )
		);
		if ( empty( $answer['body']['access_token'] ) || empty( $answer['body']['refresh_token'] ) ) {
			throw SocialException::needs_account( (string) ( $answer['body']['error_description'] ?? $answer['body']['error'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		return array(
			'client_id'     => $keys['client_id'],
			'client_secret' => $keys['client_secret'],
			'access_token'  => (string) $answer['body']['access_token'],
			'refresh_token' => (string) $answer['body']['refresh_token'],
			'renew_at'      => (string) ( time() + (int) ( $answer['body']['expires_in'] ?? 2 * HOUR_IN_SECONDS ) - 5 * MINUTE_IN_SECONDS ),
		);
	}

	/**
	 * Asks who has signed in.
	 *
	 * @param array<string, string> $keys From finish_sign_in().
	 * @return array{name: string, keys: array<string, string>, expires_at: int}
	 */
	public function check( array $keys ): array {
		$user = $this->ask( 'GET', '/users/me', $keys );
		return array(
			'name'       => '@' . (string) ( $user['username'] ?? '' ),
			'keys'       => array( 'username' => (string) ( $user['username'] ?? '' ) ) + $keys,
			'expires_at' => 0,
		);
	}

	/**
	 * Posts something.
	 *
	 * @param SocialMessage         $message What.
	 * @param array<string, string> $keys    From check().
	 * @return array{id: string, url: string}
	 */
	public function publish( SocialMessage $message, array $keys ): array {
		$post  = array( 'text' => $message->text );
		$bytes = $message->shows_image ? $message->read_image( self::IMAGE_BYTES ) : '';
		if ( '' !== $bytes ) {
			$media = $this->ask(
				'POST',
				'/media/upload',
				$keys,
				array(
					'media'          => base64_encode( $bytes ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- X wants pictures in this form.
					'media_category' => 'tweet_image',
				)
			);
			if ( ! empty( $media['id'] ) ) {
				$post['media'] = array( 'media_ids' => array( (string) $media['id'] ) );
			}
		}
		$sent = $this->ask( 'POST', '/tweets', $keys, $post, $message->unique_key );
		$id   = (string) ( $sent['id'] ?? '' );
		return array(
			'id'  => $id,
			'url' => 'https://x.com/' . ( $keys['username'] ?? 'i' ) . "/status/{$id}",
		);
	}

	/**
	 * Takes a post away.
	 *
	 * @param string                $id   The post.
	 * @param array<string, string> $keys From check().
	 */
	public function delete( string $id, array $keys ): void {
		$this->ask( 'DELETE', '/tweets/' . rawurlencode( $id ), $keys );
	}

	/**
	 * One request.
	 *
	 * @param string                    $method     GET, POST or DELETE.
	 * @param string                    $path       Its path.
	 * @param array<string, string>     $keys       The keys.
	 * @param array<string, mixed>|null $values     Values to send.
	 * @param string                    $unique_key For a new post, so X never makes it twice.
	 * @return array<string, mixed>
	 * @throws SocialException When X refuses it.
	 */
	private function ask( string $method, string $path, array $keys, ?array $values = null, string $unique_key = '' ): array {
		$headers = array( 'Authorization' => "Bearer {$keys['access_token']}" );
		if ( '' !== $unique_key ) {
			$headers['Idempotency-Key'] = $unique_key;
		}
		$answer = $this->client->ask( $this->get_key(), $method, self::API . $path, $headers, $values, '' !== $unique_key );
		if ( $answer['status'] < 300 && is_array( $answer['body']['data'] ?? null ) ) {
			return $answer['body']['data'];
		}
		$text = (string) ( $answer['body']['detail'] ?? $answer['body']['errors'][0]['message'] ?? $answer['body']['title'] ?? $answer['status'] );
		if ( 401 === $answer['status'] ) {
			throw SocialException::needs_account( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		/* translators: 1: name of a network, 2: its words. */
		throw new SocialException( esc_html( sprintf( __( '%1$s says: %2$s', 'pressylo' ), 'X', $text ) ) );
	}
}
