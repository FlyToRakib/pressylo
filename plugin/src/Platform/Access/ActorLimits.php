<?php
/**
 * What a program may do at most.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A key or connection never has more rights than its person, and usually less.
 */
final readonly class ActorLimits {

	/**
	 * The limits.
	 *
	 * @param list<string>|null $permissions Only these permissions. Null for no limit.
	 * @param list<int>         $section_ids Only these sections. Empty for no limit.
	 * @param list<string>      $refused     Never these permissions.
	 */
	public function __construct(
		public ?array $permissions,
		public array $section_ids = array(),
		public array $refused = array(),
	) {
	}

	/**
	 * What is left of a right of the person.
	 *
	 * @param AccessScope $scope         What the person may do.
	 * @param string      $permission    The permission.
	 * @param bool        $ignores_scope Whether it is not about records of sections.
	 */
	public function limit( AccessScope $scope, string $permission, bool $ignores_scope ): AccessScope {
		if ( in_array( $permission, $this->refused, true ) || ( null !== $this->permissions && ! in_array( $permission, $this->permissions, true ) ) ) {
			return AccessScope::nothing();
		}
		if ( ! $this->section_ids || $ignores_scope ) {
			return $scope;
		}
		return AccessScope::limited_to( array( ScopeType::Section->value => $scope->is_everything ? $this->section_ids : array_values( array_intersect( $scope->get_ids( ScopeType::Section->value ), $this->section_ids ) ) ) );
	}
}
