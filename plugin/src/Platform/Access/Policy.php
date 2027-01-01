<?php
/**
 * Decides who may do what.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Accounts\AccountStatus;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place that decides. Administrators of WordPress may do everything,
 * so nobody is locked out.
 */
final class Policy {

	/**
	 * What people from outside may have.
	 */
	private const GUEST_PERMISSIONS = array( 'access_newsroom', 'view_own_campaigns' );

	/**
	 * What is needed.
	 *
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 * @param RoleRepository           $roles       What a role allows.
	 * @param ExtensionRegistries      $registries  Which permissions are about records.
	 */
	public function __construct(
		private readonly RoleAssignmentRepository $assignments,
		private readonly RoleRepository $roles,
		private readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * What the person may see or change with a permission.
	 *
	 * @param Actor  $actor      Who is asking.
	 * @param string $permission A permission.
	 */
	public function get_scope( Actor $actor, string $permission ): AccessScope {
		if ( '' === $permission ) {
			return AccessScope::nothing();
		}
		$scope = $this->get_scope_of_person( $actor, $permission );
		return $actor->limits ? $actor->limits->limit( $scope, $permission, $this->registries->permissions->find( $permission )->ignores_scope ?? false ) : $scope;
	}

	/**
	 * What the roles of a person allow, whoever acts for this person.
	 *
	 * @param Actor  $actor      Who is asking.
	 * @param string $permission A permission.
	 */
	private function get_scope_of_person( Actor $actor, string $permission ): AccessScope {
		if ( $actor->is_system ) {
			return AccessScope::everything();
		}
		$user = $actor->user_id > 0 ? get_userdata( $actor->user_id ) : false;
		if ( ! $user ) {
			return AccessScope::nothing();
		}
		if ( self::is_administrator( $user ) ) {
			return AccessScope::everything();
		}
		$allowed = array();
		foreach ( $this->get_current_roles( $user ) as $assignment ) {
			if ( ! in_array( $permission, $this->roles->find( $assignment->role_key )->permissions ?? array(), true ) ) {
				continue;
			}
			if ( ScopeType::All === $assignment->scope_type || ( $this->registries->permissions->find( $permission )->ignores_scope ?? false ) ) {
				return AccessScope::everything();
			}
			$type             = $assignment->scope_type->value;
			$allowed[ $type ] = array( ...( $allowed[ $type ] ?? array() ), ...( ScopeType::Own === $assignment->scope_type ? array( $user->ID ) : $assignment->scope_ids ) );
		}
		return AccessScope::limited_to( $allowed );
	}

	/**
	 * Whether the person has a permission at all, or for one record.
	 *
	 * @param Actor                   $actor        Who is asking.
	 * @param string                  $permission   A permission.
	 * @param array<string, int>|null $record_scope Where the record belongs.
	 */
	public function can( Actor $actor, string $permission, ?array $record_scope = null ): bool {
		$scope = $this->get_scope( $actor, $permission );
		return null === $record_scope ? ! $scope->is_empty() : $scope->contains( $record_scope );
	}

	/**
	 * Whether the person works here. Somebody who only looks at the own
	 * campaigns, such as an advertiser, is a guest.
	 *
	 * @param Actor $actor Who is asking.
	 */
	public function is_colleague( Actor $actor ): bool {
		$user = $actor->user_id > 0 ? get_userdata( $actor->user_id ) : false;
		return $actor->is_system || ( $user && array() !== array_diff_key( $this->get_permissions( $user ), array_flip( self::GUEST_PERMISSIONS ) ) );
	}

	/**
	 * Roles that count now: none for a suspended account, and none that ended.
	 *
	 * @param WP_User $user A user.
	 * @return list<RoleAssignment>
	 */
	public function get_current_roles( WP_User $user ): array {
		if ( AccountStatus::Suspended === AccountStatus::get( $user->ID ) ) {
			return array();
		}
		return array_values( array_filter( $this->assignments->get_for( $user ), static fn( RoleAssignment $assignment ): bool => $assignment->is_current() ) );
	}

	/**
	 * Everything the roles of a user allow, wherever they are valid.
	 *
	 * @param WP_User $user A user.
	 * @return array<string, true> By permission.
	 */
	public function get_permissions( WP_User $user ): array {
		if ( self::is_administrator( $user ) ) {
			return array_fill_keys( DefaultRoles::get_all()[ DefaultRoles::OWNER ]->permissions, true ) + array_fill_keys( array_keys( $this->registries->permissions->get_all() ), true );
		}
		$permissions = array();
		foreach ( $this->get_current_roles( $user ) as $assignment ) {
			$permissions += array_fill_keys( $this->roles->find( $assignment->role_key )->permissions ?? array(), true );
		}
		return $permissions;
	}

	/**
	 * Whether an account belongs to the Newsroom.
	 *
	 * @param WP_User $user A user.
	 */
	public function is_staff( WP_User $user ): bool {
		return self::is_administrator( $user ) || isset( $this->get_permissions( $user )['access_newsroom'] );
	}

	/**
	 * Whether an account may come in, of the staff or of a reader. A suspended
	 * one and one without a role of ours may not.
	 *
	 * @param WP_User $user A user.
	 */
	public function may_enter( WP_User $user ): bool {
		return self::is_administrator( $user ) || array() !== $this->get_current_roles( $user );
	}

	/**
	 * Whether WordPress gives a user every right. Asks the roles and not
	 * user_can(), because our own filter waits for this answer.
	 *
	 * @param WP_User $user A user.
	 */
	public static function is_administrator( WP_User $user ): bool {
		return ! empty( $user->allcaps['manage_options'] ) || ( is_multisite() && is_super_admin( $user->ID ) );
	}

	/**
	 * Whether the person may let others do this: only what the person may do
	 * everywhere.
	 *
	 * @param Actor        $actor       Who is asking.
	 * @param list<string> $permissions Permissions.
	 */
	public function can_give_permissions( Actor $actor, array $permissions ): bool {
		foreach ( $permissions as $permission ) {
			if ( ! $this->get_scope( $actor, $permission )->is_everything ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether the person may give or take a role. Only an Owner makes an Owner.
	 *
	 * @param Actor $actor Who is asking.
	 * @param Role  $role  A role.
	 */
	public function can_give_role( Actor $actor, Role $role ): bool {
		if ( DefaultRoles::OWNER === $role->key && ! $actor->is_system ) {
			$user = get_userdata( $actor->user_id );
			if ( ! $user || ( ! self::is_administrator( $user ) && ! in_array( DefaultRoles::OWNER, array_column( $this->get_current_roles( $user ), 'role_key' ), true ) ) ) {
				return false;
			}
		}
		return $this->can_give_permissions( $actor, $role->permissions );
	}

	/**
	 * Whether WordPress or another plugin gives an account rights that else only
	 * administrators have, for example to install plugins or to manage a shop.
	 *
	 * @param WP_User $user A user.
	 */
	private static function has_special_rights( WP_User $user ): bool {
		$all     = array_filter( get_role( 'administrator' )->capabilities ?? array() );
		$special = array_diff_key( $all, array_filter( get_role( 'editor' )->capabilities ?? array() ) ) + array_fill_keys( array( 'edit_users', 'promote_users', 'unfiltered_html' ), true );
		return array() !== array_intersect_key( array_filter( $user->allcaps ), $special );
	}

	/**
	 * Whether the person may change somebody else's account: only when that
	 * account has no more power. Otherwise a new email address would be enough
	 * to take over the account of the Owner.
	 *
	 * @param Actor   $actor Who is asking.
	 * @param WP_User $user  Whose account.
	 */
	public function can_manage_account( Actor $actor, WP_User $user ): bool {
		if ( $actor->is_system ) {
			return true;
		}
		$own = get_userdata( $actor->user_id );
		if ( $own && self::is_administrator( $own ) ) {
			return true;
		}
		if ( self::is_administrator( $user ) || self::has_special_rights( $user ) ) {
			return false;
		}
		foreach ( $this->assignments->get_for( $user ) as $assignment ) {
			$role = $this->roles->find( $assignment->role_key );
			if ( $role && ! $this->can_give_role( $actor, $role ) ) {
				return false;
			}
		}
		return true;
	}
}
