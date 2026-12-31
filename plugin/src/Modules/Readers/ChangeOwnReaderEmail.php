<?php
/**
 * Action: change the own email address.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Extension\EmailText;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Auth\AccessTokenRepository;
use Pressylo\Platform\Auth\StepUp;
use Pressylo\Platform\Auth\TokenPurpose;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\EmailTexts;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Theme\PublicPages;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The new address gets a link. Until it is opened, the old one stays.
 */
final class ChangeOwnReaderEmail extends Action {

	/**
	 * What is needed.
	 *
	 * @param StepUp                $step_up Asks for the password.
	 * @param AccessTokenRepository $tokens  Links.
	 * @param Mailer                $mailer  Sends the link.
	 * @param PublicPages           $pages   Where the link leads.
	 * @param EmailTexts            $texts   Words that the newspaper can change.
	 */
	public function __construct(
		private readonly StepUp $step_up,
		private readonly AccessTokenRepository $tokens,
		private readonly Mailer $mailer,
		private readonly PublicPages $pages,
		private readonly EmailTexts $texts,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.change_own_email',
			__( 'Change my email address', 'pressylo' ),
			__( 'Sends a link to the new address. It is saved when the link is opened.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'email'    => array(
						'type'      => 'string',
						'format'    => 'email',
						'maxLength' => 100,
					),
					'password' => InputFields::text( 4096, 1 ),
				)
			),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			calls_per_minute: 5,
			saves_itself: true,
			is_interactive_only: true,
			is_about_own_account: true
		);
	}

	/**
	 * Words that the newspaper can change.
	 */
	public static function get_text(): EmailText {
		return new EmailText(
			'email_change',
			__( 'New email address of a reader', 'pressylo' ),
			'readers',
			static fn(): array => array(
				'title' => __( 'Your new email address at {publication_name}', 'pressylo' ),
				'text'  => __( 'Please confirm that this is your address. The link works for one day. If you do not know why you get this, do nothing.', 'pressylo' ),
			),
			array(),
			__( 'Confirm the address', 'pressylo' )
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the password is wrong, or there were too many tries.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = get_userdata( $context->actor->user_id );
		if ( ! $user ) {
			throw ActionException::permission_denied();
		}
		try {
			$this->step_up->confirm( $user->ID, 'password', $input['password'] );
		} catch ( ActionException $error ) {
			if ( 'wrong_password' === $error->error_code ) {
				throw ActionException::invalid_input( array( 'password' => esc_html( $error->getMessage() ) ) );
			}
			throw $error;
		}
		$context->record_change( RecordChange::viewed( 'user', $user->ID, __( 'A reader', 'pressylo' ) ) );
		if ( email_exists( $input['email'] ) ) {
			// Nobody finds out who has an account.
			return array( 'is_done' => true );
		}
		$this->tokens->delete( TokenPurpose::EmailChange, 'user', $user->ID );
		$token = $this->tokens->create( TokenPurpose::EmailChange, 'user', $user->ID, array( 'email' => $input['email'] ), $user->ID );
		$words = $this->texts->write( 'email_change', determine_locale() );
		$this->mailer->queue(
			new EmailMessage(
				$input['email'],
				'email_change',
				determine_locale(),
				$words['subject'],
				$words['lines'],
				__( 'Confirm the address', 'pressylo' ),
				$this->pages->get_url( 'account', 'email' ) . "#token={$token}",
				is_requested: true,
				user_id: $user->ID
			)
		);
		return array( 'is_done' => true );
	}
}
