<?php
/**
 * Action: list the parts of the newspaper that can be switched.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Modules;

use Pressylo\Extension\ModuleRegistry;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those that are always on are not in it.
 */
final class ListModules extends Action {

	/**
	 * What is needed.
	 *
	 * @param ModuleRegistry $modules All modules.
	 */
	public function __construct( private readonly ModuleRegistry $modules ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_modules',
			__( 'Show modules', 'pressylo' ),
			__( 'Lists all modules with what they are good for, whether they are on, and which others they need.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'modules' => InputFields::describe_list(
						array(
							'module'      => array( 'type' => 'string' ),
							'label'       => array( 'type' => 'string' ),
							'description' => array( 'type' => 'string' ),
							'is_enabled'  => InputFields::flag(),
							'needs'       => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
						)
					),
				)
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody.
		$all     = $this->modules->get_all();
		$enabled = $this->modules->get_enabled();
		$list    = array();
		foreach ( $all as $key => $module ) {
			if ( ! $module->is_core() ) {
				$list[] = array(
					'module'      => $key,
					'label'       => $module->get_label(),
					'description' => $module->get_description(),
					'is_enabled'  => isset( $enabled[ $key ] ),
					'needs'       => array_values( array_map( static fn( string $needed ): string => isset( $all[ $needed ] ) ? $all[ $needed ]->get_label() : $needed, $module->get_required_modules() ) ),
				);
			}
		}
		return array( 'modules' => $list );
	}
}
