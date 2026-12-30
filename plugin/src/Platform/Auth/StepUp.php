<?php
/**
 * A second look at the person.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Auth;

use use Pressylo\Platform\Actions\ActionException;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Before dangerous things, the person proves once more who they are.
 */
final class StepUp {

	/**
	 * What is needed.
	 *
	 * @param TwoFactorCheck        $second_step Codes and counting.
	 * @param UserSessionRepository $sessions    Remembers it in the session.
	 */
	public function __construct(
		private readonly TwoFactorCheck $second_step,
		private readonly UserSessionRepository $sessions,
	) {
	}

	/**
	 * Checks password or code. It counts for ten minutes.
	 *
	 * @param int    $user_id WordPress user.
	 * @param string $method  "password" or "authenticator_app".
	 * @param string $proof   The password, or the code.
	 * @throws ActionException When it is wrong.
	 */
	public function confirm( int $user_id, string $method, string $proof ): void {
		$user    = get_userdata( $user_id );
		$session = UserSession::find_current();
		if ( ! $user || ! $session ) {
			throw ActionException::permission_denied();
		}
		if ( TwoFactorMethodType::AuthenticatorApp->value === $method ) {
			$this->second_step->check( $user, TwoFactorMethodType::AuthenticatorApp, $proof );
		} else {
			$this->second_step->count_try( $user_id );
			if ( ! wp_check_password( $proof, $user->user_pass, $user_id ) ) {
				throw new ActionException( 'wrong_password', esc_html__( 'The password is not right.', 'pressylo' ), 400 );
			}
			$this->second_step->forget_tries( $user_id );
		}
		$this->sessions->update( $user_id, $session->id, array( 'confirmed_at' => time() ) );
	}
}
