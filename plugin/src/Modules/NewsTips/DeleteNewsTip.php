<?php
/**
 * Action: delete a news tip.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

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
 * With its files. It cannot be brought back.
 */
final class DeleteNewsTip extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsTips $tips Their rules.
	 */
	public function __construct( private readonly NewsTips $tips ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'news_tips.delete_news_tip',
			__( 'Delete a news tip', 'pressylo' ),
			__( 'Deletes a news tip with its files. It cannot be brought back.', 'pressylo' ),
			ActionEffect::Destructive,
			'view_news_tips',
			InputFields::describe( array( 'tip_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_deleted' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			is_interactive_only: true,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it does not exist.
	 */
	public function run( array $input, ActionContext $context ): array {
		$row = $this->tips->find( $input['tip_id'] );
		$this->tips->delete( $row );
		$context->record_change( RecordChange::create( 'news_tip', $row['id'], NewsTips::name( $row['id'] ), array( 'status' => $row['status'] ), array() ) );
		return array( 'is_deleted' => true );
	}
}
