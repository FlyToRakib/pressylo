<?php
/**
 * A new password with the link of an email.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\AuditLog;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Auth\PasswordRules;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Events\Events;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps and checks the key of the link. It works once and for one day.
 */
final class NewPassword {

	/**
	 * What is needed.
	 *
	 * @param PasswordRules         $rules     Good enough passwords.
	 * @param UserSessionRepository $sessions  Ends all sessions.
	 * @param AuditLog              $audit_log Remembers it.
	 * @param Database              $database  Transactions.
	 */
	public function __construct(
		private readonly PasswordRules $rules,
		private readonly UserSessionRepository $sessions,
		private readonly AuditLog $audit_log,
		private readonly Database $database,
	) {
	}

	/**
	 * Saves the password.
	 *
	 * @param string $token    From the link: id of the account, dot, key.
	 * @param string $password New password.
	 * @param Actor  $visitor  Address of the visitor.
	 * @throws ActionException When the link is too old or the password is weak.
	 */
	public function save( #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password, Actor $visitor ): void {
		$parts = explode( '.', $token, 2 );
		$user  = get_userdata( (int) $parts[0] );
		$check = $user ? check_password_reset_key( $parts[1] ?? '', $user->user_login ) : null;
		if ( ! $check instanceof WP_User || AccountStatus::Active !== AccountStatus::get( $check->ID ) ) {
			throw new ActionException( 'link_expired', esc_html__( 'This link does not work any more. Please ask for a new one.', 'pressylo' ), 410 );
		}
		$this->rules->check( $password, $check );
		reset_password( $check, $password );
		// Whoever knew the old password is outside now.
		$this->sessions->end_all_with_programs( $check->ID );
		$this->database->run_transaction( fn() => $this->audit_log->add_entries( $visitor, AuditGroup::Security, 'accounts.reset_password', array( RecordChange::viewed( 'user', $check->ID, $check->display_name ) ) ) );
		Events::send(
			'account_security_changed',
			array(
				'user_id' => $check->ID,
				'change'  => 'password_changed',
			),
			$visitor
		);
	}
}
