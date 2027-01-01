<?php
/**
 * Action: list email services.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keys are never shown.
 */
final class ListEmailProviders extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailAccounts $accounts The accounts.
	 * @param EmailSettings $settings The mail server.
	 */
	public function __construct(
		private readonly EmailAccounts $accounts,
		private readonly EmailSettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.list_email_providers',
			__( 'List email services', 'pressylo' ),
			__( 'Lists the services that can send emails, which are connected, and what each one is for.', 'pressylo' ),
			ActionEffect::Read,
			'manage_settings',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'providers'         => InputFields::describe_list( EmailAccounts::get_fields() ),
					'main'              => array( 'type' => 'string' ),
					'reserve'           => array( 'type' => 'string' ),
					'newsletter'        => array( 'type' => 'string' ),
					'return_url'        => array( 'type' => 'string' ),
					'needs_server_test' => InputFields::flag(),
				)
			),
			is_interactive_only: true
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
		return array(
			'providers'         => $this->accounts->describe_all(),
			'main'              => $this->accounts->get_way( EmailAccounts::MAIN ),
			'reserve'           => $this->accounts->get_way( EmailAccounts::RESERVE ),
			'newsletter'        => $this->accounts->get_way( EmailAccounts::NEWSLETTER ),
			'return_url'        => $this->accounts->get_return_address(),
			'needs_server_test' => $this->settings->needs_server_test(),
		);
	}
}
