<?php
/**
 * Adds a passkey.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Auth\PasskeyChallenge;;
use use Pressylo\Platform\Auth\UserSession;;
use use Pressylo\Platform\Auth\UserSessionRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It replaces password and second step.
 */
final class AddPasskey extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param PasskeyChallenge      $challenge Asks and checks.
	 * @param UserSessionRepository $sessions  Signed-in browsers.
	 */
	public function __construct(
		private readonly PasskeyChallenge $challenge,
		private readonly UserSessionRepository $sessions,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.add_passkey',
			__( 'Add a passkey', 'pressylo' ),
			__( 'Stores the public part of a passkey that the device has made.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'name'               => InputFields::text( 100, 1 ),
				'client_data_json'   => InputFields::text( 20000, 1 ),
				'attestation_object' => InputFields::text( 90000, 1 ),
			),
			array(
				'id' => array( 'type' => 'integer' ),
			),
			needs_step_up: true,
			works_without_second_step: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		$name = sanitize_text_field( $input['name'] );
		$id   = $this->challenge->register( $user->ID, $input, $name );
		// The device has just checked the person.
		$this->sessions->update( $user->ID, UserSession::find_current()->id ?? '', array( 'second_step_site_id' => get_current_blog_id() ) );
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array(), array( 'passkey' => $name ) ) );
		$context->raise_event(
			'account_security_changed',
			array(
				'user_id' => $user->ID,
				'change'  => 'passkey_added',
			)
		);
		return array( 'id' => $id );
	}
}
