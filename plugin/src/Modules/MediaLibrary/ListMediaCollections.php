<?php
/**
 * Lists the collections.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\MediaLibrary;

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
 * They are the folders of the library. One file can be in several.
 */
final class ListMediaCollections extends Action {

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'media_library.list_media_collections',
			__( 'Show collections', 'pressylo' ),
			__( 'Lists the collections of the media library.', 'pressylo' ),
			ActionEffect::Read,
			'access_newsroom',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'items' => InputFields::describe_list(
						array(
							'id'         => array( 'type' => 'integer' ),
							'name'       => array( 'type' => 'string' ),
							'file_count' => array( 'type' => 'integer' ),
						)
					),
				)
			),
			is_for_colleagues: true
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
				'taxonomy' => MediaItems::COLLECTION,
				'orderby'  => 'name',
				'number'   => 500,
			)
		);
		return array(
			'items' => array_map(
				static fn( WP_Term $term ): array => array(
					'id'         => $term->term_id,
					'name'       => htmlspecialchars_decode( $term->name, ENT_QUOTES ),
					'file_count' => $term->count,
				),
				array_values( array_filter( (array) $terms, static fn( mixed $term ): bool => $term instanceof WP_Term ) )
			),
		);
	}
}
