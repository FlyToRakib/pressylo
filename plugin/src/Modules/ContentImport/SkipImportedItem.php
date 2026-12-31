<?php
/**
 * Puts an item aside.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\ContentImport;

use Pressylo\Modules\Articles\ArticleRecords;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Its draft goes to the trash, when nobody has worked on it.
 */
final class SkipImportedItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param ImportedItems          $items   All items.
	 * @param ImportedItemRepository $table   All items.
	 * @param ActionRunner           $actions Puts the draft into the trash.
	 * @param ArticleRecords         $records Version of the draft.
	 */
	public function __construct(
		private readonly ImportedItems $items,
		private readonly ImportedItemRepository $table,
		private readonly ActionRunner $actions,
		private readonly ArticleRecords $records,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'content_import.skip_imported_item',
			__( 'Do not use an imported article', 'pressylo' ),
			__( 'It leaves the Inbox. The same article does not come again.', 'pressylo' ),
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
		if ( ! in_array( $item['status'], array( 'idea', 'waiting', 'draft' ), true ) ) {
			throw new ActionException( 'wrong_state', esc_html__( 'Somebody has used this already.', 'pressylo' ), 409 );
		}
		$post = $item['article_id'] ? get_post( $item['article_id'] ) : null;
		if ( $post && 'draft' === $post->post_status && $item['article_version'] === (int) $this->records->get( $post )['lock_version'] ) {
			$this->actions->run(
				'articles.trash_article',
				array(
					'article_id' => $post->ID,
					'version'    => $item['article_version'],
				),
				$context->actor
			);
			$gone = array(
				'article_id'      => 0,
				'article_version' => 0,
			);
		}
		$this->table->update(
			$item['id'],
			array(
				'status'      => 'skipped',
				'wait_reason' => '',
			) + ( $gone ?? array() ),
			$item['lock_version']
		);
		$context->raise_event( 'import_item_skipped', ImportedItems::describe_event( $item ) );
		$context->record_change( RecordChange::create( 'imported_item', $item['id'], $item['title'], array(), array( 'status' => 'skipped' ) ) );
		return ImportedItems::describe( $this->items->find( $item['id'], $context->scope ) );
	}
}
