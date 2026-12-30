<?php
/**
 * Action: list templates of photocards.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Photocards;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Those of the plugin first.
 */
final class ListPhotocardTemplates extends Action {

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
			'photocards.list_photocard_templates',
			__( 'Show templates of photocards', 'pressylo' ),
			__( 'Lists all templates with their colors and choices.', 'pressylo' ),
			ActionEffect::Read,
			'create_photocards',
			InputFields::describe( array() ),
			InputFields::describe( array( 'templates' => InputFields::describe_list( PhotocardTemplates::get_fields() ) ) )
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
		return array( 'templates' => array_values( $this->templates->get_all() ) );
	}
}
