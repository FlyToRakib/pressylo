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
use Pressylo\Platform\Access\Surface;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\ActionRunner;
use Pressylo\Platform\Data\Database;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Each test begins without data of Pressylo and without a person.
 */
abstract class IntegrationTestCase extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		wp_set_current_user( 0 );
		$GLOBALS['wp_rest_auth_cookie'] = null;
		$this->clean();
	}

	/**
	 * Empties our tables. What WordPress has written about earlier tests goes, too.
	 */
	protected function clean(): void {
		$database = self::get( Database::class );
		foreach ( array_diff( $database->list_tables(), array( 'database_migrations' ) ) as $table ) {
			$database->execute( 'DELETE FROM %i', array( $database->get_table( $table ) ) );
		}
		foreach ( array( 'pressylo_retention', 'pressylo_sample_settings', 'pressylo_emptied_addresses', 'pressylo_recent_errors' ) as $option ) {
			delete_option( $option );
		}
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
}
