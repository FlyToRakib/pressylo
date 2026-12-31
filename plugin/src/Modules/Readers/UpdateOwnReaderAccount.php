<?php
/**
 * Action: change the own name.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Data\Database;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * It stands beside comments.
 */
final class UpdateOwnReaderAccount extends Action {

	/**
	 * What is needed.
	 *
	 * @param Database $database Transactions.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.update_own_reader_account',
			__( 'Change my name', 'pressylo' ),
			__( 'Changes the name that stands beside own comments.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'name' => InputFields::text( 80, 2 ) ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_interactive_only: true,
			is_about_own_account: true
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
		$user = get_userdata( $context->actor->user_id );
		$name = sanitize_text_field( $input['name'] );
		if ( ! $user || '' === $name ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
		}
		$this->database->after_rollback( static fn() => clean_user_cache( $user->ID ) );
		$result = wp_update_user(
			array(
				'ID'           => $user->ID,
				'display_name' => $name,
				'nickname'     => $name,
			)
		);
		if ( $result instanceof WP_Error ) {
			throw new ActionException( 'account_not_saved', esc_html( $result->get_error_message() ), 409 );
		}
		$context->record_change( RecordChange::create( 'user', $user->ID, __( 'A reader', 'pressylo' ), array( 'display_name' => 'old' ), array( 'display_name' => $name === $user->display_name ? 'old' : 'new' ) ) );
		return array( 'is_done' => true );
	}
}
