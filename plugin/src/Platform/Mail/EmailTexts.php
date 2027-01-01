<?php
/**
 * Writes the words of emails that are no notifications.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Platform\Mail;

use LogicException;
use Pressylo\Extension\EmailText;
use Pressylo\Extension\ExtensionRegistries;
use Pressylo\Platform\Notifications\MessageTemplateRepository;
use Pressylo\Platform\Notifications\NotificationWriter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Our own words, or those of the newspaper.
 */
final class EmailTexts {

	/**
	 * What is needed.
	 *
	 * @param ExtensionRegistries       $registries All texts.
	 * @param MessageTemplateRepository $templates  Changed words.
	 * @param NotificationWriter        $writer     Fills in values.
	 */
	public function __construct(
		private readonly ExtensionRegistries $registries,
		private readonly MessageTemplateRepository $templates,
		private readonly NotificationWriter $writer,
	) {
	}

	/**
	 * Writes an email.
	 *
	 * @param string               $key    Key of an EmailText.
	 * @param string               $locale Language that is on now.
	 * @param array<string, mixed> $values Values of its placeholders.
	 * @return array{subject: string, lines: list<string>}
	 * @throws LogicException When a programmer has forgotten to register the text.
	 */
	public function write( string $key, string $locale, array $values = array() ): array {
		$text = $this->registries->email_texts->find( $key );
		if ( ! $text instanceof EmailText ) {
			throw new LogicException( esc_html( "The email text \"{$key}\" is not registered." ) );
		}
		$changed = $this->templates->find( $key, NotificationWriter::EMAIL, $locale );
		$words   = $this->writer->fill( $changed ? array( $changed['subject'], $changed['body'] ) : array_values( $text->write( array() ) ), $values, '' );
		return array(
			'subject' => trim( (string) preg_replace( '/\s+/u', ' ', $words['title'] ) ),
			'lines'   => self::split( $words['text'] ),
		);
	}

	/**
	 * Paragraphs of a text.
	 *
	 * @param string $text With empty lines between them.
	 * @return list<string>
	 */
	public static function split( string $text ): array {
		return array_values( array_filter( array_map( trim( ... ), explode( "\n\n", (string) preg_replace( '/\n\s*\n/', "\n\n", $text ) ) ), static fn( string $line ): bool => '' !== $line ) );
	}
}
