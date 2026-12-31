<?php
/**
 * Who has which role.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Platform\Data\Database;
use WP_User;
use WP_User_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress knows the roles of a user. Our table adds where they are valid
 * and when they end. It is read in each request, so a change counts at once.
 */
final class RoleAssignmentRepository {

	private const TABLE = 'access_scopes';

	/**
	 * Rows that were read in this request, by site and user.
	 *
	 * @var array<string, list<array<string, string|null>>>
	 */
	private array $rows = array();

	/**
	 * What is needed.
	 *
	 * @param Database       $database The database.
	 * @param RoleRepository $roles    All roles.
	 * @param StaffIds       $staff    Where to look for people.
	 */
	public function __construct(
		private readonly Database $database,
		private readonly RoleRepository $roles,
		private readonly StaffIds $staff,
	) {
	}

	/**
	 * Roles of a user, also those that have ended.
	 *
	 * @param WP_User $user A user.
	 * @return list<RoleAssignment>
	 */
	public function get_for( WP_User $user ): array {
		$names = array_filter( $user->roles, static fn( string $name ): bool => str_starts_with( $name, Role::PREFIX ) );
		if ( ! $names ) {
			return array();
		}
		$roles = $this->roles->get_all();
		$found = array();
		foreach ( $names as $name ) {
			$role = $roles[ substr( $name, strlen( Role::PREFIX ) ) ] ?? null;
			if ( ! $role ) {
				continue;
			}
			$rows  = array_values( array_filter( $this->read_rows( $user->ID ), static fn( array $row ): bool => $role->key === $row['role_key'] ) );
			$scope = ScopeType::tryFrom( (string) ( $rows[0]['scope_type'] ?? '' ) ) ?? $role->scope_type;
			// Somebody who got the role in wp-admin has no row. Then a role for chosen sections is valid nowhere.
			$found[] = new RoleAssignment(
				$role->key,
				$scope,
				$scope->needs_ids() ? array_values( array_filter( array_map( static fn( array $row ): int => (int) $row['scope_id'], $rows ) ) ) : array(),
				$rows[0]['ends_at'] ?? null
			);
		}
		return $found;
	}

	/**
	 * Reads the rows of several people with one query.
	 *
	 * @param list<int> $user_ids WordPress users.
	 */
	public function prime( array $user_ids ): void {
		if ( ! $user_ids ) {
			return;
		}
		$found = array_fill_keys( $user_ids, array() );
		foreach ( $this->database->select_rows( 'SELECT user_id, role_key, scope_type, scope_id, ends_at FROM %i WHERE user_id IN (' . Database::list_placeholders( count( $user_ids ) ) . ') ORDER BY id', array( $this->database->get_table( self::TABLE ), ...$user_ids ) ) as $row ) {
			$found[ (int) $row['user_id'] ][] = $row;
		}
		foreach ( $found as $user_id => $rows ) {
			$this->rows[ get_current_blog_id() . "|{$user_id}" ] = $rows;
		}
	}

	/**
	 * Replaces all roles of a user. Roles that are not ours stay. Needs an open
	 * transaction.
	 *
	 * @param WP_User              $user        A user.
	 * @param list<RoleAssignment> $assignments New roles.
	 */
	public function save( WP_User $user, array $assignments ): void {
		$this->database->after_rollback(
			function () use ( $user ): void {
				clean_user_cache( $user->ID );
				$this->forget();
			}
		);
		$this->database->execute( 'DELETE FROM %i WHERE user_id = %d', array( $this->database->get_table( self::TABLE ), $user->ID ) );
		$rows = array();
		foreach ( $assignments as $assignment ) {
			foreach ( $assignment->scope_ids ? $assignment->scope_ids : array( 0 ) as $scope_id ) {
				$rows[] = array(
					'user_id'    => $user->ID,
					'role_key'   => $assignment->role_key,
					'scope_type' => $assignment->scope_type->value,
					'scope_id'   => $scope_id,
					'ends_at'    => $assignment->ends_at,
				);
			}
		}
		if ( $rows ) {
			$this->database->insert_many( self::TABLE, $rows );
		}
		$names = array_map( static fn( RoleAssignment $assignment ): string => Role::PREFIX . $assignment->role_key, $assignments );
		// New roles first: taking one away also removes the limits of roles that the user does not have.
		foreach ( array_diff( $names, $user->roles ) as $name ) {
			$user->add_role( $name );
		}
		foreach ( $user->roles as $name ) {
			if ( str_starts_with( $name, Role::PREFIX ) && ! in_array( $name, $names, true ) ) {
				$user->remove_role( $name );
			}
		}
		$this->forget();
	}

	/**
	 * Removes limits of roles that a user does not have any more, because
	 * somebody changed the role in wp-admin or deleted the account.
	 *
	 * @param int $user_id WordPress user.
	 */
	public function delete_unused( int $user_id ): void {
		$user = get_userdata( $user_id );
		$keys = $user ? array_map( static fn( string $name ): string => (string) preg_replace( '/^' . Role::PREFIX . '/', '', $name ), array_values( $user->roles ) ) : array();
		$and  = $keys ? ' AND role_key NOT IN (' . Database::list_placeholders( count( $keys ), '%s' ) . ')' : '';
		$this->database->execute( "DELETE FROM %i WHERE user_id = %d{$and}", array( $this->database->get_table( self::TABLE ), $user_id, ...$keys ) );
		$this->forget();
	}

	/**
	 * People of the staff who have a role, also when it has ended.
	 *
	 * @param string $role_key For example "owner".
	 * @return list<WP_User>
	 */
	public function find_users( string $role_key ): array {
		$query = new WP_User_Query(
			array(
				'role'          => Role::PREFIX . $role_key,
				'include'       => $this->staff->get(),
				'orderby'       => 'ID',
				'count_total'   => false,
				'cache_results' => false,
			)
		);
		return array_values( array_filter( $query->get_results(), static fn( mixed $user ): bool => $user instanceof WP_User ) );
	}

	/**
	 * Reads everything again the next time.
	 */
	public function forget(): void {
		$this->rows = array();
	}

	/**
	 * Rows of one user.
	 *
	 * @param int $user_id WordPress user.
	 * @return list<array<string, string|null>>
	 */
	private function read_rows( int $user_id ): array {
		$key = get_current_blog_id() . "|{$user_id}";

		$this->rows[ $key ] ??= array_values( $this->database->select_rows( 'SELECT role_key, scope_type, scope_id, ends_at FROM %i WHERE user_id = %d ORDER BY id', array( $this->database->get_table( self::TABLE ), $user_id ) ) );
		return $this->rows[ $key ];
	}
}
