<?php
/**
 * Action: own template of photocards.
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
 * It takes one of the designs with other colors and choices.
 */
final class CreatePhotocardTemplate extends Action {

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
			'photocards.create_photocard_template',
			__( 'Add a template', 'pressylo' ),
			__( 'Adds a template with a name, one of the designs, a color and small choices.', 'pressylo' ),
			ActionEffect::Write,
			'manage_photocard_templates',
			InputFields::describe(
				array(
					'name'     => InputFields::text( 120, 1 ),
					'design'   => InputFields::choice( array_column( CardDesign::cases(), 'value' ) ),
					'settings' => InputFields::describe( PhotocardTemplates::get_setting_fields(), array() ),
				)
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
	 * @throws ActionException When there are too many.
	 */
	public function run( array $input, ActionContext $context ): array {
		$values = array(
			'name'      => sanitize_text_field( $input['name'] ),
			'design'    => $input['design'],
			'settings'  => $input['settings'],
			'is_active' => true,
		);
		$key    = $this->templates->save( '', $values, 0, $context->actor->user_id );
		$context->record_change( RecordChange::create( 'photocard_template', $key, $values['name'], array(), $values ) );
		return $this->templates->find( $key );
	}
}
