<?php
/**
 * A channel in Telegram.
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
 * A bot of the newspaper posts there. It must be an administrator of the channel.
 */
final class TelegramChannel implements SocialNetwork {

	private const API           = 'https://api.telegram.org/bot';
	private const CAPTION_LIMIT = 1024;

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
		return 'telegram_channel';
	}

	/**
	 * Name of the network.
	 */
	public function get_label(): string {
		return 'Telegram';
	}

	/**
	 * What a person enters.
	 *
	 * @return array<string, array{label: string, help: string, is_secret: bool}>
	 */
	public function get_fields(): array {
		return array(
			'channel'   => array(
				'label'     => __( 'Name of the channel', 'pressylo' ),
				'help'      => __( 'For example @yourpaper. Your bot must be an administrator there who may post.', 'pressylo' ),
				'is_secret' => false,
			),
			'bot_token' => array(
				'label'     => __( 'Key of the bot', 'pressylo' ),
				'help'      => __( 'Write to @BotFather in Telegram, create a bot and copy its key.', 'pressylo' ),
				'is_secret' => true,
			),
		);
	}

	/**
	 * Most characters of a text.
	 */
	public function get_text_limit(): int {
		return self::CAPTION_LIMIT;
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
	 * Asks for the channel, and whether the bot may post there.
	 *
	 * @param array<string, string> $keys "channel" and "bot_token".
	 * @return array{name: string, keys: array<string, string>, expires_at: int}
	 * @throws SocialException When they are not right.
	 */
	public function check( array $keys ): array {
		if ( 1 !== preg_match( '/^\d{5,20}:[A-Za-z0-9_-]{30,60}$/D', $keys['bot_token'] ) ) {
			throw new SocialException( esc_html__( 'This does not look like the key of a bot.', 'pressylo' ) );
		}
		if ( 1 !== preg_match( '/^(@[A-Za-z0-9_]{4,40}|-100\d{5,20})$/D', $keys['channel'] ) ) {
			throw new SocialException( esc_html__( 'The name of a channel begins with @.', 'pressylo' ) );
		}
		$bot    = $this->ask( 'getMe', $keys );
		$chat   = $this->ask( 'getChat', $keys, array( 'chat_id' => $keys['channel'] ) );
		$member = $this->ask(
			'getChatMember',
			$keys,
			array(
				'chat_id' => $keys['channel'],
				'user_id' => (int) ( $bot['id'] ?? 0 ),
			)
		);
		if ( 'channel' === ( $chat['type'] ?? '' ) && true !== ( $member['can_post_messages'] ?? false ) ) {
			throw new SocialException( esc_html__( 'The bot may not post in this channel. Make it an administrator with the right to post.', 'pressylo' ) );
		}
		return array(
			'name'       => (string) ( $chat['title'] ?? $keys['channel'] ),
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
		$sent      = $has_photo
			? $this->ask(
				'sendPhoto',
				$keys,
				array(
					'chat_id' => $keys['channel'],
					'photo'   => $message->image_url,
					'caption' => $message->text,
				),
				true
			)
			: $this->ask(
				'sendMessage',
				$keys,
				array(
					'chat_id'              => $keys['channel'],
					'text'                 => $message->text,
					'link_preview_options' => array(
						'url'                => $message->url,
						'prefer_large_media' => true,
					),
				),
				true
			);
		$id        = (string) ( $sent['message_id'] ?? '' );
		return array(
			'id'  => $id,
			'url' => str_starts_with( $keys['channel'], '@' ) ? 'https://t.me/' . substr( $keys['channel'], 1 ) . "/{$id}" : '',
		);
	}

	/**
	 * Takes a post away. Telegram allows it for 48 hours.
	 *
	 * @param string                $id   The post.
	 * @param array<string, string> $keys From check().
	 */
	public function delete( string $id, array $keys ): void {
		$this->ask(
			'deleteMessage',
			$keys,
			array(
				'chat_id'    => $keys['channel'],
				'message_id' => (int) $id,
			)
		);
	}

	/**
	 * One request.
	 *
	 * @param string                $method  Name in the Bot API.
	 * @param array<string, string> $keys    The keys.
	 * @param array<string, mixed>  $values  Its values.
	 * @param bool                  $is_post Whether it creates a post.
	 * @return array<string, mixed>
	 * @throws SocialException When Telegram refuses it.
	 */
	private function ask( string $method, array $keys, array $values = array(), bool $is_post = false ): array {
		$answer = $this->client->ask( $this->get_key(), 'POST', self::API . "{$keys['bot_token']}/{$method}", array(), $values, $is_post );
		if ( true === ( $answer['body']['ok'] ?? false ) ) {
			return is_array( $answer['body']['result'] ?? null ) ? $answer['body']['result'] : array();
		}
		$text = (string) ( $answer['body']['description'] ?? '' );
		if ( 401 === $answer['status'] ) {
			throw SocialException::needs_account( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped inside.
		}
		/* translators: 1: name of a network, 2: its words. */
		throw new SocialException( esc_html( sprintf( __( '%1$s says: %2$s', 'pressylo' ), 'Telegram', $text ) ) );
	}
}
