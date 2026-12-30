<?php
/**
 * Action: send an issue to oneself.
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
use Pressylo\Platform\Mail\EmailStatus;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Only to the own address, so nobody else can get a test by mistake.
 */
final class SendTestIssue extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssues $issues Their rules.
	 * @param NewsletterSender $sender Sends.
	 */
	public function __construct(
		private readonly NewsletterIssues $issues,
		private readonly NewsletterSender $sender,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.send_test_issue',
			__( 'Send me a test', 'pressylo' ),
			__( 'Sends an issue only to your own email address, as subscribers would get it.', 'pressylo' ),
			ActionEffect::Write,
			'manage_newsletters',
			InputFields::describe( array( 'issue_id' => InputFields::id() ) ),
			InputFields::describe( array( 'recipient' => array( 'type' => 'string' ) ) ),
			AuditGroup::Editorial,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it could not be sent.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user   = get_userdata( $context->actor->user_id );
		$issue  = $this->issues->find( $input['issue_id'] );
		$status = $user ? $this->sender->send_test( $issue, $user->user_email ) : EmailStatus::Failed;
		if ( ! $user || EmailStatus::Sent !== $status ) {
			throw new ActionException( 'email_not_sent', esc_html__( 'The email could not be sent. Look at the settings for email.', 'pressylo' ), 502 );
		}
		$context->record_change( RecordChange::viewed( 'newsletter_issue', $issue['id'], $issue['subject'] ) );
		return array( 'recipient' => $user->user_email );
	}
}
