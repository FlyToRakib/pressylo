<?php
/**
 * Action: read an issue.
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
use Pressylo\Platform\Mail\EmailAccounts;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * With the email as readers get it.
 */
final class GetNewsletterIssue extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssues     $issues Their rules.
	 * @param SubscriberRepository $people Who gets them.
	 * @param EmailAccounts        $accounts What sends the emails.
	 */
	public function __construct(
		private readonly NewsletterIssues $issues,
		private readonly SubscriberRepository $people,
		private readonly EmailAccounts $accounts,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.get_newsletter_issue',
			__( 'Read an issue', 'pressylo' ),
			__( 'Reads one issue of a newsletter, with the finished email and its results.', 'pressylo' ),
			ActionEffect::Read,
			'manage_newsletters',
			InputFields::describe( array( 'issue_id' => InputFields::id() ) ),
			InputFields::describe(
				NewsletterIssues::get_fields() + array(
					'html'             => array( 'type' => 'string' ),
					'subscriber_count' => array( 'type' => 'integer' ),
					// The website itself sends. Many of these emails land in spam.
					'needs_service'    => array( 'type' => 'boolean' ),
				)
			)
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- It is the same for everybody who may see it.
		$issue = $this->issues->find( $input['issue_id'] );
		return $this->issues->describe( $issue ) + array(
			'html'             => str_replace( NewsletterWriter::LEAVE_MARK, '#', $this->issues->read_email( $issue )['html'] ),
			'subscriber_count' => $this->people->count_by_newsletter()[ $issue['newsletter_id'] ] ?? 0,
			'needs_service'    => $this->accounts->needs_service_for_newsletters(),
		);
	}
}
