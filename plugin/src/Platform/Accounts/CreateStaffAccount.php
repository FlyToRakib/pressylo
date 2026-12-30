<?php
/**
 * Makes an account for somebody of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Access\RoleAssignmentRepository;;
use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Data\Database;;
use use Pressylo\Platform\Jobs\JobRunner;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The password is random and nobody sees it. The person chooses an own one
 * with the link in the invitation.
 */
final class CreateStaffAccount extends StaffAction {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts            $accounts    Rules for accounts.
	 * @param RoleAssignmentRepository $assignments Who has which role.
	 * @param Database                 $database    Transactions.
	 * @param JobRunner                $jobs        Sends the invitation.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly RoleAssignmentRepository $assignments,
		private readonly Database $database,
		private readonly JobRunner $jobs,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.create_staff_account',
			__( 'Add a person', 'pressylo' ),
			__( 'Makes an account with one or more roles, and invites the person by email.', 'pressylo' ),
			array(
				'display_name'    => InputFields::text( 190, 1 ),
				'email'           => array( 'format' => 'email' ) + InputFields::text( 100, 3 ),
				'username'        => InputFields::text( 60 ),
				'roles'           => array( 'minItems' => 1 ) + StaffAccounts::describe_roles_input(),
				'with_invitation' => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
			array( 'display_name', 'email', 'roles' ),
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When name or address cannot be used.
	 */
	public function run( array $input, ActionContext $context ): array {
		$roles = $this->accounts->read_roles( $input['roles'], $context->actor );
		if ( email_exists( $input['email'] ) ) {
			throw ActionException::invalid_input( array( 'email' => esc_html__( 'There is an account with this address already.', 'pressylo' ) ) );
		}
		$username = self::choose_username( $input['username'], $input['email'] );
		$user_id  = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_pass'    => wp_generate_password( 32, true, true ),
				'user_email'   => $input['email'],
				'display_name' => sanitize_text_field( $input['display_name'] ),
				'role'         => '',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			throw new ActionException( 'account_not_created', esc_html( $user_id->get_error_message() ), 409 );
		}
		$user = get_userdata( $user_id ) ?: throw ActionException::not_found(); // phpcs:ignore Universal.Operators.DisallowShortTernary.Found -- Short and clear.
		$this->database->after_rollback( static fn() => clean_user_cache( $user ) );
		$this->assignments->save( $user, $roles );
		if ( $input['with_invitation'] ) {
			$this->jobs->add(
				SendAccountEmailJob::KEY,
				array(
					'kind'    => SendAccountEmailJob::INVITATION,
					'user_id' => $user_id,
				),
				$context->actor->user_id,
				JobRunner::PRIORITY_URGENT
			);
		}
		$context->record_change(
			RecordChange::create(
				'user',
				$user_id,
				$user->display_name,
				array(),
				array(
					'username' => $username,
					'roles'    => StaffAccounts::describe_roles( $roles ),
				)
			)
		);
		return $this->accounts->describe( $user );
	}

	/**
	 * A free username: the chosen one, or the beginning of the email address.
	 *
	 * @param string $wanted What was typed, or empty.
	 * @param string $email  Email address.
	 * @throws ActionException When the chosen one cannot be used.
	 */
	private static function choose_username( string $wanted, string $email ): string {
		if ( '' !== $wanted ) {
			if ( sanitize_user( $wanted, true ) !== $wanted || username_exists( $wanted ) ) {
				throw ActionException::invalid_input( array( 'username' => esc_html__( 'This username is taken, or has signs that are not allowed.', 'pressylo' ) ) );
			}
			return $wanted;
		}
		$beginning = mb_substr( sanitize_user( explode( '@', $email )[0], true ), 0, 50 );
		$beginning = '' === $beginning ? 'person' : $beginning;
		$username  = $beginning;
		for ( $number = 2; username_exists( $username ); $number++ ) {
			$username = $beginning . $number;
		}
		return $username;
	}
}
