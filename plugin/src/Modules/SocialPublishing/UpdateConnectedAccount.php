<?php
/**
 * Action: change how an account posts.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is not sent stays as it is.
 */
final class UpdateConnectedAccount extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialAccounts $accounts The accounts.
	 */
	public function __construct( private readonly SocialAccounts $accounts ) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.update_connected_account',
			__( 'Change an account', 'pressylo' ),
			__( 'Sets whether new articles are posted by themselves, from which sections, and with which text and picture.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'account_id' => InputFields::id(),
					'options'    => InputFields::describe( InputFields::make_optional( SocialAccounts::get_option_fields() ), array() ),
				)
			),
			InputFields::describe( SocialAccounts::get_fields() ),
			AuditGroup::Administration,
			is_interactive_only: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When it is not connected.
	 */
	public function run( array $input, ActionContext $context ): array {
		$account = $this->accounts->find( $input['account_id'] );
		$options = $input['options'];
		if ( isset( $options['text'] ) ) {
			$options['text'] = sanitize_textarea_field( $options['text'] );
		}
		$new = $this->accounts->change_options( $account, $options );
		$context->record_change( RecordChange::create( 'connected_account', $account['id'], $account['name'], $this->accounts->get_options( $account ), $this->accounts->get_options( $new ) ) );
		return $this->accounts->describe( $new );
	}
}
