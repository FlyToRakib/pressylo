<?php
/**
 * Shows the email log.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Data\ListPage;
use Pressylo\Platform\Data\ListQuery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All emails with their state, and the reason when one was not sent.
 */
final class ListEmailLogEntries extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailLogEntryRepository    $log          The log.
	 * @param EmailSuppressionRepository $suppressions Makes the fingerprint of an address.
	 */
	public function __construct(
		private readonly EmailLogEntryRepository $log,
		private readonly EmailSuppressionRepository $suppressions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		$text = array( 'type' => 'string' );
		return new ActionDefinition(
			'platform.list_email_log_entries',
			__( 'Show the email log', 'pressylo' ),
			__( 'Lists all emails with their state and the reason when one was not sent.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			array(
				'type'       => 'object',
				'properties' => ListQuery::get_schema_fields(
					array(
						'status'    => InputFields::choice( array_column( EmailStatus::cases(), 'value' ) ),
						'recipient' => InputFields::text( 190 ),
					)
				),
			),
			ListPage::get_schema(
				InputFields::describe(
					array(
						'id'            => array( 'type' => 'integer' ),
						'recipient'     => $text,
						'type'          => $text,
						'subject'       => $text,
						'status'        => $text,
						'error'         => $text,
						'created_at'    => $text,
						'sent_at'       => array( 'type' => array( 'string', 'null' ) ),
						'can_be_resent' => array( 'type' => 'boolean' ),
					)
				)
			),
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Filters.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$recipient = trim( $input['filter']['recipient'] ?? '' );
		unset( $input['filter']['recipient'] );
		if ( '' !== $recipient ) {
			$input['filter']['recipient_hash'] = $this->suppressions->get_hash( $recipient );
		}
		return $this->log->list( $context->scope, ListQuery::from_input( $input ) )->to_output(
			fn( array $entry ): array => array(
				'id'            => $entry['id'],
				'recipient'     => $this->log->read_recipient( $entry ),
				'type'          => $entry['type'],
				'subject'       => $entry['subject'],
				'status'        => $entry['status'],
				'error'         => $entry['error'],
				'created_at'    => $entry['created_at'],
				'sent_at'       => $entry['sent_at'],
				'can_be_resent' => self::can_be_resent( $entry ),
			)
		);
	}

	/**
	 * Whether an email can be sent once more.
	 *
	 * @param array<string, mixed> $entry Entry of the log.
	 */
	public static function can_be_resent( array $entry ): bool {
		return '' !== $entry['content_encrypted'] && ! in_array( $entry['status'], array( EmailStatus::Queued->value, EmailStatus::Sending->value ), true );
	}
}
