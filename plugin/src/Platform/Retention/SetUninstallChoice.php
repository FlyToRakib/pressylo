<?php
/**
 * Action: choose what happens to the data when the plugin is deleted.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Retention;

use Pressylo\Core\Installation;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * At first everything is kept. To have it deleted, a person types the name of
 * the newspaper. Nothing is deleted before the plugin itself is.
 */
final class SetUninstallChoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param Installation $installation Keeps the choice.
	 * @param Brand        $brand        Name of the newspaper.
	 */
	public function __construct(
		private readonly Installation $installation,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.set_uninstall_choice',
			__( 'Choose what happens to data when Pressylo is deleted', 'pressylo' ),
			__( 'Keeps all data, or has it deleted together with the plugin. Articles, pictures, comments, sections and accounts always stay.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'is_data_deleted' => array( 'type' => 'boolean' ),
					'typed_name'      => InputFields::text( 500 ),
				),
				array( 'is_data_deleted' )
			),
			InputFields::describe( array( 'is_data_deleted' => array( 'type' => 'boolean' ) ) ),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the name is not typed correctly.
	 */
	public function run( array $input, ActionContext $context ): array {
		$is_deleted = $input['is_data_deleted'];
		if ( $is_deleted && trim( $input['typed_name'] ?? '' ) !== trim( $this->brand->get_name() ) ) {
			throw ActionException::invalid_input( array( 'typed_name' => esc_html__( 'This is not the name of the newspaper.', 'pressylo' ) ) );
		}
		$before = $this->installation->is_data_deleted_at_the_end();
		if ( $before !== $is_deleted ) {
			$this->installation->save_deletion_choice( $is_deleted );
			$context->record_change( RecordChange::create( 'settings', 0, __( 'Data when Pressylo is deleted', 'pressylo' ), array( 'is_data_deleted' => $before ), array( 'is_data_deleted' => $is_deleted ) ) );
		}
		return array( 'is_data_deleted' => $is_deleted );
	}
}
