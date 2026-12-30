<?php
/**
 * Gives a passkey another name.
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
use use Pressylo\Platform\Auth\PasskeyRepository;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * So people know which device it is.
 */
final class RenamePasskey extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param PasskeyRepository $passkeys Passkeys of all users.
	 */
	public function __construct(
		private readonly PasskeyRepository $passkeys,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.rename_passkey',
			__( 'Rename a passkey', 'pressylo' ),
			__( 'Changes the name of an own passkey.', 'pressylo' ),
			ActionEffect::Write,
			array(
				'id'   => InputFields::id(),
				'name' => InputFields::text( 100, 1 ),
			),
			array(
				'id' => array( 'type' => 'integer' ),
			)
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
		$this->passkeys->rename( $user->ID, $input['id'], $name );
		$context->record_change( RecordChange::create( 'user', $user->ID, $user->display_name, array(), array( 'passkey' => $name ) ) );
		return array( 'id' => $input['id'] );
	}
}
