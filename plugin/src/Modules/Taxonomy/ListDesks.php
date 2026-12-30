<?php
/**
 * Lists the desks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Taxonomy;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All of them at once, because there are some dozens at most.
 */
final class ListDesks extends Action {

	/**
	 * What is needed.
	 *
	 * @param Desks $desks Reads and saves desks.
	 */
	public function __construct( private readonly Desks $desks ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.list_desks',
			__( 'Show desks', 'pressylo' ),
			__( 'Lists the desks with their people and sections.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array() ),
			InputFields::describe( array( 'items' => InputFields::describe_list( Desks::get_fields() ) ) )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The list needs neither.
		return array( 'items' => $this->desks->list() );
	}
}
