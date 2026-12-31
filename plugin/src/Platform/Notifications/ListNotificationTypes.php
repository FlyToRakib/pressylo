<?php
/**
 * Shows which messages there are and who can get them.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Role;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For the settings: what is on at first for each role.
 */
final class ListNotificationTypes extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All types.
	 * @param RoleRepository      $roles      All roles.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly RoleRepository $roles,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		$flag = array( 'type' => 'boolean' );
		return new ActionDefinition(
			'platform.list_notification_types',
			__( 'Show all kinds of messages', 'pressylo' ),
			__( 'Lists all kinds of notifications, our start values, and the roles that can get them.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'types' => InputFields::describe_list(
						array(
							'type'        => $text,
							'label'       => $text,
							'is_required' => $flag,
							'push'        => $flag,
							'email'       => $flag,
							'roles'       => array(
								'type'  => 'array',
								'items' => $text,
							),
						)
					),
					'roles' => InputFields::describe_list(
						array(
							'key'   => $text,
							'label' => $text,
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Nothing.
	 * @param ActionContext        $context Who is asking.
	 * @return array{types: list<array<string, mixed>>, roles: list<array{key: string, label: string}>}
	 */
	public function run( array $input, ActionContext $context ): array {
		$roles = array_values( $this->roles->get_all() );
		$types = array();
		foreach ( $this->registries->notification_types->get_all() as $type ) {
			$permission = $type->get_permission();
			$allowed    = '' === $permission ? $roles : array_filter( $roles, static fn( Role $role ): bool => in_array( $permission, $role->permissions, true ) );
			$start      = $type->get_start_channels();
			$types[]    = array(
				'type'        => $type->get_key(),
				'label'       => $type->get_label(),
				'is_required' => $type->is_required(),
				'push'        => in_array( Channel::Push->value, $start, true ),
				'email'       => in_array( Channel::Email->value, $start, true ),
				'roles'       => array_values( array_map( static fn( Role $role ): string => $role->key, $allowed ) ),
			);
		}
		return array(
			'types' => $types,
			'roles' => array_map(
				static fn( Role $role ): array => array(
					'key'   => $role->key,
					'label' => $role->get_label(),
				),
				$roles
			),
		);
	}
}
