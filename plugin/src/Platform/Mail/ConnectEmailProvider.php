<?php
/**
 * Action: connect an email service.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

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
 * The service checks the keys first. They are kept encrypted and never shown again.
 */
final class ConnectEmailProvider extends Action {

	/**
	 * What is needed.
	 *
	 * @param EmailAccounts  $accounts  The accounts.
	 * @param EmailProviders $providers All services.
	 */
	public function __construct(
		private readonly EmailAccounts $accounts,
		private readonly EmailProviders $providers,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'platform.connect_email_provider',
			__( 'Connect an email service', 'pressylo' ),
			__( 'Connects a service that sends emails, or gives it new keys. For some the person signs in there first.', 'pressylo' ),
			ActionEffect::Write,
			'manage_settings',
			InputFields::describe(
				array(
					'provider' => InputFields::text( 40, 1 ),
					'keys'     => array(
						'type'     => 'array',
						'maxItems' => 10,
						'items'    => InputFields::describe(
							array(
								'name'  => InputFields::text( 50, 1 ),
								'value' => InputFields::text( 2000 ),
							)
						),
					),
				)
			),
			InputFields::describe( array( 'sign_in_url' => array( 'type' => 'string' ) ) ),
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
	 * @throws ActionException When the service does not accept the keys.
	 */
	public function run( array $input, ActionContext $context ): array {
		$provider = $this->providers->get( $input['provider'] );
		$given    = array_map( trim( ... ), array_column( $input['keys'], 'value', 'name' ) );
		$keys     = array();
		$missing  = array();
		foreach ( $provider->get_fields() as $name => $field ) {
			$keys[ $name ] = $given[ $name ] ?? '';
			if ( '' === $keys[ $name ] && ! ( $field['is_optional'] ?? false ) ) {
				$missing[ $name ] = esc_html__( 'Please fill this in.', 'pressylo' );
			}
		}
		if ( $missing ) {
			throw ActionException::invalid_input( $missing ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped above.
		}
		try {
			$url = $this->accounts->connect( $provider, $keys, $context->actor->user_id );
		} catch ( MailFailure $error ) {
			throw ActionException::invalid_input( array( 'keys' => esc_html( wp_specialchars_decode( $error->getMessage(), ENT_QUOTES ) ) ) );
		}
		if ( '' === $url ) {
			$context->record_change( RecordChange::create( 'connected_account', 0, $provider->get_label(), array( 'is_connected' => false ), array( 'is_connected' => true ) ) );
		}
		return array( 'sign_in_url' => $url );
	}
}
