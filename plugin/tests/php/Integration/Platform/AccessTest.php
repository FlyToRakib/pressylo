<?php
/**
 * Tests of roles and accounts of the staff.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Platform;

use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\Policy;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Access\StaffIds;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Accounts\AccountStatus;
use Pressylo\Tests\Integration\IntegrationTestCase;
use WP_Session_Tokens;
use WP_User;

/**
 * Nobody gets more than somebody with that right has given.
 */
final class AccessTest extends IntegrationTestCase {

	/**
	 * Has every right.
	 *
	 * @var WP_User
	 */
	private WP_User $owner;

	protected function setUp(): void {
		parent::setUp();
		$this->owner = $this->create_person( 'owner' );
		$this->open_session( $this->owner );
	}

	private static function read_user( int $id ): WP_User {
		clean_user_cache( $id );
		$user = get_userdata( $id );
		self::assertInstanceOf( WP_User::class, $user );
		return $user;
	}

	public function test_all_roles_are_real_roles_of_wordpress(): void {
		foreach ( self::get( RoleRepository::class )->get_all() as $role ) {
			$wordpress_role = get_role( $role->get_wordpress_name() );
			self::assertNotNull( $wordpress_role, $role->key );
			self::assertTrue( $wordpress_role->has_cap( 'read' ), $role->key );
			// Nobody gets the settings of WordPress, its plugins or its users.
			foreach ( array( 'manage_options', 'install_plugins', 'edit_themes', 'promote_users', 'delete_users', 'unfiltered_html' ) as $right ) {
				self::assertFalse( $wordpress_role->has_cap( $right ), "$role->key $right" );
			}
		}
	}

	public function test_the_list_of_the_staff_is_always_right(): void {
		$staff  = self::get( StaffIds::class );
		$person = $this->create_person( 'reporter' );
		self::assertContains( $this->owner->ID, $staff->get() );
		self::assertContains( $person->ID, $staff->get() );
		$person->set_role( 'pressylo_reader' );
		self::assertNotContains( $person->ID, $staff->get() );
		$person->add_role( 'pressylo_editor' );
		self::assertContains( $person->ID, $staff->get() );
		wp_delete_user( $person->ID );
		self::assertNotContains( $person->ID, $staff->get() );
	}

	public function test_an_invited_person_can_work_until_suspended(): void {
		$created = $this->run_action(
			'accounts.create_staff_account',
			array(
				'display_name' => 'Rina Das',
				'email'        => 'rina.das@example.com',
				'roles'        => array( array( 'role' => 'reporter' ) ),
			)
		);
		self::assertSame( 'rina.das', $created['username'] );
		self::assertSame( 'reporter', $created['roles'][0]['role'] );
		$this->run_jobs();
		self::assertSame( array( 'rina.das@example.com' ), array_column( $this->emails, 'to' ) );
		$listed = $this->run_action( 'accounts.list_staff_accounts', array( 'filter' => array( 'search' => 'rina' ) ) );
		self::assertSame( array( $created['id'] ), array_column( $listed['items'], 'id' ) );

		$user = self::read_user( $created['id'] );
		self::assertTrue( self::get( Policy::class )->is_staff( $user ) );
		WP_Session_Tokens::get_instance( $user->ID )->create( time() + 600 );
		$this->run_action(
			'accounts.suspend_staff_account',
			array(
				'user_id' => $user->ID,
				'reason'  => 'Has left',
			)
		);
		$user = self::read_user( $user->ID );
		self::assertSame( AccountStatus::Suspended, AccountStatus::get( $user->ID ) );
		self::assertSame( array(), WP_Session_Tokens::get_instance( $user->ID )->get_all() );
		self::assertSame( array(), self::get( Policy::class )->get_permissions( $user ) );
		self::assertFalse( $user->has_cap( 'edit_posts' ) );
		self::assertCount( 1, $this->run_action( 'accounts.list_staff_accounts', array( 'filter' => array( 'status' => 'suspended' ) ) )['items'] );
		self::assertSame( 'suspended', $this->run_action( 'accounts.get_staff_account', array( 'user_id' => $created['id'] ) )['status'] );
		$this->run_action( 'accounts.reactivate_staff_account', array( 'user_id' => $user->ID ) );
		self::assertNotSame( array(), self::get( Policy::class )->get_permissions( self::read_user( $user->ID ) ) );
	}

