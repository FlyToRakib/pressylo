<?php
/**
 * Lists the sections.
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
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All of them at once, because a newspaper has some dozens. The app makes the
 * tree from "parent_id".
 */
final class ListSections extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'taxonomy.list_sections',
			__( 'Show sections', 'pressylo' ),
			__( 'Lists all sections of the publication.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array() ),
			InputFields::describe( array( 'items' => InputFields::describe_list( Terms::get_fields() ) ) )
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
		$terms = get_terms(
			array(
				'taxonomy'   => Terms::SECTION,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		return array( 'items' => array_map( Terms::describe( ... ), array_values( array_filter( (array) $terms, static fn( mixed $term ): bool => $term instanceof WP_Term ) ) ) );
	}
}
