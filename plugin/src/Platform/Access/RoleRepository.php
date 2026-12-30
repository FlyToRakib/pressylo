<?php
/**
 * All roles and what each of them allows.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Access;

use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Data\Database;;
use use Pressylo\Platform\Settings\OptionCreator;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The default roles come from the code. One option keeps what the newspaper
 * has changed, so WordPress does not load it on each page.
 */
final class RoleRepository {

	public const OPTION = 'pressylo_roles';

	/**
	 * All roles, worked out once, by site. Rights are asked very often.
	 *
	 * @var array<int, array<string, Role>>
	 */
	private array $all = array();

	/**
	 * What is needed.
	 *
	 * @param Database $database Transactions.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * All roles, the default ones first.
	 *
	 * @return array<string, Role> By key.
	 */
	public function get_all(): array {
		$site_id = get_current_blog_id();
		if ( isset( $this->all[ $site_id ] ) ) {
			return $this->all[ $site_id ];
		}
		$roles = DefaultRoles::get_all();
		foreach ( $this->read() as $key => $saved ) {
			$role = $roles[ $key ] ?? null;
			if ( $role || $saved['is_custom'] ) {
				$roles[ $key ] = new Role(
					$key,
					$saved['label'],
					$saved['permissions'],
					ScopeType::from( $saved['scope_type'] ),
					$saved['is_custom'],
					$saved['version']
				);
			}
		}
		$this->all[ $site_id ] = $roles;
		return $roles;
	}

	/**
	 * One role.
	 *
	 * @param string $key For example "section_editor".
	 */
	public function find( string $key ): ?Role {
		return $this->get_all()[ $key ] ?? null;
	}

	/**
	 * Lets only one person change roles at a time. The others wait until the
	 * transaction ends, so two people cannot remove each other as Owner.
	 */
	public function lock(): void {
		OptionCreator::create_if_missing( self::OPTION, array() );
		$this->all = array();
	}

	/**
	 * Saves a role. Needs an open transaction.
	 *
	 * @param Role $role             New values.
	 * @param int  $expected_version Version that the person has seen. 0 for a new role, or one that was never changed.
	 * @throws ActionException When somebody else was faster.
	 */
	public function save( Role $role, int $expected_version ): void {
		$this->lock();
		$saved = $this->read();
		if ( ( $saved[ $role->key ]['version'] ?? 0 ) !== $expected_version ) {
			throw new ActionException( 'edit_conflict', esc_html__( 'Somebody else changed this in the meantime. Your change was not saved. Open it again to see the newest version.', 'pressylo' ), 409, array( 'current_version' => (int) ( $saved[ $role->key ]['version'] ?? 0 ) ) );
		}
		$saved[ $role->key ] = array(
			'label'       => $role->label,
			'permissions' => $role->permissions,
			'scope_type'  => $role->scope_type->value,
			'is_custom'   => $role->is_custom,
			'version'     => $expected_version + 1,
		);
		$this->write( $saved );
	}

	/**
	 * Deletes a role that the newspaper has made. Needs an open transaction.
	 *
	 * @param string $key Its name.
	 */
	public function delete( string $key ): void {
		$this->lock();
		$this->write( array_diff_key( $this->read(), array( $key => true ) ) );
	}

	/**
	 * Gives WordPress all roles with the rights that it understands.
	 */
	public function save_in_wordpress(): void {
		$wordpress = wp_roles();
		$wanted    = array();
		foreach ( $this->get_all() as $role ) {
			$wanted[ $role->get_wordpress_name() ] = array(
				'name'         => $role->get_label(),
				'capabilities' => $role->get_core_rights(),
			);
		}
		$others = array_filter( $wordpress->roles, static fn( string $name ): bool => ! str_starts_with( $name, Role::PREFIX ), ARRAY_FILTER_USE_KEY );
		$this->database->after_rollback(
			static function () use ( $wordpress ): void {
				wp_cache_delete( 'alloptions', 'options' );
				$wordpress->for_site();
			}
		);
		update_option( $wordpress->role_key, $others + $wanted );
		$wordpress->for_site();
	}

	/**
	 * Saves the changes, also for WordPress.
	 *
	 * @param array<string, mixed> $saved All changes.
	 */
	private function write( array $saved ): void {
		$this->database->after_rollback(
			function (): void {
				wp_cache_delete( self::OPTION, 'options' );
				$this->all = array();
			}
		);
		update_option( self::OPTION, $saved, false );
		$this->all = array();
		$this->save_in_wordpress();
	}

	/**
	 * What the newspaper has changed.
	 *
	 * @return array<string, array{label: string, permissions: list<string>, scope_type: string, is_custom: bool, version: int}>
	 */
	private function read(): array {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}
}
