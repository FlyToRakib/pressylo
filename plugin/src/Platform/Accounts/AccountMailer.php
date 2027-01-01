<?php
/**
 * Emails about an account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Extension\EmailText;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Brand\Brand;
use Pressylo\Platform\Mail\EmailMessage;
use Pressylo\Platform\Mail\EmailTexts;
use Pressylo\Platform\Mail\Mailer;
use Pressylo\Platform\Newsroom\NewsroomAddress;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Codes and secret links. They are sent at once and never kept in the log.
 */
final class AccountMailer {

	/**
	 * What is needed.
	 *
	 * @param Mailer          $mailer  Sends emails.
	 * @param NewsroomAddress $address Address of the page for a new password.
	 * @param Brand           $brand   Name of the publication.
	 * @param EmailTexts      $texts   Words that the newspaper can change.
	 */
	public function __construct(
		private readonly Mailer $mailer,
		private readonly NewsroomAddress $address,
		private readonly Brand $brand,
		private readonly EmailTexts $texts,
	) {
	}

	/**
	 * Sends the code of the second step.
	 *
	 * @param WP_User $user Who.
	 * @param string  $code Six digits.
	 * @return bool Whether the email has left.
	 */
	public function send_code( WP_User $user, string $code ): bool {
		return $this->send(
			$user,
			'sign_in_code',
			fn(): array => $this->write( 'sign_in_code', $user, $code )
		);
	}

	/**
	 * Sends the link with which somebody new chooses a password.
	 *
	 * @param WP_User $user Who.
	 * @return bool Whether the email has left.
	 */
	public function send_invitation( WP_User $user ): bool {
		$url = $this->create_password_link( $user );
		return '' !== $url && $this->send(
			$user,
			'account_invitation',
			fn(): array => $this->write( 'account_invitation', $user, $url )
		);
	}

	/**
	 * Sends the link with which a reader confirms the address.
	 *
	 * @param WP_User $user Who.
	 * @return bool Whether the email has left.
	 */
	public function send_registration( WP_User $user ): bool {
		$url = $this->create_password_link( $user );
		return '' !== $url && $this->send(
			$user,
			'reader_registration',
			fn(): array => $this->write( 'reader_registration', $user, $url )
		);
	}

	/**
	 * Sends the link for a new password.
	 *
	 * @param WP_User $user Who.
	 * @return bool Whether the email has left.
	 */
	public function send_password_reset( WP_User $user ): bool {
		$url = $this->create_password_link( $user );
		return '' !== $url && $this->send(
			$user,
			'password_reset',
			fn(): array => $this->write( 'password_reset', $user, $url )
		);
	}

	/**
	 * Every kind with an example, for a look before one is sent.
	 *
	 * @param WP_User $user Who looks.
	 * @return array<string, array{label: string, message: EmailMessage}> By kind.
	 */
	public function get_samples( WP_User $user ): array {
		$samples = array();
		foreach ( array(
			'sign_in_code'        => __( 'Code for signing in', 'pressylo' ),
			'account_invitation'  => __( 'Invitation to the team', 'pressylo' ),
			'reader_registration' => __( 'New reader', 'pressylo' ),
			'password_reset'      => __( 'Forgotten password', 'pressylo' ),
		) as $type => $label ) {
			$samples[ $type ] = array(
				'label'   => $label,
				'message' => new EmailMessage( '', $type, determine_locale(), ...$this->write( $type, $user, 'sign_in_code' === $type ? '123456' : $this->address->get_url( 'login' ) ) ),
			);
		}
		return $samples;
	}

