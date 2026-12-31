<?php
/**
 * Tells what became of an item.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Platform\Access\AccessScope;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A program sees only its own.
 */
final class GetSubmittedItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportSourceRepository $table  All sources.
	 * @param ImportedItems          $items  All items.
	 * @param Policy                 $policy Who may do what.
	 */
	public function __construct(
		private readonly ImportSourceRepository $table,
		private readonly ImportedItems $items,
		private readonly Policy $policy,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.get_submitted_item',
			__( 'Look at a sent article', 'pressylo' ),
			__( 'Tells whether it waits, is a draft or is online, and why.', 'pressylo' ),
			ActionEffect::Read,
			'submit_items',
			InputFields::describe( array( 'item_id' => InputFields::id() ) ),
			InputFields::describe( ImportedItems::get_fields() )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is no such item.
	 */
	public function run( array $input, ActionContext $context ): array {
		$item   = $this->items->find( $input['item_id'], AccessScope::everything() );
		$source = Surface::Api === $context->actor->surface ? $this->table->find_by_key( $context->actor->surface_id ) : null;
		if ( ( $source['id'] ?? 0 ) !== $item['source_id'] && ! $this->policy->can( $context->actor, 'manage_imports' ) ) {
			throw ActionException::not_found();
		}
		return ImportedItems::describe( $item );
	}
}
