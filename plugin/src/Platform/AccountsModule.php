<?php
/**
 * Accounts, roles and sign-in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

use use Pressylo\Core\Container;;
use use Pressylo\Core\Module;;
use use Pressylo\Extension\ExtensionRegistries;;
use use Pressylo\Extension\Permission;;
use use Pressylo\Extension\RecurringTask;;
use use Pressylo\Extension\SettingsSection;;
use use Pressylo\Platform\Access\AssignRole;;
use use Pressylo\Platform\Access\CreateRole;;
use use Pressylo\Platform\Access\DeleteRole;;
use use Pressylo\Platform\Access\ListRoles;;
use use Pressylo\Platform\Access\RoleAssignmentRepository;;
use use Pressylo\Platform\Access\UpdateRole;;
use use Pressylo\Platform\Access\WordPressRights;;
use use Pressylo\Platform\Accounts\AddPasskey;;
use use Pressylo\Platform\Accounts\AddSecondStep;;
use use Pressylo\Platform\Accounts\ChangeOwnPassword;;
use use Pressylo\Platform\Accounts\ConfirmIdentity;;
use use Pressylo\Platform\Accounts\ConfirmSecondStep;;
use use Pressylo\Platform\Accounts\CreateRecoveryCodes;;
use use Pressylo\Platform\Accounts\CreateStaffAccount;;
use use Pressylo\Platform\Accounts\EndOtherSessions;;
use use Pressylo\Platform\Accounts\EndOwnSession;;
use use Pressylo\Platform\Accounts\GetOwnAccount;;
use use Pressylo\Platform\Accounts\InviteStaff;;
use use Pressylo\Platform\Accounts\ListOwnSessions;;
use use Pressylo\Platform\Accounts\ListStaffAccounts;;
use use Pressylo\Platform\Accounts\ReactivateStaffAccount;;
use use Pressylo\Platform\Accounts\RemovePasskey;;
use use Pressylo\Platform\Accounts\RemoveSecondStep;;
use use Pressylo\Platform\Accounts\RenamePasskey;;
use use Pressylo\Platform\Accounts\ResetSecondStep;;
use use Pressylo\Platform\Accounts\SendAccountEmailJob;;
use use Pressylo\Platform\Accounts\StartPasskey;;
use use Pressylo\Platform\Accounts\SuspendStaffAccount;;
use use Pressylo\Platform\Accounts\UpdateOwnAccount;;
use use Pressylo\Platform\Accounts\UpdateStaffAccount;;
use use Pressylo\Platform\Auth\AccessTokenRepository;;
use use Pressylo\Platform\Auth\PasskeyRepository;;
use use Pressylo\Platform\Auth\SecuritySettings;;
use use Pressylo\Platform\Auth\TwoFactorMethodRepository;;
use use Pressylo\Platform\Auth\WordPressSignIn;;
use use Pressylo\Platform\Rest\SignInRoutes;;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cannot be switched off.
 */
final class AccountsModule extends Module {

	/**
	 * Its name.
	 */
	public function get_key(): string {
		return 'accounts';
	}

	/**
	 * Name that people see.
	 */
	public function get_label(): string {
		return __( 'Accounts', 'pressylo' );
	}

	/**
	 * It cannot be switched off.
	 */
	public function is_core(): bool {
		return true;
	}

	/**
	 * Its tables.
	 *
	 * @return Data\Migration[]
	 */
	public function get_migrations(): array {
		return AccountsTables::get_migrations();
	}

	/**
	 * Connects accounts with WordPress. Nothing is made before WordPress asks.
	 *
	 * @param Container $container Services.
	 */
	public function start( Container $container ): void {
		WordPressRights::register( $container );
		WordPressSignIn::register( $container );
		add_action( 'rest_api_init', static fn() => $container->get( SignInRoutes::class )->register() );
		add_action( 'deleted_user', static fn( int $user_id ) => self::forget_user( $container, $user_id ) );
	}

	/**
	 * Removes what belongs to a deleted account. The audit log stays.
	 *
	 * @param Container $container Services.
	 * @param int       $user_id   WordPress user.
	 */
	private static function forget_user( Container $container, int $user_id ): void {
		$container->get( RoleAssignmentRepository::class )->forget( $user_id );
		$container->get( TwoFactorMethodRepository::class )->delete( $user_id );
		$container->get( PasskeyRepository::class )->delete( $user_id );
	}

	/**
	 * Adds the parts of this module.
	 *
	 * @param ExtensionRegistries $registries All lists.
	 * @param Container           $container  Services.
	 */
	public function register( ExtensionRegistries $registries, Container $container ): void {
		$registries->permissions->add(
			new Permission( 'access_newsroom', __( 'Open the Newsroom', 'pressylo' ), 'accounts', true ),
			new Permission( 'manage_people', __( 'Manage people', 'pressylo' ), 'accounts', true ),
			new Permission( 'manage_roles', __( 'Change roles', 'pressylo' ), 'accounts', true ),
		);
		$registries->settings_sections->add( new SettingsSection( SecuritySettings::SECTION, __( 'Security', 'pressylo' ), 'accounts', 'manage_settings', SecuritySettings::get_schema(), null, true ) );
		$registries->background_jobs->add( $container->get( SendAccountEmailJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'accounts.delete_old_tokens', __( 'Remove old codes', 'pressylo' ), 'accounts', 'day', static fn() => $container->get( AccessTokenRepository::class )->delete_old() ) );
		$registries->actions->add_classes(
			$container,
			GetOwnAccount::class,
			UpdateOwnAccount::class,
			ChangeOwnPassword::class,
			ConfirmIdentity::class,
			AddSecondStep::class,
			ConfirmSecondStep::class,
			RemoveSecondStep::class,
			CreateRecoveryCodes::class,
			StartPasskey::class,
			AddPasskey::class,
			RenamePasskey::class,
			RemovePasskey::class,
			ListOwnSessions::class,
			EndOwnSession::class,
			EndOtherSessions::class,
			ListStaffAccounts::class,
			CreateStaffAccount::class,
			UpdateStaffAccount::class,
			InviteStaff::class,
			SuspendStaffAccount::class,
			ReactivateStaffAccount::class,
			ResetSecondStep::class,
			ListRoles::class,
			CreateRole::class,
			UpdateRole::class,
			DeleteRole::class,
			AssignRole::class
		);
	}
}
