<?php
/**
 * Rules of keys.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\ActorLimits;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\Moment;
use Pressylo\Platform\Http\AddressGuard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes keys, recognises them, and ends them.
 */
final class ApiKeys {

	public const PREFIX = 'pressylo_';
	public const MOST   = 100;

	/**
	 * Nothing works without it, so every key has it and nobody is asked.
	 */
	private const ALWAYS = 'access_newsroom';

	private const USED_SECONDS = 5 * MINUTE_IN_SECONDS;

	/**
	 * What is needed.
	 *
	 * @param ApiKeyRepository    $keys       All keys.
	 * @param ExtensionRegistries $registries Actions and permissions.
	 * @param Policy              $policy     Who may do what.
	 */
	public function __construct(
		private readonly ApiKeyRepository $keys,
		private readonly ExtensionRegistries $registries,
		private readonly Policy $policy,
	) {
	}

	/**
	 * What a person fills in.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_input_fields(): array {
		return array(
			'name'              => InputFields::text( 120, 1 ),
			'permissions'       => array(
				'type'     => 'array',
				'minItems' => 1,
				'maxItems' => 100,
				'items'    => InputFields::text( 60, 1 ),
			),
			'section_ids'       => InputFields::ids( 100 ),
			// Empty: from everywhere.
			'allowed_addresses' => array(
				'type'     => 'array',
				'maxItems' => 20,
				'items'    => InputFields::text( 50, 1 ),
			),
			'expires_at'        => array(
				'type'   => array( 'string', 'null' ),
				'format' => 'date-time',
			),
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'id'                => array( 'type' => 'integer' ),
			'name'              => $text,
			// The first letters, to tell keys apart.
			'key_hint'          => $text,
			'owner_name'        => $text,
			'permissions'       => array(
				'type'  => 'array',
				'items' => $text,
			),
			'section_ids'       => InputFields::ids( 100 ),
			'allowed_addresses' => array(
				'type'  => 'array',
				'items' => $text,
			),
			'state'             => InputFields::choice( array( 'active', 'expired', 'revoked' ) ),
			'expires_at'        => $text,
			'last_used_at'      => $text,
			'created_at'        => $text,
		);
	}

	/**
	 * Permissions that a program can get from this person. Many are not named
	 * by an action, because they depend on the record. Only those that nothing
	 * but the Newsroom itself uses are left out.
	 *
	 * @param Actor $actor The person.
	 * @return list<array{key: string, label: string}>
	 */
	public function list_permissions( Actor $actor ): array {
		$open   = array();
		$closed = array( self::ALWAYS => true );
		foreach ( $this->registries->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			if ( $definition->is_interactive_only || $definition->needs_step_up ) {
				$closed[ $definition->permission ] = true;
			} elseif ( self::ALWAYS !== $definition->permission ) {
				$open[ $definition->permission ] = true;
			}
		}
		$list = array();
		foreach ( $this->registries->permissions->get_all() as $key => $permission ) {
			if ( ( isset( $open[ $key ] ) || ! isset( $closed[ $key ] ) ) && $this->policy->can( $actor, $key ) ) {
				$list[] = array(
					'key'   => $key,
					'label' => $permission->label,
				);
			}
		}
		return $list;
	}

