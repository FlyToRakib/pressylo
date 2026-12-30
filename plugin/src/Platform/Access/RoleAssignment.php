<?php
/**
 * A role that somebody has.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One role of one person, with its limit and its end.
 */
final readonly class RoleAssignment {

	/**
	 * A role of a person.
	 *
	 * @param string      $role_key   For example "section_editor".
	 * @param ScopeType   $scope_type Where it is valid.
	 * @param list<int>   $scope_ids  Which desks, sections or advertisers.
	 * @param string|null $ends_at    When it ends (UTC), or null.
	 */
	public function __construct(
		public string $role_key,
		public ScopeType $scope_type,
		public array $scope_ids = array(),
		public ?string $ends_at = null,
	) {
	}

	/**
	 * Whether it is still valid.
	 */
	public function is_current(): bool {
		return null === $this->ends_at || $this->ends_at > gmdate( 'Y-m-d H:i:s' );
	}

	/**
	 * For the app and the audit log.
	 *
	 * @return array{role: string, scope_type: string, scope_ids: list<int>, ends_at: string|null}
	 */
	public function to_array(): array {
		return array(
			'role'       => $this->role_key,
			'scope_type' => $this->scope_type->value,
			'scope_ids'  => $this->scope_ids,
			'ends_at'    => $this->ends_at,
		);
	}
}
