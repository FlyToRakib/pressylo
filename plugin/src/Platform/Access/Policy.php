<?php
/**
 * Decides who may do what.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place that decides. Administrators of WordPress may do everything.
 */
final class Policy {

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
		return $actor->is_system || ( $actor->user_id > 0 && user_can( $actor->user_id, 'manage_options' ) ) ? AccessScope::everything() : AccessScope::nothing();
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
}
