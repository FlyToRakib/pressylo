<?php
/**
 * Changes how the website looks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\FrontPage;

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
 * Only what is sent changes.
 */
final class UpdateAppearance extends Action {

	/**
	 * What is needed.
	 *
	 * @param Appearance $appearance The settings.
	 */
	public function __construct( private readonly Appearance $appearance ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'front_page.update_appearance',
			__( 'Change the appearance', 'pressylo' ),
			__( 'Changes settings of the theme. Which ones exist and what can be chosen comes from "Show the appearance".', 'pressylo' ),
			ActionEffect::Write,
			'manage_appearance',
			InputFields::describe(
				array(
					'values' => array(
						'type'                 => 'object',
						'additionalProperties' => array( 'type' => array( 'string', 'boolean' ) ),
						'minProperties'        => 1,
						'maxProperties'        => 50,
					),
				)
			),
			GetAppearance::get_output_schema(),
			AuditGroup::Administration
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the theme does not know a choice.
	 */
	public function run( array $input, ActionContext $context ): array {
		list( $values, $problems ) = Appearance::check( (array) $input['values'] );
		if ( $problems ) {
			throw ActionException::invalid_input( $problems ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Encoded by REST.
		}
		$before = $this->appearance->get_values();
		$this->appearance->save( $values );
		$change = RecordChange::create( 'appearance', 0, __( 'Appearance', 'pressylo' ), $before, $this->appearance->get_values() );
		if ( $change->changes ) {
			$context->record_change( $change );
			$context->raise_event( 'appearance_updated', array() );
		}
		return GetAppearance::describe( $this->appearance );
	}
}
