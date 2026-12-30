<?php
/**
 * Action: send a message to the newspaper.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Forms;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Brand\Publication;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\Mailer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It goes out as an email at once. When that fails, the visitor sees the address.
 */
final class SendContactMessage extends Action {

	private const MOST_AN_HOUR = 5;

	/**
	 * What is needed.
	 *
	 * @param Publication $publication Who gets it.
	 * @param PublicForms $forms   Refuses programs.
	 * @param Mailer      $mailer  Sends.
	 */
	public function __construct(
		private readonly Publication $publication,
		private readonly PublicForms $forms,
		private readonly Mailer $mailer,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.send_contact_message',
			__( 'Send a message to the newspaper', 'pressylo' ),
			__( 'A visitor writes to the newspaper with the contact form.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'subject' => InputFields::choice( ContactForm::SUBJECTS ),
					'name'    => InputFields::text( 100, 1 ),
					'email'   => InputFields::text( 190, 1 ),
					'text'    => InputFields::text( 5000, 1 ),
				) + PublicForms::get_fields(),
				array( 'subject', 'name', 'email', 'text', 'form_token' )
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Administration,
			is_audited: false,
			is_public: true,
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
	 * @throws ActionException When it cannot be sent.
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->forms->check( ContactForm::FORM, $input, $context->actor, self::MOST_AN_HOUR );
		$email = sanitize_email( $input['email'] );
		if ( ! is_email( $email ) ) {
			throw ActionException::invalid_input( array( 'email' => esc_html__( 'Please enter a correct email address.', 'pressylo' ) ) );
		}
		$address = $this->publication->get_contact_address( $input['subject'] );
		try {
			$this->mailer->send_now(
				new EmailMessage(
					$address,
					'contact_message',
					get_locale(),
					ContactForm::get_labels()[ $input['subject'] ] . ': ' . sanitize_text_field( $input['name'] ),
					preg_split( '/\R+/u', sanitize_textarea_field( $input['text'] ), -1, PREG_SPLIT_NO_EMPTY ) ?: array(), // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Only false is replaced.
					facts: array(
						__( 'Name', 'pressylo' )  => sanitize_text_field( $input['name'] ),
						__( 'Email', 'pressylo' ) => $email,
					),
					is_requested: true,
					log_subject: __( 'Message of the contact form', 'pressylo' ),
					reply_address: $email
				)
			);
		} catch ( ActionException ) {
			/* translators: %s: email address. */
			throw new ActionException( 'email_not_sent', esc_html( sprintf( __( 'Your message could not be sent. Please write to %s.', 'pressylo' ), $address ) ), 503 );
		}
		return array( 'is_done' => true );
	}
}
