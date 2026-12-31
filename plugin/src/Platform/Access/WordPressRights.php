<?php
/**
 * Lets WordPress ask our rules.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use Pressylo\Core\Container;
use Pressylo\Core\Installation;
use Pressylo\Platform\Accounts\AccountStatus;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * So current_user_can( 'pressylo_manage_campaigns' ) works everywhere, and a
 * suspended account or a role that has ended counts in wp-admin, too.
 */
final class WordPressRights {

	/**
	 * What is needed.
	 *
	 * @param Policy                   $policy      Decides.
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 */
	public function __construct(
		private readonly Policy $policy,
		private readonly RoleAssignmentRepository $assignments,
	) {
	}

	/**
	 * Connects it.
	 *
	 * @param Container $container Services.
	 */
	public static function register( Container $container ): void {
		add_filter( 'user_has_cap', static fn( array $rights, array $wanted, array $question, WP_User $user ): array => $container->get( self::class )->filter( $rights, $wanted, $user ), 10, 4 );
		foreach ( array( 'set_user_role', 'remove_user_role', 'deleted_user', 'remove_user_from_blog' ) as $hook ) {
			add_action(
				$hook,
				static function ( int $user_id ) use ( $container ): void {
					// In a network, WordPress gives roles on a new website before it has our tables.
					if ( '' !== $container->get( Installation::class )->get_database_version() ) {
						$container->get( RoleAssignmentRepository::class )->delete_unused( $user_id );
					}
				},
				30
			);
		}
	}

	/**
	 * Adds our permissions and takes away what is not valid any more.
	 *
	 * @param array<string, bool> $rights What WordPress has found.
	 * @param string[]            $wanted What is needed for the question.
	 * @param WP_User             $user   Whose rights.
	 * @return array<string, bool>
	 */
	public function filter( array $rights, array $wanted, WP_User $user ): array {
		$is_ours = array_filter( $wanted, static fn( string $right ): bool => str_starts_with( $right, Role::PREFIX ) );
		if ( Policy::is_administrator( $user ) ) {
			return $is_ours ? array_fill_keys( $is_ours, true ) + $rights : $rights;
		}
		if ( ! array_filter( $user->roles, static fn( string $name ): bool => str_starts_with( $name, Role::PREFIX ) ) ) {
			return $is_ours ? array_fill_keys( $is_ours, false ) + $rights : $rights;
		}
		if ( AccountStatus::Suspended === AccountStatus::get( $user->ID ) ) {
			return array();
		}
		$ended = array_filter( $this->assignments->get_for( $user ), static fn( RoleAssignment $assignment ): bool => ! $assignment->is_current() );
		if ( $ended ) {
			$rights = self::count_without( $user, array_column( $ended, 'role_key' ) );
		}
		if ( $is_ours ) {
			$permissions = $this->policy->get_permissions( $user );
			foreach ( $is_ours as $right ) {
				$rights[ $right ] = isset( $permissions[ substr( $right, strlen( Role::PREFIX ) ) ] );
			}
		}
		if ( ! empty( $rights['upload_files'] ) && in_array( 'upload_files', $wanted, true ) && ! wp_is_serving_rest_request() && ! array_intersect_key( $this->policy->get_permissions( $user ), array_flip( array( 'upload_media', 'manage_media' ) ) ) ) {
			// Otherwise the WordPress admin would show an advertiser everybody's pictures.
			$rights['upload_files'] = false;
		}
		return $rights;
	}

	/**
	 * Rights of a user without some roles.
	 *
	 * @param WP_User  $user  A user.
	 * @param string[] $ended Roles that have ended.
	 * @return array<string, bool>
	 */
	private static function count_without( WP_User $user, array $ended ): array {
		$rights = array();
		foreach ( $user->roles as $name ) {
			if ( ! in_array( substr( $name, strlen( Role::PREFIX ) ), $ended, true ) || ! str_starts_with( $name, Role::PREFIX ) ) {
				$rights = array_merge( $rights, wp_roles()->get_role( $name )->capabilities ?? array() );
			}
		}
		return array_merge( $rights, array_map( boolval( ... ), array_diff_key( $user->caps, array_flip( $user->roles ) ) ) );
	}
}
