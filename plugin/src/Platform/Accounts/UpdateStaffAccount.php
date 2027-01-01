<?php
/**
 * Changes the name or email address of somebody of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress tells the old address when the email address changes.
 */
final class UpdateStaffAccount extends StaffAction {

	/**
	 * What is needed.
	 *
	 * @param StaffAccounts $accounts Rules for accounts.
	 * @param Database      $database Transactions.
	 */
	public function __construct(
		private readonly StaffAccounts $accounts,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.update_staff_account',
			__( 'Change a person', 'pressylo' ),
			__( 'Changes the name or the email address. What is not sent stays as it is.', 'pressylo' ),
			array(
				'user_id'      => InputFields::id(),
				'display_name' => InputFields::text( 190, 1 ),
				'email'        => array( 'format' => 'email' ) + InputFields::text( 100, 3 ),
			),
			array( 'user_id' ),
			needs_step_up: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the address cannot be used, or the account also belongs to another website.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user    = $this->accounts->find( $input['user_id'], $context->actor );
		// Name and address are the same on all websites of a network. Somebody could take over an account of another one.
		if ( is_multisite() && ! user_can( $context->actor->user_id, 'manage_network_users' ) && count( get_blogs_of_user( $user->ID ) ) > 1 ) {
			throw new ActionException( 'account_of_network', esc_html__( 'This person also works on another website of this network. Please ask the administrator of the network.', 'pressylo' ), 403 );
		}
		$changes = array_filter(
			array(
				'display_name' => isset( $input['display_name'] ) ? sanitize_text_field( $input['display_name'] ) : null,
				'user_email'   => $input['email'] ?? null,
			),
			static fn( ?string $value ): bool => null !== $value
		);
		$before  = array(
			'display_name' => $user->display_name,
			'user_email'   => $user->user_email,
		);
		$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
		$result = wp_update_user( array( 'ID' => $user->ID ) + $changes );
		if ( is_wp_error( $result ) ) {
			throw ActionException::invalid_input( array( 'email' => esc_html( $result->get_error_message() ) ) );
		}
		$change = RecordChange::create( 'user', $user->ID, $changes['display_name'] ?? $user->display_name, $before, $changes + $before );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return $this->accounts->describe( $this->accounts->find( $user->ID, $context->actor ) );
	}
}
