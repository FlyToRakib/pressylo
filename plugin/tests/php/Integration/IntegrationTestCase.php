<?php
/**
 * Base of the integration tests.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Pressylo\Core\Plugin;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Access\RoleAssignment;
use Pressylo\Platform\Access\RoleAssignmentRepository;
use Pressylo\Platform\Access\RoleRepository;
use Pressylo\Platform\Access\ScopeType;
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Auth\SignInOrigin;
use Pressylo\Platform\Auth\UserSession;
use Pressylo\Platform\Auth\UserSessionRepository;
use Pressylo\Platform\Data\Database;
use Pressylo\Platform\Jobs\JobRunner;
use WP_REST_Request;
use WP_REST_Response;
use WP_Session_Tokens;
use WP_User;

/**
 * Each test begins without data of Pressylo and without a person.
 */
abstract class IntegrationTestCase extends TestCase {

	/**
	 * Emails that would have been sent.
	 *
	 * @var list<array<string, mixed>>
	 */
	protected array $emails = array();

	protected function setUp(): void {
		parent::setUp();
		wp_set_current_user( 0 );
		$GLOBALS['wp_rest_auth_cookie'] = null;
		$this->emails                   = array();
		add_filter( 'pre_wp_mail', $this->keep_email( ... ), 10, 2 );
		$this->sign_out();
		$this->clean();
	}

	protected function tearDown(): void {
		remove_all_filters( 'pre_wp_mail' );
		require_once ABSPATH . 'wp-admin/includes/user.php';
		// The first account belongs to the website, the others to the test.
		$others = get_users(
			array(
				'fields'  => 'ID',
				'exclude' => array( 1 ),
			)
		);
		foreach ( $others as $id ) {
			wp_delete_user( (int) $id );
		}
		parent::tearDown();
	}

	/**
	 * Keeps an email instead of sending it.
	 */
	private function keep_email( mixed $unused, array $email ): bool {
		$this->emails[] = $email;
		return true;
	}

	/**
	 * Empties our tables. What WordPress has written about earlier tests goes, too.
	 */
	protected function clean(): void {
		$database = self::get( Database::class );
		foreach ( array_diff( $database->list_tables(), array( 'database_migrations' ) ) as $table ) {
			$database->execute( 'DELETE FROM %i', array( $database->get_table( $table ) ) );
		}
		foreach ( array( 'pressylo_retention', 'pressylo_sample_settings', 'pressylo_emptied_addresses', 'pressylo_recent_errors', 'pressylo_workflow_settings', 'pressylo_workflow_last_look', 'pressylo_addresses', 'pressylo_page_rules', 'pressylo_sample_newspaper', 'pressylo_lists_changed_at', 'pressylo_months_changed_at', 'pressylo_breaking_bar', 'pressylo_advertising_settings', 'pressylo_analytics_settings', 'pressylo_ad_networks', 'pressylo_ads_txt', 'pressylo_ad_reports_month', 'pressylo_photocards_settings', 'pressylo_readers_settings', 'pressylo_email_settings', 'pressylo_image_optimization_settings', 'pressylo_image_work', 'pressylo_image_work_numbers', 'pressylo_api_settings', 'pressylo_webhook_events' ) as $option ) {
			delete_option( $option );
		}
		delete_metadata( 'term', 0, 'pressylo_workflow', '', true );
		// Most tests are not about the second step.
		$this->set_security( array() );
	}

	/**
	 * A service of the plugin.
	 *
	 * @template Service of object
	 * @param class-string<Service> $class_name Its class.
	 * @return Service
	 */
	protected static function get( string $class_name ): object {
		return Plugin::get_container()->get( $class_name );
	}

