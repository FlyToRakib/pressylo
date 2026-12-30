<?php
/**
 * Finds the words of a message.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\NotificationType;
use Pressylo\Platform\Brand\Brand;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * They are made when somebody reads them, in that person's language.
 */
final class NotificationWriter {

	public const APP   = 'app';
	public const EMAIL = 'email';

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries       $registries All types.
	 * @param MessageTemplateRepository $templates  Changed words.
	 * @param Brand                     $brand      Name of the publication.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly MessageTemplateRepository $templates,
		private readonly Brand $brand,
	) {
	}

	/**
	 * Placeholders that every type knows.
	 *
	 * @return array<string, string>
	 */
	public static function get_common_placeholders(): array {
		return array(
			'publication_name' => __( 'Name of the publication', 'pressylo' ),
			'recipient_name'   => __( 'Name of the person who reads it', 'pressylo' ),
		);
	}

	/**
	 * Writes a message in the language that is on now.
	 *
	 * @param array<string, mixed> $notification   Row of the table.
	 * @param string               $channel        "app" or "email".
	 * @param string               $recipient_name Name of the reader.
	 * @return array{title: string, text: string}
	 */
	public function write( array $notification, string $channel, string $recipient_name ): array {
		$type = $this->registries->notification_types->find( $notification['type'] );
		if ( ! $type instanceof NotificationType ) {
			return array(
				'title' => __( 'Message of a part that is switched off', 'pressylo' ),
				'text'  => '',
			);
		}
		$changed = $this->templates->find( $type->get_key(), $channel, determine_locale() );
		return $this->fill( $changed ? array( $changed['subject'], $changed['body'] ) : array_values( $type->write( $notification['content'] ) ), $type->get_values( $notification['content'] ), $recipient_name );
	}

	/**
	 * Fills values into words.
	 *
	 * @param array{string, string} $words          Title and text.
	 * @param array<string, mixed>  $content        Values by name.
	 * @param string                $recipient_name Name of the reader.
	 * @return array{title: string, text: string}
	 */
	public function fill( array $words, array $content, string $recipient_name ): array {
		$values = array(
			'{publication_name}' => $this->brand->get_name(),
			'{recipient_name}'   => $recipient_name,
		);
		foreach ( $content as $name => $value ) {
			$values[ "{{$name}}" ] = is_scalar( $value ) ? (string) $value : '';
		}
		return array(
			'title' => strtr( $words[0], $values ),
			'text'  => strtr( $words[1], $values ),
		);
	}
}
