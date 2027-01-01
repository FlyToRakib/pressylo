<?php
/**
 * Action: confirm a new email address.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Auth\AccessTokenRepository;
use Pressylo\Platform\Auth\TokenPurpose;
use Pressylo\Platform\Data\Database;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works with the link from the email, also in another browser.
 */
final class ConfirmReaderEmail extends Action {

	/**
	 * What is needed.
	 *
	 * @param AccessTokenRepository $tokens   Links.
	 * @param Database              $database Transactions.
	 */
	public function __construct(
		private readonly AccessTokenRepository $tokens,
		private readonly Database $database,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.confirm_email',
			__( 'Confirm an email address', 'pressylo' ),
			__( 'Saves the new email address with the link that was sent to it.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'token' => InputFields::text( 100, 1 ) ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_public: true,
			calls_per_minute: 10
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the link is too old.
	 */
	public function run( array $input, ActionContext $context ): array {
		$found = $this->tokens->take( TokenPurpose::EmailChange, $input['token'] );
		$user  = $found ? get_userdata( $found['subject_id'] ) : false;
		$email = (string) ( $found['details']['email'] ?? '' );
		if ( ! $user || '' === $email || AccountStatus::Suspended === AccountStatus::get( $user->ID ) || email_exists( $email ) ) {
			throw new ActionException( 'link_expired', esc_html__( 'This link does not work any more. Please ask for a new one.', 'pressylo' ), 410 );
		}
		$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
		// WordPress tells the old address about it.
		$result = wp_update_user(
			array(
				'ID'         => $user->ID,
				'user_email' => $email,
			)
		);
		if ( $result instanceof WP_Error ) {
			throw new ActionException( 'account_not_saved', esc_html( $result->get_error_message() ), 409 );
		}
		$context->record_change( RecordChange::create( 'user', $user->ID, __( 'A reader', 'pressylo' ), array( 'email' => 'old' ), array( 'email' => 'new' ) ) );
		return array( 'is_done' => true );
	}
}
