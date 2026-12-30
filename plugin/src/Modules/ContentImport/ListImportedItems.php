<?php
/**
 * Lists what came in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The newest first.
 */
final class ListImportedItems extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportedItemRepository $table All items.
	 */
	public function __construct( private readonly ImportedItemRepository $table ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.list_imported_items',
			__( 'List imported articles', 'pressylo' ),
			__( 'Lists what came from other places, with the reason when something waits.', 'pressylo' ),
			ActionEffect::Read,
			'publish_articles',
			InputFields::describe(
				ListQuery::get_schema_fields(
					array(
						'source_id' => InputFields::id(),
						'status'    => InputFields::choice( ImportedItems::STATES ),
					)
				),
				array()
			),
			InputFields::describe_page( ImportedItems::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		return $this->table->list( AccessScope::everything(), ListQuery::from_input( $input ) )->to_output( ImportedItems::describe( ... ) );
	}
}
