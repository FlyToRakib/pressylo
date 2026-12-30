<?php
/**
 * Tests of keys for other programs.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use WP_REST_Request;

/**
 * A key does only what it was made for, and only in our routes.
 */
final class ApiKeysTest extends NewsroomTestCase {

	/**
	 * Sends a request as a program does.
	 *
	 * @param string               $key    The key.
	 * @param string               $method GET or POST.
	 * @param string               $route  Complete route.
	 * @param array<string, mixed> $input  What is sent.
	 * @return array{0: int, 1: array<string, mixed>}
	 */
	private function call( string $key, string $method, string $route, array $input = array() ): array {
		$this->sign_out();
		$GLOBALS['wp']->query_vars['rest_route'] = $route;
		$request                                 = new WP_REST_Request( $method, $route );
		$request->set_header( 'Authorization', "Bearer {$key}" );
		if ( 'GET' === $method ) {
			$request->set_query_params( $input );
		} else {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( (string) wp_json_encode( (object) $input ) );
		}
		$answer = rest_do_request( $request );
		unset( $GLOBALS['wp']->query_vars['rest_route'] );
		self::assertSame( 0, get_current_user_id(), 'A program stays signed in.' );
		return array( $answer->get_status(), (array) $answer->get_data() );
	}

	/**
	 * Makes a key as the editor.
	 *
	 * @param array<string, mixed> $input Other values.
	 * @return array<string, mixed>
	 */
	private function create_key( array $input = array() ): array {
		$this->open_session( $this->create_person( 'owner' ), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
		return $this->run_action(
			'api.create_api_key',
			$input + array(
				'name'        => 'Print system',
				'permissions' => array( 'edit_others_articles', 'edit_own_articles' ),
			)
		);
	}

	public function test_a_key_does_only_what_it_was_made_for(): void {
		$id    = $this->publish();
		$key   = $this->create_key();
		$route = '/pressylo/v1/articles/';
		self::assertStringStartsWith( 'pressylo_', $key['secret'] );
		self::assertStringNotContainsString( $key['secret'], (string) wp_json_encode( self::read_rows( 'api_keys' ) ) );
		self::assertStringNotContainsString( $key['secret'], (string) wp_json_encode( self::read_rows( 'audit_log_entries' ) ) );

		list( $status, $article ) = $this->call( $key['secret'], 'GET', $route . 'get-article', array( 'article_id' => $id ) );
		self::assertSame( array( 200, $id ), array( $status, $article['id'] ?? 0 ) );

		// Its owner may do this, but the key may not.
		$input = array(
			'article_id' => $id,
			'version'    => $article['version'],
		);
		self::assertSame( 403, $this->call( $key['secret'], 'POST', $route . 'unpublish-article', $input )[0] );
		// A key never makes keys, and WordPress does not know it.
		self::assertSame( 403, $this->call( $key['secret'], 'GET', '/pressylo/v1/api/list-api-keys' )[0] );
		self::assertSame( 401, $this->call( $key['secret'], 'GET', '/wp/v2/users/me' )[0] );
		self::assertSame( 401, $this->call( $key['secret'] . 'x', 'GET', $route . 'get-article', array( 'article_id' => $id ) )[0] );
	}

	public function test_a_key_ends(): void {
		$id    = $this->publish();
		$input = array( 'article_id' => $id );
		$route = '/pressylo/v1/articles/get-article';
		$key   = $this->create_key();
		$this->run_action( 'api.revoke_api_key', array( 'key_id' => $key['id'] ) );
		self::assertSame( 'revoked', $this->run_action( 'api.list_api_keys' )['keys'][0]['state'] );
		self::assertSame( 401, $this->call( $key['secret'], 'GET', $route, $input )[0] );

		$far = $this->create_key( array( 'allowed_addresses' => array( '203.0.113.0/24' ) ) );
		self::assertSame( 401, $this->call( $far['secret'], 'GET', $route, $input )[0] );
		$before                 = $_SERVER['REMOTE_ADDR'] ?? null; // phpcs:ignore WordPress.Security, WordPressVIPMinimum.Variables -- Put back below.
		$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
		self::assertSame( 200, $this->call( $far['secret'], 'GET', $route, $input )[0] );
		$_SERVER['REMOTE_ADDR'] = $before;
	}

	public function test_a_key_for_some_sections(): void {
		$inside  = $this->publish();
		$other   = (int) wp_insert_term( 'Sports ' . bin2hex( random_bytes( 3 ) ), 'category' )['term_id'];
		$outside = $this->publish( array( 'main_section_id' => $other ) );
		$key     = $this->create_key( array( 'section_ids' => array( $this->section_id ) ) );
		$change  = fn( int $id ): int => $this->call(
			$key['secret'],
			'POST',
			'/pressylo/v1/articles/update-article',
			array(
				'article_id' => $id,
				'version'    => $this->read_version( $id ),
				'headline'   => 'Another headline',
			)
		)[0];
		self::assertSame( 200, $change( $inside ) );
		self::assertContains( $change( $outside ), array( 403, 404 ) );
	}

	private function read_version( int $id ): int {
		$this->open_session( $this->editor );
		return $this->read( $id )['version'];
	}

	public function test_nobody_gives_rights_that_they_do_not_have(): void {
		$this->create_key();
		$error = $this->run_refused(
			'api.create_api_key',
			array(
				'name'              => 'Too much',
				'permissions'       => array( 'no_such_right' ),
				'allowed_addresses' => array( 'my computer' ),
			)
		);
		self::assertSame( array( 'permissions', 'allowed_addresses' ), array_keys( $error->details['field_errors'] ) );
		$this->open_session( $this->reporter );
		self::assertSame( 'permission_denied', $this->run_refused( 'api.list_api_keys' )->error_code );
	}

	public function test_apps_read_public_articles_without_a_key(): void {
		$id    = $this->publish( array( 'headline' => 'Ferry stops for ever' ) );
		$draft = $this->write( array( 'headline' => 'Not for readers' ) )['id'];
		$this->sign_out();
		$list = $this->request( 'GET', 'public/articles', array( 'section' => $this->section_id ) );
		self::assertSame( array( 200, array( $id ) ), array( $list->get_status(), array_column( $list->get_data()['items'], 'id' ) ) );
		self::assertStringContainsString( 'max-age', $list->get_headers()['Cache-Control'] );
		$one = $this->request( 'GET', "public/articles/{$id}" )->get_data();
		self::assertSame( 'Ferry stops for ever', $one['headline'] );
		self::assertStringContainsString( 'It is ready.', (string) wp_json_encode( $one ) );
		self::assertSame( 404, $this->request( 'GET', "public/articles/{$draft}" )->get_status() );
		foreach ( array( 'sections', 'topics', 'authors', 'front-page', 'most-read' ) as $path ) {
			$answer = $this->request( 'GET', "public/{$path}" );
			self::assertSame( 200, $answer->get_status(), $path );
			self::assertStringNotContainsString( 'Not for readers', (string) wp_json_encode( $answer->get_data() ), $path );
			self::assertStringNotContainsString( '@example.com', (string) wp_json_encode( $answer->get_data() ), $path );
		}
		self::assertContains( $id, array_column( $this->request( 'GET', 'public/search', array( 'words' => 'ferry' ) )->get_data()['items'], 'id' ) );
	}

	public function test_the_list_of_actions_fits_to_the_real_ones(): void {
		$this->create_key();
		$names = array_column( $this->run_action( 'api.list_api_actions' )['items'], 'name' );
		self::assertContains( 'articles.publish_article', $names );
		self::assertNotContains( 'api.create_api_key', $names );
	}
}
