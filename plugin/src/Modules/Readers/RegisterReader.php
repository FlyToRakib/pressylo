<?php
/**
 * Action: make an account for a visitor.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Readers;

use Pressylo\Platform\Access\DefaultRoles;
use Pressylo\Platform\Actions\Action;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Audit\AuditGroup;
use Pressylo\Platform\Audit\RecordChange;
use Pressylo\Platform\Forms\PublicForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Never tells whether an address has an account.
 */
final class RegisterReader extends Action {

	private const MOST_AN_HOUR = 10;

	/**
	 * What is needed.
	 *
	 * @param Readers     $readers Their rules.
	 * @param PublicForms $forms   Refuses programs.
	 */
	public function __construct(
		private readonly Readers $readers,
		private readonly PublicForms $forms,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return new ActionDefinition(
			'readers.register_reader',
			__( 'Make a reader account', 'pressylo' ),
			__( 'Makes a free account for a visitor of the website and sends a link to choose a password.', 'pressylo' ),
			ActionEffect::Write,
			'',
			InputFields::describe(
				array(
					'name'  => InputFields::text( 80, 2 ),
					'email' => array(
						'type'      => 'string',
						'format'    => 'email',
						'maxLength' => 100,
					),
				) + PublicForms::get_fields(),
				array( 'name', 'email', 'form_token' )
			),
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
	 * @throws ActionException When it is refused.
	 */
	public function run( array $input, ActionContext $context ): array {
		if ( ! Readers::is_open() || $context->actor->user_id > 0 ) {
			throw ActionException::not_found();
		}
		$this->forms->check( 'register', $input, $context->actor, self::MOST_AN_HOUR );
		$name = sanitize_text_field( $input['name'] );
		if ( '' === $name ) {
			throw ActionException::invalid_input( array( 'name' => esc_html__( 'Please enter a name.', 'pressylo' ) ) );
		}
		$user_id = $this->readers->register( $input['email'], $name, $context->actor );
		if ( $user_id ) {
			$context->record_change( RecordChange::create( 'user', $user_id, __( 'A reader', 'pressylo' ), array(), array( 'role' => DefaultRoles::READER ) ) );
		}
		return array( 'is_done' => true );
	}
}
