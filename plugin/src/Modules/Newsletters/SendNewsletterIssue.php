<?php
/**
 * Action: send an issue to all.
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
use Pressylo\Platform\Data\EditConflictException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Now, or at a later time. It cannot be called back.
 */
final class SendNewsletterIssue extends Action {

	/**
	 * What is needed.
	 *
	 * @param NewsletterIssues     $issues Their rules.
	 * @param SubscriberRepository $people Who gets them.
	 */
	public function __construct(
		private readonly NewsletterIssues $issues,
		private readonly SubscriberRepository $people,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'newsletters.send_newsletter_issue',
			__( 'Send an issue', 'pressylo' ),
			__( 'Sends an issue to everybody who gets the newsletter, now or at a time you choose.', 'pressylo' ),
			ActionEffect::Destructive,
			'send_newsletters',
			InputFields::describe(
				array(
					'issue_id' => InputFields::id(),
					'version'  => InputFields::id(),
					'send_at'  => array(
						'type'   => 'string',
						'format' => 'date-time',
					),
				),
				array( 'issue_id', 'version' )
			),
			InputFields::describe( NewsletterIssues::get_fields() ),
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
	 * @throws ActionException       When nobody gets it.
	 * @throws EditConflictException When somebody else changed it.
	 */
	public function run( array $input, ActionContext $context ): array {
		$old = $this->issues->find( $input['issue_id'] );
		if ( $old['lock_version'] !== $input['version'] ) {
			throw new EditConflictException( $old ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Data for the app, not text of a page.
		}
		if ( ! ( $this->people->count_by_newsletter()[ $old['newsletter_id'] ] ?? 0 ) ) {
			throw new ActionException( 'no_subscribers', esc_html__( 'Nobody gets this newsletter yet.', 'pressylo' ), 409 );
		}
		$time = isset( $input['send_at'] ) ? (int) strtotime( $input['send_at'] ) : 0;
		$new  = $this->issues->plan( $old, $time > time() ? gmdate( 'Y-m-d H:i:s', $time ) : '' );
		$context->record_change(
			RecordChange::create(
				'newsletter_issue',
				$new['id'],
				$new['subject'],
				array( 'status' => $old['status'] ),
				array(
					'status'  => $new['status'],
					'send_at' => $new['send_at'],
				)
			)
		);
		return $this->issues->describe( $new );
	}
}
