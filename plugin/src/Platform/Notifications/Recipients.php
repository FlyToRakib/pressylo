<?php
/**
 * Finds people by what they may do.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\DefaultRoles;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Access\StaffIds;
use Pressylo\Platform\Access\Surface;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * So only those hear about something who may see it.
 */
final class Recipients {

	/**
	 * Most people for one event. More would only disturb.
	 */
	private const MOST = 50;

	/**
	 * What is needed.
	 *
	 * @param RoleRepository           $roles       All roles.
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 * @param Policy                   $policy      Right and scope.
	 * @param StaffIds                 $staff       Where to look for people.
	 */
	public function __construct(
		private readonly RoleRepository $roles,
		private readonly RoleAssignmentRepository $assignments,
		private readonly Policy $policy,
		private readonly StaffIds $staff,
	) {
	}

	/**
	 * The owners of the newspaper.
	 *
	 * @return list<int>
	 */
	public function find_owners(): array {
		$users = array(
			...get_users(
				array(
					'role'        => 'administrator',
					'include'     => $this->staff->get(),
					'number'      => self::MOST,
					'count_total' => false,
				)
			),
			...$this->assignments->find_users( DefaultRoles::OWNER ),
		);
		return array_values( array_unique( array_map( static fn( WP_User $user ): int => $user->ID, $users ) ) );
	}

	/**
	 * People with a permission.
	 *
	 * @param string                  $permission   E.g. "manage_settings".
	 * @param array<string, int>|null $record_scope Where the record belongs.
	 * @return list<int>
	 */
	public function find_with_permission( string $permission, ?array $record_scope = null ): array {
		$users = get_users(
			array(
				'role'        => 'administrator',
				'include'     => $this->staff->get(),
				'number'      => self::MOST,
				'orderby'     => 'ID',
				'count_total' => false,
			)
		);
		foreach ( $this->roles->get_all() as $role ) {
			if ( in_array( $permission, $role->permissions, true ) ) {
				$users = array( ...$users, ...$this->assignments->find_users( $role->key ) );
			}
		}
		$ids = array();
		foreach ( $users as $user ) {
			if ( ! isset( $ids[ $user->ID ] ) && $this->policy->can( Actor::for_user( $user->ID, Surface::System ), $permission, $record_scope ) ) {
				$ids[ $user->ID ] = true;
			}
			if ( count( $ids ) >= self::MOST ) {
				break;
			}
		}
		return array_keys( $ids );
	}
}
