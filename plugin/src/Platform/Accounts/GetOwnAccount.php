<?php
/**
 * Shows the own account.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Accounts;

use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Actions\ActionContext;
use Pressylo\Platform\Actions\ActionDefinition;
use Pressylo\Platform\Actions\ActionEffect;
use Pressylo\Platform\Actions\InputFields;
use Pressylo\Platform\Auth\PasskeyRepository;
use Pressylo\Platform\Auth\SecuritySettings;
use Pressylo\Platform\Auth\TwoFactorCheck;
use Pressylo\Platform\Auth\TwoFactorMethodRepository;
use Pressylo\Platform\Auth\TwoFactorMethodType;
use Pressylo\Platform\Auth\UserSession;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Everything the page "My account" and the sign-in check of the app need.
 */
final class GetOwnAccount extends OwnAccountAction {

	/**
	 * What is needed.
	 *
	 * @param Policy                    $policy      What the person may do.
	 * @param TwoFactorMethodRepository $methods     Second steps of all users.
	 * @param PasskeyRepository         $passkeys    Passkeys of all users.
	 * @param TwoFactorCheck            $second_step Codes and counting.
	 * @param SecuritySettings          $settings    Who needs a second step.
	 */
	public function __construct(
		private readonly Policy $policy,
		private readonly TwoFactorMethodRepository $methods,
		private readonly PasskeyRepository $passkeys,
		private readonly TwoFactorCheck $second_step,
		private readonly SecuritySettings $settings,
	) {
	}

	/**
	 * Describes the action.
	 */
	protected function define(): ActionDefinition {
		return self::describe(
			'accounts.get_own_account',
			__( 'Show my account', 'pressylo' ),
			__( 'Shows name, roles, permissions and second steps of the own account.', 'pressylo' ),
			ActionEffect::Read,
			array(),
			array(
				'id'                      => array( 'type' => 'integer' ),
				'username'                => array( 'type' => 'string' ),
				'display_name'            => array( 'type' => 'string' ),
				'email'                   => array( 'type' => 'string' ),
				'locale'                  => array( 'type' => 'string' ),
				'is_administrator'        => array( 'type' => 'boolean' ),
				'roles'                   => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'permissions'             => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'second_steps'            => array(
					'type'  => 'array',
					'items' => array( 'type' => 'string' ),
				),
				'recovery_code_count'     => array( 'type' => 'integer' ),
				'passkeys'                => InputFields::describe_list(
					array(
						'id'           => array( 'type' => 'integer' ),
						'name'         => array( 'type' => 'string' ),
						'created_at'   => array( 'type' => 'string' ),
						'last_used_at' => array( 'type' => array( 'string', 'null' ) ),
					)
				),
				'must_set_up_second_step' => array( 'type' => 'boolean' ),
				'is_recently_confirmed'   => array( 'type' => 'boolean' ),
			),
			works_without_second_step: true
		);
	}

	/**
	 * Does the work.
	 *
	 * @param array<string, mixed> $input   Not needed.
	 * @param ActionContext        $context Who is asking.
	 * @return array<string, mixed>
	 */
	public function run( array $input, ActionContext $context ): array {
		$user  = self::get_user( $context );
		$count = $this->methods->count_by_type( $user->ID );
		return array(
			'id'                      => $user->ID,
			'username'                => $user->user_login,
			'display_name'            => $user->display_name,
			'email'                   => $user->user_email,
			'locale'                  => get_user_locale( $user ),
			'is_administrator'        => Policy::is_administrator( $user ),
			'roles'                   => array_map( static fn( RoleAssignment $assignment ): string => $assignment->role_key, $this->policy->get_current_roles( $user ) ),
			'permissions'             => array_keys( $this->policy->get_permissions( $user ) ),
			'second_steps'            => array_values( array_diff( array_keys( $count ), array( TwoFactorMethodType::RecoveryCode->value ) ) ),
			'recovery_code_count'     => $count[ TwoFactorMethodType::RecoveryCode->value ] ?? 0,
			'passkeys'                => array_map( static fn( array $passkey ): array => array_diff_key( $passkey, array( 'credential_id' => true ) ), $this->passkeys->get_for( $user->ID ) ),
			'must_set_up_second_step' => $this->settings->needs_second_step( $user ) && ! $this->second_step->get_methods( $user ),
			'is_recently_confirmed'   => (bool) UserSession::find_current()?->is_recently_confirmed(),
		);
	}
}
