<?php
/**
 * Action: change a template of photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is not sent stays as it is. Finished cards do not change.
 */
final class UpdatePhotocardTemplate extends Action {

	/**
	 * What is needed.
	 *
	 * @param PhotocardTemplates $templates The templates.
	 */
	public function __construct( private readonly PhotocardTemplates $templates ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'photocards.update_photocard_template',
			__( 'Change a template', 'pressylo' ),
			__( 'Changes name, color and small choices of a template, or switches it off.', 'pressylo' ),
			ActionEffect::Write,
			'manage_photocard_templates',
			InputFields::describe(
				array(
					'template_key' => InputFields::text( 60, 1 ),
					'version'      => InputFields::id( 0 ),
				) + InputFields::make_optional(
					array(
						'name'      => InputFields::text( 120, 1 ),
						'settings'  => InputFields::describe( InputFields::make_optional( PhotocardTemplates::get_setting_fields() ), array() ),
						'is_active' => InputFields::flag(),
					)
				),
				array( 'template_key', 'version' )
			),
			InputFields::describe( PhotocardTemplates::get_fields() ),
			AuditGroup::Administration
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old    = $this->templates->find( $input['template_key'] );
		$values = array(
			'name'      => sanitize_text_field( $input['name'] ?? $old['name'] ),
			'design'    => $old['design'],
			'settings'  => ( $input['settings'] ?? array() ) + $old['settings'],
			'is_active' => $input['is_active'] ?? $old['is_active'],
		);
		$this->templates->save( $input['template_key'], $values, $input['version'], $context->actor->user_id );
		$context->record_change( RecordChange::create( 'photocard_template', $input['template_key'], $values['name'], array_intersect_key( $old, $values ), $values ) );
		return $this->templates->find( $input['template_key'] );
	}
}