	/**
	 * The words of one kind.
	 *
	 * @param string  $type   Kind of email.
	 * @param WP_User $user   Who gets it.
	 * @param string  $detail The code or the link.
	 * @return array{subject: string, lines: list<string>, log_subject?: string, button_label?: string, button_url?: string}
	 */
	private function write( string $type, WP_User $user, string $detail ): array {
		return match ( $type ) {
			'sign_in_code' => array(
				/* translators: 1: code, 2: name of the publication. */
				'subject'     => sprintf( __( '%1$s is your code for %2$s', 'pressylo' ), $detail, $this->brand->get_name() ),
				'log_subject' => __( 'Code for signing in', 'pressylo' ),
				'lines'       => array(
					/* translators: %s: code. */
					sprintf( __( 'Your code for signing in: %s', 'pressylo' ), $detail ),
					__( 'It works for ten minutes. Never give it to anybody. If you did not try to sign in, change your password.', 'pressylo' ),
				),
			),
			default => $this->texts->write( $type, determine_locale(), array( 'username' => $user->user_login ) ) + array(
				'button_label' => 'password_reset' === $type ? __( 'Choose a new password', 'pressylo' ) : __( 'Choose a password', 'pressylo' ),
				'button_url'   => $detail,
			),
		};
	}

	/**
	 * Words that the newspaper can change. Those of the code for signing in stay
	 * as they are, so nobody can make them unsafe.
	 *
	 * @return list<EmailText>
	 */
	public static function get_texts(): array {
		$username = array( 'username' => __( 'Username', 'pressylo' ) );
		return array(
			new EmailText(
				'account_invitation',
				__( 'Invitation to the team', 'pressylo' ),
				'accounts',
				static fn(): array => array(
					'title' => __( 'Your account at {publication_name}', 'pressylo' ),
					'text'  => __( 'You have an account at {publication_name} now. Your username is {username}.', 'pressylo' ) . "\n\n" . __( 'Please choose a password. The link works for one day. Afterwards, ask for a new invitation, or use "Forgot your password?" on the sign-in page.', 'pressylo' ),
				),
				$username,
				__( 'Choose a password', 'pressylo' )
			),
			new EmailText(
				'reader_registration',
				__( 'New reader', 'pressylo' ),
				'accounts',
				static fn(): array => array(
					'title' => __( 'Your account at {publication_name}', 'pressylo' ),
					'text'  => __( 'One step is missing: please choose a password. This also confirms your email address. Afterwards, sign in with your email address.', 'pressylo' ) . "\n\n" . __( 'The link works for one day. If you did not ask for an account, do nothing. It is deleted after seven days.', 'pressylo' ),
				),
				array(),
				__( 'Choose a password', 'pressylo' )
			),
			new EmailText(
				'password_reset',
				__( 'Forgotten password', 'pressylo' ),
				'accounts',
				static fn(): array => array(
					'title' => __( 'New password for {publication_name}', 'pressylo' ),
					'text'  => __( 'Somebody asked for a new password for your account {username}.', 'pressylo' ) . "\n\n" . __( 'The link works for one day. If it was not you, do nothing: your password stays as it is.', 'pressylo' ),
				),
				$username,
				__( 'Choose a new password', 'pressylo' )
			),
		);
	}

	/**
	 * Sends one email in the language of the person.
	 *
	 * @param WP_User                                                                                                                   $user  Who.
	 * @param string                                                                                                                    $type  Kind of email.
	 * @param callable(): array{subject: string, lines: list<string>, log_subject?: string, button_label?: string, button_url?: string} $write Finds the words.
	 */
	private function send( WP_User $user, string $type, callable $write ): bool {
		if ( '' === $user->user_email ) {
			return false;
		}
		$has_locale = switch_to_user_locale( $user->ID );
		try {
			$this->mailer->send_now( new EmailMessage( $user->user_email, $type, determine_locale(), ...$write(), is_requested: true, user_id: $user->ID ) );
			return true;
		} catch ( ActionException ) {
			return false;
		} finally {
			if ( $has_locale ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * Address where the person chooses a password. WordPress makes and checks
	 * its key. The secret stands behind "#", which browsers never send to a
	 * server, so it is in no log.
	 *
	 * @param WP_User $user Who.
	 * @return string Empty when WordPress or another plugin refuses.
	 */
	private function create_password_link( WP_User $user ): string {
		$key = get_password_reset_key( $user );
		return is_wp_error( $key ) ? '' : $this->address->get_url( 'login/new-password', "{$user->ID}.{$key}" );
	}
}
