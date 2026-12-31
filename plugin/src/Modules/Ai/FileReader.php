<?php
/**
 * Files of the library as sources for AI.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\Ai;

use Pressylo\Modules\MediaLibrary\MediaItems;
use Pressylo\Modules\MediaLibrary\MediaScope;
use Pressylo\Platform\Access\Actor;
use Pressylo\Platform\Actions\ActionException;
use ZipArchive;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words of a text file or a Word file are read here. A PDF goes to the service as it is.
 */
final class FileReader {

	public const MOST_FILES = 5;
	private const PDF       = 'application/pdf';
	private const WORD      = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
	private const TEXTS     = array( 'text/plain', 'text/csv', 'text/tab-separated-values' );

	private const MOST_BYTES   = 8 * MB_IN_BYTES;
	private const MOST_LETTERS = 30_000;

	/**
	 * What is needed.
	 *
	 * @param MediaItems $items   Finds files.
	 * @param MediaScope $scope   Whose files.
	 * @param AiAccount  $account What the service can read.
	 */
	public function __construct(
		private readonly MediaItems $items,
		private readonly MediaScope $scope,
		private readonly AiAccount $account,
	) {
	}

	/**
	 * Whether AI can work with these files.
	 *
	 * @param list<int> $ids   Files of the library.
	 * @param Actor     $actor Who wants it.
	 * @throws ActionException When not.
	 */
	public function check( array $ids, Actor $actor ): void {
		$this->items->find( $ids, $this->scope->get( $actor ) );
		foreach ( $ids as $id ) {
			$kind = (string) get_post_mime_type( $id );
			$file = (string) get_attached_file( $id );
			if ( ! is_file( $file ) || filesize( $file ) > self::MOST_BYTES ) {
				throw ActionException::invalid_input( array( 'file_ids' => esc_html__( 'This file is missing, or it is larger than 8 MB.', 'pressylo' ) ) );
			}
			if ( self::PDF === $kind && ! ( $this->account->get()[0] ?? null )?->can_read_documents() ) {
				throw ActionException::invalid_input( array( 'file_ids' => esc_html__( 'Your AI service cannot read PDF files. Please copy the text into the notes.', 'pressylo' ) ) );
			}
			if ( self::PDF !== $kind && self::WORD !== $kind && ! in_array( $kind, self::TEXTS, true ) ) {
				throw ActionException::invalid_input( array( 'file_ids' => esc_html__( 'AI reads PDF, Word (.docx) and text files.', 'pressylo' ) ) );
			}
		}
	}

	/**
	 * Words of a file. Empty for a PDF.
	 *
	 * @param int $id File of the library.
	 */
	public function read_text( int $id ): string {
		$file = (string) get_attached_file( $id );
		$kind = (string) get_post_mime_type( $id );
		if ( ! is_file( $file ) || self::PDF === $kind ) {
			return '';
		}
		$text = self::WORD === $kind ? self::read_word( $file ) : (string) file_get_contents( $file, length: self::MOST_BYTES ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the media library.
		return trim( mb_substr( wp_check_invalid_utf8( $text, true ), 0, self::MOST_LETTERS ) );
	}

	/**
	 * A PDF for the service.
	 *
	 * @param int $id File of the library.
	 * @return array{mime_type: string, data: string}|null Null for other files.
	 */
	public function read_document( int $id ): ?array {
		$file = (string) get_attached_file( $id );
		if ( self::PDF !== get_post_mime_type( $id ) || ! is_file( $file ) || filesize( $file ) > self::MOST_BYTES ) {
			return null;
		}
		return array(
			'mime_type' => self::PDF,
			'data'      => base64_encode( (string) file_get_contents( $file ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of the media library, sent as services want it.
		);
	}

	/**
	 * Paragraphs of a Word file.
	 *
	 * @param string $file Its path.
	 */
	private static function read_word( string $file ): string {
		$zip = class_exists( ZipArchive::class ) ? new ZipArchive() : null;
		if ( ! $zip || true !== $zip->open( $file ) ) {
			return '';
		}
		$part = $zip->statName( 'word/document.xml' );
		// A tiny file can unpack to something huge.
		$text = $part && $part['size'] <= 4 * self::MOST_BYTES ? (string) $zip->getFromName( 'word/document.xml' ) : '';
		$zip->close();
		$text = str_replace( array( '</w:p>', '<w:tab/>', '<w:br/>' ), array( "\n", "\t", "\n" ), $text );
		return html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
	}
}
