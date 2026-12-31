<?php
/**
 * Cloudflare keeps finished pages in many cities.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\PageCache;

use Pressylo\Core\Installation;
use Pressylo\Extension\CdnProvider;
use Pressylo\Platform\Http\ConnectedAccountRepository;
use Pressylo\Platform\Http\HttpClient;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two rules at Cloudflare are ours: keep public pages as our header says, and
 * never keep private ones. Rules of the owner are never changed.
 */
final class Cloudflare implements CdnProvider {

	public const SERVICE = 'cloudflare';

	/**
	 * Read on every page, so it is loaded together with the others of WordPress.
	 */
	private const IS_CONNECTED = 'pressylo_is_cloudflare_connected';

	private const API        = 'https://api.cloudflare.com/client/v4';
	private const PHASE      = 'http_request_cache_settings';
	private const MOST_ITEMS = 100;

	/**
	 * What is needed.
	 *
	 * @param HttpClient                 $client       Sends requests.
	 * @param ConnectedAccountRepository $accounts     Keeps the key.
	 * @param NewsroomAddress            $newsroom     Where the Newsroom is.
	 * @param Installation               $installation Knows where the area for readers is.
	 */
	public function __construct(
		private readonly HttpClient $client,
		private readonly ConnectedAccountRepository $accounts,
		private readonly NewsroomAddress $newsroom,
		private readonly Installation $installation,
	) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return self::SERVICE;
	}

	/**
	 * Name of the network.
	 */
	public function get_label(): string {
		return 'Cloudflare';
	}

	/**
	 * Whether it is connected.
	 */
	public function is_connected(): bool {
		return '1' === get_option( self::IS_CONNECTED );
	}

	/**
	 * What people may know about the connection.
	 *
	 * @return array{domain: string, key_end: string, has_rules: bool}|null
	 */
	public function describe(): ?array {
		$access = $this->read_access();
		return $access ? array(
			'domain'    => $access['domain'],
			'key_end'   => substr( $access['token'], -4 ),
			'has_rules' => array() !== $access['rule_ids'],
		) : null;
	}

	/**
	 * Connects it. The key is checked first.
	 *
	 * @param string $token   Key from Cloudflare.
	 * @param int    $user_id Who connects it.
	 * @throws OutsideRequestException When Cloudflare does not accept the key.
	 */
	public function connect( string $token, int $user_id ): void {
		$zone = $this->find_zone( $token );
		if ( ! $zone ) {
			throw new OutsideRequestException( esc_html__( 'Cloudflare does not know this website with this key. Is the domain at Cloudflare, and may the key read its zone?', 'pressylo' ) );
		}
		$access = array(
			'token'      => $token,
			'zone_id'    => $zone['id'],
			'domain'     => $zone['name'],
			'ruleset_id' => '',
			'rule_ids'   => array(),
		);
		// Without this right the key would be of no use.
		$this->clear( $access, array( 'purge_everything' => true ) );
		$this->disconnect();
		try {
			$access = array_merge( $access, $this->add_rules( $access ) );
		} catch ( OutsideRequestException ) {
			// The key may not set rules. The screen shows them, to be set by hand.
			$access['rule_ids'] = array();
		}
		$this->accounts->replace( self::SERVICE, $zone['name'], $access, $user_id );
		update_option( self::IS_CONNECTED, '1', true );
	}

	/**
	 * Takes our rules away and forgets the key.
	 */
	public function disconnect(): void {
		$access = $this->read_access();
		foreach ( $access['rule_ids'] ?? array() as $id ) {
			try {
				$this->ask( $access['token'], 'DELETE', "/zones/{$access['zone_id']}/rulesets/{$access['ruleset_id']}/rules/{$id}" );
			} catch ( OutsideRequestException ) {
				// The key may be deleted there already. It is forgotten here in any case.
				break;
			}
		}
		$this->accounts->forget( self::SERVICE );
		update_option( self::IS_CONNECTED, '', true );
	}

	/**
	 * Files that Cloudflare keeps without being asked. Many servers send them
	 * without a time, and our rule for pages would then not keep them.
	 */
	private const FILES = array( 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'pdf', 'mp4', 'webm', 'mp3' );

	/**
	 * The two rules, as Cloudflare writes them. The last one wins.
	 *
	 * @return list<array{description: string, expression: string, action: string, action_parameters: array<string, mixed>}>
	 */
	public function get_rules(): array {
		$host    = self::get_host();
		$folder  = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		$private = array();
		foreach ( array( '/' . $this->newsroom->get_base(), '/' . $this->installation->get_account_bases()[0], '/wp-admin', '/wp-login.php' ) as $path ) {
			$private[] = "starts_with(http.request.uri.path, \"{$folder}{$path}\")";
		}
		foreach ( array( 'wordpress_logged_in', 'wp-postpass', 'comment_author' ) as $cookie ) {
			$private[] = "http.cookie contains \"{$cookie}\"";
		}
		$private[] = 'http.request.uri.query contains "preview="';
		return array(
			array(
				'description'       => 'Pressylo: keep public pages as the website says',
				'expression'        => "(http.host eq \"{$host}\" and not lower(http.request.uri.path.extension) in {\"" . implode( '" "', self::FILES ) . '"})',
				'action'            => 'set_cache_settings',
				'action_parameters' => array(
					'cache'       => true,
					// Pages that say nothing are not kept.
					'edge_ttl'    => array( 'mode' => 'bypass_by_default' ),
					'browser_ttl' => array( 'mode' => 'respect_origin' ),
				),
			),
			array(
				'description'       => 'Pressylo: never keep private pages',
				'expression'        => "(http.host eq \"{$host}\" and (" . implode( ' or ', $private ) . '))',
				'action'            => 'set_cache_settings',
				'action_parameters' => array( 'cache' => false ),
			),
		);
	}

	/**
	 * Clears by mark.
	 *
	 * @param list<string> $marks Marks.
	 */
	public function clear_marks( array $marks ): bool {
		foreach ( array_chunk( $marks, self::MOST_ITEMS ) as $part ) {
			if ( ! $this->clear( $this->read_access(), array( 'tags' => $part ), true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Clears single pages.
	 *
	 * @param list<string> $addresses Full addresses.
	 */
	public function clear_addresses( array $addresses ): void {
		foreach ( array_chunk( $addresses, self::MOST_ITEMS ) as $part ) {
			$this->clear( $this->read_access(), array( 'files' => $part ) );
		}
	}

	/**
	 * Clears everything.
	 */
	public function clear_all(): void {
		$this->clear( $this->read_access(), array( 'purge_everything' => true ) );
	}

	/**
	 * Sends one request to clear.
	 *
	 * @param array<string, mixed>|null $access    Key and zone.
	 * @param array<string, mixed>      $what      What Cloudflare forgets.
	 * @param bool                      $has_other Whether there is another way when too much was asked.
	 * @return bool False when too much was asked in this minute.
	 * @throws OutsideRequestException When it was not done.
	 */
	private function clear( ?array $access, array $what, bool $has_other = false ): bool {
		if ( ! $access ) {
			throw new OutsideRequestException( esc_html__( 'Cloudflare is not connected.', 'pressylo' ) );
		}
		return null !== $this->ask( $access['token'], 'POST', "/zones/{$access['zone_id']}/purge_cache", $what, $has_other );
	}

	/**
	 * Adds our rules after those of the owner.
	 *
	 * @param array<string, mixed> $access Key and zone.
	 * @return array{ruleset_id: string, rule_ids: list<string>}
	 * @throws OutsideRequestException When the key may not do it.
	 */
	private function add_rules( array $access ): array {
		$zone = "/zones/{$access['zone_id']}/rulesets";
		$set  = $this->ask( $access['token'], 'GET', "{$zone}/phases/" . self::PHASE . '/entrypoint', array(), true );
		if ( ! $set ) {
			$set = $this->ask(
				$access['token'],
				'POST',
				$zone,
				array(
					'name'  => 'Cache rules',
					'kind'  => 'zone',
					'phase' => self::PHASE,
					'rules' => array(),
				)
			);
		}
		$id    = (string) ( $set['id'] ?? '' );
		$known = array_column( $set['rules'] ?? array(), 'id' );
		foreach ( $this->get_rules() as $rule ) {
			$set = $this->ask( $access['token'], 'POST', "{$zone}/{$id}/rules", $rule );
		}
		return array(
			'ruleset_id' => $id,
			'rule_ids'   => array_values( array_map( strval( ... ), array_diff( array_column( $set['rules'] ?? array(), 'id' ), $known ) ) ),
		);
	}

	/**
	 * Finds the domain of this website at Cloudflare.
	 *
	 * @param string $token Key.
	 * @return array{id: string, name: string}|null
	 */
	private function find_zone( string $token ): ?array {
		$parts = explode( '.', self::get_host() );
		while ( isset( $parts[1] ) ) {
			$zone = $this->ask( $token, 'GET', '/zones?name=' . rawurlencode( implode( '.', $parts ) ) )[0] ?? null;
			if ( is_array( $zone ) && 1 === preg_match( '/^[a-f0-9]{32}$/D', (string) ( $zone['id'] ?? '' ) ) ) {
				return array(
					'id'   => $zone['id'],
					'name' => (string) $zone['name'],
				);
			}
			array_shift( $parts );
		}
		return null;
	}

	/**
	 * Asks Cloudflare.
	 *
	 * @param string               $token     Key.
	 * @param string               $method    GET, POST or DELETE.
	 * @param string               $path      Rest of the address.
	 * @param array<string, mixed> $body      What is sent.
	 * @param bool                 $may_fail  Whether "not found" and "too much" are answers.
	 * @return array<array-key, mixed>|null The result. Null for "not found" and "too much".
	 * @throws OutsideRequestException When Cloudflare refuses.
	 */
	private function ask( string $token, string $method, string $path, array $body = array(), bool $may_fail = false ): ?array {
		$answer = $this->client->request(
			self::SERVICE,
			$method,
			self::API . $path,
			array(
				'Authorization' => "Bearer {$token}",
				'Content-Type'  => 'application/json',
			),
			$body ? (string) wp_json_encode( $body ) : ''
		);
		if ( $may_fail && in_array( $answer['status'], array( 404, 429 ), true ) ) {
			return null;
		}
		$content = json_decode( $answer['body'], true );
		if ( $answer['status'] >= 300 ) {
			$reason = is_array( $content ) ? (string) ( $content['errors'][0]['message'] ?? '' ) : '';
			/* translators: 1: number of an error, 2: reason in English. */
			throw new OutsideRequestException( esc_html( sprintf( __( 'Cloudflare answered with error %1$d. %2$s', 'pressylo' ), $answer['status'], $reason ) ) );
		}
		return is_array( $content ) && is_array( $content['result'] ?? null ) ? $content['result'] : array();
	}

	/**
	 * Key and zone.
	 *
	 * @return array{token: string, zone_id: string, domain: string, ruleset_id: string, rule_ids: list<string>}|null
	 */
	private function read_access(): ?array {
		$row = $this->accounts->find_for_service( self::SERVICE );
		/**
		 * As it was saved by connect().
		 *
		 * @var array{token: string, zone_id: string, domain: string, ruleset_id: string, rule_ids: list<string>}|null $access
		 */
		$access = $row ? $this->accounts->read_credentials( $row ) : null;
		return $access;
	}

	/**
	 * Name of this website.
	 */
	private static function get_host(): string {
		return strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	}
}
