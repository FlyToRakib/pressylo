<?php
/**
 * Takes an item on.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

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
 * It becomes a draft of this person, or the draft that waits is marked as seen.
 */
final class AcceptImportedItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportedItems $items     All items.
	 * @param ItemProcessor $processor Makes the draft.
	 */
	public function __construct(
		private readonly ImportedItems $items,
		private readonly ItemProcessor $processor,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.accept_imported_item',
			__( 'Use an imported article', 'pressylo' ),
			__( 'Makes a draft from what came in. A person goes on from there.', 'pressylo' ),
			ActionEffect::Write,
			'publish_articles',
			InputFields::describe( array( 'item_id' => InputFields::id() ) ),
			InputFields::describe( ImportedItems::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was used already.
	 */
	public function run( array $input, ActionContext $context ): array {
		$item = $this->items->find( $input['item_id'], $context->scope );
		if ( ! in_array( $item['status'], array( 'idea', 'waiting', 'skipped' ), true ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Somebody has used this already.', 'pressylo' ), 409 );
		}
		$item = $this->processor->accept( $item, $context->actor );
		$context->record_change( RecordChange::create( 'imported_item', $item['id'], $item['title'], array(), array( 'status' => $item['status'] ) ) );
		return ImportedItems::describe( $item );
	}
}
