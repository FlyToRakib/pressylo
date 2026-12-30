<?php
/**
 * Our accounts in social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\SocialNetwork;
use Pressylo\Extension\SocialSignIn;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Http\ConnectedAccountRepository;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keys are encrypted and never shown again.
 */
final class SocialAccounts {

	public const IMAGES = array( 'card', 'photo', 'link' );

	private const TEXT            = "{headline}\n\n{url}";
	private const PREFIX          = 'social_';
	private const WAITING         = 'waiting';
	private const CONNECTED       = 'connected';
	private const BROKEN          = 'broken';
	private const SIGN_IN_SECONDS = 20 * MINUTE_IN_SECONDS;
	private const WARNING_DAYS    = 7;

	/**
	 * What is needed.
	 *
	 * @param ConnectedAccountRepository $accounts Keeps them.
	 * @param SocialNetworks             $networks All networks.
	 * @param NewsroomAddress            $newsroom Where a person comes back to.
	 */
	public function __construct(
		private readonly ConnectedAccountRepository $accounts,
		private readonly SocialNetworks $networks,
		private readonly NewsroomAddress $newsroom,
	) {
	}

	/**
	 * What a person chooses for an account.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_option_fields(): array {
		return array(
			'is_automatic' => InputFields::flag(),
			// Empty means all of them.
			'section_ids'  => InputFields::ids( 200 ),
			'text'         => array( 'default' => self::TEXT ) + InputFields::text( 1000 ),
			'image'        => array( 'default' => self::IMAGES[0] ) + InputFields::choice( self::IMAGES ),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text   = array( 'type' => 'string' );
		$number = array( 'type' => 'integer' );
		return array(
			'id'         => $number,
			'version'    => $number,
			'network'    => $text,
			'label'      => $text,
			'name'       => $text,
			'is_working' => InputFields::flag(),
			'expires_at' => $text,
			'text_limit' => $number,
			'options'    => InputFields::describe( self::get_option_fields() ),
		);
	}

	/**
	 * All connected accounts. Those of a network that is gone are left out.
	 *
	 * @return array<int, array<string, mixed>> By id.
	 */
	public function get_all(): array {
		$accounts = array();
		foreach ( $this->accounts->find_group( self::PREFIX ) as $row ) {
			if ( self::WAITING !== $row['status'] && $this->networks->find( self::name_network( $row ) ) ) {
				$accounts[ $row['id'] ] = $row;
			}
		}
		return $accounts;
	}

	/**
	 * One account.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not connected.
	 */
	public function find( int $id ): array {
		return $this->get_all()[ $id ] ?? throw ActionException::not_found();
	}

	/**
	 * Network of an account.
	 *
	 * @param array<string, mixed> $row The account.
	 */
	public static function name_network( array $row ): string {
		return substr( $row['service'], strlen( self::PREFIX ) );
	}

	/**
	 * Network of an account.
	 *
	 * @param array<string, mixed> $row The account.
	 * @throws ActionException When its add-on is gone.
	 */
	public function get_network( array $row ): SocialNetwork {
		return $this->networks->find( self::name_network( $row ) ) ?? throw ActionException::not_found();
	}

	/**
	 * What a person has chosen for an account.
	 *
	 * @param array<string, mixed> $row The account.
	 * @return array{is_automatic: bool, section_ids: list<int>, text: string, image: string}
	 */
	public function get_options( array $row ): array {
		$options = $this->accounts->read_credentials( $row )['options'] ?? array();
		return array(
			'is_automatic' => (bool) ( $options['is_automatic'] ?? false ),
			'section_ids'  => array_map( intval( ... ), array_values( $options['section_ids'] ?? array() ) ),
			'text'         => (string) ( $options['text'] ?? self::TEXT ),
			'image'        => (string) ( $options['image'] ?? self::IMAGES[0] ),
		);
	}

