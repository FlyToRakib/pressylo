<?php
/**
 * Ticks something on the checklist.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Workflow;

use Pressylo\Modules\Articles\ArticleAccess;
use Pressylo\Modules\Articles\Articles;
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
 * What Pressylo finds out itself cannot be ticked.
 */
final class CheckChecklistItem extends Action {

	/**
	 * What is needed.
	 *
	 * @param Articles            $articles    Finds articles.
	 * @param ArticleProgress     $progress    The rules.
	 * @param ArticleAccess       $access      Who may do what.
	 * @param ChecklistRepository $ticks       Ticks of people.
	 * @param ProgressDescription $description What the app gets.
	 */
	public function __construct(
		private readonly Articles $articles,
		private readonly ArticleProgress $progress,
		private readonly ArticleAccess $access,
		private readonly ChecklistRepository $ticks,
		private readonly ProgressDescription $description,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'workflow.check_checklist_item',
			__( 'Tick something on the checklist', 'pressylo' ),
			__( 'Says that something on the checklist of an article is done, or not.', 'pressylo' ),
			ActionEffect::Write,
			'access_newsroom',
			InputFields::describe(
				array(
					'article_id' => InputFields::id(),
					'item_key'   => InputFields::text( 40, 1 ),
					'is_checked' => array( 'type' => 'boolean' ),
				)
			),
			ProgressDescription::get_schema(),
			AuditGroup::Editorial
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
		list( $post, $row ) = $this->articles->find( $input['article_id'], $context->actor );
		if ( ! $this->access->can_edit( $context->actor, $row ) && ! $this->progress->may_send( $row, $context->actor ) ) {
			throw ActionException::permission_denied();
		}
		$item = array_column( $this->progress->describe( $row )[1], null, 'key' )[ $input['item_key'] ] ?? null;
		if ( ! $item || $item['is_automatic'] ) {
			throw ActionException::not_found();
		}
		$this->ticks->save( $post->ID, $input['item_key'], $input['is_checked'], $context->actor->user_id );
		$context->record_change( RecordChange::create( 'post', $post->ID, $post->post_title, array( 'checklist' => $input['is_checked'] ? '' : $item['label'] ), array( 'checklist' => $input['is_checked'] ? $item['label'] : '' ) ) );
		return $this->description->describe( $post->ID, $context->actor );
	}
}
