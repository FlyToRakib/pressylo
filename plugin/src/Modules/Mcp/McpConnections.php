<?php
/**
 * Rules of connected AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Mcp;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\ActorLimits;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An app gets a short token and one for renewing it. Each works once. If an old
 * one comes back, somebody has copied it, and the connection ends.
 */
final class McpConnections {

	private const TOKEN_PREFIX   = 'pressylo_app_';
	private const REFRESH_PREFIX = 'pressylo_renew_';
	private const CODE_SECONDS   = 5 * MINUTE_IN_SECONDS;
	private const TOKEN_SECONDS  = HOUR_IN_SECONDS;
	private const UNUSED_SECONDS = 90 * DAY_IN_SECONDS;
	private const USED_SECONDS   = 5 * MINUTE_IN_SECONDS;

	/**
	 * An answer can get lost on the way. For so long the old token works again.
	 */
	private const LOST_SECONDS = MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param McpConnectionRepository $connections All connections.
	 * @param ExtensionRegistries     $registries  All permissions.
	 * @param Policy                  $policy      Who may do what.
	 */
	public function __construct(
		private readonly McpConnectionRepository $connections,
		private readonly ExtensionRegistries $registries,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'id'              => InputFields::id(),
			'name'            => $text,
			'host'            => $text,
			'may_save_drafts' => InputFields::flag(),
			'may_publish'     => InputFields::flag(),
			'created_at'      => $text,
			'last_used_at'    => $text,
			'expires_at'      => $text,
		);
	}

	/**
	 * A connection for people. Never its secrets.
	 *
	 * @param array<string, mixed> $row The connection.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		return array(
			'id'              => $row['id'],
			'name'            => $row['client_name'],
			'host'            => $row['client_host'],
			'may_save_drafts' => $row['may_save_drafts'],
			'may_publish'     => $row['may_publish'],
			'created_at'      => Moment::format( $row['created_at'] ),
			'last_used_at'    => Moment::format( $row['last_used_at'] ),
			'expires_at'      => Moment::format( $row['expires_at'] ),
		);
	}

	/**
	 * The person has said yes.
	 *
	 * @param array{app: AiApp, redirect_uri: string, state: string, code_challenge: string} $request         What the app wants.
	 * @param int                                                                            $user_id         The person.
	 * @param bool                                                                           $may_save_drafts Whether it changes own drafts at once.
	 * @param bool                                                                           $may_publish     Whether it may prepare publishing.
	 * @return array{0: int, 1: string} The connection and the code for the app.
	 */
	public function allow( array $request, int $user_id, bool $may_save_drafts, bool $may_publish ): array {
		$code = AiApps::encode( random_bytes( 32 ) );
		$id   = $this->connections->insert(
			array(
				'user_id'         => $user_id,
				'client_id'       => $request['app']->id,
				'client_name'     => $request['app']->name,
				'client_host'     => mb_substr( '' === $request['app']->host ? (string) wp_parse_url( $request['redirect_uri'], PHP_URL_HOST ) : $request['app']->host, 0, 190 ),
				'redirect_uri'    => $request['redirect_uri'],
				'may_save_drafts' => $may_save_drafts,
				'may_publish'     => $may_publish,
				'code_hash'       => hash( 'sha256', $code ),
				'code_challenge'  => $request['code_challenge'],
			),
			$user_id
		);
		return array( $id, $code );
	}

	/**
	 * Gives tokens for a code.
	 *
	 * @param string $code         The code.
	 * @param string $client_id    Name of the app.
	 * @param string $redirect_uri Address that the code was sent to.
	 * @param string $verifier     Proof that it is the same app that has asked.
	 * @return array{access_token: string, refresh_token: string, expires_in: int}|null Null when something is wrong.
	 */
	public function exchange_code( string $code, string $client_id, string $redirect_uri, string $verifier ): ?array {
		$row = '' === $code ? null : $this->connections->find_by_code( hash( 'sha256', $code ) );
		if ( ! $row || null !== $row['revoked_at'] ) {
			return null;
		}
		if ( null !== $row['token_hash'] ) {
			// The code was used before.
			$this->connections->end( $row['id'] );
			return null;
		}
		$is_right = self::get_time( $row['created_at'] ) > time() - self::CODE_SECONDS
			&& hash_equals( $row['client_id'], $client_id )
			&& hash_equals( $row['redirect_uri'], $redirect_uri )
			&& 1 === preg_match( '/^[A-Za-z0-9._~-]{43,128}$/D', $verifier )
			&& hash_equals( $row['code_challenge'], AiApps::encode( hash( 'sha256', $verifier, true ) ) );
		return $is_right ? $this->create_tokens( $row ) : null;
	}

	/**
	 * Gives new tokens for a renewal token.
	 *
	 * @param string $token     The renewal token.
	 * @param string $client_id Name of the app.
	 * @return array{access_token: string, refresh_token: string, expires_in: int}|null Null when something is wrong.
	 */
	public function renew( string $token, string $client_id ): ?array {
		$hash = hash( 'sha256', $token );
		$row  = str_starts_with( $token, self::REFRESH_PREFIX ) ? $this->connections->find_by_refresh_token( $hash ) : null;
		if ( ! $row || ! hash_equals( $row['client_id'], $client_id ) || ! $this->is_active( $row ) ) {
			return null;
		}
		if ( $hash !== $row['refresh_hash'] && self::get_time( $row['refreshed_at'] ) < time() - self::LOST_SECONDS ) {
			$this->connections->end( $row['id'] );
			return null;
		}
		return $this->create_tokens( $row );
	}

	/**
	 * The app behind a token.
	 *
	 * @param string $token What was sent.
	 * @return array{0: Actor, 1: array<string, mixed>}|null Null when it does not work, for whatever reason.
	 */
	public function recognise( string $token ): ?array {
		$row = str_starts_with( $token, self::TOKEN_PREFIX ) ? $this->connections->find_by_token( hash( 'sha256', $token ) ) : null;
		if ( ! $row || self::get_time( $row['token_expires_at'] ) <= time() || ! $this->is_active( $row ) ) {
			return null;
		}
		if ( self::get_time( $row['last_used_at'] ) < time() - self::USED_SECONDS ) {
			$this->connections->mark_used( $row['id'] );
		}
		return array( $this->create_actor( $row ), $row );
	}

	/**
	 * Whether the connection may be used, and its person still works here.
	 *
	 * @param array<string, mixed> $row The connection.
	 */
	private function is_active( array $row ): bool {
		$user = get_userdata( $row['user_id'] );
		return null === $row['revoked_at'] && self::get_time( $row['expires_at'] ) > time() && $user && $this->policy->is_staff( $user ) && $this->policy->can( $this->create_actor( $row ), 'connect_ai_apps' );
	}

	/**
	 * The person, with what the app may do at most.
	 *
	 * @param array<string, mixed> $row The connection.
	 */
	private function create_actor( array $row ): Actor {
		$permissions = array_keys( $this->registries->permissions->get_all() );
		return Actor::for_program( $row['user_id'], Surface::Mcp, $row['id'], new ActorLimits( $row['may_publish'] ? $permissions : array_values( array_diff( $permissions, array( 'publish_through_ai_apps' ) ) ) ) );
	}

	/**
	 * Makes both tokens.
	 *
	 * @param array<string, mixed> $row The connection.
	 * @return array{access_token: string, refresh_token: string, expires_in: int}|null
	 */
	private function create_tokens( array $row ): ?array {
		$token   = self::TOKEN_PREFIX . AiApps::encode( random_bytes( 32 ) );
		$refresh = self::REFRESH_PREFIX . AiApps::encode( random_bytes( 32 ) );
		$is_done = $this->connections->renew( $row, hash( 'sha256', $token ), gmdate( 'Y-m-d H:i:s', time() + self::TOKEN_SECONDS ), hash( 'sha256', $refresh ), gmdate( 'Y-m-d H:i:s', time() + self::UNUSED_SECONDS ) );
		return $is_done ? array(
			'access_token'  => $token,
			'refresh_token' => $refresh,
			'expires_in'    => self::TOKEN_SECONDS,
		) : null;
	}

	/**
	 * A moment as a number.
	 *
	 * @param string|null $utc Moment in UTC.
	 */
	private static function get_time( ?string $utc ): int {
		return null === $utc ? 0 : (int) strtotime( "{$utc} UTC" );
	}
}
