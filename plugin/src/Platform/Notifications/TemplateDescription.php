<?php
/**
 * Words of a message, for the app.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Extension\NotificationType;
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
	 * @param MessageTemplateRepository $templates Changed words.
	 */
	public function __construct( private readonly MessageTemplateRepository $templates ) {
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
	 * @param NotificationType $type     Type.
	 * @param string           $channel  "app" or "email".
	 * @param string           $language E.g. "bn_BD".
	 * @return array<string, mixed>
	 */
	public function describe( NotificationType $type, string $channel, string $language ): array {
		$changed     = $this->templates->find( $type->get_key(), $channel, $language );
		$is_switched = switch_to_locale( $language );
		$standard    = $type->write( array() );
		if ( $is_switched ) {
			restore_previous_locale();
		}
		$placeholders = array();
		foreach ( NotificationWriter::get_common_placeholders() + $type->get_placeholders() as $name => $label ) {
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
