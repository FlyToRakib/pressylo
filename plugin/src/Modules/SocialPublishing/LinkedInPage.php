<?php
/**
 * A page on LinkedIn.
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
 * Posts API. Its keys end after 60 days, then somebody makes a new one.
 */
final class LinkedInPage implements SocialNetwork {

	private const API         = 'https://api.linkedin.com/rest';
	private const VERSION     = '202611';
	private const KEY_DAYS    = 60;
	private const TEXT_LIMIT  = 3000;
	private const IMAGE_BYTES = 8 * MB_IN_BYTES;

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
		return 'linkedin_page';
	}

	/**
	 * Name of the network.
	 */
	public function get_label(): string {
		return 'LinkedIn';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool}>
	 */
	public function get_fields(): array {
		return array(
			'organization_id' => array(
				'label'     => __( 'Number of the page', 'pressylo' ),
				'help'      => __( 'In the address of your page when you manage it: linkedin.com/company/123456/admin.', 'pressylo' ),
				'is_secret' => false,
			),
			'access_token'    => array(
				'label'     => __( 'Access token', 'pressylo' ),
				'help'      => __( 'From the token generator for developers of LinkedIn, with the rights w_organization_social and rw_organization_admin. It ends after 60 days, and we remind you.', 'pressylo' ),
				'is_secret' => true,
			),
		);
	}

	/**
	 * Most characters of a text.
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
	 * Asks for the page.
	 *
	 * @param array<string, string> $keys "organization_id" and "access_token".
	 * @return array{name: string, keys: array<string, string>, expires_at: int}
	 * @throws SocialException When they are not right.
	 */
	public function check( array $keys ): array {
		if ( 1 !== preg_match( '/^\d{1,20}$/D', $keys['organization_id'] ) ) {
			throw new SocialException( esc_html__( 'The number of a page has only digits.', 'pressylo' ) );
		}
		$page = $this->ask( 'GET', "/organizations/{$keys['organization_id']}", $keys['access_token'] )['body'];
		return array(
			'name'       => (string) ( $page['localizedName'] ?? $keys['organization_id'] ),
			'keys'       => $keys,
			'expires_at' => time() + self::KEY_DAYS * DAY_IN_SECONDS,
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
		$owner = "urn:li:organization:{$keys['organization_id']}";
		$bytes = $message->read_image( self::IMAGE_BYTES );
		$image = '' === $bytes ? '' : $this->upload( $bytes, $owner, $keys['access_token'] );
		$post  = array(
			'author'                    => $owner,
			// These characters have a meaning there, so they get a mark.
			'commentary'                => (string) preg_replace( '/[|{}@\[\]()<>#\\\\*_~]/', '\\\\$0', $message->text ),
			'visibility'                => 'PUBLIC',
			'distribution'              => array(
				'feedDistribution'               => 'MAIN_FEED',
				'targetEntities'                 => array(),
				'thirdPartyDistributionChannels' => array(),
			),
			'content'                   => $message->shows_image && '' !== $image
				? array(
					'media' => array(
						'id'      => $image,
						'altText' => $message->title,
					),
				)
				: array(
					'article' => array_filter(
						array(
							'source'      => $message->url,
							'title'       => $message->title,
							'description' => $message->summary,
							'thumbnail'   => $image,
						)
					),
				),
			'lifecycleState'            => 'PUBLISHED',
			'isReshareDisabledByAuthor' => false,
		);
		$id    = (string) ( $this->ask( 'POST', '/posts', $keys['access_token'], $post, true )['headers']['x-restli-id'] ?? '' );
		return array(
			'id'  => $id,
			'url' => "https://www.linkedin.com/feed/update/{$id}",
		);
	}

	/**
	 * Takes a post away.
	 *
	 * @param string                $id   The post.
	 * @param array<string, string> $keys From check().
	 */
	public function delete( string $id, array $keys ): void {
		$this->ask( 'DELETE', '/posts/' . rawurlencode( $id ), $keys['access_token'] );
	}

	/**
	 * Uploads a picture.
	 *
	 * @param string $bytes The picture.
	 * @param string $owner The page.
	 * @param string $token The key.
	 * @return string Its name there.
	 */
	private function upload( string $bytes, string $owner, string $token ): string {
		$place = $this->ask( 'POST', '/images?action=initializeUpload', $token, array( 'initializeUploadRequest' => array( 'owner' => $owner ) ) )['body']['value'] ?? array();
		$url   = (string) ( $place['uploadUrl'] ?? '' );
		$host  = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( 'linkedin.com' !== $host && ! str_ends_with( $host, '.linkedin.com' ) ) {
			return '';
		}
		$answer = $this->client->ask( $this->get_key(), 'PUT', $url, array( 'Authorization' => "Bearer {$token}" ), $bytes );
		return $answer['status'] < 300 ? (string) ( $place['image'] ?? '' ) : '';
	}

	/**
	 * One request.
	 *
	 * @param string                    $method  GET, POST or DELETE.
	 * @param string                    $path    Path with its query.
	 * @param string                    $token   The key.
	 * @param array<string, mixed>|null $values  Values to send.
	 * @param bool                      $is_post Whether it creates a post.
	 * @return array{status: int, headers: array<string, string>, body: array<string, mixed>}
	 * @throws SocialException When LinkedIn refuses it.
	 */
	private function ask( string $method, string $path, string $token, ?array $values = null, bool $is_post = false ): array {
		$answer = $this->client->ask(
			$this->get_key(),
			$method,
			self::API . $path,
			array(
				'Authorization'             => "Bearer {$token}",
				'LinkedIn-Version'          => self::VERSION,
				'X-Restli-Protocol-Version' => '2.0.0',
			),
			$values,
			$is_post
		);
		if ( $answer['status'] < 300 ) {
			return $answer;
		}
		$text = (string) ( $answer['body']['message'] ?? $answer['status'] );
		if ( 401 === $answer['status'] ) {
			throw SocialException::needs_account( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		/* translators: 1: name of a network, 2: its words. */
		throw new SocialException( esc_html( sprintf( __( '%1$s says: %2$s', 'pressylo' ), 'LinkedIn', $text ) ) );
	}
}
