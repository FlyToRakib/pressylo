<?php
/**
 * Files that came with a tip.
 *
 * @package Pressylo
 */

declare( strict_types=1 );

namespace Pressylo\Modules\NewsTips;

use Pressylo\Platform\Actions\ActionException;
use Pressylo\Platform\Crypto\Encryptor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Encrypted, with a name that nobody can guess. They never leave the website
 * except through a checked action.
 */
final class TipFiles {

	public const MOST_FILES = 3;
	public const MOST_BYTES = 8 * MB_IN_BYTES;
	public const ENDINGS    = array( 'jpg', 'jpeg', 'png', 'webp', 'heic', 'pdf', 'txt', 'docx', 'xlsx', 'mp3', 'm4a', 'mp4' );

	private const FOLDER  = 'pressylo/private';
	private const PURPOSE = 'news_tip_file';

	/**
	 * What is needed.
	 *
	 * @param Encryptor $encryptor Protects them.
	 */
	public function __construct( private readonly Encryptor $encryptor ) {
	}

	/**
	 * Reads what a browser has sent.
	 *
	 * @param list<array{name: string, content: string}> $files Content in Base64.
	 * @return list<array{name: string, bytes: string}>
	 * @throws ActionException When a file is not allowed.
	 */
	public static function read( array $files ): array {
		$found = array();
		$size  = 0;
		foreach ( $files as $file ) {
			$name  = sanitize_file_name( $file['name'] );
			$bytes = base64_decode( $file['content'], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A file inside of JSON.
			if ( false === $bytes || '' === $bytes || ! in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), self::ENDINGS, true ) ) {
				throw ActionException::invalid_input( array( 'files' => esc_html__( 'Please send only pictures, PDF, text, Word, Excel, sound or video.', 'pressylo' ) ) );
			}
			$size   += strlen( $bytes );
			$found[] = array(
				'name'  => $name,
				'bytes' => $bytes,
			);
		}
		if ( $size > self::MOST_BYTES ) {
			throw ActionException::invalid_input( array( 'files' => esc_html__( 'The files are too large. Together they may have 8 MB.', 'pressylo' ) ) );
		}
		return $found;
	}

	/**
	 * Saves a file.
	 *
	 * @param string $bytes Its content.
	 * @return string Its name in the folder.
	 * @throws ActionException When the server cannot write it.
	 */
	public function write( string $bytes ): string {
		$folder = self::get_folder();
		$name   = bin2hex( random_bytes( 16 ) ) . '.bin';
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- In the uploads folder, where WordPress writes the same way.
		if ( wp_mkdir_p( $folder ) && ! is_file( "{$folder}/index.html" ) ) {
			file_put_contents( "{$folder}/index.html", '' );
			file_put_contents( "{$folder}/.htaccess", "Require all denied\n" );
		}
		$is_written = is_dir( $folder ) && false !== file_put_contents( "{$folder}/{$name}", $this->encryptor->encrypt( $bytes, self::PURPOSE ), LOCK_EX );
		// phpcs:enable
		if ( ! $is_written ) {
			throw new ActionException( 'file_not_saved', esc_html__( 'The files could not be saved. Please send your message without them.', 'pressylo' ), 503 );
		}
		return $name;
	}

	/**
	 * Reads a file.
	 *
	 * @param string $name Its name in the folder.
	 * @return string|null Its content. Null when it is gone.
	 */
	public function open( string $name ): ?string {
		$path = self::get_folder() . '/' . basename( $name );
		return is_file( $path ) ? $this->encryptor->decrypt( (string) file_get_contents( $path ), self::PURPOSE ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file on this server.
	}

	/**
	 * Deletes a file.
	 *
	 * @param string $name Its name in the folder.
	 */
	public function delete( string $name ): void {
		wp_delete_file( self::get_folder() . '/' . basename( $name ) );
	}

	/**
	 * Where they lie.
	 */
	private static function get_folder(): string {
		return wp_upload_dir( null, false )['basedir'] . '/' . self::FOLDER;
	}
}
