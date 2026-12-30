<?php
/**
 * Tests of the connection for AI apps.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use stdClass;
use WP_REST_Request;
use WP_REST_Response;

/**
 * An app gets in only with the yes of a person, and changes nothing by itself.
 */
final class McpTest extends NewsroomTestCase {

	private const RETURN_URL = 'http://127.0.0.1:4711/back';
	private const VERIFIER   = 'a-long-secret-of-the-app-that-nobody-else-knows-0123';

	/**
	 * Name of the talk between app and server.
	 *
	 * @var string
	 */
	private string $session = '';

	protected function setUp(): void {
		parent::setUp();
		// WordPress adds the routes anew, for a request to the server.
		$GLOBALS['wp']->query_vars['rest_route'] = '/pressylo/mcp';
		$GLOBALS['wp_rest_server']               = null;
		$this->open_session( $this->create_person( 'owner' ), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wp']->query_vars['rest_route'] );
		$GLOBALS['wp_rest_server'] = null;
		parent::tearDown();
	}

	/**
	 * Asks one of the addresses for signing in, as an app does.
	 *
	 * @param string                $method GET or POST.
	 * @param string                $path   Behind "ai-apps".
	 * @param array<string, string> $input  What is sent.
	 */
	private function ask( string $method, string $path, array $input = array() ): WP_REST_Response {
		$request = new WP_REST_Request( $method, "/pressylo/v1/ai-apps{$path}" );
		if ( 'GET' === $method ) {
			$request->set_query_params( $input );
		} else {
			$request->set_body_params( $input );
		}
		return rest_do_request( $request );
	}

	/**
	 * Gives the app its name.
	 */
	private function add_app(): string {
		$request = new WP_REST_Request( 'POST', '/pressylo/v1/ai-apps/register' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body(
			(string) wp_json_encode(
				array(
					'client_name'   => 'Example <b>App</b>',
					'redirect_uris' => array( 'http://127.0.0.1/back' ),
				)
			)
		);
		$answer = rest_do_request( $request );
		self::assertSame( 201, $answer->get_status() );
		return $answer->get_data()['client_id'];
	}

	/**
	 * The app sends the person to us.
	 *
	 * @param string                $app   Its name.
	 * @param array<string, string> $input Other values.
	 * @return string Name of the request.
	 */
	private function start_request( string $app, array $input = array() ): string {
		$answer = $this->ask(
			'GET',
			'/authorize',
			$input + array(
				'response_type'         => 'code',
				'client_id'             => $app,
				'redirect_uri'          => self::RETURN_URL,
				'state'                 => 'x y',
				'code_challenge'        => rtrim( strtr( base64_encode( hash( 'sha256', self::VERIFIER, true ) ), '+/', '-_' ), '=' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- As apps do it.
				'code_challenge_method' => 'S256',
				'resource'              => rest_url( 'pressylo/mcp' ),
			)
		);
		self::assertSame( 302, $answer->get_status() );
		$url = $answer->get_headers()['Location'];
		self::assertStringContainsString( '/connect-app/', $url );
		return basename( $url );
	}

	/**
	 * Says yes and gives the app its tokens.
	 *
	 * @param array<string, bool> $choices Choices of the person.
	 * @return array<string, mixed>
	 */
	private function connect( array $choices = array() ): array {
		$app = $this->add_app();
		$url = $this->run_action( 'mcp.allow_app', array( 'request_id' => $this->start_request( $app ) ) + $choices )['return_url'];
		self::assertStringStartsWith( self::RETURN_URL . '?code=', $url );
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $values );
		self::assertSame( 'x y', $values['state'] );
		$input  = array(
			'grant_type'    => 'authorization_code',
			'code'          => $values['code'],
			'client_id'     => $app,
			'redirect_uri'  => self::RETURN_URL,
			'code_verifier' => self::VERIFIER,
		);
		$answer = $this->ask( 'POST', '/token', $input );
		self::assertSame( 200, $answer->get_status(), (string) wp_json_encode( $answer->get_data() ) );
		return $answer->get_data() + array( 'input' => $input );
	}

	/**
	 * Sends a message to the server.
	 *
	 * @param string               $token  The token.
	 * @param string               $method Method of the protocol.
	 * @param array<string, mixed> $params Its values.
	 * @param string               $route  Complete route.
	 */
	private function send( string $token, string $method, array $params = array(), string $route = '/pressylo/mcp' ): WP_REST_Response {
		$person  = get_current_user_id();
		$request = new WP_REST_Request( 'POST', $route );
		$request->set_header( 'Authorization', "Bearer {$token}" );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_header( 'Accept', 'application/json, text/event-stream' );
		if ( '' !== $this->session && 'initialize' !== $method ) {
			$request->set_header( 'Mcp-Session-Id', $this->session );
		}
		$request->set_body(
			(string) wp_json_encode(
				array(
					'jsonrpc' => '2.0',
					'id'      => 1,
					'method'  => $method,
					'params'  => (object) $params,
				)
			)
		);
		wp_set_current_user( 0 );
		$answer = rest_do_request( $request );
		self::assertSame( 0, get_current_user_id(), 'An app stays signed in.' );
		wp_set_current_user( $person );
		return $answer;
	}

	/**
	 * Begins to talk.
	 *
	 * @param string $token The token.
	 */
	private function begin( string $token ): void {
		$answer = $this->send(
			$token,
			'initialize',
			array(
				'protocolVersion' => '2025-11-25',
				'capabilities'    => new stdClass(),
				'clientInfo'      => array(
					'name'    => 'Example',
					'version' => '1.0',
				),
			)
		);
		self::assertSame( 200, $answer->get_status(), (string) wp_json_encode( $answer->get_data() ) );
		$this->session = (string) ( $answer->get_headers()['Mcp-Session-Id'] ?? '' );
	}

	/**
	 * Uses a tool.
	 *
	 * @param string               $token The token.
	 * @param string               $name  Name of the tool.
	 * @param array<string, mixed> $input Its input.
	 * @return array<string, mixed>
	 */
	private function use_tool( string $token, string $name, array $input ): array {
		$answer = $this->send(
			$token,
			'tools/call',
			array(
				'name'      => $name,
				'arguments' => (object) $input,
			)
		);
		$data   = json_decode( (string) wp_json_encode( $answer->get_data() ), true );
		self::assertArrayHasKey( 'result', $data, (string) wp_json_encode( $data ) );
		return $data['result'];
	}

	public function test_an_app_finds_the_way_in(): void {
		$answer = apply_filters( 'rest_post_dispatch', $this->send( 'nonsense-nonsense-nonsense', 'tools/list' ), rest_get_server(), new WP_REST_Request( 'POST', '/pressylo/mcp' ) );
		self::assertSame( 401, $answer->get_status() );
		self::assertStringContainsString( 'resource_metadata="' . rest_url( 'pressylo/v1/ai-apps/server' ) . '"', $answer->get_headers()['WWW-Authenticate'] );
		$server = $this->ask( 'GET', '/server' )->get_data();
		self::assertSame( rest_url( 'pressylo/mcp' ), $server['resource'] );
		$sign_in = $this->ask( 'GET', '/.well-known/openid-configuration' )->get_data();
		self::assertSame( $server['authorization_servers'][0], $sign_in['issuer'] );
		self::assertSame( array( 'S256' ), $sign_in['code_challenge_methods_supported'] );
	}

	public function test_an_app_needs_the_yes_of_a_person(): void {
		$app  = $this->add_app();
		$seen = $this->run_action( 'mcp.get_app_request', array( 'request_id' => $this->start_request( $app ) ) );
		self::assertSame( array( 'Example App', '127.0.0.1', false ), array( $seen['name'], $seen['return_host'], $seen['is_known_website'] ) );
		self::assertStringContainsString( 'error=access_denied', $seen['refuse_url'] );

		foreach ( array(
			'wrong_address'  => array( 'redirect_uri' => 'https://thief.example/back' ),
			'app_is_too_old' => array( 'code_challenge_method' => 'plain' ),
			'unknown_app'    => array( 'client_id' => $app . 'x' ),
		) as $code => $input ) {
			self::assertSame( $code, $this->run_refused( 'mcp.get_app_request', array( 'request_id' => $this->start_request( $app, $input ) ) )->error_code );
		}
		$request = new WP_REST_Request( 'POST', '/pressylo/v1/ai-apps/register' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( '{"client_name":"Bad","redirect_uris":["javascript://x/%0Aalert(1)"]}' );
		self::assertSame( 400, rest_do_request( $request )->get_status() );

		$id = $this->start_request( $app );
		$this->change_session( array( 'confirmed_at' => 0 ) );
		self::assertSame( 'step_up_required', $this->run_refused( 'mcp.allow_app', array( 'request_id' => $id ) )->error_code );
		$this->open_session( $this->create_person( 'reader' ), true );
		$this->run_refused( 'mcp.get_app_request', array( 'request_id' => $id ) );
	}

	public function test_an_app_prepares_and_the_person_confirms(): void {
		$article = $this->write();
		$tokens  = $this->connect();
		$token   = $tokens['access_token'];
		$stored  = (string) wp_json_encode( self::read_rows( 'mcp_connections' ) );
		self::assertStringNotContainsString( $token, $stored );
		self::assertStringNotContainsString( $tokens['refresh_token'], $stored );

		$this->begin( $token );
		$list  = json_decode( (string) wp_json_encode( $this->send( $token, 'tools/list' )->get_data() ), true );
		$names = array_column( $list['result']['tools'], 'name' );
		sort( $names );
		self::assertSame( array( 'check_change', 'find_actions', 'prepare_change', 'read_data' ), $names );

		$found = $this->use_tool( $token, 'find_actions', array( 'words' => 'publish article' ) )['structuredContent']['actions'];
		self::assertContains( 'articles.update_article', array_column( $this->use_tool( $token, 'find_actions', array( 'words' => 'change article' ) )['structuredContent']['actions'], 'name' ) );
		self::assertNotContains( 'articles.publish_article', array_column( $found, 'name' ), 'The person has not allowed publishing.' );
		$read = $this->use_tool(
			$token,
			'read_data',
			array(
				'action' => 'articles.get_article',
				'input'  => '{"article_id":' . $article['id'] . '}',
			)
		);
		self::assertSame( $article['headline'], $read['structuredContent']['headline'] );
		$refused = $this->use_tool( $token, 'read_data', array( 'action' => 'accounts.list_staff_accounts' ) );
		self::assertTrue( $refused['isError'] );

		$change = $this->use_tool(
			$token,
			'prepare_change',
			array(
				'action' => 'articles.update_article',
				'input'  => (string) wp_json_encode(
					array(
						'article_id' => $article['id'],
						'version'    => $article['version'],
						'headline'   => 'The bridge is back',
					)
				),
				'reason' => 'Shorter.',
			)
		)['structuredContent'];
		self::assertSame( 'waiting', $change['status'] );
		self::assertSame( $article['headline'], $this->read( $article['id'] )['headline'] );
		$this->run_action( 'ai.confirm_change_request', array( 'change_id' => $change['change_id'] ) );
		self::assertSame( 'The bridge is back', $this->read( $article['id'] )['headline'] );
		self::assertSame( 'done', $this->use_tool( $token, 'check_change', array( 'change_id' => $change['change_id'] ) )['structuredContent']['status'] );
		self::assertStringContainsString( 'mcp.read_data', (string) wp_json_encode( self::read_rows( 'audit_log_entries' ) ) );

		// The token opens nothing else.
		$request = new WP_REST_Request( 'GET', '/pressylo/v1/articles/list-articles' );
		$request->set_header( 'Authorization', "Bearer {$token}" );
		$person = get_current_user_id();
		wp_set_current_user( 0 );
		self::assertSame( 401, rest_do_request( $request )->get_status() );
		wp_set_current_user( $person );
		self::assertSame( 401, $this->send( $token, '', array(), '/wp/v2/posts' )->get_status() );
	}

	public function test_own_drafts_can_be_saved_at_once(): void {
		$token = $this->connect(
			array(
				'may_save_drafts' => true,
				'may_publish'     => true,
			)
		)['access_token'];
		$this->begin( $token );
		$draft = $this->use_tool(
			$token,
			'prepare_change',
			array(
				'action' => 'articles.create_article',
				'input'  => (string) wp_json_encode(
					array(
						'headline'        => 'Written with an app',
						'content'         => '',
						'main_section_id' => $this->section_id,
					)
				),
				'reason' => 'A new draft.',
			)
		)['structuredContent'];
		self::assertSame( 'done', $draft['status'] );
		self::assertSame( 'draft', get_post_status( $draft['data']['id'] ) );
		$publish = $this->use_tool(
			$token,
			'prepare_change',
			array(
				'action' => 'articles.publish_article',
				'input'  => (string) wp_json_encode( $this->refer( $draft['data']['id'] ) ),
				'reason' => 'It is ready.',
			)
		)['structuredContent'];
		self::assertSame( 'waiting', $publish['status'] );
		self::assertSame( 'draft', get_post_status( $draft['data']['id'] ) );
	}

	public function test_tokens_work_once_and_end(): void {
		$first  = $this->connect();
		$input  = array(
			'grant_type'    => 'refresh_token',
			'refresh_token' => $first['refresh_token'],
			'client_id'     => $first['input']['client_id'],
		);
		$second = $this->ask( 'POST', '/token', $input )->get_data();
		self::assertSame( 401, $this->send( $first['access_token'], 'tools/list' )->get_status() );
		$this->begin( $second['access_token'] );

		// Somebody uses an old one again, much later.
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE %i SET refreshed_at = %s', $wpdb->prefix . 'pressylo_mcp_connections', '2020-01-01 00:00:00' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::assertSame( 400, $this->ask( 'POST', '/token', $input )->get_status() );
		self::assertSame( 401, $this->send( $second['access_token'], 'tools/list' )->get_status() );

		// A code that is used twice ends the connection as well.
		$third = $this->connect();
		self::assertSame( 400, $this->ask( 'POST', '/token', $third['input'] )->get_status() );
		self::assertSame( 401, $this->send( $third['access_token'], 'tools/list' )->get_status() );

		$fourth = $this->connect();
		$own    = $this->run_action( 'mcp.list_mcp_connections' )['connections'];
		self::assertCount( 1, $own );
		$owner = wp_get_current_user();
		$this->open_session( $this->create_person( 'owner' ), true );
		self::assertSame( array(), $this->run_action( 'mcp.list_mcp_connections' )['connections'] );
		$this->run_refused( 'mcp.end_mcp_connection', array( 'connection_id' => $own[0]['id'] ) );
		$this->open_session( $owner, true );
		$this->run_action( 'mcp.end_mcp_connection', array( 'connection_id' => $own[0]['id'] ) );
		self::assertSame( 401, $this->send( $fourth['access_token'], 'tools/list' )->get_status() );
	}
}
