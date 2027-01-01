<?php
/**
 * Tests of posts in social networks.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Tests\Integration\Modules;

use Pressylo\Modules\Analytics\VisitReceiver;
use Pressylo\Modules\SocialPublishing\SocialPosts;
use Pressylo\Modules\SocialPublishing\XProfile;

/**
 * The networks are played by this test.
 */
final class SocialPublishingTest extends NewsroomTestCase {

	/**
	 * What the networks were asked.
	 *
	 * @var list<array{method: string, url: string, body: string, headers: array<string, string>}>
	 */
	private array $asked = array();

	/**
	 * Answers that come before the usual ones: part of the address => status and body.
	 *
	 * @var array<string, array{int, array<string, mixed>}>
	 */
	private array $answers = array();

	protected function setUp(): void {
		parent::setUp();
		add_filter( 'pre_http_request', array( $this, 'answer' ), 10, 3 );
	}

	protected function tearDown(): void {
		remove_filter( 'pre_http_request', array( $this, 'answer' ) );
		parent::tearDown();
	}

	/**
	 * Answers like the networks.
	 *
	 * @param mixed                $unused  Nothing.
	 * @param array<string, mixed> $request The request.
	 * @param string               $url     Its address.
	 * @return array<string, mixed>
	 */
	public function answer( mixed $unused, array $request, string $url ): array {
		$this->asked[] = array(
			'method'  => $request['method'],
			'url'     => $url,
			'body'    => (string) $request['body'],
			'headers' => $request['headers'],
		);
		$status        = 200;
		$headers       = array();
		$body          = array();
		$usual         = array(
			'/getMe'             => array(
				200,
				array(
					'ok'     => true,
					'result' => array( 'id' => 7 ),
				),
			),
			'/getChatMember'     => array(
				200,
				array(
					'ok'     => true,
					'result' => array( 'can_post_messages' => true ),
				),
			),
			'/getChat'           => array(
				200,
				array(
					'ok'     => true,
					'result' => array(
						'type'  => 'channel',
						'title' => 'Our channel',
					),
				),
			),
			'api.telegram.org'   => array(
				200,
				array(
					'ok'     => true,
					'result' => array( 'message_id' => 41 ),
				),
			),
			'?fields=name'       => array(
				200,
				array(
					'id'           => '12345',
					'name'         => 'Our page',
					'access_token' => 'page-key',
				),
			),
			'graph.facebook.com' => array(
				200,
				array(
					'id'      => '9',
					'post_id' => '12345_9',
				),
			),
			'/oauth2/token'      => array(
				200,
				array(
					'access_token'  => 'x-key-' . count( $this->asked ),
					'refresh_token' => 'x-more',
					'expires_in'    => 7200,
				),
			),
			'/users/me'          => array(
				200,
				array(
					'data' => array(
						'id'       => '1',
						'username' => 'ourpaper',
					),
				),
			),
			'/media/upload'      => array( 200, array( 'data' => array( 'id' => '55' ) ) ),
			'api.x.com'          => array(
				201,
				array(
					'data' => array(
						'id'   => '77',
						'text' => '',
					),
				),
			),
			'initializeUpload'   => array(
				200,
				array(
					'value' => array(
						'uploadUrl' => 'https://www.linkedin.com/upload/1',
						'image'     => 'urn:li:image:1',
					),
				),
			),
			'/organizations/'    => array( 200, array( 'localizedName' => 'Our company' ) ),
			'linkedin.com'       => array( 201, array() ),
		);
		foreach ( $this->answers + $usual as $part => $answer ) {
			if ( str_contains( $url, $part ) ) {
				list( $status, $body ) = $answer;
				break;
			}
		}
		if ( str_ends_with( $url, '/rest/posts' ) ) {
			$headers['x-restli-id'] = 'urn:li:share:5';
		}
		return array(
			'headers'  => $headers,
			'body'     => (string) wp_json_encode( $body ),
			'response' => array(
				'code'    => $status,
				'message' => '',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * The owner, who has just confirmed who they are.
	 */
	private function open_owner_session(): void {
		$this->sign_in();
		$this->open_session( wp_get_current_user(), true );
		$this->change_session( array( 'confirmed_at' => time() ) );
	}

	/**
	 * Connects an account.
	 *
	 * @param string                $network The network.
	 * @param array<string, string> $keys    Its keys.
	 * @param array<string, mixed>  $options How it posts.
	 * @return array<string, mixed>
	 */
	private function connect( string $network, array $keys, array $options = array() ): array {
		$this->open_owner_session();
		$pairs = array();
		foreach ( $keys as $name => $value ) {
			$pairs[] = compact( 'name', 'value' );
		}
		$this->run_action(
			'social_publishing.connect_account',
			array(
				'network' => $network,
				'keys'    => $pairs,
			)
		);
		$accounts = $this->run_action( 'social_publishing.list_connected_accounts' )['accounts'];
		$account  = array_column( $accounts, null, 'network' )[ $network ];
		return $this->run_action(
			'social_publishing.update_connected_account',
			array(
				'account_id' => $account['id'],
				'options'    => $options,
			)
		);
	}

	/**
	 * Connects a channel.
	 *
	 * @param array<string, mixed> $options How it posts.
	 * @return array<string, mixed>
	 */
	private function connect_telegram( array $options = array() ): array {
		return $this->connect(
			'telegram_channel',
			array(
				'channel'   => '@ourpaper',
				'bot_token' => '123456:' . str_repeat( 'a', 35 ),
			),
			$options + array( 'image' => 'photo' )
		);
	}

	/**
	 * Requests whose address has this part.
	 *
	 * @param string $part Of the address.
	 * @return list<array<string, mixed>>
	 */
	private function find_asked( string $part ): array {
		return array_values( array_filter( $this->asked, static fn( array $one ): bool => str_contains( $one['url'], $part ) ) );
	}

	/**
	 * Posts of an article.
	 *
	 * @param int $article_id The article.
	 * @return list<array<string, mixed>>
	 */
	private function list_posts( int $article_id ): array {
		$this->open_session( $this->editor );
		return $this->run_action( 'social_publishing.list_social_posts', array( 'filter' => array( 'article_id' => $article_id ) ) )['items'];
	}

	/**
	 * Address of an article in a post.
	 *
	 * @param int                  $id   The article.
	 * @param array<string, mixed> $post The post.
	 */
	private static function get_link( int $id, array $post ): string {
		return get_permalink( $id ) . "?utm_source={$post['network']}&utm_medium=social&utm_campaign=post-{$post['id']}";
	}

	public function test_new_articles_are_posted_by_themselves_and_only_once(): void {
		$account = $this->connect_telegram( array( 'is_automatic' => true ) );
		self::assertSame( array( 'Our channel', true ), array( $account['name'], $account['is_working'] ) );
		$id = $this->publish( array( 'headline' => 'A bridge opens' ) );
		$this->run_jobs();
		$sent = $this->find_asked( '/sendMessage' );
		self::assertCount( 1, $sent );
		$post = $this->list_posts( $id )[0];
		self::assertSame( "A bridge opens\n\n" . self::get_link( $id, $post ), json_decode( $sent[0]['body'], true )['text'] );
		self::assertSame( 0, $post['visit_count'] );
		$visit = static fn( string $campaign ): array => array(
			'received_at'      => gmdate( 'Y-m-d H:i:s' ),
			'visitor_day_hash' => md5( 'reader' ),
			'payload'          => VisitReceiver::read(
				array(
					'ads'  => array(),
					'view' => array(
						'article'  => 0,
						'first'    => true,
						'seconds'  => 0,
						'depth'    => 0,
						'device'   => 'phone',
						'campaign' => $campaign,
					),
				)
			),
		);
		do_action( 'pressylo_visits_counted', array( $visit( "post-{$post['id']}" ), $visit( "post-{$post['id']}" ), $visit( 'push-1' ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Our own.
		self::assertSame( 2, $this->list_posts( $id )[0]['visit_count'] );
		self::assertSame( array( 'sent', 'https://t.me/ourpaper/41' ), array( $post['status'], $post['url'] ) );

		$this->act( 'articles.unpublish_article', $id );
		$this->act( 'articles.publish_article', $id );
		$this->run_jobs();
		self::assertCount( 1, $this->find_asked( '/sendMessage' ) );
	}

	public function test_keys_are_checked_and_never_shown(): void {
		$this->answers['/getChatMember'] = array(
			200,
			array(
				'ok'     => true,
				'result' => array( 'can_post_messages' => false ),
			),
		);
		$this->open_owner_session();
		$input = array(
			'network' => 'telegram_channel',
			'keys'    => array(
				array(
					'name'  => 'channel',
					'value' => '@ourpaper',
				),
				array(
					'name'  => 'bot_token',
					'value' => '123456:' . str_repeat( 'a', 35 ),
				),
			),
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'social_publishing.connect_account', $input )->error_code );
		$this->answers = array();
		$this->run_action( 'social_publishing.connect_account', $input );
		$list = (string) wp_json_encode( $this->run_action( 'social_publishing.list_connected_accounts' ) );
		self::assertStringNotContainsString( str_repeat( 'a', 35 ), $list );
		self::assertStringNotContainsString( str_repeat( 'a', 35 ), (string) wp_json_encode( $this->read_rows( 'connected_accounts' ) ) );
	}

	public function test_a_post_waits_for_its_article(): void {
		$account = $this->connect_telegram();
		$this->open_session( $this->editor );
		$id    = $this->write( array( 'headline' => 'Tomorrow' ) )['id'];
		$input = array(
			'article_id' => $id,
			'account_id' => $account['id'],
			'text'       => 'Read this: {url}',
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'social_publishing.publish_social_post', $input )->error_code );
		$this->run_action( 'social_publishing.schedule_social_post', $input );
		$this->run_jobs();
		self::assertSame( array(), $this->find_asked( '/sendMessage' ) );
		$this->act( 'articles.publish_article', $id );
		$this->run_jobs();
		self::assertSame( 'Read this: ' . self::get_link( $id, $this->list_posts( $id )[0] ), json_decode( $this->find_asked( '/sendMessage' )[0]['body'], true )['text'] );
	}

	public function test_a_busy_network_is_asked_again_and_a_silent_one_is_not(): void {
		$account                       = $this->connect_telegram();
		$id                            = $this->publish();
		$this->answers['/sendMessage'] = array(
			429,
			array(
				'ok'         => false,
				'parameters' => array( 'retry_after' => 300 ),
			),
		);
		$input                         = array(
			'article_id' => $id,
			'account_id' => $account['id'],
		);
		$this->run_action( 'social_publishing.publish_social_post', $input );
		$this->run_jobs();
		$post = $this->list_posts( $id )[0];
		self::assertSame( 'waiting', $post['status'] );
		self::assertGreaterThan( time() + 200, strtotime( $post['send_at'] ) );

		$this->answers['/sendMessage'] = array( 502, array() );
		$this->run_action( 'social_publishing.publish_social_post', $input );
		$this->run_jobs();
		self::get( SocialPosts::class )->run_minute();
		$this->run_jobs();
		$post = $this->list_posts( $id )[0];
		self::assertSame( 'failed', $post['status'] );
		self::assertStringContainsString( 'may exist already', $post['problem'] );
		self::assertCount( 2, $this->find_asked( '/sendMessage' ) );

		$this->answers = array();
		$this->run_action( 'social_publishing.retry_social_post', array( 'social_post_id' => $post['id'] ) );
		$this->run_jobs();
		self::assertSame( 'sent', $this->list_posts( $id )[0]['status'] );
		self::assertSame( 'invalid_input', $this->run_refused( 'social_publishing.publish_social_post', $input )->error_code );
		self::assertSame( 'removed', $this->run_action( 'social_publishing.cancel_social_post', array( 'social_post_id' => $post['id'] ) )['status'] );
		self::assertCount( 1, $this->find_asked( '/deleteMessage' ) );
	}

	public function test_an_account_with_old_keys_is_reported(): void {
		$account                = $this->connect(
			'facebook_page',
			array(
				'page_id'      => '12345',
				'access_token' => 'person-key',
			),
			array( 'image' => 'link' )
		);
		$id                     = $this->publish();
		$input                  = array(
			'article_id' => $id,
			'account_id' => $account['id'],
		);
		$this->answers['/feed'] = array(
			400,
			array(
				'error' => array(
					'code'    => 190,
					'message' => 'Expired',
				),
			),
		);
		$this->run_action( 'social_publishing.publish_social_post', $input );
		$this->run_jobs();
		self::assertSame( 'Bearer page-key', $this->find_asked( '/feed' )[0]['headers']['Authorization'] );
		self::assertSame( 'failed', $this->list_posts( $id )[0]['status'] );
		self::assertFalse( $this->run_action( 'social_publishing.list_connected_accounts' )['accounts'][0]['is_working'] );
	}

	public function test_people_hear_when_a_posted_article_changes(): void {
		$this->connect_telegram( array( 'is_automatic' => true ) );
		$heard = array();
		add_action(
			'pressylo_social_post_became_outdated',
			static function ( array $payload ) use ( &$heard ): void {
				$heard[] = $payload['reason'];
			}
		);
		$id = $this->publish( array( 'headline' => 'Old headline' ) );
		$this->run_jobs();
		$this->act( 'articles.update_article', $id, array( 'standfirst' => 'Only this is new.' ) );
		self::assertSame( array(), $heard );
		$this->act( 'articles.update_article', $id, array( 'headline' => 'New headline' ) );
		self::assertSame( array( 'headline' ), $heard );
		self::assertTrue( $this->list_posts( $id )[0]['is_outdated'] );
	}

	public function test_a_person_signs_in_at_x(): void {
		$this->open_owner_session();
		$start = $this->run_action(
			'social_publishing.connect_account',
			array(
				'network' => 'x_profile',
				'keys'    => array(
					array(
						'name'  => 'client_id',
						'value' => 'our-app',
					),
					array(
						'name'  => 'client_secret',
						'value' => 'our-secret',
					),
				),
			)
		);
		self::assertStringStartsWith( 'https://x.com/i/oauth2/authorize?', $start['sign_in_url'] );
		parse_str( (string) wp_parse_url( $start['sign_in_url'], PHP_URL_QUERY ), $values );
		$answer = array(
			'state' => 'wrong',
			'code'  => 'abc',
		);
		self::assertSame( 'invalid_input', $this->run_refused( 'social_publishing.finish_account_sign_in', $answer )->error_code );
		$answer['state'] = (string) $values['state'];
		$account         = $this->run_action( 'social_publishing.finish_account_sign_in', $answer );
		self::assertSame( '@ourpaper', $account['name'] );
		parse_str( $this->find_asked( '/oauth2/token' )[0]['body'], $token );
		self::assertSame( $values['code_challenge'], rtrim( strtr( base64_encode( hash( 'sha256', (string) $token['code_verifier'], true ) ), '+/', '-_' ), '=' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- As OAuth wants it.
		self::assertSame( 'invalid_input', $this->run_refused( 'social_publishing.finish_account_sign_in', $answer )->error_code );

		$id = $this->publish( array( 'headline' => trim( str_repeat( 'A very long headline ', 14 ) ) ) );
		$this->run_action(
			'social_publishing.publish_social_post',
			array(
				'article_id' => $id,
				'account_id' => $account['id'],
				'image'      => 'link',
			)
		);
		$this->run_jobs();
		$text = json_decode( $this->find_asked( '/tweets' )[0]['body'], true )['text'];
		// X takes much more money for a link.
		self::assertStringNotContainsString( 'http', $text );
		self::assertLessThanOrEqual( 280, self::get( XProfile::class )->count_text( $text ) );
		self::assertSame( 'https://x.com/ourpaper/status/77', $this->list_posts( $id )[0]['url'] );
	}

	public function test_linkedin_gets_the_article_with_its_photo(): void {
		$account = $this->connect(
			'linkedin_page',
			array(
				'organization_id' => '99',
				'access_token'    => 'li-key',
			),
			array(
				'image' => 'link',
				'text'  => '{headline}',
			)
		);
		self::assertNotSame( '', $account['expires_at'] );
		$id = $this->publish( array( 'headline' => 'Rain (again)' ) );
		set_post_thumbnail( $id, self::create_picture( 'Rain' ) );
		$this->run_action(
			'social_publishing.publish_social_post',
			array(
				'article_id' => $id,
				'account_id' => $account['id'],
			)
		);
		$this->run_jobs();
		$body = json_decode( $this->find_asked( '/rest/posts' )[0]['body'], true );
		self::assertSame( 'Rain \\(again\\)', $body['commentary'] );
		self::assertSame( array( self::get_link( $id, $this->list_posts( $id )[0] ), 'urn:li:image:1' ), array( $body['content']['article']['source'], $body['content']['article']['thumbnail'] ) );
		self::assertSame( 'https://www.linkedin.com/feed/update/urn:li:share:5', $this->list_posts( $id )[0]['url'] );
	}

	public function test_a_post_can_be_looked_at_before(): void {
		$account = $this->connect_telegram();
		$id      = $this->publish( array( 'headline' => 'A bridge opens' ) );
		$this->open_session( $this->editor );
		$look = $this->run_action(
			'social_publishing.preview_social_post',
			array(
				'article_id' => $id,
				'account_id' => $account['id'],
				'text'       => 'Read: {headline}',
				'image'      => 'link',
			)
		);
		self::assertSame( array( 'Read: A bridge opens', 'A bridge opens', true, 20 ), array( $look['text'], $look['title'], $look['is_link'], $look['letters_count'] ) );
		self::assertSame( array(), $this->find_asked( '/sendMessage' ) );
		self::assertSame( array(), $this->list_posts( $id ) );
	}
}
