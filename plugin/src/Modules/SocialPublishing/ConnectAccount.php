<?php
/**
 * Action: connect an account in a social network.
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
 * The network checks the keys first. They are kept encrypted and never shown again.
 */
final class ConnectAccount extends Action {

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
			'social_publishing.connect_account',
			__( 'Connect an account', 'pressylo' ),
			__( 'Connects a page, profile or channel, or gives it new keys. For some networks the person signs in there first.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'network'    => InputFields::text( 50, 1 ),
					'account_id' => InputFields::id( 0 ),
					'keys'       => array(
						'type'     => 'array',
						'maxItems' => 10,
						'items'    => InputFields::describe(
							array(
								'name'  => InputFields::text( 50, 1 ),
								'value' => InputFields::text( 2000, 1 ),
							)
						),
					),
				),
				array( 'network', 'keys' )
			),
			InputFields::describe(
				array(
					'sign_in_url' => array( 'type' => 'string' ),
					'name'        => array( 'type' => 'string' ),
				)
			),
			AuditGroup::Security,
			needs_step_up: true,
			is_interactive_only: true,
			calls_per_minute: 10,
			saves_itself: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Checked input.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 * @throws ActionException When the network does not accept the keys.
	 */
	public function run( array $input, ActionContext $context ): array {
		$network = $this->networks->find( $input['network'] ) ?? throw ActionException::not_found();
		$given   = array_map( trim( ... ), array_column( $input['keys'], 'value', 'name' ) );
		$keys    = array_intersect_key( $given, $network->get_fields() );
		$missing = array_diff_key( $network->get_fields(), array_filter( $keys, static fn( string $value ): bool => '' !== $value ) );
		if ( $missing ) {
			throw ActionException::invalid_input( array_fill_keys( array_keys( $missing ), esc_html__( 'Please fill this in.', 'pressylo' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Names of fields.
		}
		try {
			$result = $this->accounts->connect( $network, $keys, $input['account_id'], $context->actor->user_id );
		} catch ( SocialException $error ) {
			throw ActionException::invalid_input( array( 'keys' => esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) ) );
		}
		$name = $result['account']['name'] ?? '';
		if ( $result['account'] ) {
			$context->record_change( RecordChange::create( 'connected_account', $result['account']['id'], $network->get_label() . ', ' . $name, array( 'is_connected' => false ), array( 'is_connected' => true ) ) );
		}
		return array(
			'sign_in_url' => $result['sign_in_url'],
			'name'        => $name,
		);
	}
}
