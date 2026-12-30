<?php
/**
 * Sends an email again.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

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
 * For an email that failed or was held on a copy of the website.
 */
final class ResendEmail extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailLogEntryRepository $log    The log.
	 * @param Mailer                  $mailer Sends.
	 */
	public function __construct(
		private readonly EmailLogEntryRepository $log,
		private readonly Mailer $mailer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.resend_email',
			__( 'Send an email again', 'pressylo' ),
			__( 'Sends an email of the log once more.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe( array( 'id' => InputFields::id() ) ),
			InputFields::describe( array( 'status' => array( 'type' => 'string' ) ) ),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   The email.
	 * @param ActionContext        $context Who is asking.
	 * @return array{status: string}
	 * @throws ActionException When it cannot be sent again.
	 */
	public function run( array $input, ActionContext $context ): array {
		$entry = $this->log->find( $input['id'], $context->scope );
		if ( ! $entry ) {
			throw ActionException::not_found();
		}
		if ( ! ListEmailLogEntries::can_be_resent( $entry ) ) {
			throw new ActionException( 'email_cannot_be_resent', esc_html__( 'This email cannot be sent again. It waits already, or it held a code or link that is not kept.', 'pressylo' ), 409 );
		}
		$this->mailer->queue_again( $entry );
		$context->record_change( RecordChange::create( 'email', $entry['id'], $entry['subject'], array( 'status' => $entry['status'] ), array( 'status' => EmailStatus::Queued->value ) ) );
		return array( 'status' => EmailStatus::Queued->value );
	}
}
