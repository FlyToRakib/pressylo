<?php
/**
 * Words that the publication has changed.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Notifications;

use Pressylo\Platform\Data\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Without an entry the words of the type are used.
 */
final class MessageTemplateRepository {

	/**
	 * What is needed.
	 *
	 * @param Database $database The database.
	 */
	public function __construct( private readonly Database $database ) {
	}

	/**
	 * Changed words of a type.
	 *
	 * @param string $type     Type.
	 * @param string $channel  "app" or "email".
	 * @param string $language E.g. "bn_BD".
	 * @return array{subject: string, body: string}|null
	 */
	public function find( string $type, string $channel, string $language ): ?array {
		$row = $this->database->select_row( 'SELECT subject, body FROM %i WHERE type = %s AND channel = %s AND language = %s', array( $this->get_table(), $type, $channel, $language ) );
		return $row ? array(
			'subject' => (string) $row['subject'],
			'body'    => (string) $row['body'],
		) : null;
	}

	/**
	 * Changes the words, or takes the change back with two empty texts.
	 *
	 * @param string $type     Type.
	 * @param string $channel  "app" or "email".
	 * @param string $language E.g. "bn_BD".
	 * @param string $subject  One line.
	 * @param string $body     Text.
	 */
	public function save( string $type, string $channel, string $language, string $subject, string $body ): void {
		if ( '' === $subject . $body ) {
			$this->database->execute( 'DELETE FROM %i WHERE type = %s AND channel = %s AND language = %s', array( $this->get_table(), $type, $channel, $language ) );
			return;
		}
		$this->database->execute( 'INSERT INTO %i ( type, channel, language, subject, body ) VALUES ( %s, %s, %s, %s, %s ) ON DUPLICATE KEY UPDATE subject = %s, body = %s', array( $this->get_table(), $type, $channel, $language, $subject, $body, $subject, $body ) );
	}

	/**
	 * Name of the table.
	 */
	private function get_table(): string {
		return $this->database->get_table( 'message_templates' );
	}
}
