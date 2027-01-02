<?php
/**
 * Reads and checks accounts of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\DefaultRoles;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Role;
use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Access\ScopeType;
use Pressylo\Platform\Access\StaffIds;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use WP_User;
use WP_User_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rules that every action for staff accounts shares.
 */
final class StaffAccounts {

	private const PAGE_SIZE = 50;

	/**
	 * What is needed.
	 *
	 * @param RoleRepository           $roles       All roles.
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 * @param Policy                   $policy      Who may change whom.
	 * @param StaffIds                 $staff       Who belongs to the staff.
	 */
	public function __construct(
		private readonly RoleRepository $roles,
		private readonly RoleAssignmentRepository $assignments,
		private readonly Policy $policy,
		private readonly StaffIds $staff,
	) {
	}

	/**
	 * An account that the person may change.
	 *
	 * @param int   $user_id WordPress user.
	 * @param Actor $actor   Who is asking.
	 * @throws ActionException When there is none, or it has more power.
	 */
	public function find( int $user_id, Actor $actor ): WP_User {
		$user = $this->read( $user_id );
		if ( ! $this->policy->can_manage_account( $actor, $user ) ) {
			throw new ActionException( 'account_has_more_rights', esc_html__( 'This account has more rights than yours, so you cannot change it.', 'pressylo' ), 403 );
		}
		return $user;
	}

	/**
	 * An account of the staff, only for reading. Readers have their own page and
	 * permission.
	 *
	 * @param int $user_id WordPress user.
	 * @throws ActionException When there is none.
	 */
	public function read( int $user_id ): WP_User {
		$user = get_userdata( $user_id );
		if ( ! $user || ( is_multisite() && ! is_user_member_of_blog( $user_id ) ) || ( ! Policy::is_administrator( $user ) && ! in_array( $user_id, $this->staff->get(), true ) ) ) {
			throw ActionException::not_found();
		}
		return $user;
	}

	/**
	 * Refuses to change the own account in this way.
	 *
	 * @param WP_User $user  Whose account.
	 * @param Actor   $actor Who is asking.
	 * @throws ActionException When it is the own one.
	 */
	public static function check_not_own( WP_User $user, Actor $actor ): void {
		if ( $user->ID === $actor->user_id ) {
			throw new ActionException( 'own_account', esc_html__( 'You cannot do this with your own account. Please ask somebody else.', 'pressylo' ), 409 );
		}
	}

	/**
	 * Refuses when nobody would be Owner any more. Needs
	 * RoleRepository::lock() in Action::lock(), so two people cannot remove each other.
	 *
	 * @param WP_User $user Who stops being Owner.
	 * @throws ActionException When it is the last one.
	 */
	public function check_not_last_owner( WP_User $user ): void {
		$owners = array_filter( $this->assignments->find_users( DefaultRoles::OWNER ), $this->is_lasting_owner( ... ) );
		$ids    = array_column( $owners, 'ID' );
		if ( in_array( $user->ID, $ids, true ) && 1 === count( $ids ) ) {
			throw new ActionException( 'last_owner', esc_html__( 'This is the last Owner. Please make somebody else an Owner first.', 'pressylo' ), 409 );
		}
	}

