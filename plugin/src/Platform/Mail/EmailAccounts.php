<?php
/**
 * Connected email services and what they are for.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Extension\EmailProvider;
use Pressylo\Extension\EmailSignIn;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Crypto\EncryptionException;
use Pressylo\Platform\Http\ConnectedAccountRepository;
use Pressylo\Platform\Http\OutsideRequestException;
use Pressylo\Platform\Newsroom\NewsroomAddress;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keys are kept encrypted. One account for each service.
 */
final class EmailAccounts {

	public const OPTION     = 'pressylo_email';
	public const MAIN       = 'main';
	public const RESERVE    = 'reserve';
	public const NEWSLETTER = 'newsletter';
	public const ROLES      = array( self::MAIN, self::RESERVE, self::NEWSLETTER );
	public const WEBSITE    = 'website';

	private const PREFIX          = 'email_';
	private const SIGN_IN         = 'mail_sign_in_';
	private const CONNECTED       = 'connected';
	private const BROKEN          = 'broken';
	private const SIGN_IN_SECONDS = 20 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ConnectedAccountRepository $accounts  Keeps them.
	 * @param EmailProviders             $providers All services.
	 * @param NewsroomAddress            $newsroom  Where a person comes back to.
	 * @param EmailSettings              $settings  The mail server of the website.
	 */
	public function __construct(
		private readonly ConnectedAccountRepository $accounts,
		private readonly EmailProviders $providers,
		private readonly NewsroomAddress $newsroom,
		private readonly EmailSettings $settings,
	) {
	}

	/**
	 * What sends which emails. Empty: the website or its mail server. An empty
	 * reserve means none, an empty newsletter means as all others.
	 *
	 * @param string $role One of ROLES.
	 */
	public function get_way( string $role ): string {
		$ways = get_option( self::OPTION, array() );
		$way  = is_array( $ways ) && is_string( $ways[ $role ] ?? null ) ? $ways[ $role ] : '';
		return in_array( $way, array( '', self::WEBSITE ), true ) || $this->find( $way ) ? $way : '';
	}

	/**
	 * Whether newsletters would leave through the website itself, without a service and without a mail server.
	 */
	public function needs_service_for_newsletters(): bool {
		$way = $this->get_way( self::NEWSLETTER );
		$way = '' === $way ? $this->get_way( self::MAIN ) : $way;
		return in_array( $way, array( '', self::WEBSITE ), true ) && ! $this->settings->uses_own_server();
	}

	/**
	 * Saves what sends which emails.
	 *
	 * @param string $role One of ROLES.
	 * @param string $way  Key of a service, "website" or empty.
	 */
	public function set_way( string $role, string $way ): void {
		$ways = array();
		foreach ( self::ROLES as $name ) {
			$ways[ $name ] = $name === $role ? $way : $this->get_way( $name );
		}
		// The website is what stands behind an empty value here.
		$ways[ self::MAIN ] = self::WEBSITE === $ways[ self::MAIN ] ? '' : $ways[ self::MAIN ];
		if ( $ways[ self::RESERVE ] === $ways[ self::MAIN ] || ( '' === $ways[ self::MAIN ] && self::WEBSITE === $ways[ self::RESERVE ] ) ) {
			$ways[ self::RESERVE ] = '';
		}
		update_option( self::OPTION, $ways );
	}

	/**
	 * A connected account.
	 *
	 * @param string $key Key of the service.
	 * @return array<string, mixed>|null
	 */
	private function find( string $key ): ?array {
		return isset( $this->providers->get_all()[ $key ] ) ? $this->accounts->find_for_service( self::PREFIX . $key ) : null;
	}

