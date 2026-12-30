<?php
/**
 * Changes name and language of the own account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use use Pressylo\Platform\Actions\ActionContext;;
use use Pressylo\Platform\Actions\ActionDefinition;;
use use Pressylo\Platform\Actions\ActionEffect;;
use use Pressylo\Platform\Actions\ActionException;;
use use Pressylo\Platform\Actions\InputFields;;
use use Pressylo\Platform\Audit\RecordChange;;
use use Pressylo\Platform\Data\Database;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress keeps both, so they count everywhere.
 */
final class UpdateOwnAccount extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param Database $database Transactions.
	 */
	public function __construct(
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.update_own_account',
			__( 'Change my account', 'pressylo' ),
			__( 'Changes the shown name and the language of the own account.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'display_name' => InputFields::text( 190, 1 ),
				'locale'       => InputFields::text( 20 ),
			),
			array(
				'display_name' => array( 'type' => 'string' ),
				'locale'       => array( 'type' => 'string' ),
			)
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not possible.
	 */
	public function run( array $input, ActionContext $context ): array {
		$user = self::get_user( $context );
		if ( ! in_array( $input['locale'], array( '', 'en_US', ...get_available_languages() ), true ) ) {
			throw ActionException::invalid_input( array( 'locale' => esc_html__( 'This language is not installed.', 'pressylo' ) ) );
		}
		$before = array(
			'display_name' => $user->display_name,
			'locale'       => $user->locale,
		);
		$after  = array(
			'display_name' => sanitize_text_field( $input['display_name'] ),
			'locale'       => $input['locale'],
		);
		$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
		$result = wp_update_user( array( 'ID' => $user->ID ) + $after );
		if ( is_wp_error( $result ) ) {
			throw new ActionException( 'account_not_saved', esc_html( $result->get_error_message() ), 409 );
		}
		$change = RecordChange::create( 'user', $user->ID, $after['display_name'], $before, $after );
		if ( $change->changes ) {
			$context->record_change( $change );
		}
		return $after;
	}
}
