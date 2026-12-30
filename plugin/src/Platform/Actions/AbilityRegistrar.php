<?php
/**
 * Offers the actions as WordPress Abilities.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Actions;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Surface;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Other software of the site, such as an MCP server, can use them with the
 * same checks. They are not public and have no REST route of their own.
 * Accounts, security, backups and permanent deletion are never offered.
 */
final class AbilityRegistrar {

	private const CATEGORY = 'pressylo';

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries $registries All actions.
	 * @param ActionRunner        $runner     Runs them.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly ActionRunner $runner,
	) {
	}

	/**
	 * Adds our category.
	 */
	public function register_category(): void {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Pressylo', 'pressylo' ),
				'description' => __( 'Work with articles, assignments, front page, advertising and everything else of the newspaper.', 'pressylo' ),
			)
		);
	}

	/**
	 * Adds one ability for each action.
	 */
	public function register_abilities(): void {
		foreach ( $this->registries->actions->get_all() as $action ) {
			$definition = $action->get_definition();
			if ( $definition->is_interactive_only || $definition->needs_step_up || $definition->is_public ) {
				continue;
			}
			wp_register_ability(
				$definition->get_ability_name(),
				array(
					'label'               => $definition->label,
					'description'         => $definition->description,
					'category'            => self::CATEGORY,
					// An action without fields may be called without input.
					'input_schema'        => self::add_default( $definition->input_schema ),
					'output_schema'       => $definition->output_schema,
					'permission_callback' => fn(): bool => $this->runner->is_available( $action, Actor::from_request( Surface::Mcp ) ),
					'execute_callback'    => fn( mixed $input = array() ): array|WP_Error => $this->execute( $definition->name, $input ),
					'meta'                => array(
						'show_in_rest'       => false,
						'annotations'        => array(
							'readonly'    => ActionEffect::Read === $definition->effect,
							'destructive' => ActionEffect::Destructive === $definition->effect,
							'idempotent'  => ActionEffect::Read === $definition->effect,
						),
						'needs_confirmation' => $definition->needs_confirmation,
					),
				)
			);
		}
	}

	/**
	 * Runs an action for an ability.
	 *
	 * @param string $name  Name of the action.
	 * @param mixed  $input What was sent.
	 * @return array<string, mixed>|WP_Error
	 */
	private function execute( string $name, mixed $input ): array|WP_Error {
		try {
			return $this->runner->run( $name, is_array( $input ) ? $input : array(), Actor::from_request( Surface::Mcp ) );
		} catch ( ActionException $error ) {
			return new WP_Error( $error->error_code, $error->getMessage(), $error->details );
		}
	}

	/**
	 * Makes the input optional when no field is needed.
	 *
	 * @param array<string, mixed> $schema Schema of the input.
	 * @return array<string, mixed>
	 */
	private static function add_default( array $schema ): array {
		return empty( $schema['required'] ) ? $schema + array( 'default' => array() ) : $schema;
	}
}