	/**
	 * All services for people.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function describe_all(): array {
		$result = array();
		foreach ( $this->providers->get_all() as $key => $provider ) {
			$row    = $this->find( $key );
			$saved  = $row ? $this->accounts->read_credentials( $row ) : array();
			$fields = array();
			foreach ( $provider->get_fields() as $name => $field ) {
				$fields[] = array(
					'name'        => $name,
					'label'       => $field['label'],
					'help'        => $field['help'],
					'is_secret'   => $field['is_secret'],
					'is_required' => ! ( $field['is_optional'] ?? false ),
					'value'       => $field['is_secret'] ? '' : (string) ( $saved['keys'][ $name ] ?? '' ),
				);
			}
			$help     = $provider->get_event_help();
			$result[] = array(
				'key'          => $key,
				'label'        => $provider->get_label(),
				'fields'       => $fields,
				'is_sign_in'   => $provider instanceof EmailSignIn,
				'is_connected' => null !== $row,
				'is_tested'    => true === ( $saved['is_tested'] ?? false ),
				'is_working'   => $row && self::CONNECTED === $row['status'],
				'event_help'   => $help,
				'event_url'    => $row && '' !== $help ? rest_url( EmailEventRoute::REST_NAMESPACE . EmailEventRoute::PATH . "/{$key}/{$saved['secret']}" ) : '',
			);
		}
		return $result;
	}

	/**
	 * Schema of describe_all().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		$flag = InputFields::flag();
		return array(
			'key'          => $text,
			'label'        => $text,
			'fields'       => InputFields::describe_list(
				array(
					'name'        => $text,
					'label'       => $text,
					'help'        => $text,
					'is_secret'   => $flag,
					'is_required' => $flag,
					'value'       => $text,
				)
			),
			'is_sign_in'   => $flag,
			'is_connected' => $flag,
			'is_tested'    => $flag,
			'is_working'   => $flag,
			'event_help'   => $text,
			'event_url'    => $text,
		);
	}

	/**
	 * Connects a service, or gives it new keys.
	 *
	 * @param EmailProvider         $provider The service.
	 * @param array<string, string> $keys     What the person entered.
	 * @param int                   $user_id  Who it is.
	 * @return string Address where the person signs in, or empty when all is done.
	 */
	public function connect( EmailProvider $provider, array $keys, int $user_id ): string {
		if ( ! $provider instanceof EmailSignIn ) {
			$provider->check( $keys );
			$this->save( $provider, $keys, $user_id );
			return '';
		}
		$sign_in = array(
			'keys'     => $keys,
			'state'    => wp_generate_password( 40, false ),
			'verifier' => wp_generate_password( 64, false ),
		);
		$this->accounts->replace( self::SIGN_IN . $provider->get_key(), $provider->get_label(), $sign_in, $user_id );
		return $provider->get_sign_in_url( $keys, $this->get_return_address(), $sign_in['state'], $sign_in['verifier'] );
	}

	/**
	 * Where a service sends a person back to.
	 */
	public function get_return_address(): string {
		return $this->newsroom->get_url( 'settings/email' );
	}

	/**
	 * The person has come back from the service.
	 *
	 * @param string $state   From the address.
	 * @param string $code    From the address.
	 * @param int    $user_id The same person.
	 * @throws MailFailure When it was somebody else, too late, or refused.
	 */
	public function finish_sign_in( string $state, string $code, int $user_id ): EmailProvider {
		foreach ( $this->accounts->find_group( self::SIGN_IN ) as $row ) {
			$provider = $this->providers->get_all()[ substr( $row['service'], strlen( self::SIGN_IN ) ) ] ?? null;
			$sign_in  = $this->accounts->read_credentials( $row );
			if ( ! $provider instanceof EmailSignIn || $user_id !== $row['created_by'] || strtotime( "{$row['created_at']} UTC" ) < time() - self::SIGN_IN_SECONDS || ! hash_equals( (string) ( $sign_in['state'] ?? '' ), $state ) ) {
				continue;
			}
			// A code works once, so this sign-in is over in any case.
			$this->accounts->forget_one( $row['id'] );
			$this->save( $provider, $provider->finish_sign_in( $sign_in['keys'], $code, $this->get_return_address(), $sign_in['verifier'] ), $user_id );
			return $provider;
		}
		throw new MailFailure( esc_html__( 'This sign-in is not valid any more. Please begin again.', 'pressylo' ) );
	}

	/**
	 * Saves checked keys. Our address for the service stays the same.
	 *
	 * @param EmailProvider         $provider The service.
	 * @param array<string, string> $keys     The keys.
	 * @param int                   $user_id  Who it is.
	 */
	private function save( EmailProvider $provider, array $keys, int $user_id ): void {
		$old    = $this->find( $provider->get_key() );
		$secret = $old ? $this->accounts->read_credentials( $old )['secret'] : strtolower( wp_generate_password( 40, false ) );
		$this->accounts->replace(
			self::PREFIX . $provider->get_key(),
			$provider->get_label(),
			array(
				'keys'      => $keys,
				'secret'    => $secret,
				'is_tested' => false,
			),
			$user_id
		);
	}

	/**
	 * What is saved for a service.
	 *
	 * @param string $key Key of the service.
	 * @return array{keys: array<string, string>, secret: string}|null
	 */
	public function read( string $key ): ?array {
		$row   = $this->find( $key );
		$saved = $row ? $this->accounts->read_credentials( $row ) : null;
		return $saved ? array(
			'keys'   => $saved['keys'],
			'secret' => $saved['secret'],
		) : null;
	}

