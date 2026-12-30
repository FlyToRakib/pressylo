<?php
/**
 * Action: stop an issue.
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
 * A planned one becomes a draft again. One that is going out ends where it is.
 */
final class StopNewsletterIssue extends Action {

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
			'newsletters.stop_newsletter_issue',
			__( 'Stop an issue', 'pressylo' ),
			__( 'Stops an issue before it goes out, or in the middle of the sending. What was sent cannot be called back.', 'pressylo' ),
			ActionEffect::Write,
			'send_newsletters',
			InputFields::describe( array( 'issue_id' => InputFields::id() ) ),
			InputFields::describe( NewsletterIssues::get_fields() ),
			AuditGroup::Editorial
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When there is nothing to stop.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->issues->find( $input['issue_id'] );
		if ( ! $this->rows->move_state( $old['id'], NewsletterIssueRepository::SCHEDULED, array( 'status' => NewsletterIssueRepository::DRAFT ) ) ) {
			$changes = array(
				'status'      => NewsletterIssueRepository::STOPPED,
				'finished_at' => gmdate( 'Y-m-d H:i:s' ),
			);
			if ( ! $this->rows->move_state( $old['id'], NewsletterIssueRepository::SENDING, $changes ) ) {
				throw new ActionException( 'issue_not_running', esc_html__( 'This issue is not going out at the moment.', 'pressylo' ), 409 );
			}
		}
		$new = $this->issues->find( $old['id'] );
		$context->record_change( RecordChange::create( 'newsletter_issue', $new['id'], $new['subject'], array( 'status' => $old['status'] ), array( 'status' => $new['status'] ) ) );
		return $this->issues->describe( $new );
	}
}
