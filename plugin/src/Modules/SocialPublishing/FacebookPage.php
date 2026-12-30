<?php
/**
 * A page on Facebook.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\SocialPublishing;

use Pressylo\Extension\SocialNetwork;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Graph API. The key of a page stays valid until somebody ends it.
 */
final class FacebookPage implements SocialNetwork {

	private const API        = 'https://graph.facebook.com/v27.0';
	private const TOO_OFTEN  = array( 4, 17, 32, 613, 80001 );
	private const LONG_WAIT  = HOUR_IN_SECONDS;
	private const TEXT_LIMIT = 5000;

	/**
	 * What is needed.
	 *
	 * @param SocialClient $client Sends requests.
	 */
	public function __construct( private readonly SocialClient $client ) {
	}

	/**
	 * Unique name.
	 */
	public function get_key(): string {
		return 'facebook_page';
	}

	/**
	 * Name of the network.
	 */
	public function get_label(): string {
		return 'Facebook';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool}>
	 */
	public function get_fields(): array {
		return array(
			'page_id'      => array(
				'label'     => __( 'Number of the page', 'pressylo' ),
				'help'      => __( 'On your page under "About", "Page transparency".', 'pressylo' ),
				'is_secret' => false,
			),
			'access_token' => array(
				'label'     => __( 'Access token', 'pressylo' ),
				'help'      => __( 'From Meta Business settings, "System users", for your page, with the rights pages_manage_posts, pages_read_engagement and pages_show_list.', 'pressylo' ),
				'is_secret' => true,
			),
		);
	}

	/**
	 * Most characters of a text. Facebook allows more, but hides it.
	 */
	public function get_text_limit(): int {
		return self::TEXT_LIMIT;
	}

	/**
	 * Characters of a text.
	 *
	 * @param string $text The text.
	 */
	public function count_text( string $text ): int {
		return mb_strlen( $text );
	}

	/**
	 * Asks for the page. For the key of a person it gives the key of the page.
	 *
	 * @param array<string, string> $keys "page_id" and "access_token".
	 * @return array{name: string, keys: array<string, string>, expires_at: int}
	 * @throws SocialException When they are not right.
	 */
	public function check( array $keys ): array {
		if ( 1 !== preg_match( '/^\d{5,30}$/D', $keys['page_id'] ) ) {
			throw new SocialException( esc_html__( 'The number of a page has only digits.', 'pressylo' ) );
		}
		$page = $this->ask( 'GET', "/{$keys['page_id']}?fields=name,access_token", $keys['access_token'] );
		if ( isset( $page['access_token'] ) && is_string( $page['access_token'] ) ) {
			$keys['access_token'] = $page['access_token'];
		}
		return array(
			'name'       => (string) ( $page['name'] ?? $keys['page_id'] ),
			'keys'       => $keys,
			'expires_at' => 0,
		);
	}

	/**
	 * Posts something.
	 *
	 * @param SocialMessage         $message What.
	 * @param array<string, string> $keys    From check().
	 * @return array{id: string, url: string}
	 */
	public function publish( SocialMessage $message, array $keys ): array {
		$has_photo = $message->shows_image && '' !== $message->image_url;
		$post      = $has_photo
			? $this->ask(
				'POST',
				"/{$keys['page_id']}/photos",
				$keys['access_token'],
				array(
					'url'     => $message->image_url,
					'caption' => $message->text,
				)
			)
			: $this->ask(
				'POST',
				"/{$keys['page_id']}/feed",
				$keys['access_token'],
				array(
					'link'    => $message->url,
					'message' => $message->text,
				)
			);
		$id        = (string) ( $post['post_id'] ?? $post['id'] ?? '' );
		return array(
			'id'  => $id,
			'url' => "https://www.facebook.com/{$id}",
		);
	}

	/**
	 * Takes a post away.
	 *
	 * @param string                $id   The post.
	 * @param array<string, string> $keys From check().
	 */
	public function delete( string $id, array $keys ): void {
		$this->ask( 'DELETE', '/' . rawurlencode( $id ), $keys['access_token'] );
	}

	/**
	 * One request.
	 *
	 * @param string                     $method GET, POST or DELETE.
	 * @param string                     $path   Path with its query.
	 * @param string                     $token  Key of the page.
	 * @param array<string, string>|null $values Values of a post.
	 * @return array<string, mixed>
	 * @throws SocialException When Facebook refuses it.
	 */
	private function ask( string $method, string $path, string $token, ?array $values = null ): array {
		$answer = $this->client->ask( $this->get_key(), $method, self::API . $path, array( 'Authorization' => "Bearer {$token}" ), $values, null !== $values );
		$error  = $answer['body']['error'] ?? null;
		if ( ! is_array( $error ) ) {
			return $answer['body'];
		}
		$code = (int) ( $error['code'] ?? 0 );
		$text = (string) ( $error['error_user_msg'] ?? $error['message'] ?? '' );
		if ( in_array( $code, array( 102, 190 ), true ) ) {
			throw SocialException::needs_account( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		/* translators: 1: name of a network, 2: its words. */
		throw new SocialException( esc_html( sprintf( __( '%1$s says: %2$s', 'pressylo' ), 'Facebook', $text ) ), in_array( $code, self::TOO_OFTEN, true ) ? self::LONG_WAIT : 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Only a number.
	}
}
