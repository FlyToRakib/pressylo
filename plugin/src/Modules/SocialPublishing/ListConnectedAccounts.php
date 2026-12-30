<?php
/**
 * Action: list accounts in social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\SocialSignIn;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without their keys.
 */
final class ListConnectedAccounts extends Action {

	/**
	 * What is needed.
	 *
	 * @param SocialAccounts $accounts The accounts.
	 * @param SocialNetworks $networks All networks.
	 */
	public function __construct(
		private readonly SocialAccounts $accounts,
		private readonly SocialNetworks $networks,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'social_publishing.list_connected_accounts',
			__( 'Show accounts in social networks', 'pressylo' ),
			__( 'Lists connected accounts and all networks that can be connected.', 'pressylo' ),
			ActionEffect::Read,
			'publish_social',
			InputFields::describe( array() ),
			InputFields::describe(
				array(
					'accounts'       => InputFields::describe_list( SocialAccounts::get_fields() ),
					'return_address' => array( 'type' => 'string' ),
					'networks'       => InputFields::describe_list(
						array(
							'key'         => array( 'type' => 'string' ),
							'label'       => array( 'type' => 'string' ),
							'has_sign_in' => InputFields::flag(),
							'fields'      => InputFields::describe_list(
								array(
									'name'      => array( 'type' => 'string' ),
									'label'     => array( 'type' => 'string' ),
									'help'      => array( 'type' => 'string' ),
									'is_secret' => InputFields::flag(),
								)
							),
						)
					),
				)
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
	public function run( array $input, ActionContext $context ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- They are the same for everybody who posts.
		$networks = array();
		foreach ( $this->networks->get_all() as $key => $network ) {
			$fields = array();
			foreach ( $network->get_fields() as $name => $field ) {
				$fields[] = array( 'name' => $name ) + $field;
			}
			$networks[] = array(
				'key'         => $key,
				'label'       => $network->get_label(),
				'has_sign_in' => $network instanceof SocialSignIn,
				'fields'      => $fields,
			);
		}
		return array(
			'accounts'       => array_map( $this->accounts->describe( ... ), array_values( $this->accounts->get_all() ) ),
			'return_address' => $this->accounts->get_return_address(),
			'networks'       => $networks,
		);
	}
}