	/**
	 * Whether somebody is Owner without an end.
	 *
	 * @param WP_User $user A user.
	 */
	private function is_lasting_owner( WP_User $user ): bool {
		foreach ( $this->policy->get_current_roles( $user ) as $assignment ) {
			if ( DefaultRoles::OWNER === $assignment->role_key && null === $assignment->ends_at ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Schema of the roles of a person.
	 *
	 * @return array<string, mixed>
	 */
	public static function describe_roles_input(): array {
		return array(
			'type'     => 'array',
			'items'    => InputFields::describe(
				array(
					'role'       => InputFields::text( 60, 1 ),
					'scope_type' => array(
						'type'    => 'string',
						'enum'    => array( '', ...array_column( ScopeType::cases(), 'value' ) ),
						'default' => '',
					),
					'scope_ids'  => InputFields::ids( 200 ),
					'ends_at'    => array(
						'type'    => array( 'string', 'null' ),
						'pattern' => '^\\d{4}-\\d{2}-\\d{2}$',
						'default' => null,
					),
				),
				array( 'role' )
			),
			'maxItems' => 5,
		);
	}

	/**
	 * Checks chosen roles.
	 *
	 * @param list<array<string, mixed>> $wanted From the input.
	 * @param Actor                      $actor  Who gives them.
	 * @return list<RoleAssignment>
	 * @throws ActionException When a role does not exist or may not be given.
	 */
	public function read_roles( array $wanted, Actor $actor ): array {
		$assignments = array();
		foreach ( $wanted as $position => $item ) {
			$role = $this->roles->find( $item['role'] );
			if ( ! $role || isset( $assignments[ $role->key ] ) || DefaultRoles::READER === $role->key ) {
				throw ActionException::invalid_input( array( esc_html( "roles.{$position}.role" ) => esc_html__( 'This role cannot be chosen.', 'pressylo' ) ) );
			}
			if ( ! $this->policy->can_give_role( $actor, $role ) ) {
				throw new ActionException( 'role_has_more_rights', esc_html__( 'You can only give roles whose rights you have yourself.', 'pressylo' ), 403 );
			}
			$scope_ids = $item['scope_ids'] ?? array();
			$scope     = ScopeType::tryFrom( $item['scope_type'] ?? '' ) ?? $role->scope_type;
			if ( $scope->needs_ids() !== ( array() !== $scope_ids ) ) {
				throw ActionException::invalid_input( array( esc_html( "roles.{$position}.scope_ids" ) => $scope->needs_ids() ? esc_html__( 'Please choose at least one.', 'pressylo' ) : esc_html__( 'Nothing can be chosen here.', 'pressylo' ) ) );
			}
			$assignments[ $role->key ] = new RoleAssignment( $role->key, $scope, array_values( array_unique( $scope_ids ) ), self::read_end( $item['ends_at'] ?? null, $position ) );
		}
		return array_values( $assignments );
	}

	/**
	 * The end of the last day, in the time of the website.
	 *
	 * @param string|null $day      Last day.
	 * @param int         $position Which role, for the message.
	 * @throws ActionException When the day is over.
	 */
	private static function read_end( ?string $day, int $position ): ?string {
		if ( null === $day ) {
			return null;
		}
		$end = date_create_immutable( "{$day} 23:59:59", wp_timezone() );
		if ( ! $end || $end->format( 'Y-m-d' ) !== $day || $end->getTimestamp() < time() ) {
			throw ActionException::invalid_input( array( esc_html( "roles.{$position}.ends_at" ) => esc_html__( 'Please choose a day from today on.', 'pressylo' ) ) );
		}
		return gmdate( 'Y-m-d H:i:s', $end->getTimestamp() );
	}

	/**
	 * Roles as text for the audit log.
	 *
	 * @param list<RoleAssignment> $assignments Roles.
	 */
	public static function describe_roles( array $assignments ): string {
		return implode(
			', ',
			array_map(
				static fn( RoleAssignment $assignment ): string => $assignment->role_key . ':' . $assignment->scope_type->value . ( $assignment->scope_ids ? '(' . implode( ' ', $assignment->scope_ids ) . ')' : '' ) . ( $assignment->ends_at ? " until {$assignment->ends_at}" : '' ),
				$assignments
			)
		);
	}

	/**
	 * One page of all accounts of the staff.
	 *
	 * @param string $search   Part of a name or email address.
	 * @param string $role_key Only this role, or empty.
	 * @param string $status   Only this state, or empty.
	 * @param int    $page     Number of the page.
	 * @param int    $user_id  Only this person, or 0.
	 * @return array{items: list<array<string, mixed>>, next_cursor: string|null}
	 */
	public function list( string $search, string $role_key, string $status, int $page, int $user_id = 0 ): array {
		$names = array( 'administrator' );
		foreach ( $this->roles->get_all() as $role ) {
			if ( DefaultRoles::READER !== $role->key ) {
				$names[] = $role->get_wordpress_name();
			}
		}
		$query = array(
			'role__in' => '' === $role_key ? $names : array_intersect( $names, array( 'administrator' === $role_key ? $role_key : Role::PREFIX . $role_key ) ),
			'include'  => $user_id ? array( $user_id ) : $this->staff->get(),
			'orderby'  => 'display_name',
			'number'   => self::PAGE_SIZE,
			'paged'    => $page,
		);
		if ( ! $query['role__in'] ) {
			return array(
				'items'       => array(),
				'next_cursor' => null,
			);
		}
		if ( '' !== $search ) {
			$query['search']         = "*{$search}*";
			$query['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}
		if ( '' !== $status ) {
			$query['meta_query'] = array( AccountStatus::get_condition( $status ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only among the staff.
		}
		$found = new WP_User_Query( $query );
		$users = array_values( array_filter( $found->get_results(), static fn( mixed $user ): bool => $user instanceof WP_User ) );
		$this->assignments->prime( array_column( $users, 'ID' ) );
		return array(
			'items'       => array_map( $this->describe( ... ), $users ),
			'next_cursor' => $page * self::PAGE_SIZE < (int) $found->get_total() ? (string) ( $page + 1 ) : null,
		);
	}

	/**
	 * Name of a person. Empty when the account is gone.
	 *
	 * @param int $user_id The person.
	 */
	public static function get_name( int $user_id ): string {
		$user = $user_id ? get_userdata( $user_id ) : false;
		return $user ? $user->display_name : '';
	}

	/**
	 * An account as the app sees it.
	 *
	 * @param WP_User $user A user.
	 * @return array<string, mixed>
	 */
	public function describe( WP_User $user ): array {
		return array(
			'id'               => $user->ID,
			'username'         => $user->user_login,
			'display_name'     => $user->display_name,
			'email'            => $user->user_email,
			'status'           => AccountStatus::get( $user->ID )->value,
			'is_administrator' => Policy::is_administrator( $user ),
			'roles'            => array_map( static fn( RoleAssignment $assignment ): array => $assignment->to_array(), $this->assignments->get_for( $user ) ),
			'created_at'       => $user->user_registered,
		);
	}

	/**
	 * Schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_schema(): array {
		$text = array( 'type' => 'string' );
		return InputFields::describe(
			array(
				'id'               => array( 'type' => 'integer' ),
				'username'         => $text,
				'display_name'     => $text,
				'email'            => $text,
				'status'           => $text,
				'is_administrator' => array( 'type' => 'boolean' ),
				'roles'            => InputFields::describe_list(
					array(
						'role'       => $text,
						'scope_type' => $text,
						'scope_ids'  => array(
							'type'  => 'array',
							'items' => array( 'type' => 'integer' ),
						),
						'ends_at'    => array( 'type' => array( 'string', 'null' ) ),
					)
				),
				'created_at'       => $text,
			)
		);
	}
}
