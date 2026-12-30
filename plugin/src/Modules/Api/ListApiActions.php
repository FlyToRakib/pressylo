<?php
/**
 * The documentation for programmers.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Api;

use Pressylo\Extension\ExtensionRegistries;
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
 * Made from the same descriptions that check each request, so it is always right.
 */
final class ListApiActions extends Action {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All actions.
	 * @param ModuleRegistry      $modules    Their names.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly ModuleRegistry $modules,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'api.list_api_actions',
			__( 'List what the API can do', 'pressylo' ),
			__( 'Describes every address that a program with a key can use.', 'pressylo' ),
			ActionEffect::Read,
			'manage_api',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'name'        => $text,
							'label'       => $text,
							'description' => $text,
							'module'      => $text,
							'method'      => $text,
							'path'        => $text,
							'permission'  => $text,
							// JSON Schema as text.
							'input'       => $text,
							'output'      => $text,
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		$list    = array();
		$modules = $this->modules->get_all();
		foreach ( $this->registries->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			if ( $definition->is_interactive_only || $definition->is_public || $definition->is_about_own_account || $definition->needs_step_up ) {
				continue;
			}
			$module = explode( '.', $definition->name )[0];
			$list[] = array(
				'name'        => $definition->name,
				'label'       => $definition->label,
				'description' => $definition->description,
				'module'      => isset( $modules[ $module ] ) ? $modules[ $module ]->get_label() : '',
				'method'      => $definition->get_http_method(),
				'path'        => $definition->get_route(),
				'permission'  => $definition->permission,
				'input'       => (string) wp_json_encode( $definition->input_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
				'output'      => (string) wp_json_encode( $definition->output_schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
			);
		}
		return array( 'items' => $list );
	}
}
