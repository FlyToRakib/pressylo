<?php
/**
 * Action: get messages by email, too.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * For all messages that readers get.
 */
final class UpdateOwnMessageChoice extends Action {

	/**
	 * What is needed.
	 *
	 * @param ReaderMessages $messages What readers are told.
	 */
	public function __construct( private readonly ReaderMessages $messages ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.update_own_message_choice',
			__( 'Choose how I get messages', 'pressylo' ),
			__( 'Messages for readers come by email, too, or only on the page of the reader.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe( array( 'has_email' => array( 'type' => 'boolean' ) ) ),
			InputFields::describe( array( 'is_done' => InputFields::flag() ) ),
			AuditGroup::Security,
			is_audited: false,
			calls_per_minute: 20,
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
	 */
	public function run( array $input, ActionContext $context ): array {
		$this->messages->choose_email( $context->actor->user_id, $input['has_email'] );
		return array( 'is_done' => true );
	}
}
