<?php
/**
 * Words of a message, for the app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\EmailText;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Extension\MessageWords;
use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Actions\InputFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The own words, the standard ones and the placeholders.
 */
final class TemplateDescription {

	/**
	 * What is needed.
	 *
	 * @param MessageTemplateRepository $templates  Changed words.
	 * @param ExtensionRegistries       $registries All types.
	 */
	public function __construct(
		private readonly MessageTemplateRepository $templates,
		private readonly ExtensionRegistries $registries,
	) {
	}

	/**
	 * All words in the order of the list, with their channel.
	 *
	 * @return list<array{MessageWords, string}>
	 */
	public function get_all(): array {
		$all = array();
		foreach ( $this->registries->email_texts->get_all() as $text ) {
			$all[] = array( $text, NotificationWriter::EMAIL );
		}
		foreach ( $this->registries->notification_types->get_all() as $type ) {
			$all[] = array( $type, NotificationWriter::APP );
			$all[] = array( $type, NotificationWriter::EMAIL );
		}
		return $all;
	}

	/**
	 * Finds the words of a type.
	 *
	 * @param string $type    Key of a notification or of an email.
	 * @param string $channel "app" or "email".
	 * @throws ActionException When there is no such message.
	 */
	public function find( string $type, string $channel ): MessageWords {
		return $this->registries->notification_types->find( $type )
			?? ( NotificationWriter::EMAIL === $channel ? $this->registries->email_texts->find( $type ) : null )
			?? throw ActionException::not_found();
	}

	/**
	 * Fields of the answer.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$text = array( 'type' => 'string' );
		return array(
			'type'         => $text,
			'label'        => $text,
			'channel'      => $text,
			'is_changed'   => array( 'type' => 'boolean' ),
			'subject'      => $text,
			'body'         => $text,
			'placeholders' => InputFields::describe_list(
				array(
					'name'  => $text,
					'label' => $text,
				)
			),
		);
	}

	/**
	 * Fields that say which words are meant.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_key_fields(): array {
		return array(
			'type'     => InputFields::text( 100, 1 ),
			'channel'  => InputFields::choice( array( NotificationWriter::APP, NotificationWriter::EMAIL ) ),
			'language' => array( 'pattern' => '^[A-Za-z0-9_]+$' ) + InputFields::text( 20, 2 ),
		);
	}

	/**
	 * Words of one type.
	 *
	 * @param MessageWords $type     Type.
	 * @param string       $channel  "app" or "email".
	 * @param string       $language E.g. "bn_BD".
	 * @return array<string, mixed>
	 */
	public function describe( MessageWords $type, string $channel, string $language ): array {
		$changed     = $this->templates->find( $type->get_key(), $channel, $language );
		$is_switched = switch_to_locale( $language );
		$standard    = $type->write( array() );
		if ( $is_switched ) {
			restore_previous_locale();
		}
		$placeholders = array();
		$common       = NotificationWriter::get_common_placeholders();
		if ( $type instanceof EmailText ) {
			// Many of these people have no account, so there is no name.
			unset( $common['recipient_name'] );
		}
		foreach ( $common + $type->get_placeholders() as $name => $label ) {
			$placeholders[] = array(
				'name'  => $name,
				'label' => $label,
			);
		}
		return array(
			'type'         => $type->get_key(),
			'label'        => $type->get_label(),
			'channel'      => $channel,
			'is_changed'   => null !== $changed,
			'subject'      => $changed['subject'] ?? $standard['title'],
			'body'         => $changed['body'] ?? $standard['text'],
			'placeholders' => $placeholders,
		);
	}
}