	/**
	 * Whether a test email has arrived at the service.
	 *
	 * @param string $key Key of the service.
	 */
	public function is_tested( string $key ): bool {
		$row = $this->find( $key );
		return $row && true === ( $this->accounts->read_credentials( $row )['is_tested'] ?? false );
	}

	/**
	 * Sends emails through a service, all at the same time. Old keys are
	 * renewed first, by one process at a time.
	 *
	 * @param string              $key    Key of the service.
	 * @param list<OutgoingEmail> $emails The emails.
	 * @return list<MailFailure|null> In the same order. Null when it was taken.
	 * @throws MailFailure When none was taken.
	 */
	public function send( string $key, array $emails ): array {
		$row = $this->find( $key );
		if ( ! $row ) {
			throw new MailFailure( esc_html__( 'This email service is not connected any more.', 'pressylo' ), wants_reserve: true );
		}
		$provider = $this->providers->get( $key );
		try {
			$results = $provider->send_many( $emails, $provider instanceof EmailSignIn ? $this->renew( $provider, $row ) : $this->accounts->read_credentials( $row )['keys'] );
		} catch ( EncryptionException ) {
			$this->mark_as_broken( $row['id'], $key );
			throw new MailFailure( esc_html__( 'The saved key of the email service cannot be read any more. Please connect it again.', 'pressylo' ), wants_reserve: true, is_key_wrong: true );
		} catch ( MailFailure $failure ) {
			if ( $failure->is_key_wrong ) {
				$this->mark_as_broken( $row['id'], $key );
			}
			throw $failure;
		}
		if ( array_filter( $results, static fn( ?MailFailure $failure ): bool => $failure && $failure->is_key_wrong ) ) {
			$this->mark_as_broken( $row['id'], $key );
		}
		return $results;
	}

	/**
	 * Keys that work now.
	 *
	 * @param EmailSignIn          $provider The service.
	 * @param array<string, mixed> $row      The account.
	 * @return array<string, string>
	 * @throws MailFailure When they cannot be renewed.
	 */
	private function renew( EmailSignIn $provider, array $row ): array {
		$keys = $this->accounts->read_credentials( $row )['keys'];
		if ( (int) $keys['renew_at'] > time() ) {
			return $keys;
		}
		try {
			return $this->accounts->run_alone(
				$row['id'],
				function () use ( $provider ): array {
					$row   = $this->find( $provider->get_key() ) ?? array();
					$known = $this->accounts->read_credentials( $row );
					if ( (int) $known['keys']['renew_at'] > time() ) {
						return $known['keys'];
					}
					$keys = $provider->renew( $known['keys'] );
					$this->accounts->change( $row, array( 'keys' => $keys ) + $known, self::CONNECTED, null, $row['name'] );
					return $keys;
				}
			);
		} catch ( OutsideRequestException $error ) {
			throw new MailFailure( $error->getMessage(), wants_reserve: true ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Kept in the log and escaped where it is shown.
		}
	}

	/**
	 * A test email was taken.
	 *
	 * @param string $key Key of the service.
	 */
	public function mark_as_tested( string $key ): void {
		$row = $this->find( $key );
		if ( $row ) {
			$this->accounts->change( $row, array( 'is_tested' => true ) + $this->accounts->read_credentials( $row ), self::CONNECTED, null, $row['name'] );
		}
	}

	/**
	 * The service does not accept the keys any more.
	 *
	 * @param int    $id  The account.
	 * @param string $key Key of the service.
	 */
	private function mark_as_broken( int $id, string $key ): void {
		$row = $this->find( $key );
		if ( $row && $id === $row['id'] && self::CONNECTED === $row['status'] ) {
			$this->accounts->set_status( $id, self::BROKEN );
		}
	}

	/**
	 * Forgets a service. What it was for goes back to the website.
	 *
	 * @param EmailProvider $provider The service.
	 */
	public function disconnect( EmailProvider $provider ): void {
		foreach ( self::ROLES as $role ) {
			if ( $provider->get_key() === $this->get_way( $role ) ) {
				$this->set_way( $role, '' );
			}
		}
		$this->accounts->forget( self::PREFIX . $provider->get_key() );
	}

	/**
	 * Services that need a person.
	 *
	 * @return list<string>
	 */
	public function find_problems(): array {
		$problems = array();
		foreach ( $this->providers->get_all() as $key => $provider ) {
			if ( self::BROKEN === ( $this->find( $key )['status'] ?? '' ) ) {
				/* translators: %s: name of an email service. */
				$problems[] = sprintf( __( '%s does not accept its key any more. Connect it again in the email settings.', 'pressylo' ), $provider->get_label() );
			}
		}
		return $problems;
	}
}
