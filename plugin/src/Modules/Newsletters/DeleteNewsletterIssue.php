<?php
/**
 * Action: delete a draft.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Newsletters;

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
 * What was sent stays.
 */
final class DeleteNewsletterIssue extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssues          $issues Their rules.
	 * @param NewsletterIssueRepository $rows   All issues.
	 */
	public function __construct(
		private readonly NewsletterIssues $issues,
		private readonly NewsletterIssueRepository $rows,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.delete_newsletter_issue',
			__( 'Delete the draft of an issue', 'pressylo' ),
			__( 'Deletes an issue that was never sent.', 'pressylo' ),
			ActionEffect::Destructive,
			'manage_newsletters',
			InputFields::describe( array( 'issue_id' => InputFields::id() ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Editorial,
			needs_confirmation: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it was sent already.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->issues->find( $input['issue_id'] );
		NewsletterIssues::check_is_draft( $old );
		$this->rows->forget( 'id', $old['id'] );
		$context->record_change( RecordChange::create( 'newsletter_issue', $old['id'], $old['subject'], array( 'status' => $old['status'] ), array() ) );
		return array( 'is_done' => true );
	}
}