	/**
	 * Makes a key. The key itself is known only now.
	 *
	 * @param array<string, mixed> $input See get_input_fields().
	 * @param Actor                $actor Whose key it is.
	 * @return array{0: array<string, mixed>, 1: string} The row and the key.
	 * @throws ActionException When something is wrong.
	 */
	public function create( array $input, Actor $actor ): array {
		$errors    = array();
		$possible  = array_column( $this->list_permissions( $actor ), 'key' );
		$addresses = array_values( array_unique( array_map( trim( ... ), $input['allowed_addresses'] ?? array() ) ) );
		if ( array_diff( $input['permissions'], $possible ) ) {
			$errors['permissions'] = esc_html__( 'You cannot give a right that you do not have.', 'pressylo' );
		}
		if ( array_filter( $addresses, static fn( string $address ): bool => ! AddressGuard::is_range( $address ) ) ) {
			$errors['allowed_addresses'] = esc_html__( 'Please enter addresses such as 203.0.113.7 or 203.0.113.0/24.', 'pressylo' );
		}
		$expires_at = empty( $input['expires_at'] ) ? null : gmdate( 'Y-m-d H:i:s', (int) strtotime( $input['expires_at'] ) );
		if ( null !== $expires_at && $expires_at <= gmdate( 'Y-m-d H:i:s' ) ) {
			$errors['expires_at'] = esc_html__( 'This moment is over.', 'pressylo' );
		}
		if ( $this->keys->count_active() >= self::MOST ) {
			/* translators: %d: a number. */
			$errors['name'] = esc_html( sprintf( __( 'There can be %d keys at most. Please end those that nobody uses.', 'pressylo' ), self::MOST ) );
		}
		if ( $errors ) {
			throw ActionException::invalid_input( $errors ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above, one by one.
		}
		$sections = $input['section_ids'] ?? array();
		$program  = Actor::for_program( $actor->user_id, Surface::Api, 0, new ActorLimits( $input['permissions'], $sections ) );
		foreach ( $sections ? $input['permissions'] : array() as $permission ) {
			if ( ! $this->policy->can( $program, $permission ) ) {
				throw ActionException::invalid_input( array( 'section_ids' => esc_html__( 'Your role has no right for these sections.', 'pressylo' ) ) );
			}
		}
		$key = self::PREFIX . rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Random bytes as letters.
		$id  = $this->keys->insert(
			array(
				'name'              => sanitize_text_field( $input['name'] ),
				'key_hash'          => hash( 'sha256', $key ),
				'key_hint'          => substr( $key, 0, strlen( self::PREFIX ) + 4 ),
				'user_id'           => $actor->user_id,
				'permissions'       => array_values( array_unique( array( self::ALWAYS, ...$input['permissions'] ) ) ),
				'section_ids'       => $sections,
				'allowed_addresses' => $addresses,
				'expires_at'        => $expires_at,
			),
			$actor->user_id
		);
		return array( $this->find( $id ), $key );
	}

	/**
	 * A key by its number.
	 *
	 * @param int $id Its id.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function find( int $id ): array {
		return $this->keys->find( $id, AccessScope::everything() ) ?? throw ActionException::not_found();
	}

	/**
	 * Ends a key at once.
	 *
	 * @param array<string, mixed> $row The key.
	 */
	public function revoke( array $row ): void {
		if ( null === $row['revoked_at'] ) {
			$this->keys->update( $row['id'], array( 'revoked_at' => gmdate( 'Y-m-d H:i:s' ) ), $row['lock_version'] );
		}
	}

	/**
	 * The program behind a key. Null when it does not work, for whatever reason.
	 *
	 * @param string $key     What was sent.
	 * @param string $address Where the request comes from.
	 */
	public function recognise( string $key, string $address ): ?Actor {
		$row = $this->keys->find_by_hash( hash( 'sha256', $key ) );
		if ( ! $row || 'active' !== self::get_state( $row ) || ( $row['allowed_addresses'] && ! AddressGuard::is_listed( $address, $row['allowed_addresses'] ) ) ) {
			return null;
		}
		$user = get_userdata( $row['user_id'] );
		if ( ! $user || ! $this->policy->is_staff( $user ) ) {
			return null;
		}
		if ( (int) strtotime( ( $row['last_used_at'] ?? '2000-01-01' ) . ' UTC' ) < time() - self::USED_SECONDS ) {
			$this->keys->mark_used( $row['id'] );
		}
		return Actor::for_program( $user->ID, Surface::Api, $row['id'], new ActorLimits( $row['permissions'], $row['section_ids'] ) );
	}

	/**
	 * Whether a key works.
	 *
	 * @param array<string, mixed> $row The key.
	 */
	private static function get_state( array $row ): string {
		return match ( true ) {
			null !== $row['revoked_at'] => 'revoked',
			null !== $row['expires_at'] && $row['expires_at'] <= gmdate( 'Y-m-d H:i:s' ) => 'expired',
			default => 'active',
		};
	}

	/**
	 * A key for people. Never its hash.
	 *
	 * @param array<string, mixed> $row The key.
	 * @return array<string, mixed>
	 */
	public static function describe( array $row ): array {
		$owner = get_userdata( $row['user_id'] );
		return array(
			'id'                => $row['id'],
			'name'              => $row['name'],
			'key_hint'          => $row['key_hint'],
			'owner_name'        => $owner ? (string) $owner->display_name : '',
			'permissions'       => array_values( array_diff( $row['permissions'], array( self::ALWAYS ) ) ),
			'section_ids'       => $row['section_ids'],
			'allowed_addresses' => $row['allowed_addresses'],
			'state'             => self::get_state( $row ),
			'expires_at'        => Moment::format( $row['expires_at'] ),
			'last_used_at'      => Moment::format( $row['last_used_at'] ),
			'created_at'        => Moment::format( $row['created_at'] ),
		);
	}
}
