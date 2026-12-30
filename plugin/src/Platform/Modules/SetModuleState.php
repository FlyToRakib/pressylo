<?php
/**
 * Switches a module on or off.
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
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Data\DatabaseUpdater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its data stays. Its tables are made when it is switched on for the first time.
 */
final class SetModuleState extends Action {

	/**
	 * What is needed.
	 *
	 * @param ModuleRegistry  $modules  All modules.
	 * @param Database        $database Tells when the choice is saved.
	 * @param DatabaseUpdater $updater  Makes the tables.
	 */
	public function __construct(
		private readonly ModuleRegistry $modules,
		private readonly Database $database,
		private readonly DatabaseUpdater $updater,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$fields = array(
			'module'     => InputFields::text( 60, 1 ),
			'is_enabled' => array( 'type' => 'boolean' ),
		);
		return new ActionDefinition(
			'platform.set_module_state',
			__( 'Switch a module on or off', 'pressylo' ),
			__( 'Switches one module on or off. Its data stays.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( $fields ),
			InputFields::describe( $fields ),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the module cannot be switched.
	 */
	public function run( array $input, ActionContext $context ): array {
		$key    = $input['module'];
		$module = $this->modules->get_all()[ $key ] ?? throw ActionException::not_found();
		if ( $module->is_core() ) {
			throw new ActionException( 'module_is_needed', esc_html__( 'This module is always on.', 'pressylo' ), 409 );
		}
		$enabled = $this->modules->get_enabled();
		if ( $input['is_enabled'] ) {
			foreach ( $module->get_required_modules() as $required ) {
				if ( ! isset( $enabled[ $required ] ) ) {
					/* translators: %s: name of a module. */
					throw new ActionException( 'module_is_missing', esc_html( sprintf( __( 'Switch on "%s" first.', 'pressylo' ), isset( $this->modules->get_all()[ $required ] ) ? $this->modules->get_all()[ $required ]->get_label() : $required ) ), 409 );
				}
			}
		} else {
			foreach ( $enabled as $other ) {
				if ( in_array( $key, $other->get_required_modules(), true ) ) {
					/* translators: %s: name of a module. */
					throw new ActionException( 'module_is_needed', esc_html( sprintf( __( '"%s" needs this module. Switch that off first.', 'pressylo' ), $other->get_label() ) ), 409 );
				}
			}
		}
		if ( isset( $enabled[ $key ] ) !== $input['is_enabled'] ) {
			$this->modules->set_enabled( $key, $input['is_enabled'] );
			$context->record_change( RecordChange::create( 'module', 0, $module->get_label(), array( 'is_enabled' => ! $input['is_enabled'] ), array( 'is_enabled' => $input['is_enabled'] ) ) );
			$this->database->after_commit(
				function (): void {
					$this->updater->update( true );
				}
			);
		}
		return $input;
	}
}