	public function test_an_account_with_more_rights_can_only_be_read(): void {
		$administrator = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
			)
		)[0];
		$this->open_session( $this->create_person( 'owner' ) );
		self::assertFalse( $this->run_action( 'accounts.get_staff_account', array( 'user_id' => $administrator->ID ) )['can_be_changed'] );
		$change = array(
			'user_id'      => $administrator->ID,
			'display_name' => 'Mira Sen',
		);
		self::assertSame( 'account_has_more_rights', $this->run_refused( 'accounts.update_staff_account', $change )->error_code );
	}

	public function test_nobody_gives_more_than_the_own_rights(): void {
		$this->open_session( $this->create_person( 'newsroom_admin' ) );
		$other = $this->create_person( 'reporter', '', false );
		self::assertSame( 'role_has_more_rights', $this->run_refused( 'access.assign_role', $this->describe_roles( $other, 'owner' ) )->error_code );
		self::assertSame( 'account_has_more_rights', $this->run_refused( 'access.assign_role', $this->describe_roles( $this->owner, 'reporter' ) )->error_code );
		self::assertSame( 'account_has_more_rights', $this->run_refused( 'accounts.suspend_staff_account', array( 'user_id' => $this->owner->ID ) )->error_code );
		$reporter = $this->create_person( 'reporter' );
		$this->open_session( $reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'access.assign_role', $this->describe_roles( $reporter, 'owner' ) )->error_code );
		self::assertSame( 'permission_denied', $this->run_refused( 'access.list_roles' )->error_code );
	}

	public function test_the_last_owner_stays(): void {
		self::assertSame( 'own_account', $this->run_refused( 'access.assign_role', $this->describe_roles( $this->owner, 'reporter' ) )->error_code );
		$administrator = get_userdata( $this->sign_in() );
		self::assertInstanceOf( WP_User::class, $administrator );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( self::get( RoleAssignmentRepository::class )->find_users( 'owner' ) as $user ) {
			if ( $user->ID !== $this->owner->ID ) {
				wp_delete_user( $user->ID );
			}
		}
		$this->open_session( $administrator );
		self::assertSame( 'last_owner', $this->run_refused( 'access.assign_role', $this->describe_roles( $this->owner, 'reporter' ) )->error_code );
		self::assertSame( 'last_owner', $this->run_refused( 'accounts.suspend_staff_account', array( 'user_id' => $this->owner->ID ) )->error_code );
		$this->create_person( 'owner', '', false );
		$this->run_action( 'access.assign_role', $this->describe_roles( $this->owner, 'reporter' ) );
		self::assertSame( array( 'pressylo_reporter' ), self::read_user( $this->owner->ID )->roles );
	}

	/**
	 * Input for assign_role.
	 *
	 * @return array<string, mixed>
	 */
	private function describe_roles( WP_User $user, string $role, string $scope_type = '', array $scope_ids = array() ): array {
		return array(
			'user_id' => $user->ID,
			'roles'   => array(
				array(
					'role'       => $role,
					'scope_type' => $scope_type,
					'scope_ids'  => $scope_ids,
				),
			),
		);
	}

	public function test_a_limit_to_sections_counts(): void {
		$editor = $this->create_person( 'reporter', '', false );
		$this->run_action( 'access.assign_role', $this->describe_roles( $editor, 'section_editor', 'section', array( 4, 7 ) ) );
		self::assertArrayHasKey( 'roles.0.scope_ids', $this->run_refused( 'access.assign_role', $this->describe_roles( $editor, 'section_editor', 'section' ) )->details['field_errors'] );
		$this->open_session( self::read_user( $editor->ID ) );
		$permission = array_key_first( array_filter( self::get( Policy::class )->get_permissions( self::read_user( $editor->ID ) ), static fn( mixed $value, string $key ): bool => 'access_newsroom' !== $key, ARRAY_FILTER_USE_BOTH ) );
		self::assertNotNull( $permission );
		self::assertFalse( self::get( Policy::class )->can( Actor::from_request( Surface::Newsroom ), 'manage_people' ) );
	}

	public function test_own_roles_are_made_changed_and_deleted(): void {
		$role = $this->run_action(
			'access.create_role',
			array(
				'label'       => 'Night Desk',
				'permissions' => array( 'access_newsroom', 'view_audit_log' ),
				'scope_type'  => 'all',
			)
		);
		self::assertSame( 'custom_night_desk', $role['key'] );
		self::assertSame( 'custom_night_desk_2', $this->run_action( 'access.create_role', array_intersect_key( $role, array_flip( array( 'label', 'permissions', 'scope_type' ) ) ) )['key'] );
		$bangla = $this->run_action(
			'access.create_role',
			array(
				'label'       => 'রাতের ডেস্ক',
				'permissions' => array( 'access_newsroom' ),
				'scope_type'  => 'own',
			)
		);
		self::assertMatchesRegularExpression( '/^custom_[a-z0-9]{8}$/', $bangla['key'] );
		self::assertSame( 'রাতের ডেস্ক', $bangla['label'] );
		self::assertSame(
			'invalid_input',
			$this->run_refused(
				'access.create_role',
				array(
					'label'       => 'X',
					'permissions' => array( 'manage_options' ),
					'scope_type'  => 'all',
				)
			)->error_code
		);

		$person = $this->create_person( 'reporter', '', false );
		$this->run_action( 'access.assign_role', $this->describe_roles( $person, 'custom_night_desk' ) );
		self::assertArrayHasKey( 'view_audit_log', self::get( Policy::class )->get_permissions( self::read_user( $person->ID ) ) );
		$input = array(
			'role'        => 'custom_night_desk',
			'permissions' => array( 'access_newsroom' ),
			'version'     => $role['version'],
		);
		$this->run_action( 'access.update_role', $input );
		self::assertSame( 409, $this->run_refused( 'access.update_role', $input )->http_status );
		self::assertArrayNotHasKey( 'view_audit_log', self::get( Policy::class )->get_permissions( self::read_user( $person->ID ) ) );

		self::assertSame( 'invalid_input', $this->run_refused( 'access.delete_role', array( 'role' => 'custom_night_desk' ) )->error_code );
		self::assertSame( 'fixed_role', $this->run_refused( 'access.delete_role', array( 'role' => 'reporter' ) )->error_code );
		self::assertSame( 'fixed_role', $this->run_refused( 'access.delete_role', array( 'role' => 'owner' ) )->error_code );
		$this->run_action(
			'access.delete_role',
			array(
				'role'        => 'custom_night_desk',
				'replacement' => 'reporter',
			)
		);
		self::assertNull( get_role( 'pressylo_custom_night_desk' ) );
		self::assertSame( array( 'pressylo_reporter' ), self::read_user( $person->ID )->roles );
	}

	public function test_a_role_from_wordpress_itself_counts_too(): void {
		$user = $this->create_person( 'reporter', '', false );
		$user->set_role( 'pressylo_editor_in_chief' );
		$user = self::read_user( $user->ID );
		self::assertSame( 'editor_in_chief', self::get( RoleAssignmentRepository::class )->get_for( $user )[0]->role_key );
		$user->set_role( 'subscriber' );
		self::assertFalse( self::get( Policy::class )->is_staff( self::read_user( $user->ID ) ) );
		self::assertSame( array(), array_filter( self::read_rows( 'access_scopes' ), static fn( array $row ): bool => (int) $row['user_id'] === $user->ID ) );
	}

	public function test_a_lost_phone(): void {
		$person = $this->create_person( 'reporter', '', false );
		$this->open_session( $person );
		$this->run_action( 'accounts.add_second_step', array( 'method' => 'email_code' ) );
		self::assertCount( 1, self::read_rows( 'two_factor_methods' ) );
		$this->open_session( $this->owner );
		$this->run_action( 'accounts.reset_second_step', array( 'user_id' => $person->ID ) );
		self::assertCount( 0, self::read_rows( 'two_factor_methods' ) );
		self::assertSame( 'own_account', $this->run_refused( 'accounts.reset_second_step', array( 'user_id' => $this->owner->ID ) )->error_code );
	}
}