	/**
	 * Signs in as a new person. An administrator may do everything.
	 */
	protected function sign_in( string $role = 'administrator' ): int {
		$login = 'person_' . bin2hex( random_bytes( 4 ) );
		$id    = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password(),
				'user_email'   => "$login@example.com",
				'display_name' => 'Mira Sen',
				'role'         => $role,
			)
		);
		self::assertIsInt( $id );
		wp_set_current_user( $id );
		$GLOBALS['wp_rest_auth_cookie'] = true;
		$this->clean();
		return $id;
	}

	/**
	 * Changes the rules of the sign-in.
	 */
	protected function set_security( array $values ): void {
		update_option( 'pressylo_security_settings', $values + array( 'second_step_for' => 'nobody' ) );
	}

	/**
	 * Makes a person with a role of the newspaper. Data of others stays.
	 */
	protected function create_person( string $role, string $password = '', bool $is_signed_out = true ): WP_User {
		$login = 'person_' . bin2hex( random_bytes( 4 ) );
		$id    = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => '' === $password ? wp_generate_password() : $password,
				'user_email'   => "$login@example.com",
				'display_name' => 'Mira Sen',
				'role'         => '',
			)
		);
		self::assertIsInt( $id );
		$user = get_userdata( $id );
		self::assertInstanceOf( WP_User::class, $user );
		$type = self::get( RoleRepository::class )->find( $role )?->scope_type;
		self::assertNotNull( $type, $role );
		self::get( RoleAssignmentRepository::class )->save( $user, array( new RoleAssignment( $role, $type->needs_ids() ? ScopeType::All : $type ) ) );
		if ( $is_signed_out ) {
			$this->sign_out();
		}
		return $user;
	}

	/**
	 * Signs a person in as a browser does, with a session.
	 */
	protected function open_session( WP_User $user, bool $has_second_step = false ): void {
		$expires = time() + HOUR_IN_SECONDS;
		$token   = WP_Session_Tokens::get_instance( $user->ID )->create( $expires );
		wp_set_current_user( 0 );
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $user->ID, $expires, 'logged_in', $token );
		wp_set_current_user( $user->ID );
		$GLOBALS['wp_rest_auth_cookie'] = true;
		if ( $has_second_step ) {
			$this->change_session( array( 'second_step_site_id' => get_current_blog_id() ) );
		}
	}

	/**
	 * Changes our part of the session of this person.
	 */
	protected function change_session( array $changes ): void {
		self::get( UserSessionRepository::class )->update( get_current_user_id(), UserSession::find_current()->id ?? '', $changes );
	}

	/**
	 * Forgets who was signed in.
	 */
	protected function sign_out(): void {
		wp_set_current_user( 0 );
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		$GLOBALS['wp_rest_auth_cookie'] = null;
	}

	/**
	 * Sends a request as somebody who is not signed in.
	 *
	 * @return array{0: int, 1: array<string, mixed>}
	 */
	protected function post( string $path, array $input, ?string $origin = null ): array {
		$this->sign_out();
		$request = new WP_REST_Request( 'POST', "/pressylo/v1/$path" );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_header( 'Origin', $origin ?? SignInOrigin::get() );
		$request->set_body( (string) wp_json_encode( (object) $input ) );
		$answer = rest_do_request( $request );
		$this->sign_out();
		return array( $answer->get_status(), (array) $answer->get_data() );
	}

	/**
	 * Runs all jobs that wait.
	 */
	protected function run_jobs(): void {
		self::get( JobRunner::class )->run_due( 15 );
	}

	/**
	 * Counters begin again every minute. A test must not fall on that moment.
	 */
	protected function wait_for_a_new_window(): void {
		$left = 60 - time() % 60;
		if ( $left < 8 ) {
			sleep( $left );
		}
	}

	/**
	 * Runs an action as a person in the Newsroom.
	 */
	protected function run_action( string $name, array $input = array(), string $idempotency_key = '' ): array {
		return self::get( ActionRunner::class )->run( $name, $input, Actor::from_request( Surface::Newsroom ), $idempotency_key );
	}

	/**
	 * Runs an action that has to be refused.
	 */
	protected function run_refused( string $name, array $input = array(), ?Actor $actor = null ): ActionException {
		try {
			self::get( ActionRunner::class )->run( $name, $input, $actor ?? Actor::from_request( Surface::Newsroom ) );
		} catch ( ActionException $error ) {
			return $error;
		}
		self::fail( "$name was not refused." );
	}

	/**
	 * Sends a request to the REST API.
	 */
	protected function request( string $method, string $path, array $input = array() ): WP_REST_Response {
		$request = new WP_REST_Request( $method, "/pressylo/v1/$path" );
		if ( 'GET' === $method ) {
			$request->set_query_params( $input );
		} else {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( (string) wp_json_encode( (object) $input ) );
		}
		return rest_do_request( $request );
	}

	/**
	 * All rows of a table.
	 */
	protected static function read_rows( string $table ): array {
		$database = self::get( Database::class );
		return $database->select_rows( 'SELECT * FROM %i ORDER BY 1', array( $database->get_table( $table ) ) );
	}

	/**
	 * A small picture in the media library.
	 *
	 * @param string $title Its name.
	 */
	protected static function create_picture( string $title ): int {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$path  = wp_tempnam( 'river.png' );
		$image = imagecreatetruecolor( 60, 40 );
		self::assertNotFalse( $image );
		imagepng( $image, $path );
		$id = media_handle_sideload(
			array(
				'name'     => 'river.png',
				'tmp_name' => $path,
			),
			0,
			$title
		);
		self::assertIsInt( $id );
		return $id;
	}
}
