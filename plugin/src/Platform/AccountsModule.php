<?php
/**
 * Accounts, roles and sign-in.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Pressylo\Core\Container;
use Pressylo\Core\Module;
use Pressylo\Extension\EncryptedTable;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\Permission;
use Pressylo\Extension\RecordType;
use Pressylo\Extension\RecurringTask;
use Pressylo\Extension\SettingsSection;
use Pressylo\Platform\Access\AssignRole;
use Pressylo\Platform\Access\CreateRole;
use Pressylo\Platform\Access\DeleteRole;
use Pressylo\Platform\Access\ListRoles;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\StaffIds;
use Pressylo\Platform\Access\UpdateRole;
use Pressylo\Platform\Access\WordPressRights;
use Pressylo\Platform\Accounts\AccountMailer;
use Pressylo\Platform\Accounts\AddPasskey;
use Pressylo\Platform\Accounts\AddSecondStep;
use Pressylo\Platform\Accounts\ChangeOwnPassword;
use Pressylo\Platform\Accounts\ConfirmIdentity;
use Pressylo\Platform\Accounts\ConfirmSecondStep;
use Pressylo\Platform\Accounts\CreateRecoveryCodes;
use Pressylo\Platform\Accounts\CreateStaffAccount;
use Pressylo\Platform\Accounts\EndOtherSessions;
use Pressylo\Platform\Accounts\EndOwnSession;
use Pressylo\Platform\Accounts\ExtendOwnSession;
use Pressylo\Platform\Accounts\GetOwnAccount;
use Pressylo\Platform\Accounts\GetStaffAccount;
use Pressylo\Platform\Accounts\HandOverWork;
use Pressylo\Platform\Accounts\InviteStaff;
use Pressylo\Platform\Accounts\ListColleagues;
use Pressylo\Platform\Accounts\ListOwnSessions;
use Pressylo\Platform\Accounts\ListStaffAccounts;
use Pressylo\Platform\Accounts\ReactivateStaffAccount;
use Pressylo\Platform\Accounts\RemovePasskey;
use Pressylo\Platform\Accounts\RemoveSecondStep;
use Pressylo\Platform\Accounts\RenamePasskey;
use Pressylo\Platform\Accounts\ResetSecondStep;
use Pressylo\Platform\Accounts\SendAccountEmailJob;
use Pressylo\Platform\Accounts\StaffSearch;
use Pressylo\Platform\Accounts\StartPasskey;
use Pressylo\Platform\Accounts\SuspendStaffAccount;
use Pressylo\Platform\Accounts\UpdateOwnAccount;
use Pressylo\Platform\Accounts\UpdateStaffAccount;
use Pressylo\Platform\Auth\AccessTokenRepository;
use Pressylo\Platform\Auth\PasskeyRepository;
use Pressylo\Platform\Auth\SecuritySettings;
use Pressylo\Platform\Auth\TwoFactorMethodRepository;
use Pressylo\Platform\Auth\WordPressSignIn;
use Pressylo\Platform\Rest\SignInRoutes;
use WP_Error;
use WP_REST_Request;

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
		$container->get( StaffIds::class )->start();
		WordPressSignIn::register( $container );
		add_action( 'rest_api_init', static fn() => $container->get( SignInRoutes::class )->register() );
		add_filter( 'rest_request_before_callbacks', self::keep_email( ... ), 10, 3 );
		add_action( 'deleted_user', static fn( int $user_id ) => self::forget_user( $container, $user_id ) );
	}

	/**
	 * WordPress lets people change their own address over its API without any
	 * confirmation. With an address of somebody else they would read and change the
	 * newsletters of that person. The Newsroom and the page of readers ask first.
	 *
	 * @param mixed           $answer  Of others, e.g. an error.
	 * @param mixed           $handler Not used.
	 * @param WP_REST_Request $request The request.
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private static function keep_email( mixed $answer, mixed $handler, WP_REST_Request $request ): mixed { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundInExtendedClassAfterLastUsed, Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- WordPress decides their order.
		$email = $request->get_param( 'email' );
		if ( is_wp_error( $answer ) || ! is_string( $email ) || 'GET' === $request->get_method() || ! str_starts_with( strtolower( $request->get_route() ), '/wp/v2/users/' ) || ! is_user_logged_in() || current_user_can( 'edit_users' ) ) {
			return $answer;
		}
		return 0 === strcasecmp( wp_get_current_user()->user_email, $email )
			? $answer
			: new WP_Error( 'email_needs_confirmation', __( 'Please change your address on the page of your account. There it is confirmed.', 'pressylo' ), array( 'status' => 403 ) );
	}

	/**
	 * Removes what belongs to a deleted account. The audit log stays.
	 *
	 * @param Container $container Services.
	 * @param int       $user_id   WordPress user.
	 */
	private static function forget_user( Container $container, int $user_id ): void {
		$container->get( RoleAssignmentRepository::class )->delete_unused( $user_id );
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
		$registries->record_types->add( new RecordType( 'user', __( 'People', 'pressylo' ), 'accounts', 'manage_people' ) );
		$registries->search_providers->add( $container->get( StaffSearch::class ) );
		$registries->email_texts->add( ...AccountMailer::get_texts() );
		$registries->settings_sections->add( new SettingsSection( SecuritySettings::SECTION, __( 'Security', 'pressylo' ), 'accounts', 'manage_settings', SecuritySettings::get_schema(), null, true ) );
		$registries->encrypted_tables->add(
			new EncryptedTable( 'access_tokens', __( 'Codes and links', 'pressylo' ), 'accounts', array( 'details_encrypted' => AccessTokenRepository::DETAILS_PURPOSE ) ),
			new EncryptedTable( 'two_factor_methods', __( 'Second step', 'pressylo' ), 'accounts', array( 'secret_encrypted' => TwoFactorMethodRepository::SECRET_PURPOSE ) )
		);
		$registries->background_jobs->add( $container->get( SendAccountEmailJob::class ) );
		$registries->recurring_tasks->add( new RecurringTask( 'accounts.delete_old_tokens', __( 'Remove old codes', 'pressylo' ), 'accounts', 'hour', static fn() => $container->get( AccessTokenRepository::class )->delete_old() ) );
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
			ExtendOwnSession::class,
			ListColleagues::class,
			ListStaffAccounts::class,
			GetStaffAccount::class,
			CreateStaffAccount::class,
			UpdateStaffAccount::class,
			InviteStaff::class,
			SuspendStaffAccount::class,
			ReactivateStaffAccount::class,
			HandOverWork::class,
			ResetSecondStep::class,
			ListRoles::class,
			CreateRole::class,
			UpdateRole::class,
			DeleteRole::class,
			AssignRole::class
		);
	}
}