	/**
	 * An account for people and programs.
	 *
	 * @param array<string, mixed> $row The account.
	 * @return array<string, mixed>
	 */
	public function describe( array $row ): array {
		$network = $this->get_network( $row );
		return array(
			'id'         => $row['id'],
			'version'    => $row['lock_version'],
			'network'    => $network->get_key(),
			'label'      => $network->get_label(),
			'name'       => $row['name'],
			'is_working' => self::CONNECTED === $row['status'],
			'expires_at' => $row['expires_at'] ? mysql2date( DATE_ATOM, $row['expires_at'], false ) : '',
			'text_limit' => $network->get_text_limit(),
			'options'    => $this->get_options( $row ),
		);
	}

	/**
	 * Connects an account, or gives an old one new keys.
	 *
	 * @param SocialNetwork         $network    The network.
	 * @param array<string, string> $keys       What the person entered.
	 * @param int                   $account_id The old account, or 0.
	 * @param int                   $user_id    Who it is.
	 * @return array{account: array<string, mixed>|null, sign_in_url: string} One of the two.
	 */
	public function connect( SocialNetwork $network, array $keys, int $account_id, int $user_id ): array {
		if ( $network instanceof SocialSignIn ) {
			return array(
				'account'     => null,
				'sign_in_url' => $this->begin_sign_in( $network, $keys, $account_id, $user_id ),
			);
		}
		return array(
			'account'     => $this->save( $network, $network->check( $keys ), $account_id, $user_id ),
			'sign_in_url' => '',
		);
	}

	/**
	 * Remembers the sign-in and gives its address.
	 *
	 * @param SocialSignIn          $network    The network.
	 * @param array<string, string> $keys       What the person entered.
	 * @param int                   $account_id The old account, or 0.
	 * @param int                   $user_id    Who it is.
	 */
	private function begin_sign_in( SocialSignIn $network, array $keys, int $account_id, int $user_id ): string {
		foreach ( $this->accounts->find_group( self::PREFIX ) as $row ) {
			if ( self::WAITING === $row['status'] && ( $user_id === $row['created_by'] || strtotime( "{$row['created_at']} UTC" ) < time() - self::SIGN_IN_SECONDS ) ) {
				$this->accounts->forget_one( $row['id'] );
			}
		}
		$sign_in = array(
			'keys'       => $keys,
			'account_id' => $account_id,
			'state'      => wp_generate_password( 40, false ),
			'verifier'   => wp_generate_password( 64, false ),
		);
		$this->accounts->add( self::PREFIX . $network->get_key(), $network->get_label(), $sign_in, $user_id, self::WAITING );
		return $network->get_sign_in_url( $keys['client_id'], $this->get_return_address(), $sign_in['state'], $sign_in['verifier'] );
	}

	/**
	 * Where a network sends a person back to.
	 */
	public function get_return_address(): string {
		return $this->newsroom->get_url( 'settings/social' );
	}

	/**
	 * The person has come back from the network.
	 *
	 * @param string $state   From the address.
	 * @param string $code    From the address.
	 * @param int    $user_id The same person.
	 * @return array<string, mixed> The account.
	 * @throws SocialException When it was somebody else, too late, or refused.
	 */
	public function finish_sign_in( string $state, string $code, int $user_id ): array {
		foreach ( $this->accounts->find_group( self::PREFIX ) as $row ) {
			$network = $this->networks->find( self::name_network( $row ) );
			if ( self::WAITING !== $row['status'] || $user_id !== $row['created_by'] || ! $network instanceof SocialSignIn || strtotime( "{$row['created_at']} UTC" ) < time() - self::SIGN_IN_SECONDS ) {
				continue;
			}
			$sign_in = $this->accounts->read_credentials( $row );
			if ( hash_equals( (string) ( $sign_in['state'] ?? '' ), $state ) ) {
				// A code works once, so this sign-in is over in any case.
				$this->accounts->forget_one( $row['id'] );
				$keys = $network->finish_sign_in( $sign_in['keys'], $code, $this->get_return_address(), $sign_in['verifier'] );
				return $this->save( $network, $network->check( $keys ), $sign_in['account_id'], $user_id );
			}
		}
		throw new SocialException( esc_html__( 'This sign-in is not valid any more. Please begin again.', 'pressylo' ) );
	}

