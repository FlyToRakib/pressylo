<?php
/**
 * Action: open a news tip.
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
 * The log remembers who opened it.
 */
final class GetNewsTip extends Action {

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
			'news_tips.get_news_tip',
			__( 'Open a news tip', 'pressylo' ),
			__( 'Shows a news tip with contact and files. The log remembers who opened it.', 'pressylo' ),
			ActionEffect::Read,
			'view_news_tips',
			InputFields::describe( array( 'tip_id' => InputFields::id() ) ),
			InputFields::describe( NewsTips::get_fields() ),
			audit_group: AuditGroup::Security,
			is_interactive_only: true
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
		$context->record_change( RecordChange::viewed( 'news_tip', $row['id'], NewsTips::name( $row['id'] ) ) );
		return $this->tips->describe( $row );
	}
}