	/**
	 * Saves checked keys.
	 *
	 * @param SocialNetwork                                                          $network    The network.
	 * @param array{name: string, keys: array<string, string>, expires_at: int} $checked    From the network.
	 * @param int                                                                    $account_id The old account, or 0.
	 * @param int                                                                    $user_id    Who it is.
	 * @return array<string, mixed> The account.
	 */
	private function save( SocialNetwork $network, array $checked, int $account_id, int $user_id ): array {
		$old     = $this->get_all()[ $account_id ] ?? null;
		$expires = $checked['expires_at'] ? gmdate( 'Y-m-d H:i:s', $checked['expires_at'] ) : null;
		if ( $old && self::PREFIX . $network->get_key() === $old['service'] ) {
			$this->accounts->change( $old, array( 'keys' => $checked['keys'] ) + $this->accounts->read_credentials( $old ), self::CONNECTED, $expires, $checked['name'] );
			return $this->find( $account_id );
		}
		return $this->find( $this->accounts->add( self::PREFIX . $network->get_key(), $checked['name'], array( 'keys' => $checked['keys'] ), $user_id, self::CONNECTED, $expires ) );
	}

	/**
	 * Saves what a person has chosen.
	 *
	 * @param array<string, mixed> $row     The account.
	 * @param array<string, mixed> $options The choices.
	 * @return array<string, mixed> The account.
	 */
	public function change_options( array $row, array $options ): array {
		$this->accounts->change( $row, array( 'options' => $options + $this->get_options( $row ) ) + $this->accounts->read_credentials( $row ), $row['status'], $row['expires_at'], $row['name'] );
		return $this->find( $row['id'] );
	}

	/**
	 * Forgets an account.
	 *
	 * @param array<string, mixed> $row The account.
	 */
	public function disconnect( array $row ): void {
		$this->accounts->forget_one( $row['id'] );
	}

	/**
	 * Keys that work now. Old ones are renewed, by one process at a time.
	 *
	 * @param array<string, mixed> $row The account.
	 * @return array<string, string>
	 */
	public function get_keys( array $row ): array {
		$keys    = $this->accounts->read_credentials( $row )['keys'] ?? array();
		$network = $this->get_network( $row );
		if ( ! $network instanceof SocialSignIn || (int) ( $keys['renew_at'] ?? 0 ) > time() ) {
			return $keys;
		}
		return $this->accounts->run_alone(
			$row['id'],
			function () use ( $row, $network ): array {
				$row   = $this->find( $row['id'] );
				$known = $this->accounts->read_credentials( $row );
				if ( (int) ( $known['keys']['renew_at'] ?? 0 ) > time() ) {
					return $known['keys'];
				}
				$keys = $network->renew( $known['keys'] ) + $known['keys'];
				$this->accounts->change( $row, array( 'keys' => $keys ) + $known, self::CONNECTED, $row['expires_at'], $row['name'] );
				return $keys;
			}
		);
	}

	/**
	 * The network does not accept the keys any more.
	 *
	 * @param int $id The account.
	 */
	public function mark_as_broken( int $id ): void {
		$row = $this->get_all()[ $id ] ?? null;
		if ( $row && self::CONNECTED === $row['status'] ) {
			$this->accounts->change( $row, $this->accounts->read_credentials( $row ), self::BROKEN, $row['expires_at'], $row['name'] );
		}
	}

	/**
	 * Accounts that need a person.
	 *
	 * @return list<string>
	 */
	public function find_problems(): array {
		$problems = array();
		foreach ( $this->get_all() as $row ) {
			$label = $this->get_network( $row )->get_label() . ', ' . $row['name'];
			if ( self::BROKEN === $row['status'] ) {
				/* translators: %s: network and account. */
				$problems[] = sprintf( __( '%s: connect the account again. Nothing is posted there.', 'pressylo' ), $label );
			} elseif ( $row['expires_at'] && strtotime( "{$row['expires_at']} UTC" ) < time() + self::WARNING_DAYS * DAY_IN_SECONDS ) {
				/* translators: 1: network and account, 2: a day. */
				$problems[] = sprintf( __( '%1$s: its key ends on %2$s. Connect the account again with a new one.', 'pressylo' ), $label, wp_date( (string) get_option( 'date_format' ), (int) strtotime( "{$row['expires_at']} UTC" ) ) );
			}
		}
		return $problems;
	}
}
